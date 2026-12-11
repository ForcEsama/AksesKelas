<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminEmergencyNotification;
use App\Models\User;
use App\Services\AdminAccountMutationService;
use App\Services\AdminAuditLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class EmergencyNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $rows = AdminEmergencyNotification::query()->withCount('recipients')->latest()->paginate(20);

        return ApiResponse::success('Notifikasi darurat berhasil diambil.', $rows);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'school_id' => ['required', 'integer', 'exists:schools,id'],
            'title' => ['required', 'string', 'max:160'],
            'body' => ['required', 'string', 'max:4000'],
            'recipient_type' => ['required', 'in:all_school,teachers,students,classes'],
            'recipient_ids' => ['sometimes', 'array', 'max:100'],
            'recipient_ids.*' => ['integer', 'distinct', 'min:1'],
            'reason' => ['required', 'string', 'min:8', 'max:500'],
        ]);
        if ($data['recipient_type'] === 'classes' && empty($data['recipient_ids'])) {
            throw ValidationException::withMessages(['recipient_ids' => 'Pilih setidaknya satu kelas.']);
        }
        $this->eligibleRecipients($data['school_id'], $data['recipient_type'], $data['recipient_ids'] ?? []);
        $item = AdminEmergencyNotification::query()->create([
            ...$data,
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]);

        return ApiResponse::success('Draf notifikasi darurat dibuat.', $item, 201);
    }

    public function update(Request $request, AdminEmergencyNotification $notification): JsonResponse
    {
        abort_unless($notification->status === 'draft', 409, 'Hanya draf yang dapat diubah.');
        $data = $request->validate([
            'school_id' => ['sometimes', 'required', 'integer', 'exists:schools,id'],
            'title' => ['sometimes', 'required', 'string', 'max:160'],
            'body' => ['sometimes', 'required', 'string', 'max:4000'],
            'recipient_type' => ['sometimes', 'required', 'in:all_school,teachers,students,classes'],
            'recipient_ids' => ['sometimes', 'array', 'max:100'],
            'recipient_ids.*' => ['integer', 'distinct', 'min:1'],
            'reason' => ['sometimes', 'required', 'string', 'min:8', 'max:500'],
        ]);
        $scope = $data['recipient_type'] ?? $notification->recipient_type;
        $ids = $data['recipient_ids'] ?? $notification->recipient_ids ?? [];
        if ($scope === 'classes' && $ids === []) {
            throw ValidationException::withMessages(['recipient_ids' => 'Pilih setidaknya satu kelas.']);
        }
        $this->eligibleRecipients($data['school_id'] ?? $notification->school_id, $scope, $ids);
        $notification->fill($data)->save();

        return ApiResponse::success('Draf notifikasi diperbarui.', $notification->fresh());
    }

    public function show(AdminEmergencyNotification $notification): JsonResponse
    {
        $notification->loadCount('recipients');

        return ApiResponse::success('Detail notifikasi darurat berhasil diambil.', $notification);
    }

    public function preview(AdminEmergencyNotification $notification): JsonResponse
    {
        return ApiResponse::success('Pratinjau penerima berhasil dihitung.', [
            'notification_id' => $notification->id,
            'recipient_count' => $this->eligibleRecipients($notification->school_id, $notification->recipient_type, $notification->recipient_ids ?? [])->count(),
            'scope' => $notification->recipient_type,
            'configuration_hash' => $this->configurationHash($notification),
        ]);
    }

    public function publish(Request $request, AdminEmergencyNotification $notification, AdminAccountMutationService $stepUp, AdminAuditLogger $audit): JsonResponse
    {
        $data = $request->validate([
            'step_up_grant' => ['required', 'string', 'size:64'],
            'confirmed' => ['required', 'accepted'],
            'reason_code' => ['required', 'string', 'regex:/^[A-Z0-9_.-]{1,80}$/'],
            'reason' => ['required', 'string', 'min:8', 'max:500'],
            'configuration_hash' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/'],
        ]);
        $parameters = ['confirmed' => true, 'reason_code' => $data['reason_code'], 'reason' => trim($data['reason']), 'configuration_hash' => $data['configuration_hash']];

        try {
            $published = DB::transaction(function () use ($request, $notification, $stepUp, $audit, $data, $parameters): AdminEmergencyNotification {
                $locked = AdminEmergencyNotification::query()->lockForUpdate()->findOrFail($notification->id);
                abort_unless($locked->status === 'draft', 409, 'Notifikasi bukan draf yang dapat diterbitkan.');
                abort_unless(hash_equals($this->configurationHash($locked), $data['configuration_hash']), 409, 'Draf berubah setelah pratinjau. Periksa kembali sebelum menerbitkan.');
                $recipients = $this->eligibleRecipients($locked->school_id, $locked->recipient_type, $locked->recipient_ids ?? []);
                abort_if($recipients->isEmpty(), 422, 'Cakupan tidak memiliki penerima aktif.');
                $stepUp->authorize($request, $data['step_up_grant'], 'admin.emergency.notification.publish', 'emergency_notification', $locked->id, $parameters);
                $locked->recipients()->createMany($recipients->map(fn (int $userId): array => ['user_id' => $userId])->all());
                $locked->forceFill(['status' => 'published', 'published_at' => now()])->save();
                $audit->record($request->user(), 'admin.emergency.notification.published', 'success', 'emergency_notification', $locked->id, metadata: ['reason_code' => $data['reason_code'], 'target_count' => $recipients->count()]);

                return $locked->fresh()->loadCount('recipients');
            });
        } catch (Throwable $exception) {
            $audit->record($request->user(), 'admin.emergency.notification.published', 'denied', 'emergency_notification', $notification->id, metadata: ['reason_code' => $data['reason_code']]);
            throw $exception;
        }

        return ApiResponse::success('Notifikasi darurat diterbitkan kepada penerima yang dipreview.', $published);
    }

    public function cancel(Request $request, AdminEmergencyNotification $notification, AdminAccountMutationService $stepUp, AdminAuditLogger $audit): JsonResponse
    {
        $data = $request->validate([
            'step_up_grant' => ['required', 'string', 'size:64'],
            'confirmed' => ['required', 'accepted'],
            'reason_code' => ['required', 'string', 'regex:/^[A-Z0-9_.-]{1,80}$/'],
            'reason' => ['required', 'string', 'min:8', 'max:500'],
        ]);
        $parameters = ['confirmed' => true, 'reason_code' => $data['reason_code'], 'reason' => trim($data['reason'])];
        try {
            DB::transaction(function () use ($request, $notification, $stepUp, $audit, $data, $parameters): void {
                $locked = AdminEmergencyNotification::query()->lockForUpdate()->findOrFail($notification->id);
                abort_unless($locked->status === 'published', 409, 'Hanya notifikasi terbit yang dapat dibatalkan.');
                $stepUp->authorize($request, $data['step_up_grant'], 'admin.emergency.notification.cancel', 'emergency_notification', $locked->id, $parameters);
                $locked->forceFill(['status' => 'cancelled', 'cancelled_at' => now()])->save();
                $audit->record($request->user(), 'admin.emergency.notification.cancelled', 'success', 'emergency_notification', $locked->id, metadata: ['reason_code' => $data['reason_code']]);
            });
        } catch (Throwable $exception) {
            $audit->record($request->user(), 'admin.emergency.notification.cancelled', 'denied', 'emergency_notification', $notification->id, metadata: ['reason_code' => $data['reason_code']]);
            throw $exception;
        }

        return ApiResponse::success('Notifikasi darurat dibatalkan; riwayat dan status baca tetap dipertahankan.');
    }

    private function eligibleRecipients(int $schoolId, string $scope, array $classIds): Collection
    {
        $query = User::query()->where('school_id', $schoolId)->where('is_active', true)
            ->whereHas('userRoles.role', fn ($role) => $role->whereIn('slug', match ($scope) {
                'teachers' => ['teacher'], 'students' => ['student'], default => ['teacher', 'student'],
            }));
        if ($scope === 'classes') {
            $classYears = DB::table('classes as classrooms')
                ->join('academic_years as years', 'years.id', '=', 'classrooms.academic_year_id')
                ->where('classrooms.school_id', $schoolId)
                ->whereIn('classrooms.id', $classIds)
                ->where('classrooms.is_active', true)
                ->where('years.school_id', $schoolId)
                ->where('years.is_current', true)
                ->where('years.is_active', true)
                ->pluck('classrooms.academic_year_id', 'classrooms.id');
            if ($classYears->count() !== count(array_unique($classIds))) {
                throw ValidationException::withMessages(['recipient_ids' => 'Kelas penerima tidak valid untuk sekolah yang dipilih.']);
            }
            $classMembers = DB::table('class_members as memberships')
                ->join('users', 'users.id', '=', 'memberships.user_id')
                ->join('user_roles', 'user_roles.user_id', '=', 'users.id')
                ->join('roles', 'roles.id', '=', 'user_roles.role_id')
                ->whereIn('memberships.class_id', $classYears->keys())
                ->whereIn('memberships.academic_year_id', $classYears->values())
                ->where('memberships.school_id', $schoolId)
                ->where('memberships.is_active', true)
                ->where('users.school_id', $schoolId)
                ->where('users.is_active', true)
                ->whereColumn('roles.slug', 'memberships.member_role')
                ->whereIn('roles.slug', ['teacher', 'student'])
                ->distinct()->pluck('users.id');
            $query->whereIn('id', $classMembers);
        }

        return $query->orderBy('id')->pluck('id')->map(fn ($id): int => (int) $id);
    }

    private function configurationHash(AdminEmergencyNotification $notification): string
    {
        $recipientIds = array_map('intval', $notification->recipient_ids ?? []);
        sort($recipientIds, SORT_NUMERIC);

        return hash('sha256', json_encode([
            'school_id' => (int) $notification->school_id,
            'recipient_type' => $notification->recipient_type,
            'recipient_ids' => $recipientIds,
            'title' => $notification->title,
            'body' => $notification->body,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
}
