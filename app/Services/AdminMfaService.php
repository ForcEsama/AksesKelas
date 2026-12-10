<?php

namespace App\Services;

use App\Models\AdminAuthChallenge;
use App\Models\AdminMfaFactor;
use App\Models\AdminMfaRecoveryCode;
use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class AdminMfaService
{
    public function __construct(
        private readonly Google2FA $totp,
        private readonly AdminAuditLogger $audit,
    ) {}

    /** Creates a short-lived password-authenticated challenge without issuing an access credential. */
    public function issueChallenge(User $user, string $channel): array
    {
        $this->requireSecuritySchema();
        abort_unless($user->hasRole('admin') && $user->is_active, 403);
        abort_unless(in_array($channel, ['web', 'api'], true), 422);

        $rawChallenge = Str::random(64);
        $expiresAt = now()->addMinutes(5);
        $factor = AdminMfaFactor::query()->where('user_id', $user->id)->first();
        $purpose = $factor?->enabled_at ? 'login' : 'enroll';

        DB::transaction(function () use ($user, $channel, $purpose, $rawChallenge, $expiresAt): void {
            AdminAuthChallenge::query()
                ->where('user_id', $user->id)
                ->where('channel', $channel)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            AdminAuthChallenge::query()->create([
                'user_id' => $user->id,
                'challenge_hash' => hash('sha256', $rawChallenge),
                'channel' => $channel,
                'purpose' => $purpose,
                'expires_at' => $expiresAt,
            ]);
            $this->audit->record($user, 'admin.auth.challenge_issued', 'challenge_required', metadata: [
                'channel' => $channel,
                'reason_code' => $purpose,
            ]);
        });

        return [
            'challenge_id' => $rawChallenge,
            'purpose' => $purpose,
            'expires_at' => $expiresAt->toIso8601String(),
        ];
    }

    /** Returns a local QR image and enrollment secret only to the password-authenticated challenge. */
    public function beginEnrollment(string $challengeId, string $channel): array
    {
        $this->requireSecuritySchema();
        $challenge = $this->validChallenge($challengeId, $channel, 'enroll');
        $user = $challenge->user;
        abort_unless($user && $user->is_active && $user->hasRole('admin'), 403);

        $factor = AdminMfaFactor::query()->firstOrCreate(['user_id' => $user->id]);
        if (! $factor->pending_secret_encrypted || ! $factor->pending_expires_at?->isFuture()) {
            $secret = $this->totp->generateSecretKey(32);
            $factor->forceFill([
                'pending_secret_encrypted' => Crypt::encryptString($secret),
                'pending_expires_at' => now()->addMinutes(10),
            ])->save();
        } else {
            $secret = Crypt::decryptString($factor->pending_secret_encrypted);
        }

        $uri = $this->totp->getQRCodeUrl('AksesKelas', $user->email, $secret);
        $writer = new Writer(new ImageRenderer(new RendererStyle(240, 8), new SvgImageBackEnd));

        return [
            'secret' => $secret,
            'qr_svg' => $writer->writeString($uri),
            'expires_at' => $factor->pending_expires_at?->toIso8601String(),
        ];
    }

    /** Consumes one challenge and verifies TOTP or a single-use recovery code atomically. */
    public function verifyChallenge(string $challengeId, string $code, string $channel): array
    {
        $this->requireSecuritySchema();
        $rateKey = 'admin-mfa:'.hash('sha256', $challengeId).'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            throw new TooManyRequestsHttpException(RateLimiter::availableIn($rateKey));
        }
        RateLimiter::hit($rateKey, 900);

        $result = DB::transaction(function () use ($challengeId, $code, $channel): array {
            $challenge = AdminAuthChallenge::query()
                ->where('challenge_hash', hash('sha256', $challengeId))
                ->lockForUpdate()
                ->first();

            abort_unless(
                $challenge
                && $challenge->channel === $channel
                && ! $challenge->used_at
                && $challenge->expires_at->isFuture()
                && $challenge->failed_attempts < 5,
                401,
                'Verifikasi administrator kedaluwarsa atau tidak valid.',
            );

            $user = User::query()->lockForUpdate()->findOrFail($challenge->user_id);
            abort_unless($user->is_active && $user->hasRole('admin'), 403);
            $factor = AdminMfaFactor::query()->where('user_id', $user->id)->lockForUpdate()->first();

            $accepted = false;
            $recoveryCodes = [];
            if ($challenge->purpose === 'enroll') {
                $accepted = $this->verifyPendingSecret($factor, $code);
                if ($accepted) {
                    $secret = Crypt::decryptString($factor->pending_secret_encrypted);
                    $step = $this->matchedStep($secret, $code, $factor->last_totp_step);
                    abort_unless($step !== null, 401, 'Kode verifikasi tidak valid atau sudah digunakan.');
                    $recoveryCodes = $this->enableFactor($factor, $secret, $step, $user);
                }
            } elseif ($challenge->purpose === 'login' && $factor?->enabled_at && $factor->secret_encrypted) {
                $secret = Crypt::decryptString($factor->secret_encrypted);
                $step = $this->matchedStep($secret, $code, $factor->last_totp_step);
                if ($step !== null) {
                    $factor->forceFill(['last_totp_step' => $step])->save();
                    $accepted = true;
                } else {
                    $accepted = $this->consumeRecoveryCode($factor, $code);
                }
            }

            if (! $accepted) {
                $challenge->increment('failed_attempts');
                $this->audit->record($user, 'admin.auth.mfa_verification', 'denied', metadata: [
                    'channel' => $channel,
                    'reason_code' => 'invalid_or_replayed_code',
                ]);

                return ['failed' => true];
            }

            $challenge->forceFill(['used_at' => now()])->save();
            $this->audit->record($user, 'admin.auth.mfa_verification', 'success', metadata: [
                'channel' => $channel,
                'reason_code' => $challenge->purpose,
            ]);

            return ['failed' => false, 'user' => $user, 'recovery_codes' => $recoveryCodes];
        });

        abort_if($result['failed'], 401, 'Kode verifikasi tidak valid atau sudah digunakan.');

        RateLimiter::clear($rateKey);

        return $result;
    }

    public function registerVerifiedCredential(User $user, string $type, string $identifier): void
    {
        $this->requireSecuritySchema();
        $hash = self::credentialHash($type, $identifier);
        DB::transaction(function () use ($user, $type, $hash): void {
            DB::table('admin_verified_credentials')->updateOrInsert(
                ['credential_hash' => $hash],
                [
                    'user_id' => $user->id,
                    'credential_type' => $type,
                    'verified_at' => now(),
                    'revoked_at' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            );
        });
    }

    public static function credentialHash(string $type, string $identifier): string
    {
        return hash('sha256', $type.':'.$identifier);
    }

    /** Verify and consume a fresh TOTP step while the caller holds a transaction and factor lock. */
    public function consumeFreshTotp(AdminMfaFactor $factor, string $code): bool
    {
        if (! $factor->enabled_at || ! $factor->secret_encrypted) {
            return false;
        }

        $secret = Crypt::decryptString($factor->secret_encrypted);
        $step = $this->matchedStep($secret, $code, $factor->last_totp_step);
        if ($step === null) {
            return false;
        }

        $factor->forceFill(['last_totp_step' => $step])->save();

        return true;
    }

    private function validChallenge(string $challengeId, string $channel, string $purpose): AdminAuthChallenge
    {
        $challenge = AdminAuthChallenge::query()
            ->with('user')
            ->where('challenge_hash', hash('sha256', $challengeId))
            ->where('channel', $channel)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->first();

        abort_unless($challenge && $challenge->failed_attempts < 5, 401, 'Verifikasi administrator kedaluwarsa atau tidak valid.');

        return $challenge;
    }

    private function requireSecuritySchema(): void
    {
        abort_unless(app(AdminSecurityReadiness::class)->isAvailable(), 503, 'Layanan keamanan administrator belum siap.');
    }

    private function verifyPendingSecret(?AdminMfaFactor $factor, string $code): bool
    {
        return (bool) (
            $factor
            && $factor->pending_secret_encrypted
            && $factor->pending_expires_at?->isFuture()
            && $this->matchedStep(
                Crypt::decryptString($factor->pending_secret_encrypted),
                $code,
                $factor->last_totp_step,
            ) !== null
        );
    }

    private function matchedStep(string $secret, string $code, ?int $lastStep): ?int
    {
        $oldStep = $lastStep ?? ($this->totp->getTimestamp() - 2);
        $matchedTimestamp = $this->totp->verifyKeyNewer(
            $secret,
            $code,
            $oldStep,
            1,
        );

        return is_int($matchedTimestamp) ? $matchedTimestamp : null;
    }

    private function enableFactor(AdminMfaFactor $factor, string $secret, int $step, User $user): array
    {
        $factor->forceFill([
            'secret_encrypted' => Crypt::encryptString($secret),
            'pending_secret_encrypted' => null,
            'pending_expires_at' => null,
            'enabled_at' => now(),
            'last_totp_step' => $step,
        ])->save();

        $codes = [];
        foreach (range(1, 10) as $_) {
            $code = strtoupper(bin2hex(random_bytes(8)));
            $codes[] = implode('-', str_split($code, 4));
            $factor->recoveryCodes()->create(['code_hash' => Hash::make($code)]);
        }

        $this->audit->record($user, 'admin.mfa.enrolled', 'success');

        return $codes;
    }

    private function consumeRecoveryCode(AdminMfaFactor $factor, string $providedCode): bool
    {
        $normalized = strtoupper(str_replace('-', '', trim($providedCode)));
        if (! preg_match('/^[A-F0-9]{16}$/', $normalized)) {
            return false;
        }

        $codes = AdminMfaRecoveryCode::query()
            ->where('factor_id', $factor->id)
            ->whereNull('consumed_at')
            ->lockForUpdate()
            ->get();

        foreach ($codes as $recoveryCode) {
            if (Hash::check($normalized, $recoveryCode->code_hash)) {
                $recoveryCode->forceFill(['consumed_at' => now()])->save();

                return true;
            }
        }

        return false;
    }
}
