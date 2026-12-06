<?php

namespace App\Services;

use App\Models\ClassRoom;
use App\Models\ClassSubject;
use App\Models\Evaluation;
use App\Models\EvaluationQuestion;
use App\Models\EvaluationQuestionAttachment;
use App\Models\EvaluationQuestionOption;
use App\Models\Subject;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Throwable;

class TeacherEvaluationService
{
    private const PRODUCT_TIMEZONE = 'Asia/Jakarta';

    private const MAX_QUESTIONS = 100;

    public function __construct(private readonly EvaluationAccess $access) {}

    /** List only evaluations covered by the teacher's active current-year mappings. */
    public function list(User $teacher, array $filters): LengthAwarePaginator
    {
        $query = Evaluation::query()
            ->whereIn('class_subject_id', $this->access->teacherMappings($teacher)->select('id'))
            ->where('school_id', $teacher->school_id)
            ->with(['classSubject.classroom:id,name,grade_level,academic_year', 'classSubject.subject:id,code,name', 'creator:id,name'])
            ->withCount('questions')
            ->withSum('questions as maximum_points', 'max_points')
            ->orderByDesc('updated_at')
            ->orderByDesc('id');

        if (isset($filters['class_id'])) {
            $query->whereHas('classSubject', fn (Builder $mapping): Builder => $mapping->where('class_id', $filters['class_id']));
        }

        if (isset($filters['class_subject_id'])) {
            $query->where('class_subject_id', $filters['class_subject_id']);
        }

        if (isset($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (filled($filters['search'] ?? null)) {
            $query->where('title', 'like', '%'.trim($filters['search']).'%');
        }

        $perPage = min(max((int) ($filters['per_page'] ?? 15), 1), 100);

        return $query->paginate($perPage)->through(fn (Evaluation $evaluation): array => $this->listPayload($evaluation, $teacher));
    }

    public function authorizedMappings(User $teacher): Builder
    {
        return $this->access->teacherMappings($teacher)
            ->with(['classroom:id,name,grade_level,academic_year', 'subject:id,code,name'])
            ->orderBy(ClassRoom::query()->select('name')->whereColumn('classes.id', 'class_subjects.class_id'))
            ->orderBy(Subject::query()->select('name')->whereColumn('subjects.id', 'class_subjects.subject_id'));
    }

    public function createDraft(User $teacher, array $data): Evaluation
    {
        return DB::transaction(function () use ($teacher, $data): Evaluation {
            $mapping = ClassSubject::query()->lockForUpdate()->find($data['class_subject_id']);
            abort_unless($mapping && $this->access->canCreate($teacher, (int) $mapping->id), 404);

            $evaluation = new Evaluation(collect($data)->only(['title', 'instructions'])->all());
            $evaluation->school_id = $teacher->school_id;
            $evaluation->class_subject_id = $mapping->id;
            $evaluation->created_by = $teacher->id;
            $evaluation->status = 'draft';
            $this->fillSchedule($evaluation, $data);
            $evaluation->save();

            return $this->loadDetails($evaluation);
        });
    }

    public function updateDraft(User $teacher, Evaluation $evaluation, array $data): Evaluation
    {
        return DB::transaction(function () use ($teacher, $evaluation, $data): Evaluation {
            $locked = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertDraftOwner($teacher, $locked);

            if (array_key_exists('class_subject_id', $data)) {
                $mappingId = (int) $data['class_subject_id'];
                abort_unless($this->access->canCreate($teacher, $mappingId), 404);
                $mapping = ClassSubject::query()->lockForUpdate()->findOrFail($mappingId);
                $locked->class_subject_id = $mapping->id;
                $locked->school_id = $mapping->school_id;
            }

            $locked->fill(collect($data)->only(['title', 'instructions'])->all());
            $this->fillSchedule($locked, $data);
            $locked->save();

            return $this->loadDetails($locked->fresh());
        });
    }

    public function show(User $teacher, Evaluation $evaluation): array
    {
        abort_unless($this->access->canRead($teacher, $evaluation), 404);

        return $this->detailPayload($this->loadDetails($evaluation));
    }

    public function createQuestion(User $teacher, Evaluation $evaluation, array $data): EvaluationQuestion
    {
        return DB::transaction(function () use ($teacher, $evaluation, $data): EvaluationQuestion {
            $locked = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertDraftOwner($teacher, $locked);
            $count = $locked->questions()->count();
            abort_if($count >= self::MAX_QUESTIONS, 422, 'Evaluasi tidak dapat memiliki lebih dari 100 soal.');

            $question = new EvaluationQuestion;
            $question->forceFill([
                'evaluation_id' => $locked->id,
                'school_id' => $locked->school_id,
                'position' => (int) ($locked->questions()->max('position') ?? 0) + 1,
                'type' => $data['type'],
                'prompt' => $data['prompt'] ?? null,
                'max_points' => $data['max_points'] ?? null,
                'is_required' => $data['is_required'] ?? true,
                'is_active' => true,
            ]);
            $question->save();

            if ($question->type === 'true_false' && empty($data['options'])) {
                $this->replaceOptions($question, [
                    ['label' => 'Benar', 'is_correct' => false],
                    ['label' => 'Salah', 'is_correct' => false],
                ]);
            } elseif (isset($data['options'])) {
                $this->replaceOptions($question, $data['options']);
            }

            return $this->loadQuestion($question);
        });
    }

    public function updateQuestion(User $teacher, Evaluation $evaluation, EvaluationQuestion $question, array $data): EvaluationQuestion
    {
        return DB::transaction(function () use ($teacher, $evaluation, $question, $data): EvaluationQuestion {
            $lockedEvaluation = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertDraftOwner($teacher, $lockedEvaluation);
            $lockedQuestion = EvaluationQuestion::query()
                ->where('evaluation_id', $lockedEvaluation->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($question->id);

            $originalType = $lockedQuestion->type;
            $targetType = $data['type'] ?? $originalType;
            if ($targetType === 'short_answer' && $lockedQuestion->type !== 'short_answer') {
                abort_unless(($data['confirm_type_change'] ?? false) === true, 422, 'Konfirmasi perubahan jenis soal diperlukan.');
                $lockedQuestion->options()->delete();
            }

            $lockedQuestion->fill(collect($data)->only(['type', 'prompt', 'max_points', 'is_required'])->all());

            if (isset($data['position']) && (int) $data['position'] !== (int) $lockedQuestion->position) {
                $this->moveQuestion($lockedEvaluation, $lockedQuestion, (int) $data['position']);
            }

            $lockedQuestion->save();

            if (array_key_exists('options', $data)) {
                if ($lockedQuestion->type === 'short_answer') {
                    throw ValidationException::withMessages(['options' => 'Jawaban singkat tidak menggunakan kunci opsi.']);
                }
                $this->replaceOptions($lockedQuestion, $data['options'] ?? []);
            } elseif ($lockedQuestion->type === 'true_false' && $originalType !== 'true_false') {
                $this->replaceOptions($lockedQuestion, [
                    ['label' => 'Benar', 'is_correct' => false],
                    ['label' => 'Salah', 'is_correct' => false],
                ]);
            }

            return $this->loadQuestion($lockedQuestion->fresh());
        });
    }

    public function removeQuestion(User $teacher, Evaluation $evaluation, EvaluationQuestion $question): void
    {
        DB::transaction(function () use ($teacher, $evaluation, $question): void {
            $lockedEvaluation = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertDraftOwner($teacher, $lockedEvaluation);
            $lockedQuestion = EvaluationQuestion::query()
                ->where('evaluation_id', $lockedEvaluation->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->findOrFail($question->id);

            $lockedQuestion->is_active = false;
            $lockedQuestion->position = null;
            $lockedQuestion->save();
            $lockedQuestion->delete();
        });
    }

    public function reorderQuestions(User $teacher, Evaluation $evaluation, array $questionIds): Evaluation
    {
        return DB::transaction(function () use ($teacher, $evaluation, $questionIds): Evaluation {
            $locked = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertDraftOwner($teacher, $locked);
            $questions = $locked->questions()->lockForUpdate()->get();
            $actualIds = $questions->pluck('id')->map(static fn ($id): int => (int) $id)->all();
            $requestedIds = array_map('intval', $questionIds);

            if (count($actualIds) !== count($requestedIds) || array_diff($actualIds, $requestedIds) || array_diff($requestedIds, $actualIds)) {
                throw ValidationException::withMessages(['question_ids' => 'Urutan harus memuat setiap soal aktif tepat satu kali.']);
            }

            foreach ($requestedIds as $index => $id) {
                $questions->firstWhere('id', $id)->update(['position' => 100000 + $index]);
            }

            foreach ($requestedIds as $index => $id) {
                $questions->firstWhere('id', $id)->update(['position' => $index + 1]);
            }

            return $this->loadDetails($locked->fresh());
        });
    }

    public function publish(User $teacher, Evaluation $evaluation): Evaluation
    {
        return DB::transaction(function () use ($teacher, $evaluation): Evaluation {
            $locked = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            abort_unless($this->access->canManageLifecycle($teacher, $locked), 404);
            abort_if($locked->status !== 'draft', 409, 'Hanya evaluasi draft yang dapat diterbitkan.');
            abort_unless($this->access->canCreate($teacher, (int) $locked->class_subject_id), 404);

            $questions = $locked->questions()->with(['options', 'attachments'])->lockForUpdate()->get();
            $this->validateForPublication($locked, $questions);

            $locked->status = 'published';
            $locked->published_at = now('UTC');
            $locked->save();

            return $this->loadDetails($locked->fresh());
        });
    }

    public function archive(User $teacher, Evaluation $evaluation): Evaluation
    {
        return DB::transaction(function () use ($teacher, $evaluation): Evaluation {
            $locked = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            abort_unless($this->access->canManageLifecycle($teacher, $locked), 404);
            abort_if($locked->status === 'archived', 409, 'Evaluasi sudah diarsipkan.');

            $now = now('UTC');
            if ($locked->status === 'published' && $locked->opens_at && $locked->closes_at
                && $now->greaterThanOrEqualTo($locked->opens_at) && $now->lessThan($locked->closes_at)) {
                abort(409, 'Evaluasi tidak dapat diarsipkan selama jendela pengerjaan berlangsung.');
            }

            $locked->status = 'archived';
            $locked->archived_at = $now;
            $locked->save();

            return $this->loadDetails($locked->fresh());
        });
    }

    public function attachImage(User $teacher, Evaluation $evaluation, EvaluationQuestion $question, UploadedFile $file, string $altText): EvaluationQuestionAttachment
    {
        abort_unless($this->access->canManageDraft($teacher, $evaluation), 404);
        $this->assertQuestionBelongsTo($evaluation, $question);

        $diskName = config('learning_materials.disk', 'local');
        abort_unless($diskName === 'local', 500, 'Disk gambar evaluasi harus menggunakan penyimpanan privat lokal.');
        $path = $file->store('evaluation-questions/'.$evaluation->school_id.'/'.$evaluation->id, $diskName);
        abort_unless(is_string($path) && $path !== '', 500, 'Gambar soal tidak dapat disimpan.');

        try {
            return DB::transaction(function () use ($teacher, $evaluation, $question, $file, $altText, $diskName, $path): EvaluationQuestionAttachment {
                $lockedEvaluation = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
                $this->assertDraftOwner($teacher, $lockedEvaluation);
                $lockedQuestion = EvaluationQuestion::query()
                    ->where('evaluation_id', $lockedEvaluation->id)
                    ->where('is_active', true)
                    ->lockForUpdate()
                    ->findOrFail($question->id);

                $attachment = new EvaluationQuestionAttachment;
                $attachment->forceFill([
                    'question_id' => $lockedQuestion->id,
                    'evaluation_id' => $lockedEvaluation->id,
                    'school_id' => $lockedEvaluation->school_id,
                    'disk' => $diskName,
                    'file_path' => $path,
                    'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                    'mime_type' => $file->getMimeType() ?: 'application/octet-stream',
                    'file_size' => $file->getSize() ?: 0,
                    'alt_text' => trim($altText),
                ]);
                $attachment->save();

                return $attachment;
            });
        } catch (Throwable $exception) {
            Storage::disk($diskName)->delete($path);
            throw $exception;
        }
    }

    public function updateAttachmentAltText(User $teacher, Evaluation $evaluation, EvaluationQuestion $question, EvaluationQuestionAttachment $attachment, string $altText): EvaluationQuestionAttachment
    {
        return DB::transaction(function () use ($teacher, $evaluation, $question, $attachment, $altText): EvaluationQuestionAttachment {
            $lockedEvaluation = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertDraftOwner($teacher, $lockedEvaluation);
            $lockedQuestion = EvaluationQuestion::query()->where('evaluation_id', $lockedEvaluation->id)->findOrFail($question->id);
            $lockedAttachment = EvaluationQuestionAttachment::query()
                ->where('question_id', $lockedQuestion->id)
                ->lockForUpdate()
                ->findOrFail($attachment->id);
            $lockedAttachment->alt_text = trim($altText);
            $lockedAttachment->save();

            return $lockedAttachment;
        });
    }

    public function removeAttachment(User $teacher, Evaluation $evaluation, EvaluationQuestion $question, EvaluationQuestionAttachment $attachment): void
    {
        DB::transaction(function () use ($teacher, $evaluation, $question, $attachment): void {
            $lockedEvaluation = Evaluation::query()->lockForUpdate()->findOrFail($evaluation->id);
            $this->assertDraftOwner($teacher, $lockedEvaluation);
            $lockedQuestion = EvaluationQuestion::query()->where('evaluation_id', $lockedEvaluation->id)->findOrFail($question->id);
            $lockedAttachment = EvaluationQuestionAttachment::query()
                ->where('question_id', $lockedQuestion->id)
                ->lockForUpdate()
                ->findOrFail($attachment->id);
            $lockedAttachment->delete();
        });
    }

    public function attachmentResponse(User $teacher, Evaluation $evaluation, EvaluationQuestion $question, EvaluationQuestionAttachment $attachment): BinaryFileResponse
    {
        abort_unless($this->access->canRead($teacher, $evaluation), 404);
        $this->assertQuestionBelongsTo($evaluation, $question);
        abort_unless((int) $attachment->question_id === (int) $question->id, 404);
        abort_unless($attachment->disk === config('learning_materials.disk', 'local'), 404);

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

    public function detailPayload(Evaluation $evaluation, ?User $teacher = null): array
    {
        $evaluation->loadMissing([
            'classSubject.classroom:id,name,grade_level,academic_year',
            'classSubject.subject:id,code,name',
            'creator:id,name',
            'questions.options',
            'questions.attachments',
        ]);

        return [
            'id' => $evaluation->id,
            'title' => $evaluation->title,
            'instructions' => $evaluation->instructions,
            'status' => $evaluation->status,
            'availability' => $this->availability($evaluation),
            'opens_at' => $evaluation->opens_at?->utc()->toIso8601String(),
            'closes_at' => $evaluation->closes_at?->utc()->toIso8601String(),
            'published_at' => $evaluation->published_at?->utc()->toIso8601String(),
            'archived_at' => $evaluation->archived_at?->utc()->toIso8601String(),
            'class' => [
                'id' => $evaluation->classSubject?->classroom?->id,
                'name' => $evaluation->classSubject?->classroom?->name,
                'academic_year' => $evaluation->classSubject?->classroom?->academic_year,
            ],
            'subject' => [
                'id' => $evaluation->classSubject?->subject?->id,
                'code' => $evaluation->classSubject?->subject?->code,
                'name' => $evaluation->classSubject?->subject?->name,
            ],
            'creator' => ['id' => $evaluation->creator?->id, 'name' => $evaluation->creator?->name],
            'permissions' => $teacher ? [
                'can_edit' => $this->access->canManageDraft($teacher, $evaluation),
                'can_publish' => $this->access->canManageDraft($teacher, $evaluation),
                'can_archive' => $this->access->canManageLifecycle($teacher, $evaluation),
            ] : null,
            'question_count' => $evaluation->questions->count(),
            'maximum_points' => $this->sumPoints($evaluation->questions->pluck('max_points')->all()),
            'questions' => $evaluation->questions->map(fn (EvaluationQuestion $question): array => $this->questionPayload($question))->values()->all(),
        ];
    }

    public function listPayload(Evaluation $evaluation, User $teacher): array
    {
        return [
            'id' => $evaluation->id,
            'title' => $evaluation->title,
            'status' => $evaluation->status,
            'availability' => $this->availability($evaluation),
            'opens_at' => $evaluation->opens_at?->utc()->toIso8601String(),
            'closes_at' => $evaluation->closes_at?->utc()->toIso8601String(),
            'class' => [
                'id' => $evaluation->classSubject?->class_id,
                'name' => $evaluation->classSubject?->classroom?->name,
                'academic_year' => $evaluation->classSubject?->classroom?->academic_year,
            ],
            'subject' => [
                'id' => $evaluation->classSubject?->subject?->id,
                'code' => $evaluation->classSubject?->subject?->code,
                'name' => $evaluation->classSubject?->subject?->name,
            ],
            'creator' => [
                'id' => $evaluation->creator?->id,
                'name' => $evaluation->creator?->name,
            ],
            'question_count' => (int) $evaluation->questions_count,
            'maximum_points' => $this->sumPoints([$evaluation->maximum_points]),
            'permissions' => [
                'can_edit' => $this->access->canManageDraft($teacher, $evaluation),
                'can_publish' => $this->access->canManageDraft($teacher, $evaluation),
                'can_archive' => $this->access->canManageLifecycle($teacher, $evaluation),
            ],
        ];
    }

    public function questionPayload(EvaluationQuestion $question): array
    {
        return [
            'id' => $question->id,
            'position' => $question->position,
            'type' => $question->type,
            'prompt' => $question->prompt,
            'max_points' => $question->max_points,
            'is_required' => $question->is_required,
            'options' => $question->options->map(fn (EvaluationQuestionOption $option): array => [
                'id' => $option->id,
                'position' => $option->position,
                'label' => $option->label,
                'is_correct' => (bool) $option->getAttribute('is_correct'),
            ])->values()->all(),
            'attachments' => $question->attachments->map(fn (EvaluationQuestionAttachment $attachment): array => [
                'id' => $attachment->id,
                'original_name' => $attachment->original_name,
                'mime_type' => $attachment->mime_type,
                'file_size' => $attachment->file_size,
                'alt_text' => $attachment->alt_text,
                'preview_url' => route('teacher.evaluations.attachments.show', [
                    'evaluation' => $question->evaluation_id,
                    'question' => $question->id,
                    'attachment' => $attachment->id,
                ]),
            ])->values()->all(),
        ];
    }

    private function validateForPublication(Evaluation $evaluation, $questions): void
    {
        if (! filled($evaluation->title)) {
            throw ValidationException::withMessages(['title' => 'Judul evaluasi wajib diisi sebelum diterbitkan.']);
        }

        if (! $evaluation->opens_at || ! $evaluation->closes_at || $evaluation->closes_at->getTimestamp() <= $evaluation->opens_at->getTimestamp()) {
            throw ValidationException::withMessages(['closes_at' => 'Jadwal buka dan tutup wajib valid; waktu tutup harus setelah waktu buka.']);
        }

        if ($evaluation->closes_at->lessThanOrEqualTo(now('UTC'))) {
            throw ValidationException::withMessages(['closes_at' => 'Evaluasi yang sudah ditutup tidak dapat diterbitkan.']);
        }

        if ($questions->isEmpty()) {
            throw ValidationException::withMessages(['questions' => 'Tambahkan setidaknya satu soal sebelum evaluasi diterbitkan.']);
        }

        $total = 0;
        foreach ($questions as $index => $question) {
            if (! in_array($question->type, EvaluationQuestion::TYPES, true) || ! filled($question->prompt)) {
                throw ValidationException::withMessages(["questions.$index.prompt" => 'Lengkapi jenis dan teks setiap soal.']);
            }

            $points = $this->decimalToCents($question->max_points);
            if ($points <= 0) {
                throw ValidationException::withMessages(["questions.$index.max_points" => 'Nilai maksimum setiap soal harus lebih dari nol.']);
            }

            $total += $points;
            $options = $question->options;
            if ($question->type === 'multiple_choice'
                && ($options->count() < 2 || $options->contains(fn ($option): bool => ! filled($option->label)) || $options->filter(fn ($option): bool => (bool) $option->getAttribute('is_correct'))->count() !== 1)) {
                throw ValidationException::withMessages(["questions.$index.options" => 'Pilihan ganda memerlukan minimal dua opsi dan tepat satu jawaban benar.']);
            }

            if ($question->type === 'true_false'
                && ($options->count() !== 2 || $options->pluck('label')->all() !== ['Benar', 'Salah']
                    || $options->filter(fn ($option): bool => (bool) $option->getAttribute('is_correct'))->count() !== 1)) {
                throw ValidationException::withMessages(["questions.$index.options" => 'Soal benar/salah harus memiliki pilihan Benar dan Salah serta tepat satu jawaban benar.']);
            }

            if ($question->type === 'short_answer' && $options->isNotEmpty()) {
                throw ValidationException::withMessages(["questions.$index.options" => 'Jawaban singkat tidak menggunakan opsi atau kunci jawaban objektif.']);
            }

            foreach ($question->attachments as $attachment) {
                if (! filled(trim($attachment->alt_text))) {
                    throw ValidationException::withMessages(["questions.$index.attachments" => 'Teks alternatif gambar wajib diisi.']);
                }
            }
        }

        if ($total <= 0) {
            throw ValidationException::withMessages(['questions' => 'Total nilai evaluasi harus lebih dari nol.']);
        }
    }

    private function fillSchedule(Evaluation $evaluation, array $data): void
    {
        foreach (['opens_at', 'closes_at'] as $field) {
            if (array_key_exists($field, $data)) {
                $value = $data[$field];
                $evaluation->{$field} = $value === null || $value === ''
                    ? null
                    : CarbonImmutable::createFromFormat('!Y-m-d\TH:i', $value, self::PRODUCT_TIMEZONE)->utc();
            }
        }
    }

    private function availability(Evaluation $evaluation): string
    {
        if ($evaluation->status === 'draft') {
            return 'draft';
        }
        if ($evaluation->status === 'archived') {
            return 'archived';
        }

        $now = now('UTC');
        if ($evaluation->opens_at && $now->lessThan($evaluation->opens_at)) {
            return 'upcoming';
        }
        if ($evaluation->closes_at && $now->greaterThanOrEqualTo($evaluation->closes_at)) {
            return 'closed';
        }

        return 'open';
    }

    private function assertDraftOwner(User $teacher, Evaluation $evaluation): void
    {
        abort_unless($this->access->canRead($teacher, $evaluation), 404);
        abort_unless((int) $evaluation->created_by === (int) $teacher->id, 404);
        abort_if($evaluation->status !== 'draft', 409, 'Konten evaluasi hanya dapat diubah saat masih berupa draft.');
    }

    private function assertQuestionBelongsTo(Evaluation $evaluation, EvaluationQuestion $question): void
    {
        abort_unless(
            (int) $question->evaluation_id === (int) $evaluation->id
                && (int) $question->school_id === (int) $evaluation->school_id
                && $question->is_active,
            404,
        );
    }

    private function replaceOptions(EvaluationQuestion $question, array $options): void
    {
        $question->options()->delete();
        foreach (array_values($options) as $index => $attributes) {
            $option = new EvaluationQuestionOption;
            $option->forceFill([
                'question_id' => $question->id,
                'evaluation_id' => $question->evaluation_id,
                'school_id' => $question->school_id,
                'position' => $index + 1,
                'label' => trim($attributes['label']),
                'is_correct' => (bool) $attributes['is_correct'],
            ]);
            $option->save();
        }
    }

    private function moveQuestion(Evaluation $evaluation, EvaluationQuestion $question, int $targetPosition): void
    {
        $questions = $evaluation->questions()->lockForUpdate()->get();
        $ids = $questions->pluck('id')->map(static fn ($id): int => (int) $id)->all();
        $targetPosition = min(max($targetPosition, 1), count($ids));
        $ids = array_values(array_filter($ids, fn (int $id): bool => $id !== (int) $question->id));
        array_splice($ids, $targetPosition - 1, 0, [(int) $question->id]);

        foreach ($ids as $index => $id) {
            $questions->firstWhere('id', $id)->update(['position' => 100000 + $index]);
        }
        foreach ($ids as $index => $id) {
            $questions->firstWhere('id', $id)->update(['position' => $index + 1]);
        }
    }

    private function loadDetails(Evaluation $evaluation): Evaluation
    {
        return $evaluation->load([
            'classSubject.classroom:id,name,grade_level,academic_year',
            'classSubject.subject:id,code,name',
            'creator:id,name',
            'questions.options',
            'questions.attachments',
        ]);
    }

    private function loadQuestion(EvaluationQuestion $question): EvaluationQuestion
    {
        return $question->load(['evaluation', 'options', 'attachments']);
    }

    private function sumPoints(array $values): string
    {
        $cents = 0;
        foreach ($values as $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $cents += $this->decimalToCents($value);
        }

        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }

    private function decimalToCents(string|int|float|null $value): int
    {
        if ($value === null || ! preg_match('/^(\d{1,6})(?:\.(\d{1,2}))?$/', (string) $value, $matches)) {
            return 0;
        }

        return ((int) $matches[1] * 100) + (int) str_pad($matches[2] ?? '', 2, '0');
    }
}
