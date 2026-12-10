<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\MyClassDataConflict;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\LearningMaterialListRequest;
use App\Models\LearningMaterial;
use App\Models\LearningMaterialAttachment;
use App\Models\StudentMaterialBookmark;
use App\Models\StudentMaterialProgress;
use App\Services\LearningMaterialAudioService;
use App\Services\LearningMaterialService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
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

    public function show(Request $request, LearningMaterial $material, LearningMaterialService $materials): JsonResponse
    {
        try {
            Gate::authorize('view', $material);
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        $payload = $materials->payload($material, forStudent: true);
        $userId = $request->user()?->id;

        if ($userId !== null) {
            $payload['is_bookmarked'] = Schema::hasTable('student_material_bookmarks')
                ? StudentMaterialBookmark::query()
                    ->where('user_id', $userId)
                    ->where('learning_material_id', $material->id)
                    ->exists()
                : false;

            if (Schema::hasTable('student_material_progress')) {
                $progress = StudentMaterialProgress::query()->firstOrCreate(
                    ['user_id' => $userId, 'learning_material_id' => $material->id],
                    ['is_completed' => false, 'last_accessed_at' => now()],
                );
                $progress->forceFill(['last_accessed_at' => now()])->save();
                $payload['is_completed'] = (bool) $progress->is_completed;
            } else {
                $payload['is_completed'] = false;
            }
        }

        return ApiResponse::success('Materi pembelajaran berhasil diambil.', $payload);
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

    public function selectedAudio(
        Request $request,
        LearningMaterial $material,
        LearningMaterialAudioService $audioService,
    ): Response {
        try {
            Gate::authorize('view', $material);
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        $validated = $request->validate([
            'voice' => ['nullable', 'string', Rule::in(array_keys(config('learning_material_audio.edge.voices', [])))],
            'text' => ['required', 'string', 'min:1', 'max:'.(int) config('learning_material_audio.edge.max_input_characters', 2600)],
        ]);

        if (! $audioService->isReadableExcerpt($material, $validated['text'])) {
            return ApiResponse::error('Teks yang diminta tidak ditemukan pada materi ini.', 422);
        }

        if (! $audioService->isAllowedForExternalProcessing($material)) {
            return ApiResponse::error('Audio server tidak diaktifkan untuk materi ini. Gunakan suara lokal pada perangkat.', 503);
        }

        try {
            $path = $audioService->resolveAudioFile($material, $validated['voice'] ?? 'female', $validated['text']);
        } catch (RuntimeException $exception) {
            return ApiResponse::error($exception->getMessage(), 503);
        }

        return $this->privateAudioResponse($path);
    }

    public function audio(
        Request $request,
        LearningMaterial $material,
        LearningMaterialAudioService $audioService,
    ): Response {
        try {
            Gate::authorize('view', $material);
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        $validated = $request->validate([
            'voice' => ['nullable', 'string', Rule::in(array_keys(config('learning_material_audio.edge.voices', [])))],
        ]);

        if (! $audioService->isAllowedForExternalProcessing($material)) {
            return ApiResponse::error('Audio server tidak diaktifkan untuk materi ini. Gunakan suara lokal pada perangkat.', 503);
        }

        try {
            $path = $audioService->resolveAudioFile($material, $validated['voice'] ?? 'female');
        } catch (RuntimeException $exception) {
            return ApiResponse::error($exception->getMessage(), 503);
        }

        return $this->privateAudioResponse($path);
    }

    private function privateAudioResponse(string $path): BinaryFileResponse
    {
        $response = response()->file($path, [
            'Content-Type' => 'audio/mpeg',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->headers->set('Cache-Control', 'private, no-store, max-age=0');

        return $response;
    }
}
