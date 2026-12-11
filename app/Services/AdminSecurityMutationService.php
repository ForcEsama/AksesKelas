<?php

namespace App\Services;

use App\Models\AdminMfaFactor;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;
use PragmaRX\Google2FA\Google2FA;

class AdminSecurityMutationService
{
    public function __construct(
        private readonly AdminStepUpService $stepUp,
        private readonly AdminAuditLogger $audit,
        private readonly AccountAccessRevoker $accessRevoker,
        private readonly Google2FA $totp,
    ) {}

    public function changePassword(Request $request, string $grant, string $password): void
    {
        $user = $request->user();
        $parameters = ['confirmed' => true, 'reason_code' => 'PASSWORD_ROTATION'];
        [$type, $identifier] = $this->credentialContext($request);

        DB::transaction(function () use ($user, $grant, $password, $parameters, $type, $identifier): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            $this->stepUp->consume($locked, $type, $identifier, $grant, 'admin.password.change', 'user', $locked->id, $parameters);
            abort_unless(! Hash::check($password, $locked->password), 422, 'Kata sandi baru harus berbeda dari kata sandi saat ini.');
            $locked->forceFill(['password' => Hash::make($password)])->save();
            $this->audit->record($locked, 'admin.password.changed', 'success', 'user', $locked->id, metadata: ['reason_code' => 'PASSWORD_ROTATION']);
            $this->revokeAllCredentials($locked);
        });
    }

    public function beginAuthenticatorReplacement(Request $request, string $grant): array
    {
        $user = $request->user();

        [$type, $identifier] = $this->credentialContext($request);
        $parameters = ['confirmed' => true, 'reason_code' => 'AUTHENTICATOR_REPLACEMENT'];

        return DB::transaction(function () use ($user, $grant, $type, $identifier, $parameters): array {
            $factor = AdminMfaFactor::query()->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            abort_unless($factor->enabled_at && $factor->secret_encrypted, 409, 'Authenticator saat ini belum aktif.');
            $this->stepUp->consume($user, $type, $identifier, $grant, 'admin.mfa.replace.begin', 'admin_mfa_factor', $factor->id, $parameters);

            $secret = $this->totp->generateSecretKey(32);
            $factor->forceFill([
                'pending_secret_encrypted' => Crypt::encryptString($secret),
                'pending_expires_at' => now()->addMinutes(10),
            ])->save();
            $this->audit->record($user, 'admin.mfa.replacement_started', 'success', 'admin_mfa_factor', $factor->id, metadata: ['reason_code' => 'AUTHENTICATOR_REPLACEMENT']);
            $uri = $this->totp->getQRCodeUrl('AksesKelas', $user->email, $secret);
            $qr = (new Writer(new ImageRenderer(new RendererStyle(240, 8), new SvgImageBackEnd)))->writeString($uri);

            return [
                'secret' => $secret,
                'qr_svg' => $qr,
                'expires_at' => $factor->pending_expires_at?->toIso8601String(),
            ];
        });
    }

    public function confirmAuthenticatorReplacement(Request $request, string $grant, string $code): array
    {
        $user = $request->user();
        $parameters = ['confirmed' => true, 'reason_code' => 'AUTHENTICATOR_REPLACEMENT'];
        [$type, $identifier] = $this->credentialContext($request);

        return DB::transaction(function () use ($user, $grant, $code, $parameters, $type, $identifier): array {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $factor = AdminMfaFactor::query()->where('user_id', $lockedUser->id)->lockForUpdate()->firstOrFail();
            $this->stepUp->consume($lockedUser, $type, $identifier, $grant, 'admin.mfa.replace.confirm', 'admin_mfa_factor', $factor->id, $parameters);
            abort_unless(
                $factor->pending_secret_encrypted && $factor->pending_expires_at?->isFuture(),
                409,
                'Authenticator pengganti tidak tersedia atau telah kedaluwarsa.',
            );

            $secret = Crypt::decryptString($factor->pending_secret_encrypted);
            // A replacement secret has its own TOTP sequence; the old factor's replay floor must not reject it.
            $step = $this->totp->verifyKeyNewer($secret, $code, $this->totp->getTimestamp() - 2, 1);
            abort_unless(is_int($step), 422, 'Kode authenticator baru tidak valid atau sudah digunakan.');

            $factor->forceFill([
                'secret_encrypted' => Crypt::encryptString($secret),
                'pending_secret_encrypted' => null,
                'pending_expires_at' => null,
                'enabled_at' => now(),
                'last_totp_step' => $step,
            ])->save();
            $codes = $this->replaceRecoveryCodes($factor);
            $this->audit->record($lockedUser, 'admin.mfa.replaced', 'success', 'admin_mfa_factor', $factor->id, metadata: ['reason_code' => 'AUTHENTICATOR_REPLACEMENT']);
            $this->revokeAllCredentials($lockedUser);

            return ['recovery_codes' => $codes];
        });
    }

    public function regenerateRecoveryCodes(Request $request, string $grant): array
    {
        $user = $request->user();
        $parameters = ['confirmed' => true, 'reason_code' => 'RECOVERY_CODE_ROTATION'];
        [$type, $identifier] = $this->credentialContext($request);

        return DB::transaction(function () use ($user, $grant, $parameters, $type, $identifier): array {
            $factor = AdminMfaFactor::query()->where('user_id', $user->id)->lockForUpdate()->firstOrFail();
            $this->stepUp->consume($user, $type, $identifier, $grant, 'admin.mfa.recovery.regenerate', 'admin_mfa_factor', $factor->id, $parameters);
            abort_unless($factor->enabled_at && $factor->secret_encrypted, 409, 'MFA harus aktif sebelum recovery code dapat dibuat.');
            $codes = $this->replaceRecoveryCodes($factor);
            $this->audit->record($user, 'admin.mfa.recovery_codes_regenerated', 'success', 'admin_mfa_factor', $factor->id, metadata: ['reason_code' => 'RECOVERY_CODE_ROTATION']);
            $this->revokeAllCredentials($user);

            return ['recovery_codes' => $codes];
        });
    }

    private function replaceRecoveryCodes(AdminMfaFactor $factor): array
    {
        $factor->recoveryCodes()->delete();
        $codes = [];
        foreach (range(1, 10) as $_) {
            $raw = strtoupper(bin2hex(random_bytes(8)));
            $codes[] = implode('-', str_split($raw, 4));
            $factor->recoveryCodes()->create(['code_hash' => Hash::make($raw)]);
        }

        return $codes;
    }

    private function revokeAllCredentials(User $user): void
    {
        $this->accessRevoker->revoke($user);
        DB::table('admin_verified_credentials')
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->update(['revoked_at' => now(), 'updated_at' => now()]);
        DB::table('admin_step_up_grants')
            ->where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now(), 'updated_at' => now()]);
        DB::table('admin_auth_challenges')
            ->where('user_id', $user->id)
            ->whereNull('used_at')
            ->update(['used_at' => now(), 'updated_at' => now()]);
    }

    private function credentialContext(Request $request): array
    {
        $token = $request->user()->currentAccessToken();

        return $token instanceof PersonalAccessToken
            ? ['api_token', (string) $token->getKey()]
            : ['web_session', (string) $request->session()->getId()];
    }
}
