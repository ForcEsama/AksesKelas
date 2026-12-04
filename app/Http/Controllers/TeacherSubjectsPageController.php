<?php

namespace App\Http\Controllers;

use App\Services\LearningMaterialAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherSubjectsPageController extends Controller
{
    /** Render only active subject mappings assigned to the authenticated teacher. */
    public function __invoke(Request $request, LearningMaterialAccess $access): View
    {
        $mappings = $access->teacherMappings($request->user())
            ->with([
                'subject:id,school_id,code,name',
                'classroom:id,school_id,name,academic_year,academic_year_id',
                'classroom.academicYear:id,name',
            ])
            ->orderBy('class_subjects.subject_id')
            ->orderBy('class_subjects.sort_order')
            ->orderBy('class_subjects.class_id')
            ->get(['class_subjects.id', 'class_subjects.school_id', 'class_subjects.class_id', 'class_subjects.subject_id']);

        $subjects = $mappings->groupBy('subject_id')->map(function ($subjectMappings) {
            $subject = $subjectMappings->first()->subject;

            return [
                'id' => $subject->id,
                'name' => $subject->name,
                'code' => $subject->code,
                'assignments' => $subjectMappings->map(fn ($mapping): array => [
                    'class_subject_id' => $mapping->id,
                    'class_id' => $mapping->classroom->id,
                    'class_name' => $mapping->classroom->name,
                    'academic_year' => $mapping->classroom->academicYear?->name,
                ])->values(),
            ];
        })->values();

        $classes = $subjects
            ->flatMap(fn (array $subject): array => $subject['assignments']->all())
            ->unique('class_id')
            ->sortBy('class_name')
            ->values();

        return view('teacher.subjects', [
            'teacher' => $request->user(),
            'subjects' => $subjects,
            'classes' => $classes,
        ]);
    }
}
