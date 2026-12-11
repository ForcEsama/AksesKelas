<?php

namespace App\Services;

use App\Models\Evaluation;
use App\Models\EvaluationAnswer;
use App\Models\EvaluationAttempt;
use App\Models\EvaluationQuestion;
use App\Models\EvaluationQuestionAttachment;
use App\Models\EvaluationQuestionOption;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class StudentEvaluationService
{
    public function __construct(
        private readonly StudentMyClassData $myClassData,
        private readonly EmergencyContentAccess $emergencyContent,
    ) {}

    /** List published or archived evaluations only for academic scopes the student belongs to. */
    public function list(User $student, array $filters): LengthAwarePaginator
    {
        $this->assertActiveStudent($student);
        $classroom = $this->myClassData->for($student)['class'];

        $query = Evaluation::query()
            ->where('school_id', $student->school_id)
            ->where(function ($scope) use ($classroom, $student): void {
                if ($classroom !== null) {
                    $scope->whereHas('classSubject', fn ($query) => $query
                        ->where('school_id', $student->school_id)
                        ->where('class_id', $classroom['id'])
                        ->where('is_active', true)
                        ->whereHas('subject', fn ($subject) => $subject
                            ->where('school_id', $student->school_id)
                            ->where('is_active', true)));
                }

                $scope->orWhere(function ($history) use ($student): void {
                    $history->where('status', 'archived')
                        ->whereHas('classSubject', fn ($mapping) => $mapping->where('school_id', $student->school_id))
                        ->whereHas('attempts', fn ($attempt) => $attempt->where('student_id', $student->id)->where('status', 'submitted'));
                });
            })
            ->whereIn('status', ['published', 'archived'])
            ->with([
                'classSubject.classroom:id,name,grade_level,academic_year,academic_year_id,school_id,is_active',
                'classSubject.subject:id,code,name,school_id,is_active',
                'creator:id,name',
                'questions',
            ])
            ->withCount('questions')
            ->orderByDesc('opens_at')
            ->orderByDesc('id');
        $this->emergencyContent->excludeRestricted($query, 'evaluation', 'evaluations.id');
        $rows = $query->get()
            ->map(function (Evaluation $evaluation) use ($student): array {
                $attempt = $this->ownAttempt($student, $evaluation);

                return $this->summaryPayload($evaluation, $attempt);
            })
            ->values();

        if (isset($filters['status'])) {
            $rows = $rows->where('student_status', $filters['status'])->values();
        }

        $page = (int) ($filters['page'] ?? 1);
        $perPage = (int) ($filters['per_page'] ?? 15);

        return new Paginator(
            $rows->forPage($page, $perPage)->values(),
            $rows->count(),
            $perPage,
            $page,
            ['path' => Paginator::resolveCurrentPath(), 'query' => $filters],
        );
    }

    public function detail(User $student, Evaluation $evaluation): array
    {
        $this->assertEvaluationAccess($student, $evaluation);
        $evaluation->loadMissing([
            'classSubject.classroom:id,name,grade_level,academic_year,academic_year_id',
            'classSubject.subject:id,code,name',
            'creator:id,name',
            'questions',
        ]);

        return [
            'evaluation' => $this->summaryPayload($evaluation, $this->ownAttempt($student, $evaluation)),
            'instructions' => $evaluation->instructions,
        ];
    }

    public function currentAttempt(User $student, Evaluation $evaluation): array
    {
        $this->assertEvaluationAccess($student, $evaluation);
        $attempt = $this->ownAttempt($student, $evaluation);

        return ['attempt' => $attempt ? $this->attemptPayload($attempt, $evaluation) : null];
    }

    /** Create once or return the existing cross-platform attempt while the evaluation is open. */
    public function startOrResume(User $student, Evaluation $evaluation): array
    {
        $this->assertActiveStudent($student);

        return DB::transaction(function () use ($student, $evaluation): array {
            $lockedEvaluation = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertEvaluationAccess($student, $lockedEvaluation);
            $attempt = $this->ownAttempt($student, $lockedEvaluation);

            if ($attempt) {
                return ['attempt' => $this->attemptPayload($attempt, $lockedEvaluation)];
            }

            abort_unless($lockedEvaluation->status === 'published' && $this->scheduleState($lockedEvaluation) === 'available', 409, 'Evaluasi belum dapat dimulai atau sudah ditutup.');

            $attempt = new EvaluationAttempt;
            $attempt->forceFill([
                'evaluation_id' => $lockedEvaluation->id,
                'school_id' => $lockedEvaluation->school_id,
                'student_id' => $student->id,
                'status' => 'in_progress',
                'started_at' => now('UTC'),
            ])->save();

            return ['attempt' => $this->attemptPayload($attempt->fresh(), $lockedEvaluation)];
        }, 3);
    }

    public function saveAnswer(User $student, Evaluation $evaluation, int $attemptId, EvaluationQuestion $question, array $input): array
    {
        $this->assertActiveStudent($student);

        return DB::transaction(function () use ($student, $evaluation, $attemptId, $question, $input): array {
            $lockedEvaluation = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertEvaluationAccess($student, $lockedEvaluation);
            $attempt = EvaluationAttempt::query()
                ->where('evaluation_id', $lockedEvaluation->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->findOrFail($attemptId);

            abort_unless($attempt->status === 'in_progress', 409, 'Jawaban tidak dapat diubah setelah evaluasi dikirim.');
            abort_unless($lockedEvaluation->status === 'published' && $this->scheduleState($lockedEvaluation) === 'available', 409, 'Waktu pengerjaan evaluasi telah berakhir. Jawaban tersimpan tetap dipertahankan.');

            $lockedQuestion = EvaluationQuestion::query()
                ->where('evaluation_id', $lockedEvaluation->id)
                ->where('is_active', true)
                ->findOrFail($question->id);
            $answerFields = $this->validatedAnswerFields($lockedQuestion, $input);

            $answer = EvaluationAnswer::query()
                ->where('attempt_id', $attempt->id)
                ->where('question_id', $lockedQuestion->id)
                ->first() ?? new EvaluationAnswer;
            $answer->forceFill([
                'attempt_id' => $attempt->id,
                'evaluation_id' => $lockedEvaluation->id,
                'school_id' => $lockedEvaluation->school_id,
                'question_id' => $lockedQuestion->id,
                'selected_option_id' => $answerFields['selected_option_id'],
                'answer_text' => $answerFields['answer_text'],
            ])->save();

            return [
                'answer' => [
                    'question_id' => $lockedQuestion->id,
                    'selected_option_id' => $answer->selected_option_id,
                    'answer_text' => $answer->answer_text,
                    'saved_at' => $answer->updated_at?->utc()->toIso8601String(),
                ],
                'attempt_status' => $this->attemptState($lockedEvaluation, $attempt),
            ];
        }, 3);
    }

    public function submit(User $student, Evaluation $evaluation, int $attemptId): array
    {
        $this->assertActiveStudent($student);

        return DB::transaction(function () use ($student, $evaluation, $attemptId): array {
            $lockedEvaluation = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertEvaluationAccess($student, $lockedEvaluation);
            $attempt = EvaluationAttempt::query()
                ->where('evaluation_id', $lockedEvaluation->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->findOrFail($attemptId);

            if ($attempt->status === 'submitted') {
                return ['attempt' => $this->attemptPayload($attempt, $lockedEvaluation)];
            }

            abort_unless($attempt->status === 'in_progress', 409, 'Percobaan tidak dapat dikirim.');
            abort_unless($lockedEvaluation->status === 'published' && $this->scheduleState($lockedEvaluation) === 'available', 409, 'Waktu pengerjaan evaluasi telah berakhir. Jawaban tersimpan tetap dipertahankan.');

            $questions = $lockedEvaluation->questions()->orderBy('position')->get();
            $answers = EvaluationAnswer::query()->where('attempt_id', $attempt->id)->get()->keyBy('question_id');
            $missing = [];
            foreach ($questions as $question) {
                $answer = $answers->get($question->id);
                if ($question->is_required && ! $this->hasAnswer($question, $answer)) {
                    $missing[] = $question->id;
                }
            }

            if ($missing !== []) {
                throw ValidationException::withMessages([
                    'answers' => ['Lengkapi semua soal wajib sebelum mengirim evaluasi.'],
                    'required_questions' => $missing,
                ]);
            }

            // Freeze objective scores in the same transaction that closes the attempt.
            $answersByQuestion = $answers;
            foreach ($questions as $question) {
                $answer = $answersByQuestion->get($question->id);
                if (! $answer) {
                    $answer = (new EvaluationAnswer)->forceFill([
                        'attempt_id' => $attempt->id,
                        'evaluation_id' => $lockedEvaluation->id,
                        'school_id' => $lockedEvaluation->school_id,
                        'question_id' => $question->id,
                        'selected_option_id' => null,
                        'answer_text' => null,
                    ]);
                    $answer->save();
                }

                if ($question->type === 'short_answer') {
                    continue;
                }

                $correctOption = $question->options()->where('is_correct', true)->first();
                $isCorrect = $correctOption !== null
                    && (int) $answer->selected_option_id === (int) $correctOption->id;
                $answer->forceFill([
                    'points_awarded' => $isCorrect ? $question->max_points : '0.00',
                    'graded_by' => null,
                    'graded_at' => now('UTC'),
                ])->save();
            }

            $attempt->forceFill(['status' => 'submitted', 'submitted_at' => now('UTC')])->save();

            return ['attempt' => $this->attemptPayload($attempt->fresh(), $lockedEvaluation)];
        }, 3);
    }

    public function attachmentResponse(User $student, Evaluation $evaluation, EvaluationQuestion $question, EvaluationQuestionAttachment $attachment)
    {
        $this->assertEvaluationAccess($student, $evaluation);
        abort_unless($evaluation->status !== 'draft', 404);
        abort_unless((int) $question->evaluation_id === (int) $evaluation->id && $question->is_active, 404);
        abort_unless((int) $attachment->question_id === (int) $question->id && ! $attachment->trashed(), 404);
        abort_unless(
            (int) $attachment->evaluation_id === (int) $evaluation->id
                && (int) $attachment->school_id === (int) $evaluation->school_id
                && $attachment->disk === config('learning_materials.disk', 'local')
                && in_array($attachment->mime_type, ['image/jpeg', 'image/png'], true),
            404,
        );

        $disk = Storage::disk($attachment->disk);
        $root = realpath($disk->path(''));
        $file = realpath($disk->path($attachment->file_path));
        abort_unless($root && $file && is_file($file) && str_starts_with($file, rtrim($root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR), 404);

        return response()->file($file, [
            'Content-Type' => $attachment->mime_type,
            'Content-Disposition' => 'inline; filename="'.addcslashes($attachment->original_name, '"\\').'"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    private function assertEvaluationAccess(User $student, Evaluation $evaluation): void
    {
        $this->assertActiveStudent($student);
        $this->emergencyContent->assertAccessible('evaluation', $evaluation->id);
        abort_unless($evaluation->status !== 'draft' && $this->canRead($student, $evaluation), 404);
    }

    private function assertActiveStudent(User $student): void
    {
        abort_unless($student->exists && $student->is_active && $student->hasRole('student'), 403);
    }

    private function canRead(User $student, Evaluation $evaluation): bool
    {
        if ((int) $evaluation->school_id !== (int) $student->school_id || $evaluation->status === 'draft') {
            return false;
        }

        $mapping = $evaluation->classSubject()->with(['classroom.academicYear', 'subject'])->first();
        $class = $mapping?->classroom;
        if (! $mapping || ! $class || (int) $mapping->school_id !== (int) $evaluation->school_id
            || (int) $class->school_id !== (int) $evaluation->school_id
            || (int) $mapping->subject?->school_id !== (int) $evaluation->school_id
            || ! $class->academicYear
            || (int) $class->academicYear->school_id !== (int) $evaluation->school_id
            || (int) $class->academic_year_id !== (int) $class->academicYear->id
            || $class->academic_year !== $class->academicYear->name) {
            return false;
        }

        $currentClass = $this->myClassData->for($student)['class'];

        return $currentClass !== null && (int) $currentClass['id'] === (int) $class->id;
    }

    private function ownAttempt(User $student, Evaluation $evaluation): ?EvaluationAttempt
    {
        return EvaluationAttempt::query()
            ->where('evaluation_id', $evaluation->id)
            ->where('student_id', $student->id)
            ->with('answers')
            ->first();
    }

    private function summaryPayload(Evaluation $evaluation, ?EvaluationAttempt $attempt): array
    {
        $evaluation->loadMissing([
            'classSubject.classroom:id,name,academic_year,academic_year_id',
            'classSubject.subject:id,name',
            'creator:id,name',
        ]);
        $status = $this->studentStatus($evaluation, $attempt);

        return [
            'id' => $evaluation->id,
            'title' => $evaluation->title,
            'instructions' => $evaluation->instructions,
            'status' => $evaluation->status,
            'student_status' => $status,
            'opens_at' => $evaluation->opens_at?->utc()->toIso8601String(),
            'closes_at' => $evaluation->closes_at?->utc()->toIso8601String(),
            'class' => ['id' => $evaluation->classSubject?->class_id, 'name' => $evaluation->classSubject?->classroom?->name, 'academic_year' => $evaluation->classSubject?->classroom?->academic_year],
            'subject' => ['id' => $evaluation->classSubject?->subject?->id, 'name' => $evaluation->classSubject?->subject?->name],
            'teacher' => ['name' => $evaluation->creator?->name],
            'question_count' => (int) ($evaluation->questions_count ?? $evaluation->questions->count()),
            'maximum_points' => $this->sumPoints($evaluation->questions->pluck('max_points')->all()),
            'attempt' => $attempt ? ['id' => $attempt->id, 'started_at' => $attempt->started_at?->utc()->toIso8601String(), 'submitted_at' => $attempt->submitted_at?->utc()->toIso8601String()] : null,
            'can_start' => $evaluation->status === 'published' && $status === 'available' && $attempt === null,
            'can_resume' => $attempt?->status === 'in_progress' && $status === 'in_progress',
        ];
    }

    private function attemptPayload(EvaluationAttempt $attempt, Evaluation $evaluation): array
    {
        $attempt->loadMissing('answers');
        $evaluation->loadMissing([
            'classSubject.classroom:id,name,academic_year',
            'classSubject.subject:id,name',
            'creator:id,name',
            'questions.options',
            'questions.attachments',
        ]);
        $answers = $attempt->answers->keyBy('question_id');

        return [
            'id' => $attempt->id,
            'evaluation_id' => $evaluation->id,
            'status' => $this->attemptState($evaluation, $attempt),
            'started_at' => $attempt->started_at?->utc()->toIso8601String(),
            'submitted_at' => $attempt->submitted_at?->utc()->toIso8601String(),
            'evaluation' => $this->summaryPayload($evaluation, $attempt),
            'questions' => $evaluation->questions->map(function (EvaluationQuestion $question) use ($answers, $evaluation): array {
                $answer = $answers->get($question->id);

                return [
                    'id' => $question->id,
                    'position' => $question->position,
                    'type' => $question->type,
                    'prompt' => $question->prompt,
                    'max_points' => $question->max_points,
                    'is_required' => (bool) $question->is_required,
                    'options' => $question->options->map(fn (EvaluationQuestionOption $option): array => ['id' => $option->id, 'position' => $option->position, 'label' => $option->label])->values()->all(),
                    'attachments' => $question->attachments->map(fn (EvaluationQuestionAttachment $attachment): array => [
                        'id' => $attachment->id,
                        'mime_type' => $attachment->mime_type,
                        'alt_text' => $attachment->alt_text,
                        'url' => route('api.student.evaluations.attachments.show', [$evaluation->id, $question->id, $attachment->id]),
                    ])->values()->all(),
                    'answer' => $answer ? ['selected_option_id' => $answer->selected_option_id, 'answer_text' => $answer->answer_text, 'saved_at' => $answer->updated_at?->utc()->toIso8601String()] : null,
                ];
            })->values()->all(),
            'progress' => [
                'answered' => $this->answeredCount($evaluation->questions, $answers),
                'total' => $evaluation->questions->count(),
                'required_unanswered' => $this->requiredUnanswered($evaluation->questions, $answers),
            ],
        ];
    }

    private function studentStatus(Evaluation $evaluation, ?EvaluationAttempt $attempt): string
    {
        if ($evaluation->status === 'archived') {
            return 'archived';
        }
        if ($attempt?->status === 'submitted') {
            return 'submitted';
        }
        if ($attempt?->status === 'in_progress') {
            return $this->scheduleState($evaluation) === 'closed' ? 'expired' : 'in_progress';
        }

        return $this->scheduleState($evaluation);
    }

    private function attemptState(Evaluation $evaluation, EvaluationAttempt $attempt): string
    {
        return $this->studentStatus($evaluation, $attempt);
    }

    private function scheduleState(Evaluation $evaluation): string
    {
        if ($evaluation->status === 'archived') {
            return 'archived';
        }

        $now = now('UTC');
        if ($evaluation->opens_at && $now->lt($evaluation->opens_at)) {
            return 'upcoming';
        }
        if ($evaluation->closes_at && $now->gte($evaluation->closes_at)) {
            return 'closed';
        }

        return 'available';
    }

    private function validatedAnswerFields(EvaluationQuestion $question, array $input): array
    {
        $optionId = $input['selected_option_id'] ?? null;
        $answerText = $input['answer_text'] ?? null;

        if ($question->type === 'short_answer') {
            if ($optionId !== null) {
                throw ValidationException::withMessages(['selected_option_id' => 'Jawaban singkat tidak menerima pilihan opsi.']);
            }

            return ['selected_option_id' => null, 'answer_text' => $answerText === null ? null : trim($answerText)];
        }

        if ($answerText !== null) {
            throw ValidationException::withMessages(['answer_text' => 'Soal pilihan hanya menerima jawaban opsi.']);
        }
        if ($optionId !== null && ! EvaluationQuestionOption::query()->where('question_id', $question->id)->whereKey($optionId)->exists()) {
            throw ValidationException::withMessages(['selected_option_id' => 'Pilihan jawaban tidak sesuai dengan soal ini.']);
        }

        return ['selected_option_id' => $optionId, 'answer_text' => null];
    }

    private function hasAnswer(EvaluationQuestion $question, ?EvaluationAnswer $answer): bool
    {
        if (! $answer) {
            return false;
        }

        return $question->type === 'short_answer'
            ? filled(trim((string) $answer->answer_text))
            : $answer->selected_option_id !== null;
    }

    private function answeredCount(Collection $questions, Collection $answers): int
    {
        return $questions->filter(fn (EvaluationQuestion $question): bool => $this->hasAnswer($question, $answers->get($question->id)))->count();
    }

    private function requiredUnanswered(Collection $questions, Collection $answers): array
    {
        return $questions->filter(fn (EvaluationQuestion $question): bool => $question->is_required && ! $this->hasAnswer($question, $answers->get($question->id)))
            ->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all();
    }

    private function sumPoints(array $points): string
    {
        $cents = 0;
        foreach ($points as $value) {
            if ($value === null || $value === '') {
                continue;
            }
            if (preg_match('/^(\d{1,6})(?:\.(\d{1,2}))?$/', (string) $value, $matches)) {
                $cents += ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
            }
        }

        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
