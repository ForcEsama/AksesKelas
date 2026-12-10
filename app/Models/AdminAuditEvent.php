<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminAuditEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'actor_id', 'actor_role', 'school_id', 'action', 'target_type', 'target_id',
        'reason', 'outcome', 'correlation_id', 'metadata', 'created_at',
    ];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'created_at' => 'immutable_datetime'];
    }
}
