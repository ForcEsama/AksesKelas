<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TeacherEvaluationRoutesTest extends TestCase
{
    public function test_evaluation_list_renders_its_editorial_empty_state_illustration(): void
    {
        $html = view('teacher.evaluations', [
            'teacher' => (object) ['name' => 'Guru Uji'],
            'mode' => 'list',
            'evaluation' => null,
            'evaluationData' => [],
            'mappings' => collect(),
        ])->render();

        $this->assertStringContainsString('Evaluasi &amp; Penilaian', $html);
        $this->assertStringContainsString('teacher-classroom.png', $html);
        $this->assertStringContainsString('evaluation-list-title', $html);
    }

    public function test_evaluation_page_routes_require_an_active_teacher_session(): void
    {
        foreach (['teacher.evaluations.index', 'teacher.evaluations.create', 'teacher.evaluations.edit'] as $name) {
            $route = Route::getRoutes()->getByName($name);
            $this->assertNotNull($route);
            $this->assertContains('auth', $route->gatherMiddleware());
            $this->assertContains('active', $route->gatherMiddleware());
            $this->assertContains('role:teacher', $route->gatherMiddleware());
        }
    }

    public function test_evaluation_api_routes_require_sanctum_active_teacher_authorization(): void
    {
        foreach (['index', 'store', 'show', 'update', 'publish', 'archive', 'storeQuestion', 'updateQuestion', 'destroyQuestion', 'reorderQuestions', 'storeAttachment', 'updateAttachmentAlt', 'destroyAttachment', 'showAttachment'] as $action) {
            $route = collect(Route::getRoutes())->first(fn ($route) => $route->getActionName() === 'App\\Http\\Controllers\\Api\\TeacherEvaluationController@'.$action);
            $this->assertNotNull($route, $action);
            $middleware = $route->gatherMiddleware();
            $this->assertContains('auth:sanctum', $middleware, $action);
            $this->assertContains('active', $middleware, $action);
            $this->assertContains('role:teacher', $middleware, $action);
        }
    }
}
