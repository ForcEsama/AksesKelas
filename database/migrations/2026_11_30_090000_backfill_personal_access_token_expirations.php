<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('personal_access_tokens')) {
            throw new RuntimeException('Personal access token table is missing.');
        }

        $tokensWithoutCreationTime = DB::table('personal_access_tokens')
            ->whereNull('expires_at')
            ->whereNull('created_at')
            ->exists();

        if ($tokensWithoutCreationTime) {
            throw new RuntimeException(
                'Token expiry backfill stopped because a legacy token has no creation time.'
            );
        }

        $futureDatedTokens = DB::table('personal_access_tokens')
            ->whereNull('expires_at')
            ->where('created_at', '>', now())
            ->exists();

        if ($futureDatedTokens) {
            throw new RuntimeException(
                'Token expiry backfill stopped because a legacy token has a future creation time.'
            );
        }

        DB::transaction(function (): void {
            DB::table('personal_access_tokens')
                ->select(['id', 'created_at'])
                ->whereNull('expires_at')
                ->orderBy('id')
                ->chunkById(500, function ($tokens): void {
                    foreach ($tokens as $token) {
                        DB::table('personal_access_tokens')
                            ->where('id', $token->id)
                            ->whereNull('expires_at')
                            ->update([
                                'expires_at' => CarbonImmutable::parse($token->created_at)
                                    ->addDays(30),
                            ]);
                    }
                });
        });
    }

    public function down(): void
    {
        // Clearing expiry would restore indefinite validity to previously issued tokens.
    }
};
