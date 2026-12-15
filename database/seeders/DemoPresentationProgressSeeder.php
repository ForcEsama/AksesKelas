<?php

namespace Database\Seeders;

use App\Models\AssignmentSubmission;
use App\Models\ClassMember;
use App\Models\ClassSubject;
use App\Models\EvaluationAnswer;
use App\Models\EvaluationAttempt;
use App\Models\LearningWeek;
use App\Models\Semester;
use App\Models\StudentMaterialBookmark;
use App\Models\StudentMaterialProgress;
use App\Models\StudentObjectiveCompletion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Local-only presentation seeder that populates realistic learning progress,
 * graded homework submissions, submitted evaluations, and bookmarks for the
 * demo student account (Dirga) on the local database.
 *
 * Refuses to run in production environments.
 */
class DemoPresentationProgressSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('DemoPresentationProgressSeeder cannot run in production.');

            return;
        }

        $student = User::query()
            ->where('email', 'dirga@akseskelas.id')
            ->orWhere('name', 'like', '%Dirga%')
            ->orderBy('id')
            ->first();

        if (! $student) {
            $this->command?->warn('Akun siswa demo (Dirga) tidak ditemukan.');

            return;
        }

        $teacher = User::query()
            ->where('school_id', $student->school_id)
            ->where('is_active', true)
            ->whereHas('userRoles.role', fn ($q) => $q->where('slug', 'teacher'))
            ->orderBy('id')
            ->first();

        $membership = ClassMember::query()
            ->where('user_id', $student->id)
            ->where('member_role', 'student')
            ->where('is_active', true)
            ->latest('id')
            ->first();

        if (! $membership) {
            $this->command?->warn('Keanggotaan kelas aktif siswa tidak ditemukan.');

            return;
        }

        $semester = Semester::query()
            ->where('school_id', $student->school_id)
            ->where('is_active', true)
            ->orderByDesc('start_date')
            ->first();

        if (! $semester) {
            $this->command?->warn('Semester aktif tidak ditemukan.');

            return;
        }

        // Number of completed meetings per subject code (leaves next meeting unlocked for live demo!)
        $planByCode = [
            'MTK' => ['completed_weeks' => 2, 'score' => 90, 'bookmark' => true],
            'IPA' => ['completed_weeks' => 3, 'score' => 88, 'bookmark' => true],
            'BIND' => ['completed_weeks' => 3, 'score' => 92, 'bookmark' => true],
            'BING' => ['completed_weeks' => 2, 'score' => 86, 'bookmark' => false],
            'INF' => ['completed_weeks' => 4, 'score' => 94, 'bookmark' => true], // Unlocks P05 UTS for demo!
            'IPS' => ['completed_weeks' => 2, 'score' => 84, 'bookmark' => false],
            'PPKN' => ['completed_weeks' => 2, 'score' => 89, 'bookmark' => false],
            'PABP' => ['completed_weeks' => 2, 'score' => 91, 'bookmark' => false],
            'PJOK' => ['completed_weeks' => 1, 'score' => 87, 'bookmark' => false],
            'SENI' => ['completed_weeks' => 1, 'score' => 90, 'bookmark' => false],
            'KAI' => ['completed_weeks' => 2, 'score' => 95, 'bookmark' => true],
        ];

        $classSubjects = ClassSubject::query()
            ->where('class_id', $membership->class_id)
            ->where('is_active', true)
            ->with('subject')
            ->get();

        DB::transaction(function () use ($student, $teacher, $semester, $classSubjects, $planByCode): void {
            $now = now();

            foreach ($classSubjects as $cs) {
                $code = strtoupper((string) ($cs->subject?->code ?? ''));
                $canonical = match ($code) {
                    'BIN' => 'BIND',
                    'BIG' => 'BING',
                    'PP' => 'PPKN',
                    'PAI' => 'PABP',
                    'SBDP' => 'SENI',
                    default => $code,
                };

                $plan = $planByCode[$canonical] ?? ['completed_weeks' => 1, 'score' => 85, 'bookmark' => false];
                $targetWeeks = $plan['completed_weeks'];

                $weeks = LearningWeek::query()
                    ->where('semester_id', $semester->id)
                    ->where('class_subject_id', $cs->id)
                    ->where('status', 'published')
                    ->where('week_number', '<=', $targetWeeks)
                    ->with([
                        'materials' => fn ($q) => $q->where('status', 'published'),
                        'assignments' => fn ($q) => $q->where('status', 'published'),
                        'evaluations' => fn ($q) => $q->where('status', 'published')->with('questions.options'),
                    ])
                    ->orderBy('week_number')
                    ->get();

                foreach ($weeks as $weekIdx => $week) {
                    $timestamp = $now->copy()->subDays(max(1, ($targetWeeks - $weekIdx) * 2));

                    // 1. Complete all learning objectives for this meeting
                    $objectives = is_array($week->learning_objectives) ? array_values($week->learning_objectives) : [];
                    foreach (array_keys($objectives) as $objIndex) {
                        StudentObjectiveCompletion::query()->updateOrCreate(
                            [
                                'student_id' => $student->id,
                                'learning_week_id' => $week->id,
                                'objective_index' => $objIndex,
                            ],
                            [
                                'school_id' => $student->school_id,
                                'completed_at' => $timestamp,
                            ],
                        );
                    }

                    // 2. Mark materials as completed & bookmark flagship P01 materials
                    foreach ($week->materials as $material) {
                        StudentMaterialProgress::query()->updateOrCreate(
                            [
                                'user_id' => $student->id,
                                'learning_material_id' => $material->id,
                            ],
                            [
                                'is_completed' => true,
                                'completed_at' => $timestamp,
                                'last_accessed_at' => $timestamp,
                            ],
                        );

                        if ($plan['bookmark'] && $week->week_number === 1) {
                            StudentMaterialBookmark::query()->firstOrCreate([
                                'user_id' => $student->id,
                                'learning_material_id' => $material->id,
                            ]);
                        }
                    }

                    // 3. Submit & grade homework assignments with realistic feedback
                    foreach ($week->assignments as $assignment) {
                        AssignmentSubmission::query()->updateOrCreate(
                            [
                                'learning_assignment_id' => $assignment->id,
                                'student_id' => $student->id,
                            ],
                            [
                                'school_id' => $student->school_id,
                                'submission_text' => "Ringkasan dan penyelesaian tugas {$assignment->title} telah disusun secara runtut sesuai langkah pembahasan di materi.",
                                'submitted_at' => $timestamp,
                                'is_late' => false,
                                'status' => 'graded',
                                'score' => $plan['score'],
                                'teacher_feedback' => 'Pemahaman konsep sangat baik dan langkah penyelesaian ditulis dengan jelas. Pertahankan!',
                                'graded_by' => $teacher?->id,
                                'graded_at' => $timestamp->copy()->addHours(4),
                            ],
                        );
                    }

                    // 4. Submit & publish evaluations with realistic graded answers
                    foreach ($week->evaluations as $evaluation) {
                        $attempt = EvaluationAttempt::query()->firstOrNew([
                            'evaluation_id' => $evaluation->id,
                            'student_id' => $student->id,
                        ]);
                        $attempt->forceFill([
                            'evaluation_id' => $evaluation->id,
                            'school_id' => $student->school_id,
                            'student_id' => $student->id,
                            'status' => 'submitted',
                            'started_at' => $timestamp->copy()->subMinutes(18),
                            'submitted_at' => $timestamp,
                            'results_published_at' => $timestamp->copy()->addHours(2),
                        ])->save();

                        foreach ($evaluation->questions as $question) {
                            $correctOpt = $question->options->firstWhere('is_correct', true)
                                ?? $question->options->first();

                            $answer = EvaluationAnswer::query()->firstOrNew([
                                'attempt_id' => $attempt->id,
                                'question_id' => $question->id,
                            ]);
                            $answer->forceFill([
                                'attempt_id' => $attempt->id,
                                'evaluation_id' => $evaluation->id,
                                'school_id' => $student->school_id,
                                'question_id' => $question->id,
                                'selected_option_id' => $correctOpt?->id,
                                'answer_text' => $correctOpt ? null : 'Jawaban uraian telah disesuaikan dengan konsep utama pada materi.',
                                'points_awarded' => $question->max_points ?? 20,
                                'teacher_feedback' => 'Tepat dan sesuai indikator pembelajaran.',
                                'graded_by' => $teacher?->id,
                                'graded_at' => $timestamp->copy()->addHours(2),
                            ])->save();
                        }
                    }
                }
            }
        });
    }
}
