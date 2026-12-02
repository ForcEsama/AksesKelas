<?php

namespace App\Services;

use App\Exceptions\SessionRevocationUnavailable;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AccountAccessRevoker
{
    public function revoke(User $user): void
    {
        $connection = config('database.default');
        $sessionConnection = config('session.connection') ?: $connection;
        $sessionTable = config('session.table');

        if (
            config('session.driver') !== 'database'
            || $sessionConnection !== $connection
            || ! is_string($sessionTable)
            || ! Schema::connection($sessionConnection)->hasTable($sessionTable)
            || ! Schema::connection($sessionConnection)->hasColumn($sessionTable, 'user_id')
        ) {
            throw new SessionRevocationUnavailable(
                'Sesi Website tidak dapat dicabut secara atomik; perubahan status akun dibatalkan.'
            );
        }

        $user->tokens()->delete();
        DB::table($sessionTable)->where('user_id', $user->id)->delete();
    }
}
