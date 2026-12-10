<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\MyClassDataConflict;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\ExplainLearningMaterialRequest;
use App\Models\LearningMaterial;
use App\Services\StudentAiLearning;
use App\Services\StudentLearningRecommendations;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentAiLearningController extends Controller
{
    public function recommendations(Request $request, StudentLearningRecommendations $recommendations): JsonResponse
    {
        $validated = $request->validate(['subject_id' => ['sometimes', 'integer', 'min:1']]);

        try {
            $data = $recommendations->for($request->user(), $validated['subject_id'] ?? null);
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return ApiResponse::success('Rekomendasi belajar berhasil diambil.', $data);
    }

    public function availability(): JsonResponse
    {
        $configured = (bool) config('inclusive_studio.ai.enabled')
            && filled(config('inclusive_studio.ai.endpoint'))
            && filled(config('inclusive_studio.ai.api_key'))
            && filled(config('inclusive_studio.ai.model'));

        return ApiResponse::success('Status bantuan belajar berhasil diambil.', [
            'provider_configured' => $configured,
            'deterministic_recommendations_available' => true,
            'external_revision_approval_configured' => (array) config('inclusive_studio.ai.approved_revision_hashes', []) !== [],
        ]);
    }

    public function explain(ExplainLearningMaterialRequest $request, LearningMaterial $material, StudentAiLearning $assistant): JsonResponse
    {
        try {
            $data = $assistant->explain(
                $request->user(),
                $material,
                trim($request->validated('selected_text')),
                $request->validated('mode'),
            );
        } catch (AuthorizationException $exception) {
            return ApiResponse::error('Materi tidak ditemukan atau tidak dapat diakses.', 404);
        }

        return ApiResponse::success('Penjelasan berhasil dibuat.', $data);
    }
}
