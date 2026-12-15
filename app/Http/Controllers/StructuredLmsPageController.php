<?php

namespace App\Http\Controllers;

use App\Services\StudentAccessibilityPreferenceResolver;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StructuredLmsPageController extends Controller
{
    public function studentLearningPlan(
        Request $request,
        StudentAccessibilityPreferenceResolver $accessibilityResolver,
    ): View {
        return view('student.learning-plan', [
            'studentName' => $request->user()?->name ?? 'Siswa',
            'studentAccessibilityPreferences' => $accessibilityResolver->forRequest($request),
        ]);
    }

    public function studentSubjectDetail(
        Request $request,
        int $subject,
        StudentAccessibilityPreferenceResolver $accessibilityResolver,
    ): View {
        return view('student.subject-detail', [
            'subjectId' => $subject,
            'studentName' => $request->user()?->name ?? 'Siswa',
            'studentAccessibilityPreferences' => $accessibilityResolver->forRequest($request),
        ]);
    }

    public function teacherLearningPlan(Request $request): View
    {
        return view('teacher.learning-plan', [
            'teacherName' => $request->user()?->name ?? 'Guru',
        ]);
    }
}
