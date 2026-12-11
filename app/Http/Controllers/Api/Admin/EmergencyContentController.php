<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminEmergencyContentState;
use App\Models\ClassMember;
use App\Models\Evaluation;
use App\Models\LearningMaterial;
use App\Services\AdminAccountMutationService;
use App\Services\AdminAuditLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class EmergencyContentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'search' => ['sometimes', 'string', 'max:120'],
            'type' => ['sometimes', 'in:material,evaluation'],
            'status' => ['sometimes', 'in:all,restricted,available'],
        ]);
        $items = collect();
        if (! isset($filters['type']) || $filters['type'] === 'material') {
            $items = $items->concat(LearningMaterial::query()
                ->with('classSubject.classroom:id,name,academic_year')
                ->when(isset($filters['search']), fn ($q) => $q->where('title', 'like', '%'.$filters['search'].'%'))
                ->latest('updated_at')->limit(100)->get()->map(fn (LearningMaterial $item): array => $this->materialSummary($item)));
        }
        if (! isset($filters['type']) || $filters['type'] === 'evaluation') {
            $items = $items->concat(Evaluation::query()
                ->with('classSubject.classroom:id,name,academic_year')
                ->when(isset($filters['search']), fn ($q) => $q->where('title', 'like', '%'.$filters['search'].'%'))
                ->latest('updated_at')->limit(100)->get()->map(fn (Evaluation $item): array => $this->evaluationSummary($item)));
        }

        $items = $items->map(function (array $item): array {
            $state = AdminEmergencyContentState::query()
                ->where('resource_type', $item['type'])
                ->where('resource_id', $item['id'])
                ->where('is_restricted', true)
                ->first();
            $item['is_restricted'] = $state !== null;
            $item['restriction_reason'] = $state?->reason;

            return $item;
        })->when(($filters['status'] ?? 'all') === 'restricted', fn ($rows) => $rows->where('is_restricted', true))
            ->when(($filters['status'] ?? 'all') === 'available', fn ($rows) => $rows->where('is_restricted', false))
            ->sortByDesc('updated_at')->take(100)->values();

        return ApiResponse::success('Inventaris kontrol konten berhasil diambil.', ['items' => $items]);
    }

    public function show(string $type, int $id): JsonResponse
    {
        $resource = $this->resource($type, $id);
        $item = $type === 'material' ? $this->materialSummary($resource) : $this->evaluationSummary($resource);
        $item['is_restricted'] = AdminEmergencyContentState::query()
            ->where('resource_type', $type)->where('resource_id', $id)->where('is_restricted', true)->exists();
        $item['impact'] = $this->impact($type, $resource);

        return ApiResponse::success('Detail kontrol konten berhasil diambil.', $item);
    }

    public function restrict(Request $request, string $type, int $id, AdminAccountMutationService $stepUp, AdminAuditLogger $audit): JsonResponse
    {
        return $this->changeState($request, $type, $id, true, $stepUp, $audit);
    }

    public function restore(Request $request, string $type, int $id, AdminAccountMutationService $stepUp, AdminAuditLogger $audit): JsonResponse
    {
        return $this->changeState($request, $type, $id, false, $stepUp, $audit);
    }

    private function changeState(Request $request, string $type, int $id, bool $restrict, AdminAccountMutationService $stepUp, AdminAuditLogger $audit): JsonResponse
    {
        abort_unless(in_array($type, ['material', 'evaluation'], true), 404);
        $data = $request->validate([
            'step_up_grant' => ['required', 'string', 'size:64'],
            'confirmed' => ['required', 'accepted'],
            'reason' => ['required', 'string', 'min:8', 'max:500'],
            'reason_code' => ['required', 'string', 'regex:/^[A-Z0-9_.-]{1,80}$/'],
        ]);
        $parameters = ['confirmed' => true, 'reason_code' => $data['reason_code'], 'reason' => trim($data['reason'])];
        $resource = $this->resource($type, $id);
        $action = $restrict ? 'admin.emergency.content.restrict' : 'admin.emergency.content.restore';
        try {
            $status = DB::transaction(function () use ($request, $type, $id, $restrict, $stepUp, $audit, $data, $parameters, $action): array {
                $locked = $type === 'material'
                    ? LearningMaterial::query()->lockForUpdate()->findOrFail($id)
                    : Evaluation::query()->lockForUpdate()->findOrFail($id);
                $stepUp->authorize($request, $data['step_up_grant'], $action, $type, $id, $parameters);
                $state = AdminEmergencyContentState::query()->where('resource_type', $type)->where('resource_id', $id)->lockForUpdate()->first();
                if ($restrict) {
                    abort_if($state?->is_restricted === true, 409, 'Konten sudah dibatasi.');
                    AdminEmergencyContentState::query()->updateOrCreate(
                        ['resource_type' => $type, 'resource_id' => $id],
                        ['is_restricted' => true, 'reason' => trim($data['reason']), 'changed_by' => $request->user()->id],
                    );
                } else {
                    abort_unless($state?->is_restricted === true, 409, 'Konten tidak sedang dibatasi.');
                    $state->forceFill(['is_restricted' => false, 'reason' => trim($data['reason']), 'changed_by' => $request->user()->id])->save();
                }
                $audit->record($request->user(), $action, 'success', $type, $id, metadata: ['reason_code' => $data['reason_code'], 'status_before' => $restrict ? 'available' : 'restricted', 'status_after' => $restrict ? 'restricted' : 'available']);

                return ['is_restricted' => $restrict, 'type' => $type, 'id' => $locked->id];
            });
        } catch (Throwable $exception) {
            $audit->record($request->user(), $action, 'denied', $type, $id, metadata: ['reason_code' => $data['reason_code']]);
            throw $exception;
        }

        return ApiResponse::success($restrict ? 'Akses konten dibatasi.' : 'Akses konten dipulihkan.', $status);
    }

    private function resource(string $type, int $id): LearningMaterial|Evaluation
    {
        abort_unless(in_array($type, ['material', 'evaluation'], true), 404);

        return $type === 'material'
            ? LearningMaterial::query()->with('classSubject.classroom:id,name,academic_year')->findOrFail($id)
            : Evaluation::query()->with('classSubject.classroom:id,name,academic_year')->findOrFail($id);
    }

    private function materialSummary(LearningMaterial $item): array
    {
        return ['type' => 'material', 'id' => $item->id, 'title' => $item->title, 'content_type' => $item->content_type,
            'status' => $item->status, 'updated_at' => $item->updated_at?->toIso8601String(),
            'class' => $item->classSubject?->classroom?->name, 'academic_year' => $item->classSubject?->classroom?->academic_year];
    }

    private function evaluationSummary(Evaluation $item): array
    {
        return ['type' => 'evaluation', 'id' => $item->id, 'title' => $item->title, 'content_type' => 'evaluation',
            'status' => $item->status, 'updated_at' => $item->updated_at?->toIso8601String(),
            'class' => $item->classSubject?->classroom?->name, 'academic_year' => $item->classSubject?->classroom?->academic_year];
    }

    private function impact(string $type, LearningMaterial|Evaluation $resource): array
    {
        $classId = $resource->classSubject?->class_id;
        $classroom = $resource->classSubject?->classroom;
        $currentYearId = $classroom?->school?->currentAcademicYear?->id;
        $activeStudents = $classId && $currentYearId
            ? ClassMember::query()->where('class_id', $classId)->where('school_id', $classroom->school_id)
                ->where('academic_year_id', $currentYearId)->where('member_role', 'student')->where('is_active', true)->count()
            : 0;

        return [
            'class' => $resource->classSubject?->classroom?->name,
            'active_students' => $activeStudents,
            'in_progress_attempts' => $type === 'evaluation' ? $resource->attempts()->where('status', 'in_progress')->count() : 0,
            'submitted_attempts_preserved' => $type === 'evaluation' ? $resource->attempts()->where('status', 'submitted')->count() : 0,
        ];
    }
}
