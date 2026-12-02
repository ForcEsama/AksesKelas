<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Student',
                'slug' => 'student',
                'description' => 'Pengguna siswa AksesKelas.',
            ],
            [
                'name' => 'Teacher',
                'slug' => 'teacher',
                'description' => 'Pengguna guru AksesKelas.',
            ],
            [
                'name' => 'Admin',
                'slug' => 'admin',
                'description' => 'Administrator utama AksesKelas dengan akses global.',
            ],
        ];

        foreach ($roles as $role) {
            DB::table('roles')->updateOrInsert(
                ['slug' => $role['slug']],
                array_merge($role, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}