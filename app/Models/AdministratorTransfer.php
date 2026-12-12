<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdministratorTransfer extends Model
{
    protected $fillable = [
        'initiated_by',
        'recipient_user_id',
        'school_id',
        'status',
        'reason',
        'impact_snapshot',
        'preview_hash',
        'active_lock',
        'expires_at',
        'accepted_at',
        'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'impact_snapshot' => 'array',
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function initiator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'initiated_by');
    }

    public function recipient(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recipient_user_id');
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
