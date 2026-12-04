<?php

namespace App\Http\Controllers;

use App\Services\TeacherDashboardData;
use App\Services\TeacherDashboardPageData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherDashboardPageController extends Controller
{
    /** Render the signed-in teacher's active-year class workspace. */
    public function __invoke(
        Request $request,
        TeacherDashboardData $dashboard,
        TeacherDashboardPageData $pageData,
    ): View {
        $teacher = $request->user();
        $school = $teacher->school;
        $year = $school?->currentAcademicYear;
        $classes = collect();

        if ($school?->is_active && $year?->is_active) {
            $classes = $teacher->teachingClasses()
                ->where('classes.is_active', true)
                ->where('classes.school_id', $school->id)
                ->where('classes.academic_year_id', $year->id)
                ->where('classes.academic_year', $year->name)
                ->wherePivot('is_active', true)
                ->wherePivot('school_id', $school->id)
                ->wherePivot('academic_year_id', $year->id)
                ->wherePivot('academic_year', $year->name)
                ->wherePivot('academic_year', function ($query) {
                    $query->select('academic_year')
                        ->from('classes')
                        ->whereColumn('classes.id', 'class_members.class_id');
                })
                ->with('school:id,name')
                ->orderBy('classes.name')
                ->get();
        }

        return view('teacher.dashboard', [
            'teacher' => $teacher,
            'summary' => $dashboard->for($teacher),
            'classes' => $classes,
            'pageData' => $pageData->for($teacher),
        ]);
    }
}
