<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class TeacherDashboardData
{
    public function for(User $teacher): array
    {
        $school = $teacher->school;
        $year = $school?->currentAcademicYear;
        $classIds = collect();

        if ($school?->is_active && $year?->is_active) {
            $classIds = DB::table('class_members as assignments')
                ->join('classes', 'classes.id', '=', 'assignments.class_id')
                ->where('assignments.user_id', $teacher->id)
                ->where('assignments.member_role', 'teacher')
                ->where('assignments.is_active', true)
                ->where('assignments.school_id', $school->id)
                ->where('assignments.academic_year_id', $year->id)
                ->where('assignments.academic_year', $year->name)
                ->where('classes.is_active', true)
                ->where('classes.school_id', $school->id)
                ->where('classes.academic_year_id', $year->id)
                ->where('classes.academic_year', $year->name)
                ->pluck('classes.id');
        }

        $studentCount = $classIds->isEmpty()
            ? 0
            : DB::table('class_members as memberships')
                ->join('users', 'users.id', '=', 'memberships.user_id')
                ->whereIn('memberships.class_id', $classIds)
                ->where('memberships.member_role', 'student')
                ->where('memberships.is_active', true)
                ->where('memberships.school_id', $school->id)
                ->where('memberships.academic_year_id', $year->id)
                ->where('memberships.academic_year', $year->name)
                ->where('users.is_active', true)
                ->where('users.school_id', $school->id)
                ->distinct('memberships.user_id')
                ->count('memberships.user_id');

        return [
            'academic_year' => $year && $year->is_active ? [
                'id' => $year->id,
                'name' => $year->name,
            ] : null,
            'classes_taught' => $classIds->count(),
            'students_in_classes' => $studentCount,
        ];
    }
}
