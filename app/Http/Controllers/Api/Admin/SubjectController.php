<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSubjectRequest;
use App\Http\Requests\Admin\UpdateSubjectRequest;
use App\Models\School;
use App\Models\Subject;
use App\Support\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class SubjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'school_id' => ['sometimes', 'integer', 'exists:schools,id'],
            'is_active' => ['sometimes', 'boolean'],
            'search' => ['sometimes', 'string', 'max:120'],
        ]);

        $subjects = Subject::query()
            ->with('school:id,name,code')
            ->when(isset($filters['school_id']), fn ($query) => $query->where('school_id', $filters['school_id']))
            ->when(isset($filters['is_active']), fn ($query) => $query->where('is_active', $filters['is_active']))
            ->when(isset($filters['search']), fn ($query) => $query->where(function ($search) use ($filters): void {
                $search->where('name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('code', 'like', '%'.$filters['search'].'%');
            }))
            ->orderBy('school_id')
            ->orderBy('name')
            ->paginate(30);

        return ApiResponse::success('Daftar mata pelajaran berhasil diambil.', $subjects);
    }

    public function store(StoreSubjectRequest $request): JsonResponse
    {
        $data = $request->validated();
        $school = School::query()->whereKey($data['school_id'])->where('is_active', true)->first();

        if (! $school) {
            return ApiResponse::error('Sekolah tidak ditemukan atau tidak aktif.', 422);
        }

        try {
            $subject = Subject::query()->create($data + ['is_active' => true]);
        } catch (QueryException $exception) {
            if ($this->isUniqueConflict($exception)) {
                return ApiResponse::error('Kode mata pelajaran sudah digunakan pada sekolah ini.', 409);
            }

            throw $exception;
        }

        return ApiResponse::success('Mata pelajaran berhasil dibuat.', $subject->load('school:id,name,code'), 201);
    }

    public function update(UpdateSubjectRequest $request, Subject $subject): JsonResponse
    {
        $data = $request->validated();
        $request->validate([
            'code' => [
                'sometimes',
                Rule::unique('subjects', 'code')->where('school_id', $subject->school_id)->ignore($subject->id),
            ],
        ]);

        try {
            $updated = DB::transaction(function () use ($subject, $data): Subject {
                $locked = Subject::query()->lockForUpdate()->findOrFail($subject->id);
                $locked->update($data);

                return $locked->fresh()->load('school:id,name,code');
            });
        } catch (QueryException $exception) {
            if ($this->isUniqueConflict($exception)) {
                return ApiResponse::error('Kode mata pelajaran sudah digunakan pada sekolah ini.', 409);
            }

            throw $exception;
        }

        return ApiResponse::success('Mata pelajaran berhasil diperbarui.', $updated);
    }

    public function deactivate(Subject $subject): JsonResponse
    {
        $updated = DB::transaction(function () use ($subject): Subject {
            $locked = Subject::query()->lockForUpdate()->findOrFail($subject->id);
            $locked->update(['is_active' => false]);

            return $locked->fresh();
        });

        return ApiResponse::success('Mata pelajaran berhasil dinonaktifkan.', $updated);
    }

    public function activate(Subject $subject): JsonResponse
    {
        $updated = DB::transaction(function () use ($subject): Subject {
            $locked = Subject::query()->lockForUpdate()->findOrFail($subject->id);
            $locked->update(['is_active' => true]);

            return $locked->fresh();
        });

        return ApiResponse::success('Mata pelajaran berhasil diaktifkan.', $updated);
    }

    private function isUniqueConflict(QueryException $exception): bool
    {
        return in_array((string) $exception->getCode(), ['23000', '23505'], true);
    }
}
