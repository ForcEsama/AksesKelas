<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\AssignmentSubmission;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\ClassSubject;
use App\Models\CurriculumOutcome;
use App\Models\Evaluation;
use App\Models\LearningAssignment;
use App\Models\LearningMaterial;
use App\Models\LearningWeek;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Services\StructuredLmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TeacherStructuredLmsController extends Controller
{
    public function __construct(
        private readonly StructuredLmsService $lms,
    ) {}

    public function semesters(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $semesters = Semester::query()
            ->where('school_id', $teacher->school_id)
            ->with('academicYear')
            ->orderByDesc('is_active')
            ->orderByDesc('start_date')
            ->get();

        $academicYears = AcademicYear::query()
            ->where('school_id', $teacher->school_id)
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'start_date', 'end_date', 'is_current']);

        return response()->json([
            'message' => 'Daftar semester berhasil dimuat.',
            'data' => [
                'semesters' => $semesters->map(fn (Semester $s) => $this->lms->serializeSemester($s))->values(),
                'academic_years' => $academicYears,
            ],
        ]);
    }

    public function storeSemester(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $validated = $request->validate([
            'academic_year_id' => ['required', 'integer'],
            'term_number' => ['required', 'integer', 'in:1,2'],
            'name' => ['required', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'midterm_start_date' => ['nullable', 'date', 'after_or_equal:start_date', 'before_or_equal:end_date'],
            'midterm_end_date' => ['nullable', 'date', 'after_or_equal:midterm_start_date', 'before_or_equal:end_date'],
            'final_exam_start_date' => ['nullable', 'date', 'after_or_equal:start_date', 'before_or_equal:end_date'],
            'final_exam_end_date' => ['nullable', 'date', 'after_or_equal:final_exam_start_date', 'before_or_equal:end_date'],
            'status' => ['nullable', 'string', Rule::in(Semester::STATUSES)],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $academicYear = AcademicYear::query()
            ->where('school_id', $teacher->school_id)
            ->whereKey($validated['academic_year_id'])
            ->firstOrFail();

        $semester = DB::transaction(function () use ($teacher, $academicYear, $validated): Semester {
            $isActive = (bool) ($validated['is_active'] ?? true);
            if ($isActive) {
                Semester::query()
                    ->where('school_id', $teacher->school_id)
                    ->update(['is_active' => false]);
            }

            return Semester::query()->updateOrCreate(
                [
                    'academic_year_id' => $academicYear->id,
                    'term_number' => $validated['term_number'],
                ],
                [
                    'school_id' => $teacher->school_id,
                    'name' => $validated['name'],
                    'start_date' => $validated['start_date'],
                    'end_date' => $validated['end_date'],
                    'midterm_start_date' => $validated['midterm_start_date'] ?? null,
                    'midterm_end_date' => $validated['midterm_end_date'] ?? null,
                    'final_exam_start_date' => $validated['final_exam_start_date'] ?? null,
                    'final_exam_end_date' => $validated['final_exam_end_date'] ?? null,
                    'status' => $validated['status'] ?? 'active',
                    'is_active' => $isActive,
                ],
            );
        });

        $semester->load('academicYear');
        $this->bumpTeacherLmsCache((int) $teacher->id);

        return response()->json([
            'message' => 'Kalender semester berhasil disimpan.',
            'data' => $this->lms->serializeSemester($semester),
        ], 201);
    }

    public function curriculumOutcomes(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $query = CurriculumOutcome::query()
            ->where('school_id', $teacher->school_id)
            ->with('subject:id,name,code')
            ->orderBy('grade_level')
            ->orderBy('atp_order');

        if ($request->filled('subject_id')) {
            $query->where('subject_id', (int) $request->input('subject_id'));
        }
        if ($request->filled('grade_level')) {
            $query->where('grade_level', $request->string('grade_level')->toString());
        }

        return response()->json([
            'message' => 'Daftar Capaian Pembelajaran & ATP berhasil dimuat.',
            'data' => [
                'outcomes' => $query->get(),
                'fase_d_catalog' => $this->lms->kurikulumMerdekaFaseDCatalog(),
            ],
        ]);
    }

    public function storeCurriculumOutcome(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $validated = $request->validate([
            'subject_id' => ['required', 'integer'],
            'grade_level' => ['required', 'string', Rule::in(CurriculumOutcome::GRADE_LEVELS)],
            'cp_code' => ['required', 'string', 'max:40'],
            'cp_description' => ['required', 'string', 'max:2000'],
            'tp_code' => ['required', 'string', 'max:40'],
            'tp_description' => ['required', 'string', 'max:2000'],
            'atp_order' => ['nullable', 'integer', 'min:1', 'max:100'],
            'semester_term' => ['nullable', 'integer', 'in:1,2'],
        ]);

        Subject::query()
            ->where('school_id', $teacher->school_id)
            ->whereKey($validated['subject_id'])
            ->firstOrFail();

        $outcome = CurriculumOutcome::query()->create([
            'school_id' => $teacher->school_id,
            'subject_id' => $validated['subject_id'],
            'fase' => 'D',
            'grade_level' => $validated['grade_level'],
            'cp_code' => $validated['cp_code'],
            'cp_description' => $validated['cp_description'],
            'tp_code' => $validated['tp_code'],
            'tp_description' => $validated['tp_description'],
            'atp_order' => $validated['atp_order'] ?? 1,
            'semester_term' => $validated['semester_term'] ?? null,
            'is_active' => true,
        ]);

        $outcome->load('subject:id,name,code');

        return response()->json([
            'message' => 'Capaian Pembelajaran (CP/TP/ATP) berhasil disimpan.',
            'data' => $outcome,
        ], 201);
    }

    public function weeks(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $semesterFilter = $request->filled('semester_id') ? (int) $request->input('semester_id') : 0;
        $subjectFilter = $request->filled('class_subject_id') ? (int) $request->input('class_subject_id') : 0;
        $cacheKey = $this->teacherLmsCacheKey((int) $teacher->id, "weeks:{$semesterFilter}:{$subjectFilter}");

        $payload = Cache::remember($cacheKey, now()->addSeconds(45), function () use ($teacher, $semesterFilter, $subjectFilter): array {
            $classSubjectIds = $this->teacherClassSubjectIds($teacher);

            $query = LearningWeek::query()
                ->where('school_id', $teacher->school_id)
                ->whereIn('class_subject_id', $classSubjectIds)
                ->with([
                    'semester:id,name,term_number',
                    'classSubject.classroom:id,name,grade_level',
                    'classSubject.subject:id,name,code',
                    'curriculumOutcome:id,cp_code,tp_code,tp_description,grade_level',
                    'materials:id,learning_week_id,title,content_type,status',
                    'assignments:id,learning_week_id,title,assignment_type,due_at,max_score,status',
                    'evaluations:id,learning_week_id,title,assessment_category,opens_at,closes_at,status',
                ])
                ->orderBy('week_number')
                ->orderBy('start_date');

            if ($semesterFilter > 0) {
                $query->where('semester_id', $semesterFilter);
            }
            if ($subjectFilter > 0) {
                $query->where('class_subject_id', $subjectFilter);
            }

            return [
                'weeks' => $query->get()->toArray(),
                'class_subjects' => ClassSubject::query()
                    ->whereIn('id', $classSubjectIds)
                    ->with(['classroom:id,name,grade_level', 'subject:id,name,code'])
                    ->get()
                    ->toArray(),
            ];
        });

        return response()->json([
            'message' => 'Daftar minggu pembelajaran berhasil dimuat.',
            'data' => $payload,
        ]);
    }

    public function storeWeek(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $validated = $request->validate([
            'semester_id' => ['required', 'integer'],
            'class_subject_id' => ['required', 'integer'],
            'curriculum_outcome_id' => ['nullable', 'integer'],
            'week_number' => ['required', 'integer', 'min:1', 'max:52'],
            'title' => ['required', 'string', 'max:180'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'week_type' => ['nullable', 'string', Rule::in(LearningWeek::WEEK_TYPES)],
            'learning_objectives' => ['nullable', 'array', 'max:12'],
            'learning_objectives.*' => ['required', 'string', 'max:300'],
            'activities' => ['nullable', 'array', 'max:12'],
            'activities.*' => ['required', 'string', 'max:300'],
            'status' => ['nullable', 'string', Rule::in(LearningWeek::STATUSES)],
        ]);

        $semester = Semester::query()
            ->where('school_id', $teacher->school_id)
            ->whereKey($validated['semester_id'])
            ->firstOrFail();

        $classSubject = $this->resolveTeacherClassSubject($teacher, (int) $validated['class_subject_id']);

        if (! empty($validated['curriculum_outcome_id'])) {
            CurriculumOutcome::query()
                ->where('school_id', $teacher->school_id)
                ->whereKey($validated['curriculum_outcome_id'])
                ->firstOrFail();
        }

        $week = LearningWeek::query()->create([
            'school_id' => $teacher->school_id,
            'semester_id' => $semester->id,
            'class_subject_id' => $classSubject->id,
            'curriculum_outcome_id' => $validated['curriculum_outcome_id'] ?? null,
            'created_by' => $teacher->id,
            'week_number' => $validated['week_number'],
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'week_type' => $validated['week_type'] ?? 'regular',
            'learning_objectives' => array_values($validated['learning_objectives'] ?? []),
            'activities' => array_values($validated['activities'] ?? []),
            'status' => $validated['status'] ?? 'published',
        ]);

        $week->load(['semester:id,name', 'classSubject.classroom:id,name', 'classSubject.subject:id,name', 'curriculumOutcome']);
        $this->bumpTeacherLmsCache((int) $teacher->id);

        return response()->json([
            'message' => 'Minggu pembelajaran berhasil dibuat.',
            'data' => $week,
        ], 201);
    }

    public function updateWeek(Request $request, LearningWeek $week): JsonResponse
    {
        $teacher = $request->user();
        $this->authorizeWeek($teacher, $week);

        $validated = $request->validate([
            'curriculum_outcome_id' => ['nullable', 'integer'],
            'title' => ['sometimes', 'string', 'max:180'],
            'summary' => ['nullable', 'string', 'max:2000'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date'],
            'week_type' => ['sometimes', 'string', Rule::in(LearningWeek::WEEK_TYPES)],
            'learning_objectives' => ['nullable', 'array', 'max:12'],
            'learning_objectives.*' => ['required', 'string', 'max:300'],
            'activities' => ['nullable', 'array', 'max:12'],
            'activities.*' => ['required', 'string', 'max:300'],
            'status' => ['sometimes', 'string', Rule::in(LearningWeek::STATUSES)],
        ]);

        $week->fill($validated);
        $week->save();

        return response()->json([
            'message' => 'Minggu pembelajaran berhasil diperbarui.',
            'data' => $week->fresh(['curriculumOutcome', 'materials', 'assignments', 'evaluations']),
        ]);
    }

    public function destroyWeek(Request $request, LearningWeek $week): JsonResponse
    {
        $this->authorizeWeek($request->user(), $week);
        $week->delete();

        return response()->json(['message' => 'Minggu pembelajaran berhasil dihapus.']);
    }

    public function attachMaterial(Request $request, LearningWeek $week): JsonResponse
    {
        $teacher = $request->user();
        $this->authorizeWeek($teacher, $week);

        $validated = $request->validate([
            'learning_material_id' => ['required', 'integer'],
        ]);

        $material = LearningMaterial::query()
            ->where('school_id', $teacher->school_id)
            ->where('class_subject_id', $week->class_subject_id)
            ->whereKey($validated['learning_material_id'])
            ->firstOrFail();

        $material->learning_week_id = $week->id;
        $material->save();

        return response()->json([
            'message' => 'Materi berhasil dijadwalkan ke minggu pembelajaran.',
            'data' => $material,
        ]);
    }

    public function attachEvaluation(Request $request, LearningWeek $week): JsonResponse
    {
        $teacher = $request->user();
        $this->authorizeWeek($teacher, $week);

        $validated = $request->validate([
            'evaluation_id' => ['required', 'integer'],
            'assessment_category' => ['nullable', 'string', Rule::in(Evaluation::ASSESSMENT_CATEGORIES)],
        ]);

        $evaluation = Evaluation::query()
            ->where('school_id', $teacher->school_id)
            ->where('class_subject_id', $week->class_subject_id)
            ->whereKey($validated['evaluation_id'])
            ->firstOrFail();

        $evaluation->semester_id = $week->semester_id;
        $evaluation->learning_week_id = $week->id;
        if (! empty($validated['assessment_category'])) {
            $evaluation->assessment_category = $validated['assessment_category'];
        }
        $evaluation->save();

        return response()->json([
            'message' => 'Evaluasi berhasil ditautkan ke minggu pembelajaran.',
            'data' => $evaluation,
        ]);
    }

    public function assignments(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $classSubjectIds = $this->teacherClassSubjectIds($teacher);

        $query = LearningAssignment::query()
            ->where('school_id', $teacher->school_id)
            ->whereIn('class_subject_id', $classSubjectIds)
            ->with([
                'learningWeek:id,week_number,title',
                'classSubject.classroom:id,name',
                'classSubject.subject:id,name,code',
            ])
            ->withCount('submissions')
            ->orderByDesc('due_at')
            ->orderByDesc('id');

        if ($request->filled('semester_id')) {
            $query->where('semester_id', (int) $request->input('semester_id'));
        }
        if ($request->filled('assignment_type')) {
            $query->where('assignment_type', $request->string('assignment_type')->toString());
        }

        return response()->json([
            'message' => 'Daftar tugas, proyek, remedial, dan pengayaan berhasil dimuat.',
            'data' => $query->get(),
        ]);
    }

    public function storeAssignment(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $validated = $request->validate([
            'semester_id' => ['required', 'integer'],
            'class_subject_id' => ['required', 'integer'],
            'learning_week_id' => ['nullable', 'integer'],
            'title' => ['required', 'string', 'max:180'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'assignment_type' => ['required', 'string', Rule::in(LearningAssignment::TYPES)],
            'max_score' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'rubric' => ['nullable', 'array', 'max:10'],
            'rubric.*.criterion' => ['required', 'string', 'max:120'],
            'rubric.*.max_points' => ['required', 'integer', 'min:1', 'max:1000'],
            'rubric.*.description' => ['nullable', 'string', 'max:300'],
            'due_at' => ['nullable', 'date'],
            'allow_late_submission' => ['nullable', 'boolean'],
            'status' => ['nullable', 'string', Rule::in(LearningAssignment::STATUSES)],
        ]);

        $semester = Semester::query()
            ->where('school_id', $teacher->school_id)
            ->whereKey($validated['semester_id'])
            ->firstOrFail();

        $classSubject = $this->resolveTeacherClassSubject($teacher, (int) $validated['class_subject_id']);

        $weekId = null;
        if (! empty($validated['learning_week_id'])) {
            $week = LearningWeek::query()
                ->where('school_id', $teacher->school_id)
                ->where('semester_id', $semester->id)
                ->where('class_subject_id', $classSubject->id)
                ->whereKey($validated['learning_week_id'])
                ->firstOrFail();
            $weekId = $week->id;
        }

        $status = $validated['status'] ?? 'published';
        $assignment = LearningAssignment::query()->create([
            'school_id' => $teacher->school_id,
            'semester_id' => $semester->id,
            'class_subject_id' => $classSubject->id,
            'learning_week_id' => $weekId,
            'created_by' => $teacher->id,
            'title' => $validated['title'],
            'instructions' => $validated['instructions'] ?? null,
            'assignment_type' => $validated['assignment_type'],
            'max_score' => $validated['max_score'] ?? 100,
            'rubric' => $validated['rubric'] ?? [],
            'due_at' => $validated['due_at'] ?? null,
            'allow_late_submission' => (bool) ($validated['allow_late_submission'] ?? true),
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
        ]);

        return response()->json([
            'message' => 'Tugas berhasil dijadwalkan.',
            'data' => $assignment,
        ], 201);
    }

    public function submissions(Request $request, LearningAssignment $assignment): JsonResponse
    {
        $teacher = $request->user();
        $this->authorizeAssignment($teacher, $assignment);

        $submissions = AssignmentSubmission::query()
            ->where('learning_assignment_id', $assignment->id)
            ->with('student:id,name,email')
            ->orderByDesc('submitted_at')
            ->get();

        return response()->json([
            'message' => 'Daftar pengumpulan tugas berhasil dimuat.',
            'data' => [
                'assignment' => $assignment->load(['classSubject.classroom:id,name', 'classSubject.subject:id,name']),
                'submissions' => $submissions,
            ],
        ]);
    }

    public function gradeSubmission(
        Request $request,
        LearningAssignment $assignment,
        AssignmentSubmission $submission,
    ): JsonResponse {
        $teacher = $request->user();
        $this->authorizeAssignment($teacher, $assignment);

        if ($submission->learning_assignment_id !== $assignment->id) {
            abort(404);
        }

        $validated = $request->validate([
            'score' => ['nullable', 'numeric', 'min:0', 'max:'.$assignment->max_score],
            'rubric_scores' => ['nullable', 'array'],
            'rubric_scores.*.criterion' => ['required', 'string', 'max:120'],
            'rubric_scores.*.points' => ['required', 'numeric', 'min:0', 'max:1000'],
            'teacher_feedback' => ['nullable', 'string', 'max:3000'],
            'status' => ['nullable', 'string', Rule::in(['graded', 'returned'])],
        ]);

        $rubricScores = $validated['rubric_scores'] ?? null;
        $computedScore = $validated['score'] ?? null;

        if ($computedScore === null && is_array($rubricScores) && count($rubricScores) > 0) {
            $computedScore = min(
                (float) $assignment->max_score,
                array_reduce($rubricScores, fn (float $carry, array $item) => $carry + (float) $item['points'], 0.0),
            );
        }

        if ($computedScore === null) {
            return response()->json([
                'message' => 'Masukkan nilai atau skor rubrik terlebih dahulu.',
            ], 422);
        }

        $submission->score = round((float) $computedScore, 2);
        $submission->rubric_scores = $rubricScores ?? $submission->rubric_scores;
        $submission->teacher_feedback = $validated['teacher_feedback'] ?? null;
        $submission->status = $validated['status'] ?? 'graded';
        $submission->graded_by = $teacher->id;
        $submission->graded_at = now();
        $submission->save();
        $this->bumpTeacherLmsCache((int) $teacher->id);

        return response()->json([
            'message' => 'Penilaian dan umpan balik berhasil disimpan.',
            'data' => $submission->fresh('student:id,name,email'),
        ]);
    }

    public function semesterReport(Request $request): JsonResponse
    {
        $teacher = $request->user();
        $semesterId = $request->filled('semester_id') ? (int) $request->input('semester_id') : null;
        $semester = $this->lms->resolveActiveSemester($teacher->school_id, null, $semesterId);

        if (! $semester) {
            return response()->json([
                'message' => 'Belum ada semester aktif.',
                'data' => ['semester' => null, 'classes' => []],
            ]);
        }

        $classId = $request->filled('class_id') ? (int) $request->input('class_id') : null;
        $cacheKey = $this->teacherLmsCacheKey((int) $teacher->id, 'report:'.$semester->id.':'.($classId ?? 0));
        $report = Cache::remember(
            $cacheKey,
            now()->addSeconds(45),
            fn (): array => $this->lms->buildTeacherSemesterReport($teacher, $semester, $classId),
        );

        return response()->json([
            'message' => 'Laporan progres semester berhasil dimuat.',
            'data' => $report,
        ]);
    }

    public function finalizeStudentCompletion(Request $request, Semester $semester, User $student): JsonResponse
    {
        $teacher = $request->user();
        if ($semester->school_id !== $teacher->school_id || $student->school_id !== $teacher->school_id) {
            abort(403);
        }

        $validated = $request->validate([
            'class_id' => ['required', 'integer'],
            'completion_status' => ['required', 'string', Rule::in(['in_progress', 'completed', 'needs_remedial'])],
            'teacher_summary' => ['nullable', 'string', 'max:3000'],
        ]);

        $teachesClass = ClassMember::query()
            ->where('class_id', $validated['class_id'])
            ->where('user_id', $teacher->id)
            ->where('member_role', 'teacher')
            ->where('is_active', true)
            ->exists();

        if (! $teachesClass) {
            abort(403, 'Anda tidak ditugaskan pada kelas ini.');
        }

        $classroom = ClassRoom::query()
            ->where('school_id', $teacher->school_id)
            ->whereKey($validated['class_id'])
            ->firstOrFail();

        $studentInClass = ClassMember::query()
            ->where('class_id', $classroom->id)
            ->where('user_id', $student->id)
            ->where('member_role', 'student')
            ->where('is_active', true)
            ->exists();

        if (! $studentInClass) {
            return response()->json(['message' => 'Siswa tidak terdaftar aktif di kelas tersebut.'], 422);
        }

        $completion = $this->lms->finalizeStudentSemesterCompletion(
            $teacher,
            $semester,
            $classroom,
            $student,
            $validated['completion_status'],
            $validated['teacher_summary'] ?? null,
        );
        $this->bumpTeacherLmsCache((int) $teacher->id);

        return response()->json([
            'message' => 'Ringkasan penyelesaian semester siswa berhasil disimpan.',
            'data' => $completion,
        ]);
    }

    /**
     * @return array<int, int>
     */
    private function teacherClassSubjectIds(User $teacher): array
    {
        $classIds = ClassMember::query()
            ->where('user_id', $teacher->id)
            ->where('member_role', 'teacher')
            ->where('is_active', true)
            ->pluck('class_id');

        return ClassSubject::query()
            ->where('school_id', $teacher->school_id)
            ->whereIn('class_id', $classIds)
            ->where('is_active', true)
            ->pluck('id')
            ->all();
    }

    private function resolveTeacherClassSubject(User $teacher, int $classSubjectId): ClassSubject
    {
        $allowed = $this->teacherClassSubjectIds($teacher);
        if (! in_array($classSubjectId, $allowed, true)) {
            abort(403, 'Anda tidak memiliki akses ke mata pelajaran kelas ini.');
        }

        return ClassSubject::query()
            ->where('school_id', $teacher->school_id)
            ->whereKey($classSubjectId)
            ->firstOrFail();
    }

    private function authorizeWeek(User $teacher, LearningWeek $week): void
    {
        if ($week->school_id !== $teacher->school_id) {
            abort(403);
        }
        $this->resolveTeacherClassSubject($teacher, (int) $week->class_subject_id);
    }

    private function authorizeAssignment(User $teacher, LearningAssignment $assignment): void
    {
        if ($assignment->school_id !== $teacher->school_id) {
            abort(403);
        }
        $this->resolveTeacherClassSubject($teacher, (int) $assignment->class_subject_id);
    }

    private function teacherLmsCacheKey(int $teacherId, string $suffix): string
    {
        $ver = (int) Cache::get("ak:teacher:lms:ver:{$teacherId}", 1);

        return "ak:teacher:lms:v{$ver}:{$teacherId}:{$suffix}";
    }

    private function bumpTeacherLmsCache(int $teacherId): void
    {
        $key = "ak:teacher:lms:ver:{$teacherId}";
        $next = ((int) Cache::get($key, 1)) + 1;
        Cache::put($key, $next, now()->addDays(7));
    }
}
