<?php

namespace App\Services;

use App\Exceptions\MyClassDataConflict;
use App\Models\ClassSubject;
use App\Models\LearningMaterial;
use App\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class LearningMaterialAccess
{
    public function __construct(
        private readonly StudentMyClassData $studentMyClassData,
        private readonly EmergencyContentAccess $emergencyContent,
    ) {}

    public function teacherMappings(User $teacher): Builder
    {
        $school = School::query()->with('currentAcademicYear')->find($teacher->school_id);
        $year = $school?->currentAcademicYear;
        $query = ClassSubject::query();

        if (! $school?->is_active || ! $year?->is_active) {
            return $query->whereRaw('1 = 0');
        }

        return $query
            ->where('class_subjects.school_id', $school->id)
            ->where('class_subjects.is_active', true)
            ->whereHas('subject', fn (Builder $subject): Builder => $subject->where('is_active', true))
            ->whereHas('classroom', function (Builder $class) use ($teacher, $school, $year): void {
                $class->where('is_active', true)
                    ->where('school_id', $school->id)
                    ->where('academic_year_id', $year->id)
                    ->where('academic_year', $year->name)
                    ->whereHas('members', function (Builder $membership) use ($teacher, $school, $year): void {
                        $membership->where('user_id', $teacher->id)
                            ->where('school_id', $school->id)
                            ->where('member_role', 'teacher')
                            ->where('academic_year_id', $year->id)
                            ->where('academic_year', $year->name)
                            ->where('is_active', true);
                    });
            });
    }

    public function teacherCanView(User $teacher, LearningMaterial $material): bool
    {
        return $teacher->hasRole('teacher')
            && $this->teacherMappings($teacher)->whereKey($material->class_subject_id)->exists();
    }

    public function teacherCanManage(User $teacher, LearningMaterial $material): bool
    {
        return $this->teacherCanView($teacher, $material)
            && (int) $material->created_by === (int) $teacher->id;
    }

    /**
     * Resolve the student's class through the shared Kelas Saya rules; conflicts fail closed.
     *
     * @return array{class: array|null, learning_summary: array}
     *
     * @throws MyClassDataConflict
     */
    public function studentClass(User $student): array
    {
        return $this->studentMyClassData->for($student);
    }

    /**
     * Check material access against the student's current class and its active subject mapping.
     *
     * @throws MyClassDataConflict
     */
    public function studentCanRead(User $student, LearningMaterial $material): bool
    {
        if (! $student->hasRole('student') || $material->status !== 'published'
            || $this->emergencyContent->isRestricted('material', $material->id)) {
            return false;
        }

        $class = $this->studentClass($student)['class'];

        if (! $class || (int) $material->classSubject?->class_id !== (int) $class['id']) {
            return false;
        }

        $subjectIds = collect($class['subjects'])
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        return $material->classSubject?->is_active === true
            && in_array((int) $material->classSubject?->subject_id, $subjectIds, true);
    }
}
