<?php

namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use App\Services\LearningMaterialAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherMaterialsPageController extends Controller
{
    /** Render the class materials shell with server-authorized edit links. */
    public function __invoke(Request $request, int $classId, LearningMaterialAccess $access): View
    {
        $teacher = $request->user();
        abort_unless($teacher, 401);
        $requestedMappingId = $request->query('class_subject_id');
        abort_if(
            $requestedMappingId !== null && (! is_string($requestedMappingId) || ! ctype_digit($requestedMappingId) || (int) $requestedMappingId < 1),
            404,
        );

        $authorizedMappings = $access->teacherMappings($teacher)
            ->where('class_subjects.class_id', $classId);
        $selectedMapping = null;

        if ($requestedMappingId !== null) {
            $selectedMapping = (clone $authorizedMappings)
                ->whereKey((int) $requestedMappingId)
                ->with('subject:id,school_id,code,name')
                ->first();
            abort_unless($selectedMapping, 404);
        }

        $editableMaterialIds = [];

        if ($teacher?->exists) {
            $editableMappings = clone $authorizedMappings;
            if ($selectedMapping) {
                $editableMappings->whereKey($selectedMapping->id);
            }

            $editableMaterialIds = LearningMaterial::query()
                ->where('school_id', $teacher->school_id)
                ->where('created_by', $teacher->id)
                ->where('status', '!=', 'archived')
                ->whereIn('class_subject_id', $editableMappings->select('class_subjects.id'))
                ->pluck('id')
                ->map(static fn ($id): string => (string) $id)
                ->all();
        }

        return view('teacher.materials', [
            'teacher' => $teacher,
            'classId' => $classId,
            'classSubjectId' => $selectedMapping?->id,
            'subject' => $selectedMapping?->subject,
            'editableMaterialIds' => $editableMaterialIds,
        ]);
    }
}
