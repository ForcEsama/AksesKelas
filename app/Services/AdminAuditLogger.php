<?php

namespace App\Services;

use App\Models\AdminAuditEvent;
use App\Models\User;
use Illuminate\Support\Str;

class AdminAuditLogger
{
    private const SAFE_METADATA_KEYS = [
        'channel', 'credential_type', 'target_count', 'status_before', 'status_after', 'reason_code',
    ];

    /**
     * Append an allowlisted administrative event. Call inside the transaction of a required mutation.
     * Metadata is reduced to non-secret operational fields before persistence.
     */
    public function record(
        ?User $actor,
        string $action,
        string $outcome,
        ?string $targetType = null,
        int|string|null $targetId = null,
        ?string $reason = null,
        array $metadata = [],
    ): AdminAuditEvent {
        return AdminAuditEvent::query()->create([
            'actor_id' => $actor?->id,
            'actor_role' => $actor?->activeRole()?->slug,
            'school_id' => $actor?->school_id,
            'action' => Str::limit($action, 120, ''),
            'target_type' => $targetType ? Str::limit($targetType, 100, '') : null,
            'target_id' => $targetId === null ? null : (string) $targetId,
            // Persist only a reason code; free-form text could contain credentials or personal data.
            'reason' => $this->safeReasonCode($reason),
            'outcome' => Str::limit($outcome, 24, ''),
            'correlation_id' => (string) request()->attributes->get('correlation_id', Str::uuid()),
            'metadata' => array_intersect_key($metadata, array_flip(self::SAFE_METADATA_KEYS)),
            'created_at' => now(),
        ]);
    }

    private function safeReasonCode(?string $reason): ?string
    {
        if ($reason === null) {
            return null;
        }

        $reason = strtoupper(trim($reason));

        return preg_match('/^[A-Z0-9_.-]{1,80}$/', $reason) === 1 ? $reason : null;
    }
}
