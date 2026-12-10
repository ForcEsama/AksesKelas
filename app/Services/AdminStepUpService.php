<?php

namespace App\Services;

use App\Models\AdminMfaFactor;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminStepUpService
{
    public function __construct(
        private readonly AdminAuditLogger $audit,
        private readonly AdminMfaService $mfa,
    ) {}

    /** Issue a five-minute grant bound to one verified credential and exact operation context. */
    public function issue(
        User $user,
        string $credentialType,
        string $credentialIdentifier,
        string $action,
        ?string $targetType,
        int|string|null $targetId,
        array $parameters,
        string $reason,
        string $password,
        string $code,
    ): array {
        abort_unless($user->is_active && $user->hasRole('admin'), 403);
        abort_unless(in_array($credentialType, ['api_token', 'web_session'], true) && $credentialIdentifier !== '', 403);
        abort_unless(preg_match('/^[a-z][a-z0-9_.-]{2,99}$/', $action) === 1, 422);
        abort_unless(trim($reason) !== '' && mb_strlen($reason) <= 500, 422);

        $credentialHash = AdminMfaService::credentialHash($credentialType, $credentialIdentifier);
        $rawGrant = Str::random(64);
        $expiresAt = now()->addMinutes(5);

        DB::transaction(function () use (
            $user,
            $credentialType,
            $credentialHash,
            $action,
            $targetType,
            $targetId,
            $parameters,
            $reason,
            $password,
            $code,
            $rawGrant,
            $expiresAt,
        ): void {
            $credential = DB::table('admin_verified_credentials')
                ->where('user_id', $user->id)
                ->where('credential_type', $credentialType)
                ->where('credential_hash', $credentialHash)
                ->whereNull('revoked_at')
                ->lockForUpdate()
                ->first();
            abort_unless($credential, 403, 'Sesi administrator belum terverifikasi.');

            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless(Hash::check($password, $lockedUser->password), 403, 'Kata sandi tidak sesuai.');
            $factor = AdminMfaFactor::query()->where('user_id', $user->id)->lockForUpdate()->first();
            abort_unless($factor && $this->mfa->consumeFreshTotp($factor, $code), 403, 'Kode authenticator tidak valid atau sudah digunakan.');

            DB::table('admin_step_up_grants')->insert([
                'user_id' => $user->id,
                'grant_hash' => hash('sha256', $rawGrant),
                'credential_hash' => $credentialHash,
                'action' => $action,
                'target_type' => $targetType,
                'target_id' => $targetId === null ? null : (string) $targetId,
                'parameters_hash' => $this->parametersHash($parameters),
                'reason' => trim($reason),
                'expires_at' => $expiresAt,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->audit->record($lockedUser, 'admin.step_up.issued', 'success', $targetType, $targetId, metadata: [
                'credential_type' => $credentialType,
                'reason_code' => 'fresh_password_and_totp',
            ]);
        });

        return ['grant' => $rawGrant, 'expires_at' => $expiresAt->toIso8601String()];
    }

    /** Consume a grant once; callers must still apply their own authorization and mutation transaction. */
    public function consume(
        User $user,
        string $credentialType,
        string $credentialIdentifier,
        string $grant,
        string $action,
        ?string $targetType,
        int|string|null $targetId,
        array $parameters,
    ): void {
        $credentialHash = AdminMfaService::credentialHash($credentialType, $credentialIdentifier);

        DB::transaction(function () use ($user, $credentialType, $credentialHash, $grant, $action, $targetType, $targetId, $parameters): void {
            $row = DB::table('admin_step_up_grants')
                ->where('grant_hash', hash('sha256', $grant))
                ->lockForUpdate()
                ->first();

            $valid = $user->is_active
                && $user->hasRole('admin')
                && $row
                && (int) $row->user_id === (int) $user->id
                && hash_equals($row->credential_hash, $credentialHash)
                && $row->action === $action
                && $row->target_type === $targetType
                && $row->target_id === ($targetId === null ? null : (string) $targetId)
                && hash_equals($row->parameters_hash, $this->parametersHash($parameters))
                && $row->consumed_at === null
                && now()->lt($row->expires_at)
                && DB::table('admin_verified_credentials')->where('credential_hash', $credentialHash)->whereNull('revoked_at')->exists();
            abort_unless($valid, 403, 'Otorisasi ulang tidak valid, kedaluwarsa, atau sudah digunakan.');

            DB::table('admin_step_up_grants')->where('id', $row->id)->update([
                'consumed_at' => now(),
                'updated_at' => now(),
            ]);

            $this->audit->record($user, 'admin.step_up.consumed', 'success', $targetType, $targetId, metadata: [
                'credential_type' => $credentialType,
            ]);
        });
    }

    public function invalidateUserGrants(User $user): void
    {
        DB::table('admin_step_up_grants')
            ->where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now(), 'updated_at' => now()]);
    }

    private function parametersHash(array $parameters): string
    {
        return hash('sha256', json_encode($this->sortRecursively($parameters), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    private function sortRecursively(array $value): array
    {
        foreach ($value as &$item) {
            if (is_array($item)) {
                $item = $this->sortRecursively($item);
            }
        }
        unset($item);
        if (! array_is_list($value)) {
            ksort($value);
        }

        return $value;
    }
}
