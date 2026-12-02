<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AcademicYearAndSubjectMigrationTest extends TestCase
{
    private int $schoolId;

    private int $classId;

    private int $userId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dropTables();
        $this->createLegacySchema();
        $this->insertLegacyRows();
    }

    protected function tearDown(): void
    {
        $this->dropTables();
        parent::tearDown();
    }

    public function test_migrations_backfill_year_links_preserve_legacy_values_and_add_subject_tables(): void
    {
        $this->runMigration('2026_11_23_080000_create_academic_years_table.php');
        $this->runMigration('2026_11_23_080100_link_classes_and_members_to_academic_years.php');
        $this->runMigration('2026_11_23_080200_create_subjects_table.php');
        $this->runMigration('2026_11_23_080300_create_class_subjects_table.php');

        $academicYear = DB::table('academic_years')
            ->where('school_id', $this->schoolId)
            ->where('name', '2026/2027')
            ->first();
        $class = DB::table('classes')->where('id', $this->classId)->first();
        $member = DB::table('class_members')->where('class_id', $this->classId)->first();

        $this->assertNotNull($academicYear);
        $this->assertTrue((bool) $academicYear->is_current);
        $this->assertSame('2026/2027', $class->academic_year);
        $this->assertSame((int) $academicYear->id, (int) $class->academic_year_id);
        $this->assertSame('2026/2027', $member->academic_year);
        $this->assertSame((int) $academicYear->id, (int) $member->academic_year_id);
        $this->assertTrue(Schema::hasTable('subjects'));
        $this->assertTrue(Schema::hasTable('class_subjects'));
        $this->assertTrue(Schema::hasColumn('class_subjects', 'school_id'));
    }

    public function test_migration_refuses_to_backfill_mismatched_membership_years(): void
    {
        DB::table('class_members')->where('class_id', $this->classId)->update([
            'academic_year' => '2025/2026',
        ]);

        $migration = require base_path('database/migrations/2026_11_23_080000_create_academic_years_table.php');

        try {
            $migration->up();
            $this->fail('Expected the migration to stop on mismatched year data.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('do not match their class', $exception->getMessage());
        }

        $this->assertFalse(Schema::hasTable('academic_years'));
        $this->assertSame('2025/2026', DB::table('class_members')->where('class_id', $this->classId)->value('academic_year'));
    }

    public function test_only_one_current_year_can_be_set_for_a_school(): void
    {
        $this->runMigration('2026_11_23_080000_create_academic_years_table.php');

        $this->expectException(QueryException::class);
        DB::table('academic_years')->insert([
            'school_id' => $this->schoolId,
            'name' => '2027/2028',
            'is_current' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_database_rejects_a_class_subject_assignment_across_schools(): void
    {
        $this->runMigration('2026_11_23_080000_create_academic_years_table.php');
        $this->runMigration('2026_11_23_080100_link_classes_and_members_to_academic_years.php');
        $this->runMigration('2026_11_23_080200_create_subjects_table.php');
        $this->runMigration('2026_11_23_080300_create_class_subjects_table.php');

        $otherSchoolId = DB::table('schools')->insertGetId([
            'name' => 'Other test school',
            'code' => 'OTHER001',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherSubjectId = DB::table('subjects')->insertGetId([
            'school_id' => $otherSchoolId,
            'code' => 'SCI',
            'name' => 'Science',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->expectException(QueryException::class);
        DB::table('class_subjects')->insert([
            'school_id' => $this->schoolId,
            'class_id' => $this->classId,
            'subject_id' => $otherSubjectId,
            'is_active' => true,
            'sort_order' => 0,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createLegacySchema(): void
    {
        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('name');
            $table->string('email');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->constrained('schools')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('grade_level', 30);
            $table->string('academic_year', 20);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('class_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('member_role', 20);
            $table->string('academic_year', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
        });
    }

    private function insertLegacyRows(): void
    {
        $now = now();
        $this->schoolId = DB::table('schools')->insertGetId([
            'name' => 'Pilot test school',
            'code' => 'AKS001',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->userId = DB::table('users')->insertGetId([
            'school_id' => $this->schoolId,
            'name' => 'Test student',
            'email' => 'migration-test@example.test',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->classId = DB::table('classes')->insertGetId([
            'school_id' => $this->schoolId,
            'name' => 'VII A',
            'grade_level' => 'VII',
            'academic_year' => '2026/2027',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        DB::table('class_members')->insert([
            'class_id' => $this->classId,
            'school_id' => $this->schoolId,
            'user_id' => $this->userId,
            'member_role' => 'student',
            'academic_year' => '2026/2027',
            'is_active' => true,
            'joined_at' => $now,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    private function runMigration(string $file): void
    {
        $migration = require base_path('database/migrations/'.$file);
        $migration->up();
    }

    private function dropTables(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'class_subjects',
            'subjects',
            'class_members',
            'classes',
            'academic_years',
            'users',
            'schools',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }
}
