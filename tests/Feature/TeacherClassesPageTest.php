<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Http\Request;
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

    public function test_teacher_class_picker_accepts_only_supported_material_intents(): void
    {
        $this->withoutMiddleware();
        $this->actingAs(new User(['name' => 'Guru Uji']), 'web');

        foreach (['materials', 'create', 'draft', 'published'] as $intent) {
            $this->get(route('teacher.classes', ['intent' => $intent]))
                ->assertOk()
                ->assertSee('data-material-intent="'.$intent.'"', false);
        }

        $this->get(route('teacher.classes', ['intent' => 'admin']))
            ->assertOk()
            ->assertSee('data-material-intent=""', false);
    }

    public function test_class_picker_marks_only_the_selected_leaf_navigation_item_active(): void
    {
        $this->withoutMiddleware();
        $this->actingAs(new User(['name' => 'Guru Uji']), 'web');

        $cases = [
            [[], 'Kelas Saya'],
            [['intent' => 'materials'], 'Semua Materi'],
            [['intent' => 'create'], 'Buat Materi'],
            [['intent' => 'draft'], 'Draf'],
            [['intent' => 'published'], 'Materi Terbit'],
        ];

        foreach ($cases as [$query, $expectedLabel]) {
            $html = $this->get(route('teacher.classes', $query))->assertOk()->getContent();
            preg_match_all('/<a\b(?=[^>]*aria-current="page")[^>]*>(.*?)<\/a>/s', $html, $matches);

            $this->assertCount(1, $matches[1]);
            $actualLabel = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($matches[1][0]))));
            $this->assertSame($expectedLabel, $actualLabel);
        }
    }

    public function test_sidebar_disabled_items_keep_status_below_the_label_without_fake_links(): void
    {
        $this->withoutMiddleware();
        $this->actingAs(new User(['name' => 'Guru Uji']), 'web');

        $html = $this->get(route('teacher.classes'))->assertOk()->getContent();

        $this->assertStringContainsString('<span class="teacher-nav-label min-w-0 flex-1"><span class="block break-words">Perkembangan Siswa</span><span class="teacher-disabled-label block text-[11px]">Segera hadir</span></span>', $html);
        $this->assertStringContainsString('<span class="teacher-submenu-label min-w-0 flex-1"><span class="block break-words">Penyederhanaan Materi</span><span class="teacher-disabled-label block text-[11px]">Segera hadir</span></span>', $html);
        $this->assertStringContainsString('<span class="teacher-submenu-label min-w-0 flex-1"><span class="block break-words">Accessibility Checker</span><span class="teacher-disabled-label block text-[11px]">Segera hadir</span></span>', $html);
        $this->assertStringContainsString('href="'.route('teacher.evaluations.index').'"', $html);
        $this->assertStringNotContainsString('href="/guru/notifikasi"', $html);
    }

    public function test_edit_material_keeps_group_open_without_marking_a_picker_leaf_active(): void
    {
        $editRoute = Route::getRoutes()->getByName('teacher.materials.edit');
        $request = Request::create('/guru/kelas/14/materi/22/edit');
        $editRoute->bind($request);
        $request->setRouteResolver(fn () => $editRoute);
        app()->instance('request', $request);

        $html = view('teacher.partials.sidebar', [
            'teacher' => new User(['name' => 'Guru Uji']),
            'materialIntent' => null,
        ])->render();

        $this->assertStringContainsString('data-submenu-toggle aria-expanded="true"', $html);
        $this->assertStringContainsString('id="teacher-materials-submenu"', $html);
        preg_match_all('/<a\b(?=[^>]*aria-current="page")[^>]*>/s', $html, $activeLinks);
        $this->assertCount(0, $activeLinks[0]);
    }
}
