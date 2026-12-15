<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\MyClassDataConflict;
use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\Evaluation;
use App\Models\EvaluationAttempt;
use App\Models\LearningMaterial;
use App\Models\StudentMaterialBookmark;
use App\Models\StudentMaterialProgress;
use App\Models\StudentNotificationRead;
use App\Services\EmergencyContentAccess;
use App\Services\EmergencyNotificationFeed;
use App\Services\StudentMyClassData;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;

class StudentEngagementController extends Controller
{
    public function progress(Request $request, StudentMyClassData $myClassData, EmergencyContentAccess $emergencyAccess): JsonResponse
    {
        $student = $request->user();
        if (! app()->runningUnitTests()) {
            $ver = (int) Cache::get("ak:lms:timeline:ver:{$student->id}", 1);
            $cacheKey = "ak:student:progress:v{$ver}:u{$student->id}";
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return ApiResponse::success('Progres belajar berhasil diambil.', $cached);
            }
        }
        try {
            $classData = $myClassData->for($student)['class'];
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        if ($classData === null) {
            return ApiResponse::success('Progres belajar berhasil diambil.', [
                'has_class' => false,
                'summary' => [
                    'materials_total' => 0,
                    'materials_completed' => 0,
                    'evaluations_total' => 0,
                    'evaluations_completed' => 0,
                    'overall_percent' => 0,
                ],
                'subjects' => [],
                'evaluation_results' => [],
                'material_history' => [],
            ]);
        }

        $classSubjects = ClassSubject::query()
            ->where('class_id', $classData['id'])
            ->where('is_active', true)
            ->with('subject:id,name,code')
            ->orderBy('sort_order')
            ->get();

        $classSubjectIds = $classSubjects->pluck('id');

        $materialQuery = LearningMaterial::query();
        $emergencyAccess->excludeRestricted($materialQuery, 'material', 'learning_materials.id');
        $publishedMaterials = Schema::hasTable('learning_materials')
            ? $materialQuery
                ->whereIn('class_subject_id', $classSubjectIds)
                ->where('status', 'published')
                ->get(['id', 'class_subject_id', 'title', 'content_type'])
            : collect();

        $completedMaterialIds = Schema::hasTable('student_material_progress')
            ? StudentMaterialProgress::query()
                ->where('user_id', $student->id)
                ->where('is_completed', true)
                ->whereIn('learning_material_id', $publishedMaterials->pluck('id'))
                ->pluck('learning_material_id')
                ->flip()
            : collect();

        $materialHistory = Schema::hasTable('student_material_progress')
            ? StudentMaterialProgress::query()
                ->where('user_id', $student->id)
                ->whereIn('learning_material_id', $publishedMaterials->pluck('id'))
                ->whereNotNull('last_accessed_at')
                ->with(['material.classSubject.subject:id,name', 'material.classSubject.classroom:id,name'])
                ->orderByDesc('last_accessed_at')
                ->limit(50)
                ->get()
                ->map(static function (StudentMaterialProgress $progress): array {
                    $material = $progress->material;
                    $mapping = $material?->classSubject;

                    return [
                        'material_id' => $material?->id,
                        'title' => $material?->title,
                        'subject_name' => $mapping?->subject?->name,
                        'class_name' => $mapping?->classroom?->name,
                        'last_accessed_at' => $progress->last_accessed_at?->toIso8601String(),
                        'is_completed' => (bool) $progress->is_completed,
                        'completed_at' => $progress->completed_at?->toIso8601String(),
                    ];
                })
                ->values()
                ->all()
            : [];

        $subjects = $classSubjects->map(function (ClassSubject $cs) use ($publishedMaterials, $completedMaterialIds): array {
            $subjectMaterials = $publishedMaterials->where('class_subject_id', $cs->id);
            $total = $subjectMaterials->count();
            $completed = $subjectMaterials->filter(
                static fn (LearningMaterial $m): bool => $completedMaterialIds->has($m->id)
            )->count();

            return [
                'class_subject_id' => $cs->id,
                'subject_id' => $cs->subject_id,
                'name' => $cs->subject?->name ?? 'Mata pelajaran',
                'code' => $cs->subject?->code ?? '',
                'materials_total' => $total,
                'materials_completed' => $completed,
                'percent' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
            ];
        })->values()->all();

        $evaluationQuery = Evaluation::query();
        $emergencyAccess->excludeRestricted($evaluationQuery, 'evaluation', 'evaluations.id');
        $evaluations = Schema::hasTable('evaluations')
            ? $evaluationQuery
                ->whereIn('class_subject_id', $classSubjectIds)
                ->where('status', 'published')
                ->with('classSubject.subject:id,name')
                ->get(['id', 'class_subject_id', 'title'])
            : collect();

        $attempts = Schema::hasTable('evaluation_attempts')
            ? EvaluationAttempt::query()
                ->where('student_id', $student->id)
                ->whereIn('evaluation_id', $evaluations->pluck('id'))
                ->whereNotNull('submitted_at')
                ->orderByDesc('submitted_at')
                ->get()
            : collect();

        $evaluationResults = $attempts->map(function (EvaluationAttempt $attempt) use ($evaluations): array {
            $eval = $evaluations->firstWhere('id', $attempt->evaluation_id);

            return [
                'evaluation_id' => $attempt->evaluation_id,
                'title' => $eval?->title ?? 'Evaluasi',
                'subject_name' => $eval?->classSubject?->subject?->name ?? 'Mata pelajaran',
                'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                'results_published' => $attempt->results_published_at !== null,
            ];
        })->values()->all();

        $materialsTotal = $publishedMaterials->count();
        $materialsCompleted = $completedMaterialIds->count();
        $evaluationsTotal = $evaluations->count();
        $evaluationsCompleted = $attempts->count();
        $totalUnits = $materialsTotal + $evaluationsTotal;
        $completedUnits = $materialsCompleted + $evaluationsCompleted;

        $payload = [
            'has_class' => true,
            'class_name' => $classData['name'],
            'academic_year' => $classData['academic_year'],
            'summary' => [
                'materials_total' => $materialsTotal,
                'materials_completed' => $materialsCompleted,
                'evaluations_total' => $evaluationsTotal,
                'evaluations_completed' => $evaluationsCompleted,
                'overall_percent' => $totalUnits > 0 ? (int) round(($completedUnits / $totalUnits) * 100) : 0,
            ],
            'subjects' => $subjects,
            'evaluation_results' => $evaluationResults,
            'material_history' => $materialHistory,
        ];

        if (! app()->runningUnitTests()) {
            $ver = (int) Cache::get("ak:lms:timeline:ver:{$student->id}", 1);
            Cache::put("ak:student:progress:v{$ver}:u{$student->id}", $payload, now()->addSeconds(45));
        }

        return ApiResponse::success('Progres belajar berhasil diambil.', $payload);
    }

    public function toggleMaterialProgress(Request $request, LearningMaterial $material): JsonResponse
    {
        try {
            Gate::authorize('view', $material);
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        $validated = $request->validate([
            'is_completed' => ['nullable', 'boolean'],
        ]);

        $record = StudentMaterialProgress::query()->firstOrNew([
            'user_id' => $request->user()->id,
            'learning_material_id' => $material->id,
        ]);

        $nextCompleted = array_key_exists('is_completed', $validated) && $validated['is_completed'] !== null
            ? (bool) $validated['is_completed']
            : ! (bool) $record->is_completed;

        $record->is_completed = $nextCompleted;
        $record->completed_at = $nextCompleted ? now() : null;
        $record->last_accessed_at = now();
        $record->save();

        app(\App\Services\StructuredLmsService::class)->invalidateStudentTimelineCache($request->user()->id);

        return ApiResponse::success('Status progres materi diperbarui.', [
            'material_id' => $material->id,
            'is_completed' => $record->is_completed,
            'completed_at' => $record->completed_at?->toIso8601String(),
        ]);
    }

    public function bookmarks(Request $request, StudentMyClassData $myClassData): JsonResponse
    {
        $student = $request->user();
        try {
            $classData = $myClassData->for($student)['class'];
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        if ($classData === null || ! Schema::hasTable('student_material_bookmarks')) {
            return ApiResponse::success('Daftar bookmark berhasil diambil.', ['items' => []]);
        }

        $classSubjectIds = ClassSubject::query()
            ->where('class_id', $classData['id'])
            ->where('is_active', true)
            ->pluck('id');

        $bookmarks = StudentMaterialBookmark::query()
            ->where('user_id', $student->id)
            ->whereHas('material', static function ($query) use ($classSubjectIds): void {
                $query->whereIn('class_subject_id', $classSubjectIds)
                    ->where('status', 'published');
            })
            ->with(['material.classSubject.subject:id,name,code'])
            ->orderByDesc('created_at')
            ->get();

        $items = $bookmarks->map(static function (StudentMaterialBookmark $bookmark): array {
            $material = $bookmark->material;

            return [
                'id' => $material->id,
                'title' => $material->title,
                'description' => $material->description,
                'content_type' => $material->content_type,
                'subject_name' => $material->classSubject?->subject?->name ?? 'Mata pelajaran',
                'bookmarked_at' => $bookmark->created_at?->toIso8601String(),
            ];
        })->values()->all();

        return ApiResponse::success('Daftar bookmark berhasil diambil.', ['items' => $items]);
    }

    public function toggleBookmark(Request $request, LearningMaterial $material): JsonResponse
    {
        try {
            Gate::authorize('view', $material);
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        $existing = StudentMaterialBookmark::query()
            ->where('user_id', $request->user()->id)
            ->where('learning_material_id', $material->id)
            ->first();

        if ($existing !== null) {
            $existing->delete();
            $bookmarked = false;
        } else {
            StudentMaterialBookmark::query()->create([
                'user_id' => $request->user()->id,
                'learning_material_id' => $material->id,
            ]);
            $bookmarked = true;
        }

        return ApiResponse::success('Status bookmark diperbarui.', [
            'material_id' => $material->id,
            'bookmarked' => $bookmarked,
        ]);
    }

    public function profile(Request $request, StudentMyClassData $myClassData): JsonResponse
    {
        $student = $request->user()->loadMissing('school:id,name,is_active');
        try {
            $classData = $myClassData->for($student)['class'];
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return ApiResponse::success('Profil siswa berhasil diambil.', [
            'id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
            'role' => 'student',
            'school_name' => $student->school?->name,
            'class_name' => $classData['name'] ?? null,
            'academic_year' => $classData['academic_year'] ?? null,
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $student = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'current_password' => ['nullable', 'string'],
            'new_password' => ['nullable', 'string', Password::min(8), 'confirmed'],
        ]);

        if (! empty($validated['new_password'])) {
            if (empty($validated['current_password']) || ! Hash::check($validated['current_password'], $student->password)) {
                return ApiResponse::error('Kata sandi saat ini tidak sesuai.', 422, [
                    'current_password' => ['Kata sandi saat ini tidak sesuai.'],
                ]);
            }
            $student->password = Hash::make($validated['new_password']);
        }

        $student->name = trim($validated['name']);
        $student->save();

        return ApiResponse::success('Profil berhasil diperbarui.', [
            'id' => $student->id,
            'name' => $student->name,
            'email' => $student->email,
        ]);
    }

    public function notifications(Request $request, StudentMyClassData $myClassData, EmergencyNotificationFeed $emergencyFeed, EmergencyContentAccess $emergencyAccess): JsonResponse
    {
        $student = $request->user();
        if (! app()->runningUnitTests()) {
            $ver = (int) Cache::get("ak:lms:timeline:ver:{$student->id}", 1);
            $cached = Cache::get("ak:student:notifs:v{$ver}:u{$student->id}");
            if (is_array($cached)) {
                return ApiResponse::success('Notifikasi berhasil diambil.', $cached);
            }
        }
        try {
            $classData = $myClassData->for($student)['class'];
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        if ($classData === null) {
            $emergency = $emergencyFeed->forUser($student->id);

            return ApiResponse::success('Notifikasi berhasil diambil.', ['unread_count' => $emergency->where('is_read', false)->count(), 'items' => $emergency->all()]);
        }

        $classSubjectIds = ClassSubject::query()
            ->where('class_id', $classData['id'])
            ->where('is_active', true)
            ->pluck('id');

        $readKeys = Schema::hasTable('student_notification_reads')
            ? StudentNotificationRead::query()
                ->where('user_id', $student->id)
                ->pluck('notification_key')
                ->flip()
            : collect();

        $items = collect();

        if (Schema::hasTable('learning_materials')) {
            $materials = LearningMaterial::query()
                ->whereIn('class_subject_id', $classSubjectIds)->where('status', 'published')
                ->with('classSubject.subject:id,name')->orderByDesc('published_at')->limit(10);
            $emergencyAccess->excludeRestricted($materials, 'material', 'learning_materials.id');
            $materials->get()
                ->each(function (LearningMaterial $material) use ($items, $readKeys): void {
                    $key = 'material:'.$material->id;
                    $subject = $material->classSubject?->subject?->name ?? 'Mata pelajaran';
                    $items->push([
                        'key' => $key,
                        'category' => 'material',
                        'title' => 'Materi baru: '.$material->title,
                        'message' => 'Tersedia pada mata pelajaran '.$subject.'.',
                        'target_id' => $material->id,
                        'timestamp' => ($material->published_at ?? $material->created_at)?->toIso8601String(),
                        'is_read' => $readKeys->has($key),
                    ]);
                });
        }

        if (Schema::hasTable('evaluations')) {
            $evaluations = Evaluation::query()
                ->whereIn('class_subject_id', $classSubjectIds)
                ->where('status', 'published')
                ->with('classSubject.subject:id,name')
                ->orderByDesc('published_at')
                ->limit(10);
            $emergencyAccess->excludeRestricted($evaluations, 'evaluation', 'evaluations.id');
            $evaluations->get()
                ->each(function (Evaluation $evaluation) use ($items, $readKeys): void {
                    $key = 'evaluation:'.$evaluation->id;
                    $subject = $evaluation->classSubject?->subject?->name ?? 'Mata pelajaran';
                    $items->push([
                        'key' => $key,
                        'category' => 'evaluation',
                        'title' => 'Evaluasi tersedia: '.$evaluation->title,
                        'message' => 'Evaluasi '.$subject.' dapat dibuka melalui menu Evaluasi.',
                        'target_id' => $evaluation->id,
                        'timestamp' => ($evaluation->published_at ?? $evaluation->created_at)?->toIso8601String(),
                        'is_read' => $readKeys->has($key),
                    ]);
                });
        }

        $sorted = $items
            ->concat($emergencyFeed->forUser($student->id))
            ->sortByDesc('timestamp')
            ->take(20)
            ->values();

        $notifPayload = [
            'unread_count' => $sorted->where('is_read', false)->count(),
            'items' => $sorted->all(),
        ];

        if (! app()->runningUnitTests()) {
            $ver = (int) Cache::get("ak:lms:timeline:ver:{$student->id}", 1);
            Cache::put("ak:student:notifs:v{$ver}:u{$student->id}", $notifPayload, now()->addSeconds(45));
        }

        return ApiResponse::success('Notifikasi berhasil diambil.', $notifPayload);
    }

    public function markNotificationsRead(Request $request, EmergencyNotificationFeed $emergencyFeed): JsonResponse
    {
        $validated = $request->validate([
            'keys' => ['required', 'array', 'min:1', 'max:50'],
            'keys.*' => ['required', 'string', 'max:120'],
        ]);

        $now = now();
        $userId = $request->user()->id;

        foreach ($validated['keys'] as $key) {
            if (str_starts_with($key, 'emergency:')) {
                $emergencyFeed->markRead((int) $userId, $key);

                continue;
            }
            StudentNotificationRead::query()->updateOrCreate(
                ['user_id' => $userId, 'notification_key' => $key],
                ['read_at' => $now],
            );
        }

        app(\App\Services\StructuredLmsService::class)->invalidateStudentTimelineCache((int) $userId);

        return ApiResponse::success('Notifikasi ditandai sudah dibaca.', ['marked' => count($validated['keys'])]);
    }
}
