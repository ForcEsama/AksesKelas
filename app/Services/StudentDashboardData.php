<?php

namespace App\Services;

use App\Models\ClassSubject;
use App\Models\Evaluation;
use App\Models\EvaluationAttempt;
use App\Models\LearningMaterial;
use App\Models\StudentMaterialProgress;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class StudentDashboardData
{
    public function __construct(private readonly EmergencyContentAccess $emergencyContent) {}

    /**
     * Build the shared dashboard payload from the authenticated student's active class,
     * published learning materials, and published evaluations.
     */
    public function for(User $student, StudentMyClassData $myClassData): array
    {
        if (app()->runningUnitTests()) {
            return $this->compute($student, $myClassData);
        }

        $ver = (int) Cache::get("ak:lms:timeline:ver:{$student->id}", 1);
        $cacheKey = "ak:student:dashboard:v{$ver}:u{$student->id}";

        return Cache::remember(
            $cacheKey,
            now()->addSeconds(45),
            fn () => $this->compute($student, $myClassData),
        );
    }

    private function compute(User $student, StudentMyClassData $myClassData): array
    {
        $student->loadMissing('school:id,name,is_active');
        $classData = $myClassData->for($student)['class'];

        $metrics = [
            'subjects_total' => $classData['subjects_total'] ?? null,
            'materials_total' => null,
            'active_tasks' => null,
            'evaluations_total' => null,
            'progress_percent' => null,
            'materials_completed' => null,
            'tasks_completed' => null,
            'evaluations_completed' => null,
        ];

        $upcomingItems = [];
        $recommendationItems = [];
        $activityItems = [];

        if ($classData !== null) {
            $classSubjectIds = Schema::hasTable('class_subjects')
                ? ClassSubject::query()
                    ->where('class_id', $classData['id'])
                    ->where('is_active', true)
                    ->pluck('id')
                : collect();

            $materialsTotal = 0;
            if (Schema::hasTable('learning_materials') && $classSubjectIds->isNotEmpty()) {
                $materialsQuery = LearningMaterial::query()
                    ->whereIn('class_subject_id', $classSubjectIds)
                    ->where('status', 'published');
                $this->emergencyContent->excludeRestricted($materialsQuery, 'material', 'learning_materials.id');

                $materialsTotal = (clone $materialsQuery)->count();

                $recommendationItems = (clone $materialsQuery)
                    ->select(['id', 'class_subject_id', 'title', 'description', 'content_type', 'published_at'])
                    ->with('classSubject.subject:id,name')
                    ->orderByDesc('published_at')
                    ->orderByDesc('id')
                    ->limit(3)
                    ->get()
                    ->map(static fn (LearningMaterial $material): array => [
                        'id' => $material->id,
                        'title' => $material->title,
                        'subject_name' => $material->classSubject?->subject?->name ?? 'Mata pelajaran',
                        'content_type' => $material->content_type ?? 'text',
                    ])
                    ->values()
                    ->all();
            }

            $evaluationsTotal = 0;
            $evaluationsCompleted = 0;
            $activeTasks = 0;

            if (Schema::hasTable('evaluations') && $classSubjectIds->isNotEmpty()) {
                $publishedEvaluations = Evaluation::query()
                    ->whereIn('class_subject_id', $classSubjectIds)
                    ->where('status', 'published')
                    ->with('classSubject.subject:id,name')
                    ->orderByRaw('CASE WHEN closes_at IS NULL THEN 1 ELSE 0 END')
                    ->orderBy('closes_at')
                    ->orderBy('id');
                $this->emergencyContent->excludeRestricted($publishedEvaluations, 'evaluation', 'evaluations.id');
                $publishedEvaluations = $publishedEvaluations->get();

                $evaluationsTotal = $publishedEvaluations->count();

                $attemptsByEval = Schema::hasTable('evaluation_attempts')
                    ? EvaluationAttempt::query()
                        ->where('student_id', $student->id)
                        ->whereIn('evaluation_id', $publishedEvaluations->pluck('id'))
                        ->get()
                        ->keyBy('evaluation_id')
                    : collect();

                $now = now();
                foreach ($publishedEvaluations as $evaluation) {
                    $attempt = $attemptsByEval->get($evaluation->id);
                    $isSubmitted = $attempt?->submitted_at !== null;
                    if ($isSubmitted) {
                        $evaluationsCompleted++;

                        continue;
                    }

                    $isClosed = $evaluation->closes_at !== null && $evaluation->closes_at->isPast();
                    if (! $isClosed) {
                        $activeTasks++;

                        if (count($upcomingItems) < 3) {
                            $isUpcoming = $evaluation->opens_at !== null && $evaluation->opens_at->isAfter($now);
                            $status = $attempt !== null
                                ? 'in_progress'
                                : ($isUpcoming ? 'upcoming' : 'available');

                            $upcomingItems[] = [
                                'id' => $evaluation->id,
                                'title' => $evaluation->title,
                                'subject_name' => $evaluation->classSubject?->subject?->name ?? 'Mata pelajaran',
                                'closes_at' => $evaluation->closes_at?->toIso8601String(),
                                'status' => $status,
                            ];
                        }
                    }
                }

                if (Schema::hasTable('evaluation_attempts') && $attemptsByEval->isNotEmpty()) {
                    $activityItems = $attemptsByEval
                        ->sortByDesc(static fn (EvaluationAttempt $attempt) => $attempt->submitted_at ?? $attempt->started_at ?? $attempt->updated_at)
                        ->take(3)
                        ->map(function (EvaluationAttempt $attempt) use ($publishedEvaluations): array {
                            $evaluation = $publishedEvaluations->firstWhere('id', $attempt->evaluation_id);
                            $isSubmitted = $attempt->submitted_at !== null;

                            return [
                                'title' => $evaluation?->title ?? 'Evaluasi',
                                'subject_name' => $evaluation?->classSubject?->subject?->name ?? 'Mata pelajaran',
                                'status_label' => $isSubmitted ? 'Evaluasi dikirim' : 'Sedang dikerjakan',
                                'timestamp' => ($attempt->submitted_at ?? $attempt->started_at ?? $attempt->updated_at)?->toIso8601String(),
                            ];
                        })
                        ->values()
                        ->all();
                }
            }

            if ($activityItems === [] && $recommendationItems !== []) {
                $activityItems = array_map(
                    static fn (array $item): array => [
                        'title' => $item['title'],
                        'subject_name' => $item['subject_name'],
                        'status_label' => 'Materi tersedia',
                        'timestamp' => null,
                    ],
                    $recommendationItems,
                );
            }

            $completedMaterialIds = LearningMaterial::query()
                ->whereIn('class_subject_id', $classSubjectIds)
                ->where('status', 'published');
            $this->emergencyContent->excludeRestricted($completedMaterialIds, 'material', 'learning_materials.id');

            $materialsCompleted = Schema::hasTable('student_material_progress') && $materialsTotal > 0
                ? StudentMaterialProgress::query()
                    ->where('user_id', $student->id)
                    ->where('is_completed', true)
                    ->whereIn(
                        'learning_material_id',
                        $completedMaterialIds->select('id'),
                    )
                    ->count()
                : 0;

            $totalUnits = $materialsTotal + $evaluationsTotal;
            $completedUnits = $materialsCompleted + $evaluationsCompleted;
            $progressPercent = $totalUnits > 0
                ? (int) round(($completedUnits / $totalUnits) * 100)
                : 0;

            $metrics = [
                'subjects_total' => $classData['subjects_total'] ?? $classSubjectIds->count(),
                'materials_total' => $materialsTotal,
                'active_tasks' => $activeTasks,
                'evaluations_total' => $evaluationsTotal,
                'progress_percent' => $progressPercent,
                'materials_completed' => $materialsCompleted,
                'tasks_completed' => $evaluationsCompleted,
                'evaluations_completed' => $evaluationsCompleted,
            ];
        }

        return [
            'student' => [
                'id' => $student->id,
                'name' => $student->name,
                'school_name' => $student->school?->name,
            ],
            'class' => $classData ? [
                'id' => $classData['id'],
                'name' => $classData['name'],
                'grade_level' => $classData['grade_level'],
                'academic_year' => $classData['academic_year'],
                'school_name' => $classData['school']['name'],
                'homeroom_teacher' => $classData['homeroom_teacher'],
                'is_active' => $classData['is_active'],
            ] : null,
            'notifications_count' => $upcomingItems !== [] ? count($upcomingItems) : 0,
            'metrics' => $metrics,
            'upcoming_tasks' => [
                'available' => $classData !== null,
                'items' => $upcomingItems,
            ],
            'recommendations' => [
                'available' => $classData !== null,
                'items' => $recommendationItems,
            ],
            'recent_activities' => [
                'available' => $classData !== null,
                'items' => $activityItems,
            ],
        ];
    }
}
