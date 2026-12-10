<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassMember;
use App\Models\ClassSubject;
use App\Models\Evaluation;
use App\Models\EvaluationAnswer;
use App\Models\LearningMaterial;
use App\Models\StudentMaterialProgress;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;

class MonitoringController extends Controller
{
    public function student(User $student): JsonResponse
    {
        abort_unless($student->hasRole('student'), 404);

        $memberships = ClassMember::query()
            ->with('classroom:id,school_id,name,grade_level,academic_year')
            ->where('user_id', $student->id)
            ->where('member_role', 'student')
            ->where('is_active', true)
            ->whereHas('academicYear', fn ($query) => $query->where('is_current', true)->where('is_active', true))
            ->get();
        $classIds = $memberships->pluck('class_id')->unique()->values();
        $mappingIds = ClassSubject::query()
            ->whereIn('class_id', $classIds)
            ->where('school_id', $student->school_id)
            ->where('is_active', true)
            ->pluck('id');

        $materials = Schema::hasTable('learning_materials')
            ? LearningMaterial::query()
                ->whereIn('class_subject_id', $mappingIds)
                ->where('school_id', $student->school_id)
                ->where('status', 'published')
                ->orderByDesc('published_at')
                ->get(['id', 'title', 'content_type', 'published_at'])
            : collect();
        $progress = Schema::hasTable('student_material_progress') && $materials->isNotEmpty()
            ? StudentMaterialProgress::query()
                ->where('user_id', $student->id)
                ->whereIn('learning_material_id', $materials->modelKeys())
                ->get(['learning_material_id', 'is_completed', 'last_accessed_at'])
                ->keyBy('learning_material_id')
            : collect();

        $evaluations = Schema::hasTable('evaluations')
            ? Evaluation::query()
                ->whereIn('class_subject_id', $mappingIds)
                ->where('school_id', $student->school_id)
                ->where('status', 'published')
                ->with(['attempts' => fn ($query) => $query->where('student_id', $student->id)])
                ->orderByDesc('published_at')
                ->get(['id', 'title', 'class_subject_id', 'published_at'])
            : collect();

        return response()->json([
            'message' => 'Ringkasan monitoring siswa berhasil diambil.',
            'data' => [
                'user' => [
                    'id' => $student->id,
                    'name' => $student->name,
                    'email' => $student->email,
                    'is_active' => $student->is_active,
                    'school' => $student->school()->first(['id', 'name']),
                ],
                'classes' => $memberships->map(fn (ClassMember $membership): array => [
                    'id' => $membership->classroom?->id,
                    'name' => $membership->classroom?->name,
                    'grade_level' => $membership->classroom?->grade_level,
                    'academic_year' => $membership->academic_year,
                ])->values(),
                'learning' => [
                    'materials_total' => $materials->count(),
                    'materials_completed' => $progress->where('is_completed', true)->count(),
                    'last_accessed_at' => $progress->pluck('last_accessed_at')->filter()->max(),
                    'recent_materials' => $materials->take(10)->map(function (LearningMaterial $material) use ($progress): array {
                        $record = $progress->get($material->id);

                        return [
                            'title' => $material->title,
                            'content_type' => $material->content_type,
                            'completed' => (bool) ($record?->is_completed ?? false),
                            'last_accessed_at' => $record?->last_accessed_at,
                        ];
                    })->values(),
                ],
                'evaluations' => [
                    'total' => $evaluations->count(),
                    'attempted' => $evaluations->filter(fn (Evaluation $evaluation) => $evaluation->attempts->isNotEmpty())->count(),
                    'records' => $evaluations->take(10)->map(function (Evaluation $evaluation): array {
                        $attempt = $evaluation->attempts->first();

                        return [
                            'title' => $evaluation->title,
                            'published_at' => $evaluation->published_at,
                            'status' => $attempt?->status ?? 'not_started',
                            'submitted_at' => $attempt?->submitted_at,
                            'result_published' => $attempt?->results_published_at !== null,
                            'score' => $attempt?->results_published_at ? $attempt->answers()->sum('points_awarded') : null,
                        ];
                    })->values(),
                ],
            ],
        ]);
    }

    public function teacher(User $teacher): JsonResponse
    {
        abort_unless($teacher->hasRole('teacher'), 404);

        $classMemberships = ClassMember::query()
            ->with('classroom:id,school_id,name,grade_level,academic_year')
            ->where('user_id', $teacher->id)
            ->where('member_role', 'teacher')
            ->where('is_active', true)
            ->whereHas('academicYear', fn ($query) => $query->where('is_current', true)->where('is_active', true))
            ->get();
        $classIds = $classMemberships->pluck('class_id')->unique();
        $mappings = ClassSubject::query()
            ->whereIn('class_id', $classIds)
            ->where('school_id', $teacher->school_id)
            ->where('is_active', true)
            ->pluck('id');

        $materials = Schema::hasTable('learning_materials')
            ? LearningMaterial::query()
                ->whereIn('class_subject_id', $mappings)
                ->where('school_id', $teacher->school_id)
                ->where('created_by', $teacher->id)
                ->orderByDesc('updated_at')
                ->get(['id', 'title', 'status', 'updated_at'])
            : collect();
        $evaluations = Schema::hasTable('evaluations')
            ? Evaluation::query()
                ->whereIn('class_subject_id', $mappings)
                ->where('school_id', $teacher->school_id)
                ->where('created_by', $teacher->id)
                ->withCount(['attempts as submitted_attempts' => fn ($query) => $query->where('status', 'submitted')])
                ->orderByDesc('updated_at')
                ->get(['id', 'title', 'status', 'updated_at'])
            : collect();
        $evaluationIds = $evaluations->pluck('id')->all();
        $gradedAnswers = Schema::hasTable('evaluation_answers') && $evaluationIds !== []
            ? EvaluationAnswer::query()->whereIn('evaluation_id', $evaluationIds)->where('graded_by', $teacher->id)
            : null;
        $pendingShortAnswers = Schema::hasTable('evaluation_answers') && $evaluationIds !== []
            ? EvaluationAnswer::query()
                ->whereIn('evaluation_id', $evaluationIds)
                ->whereNull('points_awarded')
                ->whereHas('attempt', fn ($query) => $query->where('status', 'submitted'))
                ->whereHas('question', fn ($query) => $query->where('type', 'short_answer'))
            : null;

        return response()->json([
            'message' => 'Ringkasan monitoring guru berhasil diambil.',
            'data' => [
                'user' => [
                    'id' => $teacher->id,
                    'name' => $teacher->name,
                    'email' => $teacher->email,
                    'is_active' => $teacher->is_active,
                    'school' => $teacher->school()->first(['id', 'name']),
                ],
                'classes_count' => $classIds->count(),
                'classes' => $classMemberships->map(fn (ClassMember $membership): array => [
                    'name' => $membership->classroom?->name,
                    'grade_level' => $membership->classroom?->grade_level,
                    'academic_year' => $membership->academic_year,
                ])->values(),
                'materials' => [
                    'total' => $materials->count(),
                    'draft' => $materials->where('status', 'draft')->count(),
                    'published' => $materials->where('status', 'published')->count(),
                    'archived' => $materials->where('status', 'archived')->count(),
                    'recent' => $materials->take(10)->map(fn (LearningMaterial $material): array => [
                        'title' => $material->title,
                        'status' => $material->status,
                        'updated_at' => $material->updated_at,
                    ])->values(),
                ],
                'evaluations' => [
                    'total' => $evaluations->count(),
                    'draft' => $evaluations->where('status', 'draft')->count(),
                    'published' => $evaluations->where('status', 'published')->count(),
                    'submitted_attempts' => $evaluations->sum('submitted_attempts'),
                    'recent' => $evaluations->take(10)->map(fn (Evaluation $evaluation): array => [
                        'title' => $evaluation->title,
                        'status' => $evaluation->status,
                        'submitted_attempts' => $evaluation->submitted_attempts,
                        'updated_at' => $evaluation->updated_at,
                    ])->values(),
                ],
                'grading' => [
                    'graded_answers' => $gradedAnswers?->count() ?? 0,
                    'pending_short_answers' => $pendingShortAnswers?->count() ?? 0,
                ],
            ],
        ]);
    }
}
