<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClassSubject;
use App\Models\Evaluation;
use App\Models\EvaluationAttempt;
use App\Models\LearningMaterial;
use App\Models\StudentMaterialProgress;
use App\Models\StudentNotificationRead;
use App\Models\User;
use App\Services\EmergencyNotificationFeed;
use App\Services\TeacherDashboardData;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class TeacherEngagementController extends Controller
{
    public function studentProgress(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $classes = $this->assignedClasses($teacher);

        $validated = $request->validate([
            'class_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $requestedClassId = isset($validated['class_id']) ? (int) $validated['class_id'] : null;
        if ($requestedClassId !== null && ! $classes->contains('id', $requestedClassId)) {
            return ApiResponse::error('Kelas tidak ditemukan atau bukan tanggung jawab Anda.', 404);
        }

        $targetClassIds = $requestedClassId !== null
            ? collect([$requestedClassId])
            : $classes->pluck('id');

        if ($targetClassIds->isEmpty()) {
            return ApiResponse::success('Perkembangan siswa berhasil diambil.', [
                'classes' => [],
                'selected_class_id' => $requestedClassId,
                'summary' => [
                    'students_total' => 0,
                    'materials_published_total' => 0,
                    'evaluations_published_total' => 0,
                    'average_material_percent' => 0,
                    'average_evaluation_score' => null,
                ],
                'students' => [],
            ]);
        }

        $classSubjects = ClassSubject::query()
            ->whereIn('class_id', $targetClassIds)
            ->where('is_active', true)
            ->get(['id', 'class_id']);

        $subjectIdsByClass = $classSubjects->groupBy('class_id')
            ->map(static fn (Collection $rows): Collection => $rows->pluck('id'));
        $allClassSubjectIds = $classSubjects->pluck('id');

        $publishedMaterials = Schema::hasTable('learning_materials') && $allClassSubjectIds->isNotEmpty()
            ? LearningMaterial::query()
                ->whereIn('class_subject_id', $allClassSubjectIds)
                ->where('status', 'published')
                ->get(['id', 'class_subject_id'])
            : collect();

        $publishedEvaluations = Schema::hasTable('evaluations') && $allClassSubjectIds->isNotEmpty()
            ? Evaluation::query()
                ->whereIn('class_subject_id', $allClassSubjectIds)
                ->where('status', 'published')
                ->get(['id', 'class_subject_id'])
            : collect();

        $school = $teacher->school;
        $year = $school?->currentAcademicYear;

        $memberRows = DB::table('class_members as memberships')
            ->join('users', 'users.id', '=', 'memberships.user_id')
            ->join('classes', 'classes.id', '=', 'memberships.class_id')
            ->whereIn('memberships.class_id', $targetClassIds)
            ->where('memberships.member_role', 'student')
            ->where('memberships.is_active', true)
            ->where('memberships.school_id', $school->id)
            ->where('memberships.academic_year_id', $year->id)
            ->where('memberships.academic_year', $year->name)
            ->where('users.is_active', true)
            ->where('users.school_id', $school->id)
            ->orderBy('classes.name')
            ->orderBy('users.name')
            ->get([
                'users.id as user_id',
                'users.name',
                'users.email',
                'classes.id as class_id',
                'classes.name as class_name',
            ]);

        $studentIds = $memberRows->pluck('user_id')->unique()->values();
        $materialIds = $publishedMaterials->pluck('id');
        $evaluationIds = $publishedEvaluations->pluck('id');

        $progressByStudent = Schema::hasTable('student_material_progress') && $studentIds->isNotEmpty() && $materialIds->isNotEmpty()
            ? StudentMaterialProgress::query()
                ->whereIn('user_id', $studentIds)
                ->whereIn('learning_material_id', $materialIds)
                ->get(['user_id', 'learning_material_id', 'is_completed', 'completed_at', 'last_accessed_at'])
                ->groupBy('user_id')
            : collect();

        $attemptsByStudent = Schema::hasTable('evaluation_attempts') && $studentIds->isNotEmpty() && $evaluationIds->isNotEmpty()
            ? EvaluationAttempt::query()
                ->whereIn('student_id', $studentIds)
                ->whereIn('evaluation_id', $evaluationIds)
                ->whereNotNull('submitted_at')
                ->withSum('answers as computed_score', 'points_awarded')
                ->get(['id', 'student_id', 'evaluation_id', 'submitted_at'])
                ->groupBy('student_id')
            : collect();

        $students = $memberRows->map(function (object $member) use (
            $subjectIdsByClass,
            $publishedMaterials,
            $publishedEvaluations,
            $progressByStudent,
            $attemptsByStudent
        ): array {
            $classSubjectIds = $subjectIdsByClass->get($member->class_id, collect());

            $classMaterialIds = $publishedMaterials
                ->whereIn('class_subject_id', $classSubjectIds)
                ->pluck('id')
                ->flip();

            $classEvaluationIds = $publishedEvaluations
                ->whereIn('class_subject_id', $classSubjectIds)
                ->pluck('id')
                ->flip();

            $studentProgress = $progressByStudent->get($member->user_id, collect())
                ->filter(static fn (StudentMaterialProgress $row): bool => $classMaterialIds->has($row->learning_material_id));

            $materialsTotal = $classMaterialIds->count();
            $materialsCompleted = $studentProgress->where('is_completed', true)->count();
            $materialPercent = $materialsTotal > 0 ? (int) round(($materialsCompleted / $materialsTotal) * 100) : 0;

            $studentAttempts = $attemptsByStudent->get($member->user_id, collect())
                ->filter(static fn (EvaluationAttempt $row): bool => $classEvaluationIds->has($row->evaluation_id));

            $evaluationsTotal = $classEvaluationIds->count();
            $evaluationsCompleted = $studentAttempts->pluck('evaluation_id')->unique()->count();

            $scoredAttempts = $studentAttempts->whereNotNull('computed_score');
            $averageScore = $scoredAttempts->isNotEmpty()
                ? round((float) $scoredAttempts->avg('computed_score'), 1)
                : null;

            $lastMaterialAt = $studentProgress->max('last_accessed_at') ?? $studentProgress->max('completed_at');
            $lastAttemptAt = $studentAttempts->max('submitted_at');
            $lastActivityAt = collect([$lastMaterialAt, $lastAttemptAt])->filter()->max();

            return [
                'user_id' => (int) $member->user_id,
                'name' => $member->name,
                'email' => $member->email,
                'class_id' => (int) $member->class_id,
                'class_name' => $member->class_name,
                'materials_completed' => $materialsCompleted,
                'materials_total' => $materialsTotal,
                'material_percent' => $materialPercent,
                'evaluations_completed' => $evaluationsCompleted,
                'evaluations_total' => $evaluationsTotal,
                'average_score' => $averageScore,
                'last_activity_at' => $lastActivityAt?->toIso8601String(),
            ];
        })->values();

        $avgMaterialPercent = $students->isNotEmpty()
            ? (int) round((float) $students->avg('material_percent'))
            : 0;

        $allScores = $students->pluck('average_score')->filter(static fn ($score): bool => $score !== null);
        $avgEvaluationScore = $allScores->isNotEmpty()
            ? round((float) $allScores->avg(), 1)
            : null;

        return ApiResponse::success('Perkembangan siswa berhasil diambil.', [
            'classes' => $classes->values()->all(),
            'selected_class_id' => $requestedClassId,
            'summary' => [
                'students_total' => $students->count(),
                'materials_published_total' => $publishedMaterials->count(),
                'evaluations_published_total' => $publishedEvaluations->count(),
                'average_material_percent' => $avgMaterialPercent,
                'average_evaluation_score' => $avgEvaluationScore,
            ],
            'students' => $students->all(),
        ]);
    }

    public function notifications(Request $request, EmergencyNotificationFeed $emergencyFeed): JsonResponse
    {
        $teacher = $request->user();
        $classes = $this->assignedClasses($teacher);
        $classIds = $classes->pluck('id');

        if ($classIds->isEmpty()) {
            $emergency = $emergencyFeed->forUser($teacher->id);

            return ApiResponse::success('Notifikasi guru berhasil diambil.', [
                'unread_count' => $emergency->where('is_read', false)->count(),
                'items' => $emergency->all(),
            ]);
        }

        $classSubjectIds = ClassSubject::query()
            ->whereIn('class_id', $classIds)
            ->where('is_active', true)
            ->pluck('id');

        $readKeys = Schema::hasTable('student_notification_reads')
            ? StudentNotificationRead::query()
                ->where('user_id', $teacher->id)
                ->pluck('notification_key')
                ->flip()
            : collect();

        $items = collect();

        if (Schema::hasTable('evaluation_attempts') && Schema::hasTable('evaluations') && $classSubjectIds->isNotEmpty()) {
            EvaluationAttempt::query()
                ->whereHas('evaluation', static function ($query) use ($classSubjectIds): void {
                    $query->whereIn('class_subject_id', $classSubjectIds);
                })
                ->whereNotNull('submitted_at')
                ->with(['student:id,name', 'evaluation:id,title,class_subject_id', 'evaluation.classSubject.classroom:id,name'])
                ->orderByDesc('submitted_at')
                ->limit(15)
                ->get()
                ->each(function (EvaluationAttempt $attempt) use ($items, $readKeys): void {
                    $key = 'teacher-submission:'.$attempt->id;
                    $studentName = $attempt->student?->name ?? 'Siswa';
                    $evalTitle = $attempt->evaluation?->title ?? 'Evaluasi';
                    $className = $attempt->evaluation?->classSubject?->classroom?->name ?? 'Kelas';
                    $needsGrading = $attempt->final_score === null;

                    $items->push([
                        'key' => $key,
                        'category' => 'submission',
                        'title' => $studentName.' mengumpulkan '.$evalTitle,
                        'message' => $needsGrading
                            ? 'Menunggu pemeriksaan/penilaian di '.$className.'.'
                            : 'Sudah dinilai pada '.$className.'.',
                        'action_url' => route('teacher.evaluations.grading.submission', [
                            'evaluation' => $attempt->evaluation_id,
                            'attempt' => $attempt->id,
                        ]),
                        'action_label' => $needsGrading ? 'Periksa jawaban' : 'Lihat jawaban',
                        'timestamp' => $attempt->submitted_at?->toIso8601String(),
                        'is_read' => $readKeys->has($key),
                    ]);
                });
        }

        if (Schema::hasTable('learning_materials') && $classSubjectIds->isNotEmpty()) {
            LearningMaterial::query()
                ->whereIn('class_subject_id', $classSubjectIds)
                ->where('status', 'published')
                ->with(['classSubject.classroom:id,name', 'classSubject.subject:id,name'])
                ->orderByDesc('published_at')
                ->limit(10)
                ->get()
                ->each(function (LearningMaterial $material) use ($items, $readKeys): void {
                    $key = 'teacher-material:'.$material->id;
                    $className = $material->classSubject?->classroom?->name ?? 'Kelas';
                    $subjectName = $material->classSubject?->subject?->name ?? 'Mata pelajaran';

                    $items->push([
                        'key' => $key,
                        'category' => 'material',
                        'title' => 'Materi terbit: '.$material->title,
                        'message' => $subjectName.' · '.$className,
                        'action_url' => route('teacher.materials', ['classId' => $material->classSubject?->class_id ?? 0]),
                        'action_label' => 'Buka materi',
                        'timestamp' => ($material->published_at ?? $material->created_at)?->toIso8601String(),
                        'is_read' => $readKeys->has($key),
                    ]);
                });
        }

        $sorted = $items
            ->concat($emergencyFeed->forUser($teacher->id))
            ->sortByDesc('timestamp')
            ->take(25)
            ->values();

        return ApiResponse::success('Notifikasi guru berhasil diambil.', [
            'unread_count' => $sorted->where('is_read', false)->count(),
            'items' => $sorted->all(),
        ]);
    }

    public function markNotificationsRead(Request $request, EmergencyNotificationFeed $emergencyFeed): JsonResponse
    {
        $validated = $request->validate([
            'keys' => ['required', 'array', 'min:1', 'max:50'],
            'keys.*' => ['required', 'string', 'max:120'],
        ]);

        if (! Schema::hasTable('student_notification_reads')) {
            return ApiResponse::success('Notifikasi ditandai sudah dibaca.', ['marked' => 0]);
        }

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

        return ApiResponse::success('Notifikasi ditandai sudah dibaca.', ['marked' => count($validated['keys'])]);
    }

    public function profile(Request $request, TeacherDashboardData $dashboardData): JsonResponse
    {
        $teacher = $request->user()->loadMissing('school:id,name');
        $summary = $dashboardData->for($teacher);
        $classes = $this->assignedClasses($teacher);

        return ApiResponse::success('Profil guru berhasil diambil.', [
            'name' => $teacher->name,
            'email' => $teacher->email,
            'role' => 'Guru',
            'school_name' => $teacher->school?->name,
            'academic_year' => $summary['academic_year']['name'] ?? null,
            'classes_taught' => $summary['classes_taught'],
            'students_in_classes' => $summary['students_in_classes'],
            'assigned_classes' => $classes->values()->all(),
        ]);
    }

    public function updatePassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', Password::min(8), 'confirmed'],
        ], [
            'current_password.required' => 'Kata sandi saat ini wajib diisi.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $user = $request->user();
        if (! Hash::check($validated['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => ['Kata sandi saat ini tidak sesuai.'],
            ]);
        }

        $user->password = Hash::make($validated['password']);
        $user->save();

        return ApiResponse::success('Kata sandi berhasil diperbarui.');
    }

    /**
     * Resolve active classes assigned to the authenticated teacher in the current active academic year.
     */
    private function assignedClasses(User $teacher): Collection
    {
        $school = $teacher->school;
        $year = $school?->currentAcademicYear;

        if (! ($school?->is_active && $year?->is_active)) {
            return collect();
        }

        return DB::table('class_members as assignments')
            ->join('classes', 'classes.id', '=', 'assignments.class_id')
            ->where('assignments.user_id', $teacher->id)
            ->where('assignments.member_role', 'teacher')
            ->where('assignments.is_active', true)
            ->where('assignments.school_id', $school->id)
            ->where('assignments.academic_year_id', $year->id)
            ->where('assignments.academic_year', $year->name)
            ->where('classes.is_active', true)
            ->where('classes.school_id', $school->id)
            ->where('classes.academic_year_id', $year->id)
            ->where('classes.academic_year', $year->name)
            ->orderBy('classes.name')
            ->get([
                'classes.id',
                'classes.name',
                'classes.grade_level',
                'classes.academic_year',
            ])
            ->map(static fn (object $row): array => [
                'id' => (int) $row->id,
                'name' => $row->name,
                'grade_level' => $row->grade_level,
                'academic_year' => $row->academic_year,
            ]);
    }
}
