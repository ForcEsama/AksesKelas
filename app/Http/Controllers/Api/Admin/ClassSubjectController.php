<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AssignSubjectRequest;
use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\ClassSubject;
use App\Models\Subject;
use App\Support\ApiResponse;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ClassSubjectController extends Controller
{
    public function index(ClassRoom $class): JsonResponse
    {
        $mappings = ClassSubject::query()
            ->where('class_id', $class->id)
            ->where('school_id', $class->school_id)
            ->with('subject:id,school_id,code,name,description,is_active')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return ApiResponse::success('Daftar mata pelajaran kelas berhasil diambil.', $mappings);
    }

    public function store(AssignSubjectRequest $request, ClassRoom $class): JsonResponse
    {
        $data = $request->validated();

        try {
            [$mapping, $created] = DB::transaction(function () use ($class, $data): array {
                $lockedClass = ClassRoom::query()->lockForUpdate()->findOrFail($class->id);
                $subject = Subject::query()->lockForUpdate()->findOrFail($data['subject_id']);
                $year = AcademicYear::query()->whereKey($lockedClass->academic_year_id)->lockForUpdate()->first();

                if (! $lockedClass->is_active || ! $year?->is_active) {
                    throw new \DomainException('Kelas dan tahun ajaran harus aktif untuk mengatur mata pelajaran.');
                }

                if (! $subject->is_active || (int) $subject->school_id !== (int) $lockedClass->school_id) {
                    throw new \DomainException('Mata pelajaran harus aktif dan berasal dari sekolah kelas.');
                }

                $mapping = ClassSubject::query()
                    ->where('class_id', $lockedClass->id)
                    ->where('subject_id', $subject->id)
                    ->lockForUpdate()
                    ->first();

                if ($mapping?->is_active) {
                    throw new \DomainException('Mata pelajaran sudah ditetapkan pada kelas ini.');
                }

                if ($mapping) {
                    $mapping->update([
                        'school_id' => $lockedClass->school_id,
                        'is_active' => true,
                        'sort_order' => $data['sort_order'] ?? $mapping->sort_order,
                        'assigned_at' => now(),
                        'removed_at' => null,
                    ]);

                    return [$mapping->fresh()->load('subject:id,school_id,code,name,description,is_active'), false];
                }

                $mapping = ClassSubject::query()->create([
                    'school_id' => $lockedClass->school_id,
                    'class_id' => $lockedClass->id,
                    'subject_id' => $subject->id,
                    'is_active' => true,
                    'sort_order' => $data['sort_order'] ?? 0,
                    'assigned_at' => now(),
                ]);

                return [$mapping->load('subject:id,school_id,code,name,description,is_active'), true];
            });
        } catch (\DomainException $exception) {
            $status = str_contains($exception->getMessage(), 'sudah ditetapkan') ? 409 : 422;

            return ApiResponse::error($exception->getMessage(), $status);
        } catch (QueryException $exception) {
            if ($this->isUniqueConflict($exception)) {
                return ApiResponse::error('Pemetaan mata pelajaran sudah ada. Muat ulang data kelas.', 409);
            }

            throw $exception;
        }

        return ApiResponse::success(
            $created ? 'Mata pelajaran berhasil ditetapkan.' : 'Pemetaan mata pelajaran diaktifkan kembali.',
            $mapping,
            $created ? 201 : 200,
        );
    }

    public function destroy(ClassRoom $class, Subject $subject): JsonResponse
    {
        $mapping = DB::transaction(function () use ($class, $subject): ?ClassSubject {
            $lockedClass = ClassRoom::query()->lockForUpdate()->findOrFail($class->id);
            $mapping = ClassSubject::query()
                ->where('class_id', $lockedClass->id)
                ->where('subject_id', $subject->id)
                ->where('school_id', $lockedClass->school_id)
                ->lockForUpdate()
                ->first();

            if (! $mapping || ! $mapping->is_active) {
                return $mapping;
            }

            $mapping->update([
                'is_active' => false,
                'removed_at' => now(),
            ]);

            return $mapping->fresh()->load('subject:id,school_id,code,name,description,is_active');
        });

        if (! $mapping) {
            return ApiResponse::error('Pemetaan mata pelajaran tidak ditemukan.', 404);
        }

        return ApiResponse::success('Pemetaan mata pelajaran berhasil dinonaktifkan.', $mapping);
    }

    private function isUniqueConflict(QueryException $exception): bool
    {
        return in_array((string) $exception->getCode(), ['23000', '23505'], true);
    }
}
