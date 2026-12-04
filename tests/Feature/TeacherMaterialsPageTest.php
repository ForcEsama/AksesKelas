<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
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
        $this->withoutMiddleware();
        $this->actingAs(new User(['name' => 'Guru Uji']), 'web');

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
            ->assertDontSee('Simpan materi');
    }
}
