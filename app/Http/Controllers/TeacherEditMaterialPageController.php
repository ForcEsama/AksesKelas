<?php

namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherEditMaterialPageController extends Controller
{
    /** Render an edit form only when the teacher may update this material in this class. */
    public function __invoke(Request $request, int $classId, LearningMaterial $material): View
    {
        $teacher = $request->user();

        abort_unless(
            $teacher?->can('update', $material)
                && (int) $material->classSubject()->value('class_id') === $classId,
            404,
        );

        $material->load([
            'classSubject.classroom.school:id,name',
            'classSubject.subject:id,code,name',
            'attachments' => fn ($query) => $query->orderBy('id'),
        ]);

        return view('teacher.edit-material', [
            'teacher' => $teacher,
            'classId' => $classId,
            'material' => $material,
            'classroom' => $material->classSubject->classroom,
            'subject' => $material->classSubject->subject,
            'editableContentTypes' => $material->status === 'draft' && $material->attachments->isEmpty(),
        ]);
    }
}
