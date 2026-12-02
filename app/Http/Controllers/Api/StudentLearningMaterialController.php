<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\MyClassDataConflict;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\LearningMaterialListRequest;
use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use App\Services\LearningMaterialService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class StudentLearningMaterialController extends Controller
{
    public function index(LearningMaterialListRequest $request, LearningMaterialService $materials): JsonResponse
    {
        try {
            $page = $materials->studentList($request->user(), $request->validated());
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return ApiResponse::success('Daftar materi pembelajaran berhasil diambil.', $page);
    }

    public function show(LearningMaterial $material, LearningMaterialService $materials): JsonResponse
    {
        try {
            Gate::authorize('view', $material);
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return ApiResponse::success('Materi pembelajaran berhasil diambil.', $materials->payload($material));
    }

    public function attachment(
        Request $request,
        LearningMaterial $material,
        LearningMaterialAttachment $attachment,
        LearningMaterialService $materials,
    ): Response {
        try {
            return $materials->streamStudentAttachment($request->user(), $material, $attachment);
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }
    }
}
