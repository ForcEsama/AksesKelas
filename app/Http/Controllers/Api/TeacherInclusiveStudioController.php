<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LearningMaterial;
use App\Models\LearningMaterialRevision;
use App\Services\InclusiveContentStudio;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherInclusiveStudioController extends Controller
{
    public function generate(Request $request, LearningMaterial $material, InclusiveContentStudio $studio): JsonResponse
    {
        $data = $request->validate(['external_processing_approved' => ['required', 'accepted']]);
        $revision = $studio->simplify($request->user(), $material, (bool) $data['external_processing_approved']);

        return ApiResponse::success('Draft simplifikasi berhasil dibuat untuk ditinjau.', $revision, 201);
    }

    public function save(Request $request, LearningMaterial $material, LearningMaterialRevision $revision, InclusiveContentStudio $studio): JsonResponse
    {
        $data = $request->validate(['simplified_body' => ['required', 'string', 'max:200000']]);
        $saved = $studio->saveReview($request->user(), $material, $revision, $data['simplified_body']);

        return ApiResponse::success('Draft hasil tinjauan berhasil disimpan.', $saved);
    }

    public function approve(Request $request, LearningMaterial $material, LearningMaterialRevision $revision, InclusiveContentStudio $studio): JsonResponse
    {
        $approved = $studio->approve($request->user(), $material, $revision);

        return ApiResponse::success('Simplifikasi disetujui Guru.', $approved);
    }

    public function accessibility(Request $request, LearningMaterial $material, InclusiveContentStudio $studio): JsonResponse
    {
        return ApiResponse::success('Pemeriksaan otomatis selesai; tinjauan manusia tetap diperlukan.', $studio->checkAccessibility($request->user(), $material));
    }

    public function extract(Request $request, InclusiveContentStudio $studio): JsonResponse
    {
        $data = $request->validate(['document' => ['required', 'file', 'max:'.(int) config('inclusive_studio.documents.max_kb'), 'mimes:pdf,docx']]);

        return ApiResponse::success('Teks dokumen berhasil diekstrak. Periksa dan koreksi sebelum disimpan.', $studio->extract($data['document']));
    }
}
