<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\StudentDashboardData;
use App\Services\StudentMyClassData;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentMyClassPageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('', config('database.connections.sqlite.url'));

        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('accessibility_preferences');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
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
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->timestamps();
            $table->unique(['user_id', 'role_id']);
        });
        Schema::enableForeignKeyConstraints();

        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Student',
            'slug' => 'student',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $studentId = DB::table('users')->insertGetId([
            'name' => 'Sinta Test',
            'email' => 'student-page@example.test',
            'password' => bcrypt('not-a-real-password'),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('user_roles')->insert([
            'user_id' => $studentId,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $preferenceMigration = require database_path('migrations/2026_12_05_090000_create_accessibility_preferences_table.php');
        $preferenceMigration->up();
    }

    protected function tearDown(): void
    {
        Schema::disableForeignKeyConstraints();
        Schema::dropIfExists('accessibility_preferences');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');
        Schema::enableForeignKeyConstraints();
        parent::tearDown();
    }

    public function test_student_page_is_available_and_links_back_to_dashboard(): void
    {
        $student = User::where('email', 'student-page@example.test')->firstOrFail();

        $this->actingAs($student, 'web')
            ->get('/kelas-saya')
            ->assertOk()
            ->assertSee('Kelas Saya')
            ->assertSee('/api/student/my-class')
            ->assertSee('student-study.png')
            ->assertSee(route('student.dashboard'))
            ->assertSee('Menu siswa')
            ->assertSee('Beranda')
            ->assertSee('Materi')
            ->assertSee('Evaluasi')
            ->assertSee('Progres')
            ->assertSee(route('student.materials'))
            ->assertDontSee('Lainnya')
            ->assertDontSee('Segera Hadir')
            ->assertSee('aria-current="page"', false)
            ->assertSee('bg-ak-brand-soft text-ak-brand', false)
            ->assertSee('method="POST" action="'.route('logout').'"', false)
            ->assertSee('Keluar')
            ->assertDontSee('student-mobile-more')
            ->assertDontSee('dashboard-nav-submenu');
    }

    public function test_dashboard_page_shows_shared_navigation_with_dashboard_active(): void
    {
        $student = User::where('email', 'student-page@example.test')->firstOrFail();

        app()->instance(StudentDashboardData::class, new class(app(\App\Services\EmergencyContentAccess::class)) extends StudentDashboardData
        {
            public function for(User $student, StudentMyClassData $myClassData): array
            {
                return [
                    'student' => ['name' => $student->name],
                    'class' => null,
                    'metrics' => [],
                ];
            }
        });

        $this->actingAs($student, 'web')
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Beranda siswa')
            ->assertSee('Anda belum memiliki kelas aktif')
            ->assertSee(route('student.my-class'))
            ->assertSee('Menu siswa')
            ->assertSee('Beranda')
            ->assertSee('Kelas Saya')
            ->assertSee('Materi')
            ->assertSee('Evaluasi')
            ->assertSee('Progres')
            ->assertDontSee('Lainnya')
            ->assertDontSee('Segera Hadir')
            ->assertSee('aria-current="page"', false)
            ->assertSee('bg-ak-brand-soft text-ak-brand', false)
            ->assertSee('method="POST" action="'.route('logout').'"', false)
            ->assertSee('Keluar')
            ->assertDontSee('student-mobile-more')
            ->assertDontSee('dashboard-nav-submenu');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/kelas-saya')->assertRedirect('/login');
        $this->get('/materi')->assertRedirect('/login');
        $this->get('/materi/123')->assertRedirect('/login');
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_teacher_and_admin_cannot_open_student_pages(): void
    {
        foreach (['teacher', 'admin'] as $slug) {
            $roleId = DB::table('roles')->insertGetId([
                'name' => ucfirst($slug),
                'slug' => $slug,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $userId = DB::table('users')->insertGetId([
                'name' => ucfirst($slug).' Test',
                'email' => $slug.'-page@example.test',
                'password' => bcrypt('not-a-real-password'),
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            DB::table('user_roles')->insert([
                'user_id' => $userId,
                'role_id' => $roleId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $user = User::findOrFail($userId);
            $this->actingAs($user, 'web')->get('/dashboard')->assertForbidden();
            $this->actingAs($user, 'web')->get('/kelas-saya')->assertForbidden();
            $this->actingAs($user, 'web')->get('/materi')->assertForbidden();
            $this->actingAs($user, 'web')->get('/materi/1')->assertForbidden();
        }
    }

    public function test_student_materials_page_uses_shared_navigation_and_materials_active_state(): void
    {
        $student = User::where('email', 'student-page@example.test')->firstOrFail();

        $this->actingAs($student, 'web')
            ->get('/materi')
            ->assertOk()
            ->assertSee('Materi Pembelajaran')
            ->assertSee('/api/student/materials')
            ->assertSee('digital-learning.png')
            ->assertSee(route('student.my-class'))
            ->assertSee('bg-ak-brand-soft text-ak-brand', false)
            ->assertSee('aria-current="page"', false);
    }

    public function test_student_material_detail_uses_protected_api_and_shared_navigation(): void
    {
        $student = User::where('email', 'student-page@example.test')->firstOrFail();

        $this->actingAs($student, 'web')
            ->get('/materi/123')
            ->assertOk()
            ->assertSee('Detail Materi')
            ->assertSee('/api/student/materials/123')
            ->assertSee(route('student.materials'))
            ->assertSee('data-material-detail', false)
            ->assertSee('Menu siswa')
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('Lainnya')
            ->assertDontSee('student-mobile-more');
    }

    public function test_student_navigation_lists_learning_destinations_and_keeps_logout_separate(): void
    {
        $student = User::where('email', 'student-page@example.test')->firstOrFail();
        $html = $this->actingAs($student, 'web')->get('/materi')->assertOk()->getContent();

        $this->assertSame(1, preg_match('~<nav[^>]*aria-label="Menu siswa"[^>]*>(.*?)</nav>~s', $html, $matches));
        $desktopMenu = $matches[1];
        $this->assertSame(1, preg_match('~<nav[^>]*aria-label="Navigasi siswa"[^>]*>(.*?)</nav>~s', $html, $mobileMatches));
        $mobileMenu = $mobileMatches[1];

        $this->assertSame(4, preg_match_all('~<a\s[^>]*href="[^"]+"~', $desktopMenu));
        $this->assertSame(4, preg_match_all('~<a\s[^>]*href="[^"]+"~', $mobileMenu));
        foreach ([
            'Beranda',
            'Kelas Saya',
            'Materi',
            'Evaluasi',
            'Progres',
        ] as $label) {
            $this->assertStringContainsString($label, $desktopMenu);
        }
        foreach (['Beranda', 'Kelas', 'Materi', 'Evaluasi', 'Progres'] as $mobileLabel) {
            $this->assertStringContainsString($mobileLabel, $mobileMenu);
        }

        $this->assertStringContainsString('id="ak-student-account-menu"', $html);
        $this->assertStringContainsString('Bookmark Materi', $html);
        $this->assertStringContainsString('Profil Saya', $html);
        $this->assertStringContainsString('Pengaturan Aksesibilitas', $html);
        $this->assertStringNotContainsString('Lainnya', $desktopMenu);
        $this->assertStringNotContainsString('<details', $desktopMenu);
        $this->assertStringNotContainsString('dashboard-nav-submenu', $desktopMenu);
        $this->assertStringNotContainsString('Lainnya', $mobileMenu);
        $this->assertStringNotContainsString('<details', $mobileMenu);
        $this->assertStringContainsString('action="'.route('logout').'"', $html);
        $this->assertStringContainsString('<form', $html);
    }
}
