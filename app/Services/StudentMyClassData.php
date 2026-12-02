<?php

namespace App\Services;

use App\Exceptions\MyClassDataConflict;
use App\Models\ClassMember;
use App\Models\User;

class StudentMyClassData
{
    /**
     * Build the Kelas Saya payload for the authenticated student only.
     *
     * @return array{class: array|null, learning_summary: array}
     */
    public function for(User $student): array
    {
        $school = $student->school;

        if (! $school || ! $school->is_active) {
            throw new MyClassDataConflict('Sekolah siswa belum tersedia atau tidak aktif.');
        }

        $academicYear = $school->currentAcademicYear;

        if (! $academicYear || ! $academicYear->is_active) {
            throw new MyClassDataConflict('Tahun ajaran berjalan sekolah belum dikonfigurasi.');
        }

        // Include records matching either side of the year relationship so
        // stale text/foreign-key pairs fail closed instead of appearing as an
        // ordinary no-class state.
        $memberships = $student->classMemberships()
            ->where('member_role', 'student')
            ->where('is_active', true)
            ->where(function ($query) use ($academicYear): void {
                $query->where('academic_year_id', $academicYear->id)
                    ->orWhere('academic_year', $academicYear->name)
                    ->orWhereHas('classroom', function ($classQuery) use ($academicYear): void {
                        $classQuery->where('academic_year_id', $academicYear->id)
                            ->orWhere('academic_year', $academicYear->name);
                    });
            })
            ->with(['classroom.school', 'classroom.academicYear'])
            ->get();

        if ($memberships->count() > 1) {
            throw new MyClassDataConflict('Data keanggotaan kelas siswa tidak konsisten.');
        }

        $membership = $memberships->first();

        if (! $membership) {
            return $this->emptyPayload();
        }

        $class = $membership->classroom;

        if (
            ! $class
            || ! $class->is_active
            || (int) $membership->academic_year_id !== (int) $academicYear->id
            || (int) $class->academic_year_id !== (int) $academicYear->id
            || $membership->academic_year !== $academicYear->name
            || $class->academic_year !== $academicYear->name
            || (int) $class->school_id !== (int) $school->id
            || (int) $class->school_id !== (int) $student->school_id
        ) {
            throw new MyClassDataConflict('Data kelas aktif siswa tidak konsisten.');
        }

        $inconsistentRoster = ClassMember::query()
            ->where('class_id', $class->id)
            ->where('academic_year_id', $academicYear->id)
            ->where('academic_year', '!=', $academicYear->name)
            ->exists();

        if ($inconsistentRoster) {
            throw new MyClassDataConflict('Data anggota kelas tidak konsisten.');
        }

        $subjects = $class->subjects()
            ->where('subjects.school_id', $school->id)
            ->where('subjects.is_active', true)
            ->wherePivot('is_active', true)
            ->orderByPivot('sort_order')
            ->orderBy('subjects.name')
            ->get([
                'subjects.id',
                'subjects.school_id',
                'subjects.code',
                'subjects.name',
                'subjects.description',
            ])
            ->map(fn ($subject): array => [
                'id' => $subject->id,
                'code' => $subject->code,
                'name' => $subject->name,
                'description' => $subject->description,
            ])
            ->values();

        $studentCount = $class->studentMemberships()
            ->where('class_members.academic_year_id', $academicYear->id)
            ->where('class_members.academic_year', $academicYear->name)
            ->where('class_members.is_active', true)
            ->whereHas('user', function ($query) use ($school): void {
                $query->where('is_active', true)
                    ->where('school_id', $school->id);
            })
            ->count();

        return [
            'class' => [
                'id' => $class->id,
                'name' => $class->name,
                'grade_level' => $class->grade_level,
                'academic_year' => $academicYear->name,
                'is_active' => (bool) $class->is_active,
                'school' => [
                    'id' => $school->id,
                    'name' => $school->name,
                ],
                // Homeroom assignment is intentionally deferred to the Admin role work.
                'homeroom_teacher' => null,
                'student_count' => $studentCount,
                'subjects' => $subjects,
                'subjects_total' => $subjects->count(),
            ],
            'learning_summary' => [
                'active_tasks' => null,
                'evaluations_total' => null,
                'progress_percent' => null,
            ],
        ];
    }

    /**
     * @return array{class: null, learning_summary: array}
     */
    private function emptyPayload(): array
    {
        return [
            'class' => null,
            'learning_summary' => [
                'active_tasks' => null,
                'evaluations_total' => null,
                'progress_percent' => null,
            ],
        ];
    }
}
