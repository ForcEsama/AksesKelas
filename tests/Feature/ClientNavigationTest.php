<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class ClientNavigationTest extends TestCase
{
    private const NAV_HEADERS = [
        'Accept' => 'text/html, application/xhtml+xml',
        'X-AK-Navigate' => '1',
    ];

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
            'accessibility_preferences',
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

    public function test_public_and_login_pages_return_html_for_client_navigation(): void
    {
        foreach (['/', '/login'] as $path) {
            $response = $this->withHeaders(self::NAV_HEADERS)->get($path);

            $response->assertOk();
            $this->assertStringContainsString('text/html', (string) $response->headers->get('content-type'));
            $response->assertSee('app-', false);
        }
    }

    public function test_unauthenticated_client_navigation_preserves_login_redirects(): void
    {
        foreach (['/dashboard', '/materi', '/guru', '/admin'] as $path) {
            $this->withHeaders(self::NAV_HEADERS)
                ->get($path)
                ->assertRedirect('/login');
        }
    }

    public function test_student_pages_support_client_navigation_and_enforce_role_boundaries(): void
    {
        $student = $this->makeUser('student');

        foreach (['/dashboard', '/kelas-saya', '/materi', '/evaluasi', '/siswa/pengaturan-aksesibilitas'] as $path) {
            $response = $this->actingAs($student)->withHeaders(self::NAV_HEADERS)->get($path);

            $response->assertOk();
            $this->assertStringContainsString('text/html', (string) $response->headers->get('content-type'));
            $response->assertSee('data-ak-student-accessibility', false);
            $response->assertSee('app-', false);
        }

        $this->actingAs($student)->withHeaders(self::NAV_HEADERS)->get('/guru')->assertForbidden();
        $this->actingAs($student)->withHeaders(self::NAV_HEADERS)->get('/admin')->assertForbidden();
    }

    public function test_teacher_pages_support_client_navigation_and_enforce_role_boundaries(): void
    {
        $teacher = $this->makeUser('teacher');

        foreach (['/guru', '/guru/kelas', '/guru/mata-pelajaran', '/guru/evaluasi'] as $path) {
            $response = $this->actingAs($teacher)->withHeaders(self::NAV_HEADERS)->get($path);

            $response->assertOk();
            $this->assertStringContainsString('text/html', (string) $response->headers->get('content-type'));
            $response->assertSee('teacher-sidebar', false);
            $response->assertSee('app-', false);
        }

        $this->actingAs($teacher)->withHeaders(self::NAV_HEADERS)->get('/dashboard')->assertForbidden();
        $this->actingAs($teacher)->withHeaders(self::NAV_HEADERS)->get('/admin')->assertForbidden();
    }

    public function test_admin_pages_support_client_navigation_and_enforce_role_boundaries(): void
    {
        $admin = $this->makeUser('admin');

        foreach ([
            '/admin',
            '/admin/students',
            '/admin/teachers',
            '/admin/classes',
            '/admin/subjects',
            '/admin/academic-years',
            '/admin/monitoring-students',
            '/admin/monitoring-teachers',
        ] as $path) {
            $response = $this->actingAs($admin)->withHeaders(self::NAV_HEADERS)->get($path);

            $response->assertOk();
            $this->assertStringContainsString('text/html', (string) $response->headers->get('content-type'));
            $response->assertSee('id="admin-content"', false);
            $response->assertSee('app-', false);
        }

        $this->actingAs($admin)->withHeaders(self::NAV_HEADERS)->get('/dashboard')->assertForbidden();
        $this->actingAs($admin)->withHeaders(self::NAV_HEADERS)->get('/guru')->assertForbidden();
    }

    private function makeUser(string $roleSlug): User
    {
        $schoolId = null;
        if (in_array($roleSlug, ['student', 'teacher'], true)) {
            $schoolId = DB::table('schools')->insertGetId([
                'name' => 'SMPN 1 Nusantara',
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('academic_years')->insert([
                'school_id' => $schoolId,
                'name' => '2026/2027',
                'is_current' => true,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $user = User::query()->create([
            'name' => ucfirst($roleSlug).' Tester',
            'email' => $roleSlug.'-'.Str::lower(Str::random(8)).'@akseskelas.test',
            'password' => Hash::make(Str::random(32)),
            'school_id' => $schoolId,
            'is_active' => true,
        ]);

        $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
        DB::table('user_roles')->insert([
            'user_id' => $user->id,
            'role_id' => $role->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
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
            $table->unique(['user_id', 'role_id']);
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

        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('code', 50)->nullable();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('class_subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('subject_id');
            $table->unsignedBigInteger('teacher_id')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('learning_materials', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('class_subject_id');
            $table->unsignedBigInteger('created_by');
            $table->string('title');
            $table->string('status', 32)->default('draft');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->string('name')->nullable();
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
    }
}
