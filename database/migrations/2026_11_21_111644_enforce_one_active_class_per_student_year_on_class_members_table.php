<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement("
            ALTER TABLE class_members
            ADD COLUMN active_student_user_guard BIGINT UNSIGNED
            GENERATED ALWAYS AS (
                CASE
                    WHEN member_role = 'student' AND is_active = 1
                    THEN user_id
                    ELSE NULL
                END
            ) STORED
        ");

        DB::statement("
            ALTER TABLE class_members
            ADD COLUMN active_student_year_guard VARCHAR(20)
            GENERATED ALWAYS AS (
                CASE
                    WHEN member_role = 'student' AND is_active = 1
                    THEN academic_year
                    ELSE NULL
                END
            ) STORED
        ");

        DB::statement("
            CREATE UNIQUE INDEX class_members_one_active_student_per_year_unique
            ON class_members (
                active_student_user_guard,
                active_student_year_guard
            )
        ");
    }

    public function down(): void
    {
        DB::statement("
            ALTER TABLE class_members
            DROP INDEX class_members_one_active_student_per_year_unique
        ");

        DB::statement("
            ALTER TABLE class_members
            DROP COLUMN active_student_year_guard,
            DROP COLUMN active_student_user_guard
        ");
    }
};