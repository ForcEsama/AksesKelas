<?php

namespace App\Services;

use App\Models\ClassSubject;
use App\Models\LearningMaterial;
use App\Models\StudentMaterialBookmark;
use App\Models\StudentMaterialProgress;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class StudentLearningRecommendations
{
    public function __construct(
        private readonly StudentMyClassData $myClassData,
        private readonly EmergencyContentAccess $emergencyContent,
    ) {}

    /**
     * Rank only published materials mapped to the student's validated active class.
     * A material appears in at most one category; ties retain publication and ID order.
     */
    public function for(User $student, ?int $subjectId = null): array
    {
        $class = $this->myClassData->for($student)['class'];
        if ($class === null) {
            return ['subjects' => [], 'sections' => $this->emptySections()];
        }

        $subjects = collect($class['subjects']);
        $subjectIds = $subjects->pluck('id')->map(static fn ($id): int => (int) $id);
        $classSubjectIds = ClassSubject::query()
            ->where('class_id', $class['id'])
            ->where('school_id', $student->school_id)
            ->where('is_active', true)
            ->whereIn('subject_id', $subjectIds)
            ->when($subjectId !== null, fn ($query) => $query->where('subject_id', $subjectId))
            ->pluck('id');

        if ($classSubjectIds->isEmpty()) {
            return [
                'subjects' => $subjects->values()->all(),
                'sections' => $this->emptySections(),
            ];
        }

        $materialsQuery = LearningMaterial::query()
            ->where('school_id', $student->school_id)
            ->whereIn('class_subject_id', $classSubjectIds)
            ->where('status', 'published')
            ->with('classSubject.subject:id,name')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
        $this->emergencyContent->excludeRestricted($materialsQuery, 'material', 'learning_materials.id');
        if (Schema::hasTable('learning_material_revisions')) {
            $materialsQuery->with(['revisions' => fn ($query) => $query->where('review_status', 'approved')->orderByDesc('revision')]);
        }
        $materials = $materialsQuery->get();

        $materialIds = $materials->modelKeys();
        $progress = Schema::hasTable('student_material_progress')
            ? StudentMaterialProgress::query()->where('user_id', $student->id)->whereIn('learning_material_id', $materialIds)->get()->keyBy('learning_material_id')
            : collect();
        $bookmarks = Schema::hasTable('student_material_bookmarks')
            ? StudentMaterialBookmark::query()->where('user_id', $student->id)->whereIn('learning_material_id', $materialIds)->pluck('learning_material_id')->mapWithKeys(static fn ($id) => [(int) $id => true])
            : collect();

        $sections = [
            'continue_learning' => [],
            'bookmarked' => [],
            'simplified' => [],
            'review' => [],
            'recently_published' => [],
            'recommended' => [],
        ];
        $used = [];
        $recentCutoff = now()->subDays(30);
        $ordered = $materials->sortByDesc(fn (LearningMaterial $material) => $progress->get($material->id)?->last_accessed_at?->getTimestamp() ?? 0)->values();

        $this->assign($sections, $used, 'continue_learning', $ordered->filter(fn ($material) => $progress->get($material->id)?->is_completed === false && $progress->get($material->id)?->last_accessed_at !== null), 'Lanjutkan dari progres terakhir.', $progress);
        $this->assign($sections, $used, 'bookmarked', $materials->filter(fn ($material) => $bookmarks->has((int) $material->id)), 'Materi ini tersimpan di bookmark Anda.', $progress);
        $this->assign($sections, $used, 'simplified', $materials->filter(fn ($material) => $this->approvedSimplification($material) !== null), 'Versi sederhana telah disetujui Guru.', $progress);
        $this->assign($sections, $used, 'review', $materials->filter(fn ($material) => $progress->get($material->id)?->is_completed === true), 'Anda dapat meninjau kembali materi yang sudah selesai.', $progress);
        $this->assign($sections, $used, 'recently_published', $materials->filter(fn ($material) => $material->published_at?->greaterThanOrEqualTo($recentCutoff) ?? false), 'Materi ini baru diterbitkan untuk kelas aktif Anda.', $progress);
        $this->assign($sections, $used, 'recommended', $materials->filter(fn ($material) => ! $progress->get($material->id)?->is_completed), 'Materi ini tersedia untuk kelas aktif Anda.', $progress);

        return [
            'subjects' => $subjects->values()->all(),
            'sections' => $sections,
        ];
    }

    private function assign(array &$sections, array &$used, string $key, Collection $items, string $reason, Collection $progress): void
    {
        foreach ($items as $material) {
            if (isset($used[$material->id]) || count($sections[$key]) >= 5) {
                continue;
            }
            $used[$material->id] = true;
            $simplified = $this->approvedSimplification($material);
            $sections[$key][] = [
                'id' => $material->id,
                'title' => $material->title,
                'subject_id' => $material->classSubject?->subject_id,
                'subject_name' => $material->classSubject?->subject?->name ?? 'Mata pelajaran',
                'content_type' => $material->content_type,
                'published_at' => $material->published_at?->toIso8601String(),
                'is_completed' => (bool) ($progress->get($material->id)?->is_completed ?? false),
                'simplified_available' => $simplified !== null,
                'category' => $key,
                'reason' => $reason,
            ];
        }
    }

    private function approvedSimplification(LearningMaterial $material): ?string
    {
        if (! Schema::hasTable('learning_material_revisions')) {
            return null;
        }
        $sourceHash = hash('sha256', (string) $material->body);
        $revision = $material->revisions->first(fn ($revision) => $revision->review_status === 'approved'
            && hash_equals((string) $revision->source_hash, $sourceHash)
            && trim((string) $revision->simplified_body) !== '');

        return $revision?->simplified_body;
    }

    private function emptySections(): array
    {
        return array_fill_keys(['continue_learning', 'bookmarked', 'simplified', 'review', 'recently_published', 'recommended'], []);
    }
}
