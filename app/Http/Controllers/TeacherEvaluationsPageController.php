<?php

namespace App\Http\Controllers;

use App\Models\Evaluation;
use App\Services\EvaluationAccess;
use App\Services\TeacherEvaluationService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherEvaluationsPageController extends Controller
{
    public function index(Request $request, TeacherEvaluationService $evaluations): View
    {
        return view('teacher.evaluations', [
            'teacher' => $request->user(),
            'mode' => 'list',
            'evaluation' => null,
            'mappings' => $evaluations->authorizedMappings($request->user())->get(),
            'evaluationData' => null,
        ]);
    }

    public function create(Request $request, TeacherEvaluationService $evaluations): View
    {
        return view('teacher.evaluations', [
            'teacher' => $request->user(),
            'mode' => 'edit',
            'evaluation' => null,
            'mappings' => $evaluations->authorizedMappings($request->user())->get(),
            'evaluationData' => null,
        ]);
    }

    public function edit(Request $request, Evaluation $evaluation, EvaluationAccess $access, TeacherEvaluationService $evaluations): View
    {
        abort_unless($access->canRead($request->user(), $evaluation), 404);

        return view('teacher.evaluations', [
            'teacher' => $request->user(),
            'mode' => 'edit',
            'evaluation' => $evaluation,
            'mappings' => $evaluations->authorizedMappings($request->user())->get(),
            'evaluationData' => $evaluations->show($request->user(), $evaluation),
        ]);
    }
}
