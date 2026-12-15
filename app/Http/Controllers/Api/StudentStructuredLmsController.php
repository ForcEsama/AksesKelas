<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AssignmentSubmission;
use App\Models\ClassSubject;
use App\Models\Evaluation;
use App\Models\LearningAssignment;
use App\Models\LearningMaterial;
use App\Models\LearningWeek;
use App\Models\StudentMaterialProgress;
use App\Models\StudentObjectiveCompletion;
use App\Models\Subject;
use App\Services\StructuredLmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class StudentStructuredLmsController extends Controller
{
    public function __construct(
        private readonly StructuredLmsService $lms,
    ) {}

    public function timeline(Request $request): JsonResponse
    {
        $student = $request->user();
        $semesterId = $request->filled('semester_id') ? (int) $request->input('semester_id') : null;
        $subjectId = $request->filled('subject_id') ? (int) $request->input('subject_id') : null;
        $statusFilter = $request->filled('status') ? $request->string('status')->toString() : null;

        $data = $this->lms->buildStudentTimeline($student, $semesterId, $subjectId, $statusFilter);

        return response()->json([
            'message' => 'Timeline pembelajaran berhasil dimuat.',
            'data' => $data,
        ]);
    }

    public function toggleObjective(Request $request, LearningWeek $week, int $index): JsonResponse
    {
        $student = $request->user();
        $classroom = $this->lms->activeStudentClass($student);

        if (! $classroom || $week->school_id !== $student->school_id || $week->status !== 'published') {
            abort(403);
        }

        $belongsToClass = ClassSubject::query()
            ->where('id', $week->class_subject_id)
            ->where('class_id', $classroom->id)
            ->where('is_active', true)
            ->exists();

        if (! $belongsToClass) {
            abort(403);
        }

        if ($lockReason = $this->resolveWeekLockReason($student, $week)) {
            return response()->json(['message' => $lockReason], 423);
        }

        $objectives = is_array($week->learning_objectives) ? array_values($week->learning_objectives) : [];
        if ($index < 0 || $index >= count($objectives)) {
            return response()->json(['message' => 'Tujuan pembelajaran tidak ditemukan.'], 404);
        }

        $existing = StudentObjectiveCompletion::query()
            ->where('student_id', $student->id)
            ->where('learning_week_id', $week->id)
            ->where('objective_index', $index)
            ->first();

        if ($existing) {
            $existing->delete();
            $completed = false;
        } else {
            StudentObjectiveCompletion::query()->create([
                'school_id' => $student->school_id,
                'student_id' => $student->id,
                'learning_week_id' => $week->id,
                'objective_index' => $index,
                'completed_at' => now(),
            ]);
            $completed = true;
        }

        $this->lms->invalidateStudentTimelineCache($student->id);

        return response()->json([
            'message' => $completed ? 'Tujuan pembelajaran ditandai selesai.' : 'Status tujuan pembelajaran diperbarui.',
            'data' => [
                'learning_week_id' => $week->id,
                'objective_index' => $index,
                'completed' => $completed,
            ],
        ]);
    }

    public function submitAssignment(Request $request, LearningAssignment $assignment): JsonResponse
    {
        $student = $request->user();
        $classroom = $this->lms->activeStudentClass($student);

        if (! $classroom || $assignment->school_id !== $student->school_id || $assignment->status !== 'published') {
            abort(403);
        }

        $belongsToClass = ClassSubject::query()
            ->where('id', $assignment->class_subject_id)
            ->where('class_id', $classroom->id)
            ->where('is_active', true)
            ->exists();

        if (! $belongsToClass) {
            abort(403);
        }

        if ($assignment->learning_week_id) {
            $week = LearningWeek::find($assignment->learning_week_id);
            if ($week && ($lockReason = $this->resolveWeekLockReason($student, $week))) {
                return response()->json(['message' => $lockReason], 423);
            }
        }

        $now = now();
        $isLate = $assignment->due_at !== null && $now->gt($assignment->due_at);
        if ($isLate && ! $assignment->allow_late_submission) {
            return response()->json([
                'message' => 'Batas waktu pengumpulan tugas ini telah berakhir.',
            ], 422);
        }

        $validated = $request->validate([
            'submission_text' => ['nullable', 'string', 'max:10000'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:pdf,doc,docx,jpg,jpeg,png,webp,zip'],
        ]);

        if (empty(trim((string) ($validated['submission_text'] ?? ''))) && ! $request->hasFile('attachment')) {
            return response()->json([
                'message' => 'Tuliskan jawaban atau unggah berkas pengumpulan terlebih dahulu.',
            ], 422);
        }

        $attachmentPath = null;
        $attachmentName = null;
        if ($request->hasFile('attachment')) {
            $file = $request->file('attachment');
            $attachmentPath = $file->store("assignment-submissions/{$student->school_id}/{$assignment->id}", 'local');
            $attachmentName = $file->getClientOriginalName();
        }

        $existing = AssignmentSubmission::query()
            ->where('learning_assignment_id', $assignment->id)
            ->where('student_id', $student->id)
            ->first();

        $submission = AssignmentSubmission::query()->updateOrCreate(
            [
                'learning_assignment_id' => $assignment->id,
                'student_id' => $student->id,
            ],
            [
                'school_id' => $student->school_id,
                'submission_text' => $validated['submission_text'] ?? $existing?->submission_text,
                'attachment_path' => $attachmentPath ?? $existing?->attachment_path,
                'attachment_name' => $attachmentName ?? $existing?->attachment_name,
                'submitted_at' => $now,
                'is_late' => $isLate,
                'status' => 'submitted',
            ],
        );

        $this->lms->invalidateStudentTimelineCache($student->id);

        return response()->json([
            'message' => $isLate
                ? 'Tugas berhasil dikumpulkan (tercatat melewati tenggat).'
                : 'Tugas berhasil dikumpulkan.',
            'data' => $submission,
        ], 201);
    }

    public function semesterSummary(Request $request): JsonResponse
    {
        $student = $request->user();
        $semesterId = $request->filled('semester_id') ? (int) $request->input('semester_id') : null;
        $timeline = $this->lms->buildStudentTimeline($student, $semesterId);

        return response()->json([
            'message' => 'Ringkasan semester berhasil dimuat.',
            'data' => [
                'has_class' => $timeline['has_class'],
                'class' => $timeline['class'],
                'semester' => $timeline['semester'],
                'subject_progress' => $timeline['subject_progress'],
                'semester_summary' => $timeline['semester_summary'],
                'outstanding_tasks' => $timeline['outstanding_tasks'],
                'next_activity' => $timeline['next_activity'],
            ],
        ]);
    }

    public function subjects(Request $request): JsonResponse
    {
        $student = $request->user();
        $semesterId = $request->filled('semester_id') ? (int) $request->input('semester_id') : null;
        if (! app()->runningUnitTests()) {
            $ver = (int) Cache::get("ak:lms:timeline:ver:{$student->id}", 1);
            $cacheKey = "ak:lms:subjects:v{$ver}:u{$student->id}:sem" . ($semesterId ?? 'active');
            $cached = Cache::get($cacheKey);
            if (is_array($cached)) {
                return response()->json(['message' => 'Daftar mata pelajaran berhasil dimuat.', 'data' => $cached]);
            }
        }
        $timeline = $this->lms->buildStudentTimeline($student, $semesterId);

        if (! $timeline['has_class']) {
            return response()->json([
                'message' => 'Daftar mata pelajaran berhasil dimuat.',
                'data' => [
                    'has_class' => false,
                    'class' => null,
                    'semester' => null,
                    'subjects' => [],
                ],
            ]);
        }

        $classroom = $this->lms->activeStudentClass($student);
        $classSubjects = ClassSubject::query()
            ->where('class_id', $classroom->id)
            ->where('is_active', true)
            ->with('subject')
            ->orderBy('sort_order')
            ->get();

        $progressBySubject = collect($timeline['subject_progress'] ?? [])->keyBy('subject_id');
        $weeksBySubject = collect($timeline['weeks'] ?? [])->groupBy(fn (array $w) => $w['subject']['id'] ?? 0);

        $materialCounts = LearningMaterial::query()
            ->where('school_id', $student->school_id)
            ->whereIn('class_subject_id', $classSubjects->pluck('id'))
            ->where('status', 'published')
            ->selectRaw('class_subject_id, COUNT(*) as total')
            ->groupBy('class_subject_id')
            ->pluck('total', 'class_subject_id');

        $evaluationCounts = Evaluation::query()
            ->where('school_id', $student->school_id)
            ->whereIn('class_subject_id', $classSubjects->pluck('id'))
            ->where('status', 'published')
            ->selectRaw('class_subject_id, COUNT(*) as total')
            ->groupBy('class_subject_id')
            ->pluck('total', 'class_subject_id');

        $subjectsPayload = $classSubjects->map(function (ClassSubject $cs) use ($progressBySubject, $weeksBySubject, $materialCounts, $evaluationCounts) {
            $subject = $cs->subject;
            $sid = $subject?->id;
            $prog = $progressBySubject->get($sid, []);
            $subjectWeeks = $weeksBySubject->get($sid, collect())->values();
            $nextWeek = $subjectWeeks->firstWhere('timeline_status', 'ongoing')
                ?? $subjectWeeks->firstWhere('timeline_status', 'overdue')
                ?? $subjectWeeks->firstWhere('timeline_status', 'upcoming')
                ?? $subjectWeeks->first();

            $hasUts = $subjectWeeks->contains(fn (array $w) => $w['week_type'] === 'uts_pts' || collect($w['evaluations'])->contains('assessment_category', 'uts_pts'));
            $hasUas = $subjectWeeks->contains(fn (array $w) => $w['week_type'] === 'uas_pas' || collect($w['evaluations'])->contains('assessment_category', 'uas_pas'));

            return [
                'id' => $sid,
                'class_subject_id' => $cs->id,
                'name' => $subject?->name ?? 'Mata Pelajaran',
                'code' => $subject?->code,
                'description' => $subject?->description,
                'meetings_total' => $subjectWeeks->count(),
                'meetings_completed' => (int) ($prog['weeks_completed'] ?? 0),
                'materials_total' => max((int) ($prog['materials_total'] ?? 0), (int) ($materialCounts[$cs->id] ?? 0)),
                'materials_completed' => (int) ($prog['materials_completed'] ?? 0),
                'assignments_total' => (int) ($prog['assignments_total'] ?? 0),
                'evaluations_total' => max((int) ($prog['evaluations_total'] ?? 0), (int) ($evaluationCounts[$cs->id] ?? 0)),
                'progress_percent' => (int) ($prog['progress_percent'] ?? 0),
                'average_score' => $prog['average_score'] ?? null,
                'has_uts' => $hasUts,
                'has_uas' => $hasUas,
                'next_meeting' => $nextWeek ? [
                    'id' => $nextWeek['id'],
                    'week_number' => $nextWeek['week_number'],
                    'title' => $nextWeek['title'],
                    'timeline_status' => $nextWeek['timeline_status'],
                ] : null,
            ];
        })->values()->all();

        $payload = [
            'has_class' => true,
            'class' => $timeline['class'],
            'semester' => $timeline['semester'],
            'semesters' => $timeline['semesters'],
            'subjects' => $subjectsPayload,
        ];

        if (! app()->runningUnitTests()) {
            $ver = (int) Cache::get("ak:lms:timeline:ver:{$student->id}", 1);
            Cache::put("ak:lms:subjects:v{$ver}:u{$student->id}:sem" . ($semesterId ?? 'active'), $payload, now()->addSeconds(45));
        }

        return response()->json([
            'message' => 'Daftar mata pelajaran berhasil dimuat.',
            'data' => $payload,
        ]);
    }

    public function subjectDetail(Request $request, Subject $subject): JsonResponse
    {
        $student = $request->user();
        $classroom = $this->lms->activeStudentClass($student);

        if (! $classroom || $subject->school_id !== $student->school_id) {
            abort(403);
        }

        $classSubject = ClassSubject::query()
            ->where('class_id', $classroom->id)
            ->where('subject_id', $subject->id)
            ->where('is_active', true)
            ->first();

        if (! $classSubject) {
            abort(404, 'Mata pelajaran tidak ditemukan pada kelas aktif Anda.');
        }

        $semesterId = $request->filled('semester_id') ? (int) $request->input('semester_id') : null;
        if (! app()->runningUnitTests()) {
            $ver = (int) Cache::get("ak:lms:timeline:ver:{$student->id}", 1);
            $detailKey = "ak:lms:subdetail:v{$ver}:u{$student->id}:sub{$subject->id}:sem" . ($semesterId ?? 'active');
            $cached = Cache::get($detailKey);
            if (is_array($cached)) {
                return response()->json(['message' => 'Detail mata pelajaran dan pertemuan berhasil dimuat.', 'data' => $cached]);
            }
        }
        $timeline = $this->lms->buildStudentTimeline($student, $semesterId, $subject->id);
        $subjectProgress = collect($timeline['subject_progress'] ?? [])->firstWhere('subject_id', $subject->id);

        // Also surface any published materials not yet assigned to a learning week so existing content remains accessible.
        $hasLearningWeekCol = Schema::hasColumn('learning_materials', 'learning_week_id');
        $unscheduledMaterials = LearningMaterial::query()
            ->where('school_id', $student->school_id)
            ->where('class_subject_id', $classSubject->id)
            ->when($hasLearningWeekCol, fn ($q) => $q->whereNull('learning_week_id'))
            ->where('status', 'published')
            ->orderBy('id')
            ->get(['id', 'title', 'description', 'content_type', 'published_at']);

        $hasEvalWeekCol = Schema::hasColumn('evaluations', 'learning_week_id');
        $unscheduledEvaluations = Evaluation::query()
            ->where('school_id', $student->school_id)
            ->where('class_subject_id', $classSubject->id)
            ->when($hasEvalWeekCol, fn ($q) => $q->whereNull('learning_week_id'))
            ->where('status', 'published')
            ->orderBy('opens_at')
            ->get(['id', 'title', 'opens_at', 'closes_at']);

        $completedUnscheduledIds = StudentMaterialProgress::query()
            ->where('user_id', $student->id)
            ->whereIn('learning_material_id', $unscheduledMaterials->pluck('id'))
            ->where('is_completed', true)
            ->pluck('learning_material_id')
            ->flip();

        $unscheduledPayload = $unscheduledMaterials->map(fn (LearningMaterial $m) => [
            'id' => $m->id,
            'title' => $m->title,
            'description' => $m->description,
            'content_type' => $m->content_type,
            'published_at' => $m->published_at?->toIso8601String(),
            'is_completed' => $completedUnscheduledIds->has($m->id),
        ])->values()->all();

        $detailPayload = [
            'class' => $timeline['class'],
            'semester' => $timeline['semester'],
            'semesters' => $timeline['semesters'],
            'subject' => [
                'id' => $subject->id,
                'class_subject_id' => $classSubject->id,
                'name' => $subject->name,
                'code' => $subject->code,
                'description' => $subject->description,
            ],
            'progress' => $subjectProgress ?? [
                'weeks_completed' => 0,
                'weeks_total' => 0,
                'materials_completed' => $completedUnscheduledIds->count(),
                'materials_total' => $unscheduledMaterials->count(),
                'assignments_completed' => 0,
                'assignments_total' => 0,
                'evaluations_completed' => 0,
                'evaluations_total' => 0,
                'progress_percent' => 0,
                'average_score' => null,
            ],
            'meetings' => $timeline['weeks'] ?? [],
            'unscheduled_materials' => $unscheduledPayload,
            'unscheduled_evaluations' => $unscheduledEvaluations->map(fn (Evaluation $ev) => [
                'id' => $ev->id,
                'title' => $ev->title,
                'opens_at' => $ev->opens_at?->toIso8601String(),
                'closes_at' => $ev->closes_at?->toIso8601String(),
            ])->values()->all(),
        ];

        if (! app()->runningUnitTests()) {
            $ver = (int) Cache::get("ak:lms:timeline:ver:{$student->id}", 1);
            Cache::put("ak:lms:subdetail:v{$ver}:u{$student->id}:sub{$subject->id}:sem" . ($semesterId ?? 'active'), $detailPayload, now()->addSeconds(45));
        }

        return response()->json([
            'message' => 'Detail mata pelajaran dan pertemuan berhasil dimuat.',
            'data' => $detailPayload,
        ]);
    }

    private function resolveWeekLockReason(\App\Models\User $student, LearningWeek $week): ?string
    {
        $subjectId = $week->classSubject?->subject_id;
        $timeline = $this->lms->buildStudentTimeline($student, $week->semester_id, $subjectId);
        $entry = collect($timeline['weeks'] ?? [])->firstWhere('id', $week->id);

        if ($entry && ! empty($entry['is_locked'])) {
            return (string) ($entry['lock_reason'] ?? 'Pertemuan ini masih terkunci.');
        }

        return null;
    }
}
