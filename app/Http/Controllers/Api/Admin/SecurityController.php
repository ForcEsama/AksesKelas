<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\SessionRevocationUnavailable;
use App\Http\Controllers\Controller;
use App\Models\AdminAuditEvent;
use App\Models\AdminMfaFactor;
use App\Models\User;
use App\Services\AdminAuditLogger;
use App\Services\AdminMfaService;
use App\Services\AdminSecurityMutationService;
use App\Services\AdminStepUpService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;

class SecurityController extends Controller
{
    public function overview(Request $request): JsonResponse
    {
        $user = $request->user();
        $factor = AdminMfaFactor::query()->where('user_id', $user->id)->first();
        $token = $user->currentAccessToken();
        $credentialType = $token instanceof PersonalAccessToken ? 'api_token' : 'web_session';
        $credentialId = $token instanceof PersonalAccessToken ? (string) $token->getKey() : $request->session()->getId();
        $currentCredential = DB::table('admin_verified_credentials')
            ->where('user_id', $user->id)
            ->where('credential_type', $credentialType)
            ->where('credential_hash', AdminMfaService::credentialHash($credentialType, $credentialId))
            ->whereNull('revoked_at')
            ->exists();

        return ApiResponse::success('Status keamanan administrator berhasil diambil.', [
            'account_id' => $user->id,
            'mfa' => ['enabled' => (bool) $factor?->enabled_at, 'enrolled_at' => $factor?->enabled_at, 'factor_id' => $factor?->id],
            'current_session_verified' => $currentCredential,
            'session_management_available' => $this->databaseSessionStoreAvailable(),
            'high_impact_actions' => [
                'academic_year_switch' => (bool) $factor?->enabled_at,
                'emergency_content' => true,
                'emergency_notification' => false,
                'administrator_transfer' => Schema::hasTable('administrator_transfers') && (bool) $factor?->enabled_at && $this->databaseSessionStoreAvailable(),
                'session_revocation' => $this->databaseSessionStoreAvailable(),
            ],
            'recent_security_events' => AdminAuditEvent::query()
                ->where('actor_id', $user->id)
                ->where('action', 'like', 'admin.%')
                ->latest('created_at')
                ->limit(8)
                ->get(['id', 'action', 'target_type', 'target_id', 'outcome', 'created_at'])
                ->map(fn (AdminAuditEvent $event): array => [
                    'id' => $event->id,
                    'action' => $event->action,
                    'target_type' => $event->target_type,
                    'target_id' => $event->target_id,
                    'outcome' => $event->outcome,
                    'created_at' => $event->created_at?->toIso8601String(),
                ]),
        ]);
    }

    public function auditIndex(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:120'],
            'action' => ['sometimes', 'string', 'max:120'],
            'outcome' => ['sometimes', 'in:success,denied,failed,challenge_required'],
            'scope' => ['sometimes', 'in:all,emergency'],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ]);

        $events = AdminAuditEvent::query()
            ->when(($filters['scope'] ?? 'all') === 'emergency', fn ($query) => $query->where('action', 'like', 'admin.emergency.%'))
            ->when(isset($filters['search']), fn ($query) => $query->where(function ($search) use ($filters): void {
                $term = $filters['search'];
                $search->where('action', 'like', '%'.$term.'%')
                    ->orWhere('target_type', 'like', '%'.$term.'%')
                    ->orWhere('target_id', 'like', '%'.$term.'%')
                    ->orWhere('reason', 'like', '%'.$term.'%')
                    ->orWhere('correlation_id', 'like', '%'.$term.'%');
            }))
            ->when(isset($filters['action']), fn ($query) => $query->where('action', $filters['action']))
            ->when(isset($filters['outcome']), fn ($query) => $query->where('outcome', $filters['outcome']))
            ->when(isset($filters['from']), fn ($query) => $query->whereDate('created_at', '>=', $filters['from']))
            ->when(isset($filters['to']), fn ($query) => $query->whereDate('created_at', '<=', $filters['to']))
            ->latest('created_at')
            ->paginate(25);

        $events->getCollection()->transform(function (AdminAuditEvent $event): array {
            $metadata = collect($event->metadata ?? [])
                ->only(['channel', 'credential_type', 'target_count', 'status_before', 'status_after', 'reason_code'])
                ->all();

            return [
                'id' => $event->id,
                'actor_id' => $event->actor_id,
                'actor_role' => $event->actor_role,
                'school_id' => $event->school_id,
                'action' => $event->action,
                'target_type' => $event->target_type,
                'target_id' => $event->target_id,
                'reason' => $event->reason,
                'outcome' => $event->outcome,
                'correlation_id' => $event->correlation_id,
                'metadata' => $metadata,
                'created_at' => $event->created_at?->toIso8601String(),
            ];
        });

        return ApiResponse::success('Log audit administrator berhasil diambil.', $events);
    }

    public function emergencyActivityIndex(Request $request): JsonResponse
    {
        $request->merge(['scope' => 'emergency']);

        return $this->auditIndex($request);
    }

    public function auditShow(AdminAuditEvent $event): JsonResponse
    {
        return ApiResponse::success('Detail peristiwa audit berhasil diambil.', [
            'id' => $event->id,
            'actor_id' => $event->actor_id,
            'actor_role' => $event->actor_role,
            'school_id' => $event->school_id,
            'action' => $event->action,
            'target_type' => $event->target_type,
            'target_id' => $event->target_id,
            'reason' => $event->reason,
            'outcome' => $event->outcome,
            'correlation_id' => $event->correlation_id,
            'metadata' => collect($event->metadata ?? [])->only([
                'channel', 'credential_type', 'target_count', 'status_before', 'status_after', 'reason_code',
            ])->all(),
            'created_at' => $event->created_at?->toIso8601String(),
        ]);
    }

    public function sessions(Request $request): JsonResponse
    {
        if (! $this->databaseSessionStoreAvailable()) {
            return ApiResponse::error('Pengelolaan sesi tidak tersedia pada konfigurasi penyimpanan saat ini.', 409);
        }

        $user = $request->user();
        $sessions = DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->limit(50)
            ->get(['id', 'last_activity']);

        $tokens = $user->tokens()
            ->orderByDesc('created_at')
            ->limit(50)
            ->get(['id', 'name', 'created_at', 'last_used_at', 'expires_at']);
        $currentToken = $user->currentAccessToken();
        $currentSessionReference = $currentToken instanceof PersonalAccessToken
            ? null
            : hash_hmac('sha256', (string) $request->session()->getId(), (string) config('app.key'));

        return ApiResponse::success('Sesi dan token akun saat ini berhasil diambil.', [
            'revocation_available' => true,
            'account_id' => $user->id,
            'sessions' => $sessions->map(fn (object $session): array => [
                'type' => 'website',
                'reference' => hash_hmac('sha256', (string) $session->id, (string) config('app.key')),
                'is_current' => $currentSessionReference !== null && hash_equals($currentSessionReference, hash_hmac('sha256', (string) $session->id, (string) config('app.key'))),
                'last_activity' => now()->setTimestamp((int) $session->last_activity)->toIso8601String(),
            ]),
            'tokens' => $tokens->map(fn ($token): array => [
                'type' => 'api',
                'id' => $token->id,
                'is_current' => $currentToken instanceof PersonalAccessToken && (int) $currentToken->getKey() === (int) $token->id,
                'label' => $token->name,
                'created_at' => $token->created_at?->toIso8601String(),
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'expires_at' => $token->expires_at?->toIso8601String(),
            ]),
        ]);
    }

    public function userSessions(User $user): JsonResponse
    {
        abort_unless($user->hasRole('student') || $user->hasRole('teacher'), 404);
        abort_unless($this->databaseSessionStoreAvailable(), 409, 'Pengelolaan sesi tidak tersedia.');
        $sessions = DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->limit(50)
            ->get(['id', 'last_activity']);
        $tokens = $user->tokens()->orderByDesc('created_at')->limit(50)->get(['id', 'name', 'created_at', 'last_used_at', 'expires_at']);

        return ApiResponse::success('Sesi akun berhasil diambil.', [
            'revocation_available' => true,
            'sessions' => $sessions->map(fn (object $session): array => [
                'type' => 'website',
                'reference' => hash_hmac('sha256', (string) $session->id, (string) config('app.key')),
                'last_activity' => now()->setTimestamp((int) $session->last_activity)->toIso8601String(),
            ]),
            'tokens' => $tokens->map(fn ($token): array => [
                'type' => 'api', 'id' => $token->id, 'label' => $token->name,
                'created_at' => $token->created_at?->toIso8601String(),
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'expires_at' => $token->expires_at?->toIso8601String(),
            ]),
        ]);
    }

    public function userAccessHistory(User $user): JsonResponse
    {
        abort_unless($user->hasRole('student') || $user->hasRole('teacher'), 404);
        $events = AdminAuditEvent::query()
            ->where('target_type', 'user')
            ->where('target_id', (string) $user->id)
            ->whereIn('action', [
                'admin.user.created',
                'admin.user.updated',
                'user_access.activate',
                'user_access.deactivate',
                'admin.user.api_token_revoked',
                'admin.user.website_session_revoked',
            ])
            ->latest('created_at')
            ->paginate(25);

        $events->getCollection()->transform(fn (AdminAuditEvent $event): array => [
            'id' => $event->id,
            'actor_role' => $event->actor_role,
            'action' => $event->action,
            'reason' => $event->reason,
            'outcome' => $event->outcome,
            'metadata' => collect($event->metadata ?? [])
                ->only(['status_before', 'status_after', 'reason_code', 'target_count'])
                ->all(),
            'created_at' => $event->created_at?->toIso8601String(),
        ]);

        return ApiResponse::success('Riwayat perubahan akses berhasil diambil.', $events);
    }

    public function revokeUserToken(Request $request, User $user, int $tokenId): JsonResponse
    {
        abort_unless($user->hasRole('student') || $user->hasRole('teacher'), 404);
        $data = $request->validate(['step_up_grant' => ['required', 'string', 'size:64'], 'confirmed' => ['required', 'accepted']]);
        [$type, $identifier] = $this->credentialContext($request);
        $parameters = ['confirmed' => true, 'reason_code' => 'SESSION_REVIEW'];
        $target = $user->id.':api:'.$tokenId;

        DB::transaction(function () use ($request, $user, $tokenId, $data, $type, $identifier, $parameters, $target): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($locked->hasRole('student') || $locked->hasRole('teacher'), 404);
            $token = $locked->tokens()->lockForUpdate()->whereKey($tokenId)->firstOrFail();
            app(AdminStepUpService::class)->consume($request->user(), $type, $identifier, $data['step_up_grant'], 'admin.user.session.revoke', 'user_credential', $target, $parameters);
            $token->delete();
            app(AdminAuditLogger::class)->record($request->user(), 'admin.user.api_token_revoked', 'success', 'user', $locked->id, metadata: ['reason_code' => 'SESSION_REVIEW']);
        });

        return ApiResponse::success('Token API pengguna dicabut.');
    }

    public function revokeUserSession(Request $request, User $user, string $reference): JsonResponse
    {
        abort_unless($user->hasRole('student') || $user->hasRole('teacher'), 404);
        abort_unless($this->databaseSessionStoreAvailable(), 409, 'Pengelolaan sesi tidak tersedia.');
        $data = $request->validate(['step_up_grant' => ['required', 'string', 'size:64'], 'confirmed' => ['required', 'accepted']]);
        [$type, $identifier] = $this->credentialContext($request);
        $parameters = ['confirmed' => true, 'reason_code' => 'SESSION_REVIEW'];
        $table = config('session.table', 'sessions');
        $target = $user->id.':web:'.$reference;

        DB::transaction(function () use ($request, $user, $reference, $data, $type, $identifier, $parameters, $table, $target): void {
            $locked = User::query()->lockForUpdate()->findOrFail($user->id);
            abort_unless($locked->hasRole('student') || $locked->hasRole('teacher'), 404);
            $session = DB::table($table)->where('user_id', $locked->id)->orderByDesc('last_activity')->limit(50)->lockForUpdate()->get(['id'])->first(fn (object $row): bool => hash_equals(hash_hmac('sha256', (string) $row->id, (string) config('app.key')), $reference));
            abort_unless($session, 404);
            app(AdminStepUpService::class)->consume($request->user(), $type, $identifier, $data['step_up_grant'], 'admin.user.session.revoke', 'user_credential', $target, $parameters);
            DB::table($table)->where('id', $session->id)->where('user_id', $locked->id)->delete();
            app(AdminAuditLogger::class)->record($request->user(), 'admin.user.website_session_revoked', 'success', 'user', $locked->id, metadata: ['reason_code' => 'SESSION_REVIEW']);
        });

        return ApiResponse::success('Sesi Website pengguna dicabut.');
    }

    public function changePassword(Request $request, AdminSecurityMutationService $mutations): JsonResponse
    {
        $data = $request->validate([
            'step_up_grant' => ['required', 'string', 'size:64'],
            'password' => ['required', 'string', 'min:12', 'max:255', 'confirmed'],
        ]);
        try {
            $mutations->changePassword($request, $data['step_up_grant'], $data['password']);
        } catch (SessionRevocationUnavailable $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return ApiResponse::success('Kata sandi administrator diperbarui. Masuk kembali pada perangkat yang diperlukan.', [
            'reauthentication_required' => true,
        ])->header('Cache-Control', 'no-store, private');
    }

    public function beginAuthenticatorReplacement(Request $request, AdminSecurityMutationService $mutations): JsonResponse
    {
        $data = $request->validate(['step_up_grant' => ['required', 'string', 'size:64']]);
        $result = $mutations->beginAuthenticatorReplacement($request, $data['step_up_grant']);

        return ApiResponse::success('Authenticator pengganti siap dikonfirmasi.', $result)
            ->header('Cache-Control', 'no-store, private');
    }

    public function confirmAuthenticatorReplacement(Request $request, AdminSecurityMutationService $mutations): JsonResponse
    {
        $data = $request->validate([
            'step_up_grant' => ['required', 'string', 'size:64'],
            'code' => ['required', 'string', 'min:6', 'max:32'],
        ]);
        try {
            $result = $mutations->confirmAuthenticatorReplacement($request, $data['step_up_grant'], $data['code']);
        } catch (SessionRevocationUnavailable $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return ApiResponse::success('Authenticator pengganti aktif. Recovery code baru hanya ditampilkan satu kali.', $result)
            ->header('Cache-Control', 'no-store, private');
    }

    public function regenerateRecoveryCodes(Request $request, AdminSecurityMutationService $mutations): JsonResponse
    {
        $data = $request->validate(['step_up_grant' => ['required', 'string', 'size:64']]);
        try {
            $result = $mutations->regenerateRecoveryCodes($request, $data['step_up_grant']);
        } catch (SessionRevocationUnavailable $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return ApiResponse::success('Recovery code baru dibuat. Simpan salinannya; kode hanya ditampilkan satu kali.', $result)
            ->header('Cache-Control', 'no-store, private');
    }

    public function revokeOwnToken(Request $request, int $tokenId): JsonResponse
    {
        $data = $request->validate([
            'step_up_grant' => ['required', 'string', 'size:64'],
            'confirmed' => ['required', 'accepted'],
        ]);
        $user = $request->user();
        $current = $user->currentAccessToken();
        abort_if($current instanceof PersonalAccessToken && (int) $current->getKey() === $tokenId, 409, 'Token yang sedang digunakan tidak dapat dicabut melalui aksi individual.');
        [$type, $identifier] = $this->credentialContext($request);
        $parameters = ['confirmed' => true, 'reason_code' => 'SESSION_REVIEW'];

        DB::transaction(function () use ($user, $tokenId, $data, $type, $identifier, $parameters): void {
            $lockedUser = User::query()->lockForUpdate()->findOrFail($user->id);
            $token = $lockedUser->tokens()->lockForUpdate()->whereKey($tokenId)->firstOrFail();
            app(AdminStepUpService::class)->consume($user, $type, $identifier, $data['step_up_grant'], 'admin.session.revoke', 'api_token', $token->id, $parameters);
            $token->delete();
            DB::table('admin_verified_credentials')->where('user_id', $user->id)->where('credential_hash', AdminMfaService::credentialHash('api_token', (string) $token->id))->update(['revoked_at' => now(), 'updated_at' => now()]);
            DB::table('admin_step_up_grants')->where('user_id', $user->id)->where('credential_hash', AdminMfaService::credentialHash('api_token', (string) $token->id))->whereNull('consumed_at')->update(['consumed_at' => now(), 'updated_at' => now()]);
            app(AdminAuditLogger::class)->record($user, 'admin.session.token_revoked', 'success', 'api_token', $token->id, metadata: ['reason_code' => 'SESSION_REVIEW']);
        });

        return ApiResponse::success('Token API dicabut.');
    }

    public function revokeOwnSession(Request $request, string $reference): JsonResponse
    {
        $data = $request->validate([
            'step_up_grant' => ['required', 'string', 'size:64'],
            'confirmed' => ['required', 'accepted'],
        ]);
        abort_unless($this->databaseSessionStoreAvailable(), 409, 'Pengelolaan sesi tidak tersedia.');
        $user = $request->user();
        $table = config('session.table', 'sessions');
        $currentReference = hash_hmac('sha256', (string) $request->session()->getId(), (string) config('app.key'));
        abort_if(hash_equals($currentReference, $reference), 409, 'Sesi yang sedang digunakan tidak dapat dicabut melalui aksi individual.');
        [$type, $identifier] = $this->credentialContext($request);
        $parameters = ['confirmed' => true, 'reason_code' => 'SESSION_REVIEW'];

        DB::transaction(function () use ($user, $table, $reference, $data, $type, $identifier, $parameters): void {
            $session = DB::table($table)->where('user_id', $user->id)->orderByDesc('last_activity')->limit(50)->lockForUpdate()->get(['id'])->first(fn (object $row): bool => hash_equals(hash_hmac('sha256', (string) $row->id, (string) config('app.key')), $reference));
            abort_unless($session, 404);
            app(AdminStepUpService::class)->consume($user, $type, $identifier, $data['step_up_grant'], 'admin.session.revoke', 'web_session', $reference, $parameters);
            DB::table($table)->where('id', $session->id)->where('user_id', $user->id)->delete();
            $credentialHash = AdminMfaService::credentialHash('web_session', (string) $session->id);
            DB::table('admin_verified_credentials')->where('user_id', $user->id)->where('credential_hash', $credentialHash)->update(['revoked_at' => now(), 'updated_at' => now()]);
            DB::table('admin_step_up_grants')->where('user_id', $user->id)->where('credential_hash', $credentialHash)->whereNull('consumed_at')->update(['consumed_at' => now(), 'updated_at' => now()]);
            app(AdminAuditLogger::class)->record($user, 'admin.session.website_revoked', 'success', 'web_session', $reference, metadata: ['reason_code' => 'SESSION_REVIEW']);
        });

        return ApiResponse::success('Sesi Website dicabut.');
    }

    public function revokeOtherSessions(Request $request): JsonResponse
    {
        $data = $request->validate([
            'step_up_grant' => ['required', 'string', 'size:64'],
            'confirmed' => ['required', 'accepted'],
        ]);
        abort_unless($this->databaseSessionStoreAvailable(), 409, 'Pengelolaan sesi tidak tersedia.');
        $user = $request->user();
        $token = $user->currentAccessToken();
        $credentialType = $token instanceof PersonalAccessToken ? 'api_token' : 'web_session';
        $credentialId = $token instanceof PersonalAccessToken ? (string) $token->getKey() : (string) $request->session()->getId();
        $credentialHash = AdminMfaService::credentialHash($credentialType, $credentialId);
        $parameters = ['confirmed' => true, 'reason_code' => 'SESSION_REVIEW'];
        $table = config('session.table', 'sessions');

        $counts = DB::transaction(function () use ($request, $user, $data, $credentialType, $credentialId, $credentialHash, $parameters, $table, $token): array {
            app(AdminStepUpService::class)->consume($user, $credentialType, $credentialId, $data['step_up_grant'], 'admin.session.revoke_others', 'user', $user->id, $parameters);

            $sessionsQuery = DB::table($table)->where('user_id', $user->id);
            if ($credentialType === 'web_session') {
                $sessionsQuery->where('id', '!=', $request->session()->getId());
            }
            $sessions = $sessionsQuery->delete();

            $tokensQuery = $user->tokens();
            if ($credentialType === 'api_token') {
                $tokensQuery->where('id', '!=', $token->getKey());
            }
            $tokens = $tokensQuery->delete();

            DB::table('admin_verified_credentials')
                ->where('user_id', $user->id)
                ->where('credential_hash', '!=', $credentialHash)
                ->whereNull('revoked_at')
                ->update(['revoked_at' => now(), 'updated_at' => now()]);
            DB::table('admin_step_up_grants')
                ->where('user_id', $user->id)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now(), 'updated_at' => now()]);
            app(AdminAuditLogger::class)->record($user, 'admin.session.other_credentials_revoked', 'success', 'user', $user->id, metadata: ['target_count' => $sessions + $tokens, 'reason_code' => 'SESSION_REVIEW']);

            return ['sessions' => $sessions, 'tokens' => $tokens];
        });

        return ApiResponse::success('Sesi dan token lain telah dicabut.', $counts);
    }

    private function credentialContext(Request $request): array
    {
        $token = $request->user()->currentAccessToken();

        return $token instanceof PersonalAccessToken
            ? ['api_token', (string) $token->getKey()]
            : ['web_session', (string) $request->session()->getId()];
    }

    private function databaseSessionStoreAvailable(): bool
    {
        $connection = config('session.connection') ?: config('database.default');
        $table = config('session.table', 'sessions');

        try {
            return config('session.driver') === 'database'
                && $connection === config('database.default')
                && is_string($table)
                && DB::getSchemaBuilder()->hasTable($table)
                && DB::getSchemaBuilder()->hasColumn($table, 'user_id');
        } catch (\Throwable) {
            return false;
        }
    }
}
