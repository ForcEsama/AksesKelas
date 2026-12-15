<?php

namespace App\Services;

use App\Models\ClassSubject;
use App\Models\Evaluation;
use App\Models\EvaluationQuestion;
use App\Models\EvaluationQuestionOption;
use App\Models\LearningWeek;
use App\Models\QuestionBankItem;
use App\Models\Semester;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reusable question bank management and randomized non-repeating assessment generator.
 */
class QuestionBankService
{
    /**
     * Generate a real Evaluation (practice, homework, quiz, UTS/PTS, UAS/PAS, remedial, enrichment)
     * from reusable QuestionBankItem records while avoiding previously assigned questions
     * within the same class subject and semester.
     *
     * @param  array<string, mixed>  $options
     * @return array{evaluation: Evaluation, selected_count: int, avoided_duplicate_count: int}
     */
    public function generateEvaluationFromBank(
        User $teacher,
        Semester $semester,
        ClassSubject $classSubject,
        ?LearningWeek $week,
        array $options,
    ): array {
        $questionCount = max(1, (int) ($options['question_count'] ?? 5));
        $randomize = (bool) ($options['randomize'] ?? true);
        $avoidDuplicates = (bool) ($options['avoid_duplicates'] ?? true);
        $gradeLevel = (string) ($options['grade_level'] ?? $classSubject->classroom?->grade_level ?? 'VII');

        $alreadyUsedIds = [];
        if ($avoidDuplicates) {
            $alreadyUsedIds = EvaluationQuestion::query()
                ->whereNotNull('question_bank_item_id')
                ->whereHas('evaluation', function ($query) use ($classSubject, $semester): void {
                    $query->where('class_subject_id', $classSubject->id)
                        ->where('semester_id', $semester->id);
                })
                ->pluck('question_bank_item_id')
                ->unique()
                ->values()
                ->all();
        }

        $baseQuery = QuestionBankItem::query()
            ->where('school_id', $teacher->school_id)
            ->where('subject_id', $classSubject->subject_id)
            ->where('is_active', true);

        if ($gradeLevel !== '') {
            $baseQuery->where('grade_level', $gradeLevel);
        }
        if (! empty($options['semester_term'])) {
            $baseQuery->where('semester_term', (int) $options['semester_term']);
        }
        if (! empty($options['topic'])) {
            $baseQuery->where('topic', 'like', '%'.$options['topic'].'%');
        }
        if (! empty($options['difficulty'])) {
            $baseQuery->where('difficulty', $options['difficulty']);
        }
        if (! empty($options['types']) && is_array($options['types'])) {
            $baseQuery->whereIn('type', $options['types']);
        }

        $freshPool = (clone $baseQuery)
            ->when(count($alreadyUsedIds) > 0, fn ($q) => $q->whereNotIn('id', $alreadyUsedIds))
            ->get();

        $selected = $this->pickFromPool($freshPool, $questionCount, $randomize);

        // If fresh pool is smaller than requested count, only reuse least-recently-used items as fallback
        // when explicitly allowed, or keep the unique set.
        if ($selected->count() < $questionCount && ! empty($options['allow_reuse_fallback'])) {
            $remaining = $questionCount - $selected->count();
            $fallbackPool = (clone $baseQuery)
                ->whereNotIn('id', $selected->pluck('id')->all())
                ->orderBy('usage_count')
                ->orderBy('last_used_at')
                ->get();
            $selected = $selected->concat($this->pickFromPool($fallbackPool, $remaining, $randomize));
        }

        if ($selected->isEmpty()) {
            throw new \RuntimeException('Tidak ada soal baru yang tersedia di bank soal untuk kriteria ini.');
        }

        $evaluation = DB::transaction(function () use ($teacher, $semester, $classSubject, $week, $options, $selected, $randomize): Evaluation {
            $status = (string) ($options['status'] ?? 'published');

            $evaluation = new Evaluation([
                'semester_id' => $semester->id,
                'learning_week_id' => $week?->id,
                'assessment_category' => (string) ($options['assessment_category'] ?? 'practice'),
                'title' => (string) $options['title'],
                'instructions' => $options['instructions'] ?? 'Jawablah setiap pertanyaan dengan cermat sesuai materi yang telah dipelajari.',
                'opens_at' => $options['opens_at'] ?? now(),
                'closes_at' => $options['closes_at'] ?? now()->addDays(7),
            ]);
            $evaluation->school_id = $teacher->school_id;
            $evaluation->class_subject_id = $classSubject->id;
            $evaluation->created_by = $teacher->id;
            $evaluation->status = $status;
            $evaluation->published_at = $status === 'published' ? now() : null;
            $evaluation->save();

            $position = 1;
            foreach ($selected as $bankItem) {
                $question = new EvaluationQuestion([
                    'question_bank_item_id' => $bankItem->id,
                    'position' => $position++,
                    'type' => $bankItem->type,
                    'prompt' => $bankItem->prompt,
                    'max_points' => $bankItem->points,
                    'is_required' => true,
                    'is_active' => true,
                ]);
                $question->evaluation_id = $evaluation->id;
                $question->school_id = $teacher->school_id;
                $question->save();

                $rawOptions = is_array($bankItem->options) ? $bankItem->options : [];
                if ($bankItem->type === 'true_false' && count($rawOptions) === 0) {
                    $keyLower = mb_strtolower(trim((string) $bankItem->answer_key));
                    $isTrue = in_array($keyLower, ['true', 'benar', '1', 'ya'], true);
                    $rawOptions = [
                        ['label' => 'Benar', 'is_correct' => $isTrue],
                        ['label' => 'Salah', 'is_correct' => ! $isTrue],
                    ];
                }

                if ($bankItem->type === 'multiple_choice' && $randomize && count($rawOptions) > 1) {
                    shuffle($rawOptions);
                }

                $optPos = 1;
                foreach ($rawOptions as $opt) {
                    $optionModel = new EvaluationQuestionOption([
                        'position' => $optPos++,
                        'label' => (string) ($opt['label'] ?? ''),
                        'is_correct' => (bool) ($opt['is_correct'] ?? false),
                    ]);
                    $optionModel->question_id = $question->id;
                    $optionModel->evaluation_id = $evaluation->id;
                    $optionModel->school_id = $teacher->school_id;
                    $optionModel->save();
                }

                $bankItem->increment('usage_count');
                $bankItem->last_used_at = now();
                $bankItem->save();
            }

            return $evaluation->load(['questions.options', 'learningWeek']);
        });

        return [
            'evaluation' => $evaluation,
            'selected_count' => $selected->count(),
            'avoided_duplicate_count' => count($alreadyUsedIds),
        ];
    }

    /**
     * @param  Collection<int, QuestionBankItem>  $pool
     * @return Collection<int, QuestionBankItem>
     */
    private function pickFromPool(Collection $pool, int $count, bool $randomize): Collection
    {
        if ($pool->isEmpty()) {
            return collect();
        }

        $ordered = $randomize ? $pool->shuffle() : $pool->sortBy('id')->values();

        return $ordered->take($count)->values();
    }
}
