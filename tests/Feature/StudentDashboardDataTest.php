<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentDashboardDataTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        $this->createTables();
        foreach (Role::VALID_SLUGS as $slug) {
            Role::query()->create(['name' => ucfirst($slug), 'slug' => $slug]);
        }
    }

    protected function tearDown(): void
    {
        foreach ([
            'evaluation_attempts',
            'evaluations',
            'learning_materials',
            'class_subjects',
            'subjects',
            'class_members',
            'classes',
            'academic_years',
            'schools',
            'user_roles',
            'roles',
            'accessibility_preferences',
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_student_dashboard_api_computes_real_metrics_tasks_recommendations_and_progress(): void
    {
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'SMPN 1 Nusantara',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $academicYearId = DB::table('academic_years')->insertGetId([
            'school_id' => $schoolId,
            'name' => '2026/2027',
            'is_current' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classId = DB::table('classes')->insertGetId([
            'school_id' => $schoolId,
            'academic_year_id' => $academicYearId,
            'name' => 'VIII-A',
            'grade_level' => 'VIII',
            'academic_year' => '2026/2027',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $student = User::query()->create([
            'school_id' => $schoolId,
            'name' => 'Sinta Dewi',
            'email' => 'sinta-dash@akseskelas.test',
            'password' => Hash::make(Str::random(32)),
            'is_active' => true,
        ]);

        $role = Role::query()->where('slug', 'student')->firstOrFail();
        DB::table('user_roles')->insert([
            'user_id' => $student->id,
            'role_id' => $role->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('class_members')->insert([
            'class_id' => $classId,
            'school_id' => $schoolId,
            'user_id' => $student->id,
            'member_role' => 'student',
            'academic_year' => '2026/2027',
            'academic_year_id' => $academicYearId,
            'is_active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $subjectId = DB::table('subjects')->insertGetId([
            'school_id' => $schoolId,
            'code' => 'MTK-8',
            'name' => 'Matematika',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classSubjectId = DB::table('class_subjects')->insertGetId([
            'school_id' => $schoolId,
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'sort_order' => 1,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('learning_materials')->insert([
            [
                'school_id' => $schoolId,
                'class_subject_id' => $classSubjectId,
                'created_by' => $student->id,
                'title' => 'Teorema Pythagoras',
                'content_type' => 'text',
                'status' => 'published',
                'published_at' => now()->subDay(),
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $schoolId,
                'class_subject_id' => $classSubjectId,
                'created_by' => $student->id,
                'title' => 'Draf Belum Terbit',
                'content_type' => 'text',
                'status' => 'draft',
                'published_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $evalCompletedId = DB::table('evaluations')->insertGetId([
            'school_id' => $schoolId,
            'class_subject_id' => $classSubjectId,
            'created_by' => $student->id,
            'title' => 'Kuis Pythagoras',
            'status' => 'published',
            'opens_at' => now()->subDays(2),
            'closes_at' => now()->addDays(5),
            'published_at' => now()->subDays(2),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('evaluations')->insert([
            'school_id' => $schoolId,
            'class_subject_id' => $classSubjectId,
            'created_by' => $student->id,
            'title' => 'Evaluasi SPLDV',
            'status' => 'published',
            'opens_at' => now()->subHour(),
            'closes_at' => now()->addDays(3),
            'published_at' => now()->subHour(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('evaluation_attempts')->insert([
            'evaluation_id' => $evalCompletedId,
            'student_id' => $student->id,
            'started_at' => now()->subHours(2),
            'submitted_at' => now()->subHour(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        Sanctum::actingAs($student);

        $this->getJson('/api/student/dashboard')
            ->assertOk()
            ->assertJsonPath('data.metrics.materials_total', 1)
            ->assertJsonPath('data.metrics.evaluations_total', 2)
            ->assertJsonPath('data.metrics.evaluations_completed', 1)
            ->assertJsonPath('data.metrics.active_tasks', 1)
            ->assertJsonPath('data.metrics.progress_percent', 33)
            ->assertJsonPath('data.upcoming_tasks.available', true)
            ->assertJsonPath('data.upcoming_tasks.items.0.title', 'Evaluasi SPLDV')
            ->assertJsonPath('data.recommendations.items.0.title', 'Teorema Pythagoras')
            ->assertJsonPath('data.recent_activities.items.0.title', 'Kuis Pythagoras');

        $this->getJson('/api/student/recommendations')
            ->assertOk()
            ->assertJsonPath('data.sections.recently_published.0.title', 'Teorema Pythagoras')
            ->assertJsonPath('data.sections.recently_published.0.reason', 'Materi ini baru diterbitkan untuk kelas aktif Anda.')
            ->assertJsonMissingPath('data.sections.recently_published.1');

        $this->getJson('/api/student/recommendations?subject_id=999999')
            ->assertOk()
            ->assertJsonPath('data.sections.recommended', []);

        $this->actingAs($student)->get('/rekomendasi-belajar')
            ->assertOk()
            ->assertSee('Rekomendasi belajar')
            ->assertSee('/api/student/recommendations');
    }

    private function createTables(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('accessibility_preferences', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('font_size')->default('default');
            $table->string('font_family')->default('poppins');
            $table->string('contrast_mode')->default('standard');
            $table->string('line_spacing')->default('normal');
            $table->string('paragraph_spacing')->default('normal');
            $table->string('preferred_material_format')->default('automatic');
            $table->decimal('audio_playback_speed', 3, 2)->default(1.00);
            $table->timestamps();
        });

        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('name', 50);
            $table->boolean('is_current')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->string('name')->nullable();
            $table->string('grade_level', 20)->nullable();
            $table->string('academic_year', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('class_members', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('class_id')->nullable();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->string('member_role', 20)->nullable();
            $table->string('academic_year', 20)->nullable();
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('code', 50)->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('class_subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('learning_materials', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('class_subject_id');
            $table->unsignedBigInteger('created_by');
            $table->string('title');
            $table->string('content_type', 32)->default('text');
            $table->string('status', 32)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('evaluations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_subject_id');
            $table->unsignedBigInteger('created_by');
            $table->string('title');
            $table->string('status', 32)->default('draft');
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('evaluation_attempts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('evaluation_id');
            $table->unsignedBigInteger('student_id');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }
}
