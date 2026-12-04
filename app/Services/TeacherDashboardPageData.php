<?php

namespace App\Services;

use App\Models\LearningMaterial;
use App\Models\User;
use Illuminate\Support\Collection;

class TeacherDashboardPageData
{
    public function __construct(private readonly LearningMaterialAccess $access) {}

    /**
     * Build website-only dashboard details from the teacher's current authorized mappings.
     * Material counters describe records created by this teacher; recent records include all
     * materials visible through the same active mappings, matching the teacher list behavior.
     *
     * @return array{subjects_assigned: int, materials_created: array{draft: int, published: int, archived: int}, recent_materials: Collection}
     */
    public function for(User $teacher): array
    {
        $mappings = $this->access->teacherMappings($teacher);
        $subjectsAssigned = (clone $mappings)
            ->select('class_subjects.subject_id')
            ->distinct()
            ->count('class_subjects.subject_id');

        $createdMaterials = LearningMaterial::query()
            ->where('school_id', $teacher->school_id)
            ->where('created_by', $teacher->id)
            ->whereIn('class_subject_id', (clone $mappings)->select('class_subjects.id'));

        $counts = (clone $createdMaterials)
            ->selectRaw(
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as drafts, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as published, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as archived',
                ['draft', 'published', 'archived'],
            )
            ->first();

        $recentMaterials = LearningMaterial::query()
            ->where('school_id', $teacher->school_id)
            ->whereIn('class_subject_id', (clone $mappings)->select('class_subjects.id'))
            ->with([
                'classSubject.subject:id,code,name',
                'classSubject.classroom:id,name,academic_year',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get([
                'id', 'school_id', 'class_subject_id', 'created_by', 'title',
                'content_type', 'status', 'created_at', 'published_at',
            ])
            ->map(static function (LearningMaterial $material): array {
                $mapping = $material->classSubject;

                return [
                    'id' => $material->id,
                    'title' => $material->title,
                    'subject_name' => $mapping?->subject?->name,
                    'class_name' => $mapping?->classroom?->name,
                    'class_id' => $mapping?->class_id,
                    'class_subject_id' => $mapping?->id,
                    'content_type' => $material->content_type,
                    'status' => $material->status,
                    'created_at' => $material->created_at,
                ];
            });

        return [
            'subjects_assigned' => $subjectsAssigned,
            'materials_created' => [
                'draft' => (int) ($counts?->drafts ?? 0),
                'published' => (int) ($counts?->published ?? 0),
                'archived' => (int) ($counts?->archived ?? 0),
            ],
            'recent_materials' => $recentMaterials,
        ];
    }
}
