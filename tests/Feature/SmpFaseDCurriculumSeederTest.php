<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Evaluation;
use App\Models\LearningMaterial;
use App\Models\Role;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Database\Seeders\SmpFaseDCurriculumSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SmpFaseDCurriculumSeederTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        Schema::disableForeignKeyConstraints();
        $this->dropTables();
        $this->createTables();
        Schema::enableForeignKeyConstraints();
    }

    protected function tearDown(): void
    {
        Schema::disableForeignKeyConstraints();
        $this->dropTables();
        Schema::enableForeignKeyConstraints();
        parent::tearDown();
    }

    public function test_seeder_populates_idempotent_smp_fase_d_subjects_materials_and_evaluations(): void
    {
        $school = School::query()->create([
            'name' => 'SMP Pilot AksesKelas',
            'code' => 'SMP001',
            'is_active' => true,
        ]);

        $year = AcademicYear::query()->create([
            'school_id' => $school->id,
            'name' => '2026/2027',
            'is_current' => true,
            'is_active' => true,
        ]);

        $teacherRole = Role::query()->create(['name' => 'Teacher', 'slug' => 'teacher']);
        $studentRole = Role::query()->create(['name' => 'Student', 'slug' => 'student']);

        $teacher = User::query()->create([
            'school_id' => $school->id,
            'name' => 'Guru Pilot',
            'email' => 'guru-seeder@example.test',
            'password' => bcrypt('not-a-real-password'),
            'is_active' => true,
        ]);
        $teacher->userRoles()->create(['role_id' => $teacherRole->id]);

        $student = User::query()->create([
            'school_id' => $school->id,
            'name' => 'Sinta Pilot',
            'email' => 'sinta-seeder@example.test',
            'password' => bcrypt('not-a-real-password'),
            'is_active' => true,
        ]);
        $student->userRoles()->create(['role_id' => $studentRole->id]);

        $gradeSeven = ClassRoom::query()->create([
            'school_id' => $school->id,
            'name' => 'VII B',
            'grade_level' => 'VII',
            'academic_year' => $year->name,
            'academic_year_id' => $year->id,
            'is_active' => true,
        ]);

        ClassMember::query()->create([
            'class_id' => $gradeSeven->id,
            'school_id' => $school->id,
            'user_id' => $student->id,
            'member_role' => 'student',
            'academic_year' => $year->name,
            'academic_year_id' => $year->id,
            'is_active' => true,
            'joined_at' => now(),
        ]);

        // Run seeder twice to confirm idempotency.
        $this->seed(SmpFaseDCurriculumSeeder::class);
        $this->seed(SmpFaseDCurriculumSeeder::class);

        $this->assertSame(11, Subject::query()->where('school_id', $school->id)->count());
        $this->assertSame(3, ClassRoom::query()->where('school_id', $school->id)->count());
        $this->assertSame(17, LearningMaterial::query()->where('school_id', $school->id)->where('status', 'published')->count());
        $this->assertSame(8, Evaluation::query()->where('school_id', $school->id)->where('status', 'published')->count());

        // Student in VII B sees only Grade VII materials & evaluations, never VIII/IX.
        $this->actingAs($student, 'web')
            ->getJson('/api/student/materials?per_page=20')
            ->assertOk()
            ->assertJsonPath('data.total', 11);

        $this->actingAs($student, 'web')
            ->getJson('/api/student/evaluations')
            ->assertOk()
            ->assertJsonPath('data.pagination.total', 6);

        $mathMaterial = LearningMaterial::query()
            ->where('school_id', $school->id)
            ->where('title', 'Bilangan Bulat dan Bilangan Rasional dalam Kehidupan Sehari-hari')
            ->firstOrFail();

        $this->assertStringContainsString('[VIDEO PEMBELAJARAN]', $mathMaterial->body);
        $this->assertStringContainsString('https://www.youtube.com/watch?v=W5BRnhGJoaw', $mathMaterial->body);
        $this->assertStringContainsString('[MODE SEDERHANA]', $mathMaterial->body);
        $this->assertStringContainsString('Dicky Susanto', $mathMaterial->body);
    }

    private function dropTables(): void
    {
        foreach ([
            'evaluation_answers',
            'evaluation_attempts',
            'evaluation_question_attachments',
            'evaluation_question_options',
            'evaluation_questions',
            'evaluations',
            'learning_material_attachments',
            'learning_materials',
            'class_subjects',
            'class_members',
            'classes',
            'subjects',
            'academic_years',
            'accessibility_preferences',
            'user_roles',
            'roles',
            'users',
            'schools',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function createTables(): void
    {
        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code', 30)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
            $table->unique(['id', 'school_id']);
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug', 50)->unique();
            $table->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->timestamps();
        });
        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('name', 20);
            $table->boolean('is_current')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('code', 30);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('name', 100);
            $table->string('grade_level', 30);
            $table->string('academic_year', 20);
            $table->unsignedBigInteger('academic_year_id');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('class_members', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('user_id');
            $table->string('member_role', 20);
            $table->string('academic_year', 20);
            $table->unsignedBigInteger('academic_year_id');
            $table->boolean('is_active')->default(true);
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
        });
        Schema::create('class_subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('subject_id');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
            $table->unique(['id', 'school_id']);
        });

        (require database_path('migrations/2026_12_01_090000_create_learning_materials_tables.php'))->up();
        (require database_path('migrations/2026_12_05_090000_create_accessibility_preferences_table.php'))->up();
        (require database_path('migrations/2026_12_06_090000_create_evaluation_tables.php'))->up();
    }
}
