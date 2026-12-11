<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdminEmergencyNotification extends Model
{
    protected $fillable = [
        'school_id', 'title', 'body', 'recipient_type', 'recipient_id', 'recipient_ids',
        'status', 'reason', 'created_by', 'published_at', 'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'recipient_ids' => 'array',
            'published_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(AdminEmergencyNotificationRecipient::class, 'notification_id');
    }
}
