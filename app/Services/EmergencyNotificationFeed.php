<?php

namespace App\Services;

use App\Models\AdminEmergencyNotificationRecipient;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class EmergencyNotificationFeed
{
    /** Return only published emergency notices explicitly snapshotted for this user. */
    public function forUser(int $userId): Collection
    {
        if (! Schema::hasTable('admin_emergency_notification_recipients') || ! Schema::hasTable('admin_emergency_notifications')) {
            return collect();
        }

        return AdminEmergencyNotificationRecipient::query()
            ->where('user_id', $userId)
            ->whereHas('notification', fn ($query) => $query->where('status', 'published')->whereNotNull('published_at'))
            ->with('notification:id,title,body,published_at,status')
            ->latest('created_at')->limit(20)->get()
            ->map(fn (AdminEmergencyNotificationRecipient $recipient): array => [
                'key' => 'emergency:'.$recipient->notification_id,
                'category' => 'emergency',
                'title' => $recipient->notification->title,
                'message' => $recipient->notification->body,
                'target_id' => $recipient->notification_id,
                'timestamp' => $recipient->notification->published_at?->toIso8601String(),
                'is_read' => $recipient->read_at !== null,
            ]);
    }

    /** Mark only an existing per-user delivery read; arbitrary IDs cannot affect other recipients. */
    public function markRead(int $userId, string $key): bool
    {
        if (! preg_match('/^emergency:(\d+)$/', $key, $match) || ! Schema::hasTable('admin_emergency_notification_recipients')) {
            return false;
        }

        return AdminEmergencyNotificationRecipient::query()
            ->where('user_id', $userId)->where('notification_id', (int) $match[1])
            ->whereNull('read_at')->update(['read_at' => now(), 'updated_at' => now()]) > 0;
    }
}
