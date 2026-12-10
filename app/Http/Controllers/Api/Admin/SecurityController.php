<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditEvent;
use App\Models\AdminMfaFactor;
use App\Services\AdminMfaService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
            'mfa' => ['enabled' => (bool) $factor?->enabled_at, 'enrolled_at' => $factor?->enabled_at],
            'current_session_verified' => $currentCredential,
            'session_management_available' => config('session.driver') === 'database',
            'high_impact_actions' => [
                'academic_year_switch' => false,
                'emergency_content' => false,
                'emergency_notification' => false,
                'administrator_transfer' => false,
                'session_revocation' => false,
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
            'action' => ['sometimes', 'string', 'max:120'],
            'outcome' => ['sometimes', 'in:success,denied,failed,challenge_required'],
            'from' => ['sometimes', 'date'],
            'to' => ['sometimes', 'date', 'after_or_equal:from'],
        ]);

        $events = AdminAuditEvent::query()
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

    public function sessions(Request $request): JsonResponse
    {
        if (config('session.driver') !== 'database' || ! DB::getSchemaBuilder()->hasTable('sessions')) {
            return ApiResponse::error('Pengelolaan sesi tidak tersedia pada konfigurasi penyimpanan saat ini.', 409);
        }

        $user = $request->user();
        $sessions = DB::table(config('session.table', 'sessions'))
            ->where('user_id', $user->id)
            ->orderByDesc('last_activity')
            ->limit(50)
            ->get(['last_activity']);

        $tokens = $user->tokens()
            ->orderByDesc('created_at')
            ->limit(50)
            ->get(['name', 'created_at', 'last_used_at', 'expires_at']);

        return ApiResponse::success('Sesi dan token akun saat ini berhasil diambil.', [
            'revocation_available' => false,
            'sessions' => $sessions->map(fn (object $session): array => [
                'type' => 'website',
                'last_activity' => now()->setTimestamp((int) $session->last_activity)->toIso8601String(),
            ]),
            'tokens' => $tokens->map(fn ($token): array => [
                'type' => 'api',
                'label' => $token->name,
                'created_at' => $token->created_at?->toIso8601String(),
                'last_used_at' => $token->last_used_at?->toIso8601String(),
                'expires_at' => $token->expires_at?->toIso8601String(),
            ]),
        ]);
    }
}
