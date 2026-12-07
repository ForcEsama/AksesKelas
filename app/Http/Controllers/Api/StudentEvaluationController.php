<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\MyClassDataConflict;
use App\Http\Controllers\Controller;
use App\Http\Requests\Student\SaveEvaluationAnswerRequest;
use App\Http\Requests\Student\StudentEvaluationListRequest;
use App\Models\Evaluation;
use App\Models\EvaluationQuestion;
use App\Models\EvaluationQuestionAttachment;
use App\Services\EvaluationGradingService;
use App\Services\StudentEvaluationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StudentEvaluationController extends Controller
{
    public function result(Evaluation $evaluation, Request $request, EvaluationGradingService $grading): JsonResponse
    {
        return ApiResponse::success('Status hasil evaluasi berhasil diambil.', $grading->studentResult($request->user(), $evaluation));
    }

    public function index(StudentEvaluationListRequest $request, StudentEvaluationService $evaluations): JsonResponse
    {
        try {
            $page = $evaluations->list($request->user(), $request->validated());
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return ApiResponse::success('Daftar evaluasi berhasil diambil.', [
            'items' => $page->items(),
            'pagination' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
            'filters' => $request->validated(),
        ]);
    }

    public function show(Evaluation $evaluation, Request $request, StudentEvaluationService $evaluations): JsonResponse
    {
        try {
            return ApiResponse::success('Detail evaluasi berhasil diambil.', $evaluations->detail($request->user(), $evaluation));
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }
    }

    public function start(Evaluation $evaluation, Request $request, StudentEvaluationService $evaluations): JsonResponse
    {
        try {
            return ApiResponse::success('Percobaan evaluasi berhasil dimuat.', $evaluations->startOrResume($request->user(), $evaluation));
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }
    }

    public function attempt(Evaluation $evaluation, Request $request, StudentEvaluationService $evaluations): JsonResponse
    {
        try {
            return ApiResponse::success('Percobaan evaluasi berhasil diambil.', $evaluations->currentAttempt($request->user(), $evaluation));
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }
    }

    public function saveAnswer(
        SaveEvaluationAnswerRequest $request,
        Evaluation $evaluation,
        int $attempt,
        EvaluationQuestion $question,
        StudentEvaluationService $evaluations,
    ): JsonResponse {
        try {
            return ApiResponse::success(
                'Jawaban tersimpan.',
                $evaluations->saveAnswer($request->user(), $evaluation, $attempt, $question, $request->validated()),
            );
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }
    }

    public function submit(Evaluation $evaluation, int $attempt, Request $request, StudentEvaluationService $evaluations): JsonResponse
    {
        try {
            return ApiResponse::success('Evaluasi berhasil dikirim.', $evaluations->submit($request->user(), $evaluation, $attempt));
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }
    }

    public function attachment(
        Request $request,
        Evaluation $evaluation,
        EvaluationQuestion $question,
        EvaluationQuestionAttachment $attachment,
        StudentEvaluationService $evaluations,
    ): Response|JsonResponse {
        try {
            return $evaluations->attachmentResponse($request->user(), $evaluation, $question, $attachment);
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }
    }
}
