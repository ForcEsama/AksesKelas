<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdminMfaRecoveryCode extends Model
{
    protected $fillable = ['factor_id', 'code_hash', 'consumed_at'];

    protected function casts(): array
    {
        return ['consumed_at' => 'immutable_datetime'];
    }

    public function factor(): BelongsTo
    {
        return $this->belongsTo(AdminMfaFactor::class, 'factor_id');
    }
}
