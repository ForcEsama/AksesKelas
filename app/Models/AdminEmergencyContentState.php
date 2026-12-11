<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminEmergencyContentState extends Model
{
    protected $fillable = [
        'resource_type', 'resource_id', 'is_restricted', 'reason', 'changed_by',
    ];

    protected function casts(): array
    {
        return ['is_restricted' => 'boolean'];
    }
}
