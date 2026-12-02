<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->assertCleanRelationships();

        if (Schema::hasColumn('class_members', 'school_id')) {
            throw new RuntimeException(
                'class_members.school_id already exists while its migration is pending; inspect the column before retrying.'
            );
        }

        Schema::table('class_members', function (Blueprint $table): void {
            $table->unsignedBigInteger('school_id')->nullable()->after('class_id');
        });

        DB::statement(
            'UPDATE class_members AS cm INNER JOIN classes AS c ON c.id = cm.class_id SET cm.school_id = c.school_id'
        );

        if (DB::table('class_members')->whereNull('school_id')->exists()) {
            throw new RuntimeException(
                'School relationship migration stopped because a class membership could not be linked to a school.'
            );
        }

        Schema::table('academic_years', function (Blueprint $table): void {
            $table->unique(['school_id', 'id'], 'academic_years_school_id_id_unique');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->unique(['id', 'school_id'], 'users_id_school_unique');
        });

        Schema::table('classes', function (Blueprint $table): void {
            $table->index(['school_id', 'academic_year_id'], 'classes_school_year_index');
            $table->foreign(['school_id', 'academic_year_id'], 'classes_school_academic_year_foreign')
                ->references(['school_id', 'id'])
                ->on('academic_years')
                ->restrictOnDelete();
        });

        Schema::table('class_members', function (Blueprint $table): void {
            $table->unsignedBigInteger('school_id')->nullable(false)->change();
            $table->index(['class_id', 'school_id'], 'class_members_class_school_index');
            $table->index(['user_id', 'school_id'], 'class_members_user_school_index');
            $table->foreign(['class_id', 'school_id'], 'class_members_class_school_foreign')
                ->references(['id', 'school_id'])
                ->on('classes')
                ->restrictOnDelete();
            $table->foreign(['user_id', 'school_id'], 'class_members_user_school_foreign')
                ->references(['id', 'school_id'])
                ->on('users')
                ->restrictOnDelete();
        });

        Schema::table('class_members', function (Blueprint $table): void {
            $table->dropForeign('class_members_class_year_foreign');
            $table->foreign(['class_id', 'academic_year_id'], 'class_members_class_year_foreign')
                ->references(['id', 'academic_year_id'])
                ->on('classes')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('class_members', function (Blueprint $table): void {
            $table->dropForeign('class_members_user_school_foreign');
            $table->dropForeign('class_members_class_school_foreign');
            $table->dropForeign('class_members_class_year_foreign');
            $table->foreign(['class_id', 'academic_year_id'], 'class_members_class_year_foreign')
                ->references(['id', 'academic_year_id'])
                ->on('classes')
                ->cascadeOnDelete();
            $table->dropIndex('class_members_class_school_index');
            $table->dropIndex('class_members_user_school_index');
            $table->dropColumn('school_id');
        });

        Schema::table('classes', function (Blueprint $table): void {
            $table->dropForeign('classes_school_academic_year_foreign');
            $table->dropIndex('classes_school_year_index');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique('users_id_school_unique');
        });

        Schema::table('academic_years', function (Blueprint $table): void {
            $table->dropUnique('academic_years_school_id_id_unique');
        });
    }

    private function assertCleanRelationships(): void
    {
        $mismatches = DB::selectOne(<<<'SQL'
            SELECT
                (SELECT COUNT(*) FROM classes c
                    JOIN academic_years ay ON ay.id = c.academic_year_id
                    WHERE c.school_id <> ay.school_id) AS class_year_school,
                (SELECT COUNT(*) FROM class_members cm
                    JOIN users u ON u.id = cm.user_id
                    JOIN classes c ON c.id = cm.class_id
                    WHERE u.school_id IS NULL OR u.school_id <> c.school_id) AS membership_school,
                (SELECT COUNT(*) FROM class_members cm
                    JOIN classes c ON c.id = cm.class_id
                    WHERE cm.academic_year_id <> c.academic_year_id
                       OR cm.academic_year <> c.academic_year) AS membership_year,
                (SELECT COUNT(*) FROM class_members cm
                    JOIN user_roles ur ON ur.user_id = cm.user_id
                    JOIN roles r ON r.id = ur.role_id
                    WHERE cm.is_active = 1 AND cm.member_role <> r.slug) AS active_membership_role
        SQL);

        if (array_sum(array_map('intval', (array) $mismatches)) > 0) {
            throw new RuntimeException(
                'School relationship migration stopped: class, year, user school, or active membership role data is inconsistent. Review aggregate preflight results before retrying.'
            );
        }
    }
};
