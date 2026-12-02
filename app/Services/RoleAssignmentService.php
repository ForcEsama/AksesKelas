<?php

namespace App\Services;

use App\Exceptions\RoleAssignmentConflict;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRole;
use App\Models\UserRoleHistory;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class RoleAssignmentService
{
    /**
     * Replace the current role, append an audit event, and revoke every session
     * credential in the same database transaction.
     */
    public function change(
        User $target,
        string $roleSlug,
        ?User $actor,
        string $reason,
    ): bool {
        if (! in_array($roleSlug, Role::VALID_SLUGS, true)) {
            throw new RoleAssignmentConflict('Role yang diminta tidak diizinkan.');
        }

        $this->assertSessionInvalidationIsAtomic();

        try {
            return DB::transaction(function () use ($target, $roleSlug, $actor, $reason): bool {
                $lockedUser = User::query()->lockForUpdate()->findOrFail($target->getKey());
                $newRole = Role::query()->where('slug', $roleSlug)->lockForUpdate()->first();

                if (! $newRole) {
                    throw new RoleAssignmentConflict('Role yang diminta belum terdaftar.');
                }

                $assignments = UserRole::query()
                    ->where('user_id', $lockedUser->id)
                    ->with('role')
                    ->lockForUpdate()
                    ->get();

                if ($assignments->count() > 1) {
                    throw new RoleAssignmentConflict('Akun memiliki lebih dari satu assignment role. Periksa data sebelum mengubahnya.');
                }

                $current = $assignments->first();
                if ($current?->role_id === $newRole->id) {
                    return false;
                }

                if ($lockedUser->classMemberships()->where('is_active', true)->exists()) {
                    throw new RoleAssignmentConflict('Akhiri keanggotaan kelas aktif sebelum mengubah role akun.');
                }

                if ($roleSlug === 'admin') {
                    $anotherAdminExists = UserRole::query()
                        ->where('role_id', $newRole->id)
                        ->where('user_id', '!=', $lockedUser->id)
                        ->exists();

                    if ($anotherAdminExists) {
                        throw new RoleAssignmentConflict('Admin global sudah ditetapkan ke akun lain.');
                    }
                }

                if ($current) {
                    $oldRoleId = $current->role_id;
                    $current->update(['role_id' => $newRole->id]);
                } else {
                    $oldRoleId = null;
                    UserRole::query()->create([
                        'user_id' => $lockedUser->id,
                        'role_id' => $newRole->id,
                    ]);
                }

                UserRoleHistory::query()->create([
                    'user_id' => $lockedUser->id,
                    'old_role_id' => $oldRoleId,
                    'new_role_id' => $newRole->id,
                    'changed_by' => $actor?->id,
                    'changed_at' => now(),
                    'reason' => trim($reason),
                    'created_at' => now(),
                ]);

                $lockedUser->tokens()->delete();
                DB::table(config('session.table'))
                    ->where('user_id', $lockedUser->id)
                    ->delete();

                return true;
            });
        } catch (QueryException $exception) {
            if (in_array((string) $exception->getCode(), ['23000', '23505'], true)) {
                throw new RoleAssignmentConflict(
                    'Perubahan role bertabrakan dengan assignment lain. Muat ulang data dan coba kembali.',
                    previous: $exception,
                );
            }

            throw $exception;
        }
    }

    private function assertSessionInvalidationIsAtomic(): void
    {
        $defaultConnection = config('database.default');
        $sessionConnection = config('session.connection') ?: $defaultConnection;
        $sessionTable = config('session.table');

        if (
            config('session.driver') !== 'database'
            || $sessionConnection !== $defaultConnection
            || ! is_string($sessionTable)
            || ! Schema::connection($sessionConnection)->hasTable($sessionTable)
            || ! Schema::connection($sessionConnection)->hasColumn($sessionTable, 'user_id')
        ) {
            throw new RoleAssignmentConflict(
                'Role tidak dapat diubah karena seluruh session pengguna tidak dapat dicabut secara atomik.'
            );
        }
    }
}
