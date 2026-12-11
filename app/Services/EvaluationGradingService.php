<?php

namespace App\Services;

use App\Models\Evaluation;
use App\Models\EvaluationAnswer;
use App\Models\EvaluationAttempt;
use App\Models\EvaluationQuestion;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Owns grading and result visibility rules shared by the API and Website. */
class EvaluationGradingService
{
    public function __construct(
        private readonly EvaluationAccess $access,
        private readonly EmergencyContentAccess $emergencyContent,
    ) {}

    public function submissions(User $teacher, Evaluation $evaluation, array $filters): LengthAwarePaginator
    {
        $this->assertReadable($teacher, $evaluation);
        $query = $evaluation->attempts()->where('status', 'submitted')->with('student:id,name')->withCount('answers');
        $this->filterSubmissions($query, $filters, $evaluation->questions()->count());
        $page = $query->orderByDesc('submitted_at')->orderBy('id')->paginate($filters['per_page'] ?? 20);

        $page->getCollection()->transform(fn (EvaluationAttempt $attempt): array => $this->submissionSummary($evaluation, $attempt));

        return $page;
    }

    public function submissionStats(User $teacher, Evaluation $evaluation): array
    {
        $this->assertReadable($teacher, $evaluation);
        $questions = $evaluation->questions()->get(['id', 'type']);
        $attempts = $evaluation->attempts()->where('status', 'submitted')->with('answers:id,attempt_id,question_id,points_awarded')->get();
        $pendingManual = 0;
        $pendingObjective = 0;
        $fullyGraded = 0;
        $published = 0;
        foreach ($attempts as $attempt) {
            $answers = $attempt->answers->keyBy('question_id');
            foreach ($questions->where('type', 'short_answer') as $question) {
                if (! $answers->has($question->id) || $answers[$question->id]->points_awarded === null) {
                    $pendingManual++;
                }
            }
            foreach ($questions->where('type', '!=', 'short_answer') as $question) {
                if (! $answers->has($question->id) || $answers[$question->id]->points_awarded === null) {
                    $pendingObjective++;
                }
            }
            $complete = $questions->isNotEmpty() && $questions->every(fn ($question): bool => $answers->has($question->id) && $answers[$question->id]->points_awarded !== null);
            if ($complete) {
                $fullyGraded++;
            }
            if ($attempt->results_published_at !== null) {
                $published++;
            }
        }

        return [
            'submitted_count' => $attempts->count(),
            'pending_manual_answers' => $pendingManual,
            'pending_objective_answers' => $pendingObjective,
            'fully_graded_submissions' => $fullyGraded,
            'published_results' => $published,
            'awaiting_publication' => max(0, $fullyGraded - $published),
        ];
    }

    public function submission(User $teacher, Evaluation $evaluation, int $attemptId): array
    {
        $this->assertReadable($teacher, $evaluation);
        $attempt = $this->findSubmittedAttempt($evaluation, $attemptId);
        $questions = $evaluation->questions()->with(['options', 'attachments'])->orderBy('position')->get();
        $answers = $attempt->answers()->get()->keyBy('question_id');

        return [
            'submission' => $this->submissionSummary($evaluation, $attempt),
            'questions' => $questions->map(function (EvaluationQuestion $question) use ($answers): array {
                $answer = $answers->get($question->id);

                return [
                    'id' => $question->id,
                    'position' => $question->position,
                    'type' => $question->type,
                    'prompt' => $question->prompt,
                    'max_points' => $question->max_points,
                    'student_response' => [
                        'selected_option' => $answer?->selectedOption?->label,
                        'answer_text' => $answer?->answer_text,
                    ],
                    'automatic_points' => $question->type === 'short_answer' ? null : $answer?->points_awarded,
                    'points_awarded' => $answer?->points_awarded,
                    'teacher_feedback' => $answer?->teacher_feedback,
                    'graded_at' => $answer?->graded_at?->utc()->toIso8601String(),
                    'attachments' => $question->attachments->map(fn ($attachment): array => [
                        'url' => route('teacher.evaluations.attachments.show', [$evaluation->id, $question->id, $attachment->id]),
                        'alt_text' => $attachment->alt_text,
                    ])->values()->all(),
                    'options' => $question->options->map(fn ($option): array => [
                        'id' => $option->id,
                        'label' => $option->label,
                        'is_correct' => (bool) $option->getAttribute('is_correct'),
                    ])->values()->all(),
                ];
            })->values()->all(),
        ];
    }

    public function gradeAnswer(User $teacher, Evaluation $evaluation, int $attemptId, int $questionId, string $points, ?string $feedback): array
    {
        $scoreCents = $this->decimalToCents($points);

        return DB::transaction(function () use ($teacher, $evaluation, $attemptId, $questionId, $scoreCents, $feedback): array {
            $lockedEvaluation = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertReadable($teacher, $lockedEvaluation);
            $attempt = EvaluationAttempt::query()->where('evaluation_id', $lockedEvaluation->id)->lockForUpdate()->findOrFail($attemptId);
            abort_unless($attempt->status === 'submitted', 409, 'Hanya jawaban yang sudah dikirim dapat dinilai.');
            abort_if($attempt->results_published_at !== null, 409, 'Hasil yang sudah diterbitkan tidak dapat diubah.');
            $question = $lockedEvaluation->questions()->whereKey($questionId)->lockForUpdate()->firstOrFail();
            abort_unless($question->type === 'short_answer', 422, 'Nilai soal objektif ditentukan otomatis.');
            $maximum = $this->decimalToCents((string) $question->max_points);
            abort_if($scoreCents > $maximum, 422, 'Nilai melebihi nilai maksimum soal.');
            $answer = EvaluationAnswer::query()
                ->where('attempt_id', $attempt->id)
                ->where('question_id', $question->id)
                ->lockForUpdate()
                ->first();
            if (! $answer) {
                $answer = (new EvaluationAnswer)->forceFill([
                    'attempt_id' => $attempt->id,
                    'evaluation_id' => $lockedEvaluation->id,
                    'school_id' => $lockedEvaluation->school_id,
                    'question_id' => $question->id,
                    'selected_option_id' => null,
                    'answer_text' => null,
                ]);
            }
            $answer->forceFill([
                'points_awarded' => $this->centsToDecimal($scoreCents),
                'teacher_feedback' => $feedback,
                'graded_by' => $teacher->id,
                'graded_at' => now('UTC'),
            ])->save();

            return $this->submission($teacher, $lockedEvaluation->fresh(), $attempt->id);
        }, 3);
    }

    /** Initialize objective grades for a specifically authorized historical submission; never called in bulk. */
    public function initializeObjectiveGrades(User $teacher, Evaluation $evaluation, int $attemptId): array
    {
        return DB::transaction(function () use ($teacher, $evaluation, $attemptId): array {
            $locked = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertReadable($teacher, $locked);
            $attempt = $this->findSubmittedAttempt($locked, $attemptId, true);
            abort_if($attempt->results_published_at !== null, 409, 'Hasil yang diterbitkan bersifat tetap.');
            foreach ($locked->questions()->with('options')->orderBy('position')->get() as $question) {
                if ($question->type === 'short_answer') {
                    continue;
                }
                $answer = EvaluationAnswer::query()->where('attempt_id', $attempt->id)->where('question_id', $question->id)->lockForUpdate()->first();
                if (! $answer) {
                    $answer = (new EvaluationAnswer)->forceFill([
                        'attempt_id' => $attempt->id,
                        'evaluation_id' => $locked->id,
                        'school_id' => $locked->school_id,
                        'question_id' => $question->id,
                        'selected_option_id' => null,
                        'answer_text' => null,
                    ]);
                }
                if ($answer->points_awarded === null) {
                    $correct = $question->options->first(fn ($option): bool => (bool) $option->getAttribute('is_correct'));
                    $answer->forceFill([
                        'points_awarded' => $correct && (int) $answer->selected_option_id === (int) $correct->id ? $question->max_points : '0.00',
                        'graded_by' => null,
                        'graded_at' => now('UTC'),
                    ])->save();
                }
            }

            return $this->submission($teacher, $locked->fresh(), $attempt->id);
        }, 3);
    }

    public function publishOne(User $teacher, Evaluation $evaluation, int $attemptId, bool $confirmed): array
    {
        abort_unless($confirmed, 422, 'Konfirmasi penerbitan hasil wajib diberikan.');

        return DB::transaction(function () use ($teacher, $evaluation, $attemptId): array {
            $locked = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertPublisher($teacher, $locked);
            $attempt = EvaluationAttempt::query()->where('evaluation_id', $locked->id)->lockForUpdate()->findOrFail($attemptId);
            abort_unless($attempt->status === 'submitted', 409, 'Hanya kiriman yang sudah dikirim dapat diterbitkan.');
            if ($attempt->results_published_at === null) {
                abort_unless($this->isFullyGraded($locked, $attempt), 409, 'Penilaian belum lengkap.');
                $attempt->forceFill(['results_published_at' => now('UTC')])->save();
            }

            return ['attempt_id' => $attempt->id, 'published_at' => $attempt->results_published_at?->utc()->toIso8601String()];
        }, 3);
    }

    public function publishMany(User $teacher, Evaluation $evaluation, array $attemptIds, bool $confirmed): array
    {
        abort_unless($confirmed, 422, 'Konfirmasi penerbitan hasil wajib diberikan.');
        $ids = array_values(array_unique(array_map('intval', $attemptIds)));
        sort($ids, SORT_NUMERIC);
        abort_if($ids === [], 422, 'Pilih setidaknya satu kiriman.');

        return DB::transaction(function () use ($teacher, $evaluation, $ids): array {
            $locked = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertPublisher($teacher, $locked);
            $attempts = EvaluationAttempt::query()->where('evaluation_id', $locked->id)->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get();
            abort_unless($attempts->count() === count($ids), 404);
            foreach ($attempts as $attempt) {
                abort_unless($attempt->status === 'submitted' && ($attempt->results_published_at !== null || $this->isFullyGraded($locked, $attempt)), 409, 'Seluruh kiriman yang dipilih harus sudah dinilai lengkap. Tidak ada hasil yang diterbitkan.');
            }
            $timestamp = now('UTC');
            foreach ($attempts as $attempt) {
                if ($attempt->results_published_at === null) {
                    $attempt->forceFill(['results_published_at' => $timestamp])->save();
                }
            }

            return ['selected_count' => count($ids), 'published_count' => $attempts->count(), 'published_at' => $timestamp->toIso8601String()];
        }, 3);
    }

    public function studentResult(User $student, Evaluation $evaluation): array
    {
        abort_unless($student->exists && $student->is_active && $student->hasRole('student'), 403);
        $this->emergencyContent->assertAccessible('evaluation', $evaluation->id);
        abort_unless((int) $student->school_id === (int) $evaluation->school_id && $evaluation->status !== 'draft', 404);
        $attempt = EvaluationAttempt::query()->where('evaluation_id', $evaluation->id)->where('student_id', $student->id)->where('status', 'submitted')->first();
        abort_unless($attempt, 404);
        if (! $attempt->results_published_at) {
            $complete = $this->isFullyGraded($evaluation, $attempt);

            return ['available' => false, 'status' => $complete ? 'awaiting_publication' : 'awaiting_grading'];
        }

        $evaluation->loadMissing(['classSubject.classroom:id,name,academic_year', 'classSubject.subject:id,name', 'questions' => fn ($query) => $query->orderBy('position')]);
        $answers = $attempt->answers()->get()->keyBy('question_id');
        $maximum = $this->sumCents($evaluation->questions->pluck('max_points')->all());
        $earned = $this->sumCents($answers->pluck('points_awarded')->all());

        return [
            'available' => true,
            'evaluation' => ['id' => $evaluation->id, 'title' => $evaluation->title, 'class' => $evaluation->classSubject?->classroom?->name, 'subject' => $evaluation->classSubject?->subject?->name],
            'submitted_at' => $attempt->submitted_at?->utc()->toIso8601String(),
            'published_at' => $attempt->results_published_at?->utc()->toIso8601String(),
            'earned_points' => $this->centsToDecimal($earned),
            'maximum_points' => $this->centsToDecimal($maximum),
            'percentage' => $maximum > 0 ? round(($earned * 100) / $maximum, 2) : null,
            'questions' => $evaluation->questions->map(function (EvaluationQuestion $question) use ($answers): array {
                $answer = $answers->get($question->id);

                return [
                    'position' => $question->position,
                    'type' => $question->type,
                    'prompt' => $question->prompt,
                    'maximum_points' => $question->max_points,
                    'earned_points' => $answer?->points_awarded,
                    'feedback' => $answer?->teacher_feedback,
                ];
            })->values()->all(),
        ];
    }

    private function filterSubmissions(HasMany $query, array $filters, int $questionCount): void
    {
        if (($filters['grading_status'] ?? null) === 'pending') {
            if ($questionCount === 0) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereRaw(
                    '(select count(*) from evaluation_answers where evaluation_answers.attempt_id = evaluation_attempts.id and evaluation_answers.points_awarded is not null) < ?',
                    [$questionCount],
                );
            }
        } elseif (($filters['grading_status'] ?? null) === 'complete') {
            if ($questionCount === 0) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereRaw(
                    '(select count(*) from evaluation_answers where evaluation_answers.attempt_id = evaluation_attempts.id and evaluation_answers.points_awarded is not null) >= ?',
                    [$questionCount],
                );
            }
        }
        if (($filters['publication_status'] ?? null) === 'published') {
            $query->whereNotNull('results_published_at');
        } elseif (($filters['publication_status'] ?? null) === 'unpublished') {
            $query->whereNull('results_published_at');
        }
        if (filled($filters['search'] ?? null)) {
            $term = '%'.addcslashes($filters['search'], '%_\\').'%';
            $query->whereHas('student', fn ($student) => $student->where('name', 'like', $term));
        }
    }

    private function submissionSummary(Evaluation $evaluation, EvaluationAttempt $attempt): array
    {
        $evaluation->loadMissing('questions');
        $answers = $attempt->answers()->with('question')->get();
        $pending = $evaluation->questions->where('type', 'short_answer')->filter(fn ($question) => $answers->firstWhere('question_id', $question->id)?->points_awarded === null)->count();
        $ungraded = $evaluation->questions->filter(fn ($question) => $answers->firstWhere('question_id', $question->id)?->points_awarded === null)->count();
        $pendingObjective = max(0, $ungraded - $pending);
        $earned = $this->sumCents($answers->pluck('points_awarded')->all());
        $maximum = $this->sumCents($evaluation->questions->pluck('max_points')->all());

        return [
            'id' => $attempt->id,
            'student' => ['id' => $attempt->student?->id, 'name' => $attempt->student?->name],
            'class' => $evaluation->classSubject?->classroom?->name,
            'submitted_at' => $attempt->submitted_at?->utc()->toIso8601String(),
            'grading_status' => $ungraded === 0 && $evaluation->questions->isNotEmpty() ? 'complete' : 'pending',
            'pending_manual_count' => $pending,
            'pending_objective_count' => $pendingObjective,
            'ungraded_count' => $ungraded,
            'earned_points' => $this->centsToDecimal($earned),
            'maximum_points' => $this->centsToDecimal($maximum),
            'publication_status' => $attempt->results_published_at ? 'published' : 'unpublished',
            'results_published_at' => $attempt->results_published_at?->utc()->toIso8601String(),
        ];
    }

    private function isFullyGraded(Evaluation $evaluation, EvaluationAttempt $attempt): bool
    {
        $questions = $evaluation->questions()->get(['id']);
        if ($questions->isEmpty()) {
            return false;
        }
        $answers = $attempt->answers()->whereIn('question_id', $questions->pluck('id'))->get(['question_id', 'points_awarded'])->keyBy('question_id');
        foreach ($questions as $question) {
            if (! $answers->has($question->id) || $answers[$question->id]->points_awarded === null) {
                return false;
            }
        }

        return true;
    }

    private function findSubmittedAttempt(Evaluation $evaluation, int $attemptId, bool $lock = false): EvaluationAttempt
    {
        $query = EvaluationAttempt::query()->where('evaluation_id', $evaluation->id)->where('status', 'submitted');
        if ($lock) {
            $query->lockForUpdate();
        }

        return $query->with('student:id,name')->findOrFail($attemptId);
    }

    private function assertReadable(User $teacher, Evaluation $evaluation): void
    {
        abort_unless($this->access->canRead($teacher, $evaluation), 404);
    }

    private function assertPublisher(User $teacher, Evaluation $evaluation): void
    {
        abort_unless($this->access->canRead($teacher, $evaluation) && (int) $evaluation->created_by === (int) $teacher->id, 404);
    }

    private function decimalToCents(string $value): int
    {
        if (! preg_match('/^(\d{1,6})(?:\.(\d{1,2}))?$/', $value, $matches)) {
            throw ValidationException::withMessages(['points' => 'Nilai harus berupa angka dengan maksimal dua angka desimal.']);
        }

        return ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
    }

    private function sumCents(iterable $values): int
    {
        $sum = 0;
        foreach ($values as $value) {
            if ($value !== null) {
                $sum += $this->decimalToCents((string) $value);
            }
        }

        return $sum;
    }

    private function centsToDecimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
