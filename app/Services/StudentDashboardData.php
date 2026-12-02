<?php

namespace App\Services;

use App\Models\User;

class StudentDashboardData
{
    /**
     * Build the shared dashboard payload from the authenticated student only.
     * Learning metrics remain unavailable until their source tables exist.
     */
    public function for(User $student, StudentMyClassData $myClassData): array
    {
        $student->loadMissing('school:id,name,is_active');
        $classData = $myClassData->for($student)['class'];

        return [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'school_name' => $student->school?->name,
            ],
            'class' => $classData ? [
                'id' => $classData['id'],
                'name' => $classData['name'],
                'grade_level' => $classData['grade_level'],
                'academic_year' => $classData['academic_year'],
                'school_name' => $classData['school']['name'],
                'homeroom_teacher' => $classData['homeroom_teacher'],
                'is_active' => $classData['is_active'],
            ] : null,
            'notifications_count' => null,
            'metrics' => [
                'subjects_total' => $classData['subjects_total'] ?? null,
                'materials_total' => null,
                'active_tasks' => null,
                'evaluations_total' => null,
                'progress_percent' => null,
                'materials_completed' => null,
                'tasks_completed' => null,
                'evaluations_completed' => null,
            ],
            'upcoming_tasks' => [
                'available' => false,
                'items' => [],
            ],
            'recommendations' => [
                'available' => false,
                'items' => [],
            ],
            'recent_activities' => [
                'available' => false,
                'items' => [],
            ],
        ];
    }
}
