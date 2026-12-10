<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAcademicYearRequest;
use App\Http\Requests\Admin\UpdateAcademicYearRequest;
use App\Models\AcademicYear;
use App\Models\School;
use App\Services\AcademicYearSwitchService;
use App\Support\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class AcademicYearController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'school_id' => ['sometimes', 'integer', 'exists:schools,id'],
            'is_current' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $years = AcademicYear::query()
            ->with('school:id,name,code')
            ->when(isset($filters['school_id']), fn ($query) => $query->where('school_id', $filters['school_id']))
            ->when(isset($filters['is_current']), fn ($query) => $query->where('is_current', $filters['is_current']))
            ->when(isset($filters['is_active']), fn ($query) => $query->where('is_active', $filters['is_active']))
            ->orderBy('school_id')
            ->orderByDesc('name')
            ->paginate(30);

        return ApiResponse::success('Daftar tahun ajaran berhasil diambil.', $years);
    }

    public function store(StoreAcademicYearRequest $request): JsonResponse
    {
        $data = $request->validated();
        if ($data['is_current'] ?? false) {
            return ApiResponse::error('Tahun ajaran berjalan hanya dapat diubah melalui alur switching terverifikasi.', 403);
        }
        $school = School::query()->whereKey($data['school_id'])->where('is_active', true)->first();

        if (! $school) {
            return ApiResponse::error('Sekolah tidak ditemukan atau tidak aktif.', 422);
        }

        try {
            $year = DB::transaction(function () use ($data, $school): AcademicYear {
                School::query()->lockForUpdate()->findOrFail($school->id);

                if ($data['is_current'] ?? false) {
                    AcademicYear::query()
                        ->where('school_id', $school->id)
                        ->where('is_current', true)
                        ->update(['is_current' => false]);
                }

                return AcademicYear::query()->create([
                    ...$data,
                    'is_active' => true,
                ]);
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConflict($exception)) {
                return ApiResponse::error('Tahun ajaran tersebut sudah terdaftar untuk sekolah ini.', 409);
            }

            throw $exception;
        }

        return ApiResponse::success('Tahun ajaran berhasil dibuat.', $year->load('school:id,name,code'), 201);
    }

    public function show(AcademicYear $academicYear): JsonResponse
    {
        return ApiResponse::success(
            'Detail tahun ajaran berhasil diambil.',
            $academicYear->load('school:id,name,code'),
        );
    }

    public function switchPreview(AcademicYear $academicYear, AcademicYearSwitchService $switcher): JsonResponse
    {
        return ApiResponse::success('Dampak pergantian tahun ajaran berhasil dihitung.', $switcher->impact($academicYear));
    }

    public function switchCurrent(Request $request, AcademicYear $academicYear, AcademicYearSwitchService $switcher): JsonResponse
    {
        $data = $request->validate([
            'reason_code' => ['required', 'string', 'in:NEW_ACADEMIC_PERIOD,CORRECT_SELECTION'],
            'confirmed' => ['required', 'accepted'],
            'step_up_grant' => ['required', 'string', 'size:64'],
        ]);
        $parameters = ['confirmed' => true, 'reason_code' => $data['reason_code']];
        $token = $request->user()->currentAccessToken();
        $credentialType = $token instanceof PersonalAccessToken ? 'api_token' : 'web_session';
        $credentialIdentifier = $token instanceof PersonalAccessToken
            ? (string) $token->getKey()
            : (string) $request->session()->getId();

        $year = $switcher->switch(
            $request->user(),
            (int) $academicYear->getKey(),
            $data['reason_code'],
            $data['step_up_grant'],
            $parameters,
            $credentialType,
            $credentialIdentifier,
        );

        return ApiResponse::success('Tahun ajaran berjalan berhasil diperbarui.', $year);
    }

    public function update(UpdateAcademicYearRequest $request, AcademicYear $academicYear): JsonResponse
    {
        $data = $request->validated();
        if (array_key_exists('is_current', $data)) {
            return ApiResponse::error('Tahun ajaran berjalan hanya dapat diubah melalui alur switching terverifikasi.', 403);
        }

        if (
            isset($data['name'])
            && $data['name'] !== $academicYear->name
            && ($academicYear->classes()->exists() || $academicYear->classMembers()->exists())
        ) {
            return ApiResponse::error('Nama tahun ajaran tidak dapat diubah setelah digunakan kelas atau keanggotaan.', 409);
        }

        try {
            $year = DB::transaction(function () use ($data, $academicYear): AcademicYear {
                School::query()->lockForUpdate()->findOrFail($academicYear->school_id);
                $year = AcademicYear::query()->lockForUpdate()->findOrFail($academicYear->id);

                if ($data['is_current'] ?? false) {
                    $data['is_active'] = true;
                    AcademicYear::query()
                        ->where('school_id', $year->school_id)
                        ->where('id', '!=', $year->id)
                        ->where('is_current', true)
                        ->update(['is_current' => false]);
                }

                $year->update($data);

                return $year->fresh()->load('school:id,name,code');
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConflict($exception)) {
                return ApiResponse::error('Tahun ajaran tersebut sudah terdaftar untuk sekolah ini.', 409);
            }

            throw $exception;
        }

        return ApiResponse::success('Tahun ajaran berhasil diperbarui.', $year);
    }

    public function activate(AcademicYear $academicYear): JsonResponse
    {
        $year = DB::transaction(function () use ($academicYear): AcademicYear {
            School::query()->lockForUpdate()->findOrFail($academicYear->school_id);
            $year = AcademicYear::query()->lockForUpdate()->findOrFail($academicYear->id);
            $year->update(['is_active' => true]);

            return $year->fresh();
        });

        return ApiResponse::success('Tahun ajaran berhasil diaktifkan.', $year);
    }

    public function deactivate(AcademicYear $academicYear): JsonResponse
    {
        $result = DB::transaction(function () use ($academicYear): ?AcademicYear {
            School::query()->lockForUpdate()->findOrFail($academicYear->school_id);
            $year = AcademicYear::query()->lockForUpdate()->findOrFail($academicYear->id);

            if ($year->is_current) {
                return null;
            }

            $year->update(['is_active' => false]);

            return $year->fresh();
        });

        if (! $result) {
            return ApiResponse::error('Tahun ajaran berjalan harus diganti sebelum dinonaktifkan.', 409);
        }

        return ApiResponse::success('Tahun ajaran berhasil dinonaktifkan.', $result);
    }

    private function isUniqueConflict(QueryException $exception): bool
    {
        return in_array((string) $exception->getCode(), ['23000', '23505'], true);
    }
}
