<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AdminMfaFactor extends Model
{
    protected $fillable = [
        'user_id',
        'secret_encrypted',
        'pending_secret_encrypted',
        'pending_expires_at',
        'enabled_at',
        'last_totp_step',
    ];

    protected function casts(): array
    {
        return [
            'pending_expires_at' => 'immutable_datetime',
            'enabled_at' => 'immutable_datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function recoveryCodes(): HasMany
    {
        return $this->hasMany(AdminMfaRecoveryCode::class, 'factor_id');
    }
}
