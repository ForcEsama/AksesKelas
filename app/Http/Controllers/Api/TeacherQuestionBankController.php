<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassMember;
use App\Models\ClassSubject;
use App\Models\CurriculumOutcome;
use App\Models\Evaluation;
use App\Models\LearningWeek;
use App\Models\QuestionBankItem;
use App\Models\Semester;
use App\Models\Subject;
use App\Services\QuestionBankService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TeacherQuestionBankController extends Controller
{
    public function __construct(
        private readonly QuestionBankService $service,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $query = QuestionBankItem::query()
            ->where('school_id', $teacher->school_id)
            ->where('is_active', true)
            ->with(['subject:id,name,code', 'curriculumOutcome:id,cp_code,tp_code'])
            ->orderByDesc('id');

        if ($request->filled('subject_id')) {
            $query->where('subject_id', (int) $request->input('subject_id'));
        }
        if ($request->filled('grade_level')) {
            $query->where('grade_level', $request->string('grade_level')->toString());
        }
        if ($request->filled('semester_term')) {
            $query->where('semester_term', (int) $request->input('semester_term'));
        }
        if ($request->filled('difficulty')) {
            $query->where('difficulty', $request->string('difficulty')->toString());
        }
        if ($request->filled('type')) {
            $query->where('type', $request->string('type')->toString());
        }
        if ($request->filled('topic')) {
            $query->where('topic', 'like', '%'.$request->string('topic')->toString().'%');
        }

        return response()->json([
            'message' => 'Bank soal berhasil dimuat.',
            'data' => [
                'items' => $query->limit(200)->get(),
                'subjects' => Subject::query()
                    ->where('school_id', $teacher->school_id)
                    ->where('is_active', true)
                    ->orderBy('name')
                    ->get(['id', 'name', 'code']),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $validated = $request->validate([
            'subject_id' => ['required', 'integer'],
            'curriculum_outcome_id' => ['nullable', 'integer'],
            'grade_level' => ['required', 'string', Rule::in(CurriculumOutcome::GRADE_LEVELS)],
            'semester_term' => ['required', 'integer', 'in:1,2'],
            'topic' => ['required', 'string', 'max:160'],
            'learning_objective' => ['nullable', 'string', 'max:300'],
            'type' => ['required', 'string', Rule::in(QuestionBankItem::TYPES)],
            'difficulty' => ['required', 'string', Rule::in(QuestionBankItem::DIFFICULTIES)],
            'prompt' => ['required', 'string', 'max:3000'],
            'options' => ['nullable', 'array', 'max:6'],
            'options.*.label' => ['required', 'string', 'max:500'],
            'options.*.is_correct' => ['required', 'boolean'],
            'answer_key' => ['nullable', 'string', 'max:500'],
            'explanation' => ['nullable', 'string', 'max:2000'],
            'points' => ['nullable', 'numeric', 'min:1', 'max:100'],
        ]);

        Subject::query()
            ->where('school_id', $teacher->school_id)
            ->whereKey($validated['subject_id'])
            ->firstOrFail();

        if ($validated['type'] === 'multiple_choice') {
            $opts = $validated['options'] ?? [];
            $hasCorrect = collect($opts)->contains(fn (array $o) => (bool) ($o['is_correct'] ?? false));
            if (count($opts) < 2 || ! $hasCorrect) {
                return response()->json([
                    'message' => 'Soal pilihan ganda memerlukan minimal 2 opsi dan 1 kunci jawaban benar.',
                ], 422);
            }
        }

        $item = QuestionBankItem::query()->create([
            'school_id' => $teacher->school_id,
            'subject_id' => $validated['subject_id'],
            'curriculum_outcome_id' => $validated['curriculum_outcome_id'] ?? null,
            'created_by' => $teacher->id,
            'grade_level' => $validated['grade_level'],
            'semester_term' => $validated['semester_term'],
            'topic' => $validated['topic'],
            'learning_objective' => $validated['learning_objective'] ?? null,
            'type' => $validated['type'],
            'difficulty' => $validated['difficulty'],
            'prompt' => $validated['prompt'],
            'options' => $validated['options'] ?? null,
            'answer_key' => $validated['answer_key'] ?? null,
            'explanation' => $validated['explanation'] ?? null,
            'points' => $validated['points'] ?? 10,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Soal berhasil ditambahkan ke Bank Soal.',
            'data' => $item->load('subject:id,name,code'),
        ], 201);
    }

    public function update(Request $request, QuestionBankItem $item): JsonResponse
    {
        $teacher = $request->user();
        if ($item->school_id !== $teacher->school_id) {
            abort(403);
        }

        $validated = $request->validate([
            'grade_level' => ['sometimes', 'string', Rule::in(CurriculumOutcome::GRADE_LEVELS)],
            'semester_term' => ['sometimes', 'integer', 'in:1,2'],
            'topic' => ['sometimes', 'string', 'max:160'],
            'learning_objective' => ['nullable', 'string', 'max:300'],
            'difficulty' => ['sometimes', 'string', Rule::in(QuestionBankItem::DIFFICULTIES)],
            'prompt' => ['sometimes', 'string', 'max:3000'],
            'options' => ['nullable', 'array', 'max:6'],
            'answer_key' => ['nullable', 'string', 'max:500'],
            'explanation' => ['nullable', 'string', 'max:2000'],
            'points' => ['sometimes', 'numeric', 'min:1', 'max:100'],
        ]);

        $item->fill($validated);
        $item->save();

        return response()->json([
            'message' => 'Soal berhasil diperbarui.',
            'data' => $item->fresh('subject:id,name,code'),
        ]);
    }

    public function destroy(Request $request, QuestionBankItem $item): JsonResponse
    {
        if ($item->school_id !== $request->user()->school_id) {
            abort(403);
        }

        $item->is_active = false;
        $item->save();

        return response()->json(['message' => 'Soal berhasil diarsipkan dari Bank Soal.']);
    }

    public function generateEvaluation(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $validated = $request->validate([
            'semester_id' => ['required', 'integer'],
            'class_subject_id' => ['required', 'integer'],
            'learning_week_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'assessment_category' => ['required', 'string', Rule::in(Evaluation::ASSESSMENT_CATEGORIES)],
            'question_count' => ['required', 'integer', 'min:1', 'max:50'],
            'difficulty' => ['nullable', 'string', Rule::in(QuestionBankItem::DIFFICULTIES)],
            'topic' => ['nullable', 'string', 'max:160'],
            'randomize' => ['nullable', 'boolean'],
            'avoid_duplicates' => ['nullable', 'boolean'],
            'allow_reuse_fallback' => ['nullable', 'boolean'],
            'opens_at' => ['nullable', 'date'],
            'closes_at' => ['nullable', 'date'],
        ]);

        $semester = Semester::query()
            ->where('school_id', $teacher->school_id)
            ->whereKey($validated['semester_id'])
            ->firstOrFail();

        $teacherClassIds = ClassMember::query()
            ->where('user_id', $teacher->id)
            ->where('member_role', 'teacher')
            ->where('is_active', true)
            ->pluck('class_id');

        $classSubject = ClassSubject::query()
            ->where('school_id', $teacher->school_id)
            ->whereIn('class_id', $teacherClassIds)
            ->whereKey($validated['class_subject_id'])
            ->with('classroom')
            ->firstOrFail();

        $week = null;
        if (! empty($validated['learning_week_id'])) {
            $week = LearningWeek::query()
                ->where('school_id', $teacher->school_id)
                ->where('semester_id', $semester->id)
                ->where('class_subject_id', $classSubject->id)
                ->whereKey($validated['learning_week_id'])
                ->firstOrFail();
        }

        try {
            $result = $this->service->generateEvaluationFromBank(
                $teacher,
                $semester,
                $classSubject,
                $week,
                $validated,
            );
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Asesmen berhasil dibuat otomatis dari Bank Soal.',
            'data' => $result,
        ], 201);
    }
}
