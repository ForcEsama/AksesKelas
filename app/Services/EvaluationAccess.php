<?php

namespace App\Services;

use App\Models\Evaluation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class EvaluationAccess
{
    public function __construct(private readonly LearningMaterialAccess $academicAccess) {}

    public function teacherMappings(User $teacher): Builder
    {
        return $this->academicAccess->teacherMappings($teacher);
    }

    public function canCreate(User $teacher, int $classSubjectId): bool
    {
        return $this->isActiveTeacher($teacher)
            && $this->teacherMappings($teacher)->whereKey($classSubjectId)->exists();
    }

    public function canRead(User $teacher, Evaluation $evaluation): bool
    {
        return $this->isActiveTeacher($teacher)
            && (int) $evaluation->school_id === (int) $teacher->school_id
            && $this->teacherMappings($teacher)->whereKey($evaluation->class_subject_id)->exists();
    }

    public function canManageDraft(User $teacher, Evaluation $evaluation): bool
    {
        return $evaluation->status === 'draft'
            && (int) $evaluation->created_by === (int) $teacher->id
            && $this->canRead($teacher, $evaluation);
    }

    public function canManageLifecycle(User $teacher, Evaluation $evaluation): bool
    {
        return $evaluation->status !== 'archived'
            && (int) $evaluation->created_by === (int) $teacher->id
            && $this->canRead($teacher, $evaluation);
    }

    private function isActiveTeacher(User $teacher): bool
    {
        return $teacher->exists
            && $teacher->is_active
            && $teacher->hasRole('teacher');
    }
}
