
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $adminRoleId = DB::table('roles')
            ->where('slug', 'admin')
            ->value('id');

        if (! $adminRoleId) {
            throw new RuntimeException('Role admin tidak ditemukan.');
        }

        $existingAdmins = DB::table('user_roles')
            ->where('role_id', $adminRoleId)
            ->count();

        if ($existingAdmins > 1) {
            throw new RuntimeException(
                'Terdapat lebih dari satu pengguna dengan role admin.'
            );
        }

        Schema::table('user_roles', function (Blueprint $table) use ($adminRoleId) {
            $table->unsignedTinyInteger('admin_role_guard')
                ->nullable()
                ->storedAs("CASE WHEN role_id = {$adminRoleId} THEN 1 ELSE NULL END");

            $table->unique(
                'admin_role_guard',
                'user_roles_single_admin_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('user_roles', function (Blueprint $table) {
            $table->dropUnique('user_roles_single_admin_unique');
            $table->dropColumn('admin_role_guard');
        });
    }
};
