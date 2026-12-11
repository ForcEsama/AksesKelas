<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Services\AdminAccountMutationService;
use App\Services\AdminAuditLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SystemConfigurationController extends Controller
{
    private const EDITABLE_SCHOOL_FIELDS = ['name', 'email', 'phone', 'address'];

    public function index(): JsonResponse
    {
        $schools = School::query()->orderBy('name')->get([
            'id', 'name', 'code', 'email', 'phone', 'address', 'is_active',
        ]);

        return ApiResponse::success('Konfigurasi identitas sekolah berhasil diambil.', ['schools' => $schools]);
    }

    public function updateSchool(
        Request $request,
        School $school,
        AdminAccountMutationService $stepUp,
        AdminAuditLogger $audit,
    ): JsonResponse {
        $unexpected = array_diff(array_keys($request->all()), [
            ...self::EDITABLE_SCHOOL_FIELDS, 'step_up_grant', 'confirmed', 'reason_code',
        ]);
        if ($unexpected !== []) {
            throw ValidationException::withMessages(['settings' => 'Pengaturan yang diminta tidak dapat diubah.']);
        }

        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => ['sometimes', 'nullable', 'email', 'max:255'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:30'],
            'address' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'step_up_grant' => ['required', 'string', 'size:64'],
            'confirmed' => ['required', 'accepted'],
            'reason_code' => ['required', 'string', 'regex:/^[A-Z0-9_.-]{1,80}$/'],
        ]);
        $grant = $data['step_up_grant'];
        $reasonCode = $data['reason_code'];
        unset($data['step_up_grant'], $data['confirmed'], $data['reason_code']);
        if ($data === []) {
            throw ValidationException::withMessages(['settings' => 'Pilih setidaknya satu pengaturan yang didukung.']);
        }
        ksort($data);
        $parameters = ['confirmed' => true, 'reason_code' => $reasonCode, 'values' => $data];

        $updated = DB::transaction(function () use ($request, $school, $stepUp, $audit, $grant, $reasonCode, $parameters, $data): School {
            $locked = School::query()->lockForUpdate()->findOrFail($school->id);
            $stepUp->authorize($request, $grant, 'admin.system_config.school.update', 'school', $locked->id, $parameters);
            $locked->fill($data)->save();
            $audit->record($request->user(), 'admin.system_config.school.updated', 'success', 'school', $locked->id, metadata: ['reason_code' => $reasonCode]);

            return $locked->fresh();
        });

        return ApiResponse::success('Identitas sekolah berhasil diperbarui.', [
            'school' => $updated->only(['id', 'name', 'code', 'email', 'phone', 'address', 'is_active']),
        ]);
    }
}
