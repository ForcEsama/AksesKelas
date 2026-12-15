<?php

namespace App\Services;

use App\Models\AssignmentSubmission;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\ClassSubject;
use App\Models\Evaluation;
use App\Models\EvaluationAttempt;
use App\Models\LearningAssignment;
use App\Models\LearningMaterial;
use App\Models\LearningWeek;
use App\Models\Semester;
use App\Models\StudentMaterialProgress;
use App\Models\StudentObjectiveCompletion;
use App\Models\StudentSemesterCompletion;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Core domain service for AksesKelas structured school LMS:
 * configurable semesters, Kurikulum Merdeka Fase D CP/TP/ATP, weekly learning timelines,
 * homework/project grading, class progress reports, and semester completion summaries.
 */
class StructuredLmsService
{
    /**
     * Official SMP/MTs Kurikulum Merdeka Fase D (Grades VII-IX) CP -> TP/ATP reference catalog.
     * Teachers remain free to edit, reorder, or create custom outcomes and assessment formats.
     *
     * @return array<int, array<string, mixed>>
     */
    public function kurikulumMerdekaFaseDCatalog(): array
    {
        return [
            [
                'subject_keyword' => 'matematika',
                'fase' => 'D',
                'grade_level' => 'VII',
                'cp_code' => 'CP-MTK-D-01',
                'cp_description' => 'Peserta didik dapat membaca, menulis, membandingkan, dan mengoperasikan bilangan bulat, rasional, dan desimal dalam pemecahan masalah kontekstual.',
                'tp_code' => 'TP-MTK-7.1',
                'tp_description' => 'Menyelesaikan operasi hitung bilangan bulat dan pecahan pada masalah kehidupan sehari-hari.',
                'atp_order' => 1,
                'semester_term' => 1,
            ],
            [
                'subject_keyword' => 'ipa',
                'fase' => 'D',
                'grade_level' => 'VII',
                'cp_code' => 'CP-IPA-D-01',
                'cp_description' => 'Peserta didik mampu melakukan pengukuran besaran fisis, mengklasifikasikan makhluk hidup dan benda, serta menerapkan metode ilmiah.',
                'tp_code' => 'TP-IPA-7.1',
                'tp_description' => 'Melakukan pengukuran panjang, massa, dan waktu menggunakan alat ukur baku serta melaporkan hasil pengamatan.',
                'atp_order' => 1,
                'semester_term' => 1,
            ],
            [
                'subject_keyword' => 'bahasa indonesia',
                'fase' => 'D',
                'grade_level' => 'VII',
                'cp_code' => 'CP-BIN-D-01',
                'cp_description' => 'Peserta didik mampu menganalisis dan memaknai informasi berupa gagasan, pikiran, perasaan, dan pandangan dari teks deskripsi, narasi, dan eksposisi.',
                'tp_code' => 'TP-BIN-7.1',
                'tp_description' => 'Mengidentifikasi struktur dan unsur kebahasaan teks deskripsi serta menyusun teks deskripsi secara runtut.',
                'atp_order' => 1,
                'semester_term' => 1,
            ],
            [
                'subject_keyword' => 'bahasa inggris',
                'fase' => 'D',
                'grade_level' => 'VII',
                'cp_code' => 'CP-BIG-D-01',
                'cp_description' => 'Peserta didik menggunakan bahasa Inggris untuk berinteraksi dan saling bertukar ide, pengalaman, serta minat dalam konteks kehidupan sehari-hari.',
                'tp_code' => 'TP-BIG-7.1',
                'tp_description' => 'Memperkenalkan diri, menyapa, dan mendeskripsikan rutinitas harian secara lisan dan tulisan sederhana.',
                'atp_order' => 1,
                'semester_term' => 1,
            ],
            [
                'subject_keyword' => 'ips',
                'fase' => 'D',
                'grade_level' => 'VII',
                'cp_code' => 'CP-IPS-D-01',
                'cp_description' => 'Peserta didik memahami keberagaman kondisi geografis Indonesia, konektivitas antarruang, serta interaksi sosial dalam masyarakat.',
                'tp_code' => 'TP-IPS-7.1',
                'tp_description' => 'Menjelaskan pengaruh letak geografis terhadap aktivitas ekonomi dan kehidupan sosial masyarakat setempat.',
                'atp_order' => 1,
                'semester_term' => 1,
            ],
            [
                'subject_keyword' => 'informatika',
                'fase' => 'D',
                'grade_level' => 'VII',
                'cp_code' => 'CP-INF-D-01',
                'cp_description' => 'Peserta didik mampu menerapkan berpikir komputasional untuk menghasilkan beberapa solusi persoalan dengan data diskrit bervolume kecil.',
                'tp_code' => 'TP-INF-7.1',
                'tp_description' => 'Menerapkan dekomposisi, pengenalan pola, abstraksi, dan algoritma pada persoalan sehari-hari.',
                'atp_order' => 1,
                'semester_term' => 1,
            ],
            [
                'subject_keyword' => 'pancasila',
                'fase' => 'D',
                'grade_level' => 'VII',
                'cp_code' => 'CP-PP-D-01',
                'cp_description' => 'Peserta didik memahami sejarah kelahiran Pancasila, norma dalam kehidupan bermasyarakat, serta hak dan kewajiban sebagai warga negara.',
                'tp_code' => 'TP-PP-7.1',
                'tp_description' => 'Menunjukkan perilaku sesuai nilai Pancasila dan norma yang berlaku di lingkungan sekolah dan masyarakat.',
                'atp_order' => 1,
                'semester_term' => 1,
            ],
        ];
    }

    public function resolveActiveSemester(int $schoolId, ?int $academicYearId = null, ?int $semesterId = null): ?Semester
    {
        if ($semesterId !== null) {
            return Semester::query()
                ->where('school_id', $schoolId)
                ->whereKey($semesterId)
                ->with('academicYear')
                ->first();
        }

        $query = Semester::query()
            ->where('school_id', $schoolId)
            ->with('academicYear');

        if ($academicYearId !== null) {
            $query->where('academic_year_id', $academicYearId);
        }

        return (clone $query)->where('is_active', true)->orderByDesc('start_date')->first()
            ?? $query->orderByDesc('start_date')->first();
    }

    public function activeStudentClass(User $student): ?ClassRoom
    {
        $membership = ClassMember::query()
            ->where('user_id', $student->id)
            ->where('member_role', 'student')
            ->where('is_active', true)
            ->with(['classroom.academicYear'])
            ->latest('id')
            ->first();

        return $membership?->classroom;
    }

    /**
     * Build the complete weekly learning timeline, progress breakdown, outstanding tasks,
     * next learning activity, and semester summary for a student.
     *
     * @return array<string, mixed>
     */
    public function invalidateStudentTimelineCache(int $studentId): void
    {
        $verKey = "ak:lms:timeline:ver:{$studentId}";
        Cache::put($verKey, ((int) Cache::get($verKey, 1)) + 1, now()->addHours(12));
    }

    public function buildStudentTimeline(
        User $student,
        ?int $semesterId = null,
        ?int $subjectId = null,
        ?string $statusFilter = null,
        ?CarbonImmutable $now = null,
    ): array {
        if ($now !== null || app()->runningUnitTests()) {
            return $this->computeStudentTimeline($student, $semesterId, $subjectId, $statusFilter, $now);
        }

        $ver = (int) Cache::get("ak:lms:timeline:ver:{$student->id}", 1);
        $cacheKey = sprintf(
            'ak:lms:timeline:v%d:s%d:u%d:sem%s:sub%s:st%s',
            $ver,
            (int) $student->school_id,
            $student->id,
            $semesterId ?? 'active',
            $subjectId ?? 'all',
            $statusFilter ?? 'all',
        );

        return Cache::remember(
            $cacheKey,
            now()->addSeconds(45),
            fn () => $this->computeStudentTimeline($student, $semesterId, $subjectId, $statusFilter, null),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function computeStudentTimeline(
        User $student,
        ?int $semesterId = null,
        ?int $subjectId = null,
        ?string $statusFilter = null,
        ?CarbonImmutable $now = null,
    ): array {
        $now ??= CarbonImmutable::now();
        $today = $now->startOfDay();
        $classroom = $this->activeStudentClass($student);

        if (! $classroom) {
            return [
                'has_class' => false,
                'class' => null,
                'semester' => null,
                'semesters' => [],
                'subjects' => [],
                'weeks' => [],
                'outstanding_tasks' => [],
                'next_activity' => null,
                'subject_progress' => [],
                'semester_summary' => null,
            ];
        }

        if (! Schema::hasTable('semesters') || ! Schema::hasTable('learning_weeks')) {
            return [
                'has_class' => true,
                'class' => [
                    'id' => $classroom->id,
                    'name' => $classroom->name,
                    'grade_level' => $classroom->grade_level,
                    'academic_year' => $classroom->academicYear?->name ?? $classroom->academic_year,
                ],
                'semester' => null,
                'semesters' => [],
                'subjects' => ClassSubject::query()
                    ->where('class_id', $classroom->id)
                    ->where('is_active', true)
                    ->with('subject')
                    ->orderBy('sort_order')
                    ->get()
                    ->map(fn (ClassSubject $cs) => [
                        'id' => $cs->subject?->id,
                        'class_subject_id' => $cs->id,
                        'name' => $cs->subject?->name ?? 'Mata Pelajaran',
                        'code' => $cs->subject?->code,
                    ])->values()->all(),
                'weeks' => [],
                'outstanding_tasks' => [],
                'next_activity' => null,
                'subject_progress' => [],
                'semester_summary' => null,
            ];
        }

        $semesters = Semester::query()
            ->where('school_id', $student->school_id)
            ->where('academic_year_id', $classroom->academic_year_id)
            ->orderBy('term_number')
            ->get();

        $semester = $this->resolveActiveSemester($student->school_id, $classroom->academic_year_id, $semesterId);

        $classSubjects = ClassSubject::query()
            ->where('class_id', $classroom->id)
            ->where('is_active', true)
            ->with('subject')
            ->orderBy('sort_order')
            ->get();

        if (! $semester) {
            return [
                'has_class' => true,
                'class' => [
                    'id' => $classroom->id,
                    'name' => $classroom->name,
                    'grade_level' => $classroom->grade_level,
                    'academic_year' => $classroom->academicYear?->name ?? $classroom->academic_year,
                ],
                'semester' => null,
                'semesters' => [],
                'subjects' => $classSubjects->map(fn (ClassSubject $cs) => [
                    'id' => $cs->subject?->id,
                    'class_subject_id' => $cs->id,
                    'name' => $cs->subject?->name ?? 'Mata Pelajaran',
                    'code' => $cs->subject?->code,
                ])->values()->all(),
                'weeks' => [],
                'outstanding_tasks' => [],
                'next_activity' => null,
                'subject_progress' => [],
                'semester_summary' => null,
            ];
        }

        $classSubjectIds = $classSubjects->pluck('id')->all();

        $weeksQuery = LearningWeek::query()
            ->where('school_id', $student->school_id)
            ->where('semester_id', $semester->id)
            ->whereIn('class_subject_id', $classSubjectIds)
            ->where('status', 'published')
            ->with([
                'classSubject.subject:id,name,code,description',
                'learningUnit:id,unit_number,title,description',
                'curriculumOutcome:id,cp_code,tp_code,tp_description',
                'materials' => fn ($q) => $q
                    ->select(['id', 'class_subject_id', 'learning_week_id', 'title', 'description', 'content_type', 'published_at'])
                    ->where('status', 'published')
                    ->orderBy('id'),
                'assignments' => fn ($q) => $q->where('status', 'published')->orderBy('due_at'),
                'evaluations' => fn ($q) => $q
                    ->select(['id', 'class_subject_id', 'semester_id', 'learning_week_id', 'title', 'assessment_category', 'opens_at', 'closes_at', 'status'])
                    ->where('status', 'published')
                    ->orderBy('opens_at'),
            ])
            ->orderBy('week_number')
            ->orderBy('start_date');

        if ($subjectId !== null) {
            $matchingCsIds = $classSubjects
                ->where('subject_id', $subjectId)
                ->pluck('id')
                ->all();
            $weeksQuery->whereIn('class_subject_id', $matchingCsIds);
        }

        $weeks = $weeksQuery->get();

        $materialIds = $weeks->flatMap(fn (LearningWeek $w) => $w->materials->pluck('id'))->unique()->values()->all();
        $completedMaterialIds = empty($materialIds)
            ? collect()
            : StudentMaterialProgress::query()
                ->where('user_id', $student->id)
                ->whereIn('learning_material_id', $materialIds)
                ->where('is_completed', true)
                ->pluck('learning_material_id')
                ->flip();

        $weekIds = $weeks->pluck('id')->all();
        $objectiveCompletionMap = empty($weekIds)
            ? collect()
            : StudentObjectiveCompletion::query()
                ->where('student_id', $student->id)
                ->whereIn('learning_week_id', $weekIds)
                ->get(['learning_week_id', 'objective_index'])
                ->groupBy('learning_week_id')
                ->map(fn (Collection $items) => $items->pluck('objective_index')->flip());

        $assignmentIds = $weeks->flatMap(fn (LearningWeek $w) => $w->assignments->pluck('id'))->unique()->values()->all();
        $submissionsByAssignment = empty($assignmentIds)
            ? collect()
            : AssignmentSubmission::query()
                ->where('student_id', $student->id)
                ->whereIn('learning_assignment_id', $assignmentIds)
                ->get()
                ->keyBy('learning_assignment_id');

        $evaluationIds = $weeks->flatMap(fn (LearningWeek $w) => $w->evaluations->pluck('id'))->unique()->values()->all();
        $attemptsByEvaluation = empty($evaluationIds)
            ? collect()
            : EvaluationAttempt::query()
                ->where('student_id', $student->id)
                ->whereIn('evaluation_id', $evaluationIds)
                ->orderByDesc('id')
                ->get()
                ->unique('evaluation_id')
                ->keyBy('evaluation_id');

        $timelineWeeks = [];
        $outstandingTasks = [];
        $subjectBuckets = [];
        $previousCompletedBySubject = [];
        $previousWeekNumberBySubject = [];
        $totalObjectives = 0;
        $completedObjectives = 0;
        $totalMaterials = 0;
        $completedMaterials = 0;
        $totalAssignments = 0;
        $completedAssignments = 0;
        $totalEvaluations = 0;
        $completedEvaluations = 0;
        $gradedScores = [];

        foreach ($weeks as $week) {
            $subject = $week->classSubject?->subject;
            $subjectKey = $subject?->id ?? 0;
            if (! isset($subjectBuckets[$subjectKey])) {
                $subjectBuckets[$subjectKey] = [
                    'subject_id' => $subject?->id,
                    'subject_name' => $subject?->name ?? 'Mata Pelajaran',
                    'subject_code' => $subject?->code,
                    'weeks_total' => 0,
                    'weeks_completed' => 0,
                    'materials_total' => 0,
                    'materials_completed' => 0,
                    'assignments_total' => 0,
                    'assignments_completed' => 0,
                    'evaluations_total' => 0,
                    'evaluations_completed' => 0,
                    'scores' => [],
                ];
            }

            $rawObjectives = is_array($week->learning_objectives) ? array_values($week->learning_objectives) : [];
            $completedObjSet = $objectiveCompletionMap->get($week->id, collect());
            $objectivesData = [];
            $weekObjDone = 0;
            foreach ($rawObjectives as $idx => $text) {
                $done = $completedObjSet->has($idx);
                if ($done) {
                    $weekObjDone++;
                }
                $objectivesData[] = [
                    'index' => $idx,
                    'text' => is_string($text) ? $text : (string) ($text['text'] ?? ''),
                    'completed' => $done,
                ];
            }
            $totalObjectives += count($objectivesData);
            $completedObjectives += $weekObjDone;

            $weekMaterials = [];
            $weekMatDone = 0;
            foreach ($week->materials as $material) {
                $done = $completedMaterialIds->has($material->id);
                if ($done) {
                    $weekMatDone++;
                }
                $weekMaterials[] = [
                    'id' => $material->id,
                    'title' => $material->title,
                    'content_type' => $material->content_type,
                    'is_completed' => $done,
                ];
            }
            $totalMaterials += count($weekMaterials);
            $completedMaterials += $weekMatDone;

            $weekAssignments = [];
            $weekAssignDone = 0;
            $hasOverdueItem = false;
            foreach ($week->assignments as $assignment) {
                $submission = $submissionsByAssignment->get($assignment->id);
                $isSubmitted = $submission !== null && $submission->submitted_at !== null;
                $isOverdue = ! $isSubmitted && $assignment->due_at !== null && $assignment->due_at->lt($now);
                if ($isSubmitted) {
                    $weekAssignDone++;
                }
                if ($isOverdue) {
                    $hasOverdueItem = true;
                }
                if ($submission !== null && $submission->score !== null && $assignment->max_score > 0) {
                    $normalized = round(($submission->score / $assignment->max_score) * 100, 2);
                    $gradedScores[] = $normalized;
                    $subjectBuckets[$subjectKey]['scores'][] = $normalized;
                }

                $assignmentPayload = [
                    'id' => $assignment->id,
                    'title' => $assignment->title,
                    'instructions' => $assignment->instructions,
                    'assignment_type' => $assignment->assignment_type,
                    'max_score' => $assignment->max_score,
                    'rubric' => $assignment->rubric ?? [],
                    'due_at' => $assignment->due_at?->toIso8601String(),
                    'allow_late_submission' => $assignment->allow_late_submission,
                    'is_overdue' => $isOverdue,
                    'submission' => $submission ? [
                        'id' => $submission->id,
                        'status' => $submission->status,
                        'submission_text' => $submission->submission_text,
                        'attachment_name' => $submission->attachment_name,
                        'submitted_at' => $submission->submitted_at?->toIso8601String(),
                        'is_late' => $submission->is_late,
                        'score' => $submission->score,
                        'rubric_scores' => $submission->rubric_scores ?? [],
                        'teacher_feedback' => $submission->teacher_feedback,
                        'graded_at' => $submission->graded_at?->toIso8601String(),
                    ] : null,
                ];
                $weekAssignments[] = $assignmentPayload;

                if (! $isSubmitted) {
                    $outstandingTasks[] = [
                        'kind' => 'assignment',
                        'id' => $assignment->id,
                        'title' => $assignment->title,
                        'type' => $assignment->assignment_type,
                        'subject_name' => $subject?->name ?? 'Mata Pelajaran',
                        'week_number' => $week->week_number,
                        'due_at' => $assignment->due_at?->toIso8601String(),
                        'is_overdue' => $isOverdue,
                    ];
                }
            }
            $totalAssignments += count($weekAssignments);
            $completedAssignments += $weekAssignDone;

            $weekEvaluations = [];
            $weekEvalDone = 0;
            foreach ($week->evaluations as $evaluation) {
                $attempt = $attemptsByEvaluation->get($evaluation->id);
                $isSubmitted = $attempt !== null && in_array($attempt->status, ['submitted', 'graded', 'published'], true);
                $isOverdue = ! $isSubmitted && $evaluation->closes_at !== null && $evaluation->closes_at->lt($now);
                if ($isSubmitted) {
                    $weekEvalDone++;
                }
                if ($isOverdue) {
                    $hasOverdueItem = true;
                }
                if ($attempt !== null && $attempt->final_score !== null && $attempt->max_score > 0 && $attempt->results_published_at !== null) {
                    $normalized = round(($attempt->final_score / $attempt->max_score) * 100, 2);
                    $gradedScores[] = $normalized;
                    $subjectBuckets[$subjectKey]['scores'][] = $normalized;
                }

                $weekEvaluations[] = [
                    'id' => $evaluation->id,
                    'title' => $evaluation->title,
                    'assessment_category' => $evaluation->assessment_category ?? 'quiz',
                    'opens_at' => $evaluation->opens_at?->toIso8601String(),
                    'closes_at' => $evaluation->closes_at?->toIso8601String(),
                    'is_overdue' => $isOverdue,
                    'attempt' => $attempt ? [
                        'id' => $attempt->id,
                        'status' => $attempt->status,
                        'submitted_at' => $attempt->submitted_at?->toIso8601String(),
                        'score' => $attempt->results_published_at ? $attempt->final_score : null,
                        'max_score' => $attempt->max_score,
                        'results_published' => $attempt->results_published_at !== null,
                    ] : null,
                ];

                if (! $isSubmitted) {
                    $outstandingTasks[] = [
                        'kind' => 'evaluation',
                        'id' => $evaluation->id,
                        'title' => $evaluation->title,
                        'type' => $evaluation->assessment_category ?? 'quiz',
                        'subject_name' => $subject?->name ?? 'Mata Pelajaran',
                        'week_number' => $week->week_number,
                        'due_at' => $evaluation->closes_at?->toIso8601String(),
                        'is_overdue' => $isOverdue,
                    ];
                }
            }
            $totalEvaluations += count($weekEvaluations);
            $completedEvaluations += $weekEvalDone;

            $trackableTotal = count($objectivesData) + count($weekMaterials) + count($weekAssignments) + count($weekEvaluations);
            $trackableDone = $weekObjDone + $weekMatDone + $weekAssignDone + $weekEvalDone;
            $weekPercent = $trackableTotal > 0 ? (int) round(($trackableDone / $trackableTotal) * 100) : 0;

            $startDate = CarbonImmutable::parse($week->start_date)->startOfDay();
            $endDate = CarbonImmutable::parse($week->end_date)->endOfDay();

            if ($trackableTotal > 0 && $trackableDone === $trackableTotal) {
                $timelineStatus = 'completed';
            } elseif ($hasOverdueItem || ($endDate->lt($today) && $trackableTotal > 0 && $trackableDone < $trackableTotal)) {
                $timelineStatus = 'overdue';
            } elseif ($startDate->gt($today)) {
                $timelineStatus = 'upcoming';
            } elseif ($endDate->lt($today)) {
                $timelineStatus = 'completed';
            } else {
                $timelineStatus = 'ongoing';
            }

            $subjectBuckets[$subjectKey]['weeks_total']++;
            if ($timelineStatus === 'completed') {
                $subjectBuckets[$subjectKey]['weeks_completed']++;
            }
            $subjectBuckets[$subjectKey]['materials_total'] += count($weekMaterials);
            $subjectBuckets[$subjectKey]['materials_completed'] += $weekMatDone;
            $subjectBuckets[$subjectKey]['assignments_total'] += count($weekAssignments);
            $subjectBuckets[$subjectKey]['assignments_completed'] += $weekAssignDone;
            $subjectBuckets[$subjectKey]['evaluations_total'] += count($weekEvaluations);
            $subjectBuckets[$subjectKey]['evaluations_completed'] += $weekEvalDone;

            $hasPreviousWeek = array_key_exists($subjectKey, $previousCompletedBySubject);
            $prevCompleted = $hasPreviousWeek ? $previousCompletedBySubject[$subjectKey] : true;
            $prevWeekNum = $previousWeekNumberBySubject[$subjectKey] ?? null;

            $isLocked = $hasPreviousWeek && ! $prevCompleted && $timelineStatus !== 'completed';
            $lockReason = $isLocked && $prevWeekNum !== null
                ? 'Selesaikan Pertemuan '.str_pad((string) $prevWeekNum, 2, '0', STR_PAD_LEFT).' terlebih dahulu untuk membuka materi dan tugas pada pertemuan ini.'
                : null;

            $previousCompletedBySubject[$subjectKey] = ($timelineStatus === 'completed');
            $previousWeekNumberBySubject[$subjectKey] = $week->week_number;

            $weekEntry = [
                'id' => $week->id,
                'week_number' => $week->week_number,
                'title' => $week->title,
                'summary' => $week->summary,
                'week_type' => $week->week_type,
                'start_date' => $week->start_date->toDateString(),
                'end_date' => $week->end_date->toDateString(),
                'timeline_status' => $timelineStatus,
                'is_locked' => $isLocked,
                'lock_reason' => $lockReason,
                'unlock_after_week_number' => $isLocked ? $prevWeekNum : null,
                'progress_percent' => $weekPercent,
                'subject' => [
                    'id' => $subject?->id,
                    'class_subject_id' => $week->class_subject_id,
                    'name' => $subject?->name ?? 'Mata Pelajaran',
                    'code' => $subject?->code,
                ],
                'learning_unit' => $week->learningUnit ? [
                    'id' => $week->learningUnit->id,
                    'unit_number' => $week->learningUnit->unit_number,
                    'title' => $week->learningUnit->title,
                    'description' => $week->learningUnit->description,
                ] : null,
                'curriculum_outcome' => $week->curriculumOutcome ? [
                    'id' => $week->curriculumOutcome->id,
                    'fase' => $week->curriculumOutcome->fase,
                    'grade_level' => $week->curriculumOutcome->grade_level,
                    'cp_code' => $week->curriculumOutcome->cp_code,
                    'cp_description' => $week->curriculumOutcome->cp_description,
                    'tp_code' => $week->curriculumOutcome->tp_code,
                    'tp_description' => $week->curriculumOutcome->tp_description,
                    'atp_order' => $week->curriculumOutcome->atp_order,
                ] : null,
                'objectives' => $objectivesData,
                'activities' => is_array($week->activities) ? array_values($week->activities) : [],
                'materials' => $weekMaterials,
                'assignments' => $weekAssignments,
                'evaluations' => $weekEvaluations,
            ];

            if ($statusFilter === null || $statusFilter === '' || $statusFilter === 'all' || $timelineStatus === $statusFilter) {
                $timelineWeeks[] = $weekEntry;
            }
        }

        $weeksTotal = $weeks->count();
        $weeksCompleted = collect($subjectBuckets)->sum('weeks_completed');
        $grandTotal = $totalObjectives + $totalMaterials + $totalAssignments + $totalEvaluations;
        $grandDone = $completedObjectives + $completedMaterials + $completedAssignments + $completedEvaluations;
        $overallPercent = $grandTotal > 0 ? (int) round(($grandDone / $grandTotal) * 100) : 0;
        $averageScore = count($gradedScores) > 0 ? round(array_sum($gradedScores) / count($gradedScores), 2) : null;

        $savedCompletion = StudentSemesterCompletion::query()
            ->where('semester_id', $semester->id)
            ->where('student_id', $student->id)
            ->first();

        $nextActivity = $this->resolveNextActivity($timelineWeeks, $outstandingTasks);

        $subjectProgress = collect($subjectBuckets)->map(function (array $bucket) {
            $total = $bucket['materials_total'] + $bucket['assignments_total'] + $bucket['evaluations_total'];
            $done = $bucket['materials_completed'] + $bucket['assignments_completed'] + $bucket['evaluations_completed'];
            $avg = count($bucket['scores']) > 0 ? round(array_sum($bucket['scores']) / count($bucket['scores']), 2) : null;

            return [
                'subject_id' => $bucket['subject_id'],
                'subject_name' => $bucket['subject_name'],
                'subject_code' => $bucket['subject_code'],
                'weeks_completed' => $bucket['weeks_completed'],
                'weeks_total' => $bucket['weeks_total'],
                'materials_completed' => $bucket['materials_completed'],
                'materials_total' => $bucket['materials_total'],
                'assignments_completed' => $bucket['assignments_completed'],
                'assignments_total' => $bucket['assignments_total'],
                'evaluations_completed' => $bucket['evaluations_completed'],
                'evaluations_total' => $bucket['evaluations_total'],
                'progress_percent' => $total > 0 ? (int) round(($done / $total) * 100) : ($bucket['weeks_total'] > 0 ? (int) round(($bucket['weeks_completed'] / $bucket['weeks_total']) * 100) : 0),
                'average_score' => $avg,
            ];
        })->values()->all();

        return [
            'has_class' => true,
            'class' => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'grade_level' => $classroom->grade_level,
                'academic_year' => $classroom->academicYear?->name ?? $classroom->academic_year,
            ],
            'semester' => $this->serializeSemester($semester),
            'semesters' => $semesters->map(fn (Semester $s) => $this->serializeSemester($s))->values()->all(),
            'subjects' => $classSubjects->map(fn (ClassSubject $cs) => [
                'id' => $cs->subject?->id,
                'class_subject_id' => $cs->id,
                'name' => $cs->subject?->name ?? 'Mata Pelajaran',
                'code' => $cs->subject?->code,
            ])->values()->all(),
            'weeks' => $timelineWeeks,
            'outstanding_tasks' => $outstandingTasks,
            'next_activity' => $nextActivity,
            'subject_progress' => $subjectProgress,
            'semester_summary' => [
                'overall_percent' => $overallPercent,
                'weeks_completed' => $weeksCompleted,
                'weeks_total' => $weeksTotal,
                'objectives_completed' => $completedObjectives,
                'objectives_total' => $totalObjectives,
                'materials_completed' => $completedMaterials,
                'materials_total' => $totalMaterials,
                'assignments_completed' => $completedAssignments,
                'assignments_total' => $totalAssignments,
                'evaluations_completed' => $completedEvaluations,
                'evaluations_total' => $totalEvaluations,
                'average_score' => $savedCompletion?->average_score ?? $averageScore,
                'completion_status' => $savedCompletion?->completion_status ?? ($weeksTotal > 0 && $overallPercent >= 100 ? 'completed' : 'in_progress'),
                'teacher_summary' => $savedCompletion?->teacher_summary,
                'finalized_at' => $savedCompletion?->finalized_at?->toIso8601String(),
            ],
        ];
    }

    /**
     * Build individual and class semester progress report for a teacher.
     *
     * @return array<string, mixed>
     */
    public function buildTeacherSemesterReport(User $teacher, Semester $semester, ?int $classId = null): array
    {
        $teacherClassIds = ClassMember::query()
            ->where('user_id', $teacher->id)
            ->where('member_role', 'teacher')
            ->where('is_active', true)
            ->pluck('class_id');

        $classesQuery = ClassRoom::query()
            ->where('school_id', $teacher->school_id)
            ->whereIn('id', $teacherClassIds)
            ->where('academic_year_id', $semester->academic_year_id)
            ->orderBy('name');

        if ($classId !== null) {
            $classesQuery->whereKey($classId);
        }

        $classes = $classesQuery->get();
        $classReports = [];

        foreach ($classes as $classroom) {
            $students = $classroom->students()
                ->wherePivot('is_active', true)
                ->orderBy('users.name')
                ->get();

            $studentRows = [];
            $percentSum = 0;
            $scoreSum = 0;
            $scoreCount = 0;
            $completedCount = 0;
            $remedialCount = 0;

            foreach ($students as $student) {
                $timeline = $this->buildStudentTimeline($student, $semester->id);
                $summary = $timeline['semester_summary'] ?? [];
                $percent = (int) ($summary['overall_percent'] ?? 0);
                $avgScore = $summary['average_score'] ?? null;
                $status = $summary['completion_status'] ?? 'in_progress';

                $percentSum += $percent;
                if ($avgScore !== null) {
                    $scoreSum += $avgScore;
                    $scoreCount++;
                }
                if ($status === 'completed') {
                    $completedCount++;
                }
                if ($status === 'needs_remedial' || ($avgScore !== null && $avgScore < 70)) {
                    $remedialCount++;
                }

                $studentRows[] = [
                    'student_id' => $student->id,
                    'student_name' => $student->name,
                    'student_email' => $student->email,
                    'overall_percent' => $percent,
                    'weeks_completed' => $summary['weeks_completed'] ?? 0,
                    'weeks_total' => $summary['weeks_total'] ?? 0,
                    'materials_completed' => $summary['materials_completed'] ?? 0,
                    'materials_total' => $summary['materials_total'] ?? 0,
                    'assignments_completed' => $summary['assignments_completed'] ?? 0,
                    'assignments_total' => $summary['assignments_total'] ?? 0,
                    'evaluations_completed' => $summary['evaluations_completed'] ?? 0,
                    'evaluations_total' => $summary['evaluations_total'] ?? 0,
                    'average_score' => $avgScore,
                    'completion_status' => $status,
                    'needs_remedial' => $status === 'needs_remedial' || ($avgScore !== null && $avgScore < 70),
                    'teacher_summary' => $summary['teacher_summary'] ?? null,
                    'finalized_at' => $summary['finalized_at'] ?? null,
                ];
            }

            $studentCount = count($studentRows);
            $classReports[] = [
                'class_id' => $classroom->id,
                'class_name' => $classroom->name,
                'grade_level' => $classroom->grade_level,
                'students_total' => $studentCount,
                'average_progress_percent' => $studentCount > 0 ? (int) round($percentSum / $studentCount) : 0,
                'class_average_score' => $scoreCount > 0 ? round($scoreSum / $scoreCount, 2) : null,
                'completed_students' => $completedCount,
                'remedial_flagged_students' => $remedialCount,
                'students' => $studentRows,
            ];
        }

        return [
            'semester' => $this->serializeSemester($semester),
            'classes' => $classReports,
        ];
    }

    public function finalizeStudentSemesterCompletion(
        User $teacher,
        Semester $semester,
        ClassRoom $classroom,
        User $student,
        string $completionStatus,
        ?string $teacherSummary = null,
    ): StudentSemesterCompletion {
        $timeline = $this->buildStudentTimeline($student, $semester->id);
        $summary = $timeline['semester_summary'] ?? [];

        return StudentSemesterCompletion::query()->updateOrCreate(
            [
                'semester_id' => $semester->id,
                'student_id' => $student->id,
            ],
            [
                'school_id' => $teacher->school_id,
                'class_id' => $classroom->id,
                'weeks_completed' => (int) ($summary['weeks_completed'] ?? 0),
                'weeks_total' => (int) ($summary['weeks_total'] ?? 0),
                'materials_completed' => (int) ($summary['materials_completed'] ?? 0),
                'materials_total' => (int) ($summary['materials_total'] ?? 0),
                'assignments_completed' => (int) ($summary['assignments_completed'] ?? 0),
                'assignments_total' => (int) ($summary['assignments_total'] ?? 0),
                'evaluations_completed' => (int) ($summary['evaluations_completed'] ?? 0),
                'evaluations_total' => (int) ($summary['evaluations_total'] ?? 0),
                'average_score' => $summary['average_score'] ?? null,
                'completion_status' => $completionStatus,
                'teacher_summary' => $teacherSummary,
                'finalized_by' => $teacher->id,
                'finalized_at' => now(),
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeSemester(Semester $semester): array
    {
        return [
            'id' => $semester->id,
            'academic_year_id' => $semester->academic_year_id,
            'academic_year_name' => $semester->academicYear?->name,
            'term_number' => $semester->term_number,
            'name' => $semester->name,
            'start_date' => $semester->start_date?->toDateString(),
            'end_date' => $semester->end_date?->toDateString(),
            'midterm_start_date' => $semester->midterm_start_date?->toDateString(),
            'midterm_end_date' => $semester->midterm_end_date?->toDateString(),
            'final_exam_start_date' => $semester->final_exam_start_date?->toDateString(),
            'final_exam_end_date' => $semester->final_exam_end_date?->toDateString(),
            'status' => $semester->status,
            'is_active' => $semester->is_active,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $weeks
     * @param  array<int, array<string, mixed>>  $outstandingTasks
     * @return array<string, mixed>|null
     */
    private function resolveNextActivity(array $weeks, array $outstandingTasks): ?array
    {
        $overdueTask = collect($outstandingTasks)->firstWhere('is_overdue', true);
        if ($overdueTask !== null) {
            return [
                'kind' => $overdueTask['kind'],
                'priority' => 'overdue',
                'title' => $overdueTask['title'],
                'subject_name' => $overdueTask['subject_name'],
                'week_number' => $overdueTask['week_number'],
                'due_at' => $overdueTask['due_at'],
            ];
        }

        foreach ($weeks as $week) {
            if (! in_array($week['timeline_status'], ['ongoing', 'upcoming'], true)) {
                continue;
            }
            foreach ($week['materials'] as $material) {
                if (! $material['is_completed']) {
                    return [
                        'kind' => 'material',
                        'priority' => 'current',
                        'id' => $material['id'],
                        'title' => $material['title'],
                        'subject_name' => $week['subject']['name'],
                        'week_number' => $week['week_number'],
                        'due_at' => null,
                    ];
                }
            }
            foreach ($week['assignments'] as $assignment) {
                if ($assignment['submission'] === null) {
                    return [
                        'kind' => 'assignment',
                        'priority' => 'current',
                        'id' => $assignment['id'],
                        'title' => $assignment['title'],
                        'subject_name' => $week['subject']['name'],
                        'week_number' => $week['week_number'],
                        'due_at' => $assignment['due_at'],
                    ];
                }
            }
            foreach ($week['evaluations'] as $evaluation) {
                if ($evaluation['attempt'] === null || $evaluation['attempt']['submitted_at'] === null) {
                    return [
                        'kind' => 'evaluation',
                        'priority' => 'current',
                        'id' => $evaluation['id'],
                        'title' => $evaluation['title'],
                        'subject_name' => $week['subject']['name'],
                        'week_number' => $week['week_number'],
                        'due_at' => $evaluation['closes_at'],
                    ];
                }
            }
        }

        return null;
    }
}
