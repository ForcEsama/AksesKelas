<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\EvaluationListRequest;
use App\Http\Requests\Teacher\EvaluationSubmissionsRequest;
use App\Http\Requests\Teacher\GradeEvaluationAnswerRequest;
use App\Http\Requests\Teacher\PublishEvaluationResultsRequest;
use App\Http\Requests\Teacher\ReorderEvaluationQuestionsRequest;
use App\Http\Requests\Teacher\StoreEvaluationQuestionAttachmentRequest;
use App\Http\Requests\Teacher\StoreEvaluationQuestionRequest;
use App\Http\Requests\Teacher\StoreEvaluationRequest;
use App\Http\Requests\Teacher\UpdateEvaluationQuestionAttachmentRequest;
use App\Http\Requests\Teacher\UpdateEvaluationQuestionRequest;
use App\Http\Requests\Teacher\UpdateEvaluationRequest;
use App\Models\Evaluation;
use App\Models\EvaluationQuestion;
use App\Models\EvaluationQuestionAttachment;
use App\Services\EvaluationAccess;
use App\Services\EvaluationGradingService;
use App\Services\TeacherEvaluationService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherEvaluationController extends Controller
{
    public function submissions(EvaluationSubmissionsRequest $request, Evaluation $evaluation, EvaluationGradingService $grading): JsonResponse
    {
        $page = $grading->submissions($request->user(), $evaluation, $request->validated());

        return ApiResponse::success('Daftar kiriman evaluasi berhasil diambil.', [
            'items' => $page->items(),
            'pagination' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
            'summary' => $grading->submissionStats($request->user(), $evaluation),
            'filters' => $request->validated(),
        ]);
    }

    public function submission(Request $request, Evaluation $evaluation, int $attempt, EvaluationGradingService $grading): JsonResponse
    {
        abort_unless($request->user()?->is_active && $request->user()->hasRole('teacher'), 403);

        return ApiResponse::success('Detail kiriman evaluasi berhasil diambil.', $grading->submission($request->user(), $evaluation, $attempt));
    }

    public function grade(GradeEvaluationAnswerRequest $request, Evaluation $evaluation, int $attempt, int $question, EvaluationGradingService $grading): JsonResponse
    {
        return ApiResponse::success('Penilaian berhasil disimpan.', $grading->gradeAnswer(
            $request->user(), $evaluation, $attempt, $question, $request->validated('points'), $request->validated('feedback'),
        ));
    }

    public function publishSubmission(PublishEvaluationResultsRequest $request, Evaluation $evaluation, int $attempt, EvaluationGradingService $grading): JsonResponse
    {
        return ApiResponse::success('Hasil siswa berhasil diterbitkan.', $grading->publishOne($request->user(), $evaluation, $attempt, (bool) $request->validated('confirmed')));
    }

    public function publishResults(PublishEvaluationResultsRequest $request, Evaluation $evaluation, EvaluationGradingService $grading): JsonResponse
    {
        return ApiResponse::success('Hasil evaluasi berhasil diterbitkan.', $grading->publishMany($request->user(), $evaluation, $request->validated('attempt_ids', []), (bool) $request->validated('confirmed')));
    }

    public function initializeObjectiveGrades(Request $request, Evaluation $evaluation, int $attempt, EvaluationAccess $access, EvaluationGradingService $grading): JsonResponse
    {
        abort_unless($request->user()?->is_active && $request->user()->hasRole('teacher') && $access->canRead($request->user(), $evaluation), 404);

        return ApiResponse::success('Nilai objektif kiriman berhasil disiapkan.', $grading->initializeObjectiveGrades($request->user(), $evaluation, $attempt));
    }

    public function index(EvaluationListRequest $request, TeacherEvaluationService $evaluations): JsonResponse
    {
        $teacher = $request->user();
        $data = $evaluations->list($teacher, $request->validated());
        $data->setCollection(collect($data->items()));
        $data->appends($request->validated());

        return ApiResponse::success('Daftar evaluasi berhasil diambil.', [
            'items' => $data->items(),
            'pagination' => [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
            ],
            'filters' => $request->validated(),
            'mappings' => $evaluations->authorizedMappings($teacher)->get()->map(fn ($mapping): array => [
                'id' => $mapping->id,
                'class_id' => $mapping->class_id,
                'class_name' => $mapping->classroom?->name,
                'subject_id' => $mapping->subject_id,
                'subject_name' => $mapping->subject?->name,
                'academic_year' => $mapping->classroom?->academic_year,
            ])->values(),
        ]);
    }

    public function store(StoreEvaluationRequest $request, TeacherEvaluationService $evaluations): JsonResponse
    {
        $evaluation = $evaluations->createDraft($request->user(), $request->validated());

        return ApiResponse::success('Draft evaluasi berhasil dibuat.', $evaluations->detailPayload($evaluation, $request->user()), 201);
    }

    public function show(Evaluation $evaluation, Request $request, EvaluationAccess $access, TeacherEvaluationService $evaluations): JsonResponse
    {
        abort_unless($access->canRead($request->user(), $evaluation), 404);

        return ApiResponse::success('Detail evaluasi berhasil diambil.', $evaluations->show($request->user(), $evaluation));
    }

    public function update(UpdateEvaluationRequest $request, Evaluation $evaluation, TeacherEvaluationService $evaluations): JsonResponse
    {
        $updated = $evaluations->updateDraft($request->user(), $evaluation, $request->validated());

        return ApiResponse::success('Draft evaluasi berhasil diperbarui.', $evaluations->detailPayload($updated, $request->user()));
    }

    public function publish(Request $request, Evaluation $evaluation, TeacherEvaluationService $evaluations): JsonResponse
    {
        return ApiResponse::success('Evaluasi berhasil diterbitkan.', $evaluations->detailPayload($evaluations->publish($request->user(), $evaluation), $request->user()));
    }

    public function archive(Request $request, Evaluation $evaluation, TeacherEvaluationService $evaluations): JsonResponse
    {
        return ApiResponse::success('Evaluasi berhasil diarsipkan.', $evaluations->detailPayload($evaluations->archive($request->user(), $evaluation), $request->user()));
    }

    public function storeQuestion(StoreEvaluationQuestionRequest $request, Evaluation $evaluation, TeacherEvaluationService $evaluations): JsonResponse
    {
        $question = $evaluations->createQuestion($request->user(), $evaluation, $request->validated());

        return ApiResponse::success('Soal berhasil ditambahkan.', $evaluations->questionPayload($question), 201);
    }

    public function updateQuestion(UpdateEvaluationQuestionRequest $request, Evaluation $evaluation, EvaluationQuestion $question, TeacherEvaluationService $evaluations): JsonResponse
    {
        return ApiResponse::success('Soal berhasil diperbarui.', $evaluations->questionPayload($evaluations->updateQuestion($request->user(), $evaluation, $question, $request->validated())));
    }

    public function destroyQuestion(Request $request, Evaluation $evaluation, EvaluationQuestion $question, TeacherEvaluationService $evaluations): JsonResponse
    {
        $evaluations->removeQuestion($request->user(), $evaluation, $question);

        return ApiResponse::success('Soal draft berhasil dihapus dari susunan aktif.');
    }

    public function reorderQuestions(ReorderEvaluationQuestionsRequest $request, Evaluation $evaluation, TeacherEvaluationService $evaluations): JsonResponse
    {
        $updated = $evaluations->reorderQuestions($request->user(), $evaluation, $request->validated('question_ids'));

        return ApiResponse::success('Urutan soal berhasil diperbarui.', $evaluations->detailPayload($updated, $request->user()));
    }

    public function storeAttachment(StoreEvaluationQuestionAttachmentRequest $request, Evaluation $evaluation, EvaluationQuestion $question, TeacherEvaluationService $evaluations): JsonResponse
    {
        $attachment = $evaluations->attachImage($request->user(), $evaluation, $question, $request->file('file'), $request->validated('alt_text'));

        return ApiResponse::success('Gambar soal berhasil diunggah.', [
            'id' => $attachment->id,
            'original_name' => $attachment->original_name,
            'mime_type' => $attachment->mime_type,
            'file_size' => $attachment->file_size,
            'alt_text' => $attachment->alt_text,
            'preview_url' => route('teacher.evaluations.attachments.show', [$evaluation, $question, $attachment]),
        ], 201);
    }

    public function updateAttachmentAlt(UpdateEvaluationQuestionAttachmentRequest $request, Evaluation $evaluation, EvaluationQuestion $question, EvaluationQuestionAttachment $attachment, TeacherEvaluationService $evaluations): JsonResponse
    {
        $updated = $evaluations->updateAttachmentAltText($request->user(), $evaluation, $question, $attachment, $request->validated('alt_text'));

        return ApiResponse::success('Teks alternatif gambar berhasil diperbarui.', ['id' => $updated->id, 'alt_text' => $updated->alt_text]);
    }

    public function destroyAttachment(Request $request, Evaluation $evaluation, EvaluationQuestion $question, EvaluationQuestionAttachment $attachment, TeacherEvaluationService $evaluations): JsonResponse
    {
        $evaluations->removeAttachment($request->user(), $evaluation, $question, $attachment);

        return ApiResponse::success('Gambar soal berhasil dinonaktifkan.');
    }

    public function showAttachment(Request $request, Evaluation $evaluation, EvaluationQuestion $question, EvaluationQuestionAttachment $attachment, TeacherEvaluationService $evaluations)
    {
        return $evaluations->attachmentResponse($request->user(), $evaluation, $question, $attachment);
    }
}
