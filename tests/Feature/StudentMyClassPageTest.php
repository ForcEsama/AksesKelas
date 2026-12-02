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
        Schema::disableForeignKeyConstraints();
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
    }

    protected function tearDown(): void
    {
        Schema::disableForeignKeyConstraints();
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
            ->assertSee(route('student.dashboard'))
            ->assertSee('Menu siswa')
            ->assertSee('Beranda')
            ->assertSee('Kelas Saya')
            ->assertSee('Materi Pembelajaran')
            ->assertSee(route('student.materials'))
            ->assertSee('Tugas &amp; Evaluasi', false)
            ->assertSee('Progres Belajar')
            ->assertSee('Bookmark')
            ->assertSee('Notifikasi')
            ->assertSee('Profil Saya')
            ->assertSee('Pengaturan Aksesibilitas')
            ->assertDontSee('Lainnya')
            ->assertDontSee('Segera Hadir')
            ->assertSee('aria-current="page"', false)
            ->assertSee('dashboard-nav-item is-active', false)
            ->assertSee('method="POST" action="'.route('logout').'"', false)
            ->assertSee('Keluar')
            ->assertSee('class="dashboard-nav-item is-unavailable" disabled', false)
            ->assertDontSee('student-mobile-more')
            ->assertDontSee('dashboard-nav-submenu');
    }

    public function test_dashboard_page_shows_shared_navigation_with_dashboard_active(): void
    {
        $student = User::where('email', 'student-page@example.test')->firstOrFail();

        app()->instance(StudentDashboardData::class, new class extends StudentDashboardData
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
            ->assertSee('Dashboard Siswa')
            ->assertSee(route('student.my-class'))
            ->assertSee('Menu siswa')
            ->assertSee('Beranda')
            ->assertSee('Kelas Saya')
            ->assertSee('Materi Pembelajaran')
            ->assertSee('Tugas &amp; Evaluasi', false)
            ->assertSee('Progres Belajar')
            ->assertSee('Bookmark')
            ->assertSee('Notifikasi')
            ->assertSee('Profil Saya')
            ->assertSee('Pengaturan Aksesibilitas')
            ->assertDontSee('Lainnya')
            ->assertDontSee('Segera Hadir')
            ->assertSee('aria-current="page"', false)
            ->assertSee('dashboard-nav-item is-active', false)
            ->assertSee('method="POST" action="'.route('logout').'"', false)
            ->assertSee('Keluar')
            ->assertSee('class="dashboard-nav-item is-unavailable" disabled', false)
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
            ->assertSee(route('student.my-class'))
            ->assertSee('dashboard-nav-item is-active', false)
            ->assertSee('student-mobile-nav-item is-active', false)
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
            ->assertSee('dashboard-nav-item is-active', false)
            ->assertDontSee('Lainnya')
            ->assertDontSee('student-mobile-more');
    }

    public function test_student_sidebar_shows_all_menus_at_one_level_and_keeps_logout_separate(): void
    {
        $student = User::where('email', 'student-page@example.test')->firstOrFail();
        $html = $this->actingAs($student, 'web')->get('/materi')->assertOk()->getContent();

        $this->assertSame(1, preg_match('~<nav class="dashboard-nav"[^>]*>(.*?)</nav>~s', $html, $matches));
        $sidebarMenu = $matches[1];
        $this->assertSame(1, preg_match('~<nav class="student-mobile-nav"[^>]*>(.*?)</nav>~s', $html, $mobileMatches));
        $mobileMenu = $mobileMatches[1];

        $this->assertSame(9, preg_match_all('~class="dashboard-nav-item[^"]*"~', $sidebarMenu));
        $mobileMenuItems = preg_split('~<form class="student-mobile-nav-logout"~', $mobileMenu)[0];
        $this->assertSame(9, preg_match_all('~class="student-mobile-nav-item[^"]*"~', $mobileMenuItems));
        foreach ([
            'Beranda',
            'Kelas Saya',
            'Materi Pembelajaran',
            'Progres Belajar',
            'Tugas &amp; Evaluasi',
            'Bookmark',
            'Notifikasi',
            'Profil Saya',
            'Pengaturan Aksesibilitas',
        ] as $label) {
            $this->assertStringContainsString($label, $sidebarMenu);
        }

        $this->assertStringNotContainsString('Lainnya', $sidebarMenu);
        $this->assertStringNotContainsString('<details', $sidebarMenu);
        $this->assertStringNotContainsString('dashboard-nav-submenu', $sidebarMenu);
        $this->assertStringNotContainsString('Lainnya', $mobileMenu);
        $this->assertStringNotContainsString('<details', $mobileMenu);
        $this->assertStringContainsString('<form class="dashboard-sidebar-logout"', $html);
        $this->assertStringContainsString('<form class="student-mobile-nav-logout"', $html);
    }
}
