<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentEngagementTest extends TestCase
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
            'student_notification_reads',
            'student_material_bookmarks',
            'student_material_progress',
            'accessibility_preferences',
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
            'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_student_engagement_apis_and_web_pages_work_end_to_end(): void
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
            'email' => 'sinta-eng@akseskelas.test',
            'password' => Hash::make('Password123!'),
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

        $materialId = DB::table('learning_materials')->insertGetId([
            'school_id' => $schoolId,
            'class_subject_id' => $classSubjectId,
            'created_by' => $student->id,
            'title' => 'Teorema Pythagoras',
            'content_type' => 'text',
            'status' => 'published',
            'published_at' => now()->subHour(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Web routes render 200 OK
        foreach (['/progres', '/bookmark', '/notifikasi', '/profil'] as $path) {
            $this->actingAs($student)->get($path)->assertOk();
        }

        Sanctum::actingAs($student);

        // Progress toggle & summary
        $this->postJson("/api/student/materials/{$materialId}/progress", ['is_completed' => true])
            ->assertOk()
            ->assertJsonPath('data.is_completed', true);

        $otherStudent = User::query()->create([
            'school_id' => $schoolId,
            'name' => 'Siswa lain',
            'email' => 'siswa-lain-eng@akseskelas.test',
            'password' => Hash::make('Password123!'),
            'is_active' => true,
        ]);
        DB::table('student_material_progress')->insert([
            'user_id' => $otherStudent->id,
            'learning_material_id' => $materialId,
            'is_completed' => false,
            'last_accessed_at' => now()->subDay(),
            'created_at' => now()->subDay(),
            'updated_at' => now()->subDay(),
        ]);

        $this->getJson('/api/student/progress')
            ->assertOk()
            ->assertJsonPath('data.summary.materials_total', 1)
            ->assertJsonPath('data.summary.materials_completed', 1)
            ->assertJsonPath('data.summary.overall_percent', 100)
            ->assertJsonPath('data.material_history.0.material_id', $materialId)
            ->assertJsonPath('data.material_history.0.title', 'Teorema Pythagoras')
            ->assertJsonPath('data.material_history.0.is_completed', true)
            ->assertJsonPath('data.material_history.0.class_name', 'VIII-A')
            ->assertJsonCount(1, 'data.material_history');

        // Bookmark toggle & list
        $this->postJson("/api/student/materials/{$materialId}/bookmark")
            ->assertOk()
            ->assertJsonPath('data.bookmarked', true);

        $this->getJson('/api/student/bookmarks')
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $materialId);

        // Notifications list & mark read
        $notif = $this->getJson('/api/student/notifications')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 1);

        $key = $notif->json('data.items.0.key');
        $this->postJson('/api/student/notifications/read', ['keys' => [$key]])
            ->assertOk()
            ->assertJsonPath('data.marked', 1);

        $this->getJson('/api/student/notifications')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);

        // Profile read & update
        $this->getJson('/api/student/profile')
            ->assertOk()
            ->assertJsonPath('data.email', 'sinta-eng@akseskelas.test');

        $this->patchJson('/api/student/profile', [
            'name' => 'Sinta Dewi Updated',
            'current_password' => 'Password123!',
            'new_password' => 'NewPassword123!',
            'new_password_confirmation' => 'NewPassword123!',
        ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Sinta Dewi Updated');

        $this->assertTrue(Hash::check('NewPassword123!', $student->fresh()->password));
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
            $table->text('description')->nullable();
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
            $table->timestamp('results_published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('accessibility_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('font_size', 32)->default('default');
            $table->string('font_family', 32)->default('poppins');
            $table->string('contrast_mode', 32)->default('standard');
            $table->string('line_spacing', 32)->default('normal');
            $table->string('paragraph_spacing', 32)->default('normal');
            $table->decimal('audio_speed', 3, 2)->default(1.00);
            $table->string('preferred_content_format', 32)->default('automatic');
            $table->timestamps();
        });

        Schema::create('student_material_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('learning_material_id')->constrained('learning_materials')->cascadeOnDelete();
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('student_material_bookmarks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('learning_material_id')->constrained('learning_materials')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('student_notification_reads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('notification_key', 120);
            $table->timestamp('read_at');
            $table->timestamps();
        });
    }
}
