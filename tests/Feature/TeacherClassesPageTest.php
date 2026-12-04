<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TeacherClassesPageTest extends TestCase
{
    public function test_teacher_classes_page_has_a_named_route(): void
    {
        $route = Route::getRoutes()->getByName('teacher.classes');

        $this->assertNotNull($route);
        $this->assertSame('/guru/kelas', '/'.$route->uri());
    }

    public function test_teacher_classes_page_requires_authentication_active_account_and_teacher_role(): void
    {
        $route = Route::getRoutes()->getByName('teacher.classes');

        $this->assertNotNull($route);
        $middleware = $route->gatherMiddleware();
        $this->assertContains('auth', $middleware);
        $this->assertContains('active', $middleware);
        $this->assertContains('role:teacher', $middleware);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('teacher.classes'))
            ->assertRedirect(route('login'));
    }

    public function test_teacher_classes_page_renders_loading_state_and_existing_api_endpoint(): void
    {
        $this->withoutMiddleware();
        $this->actingAs(new User(['name' => 'Guru Uji']), 'web');

        $this->get(route('teacher.classes'))
            ->assertOk()
            ->assertSee('Kelas yang Diampu')
            ->assertSee('Memuat kelas')
            ->assertSee('api\\/teacher\\/classes', false);
    }
}
