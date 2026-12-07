<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentEvaluationsPageController extends Controller
{
    public function index(Request $request): View
    {
        return view('student.evaluations', ['studentName' => $request->user()->name]);
    }

    public function show(Request $request, int $evaluation): View
    {
        return view('student.evaluation-detail', [
            'studentName' => $request->user()->name,
            'evaluationId' => $evaluation,
        ]);
    }

    public function attempt(Request $request, int $evaluation): View
    {
        return view('student.evaluation-attempt', [
            'studentName' => $request->user()->name,
            'evaluationId' => $evaluation,
        ]);
    }

    public function result(Request $request, int $evaluation): View
    {
        return view('student.evaluation-result', [
            'studentName' => $request->user()->name,
            'evaluationId' => $evaluation,
        ]);
    }
}
