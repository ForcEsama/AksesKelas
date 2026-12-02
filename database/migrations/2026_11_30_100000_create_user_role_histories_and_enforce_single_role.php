<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const VALID_ROLES = ['admin', 'teacher', 'student'];

    public function up(): void
    {
        $this->assertCleanRoleData();

        if (Schema::hasTable('user_role_histories')) {
            throw new RuntimeException(
                'user_role_histories already exists while its migration is pending; inspect the table before retrying.'
            );
        }

        Schema::create('user_role_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('old_role_id')->nullable()->constrained('roles')->restrictOnDelete();
            $table->foreignId('new_role_id')->constrained('roles')->restrictOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('changed_at');
            $table->string('reason', 255);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'changed_at'], 'user_role_histories_user_changed_index');
            $table->index(['changed_by', 'changed_at'], 'user_role_histories_actor_changed_index');
        });

        DB::transaction(function (): void {
            DB::table('user_roles')
                ->select(['id', 'user_id', 'role_id', 'created_at'])
                ->orderBy('id')
                ->chunkById(500, function ($assignments): void {
                    foreach ($assignments as $assignment) {
                        DB::table('user_role_histories')->insert([
                            'user_id' => $assignment->user_id,
                            'old_role_id' => null,
                            'new_role_id' => $assignment->role_id,
                            'changed_by' => null,
                            'changed_at' => $assignment->created_at ?? now(),
                            'reason' => 'snapshot_initial_backfill',
                            'created_at' => now(),
                        ]);
                    }
                });
        });

        Schema::table('user_roles', function (Blueprint $table): void {
            $table->unique('user_id', 'user_roles_one_role_per_user_unique');
        });

        DB::statement(
            "ALTER TABLE roles ADD CONSTRAINT roles_slug_allowed_check CHECK (BINARY slug IN (BINARY 'admin', BINARY 'teacher', BINARY 'student'))"
        );
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE roles DROP CHECK roles_slug_allowed_check');

        Schema::table('user_roles', function (Blueprint $table): void {
            $table->dropUnique('user_roles_one_role_per_user_unique');
        });

        // Keep append-only audit records when rolling back role enforcement.
    }

    private function assertCleanRoleData(): void
    {
        $roleSlugs = DB::table('roles')->pluck('slug')->all();
        $missingRoles = array_diff(self::VALID_ROLES, $roleSlugs);
        $invalidRoles = DB::table('roles')
            ->whereRaw("BINARY slug NOT IN (BINARY 'admin', BINARY 'teacher', BINARY 'student')")
            ->exists();
        $invalidAssignments = DB::table('user_roles as ur')
            ->join('roles as r', 'r.id', '=', 'ur.role_id')
            ->whereRaw("BINARY r.slug NOT IN (BINARY 'admin', BINARY 'teacher', BINARY 'student')")
            ->exists();
        $usersWithoutRole = DB::table('users as u')
            ->leftJoin('user_roles as ur', 'ur.user_id', '=', 'u.id')
            ->whereNull('ur.id')
            ->exists();
        $usersWithMultipleRoles = DB::table('user_roles')
            ->select('user_id')
            ->groupBy('user_id')
            ->havingRaw('COUNT(*) > 1')
            ->exists();
        $adminRoleId = DB::table('roles')->where('slug', 'admin')->value('id');
        $adminAssignments = $adminRoleId
            ? DB::table('user_roles')->where('role_id', $adminRoleId)->count()
            : 0;

        if (
            $missingRoles !== []
            || $invalidRoles
            || $invalidAssignments
            || $usersWithoutRole
            || $usersWithMultipleRoles
            || $adminAssignments > 1
        ) {
            throw new RuntimeException(
                'RBAC migration stopped: role preflight found missing/invalid roles, accounts without exactly one role, or multiple global admins. Resolve the data explicitly before retrying.'
            );
        }
    }
};
