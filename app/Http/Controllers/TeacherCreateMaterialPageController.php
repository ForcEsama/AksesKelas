<?php

namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use App\Services\LearningMaterialAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherCreateMaterialPageController extends Controller
{
    /** Render the draft form with only mappings currently authorized for this teacher. */
    public function __invoke(Request $request, int $classId, LearningMaterialAccess $access): View
    {
        $mappings = $access->teacherMappings($request->user())
            ->where('class_subjects.class_id', $classId)
            ->with(['classroom.school:id,name', 'subject:id,code,name'])
            ->orderBy('class_subjects.sort_order')
            ->get([
                'class_subjects.id',
                'class_subjects.class_id',
                'class_subjects.subject_id',
                'class_subjects.school_id',
            ]);

        abort_unless($mappings->isNotEmpty(), 404);

        $classroom = $mappings->first()->classroom;

        return view('teacher.create-material', [
            'teacher' => $request->user(),
            'classId' => $classId,
            'classroom' => $classroom,
            'mappings' => $mappings,
            'contentTypes' => LearningMaterial::CONTENT_TYPES,
        ]);
    }
}
