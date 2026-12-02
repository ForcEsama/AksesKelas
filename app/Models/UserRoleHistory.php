<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class UserRoleHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'old_role_id',
        'new_role_id',
        'changed_by',
        'changed_at',
        'reason',
        'created_at',
    ];

    protected function casts(): array
    {
        return ['changed_at' => 'datetime', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Role history is append-only.'));
        static::deleting(fn () => throw new LogicException('Role history is append-only.'));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function oldRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'old_role_id');
    }

    public function newRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'new_role_id');
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
