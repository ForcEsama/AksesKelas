<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TeacherEngagementTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->string('name');
            $table->boolean('is_current')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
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
            $table->foreignId('user_id');
            $table->foreignId('role_id');
            $table->timestamps();
        });

        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('academic_year_id');
            $table->string('academic_year');
            $table->string('name');
            $table->string('grade_level')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('class_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('class_id');
            $table->foreignId('user_id');
            $table->foreignId('academic_year_id');
            $table->string('academic_year');
            $table->string('member_role');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->string('name');
            $table->string('code')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('class_subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('class_id');
            $table->foreignId('subject_id');
            $table->unsignedInteger('sort_order')->default(1);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('learning_materials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('class_subject_id');
            $table->foreignId('created_by')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('content_type')->default('text');
            $table->string('status')->default('published');
            $table->timestamp('published_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('evaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('class_subject_id');
            $table->foreignId('created_by')->nullable();
            $table->string('title');
            $table->string('status')->default('published');
            $table->timestamp('published_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('evaluation_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('evaluation_id');
            $table->foreignId('student_id');
            $table->string('status')->default('submitted');
            $table->decimal('final_score', 5, 2)->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('student_material_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('learning_material_id');
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('student_notification_reads', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->string('notification_key');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_teacher_engagement_pages_and_apis_work_end_to_end(): void
    {
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'SMP Negeri 1 Uji',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $yearId = DB::table('academic_years')->insertGetId([
            'school_id' => $schoolId,
            'name' => '2026/2027',
            'is_current' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $teacherRoleId = DB::table('roles')->insertGetId([
            'name' => 'Teacher',
            'slug' => 'teacher',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $studentRoleId = DB::table('roles')->insertGetId([
            'name' => 'Student',
            'slug' => 'student',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $teacherId = DB::table('users')->insertGetId([
            'school_id' => $schoolId,
            'name' => 'Ibu Sari',
            'email' => 'sari.guru@example.test',
            'password' => Hash::make('old-password-123'),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('user_roles')->insert([
            'user_id' => $teacherId,
            'role_id' => $teacherRoleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $studentId = DB::table('users')->insertGetId([
            'school_id' => $schoolId,
            'name' => 'Budi Siswa',
            'email' => 'budi.siswa@example.test',
            'password' => Hash::make('student-pass-123'),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('user_roles')->insert([
            'user_id' => $studentId,
            'role_id' => $studentRoleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $classId = DB::table('classes')->insertGetId([
            'school_id' => $schoolId,
            'academic_year_id' => $yearId,
            'academic_year' => '2026/2027',
            'name' => 'VIII-A',
            'grade_level' => '8',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('class_members')->insert([
            [
                'school_id' => $schoolId,
                'class_id' => $classId,
                'user_id' => $teacherId,
                'academic_year_id' => $yearId,
                'academic_year' => '2026/2027',
                'member_role' => 'teacher',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'school_id' => $schoolId,
                'class_id' => $classId,
                'user_id' => $studentId,
                'academic_year_id' => $yearId,
                'academic_year' => '2026/2027',
                'member_role' => 'student',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $subjectId = DB::table('subjects')->insertGetId([
            'school_id' => $schoolId,
            'name' => 'Matematika',
            'code' => 'MTK',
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
            'created_by' => $teacherId,
            'title' => 'Persamaan Linear',
            'content_type' => 'text',
            'status' => 'published',
            'published_at' => now()->subHour(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $evaluationId = DB::table('evaluations')->insertGetId([
            'school_id' => $schoolId,
            'class_subject_id' => $classSubjectId,
            'created_by' => $teacherId,
            'title' => 'Latihan Bab 1',
            'status' => 'published',
            'published_at' => now()->subHours(2),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('student_material_progress')->insert([
            'user_id' => $studentId,
            'learning_material_id' => $materialId,
            'is_completed' => true,
            'completed_at' => now()->subMinutes(15),
            'last_accessed_at' => now()->subMinutes(15),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $attemptId = DB::table('evaluation_attempts')->insertGetId([
            'evaluation_id' => $evaluationId,
            'student_id' => $studentId,
            'status' => 'graded',
            'final_score' => 90,
            'submitted_at' => now()->subMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $teacher = User::findOrFail($teacherId);
        $student = User::findOrFail($studentId);

        // Role boundary: student cannot access teacher pages/APIs
        $this->actingAs($student, 'web')->get('/guru/perkembangan-siswa')->assertForbidden();
        Sanctum::actingAs($student);
        $this->getJson('/api/teacher/student-progress')->assertForbidden();

        // Teacher web pages render
        $this->actingAs($teacher, 'web');
        foreach (['/guru/perkembangan-siswa', '/guru/notifikasi', '/guru/profil'] as $path) {
            $this->get($path)->assertOk();
        }

        Sanctum::actingAs($teacher);

        // Student progress API
        $this->getJson('/api/teacher/student-progress')
            ->assertOk()
            ->assertJsonPath('data.summary.students_total', 1)
            ->assertJsonPath('data.summary.materials_published_total', 1)
            ->assertJsonPath('data.summary.average_material_percent', 100)
            ->assertJsonPath('data.students.0.name', 'Budi Siswa')
            ->assertJsonPath('data.students.0.materials_completed', 1)
            ->assertJsonPath('data.students.0.evaluations_completed', 1);

        // Notifications API + mark read
        $notifResponse = $this->getJson('/api/teacher/notifications')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 2);

        $keys = collect($notifResponse->json('data.items'))->pluck('key')->all();
        $this->assertContains('teacher-submission:'.$attemptId, $keys);
        $this->assertContains('teacher-material:'.$materialId, $keys);

        $this->postJson('/api/teacher/notifications/read', ['keys' => $keys])
            ->assertOk()
            ->assertJsonPath('data.marked', 2);

        $this->getJson('/api/teacher/notifications')
            ->assertOk()
            ->assertJsonPath('data.unread_count', 0);

        // Profile & password update
        $this->getJson('/api/teacher/profile')
            ->assertOk()
            ->assertJsonPath('data.name', 'Ibu Sari')
            ->assertJsonPath('data.classes_taught', 1)
            ->assertJsonPath('data.students_in_classes', 1);

        $this->patchJson('/api/teacher/profile/password', [
            'current_password' => 'incorrect-password',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        Auth::guard('web')->logout();
        $this->assertNull(Auth::guard('web')->user());

        $this->patchJson('/api/teacher/profile/password', [
            'current_password' => 'old-password-123',
            'password' => 'new-password-456',
            'password_confirmation' => 'new-password-456',
        ])
            ->assertOk();

        $this->assertTrue(Hash::check('new-password-456', $teacher->fresh()->password));
    }
}
