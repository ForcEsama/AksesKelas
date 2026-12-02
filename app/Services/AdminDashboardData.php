<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\School;
use App\Models\User;

class AdminDashboardData
{
    public function for(): array
    {
        $currentYears = AcademicYear::query()
            ->where('is_current', true)
            ->with('school:id,name,code')
            ->orderBy('school_id')
            ->get(['id', 'school_id', 'name', 'start_date', 'end_date']);

        return [
            'schools' => [
                'total' => School::query()->count(),
                'active' => School::query()->where('is_active', true)->count(),
            ],
            'users' => [
                'total' => User::query()->count(),
                'active' => User::query()->where('is_active', true)->count(),
            ],
            'students' => $this->roleCount('student'),
            'teachers' => $this->roleCount('teacher'),
            'classes' => [
                'total' => ClassRoom::query()->count(),
                'active' => ClassRoom::query()->where('is_active', true)->count(),
            ],
            'academic_years' => [
                'schools_with_current_year' => $currentYears->count(),
                'schools_without_current_year' => School::query()
                    ->whereDoesntHave('currentAcademicYear')
                    ->count(),
                'current_by_school' => $currentYears->map(fn (AcademicYear $year): array => [
                    'id' => $year->id,
                    'name' => $year->name,
                    'start_date' => $year->start_date?->toDateString(),
                    'end_date' => $year->end_date?->toDateString(),
                    'school' => [
                        'id' => $year->school->id,
                        'name' => $year->school->name,
                        'code' => $year->school->code,
                    ],
                ])->values(),
            ],
        ];
    }

    private function roleCount(string $slug): array
    {
        $users = User::query()->whereHas('userRoles.role', fn ($query) => $query->where('slug', $slug));

        return [
            'total' => (clone $users)->count(),
            'active' => (clone $users)->where('is_active', true)->count(),
        ];
    }
}
