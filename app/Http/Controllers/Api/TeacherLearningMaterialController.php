<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\LearningMaterialListRequest;
use App\Http\Requests\Teacher\StoreLearningMaterialAttachmentRequest;
use App\Http\Requests\Teacher\StoreLearningMaterialRequest;
use App\Http\Requests\Teacher\UpdateLearningMaterialRequest;
use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use App\Services\LearningMaterialService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class TeacherLearningMaterialController extends Controller
{
    public function index(LearningMaterialListRequest $request, LearningMaterialService $materials): JsonResponse
    {
        return ApiResponse::success(
            'Daftar materi Guru berhasil diambil.',
            $materials->teacherList($request->user(), $request->validated()),
        );
    }

    public function store(StoreLearningMaterialRequest $request, LearningMaterialService $materials): JsonResponse
    {
        $material = $materials->create($request->user(), $request->validated());

        return ApiResponse::success('Draft materi berhasil dibuat.', $materials->payload($material), 201);
    }

    public function show(LearningMaterial $material, LearningMaterialService $materials): JsonResponse
    {
        Gate::authorize('view', $material);

        return ApiResponse::success('Materi berhasil diambil.', $materials->payload($material, teacherId: (int) request()->user()->id));
    }

    public function update(
        UpdateLearningMaterialRequest $request,
        LearningMaterial $material,
        LearningMaterialService $materials,
    ): JsonResponse {
        $updated = $materials->update($request->user(), $material, $request->validated());

        return ApiResponse::success('Materi berhasil diperbarui.', $materials->payload($updated));
    }

    public function publish(Request $request, LearningMaterial $material, LearningMaterialService $materials): JsonResponse
    {
        Gate::authorize('publish', $material);
        $published = $materials->publish($request->user(), $material);

        return ApiResponse::success('Materi berhasil dipublikasikan.', $materials->payload($published));
    }

    public function archive(Request $request, LearningMaterial $material, LearningMaterialService $materials): JsonResponse
    {
        Gate::authorize('archive', $material);
        $archived = $materials->archive($request->user(), $material);

        return ApiResponse::success('Materi berhasil diarsipkan.', $materials->payload($archived));
    }

    public function attach(
        StoreLearningMaterialAttachmentRequest $request,
        LearningMaterial $material,
        LearningMaterialService $materials,
    ): JsonResponse {
        $attachment = $materials->attach($request->user(), $material, $request->file('file'));

        return ApiResponse::success('Lampiran materi berhasil ditambahkan.', [
            'id' => $attachment->id,
            'original_name' => $attachment->original_name,
            'mime_type' => $attachment->mime_type,
            'file_size' => $attachment->file_size,
        ], 201);
    }

    public function removeAttachment(
        Request $request,
        LearningMaterial $material,
        LearningMaterialAttachment $attachment,
        LearningMaterialService $materials,
    ): JsonResponse {
        Gate::authorize('manageAttachment', $material);
        $materials->removeAttachment($request->user(), $material, $attachment);

        return ApiResponse::success('Lampiran materi berhasil dinonaktifkan.');
    }
}
