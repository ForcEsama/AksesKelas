<?php

namespace Tests\Feature;

use App\Models\LearningMaterial;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TeacherMaterialsPageTest extends TestCase
{
    public function test_teacher_materials_page_has_a_named_numeric_class_route(): void
    {
        $route = Route::getRoutes()->getByName('teacher.materials');

        $this->assertNotNull($route);
        $this->assertSame('/guru/kelas/{classId}/materi', '/'.$route->uri());
        $this->assertMatchesRegularExpression('/\\d+/', $route->wheres['classId'] ?? '');
    }

    public function test_teacher_create_material_page_uses_the_existing_role_middleware(): void
    {
        $route = Route::getRoutes()->getByName('teacher.materials.create');

        $this->assertNotNull($route);
        $this->assertSame('/guru/kelas/{classId}/materi/buat', '/'.$route->uri());
        $middleware = $route->gatherMiddleware();
        $this->assertContains('auth', $middleware);
        $this->assertContains('active', $middleware);
        $this->assertContains('role:teacher', $middleware);
    }

    public function test_teacher_edit_material_page_uses_the_existing_role_middleware_and_numeric_identifiers(): void
    {
        $route = Route::getRoutes()->getByName('teacher.materials.edit');

        $this->assertNotNull($route);
        $this->assertSame('/guru/kelas/{classId}/materi/{material}/edit', '/'.$route->uri());
        $this->assertMatchesRegularExpression('/\\d+/', $route->wheres['classId'] ?? '');
        $this->assertMatchesRegularExpression('/\\d+/', $route->wheres['material'] ?? '');
        $middleware = $route->gatherMiddleware();
        $this->assertContains('auth', $middleware);
        $this->assertContains('active', $middleware);
        $this->assertContains('role:teacher', $middleware);
    }

    public function test_inclusive_studio_page_is_teacher_only_and_handles_no_assignments(): void
    {
        $route = Route::getRoutes()->getByName('teacher.studio');
        $this->assertNotNull($route);
        $middleware = $route->gatherMiddleware();
        $this->assertContains('auth', $middleware);
        $this->assertContains('active', $middleware);
        $this->assertContains('role:teacher', $middleware);
        $this->get(route('teacher.studio'))->assertRedirect(route('login'));

        $schoolId = $this->prepareTeacherScope();
        $this->withoutMiddleware();
        $this->actingAs(new User(['name' => 'Guru Uji', 'school_id' => $schoolId]), 'web');
        $this->get(route('teacher.studio'))
            ->assertOk()
            ->assertSee('Studio Konten Inklusif')
            ->assertSee('Belum ada penugasan kelas')
            ->assertDontSee('Kelas contoh');
    }

    public function test_teacher_materials_page_requires_authentication_active_account_and_teacher_role(): void
    {
        $route = Route::getRoutes()->getByName('teacher.materials');

        $this->assertNotNull($route);
        $middleware = $route->gatherMiddleware();
        $this->assertContains('auth', $middleware);
        $this->assertContains('active', $middleware);
        $this->assertContains('role:teacher', $middleware);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('teacher.materials', ['classId' => 14]))
            ->assertRedirect(route('login'));
    }

    public function test_page_renders_api_backed_class_and_material_loading_states(): void
    {
        $schoolId = $this->prepareTeacherScope();
        $this->withoutMiddleware();
        $this->actingAs(new User(['name' => 'Guru Uji', 'school_id' => $schoolId]), 'web');

        $this->get(route('teacher.materials', ['classId' => 14]))
            ->assertOk()
            ->assertSee('Daftar Materi')
            ->assertSee('Memuat informasi kelas')
            ->assertSee('Memuat materi')
            ->assertSee('api\/teacher\/classes', false)
            ->assertSee('api\/teacher\/materials', false)
            ->assertSee('class_id', false)
            ->assertSee('/guru/kelas/14/materi/buat', false)
            ->assertSee('Draft')
            ->assertSee('Published')
            ->assertSee('Archived')
            ->assertSee('Publikasikan materi?')
            ->assertSee('Arsipkan materi?')
            ->assertSee('data-status-action="publish"', false)
            ->assertSee('data-status-action="archive"', false)
            ->assertSee("statusEndpoints = { publish: 'publish', archive: 'archive' }", false)
            ->assertSee("method: 'POST'", false)
            ->assertDontSee('Simpan materi');
    }

    public function test_teacher_materials_page_uses_shared_sidebar_with_scoped_active_state(): void
    {
        $schoolId = $this->prepareTeacherScope();
        $this->withoutMiddleware();
        $this->actingAs(new User(['name' => 'Guru Uji', 'school_id' => $schoolId]), 'web');

        $response = $this->get(route('teacher.materials', ['classId' => 14]))->assertOk();
        $html = $response->getContent();

        foreach ([
            'UTAMA', 'Ringkasan', 'PEMBELAJARAN', 'Kelas Saya', 'Materi Pembelajaran',
            'Semua Materi', 'Buat Materi', 'Draf', 'Materi Terbit', 'Studio Konten Inklusif', 'Mata Pelajaran',
            'Evaluasi & Penilaian', 'Perkembangan Siswa', 'Notifikasi', 'Profil',
        ] as $label) {
            $response->assertSee($label);
        }

        preg_match_all('/<a\\b(?=[^>]*aria-current="page")[^>]*>(.*?)<\\/a>/s', $html, $activeLinks);
        $this->assertCount(1, $activeLinks[1]);
        $this->assertSame('Semua Materi', trim(html_entity_decode(strip_tags($activeLinks[1][0]))));
        $this->assertStringContainsString('aria-controls="teacher-materials-submenu"', $html);
        $this->assertStringContainsString('href="'.route('teacher.studio').'"', $html);
        $this->assertStringContainsString('data-sidebar-collapse', $html);
        $this->assertStringContainsString('data-sidebar-open', $html);
        $this->assertStringNotContainsString('href="#"', $html);
        $this->assertStringContainsString('href="'.route('teacher.classes').'"', $html);
        $this->assertStringNotContainsString('teacher-accessibility-submenu', $html);
        $logoutAction = 'action="'.route('logout').'"';
        $this->assertSame(1, substr_count($html, $logoutAction));
        $this->assertStringContainsString('method="POST" '.$logoutAction, $html);
        $this->assertStringContainsString('name="_token"', $html);
    }

    public function test_shared_teacher_sidebar_is_used_by_every_existing_teacher_page(): void
    {
        $layoutSource = file_get_contents(resource_path('views/components/teacher/layout.blade.php'));
        $this->assertIsString($layoutSource);
        $this->assertStringContainsString("@include('teacher.partials.sidebar'", $layoutSource);

        foreach ([
            'dashboard.blade.php',
            'classes.blade.php',
            'materials.blade.php',
            'create-material.blade.php',
            'edit-material.blade.php',
        ] as $view) {
            $source = file_get_contents(resource_path('views/teacher/'.$view));

            $this->assertIsString($source);
            $this->assertTrue(
                str_contains($source, "@include('teacher.partials.sidebar'") || str_contains($source, '<x-teacher.layout'),
                $view
            );
        }
    }

    public function test_classes_page_marks_only_classes_as_the_active_sidebar_item(): void
    {
        $this->withoutMiddleware();
        $this->actingAs(new User(['name' => 'Guru Uji']), 'web');

        $html = $this->get(route('teacher.classes'))->assertOk()->getContent();
        preg_match_all('/<a\\b(?=[^>]*aria-current="page")[^>]*>(.*?)<\\/a>/s', $html, $matches);

        $this->assertCount(1, $matches[1]);
        $this->assertSame('Kelas Saya', trim(html_entity_decode(strip_tags($matches[1][0]))));
    }

    public function test_edit_material_view_exposes_private_attachment_controls(): void
    {
        $material = new LearningMaterial(['title' => 'Materi Uji']);
        $material->id = 22;
        $classroom = (object) ['name' => 'VII A', 'academic_year' => '2026/2027', 'school' => null];
        $subject = (object) ['name' => 'Ilmu Pengetahuan Alam', 'code' => 'IPA'];

        $html = view('teacher.edit-material', [
            'teacher' => new User(['name' => 'Guru Uji']),
            'classId' => 14,
            'material' => $material,
            'classroom' => $classroom,
            'subject' => $subject,
            'editableContentTypes' => true,
        ])->render();

        $this->assertStringContainsString('Tambah lampiran', $html);
        $this->assertStringContainsString('id="attachment-file"', $html);
        $this->assertStringContainsString("method: 'POST'", $html);
        $this->assertStringContainsString("method: 'DELETE'", $html);
        $this->assertStringContainsString('detailEndpoint}/attachments', $html);
        $this->assertStringContainsString('X-CSRF-TOKEN', $html);
        $this->assertStringContainsString('id="publish-material-button"', $html);
        $this->assertStringContainsString('id="archive-material-button"', $html);
        $this->assertStringContainsString("action === 'publish' ? 'publish' : 'archive'", $html);
        $this->assertStringContainsString('lifecycleDialog.showModal()', $html);
        $this->assertStringContainsString('method: \'POST\'', $html);
        $this->assertStringNotContainsString('file_path', $html);
        $this->assertStringNotContainsString('storage/app/private', $html);
    }

    private function prepareTeacherScope(): int
    {
        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());

        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code');
            $table->boolean('is_active');
            $table->timestamps();
        });
        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('name');
            $table->boolean('is_current');
            $table->boolean('is_active');
            $table->timestamps();
        });
        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->string('name');
            $table->string('academic_year');
            $table->boolean('is_active');
            $table->timestamps();
        });
        Schema::create('class_members', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('user_id');
            $table->string('member_role');
            $table->string('academic_year');
            $table->unsignedBigInteger('academic_year_id');
            $table->boolean('is_active');
            $table->timestamps();
        });
        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('code')->nullable();
            $table->string('name');
            $table->boolean('is_active');
            $table->timestamps();
        });
        Schema::create('class_subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('subject_id');
            $table->boolean('is_active');
            $table->unsignedInteger('sort_order');
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('learning_materials', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('class_subject_id')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->string('status');
            $table->softDeletes();
            $table->timestamps();
        });

        $now = now();
        $schoolId = (int) DB::table('schools')->insertGetId([
            'name' => 'Sekolah Uji', 'code' => 'TEST', 'is_active' => true,
            'created_at' => $now, 'updated_at' => $now,
        ]);
        DB::table('academic_years')->insert([
            'school_id' => $schoolId, 'name' => '2026/2027', 'is_current' => true,
            'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ]);

        return $schoolId;
    }
}
