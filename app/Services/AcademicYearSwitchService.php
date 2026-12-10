<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AcademicYearSwitchService
{
    public function __construct(
        private readonly AdminStepUpService $stepUp,
        private readonly AdminAuditLogger $audit,
    ) {}

    public function switch(User $admin, int $academicYearId, string $reasonCode, string $grant, array $parameters, string $credentialType, string $credentialIdentifier): AcademicYear
    {
        return DB::transaction(function () use ($admin, $academicYearId, $reasonCode, $grant, $parameters, $credentialType, $credentialIdentifier): AcademicYear {
            $target = AcademicYear::query()->lockForUpdate()->findOrFail($academicYearId);
            $school = School::query()->lockForUpdate()->findOrFail($target->school_id);
            abort_unless($school->is_active, 409, 'Sekolah target tidak aktif.');

            abort_unless($target->is_active, 409, 'Tahun ajaran target harus diaktifkan terlebih dahulu.');

            $this->stepUp->consume(
                $admin,
                $credentialType,
                $credentialIdentifier,
                $grant,
                'academic_year.switch',
                'academic_year',
                $academicYearId,
                $parameters,
            );

            $current = AcademicYear::query()
                ->where('school_id', $school->id)
                ->where('is_current', true)
                ->first();

            if ($current && (int) $current->getKey() === (int) $target->getKey()) {
                $this->audit->record($admin, 'admin.academic_year.switch_confirmed', 'noop', 'academic_year', $target->id, metadata: [
                    'status_after' => 'current',
                    'reason_code' => $reasonCode,
                ]);

                return $target->load('school:id,name,code');
            }

            AcademicYear::query()
                ->where('school_id', $school->id)
                ->where('is_current', true)
                ->update(['is_current' => false]);

            $target->forceFill(['is_current' => true, 'is_active' => true])->save();
            $this->audit->record($admin, 'admin.academic_year.switched', 'success', 'academic_year', $target->id, metadata: [
                'status_after' => 'current',
                'reason_code' => $reasonCode,
            ]);

            return $target->fresh()->load('school:id,name,code');
        });
    }

    public function impact(AcademicYear $target): array
    {
        $current = AcademicYear::query()
            ->where('school_id', $target->school_id)
            ->where('is_current', true)
            ->first();

        return [
            'school' => $target->school()->first(['id', 'name', 'code']),
            'current' => $current ? [
                'id' => $current->id,
                'name' => $current->name,
                'classes' => $current->classes()->count(),
                'memberships' => $current->classMembers()->count(),
            ] : null,
            'target' => [
                'id' => $target->id,
                'name' => $target->name,
                'active' => $target->is_active,
                'classes' => $target->classes()->count(),
                'memberships' => $target->classMembers()->count(),
            ],
        ];
    }
}
