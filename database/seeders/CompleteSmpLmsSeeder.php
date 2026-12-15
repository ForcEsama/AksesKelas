<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\ClassSubject;
use App\Models\CurriculumOutcome;
use App\Models\Evaluation;
use App\Models\LearningAssignment;
use App\Models\LearningMaterial;
use App\Models\LearningMaterialRevision;
use App\Models\LearningUnit;
use App\Models\LearningWeek;
use App\Models\QuestionBankItem;
use App\Models\School;
use App\Models\Semester;
use App\Models\Subject;
use App\Models\User;
use App\Services\QuestionBankService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds a complete, progressive 10-meeting Kurikulum Merdeka SMP/MTs Fase D (Grades VII-IX)
 * semester structure for every supported subject:
 * - Pertemuan 01-04: First half learning units (Standard + Simplified materials, Practice, Homework)
 * - Pertemuan 05: Mid-Semester Assessment (Ujian Tengah Semester / UTS-PTS)
 * - Pertemuan 06-09: Second half learning units (Advanced topics, Quizzes, Homework, Remedial/Enrichment)
 * - Pertemuan 10: End-Semester Assessment (Ujian Akhir Semester / UAS-PAS) + Optional Final Project
 */
class CompleteSmpLmsSeeder extends Seeder
{
    private const SIBI_URL = 'https://buku.kemdikbud.go.id';

    private const KURIKULUM_URL = 'https://kurikulum.kemendikdasmen.go.id';

    public function run(): void
    {
        $school = School::query()->where('is_active', true)->orderBy('id')->first();
        if (! $school) {
            return;
        }

        $academicYear = AcademicYear::query()
            ->where('school_id', $school->id)
            ->where('is_current', true)
            ->where('is_active', true)
            ->first();

        if (! $academicYear) {
            return;
        }

        $teacher = User::query()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->whereHas('userRoles.role', fn ($q) => $q->where('slug', 'teacher'))
            ->orderBy('id')
            ->first();

        if (! $teacher) {
            return;
        }

        $this->seedForContext($school, $academicYear, $teacher);
    }

    public function seedForContext(School $school, AcademicYear $academicYear, User $teacher): void
    {
        $qbService = app(QuestionBankService::class);
        $baseStart = CarbonImmutable::parse($academicYear->start_date ?? now()->startOfMonth());

        DB::transaction(function () use ($school, $academicYear, $teacher, $qbService, $baseStart): void {
            $semester1 = Semester::query()->updateOrCreate(
                ['academic_year_id' => $academicYear->id, 'term_number' => 1],
                [
                    'school_id' => $school->id,
                    'name' => 'Semester 1 (Ganjil) '.$academicYear->name,
                    'start_date' => $baseStart->toDateString(),
                    'end_date' => $baseStart->addWeeks(10)->toDateString(),
                    'midterm_start_date' => $baseStart->addWeeks(4)->toDateString(),
                    'midterm_end_date' => $baseStart->addWeeks(4)->addDays(5)->toDateString(),
                    'final_exam_start_date' => $baseStart->addWeeks(9)->toDateString(),
                    'final_exam_end_date' => $baseStart->addWeeks(9)->addDays(5)->toDateString(),
                    'status' => 'active',
                    'is_active' => true,
                ],
            );

            Semester::query()->updateOrCreate(
                ['academic_year_id' => $academicYear->id, 'term_number' => 2],
                [
                    'school_id' => $school->id,
                    'name' => 'Semester 2 (Genap) '.$academicYear->name,
                    'start_date' => $baseStart->addWeeks(12)->toDateString(),
                    'end_date' => $baseStart->addWeeks(22)->toDateString(),
                    'midterm_start_date' => $baseStart->addWeeks(16)->toDateString(),
                    'midterm_end_date' => $baseStart->addWeeks(16)->addDays(5)->toDateString(),
                    'final_exam_start_date' => $baseStart->addWeeks(21)->toDateString(),
                    'final_exam_end_date' => $baseStart->addWeeks(21)->addDays(5)->toDateString(),
                    'status' => 'planned',
                    'is_active' => false,
                ],
            );

            $subjectsByKey = $this->ensureSubjects($school);
            $classesByGrade = $this->ensureClasses($school, $academicYear, $teacher);

            foreach (['VII', 'VIII', 'IX'] as $grade) {
                $gradeClasses = $classesByGrade[$grade] ?? [];
                if (empty($gradeClasses)) {
                    continue;
                }

                foreach ($this->subjectTracks($grade) as $sortIndex => $track) {
                    $subject = $subjectsByKey[$track['code']] ?? null;
                    if (! $subject) {
                        continue;
                    }

                    $outcome = CurriculumOutcome::query()->updateOrCreate(
                        [
                            'school_id' => $school->id,
                            'subject_id' => $subject->id,
                            'grade_level' => $grade,
                            'tp_code' => $track['tp_code'],
                        ],
                        [
                            'fase' => 'D',
                            'cp_code' => $track['cp_code'],
                            'cp_description' => $track['cp_description'],
                            'tp_description' => $track['tp_description'],
                            'atp_order' => $sortIndex + 1,
                            'semester_term' => 1,
                            'is_active' => true,
                        ],
                    );

                    // Seed 10 unique bank questions per grade + subject so Practice, Quiz, UTS, and UAS never repeat.
                    foreach ($this->buildQuestionBankForTrack($track, $grade) as $q) {
                        QuestionBankItem::query()->firstOrCreate(
                            [
                                'school_id' => $school->id,
                                'subject_id' => $subject->id,
                                'grade_level' => $grade,
                                'prompt' => $q['prompt'],
                            ],
                            [
                                'curriculum_outcome_id' => $outcome->id,
                                'created_by' => $teacher->id,
                                'semester_term' => 1,
                                'topic' => $q['topic'],
                                'learning_objective' => $track['tp_description'],
                                'type' => $q['type'],
                                'difficulty' => $q['difficulty'],
                                'options' => $q['options'] ?? null,
                                'answer_key' => $q['answer_key'],
                                'explanation' => $q['explanation'],
                                'points' => $q['points'],
                                'is_active' => true,
                            ],
                        );
                    }

                    $unitsSpec = $this->buildTenMeetingUnits($track, $grade);

                    foreach ($gradeClasses as $classroom) {
                        $classSubject = ClassSubject::query()->firstOrCreate(
                            ['class_id' => $classroom->id, 'subject_id' => $subject->id],
                            [
                                'school_id' => $school->id,
                                'is_active' => true,
                                'sort_order' => $sortIndex + 1,
                                'assigned_at' => now(),
                            ],
                        );

                        foreach ($unitsSpec as $unitSpec) {
                            $unit = LearningUnit::query()->updateOrCreate(
                                [
                                    'semester_id' => $semester1->id,
                                    'class_subject_id' => $classSubject->id,
                                    'unit_number' => $unitSpec['unit_number'],
                                ],
                                [
                                    'school_id' => $school->id,
                                    'curriculum_outcome_id' => $outcome->id,
                                    'created_by' => $teacher->id,
                                    'title' => $unitSpec['title'],
                                    'description' => $unitSpec['description'],
                                    'status' => 'published',
                                ],
                            );

                            foreach ($unitSpec['weeks'] as $weekSpec) {
                                $weekStart = $baseStart->addWeeks($weekSpec['week_number'] - 1);
                                $week = LearningWeek::query()->updateOrCreate(
                                    [
                                        'semester_id' => $semester1->id,
                                        'class_subject_id' => $classSubject->id,
                                        'week_number' => $weekSpec['week_number'],
                                    ],
                                    [
                                        'school_id' => $school->id,
                                        'learning_unit_id' => $unit->id,
                                        'curriculum_outcome_id' => $outcome->id,
                                        'created_by' => $teacher->id,
                                        'title' => $weekSpec['title'],
                                        'summary' => $weekSpec['summary'],
                                        'start_date' => $weekStart->toDateString(),
                                        'end_date' => $weekStart->addDays(5)->toDateString(),
                                        'week_type' => $weekSpec['week_type'],
                                        'learning_objectives' => $weekSpec['objectives'],
                                        'activities' => $weekSpec['activities'],
                                        'status' => 'published',
                                    ],
                                );

                                // Detach old UTS/UAS evaluations if this week changed from an earlier 4-week seed
                                if ($weekSpec['week_type'] === 'regular') {
                                    Evaluation::query()
                                        ->where('learning_week_id', $week->id)
                                        ->whereIn('assessment_category', ['uts_pts', 'uas_pas'])
                                        ->update(['learning_week_id' => null]);
                                }

                                if (! empty($weekSpec['material'])) {
                                    $matSpec = $weekSpec['material'];
                                    $material = LearningMaterial::query()->firstOrNew([
                                        'class_subject_id' => $classSubject->id,
                                        'title' => $matSpec['title'],
                                    ]);
                                    $material->school_id = $school->id;
                                    $material->class_subject_id = $classSubject->id;
                                    $material->learning_week_id = $week->id;
                                    $material->created_by = $teacher->id;
                                    $material->description = $matSpec['description'];
                                    $material->content_type = 'text';
                                    $material->body = $matSpec['standard_body'];
                                    $material->external_url = $track['reference_url'];
                                    $material->status = 'published';
                                    $material->published_at = $material->published_at ?? now();
                                    $material->save();

                                    LearningMaterialRevision::query()->updateOrCreate(
                                        [
                                            'learning_material_id' => $material->id,
                                            'revision' => 1,
                                        ],
                                        [
                                            'source_body' => $matSpec['standard_body'],
                                            'source_hash' => hash('sha256', $matSpec['standard_body']),
                                            'simplified_body' => $matSpec['simplified_body'],
                                            'review_status' => 'approved',
                                            'generated_by' => $teacher->id,
                                            'approved_by' => $teacher->id,
                                            'approved_at' => now(),
                                        ],
                                    );
                                }

                                if (! empty($weekSpec['assignment'])) {
                                    $aSpec = $weekSpec['assignment'];
                                    LearningAssignment::query()->updateOrCreate(
                                        [
                                            'semester_id' => $semester1->id,
                                            'class_subject_id' => $classSubject->id,
                                            'learning_week_id' => $week->id,
                                            'title' => $aSpec['title'],
                                        ],
                                        [
                                            'school_id' => $school->id,
                                            'created_by' => $teacher->id,
                                            'instructions' => $aSpec['instructions'],
                                            'assignment_type' => $aSpec['type'],
                                            'max_score' => 100,
                                            'rubric' => $aSpec['rubric'],
                                            'due_at' => $weekStart->addDays(6),
                                            'allow_late_submission' => true,
                                            'status' => 'published',
                                            'published_at' => now(),
                                        ],
                                    );
                                }

                                if (! empty($weekSpec['generate_assessment'])) {
                                    $gSpec = $weekSpec['generate_assessment'];
                                    $existingEval = Evaluation::query()
                                        ->where('class_subject_id', $classSubject->id)
                                        ->where('semester_id', $semester1->id)
                                        ->where('title', $gSpec['title'])
                                        ->first();

                                    if ($existingEval) {
                                        $existingEval->learning_week_id = $week->id;
                                        $existingEval->assessment_category = $gSpec['category'];
                                        $existingEval->save();
                                    } else {
                                        $qbService->generateEvaluationFromBank($teacher, $semester1, $classSubject, $week, [
                                            'title' => $gSpec['title'],
                                            'assessment_category' => $gSpec['category'],
                                            'grade_level' => $grade,
                                            'semester_term' => 1,
                                            'question_count' => $gSpec['count'],
                                            'randomize' => true,
                                            'avoid_duplicates' => true,
                                            'allow_reuse_fallback' => true,
                                            'opens_at' => $weekStart,
                                            'closes_at' => $weekStart->addDays(6),
                                        ]);
                                    }
                                }
                            }
                        }
                    }
                }
            }

            $this->upgradeLegacyMaterials($school);
        });
    }

    /**
     * @return array<string, Subject>
     */
    private function ensureSubjects(School $school): array
    {
        $catalog = [
            'MTK' => ['name' => 'Matematika', 'aliases' => ['MTK']],
            'IPA' => ['name' => 'Ilmu Pengetahuan Alam', 'aliases' => ['IPA']],
            'BIND' => ['name' => 'Bahasa Indonesia', 'aliases' => ['BIND', 'BIN']],
            'BING' => ['name' => 'Bahasa Inggris', 'aliases' => ['BING', 'BIG']],
            'IPS' => ['name' => 'Ilmu Pengetahuan Sosial', 'aliases' => ['IPS']],
            'PPKN' => ['name' => 'Pendidikan Pancasila', 'aliases' => ['PPKN', 'PP']],
            'INF' => ['name' => 'Informatika', 'aliases' => ['INF']],
            'PABP' => ['name' => 'Pendidikan Agama dan Budi Pekerti', 'aliases' => ['PABP', 'PAI']],
            'PJOK' => ['name' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'aliases' => ['PJOK']],
            'SENI' => ['name' => 'Seni dan Prakarya', 'aliases' => ['SENI', 'SBDP']],
            'KAI' => ['name' => 'Koding dan Kecerdasan Artifisial (Pilihan)', 'aliases' => ['KAI']],
        ];

        $result = [];
        foreach ($catalog as $canonicalCode => $info) {
            $existing = Subject::query()
                ->where('school_id', $school->id)
                ->where(function ($q) use ($info): void {
                    $q->whereIn('code', $info['aliases'])
                        ->orWhere('name', $info['name']);
                })
                ->orderBy('id')
                ->first();

            $result[$canonicalCode] = $existing ?? Subject::query()->create([
                'school_id' => $school->id,
                'code' => $canonicalCode,
                'name' => $info['name'],
                'is_active' => true,
            ]);
        }

        return $result;
    }

    /**
     * @return array<string, array<int, ClassRoom>>
     */
    private function ensureClasses(School $school, AcademicYear $academicYear, User $teacher): array
    {
        $grades = ['VII' => 'VII A', 'VIII' => 'VIII A', 'IX' => 'IX A'];
        $classes = [];

        foreach ($grades as $grade => $defaultName) {
            $gradeClasses = ClassRoom::query()
                ->where('school_id', $school->id)
                ->where('academic_year_id', $academicYear->id)
                ->where('grade_level', $grade)
                ->where('is_active', true)
                ->orderBy('id')
                ->get();

            if ($gradeClasses->isEmpty()) {
                $gradeClasses = collect([
                    ClassRoom::query()->create([
                        'school_id' => $school->id,
                        'name' => $defaultName,
                        'grade_level' => $grade,
                        'academic_year' => $academicYear->name,
                        'academic_year_id' => $academicYear->id,
                        'is_active' => true,
                    ]),
                ]);
            }

            foreach ($gradeClasses as $classroom) {
                ClassMember::query()->firstOrCreate(
                    [
                        'class_id' => $classroom->id,
                        'user_id' => $teacher->id,
                        'member_role' => 'teacher',
                    ],
                    [
                        'academic_year' => $academicYear->name,
                        'academic_year_id' => $academicYear->id,
                        'is_active' => true,
                        'joined_at' => now(),
                    ],
                );
            }

            $classes[$grade] = $gradeClasses->all();
        }

        return $classes;
    }

    /**
     * Build 4 progressive units spanning exactly 10 meetings:
     * P01-P04 (first half) -> P05 UTS/PTS -> P06-P09 (second half) -> P10 UAS/PAS + optional project.
     *
     * @param  array<string, mixed>  $track
     * @return array<int, array<string, mixed>>
     */
    private function buildTenMeetingUnits(array $track, string $grade): array
    {
        $t = $track['topics']; // 8 distinct teaching topics (for P01-04 and P06-09)
        $subj = $track['name'];
        $ref = $track['reference_label'].' ('.$track['reference_url'].')';

        $makeMaterial = function (array $topicItem, int $meetingNumber) use ($track, $grade, $subj, $ref): array {
            return $this->composeRichMaterial($track, $topicItem, $grade, $subj, $ref, $meetingNumber);
        };

        return [
            [
                'unit_number' => 1,
                'title' => "Unit 01: Fondasi {$subj} Kelas {$grade}",
                'description' => "Pembukaan semester dan penguasaan konsep dasar {$subj}.",
                'weeks' => [
                    [
                        'week_number' => 1,
                        'title' => $t[0]['title'],
                        'summary' => $t[0]['focus'],
                        'week_type' => 'regular',
                        'objectives' => ["Memahami konsep dasar {$t[0]['title']}", "Mengidentifikasi penerapan {$t[0]['title']} di kehidupan sehari-hari"],
                        'activities' => ['Membaca materi pembuka', 'Menonton video pembelajaran', 'Mengerjakan Latihan Mandiri Pertemuan 01'],
                        'material' => $makeMaterial($t[0], 1),
                        'generate_assessment' => [
                            'title' => "Latihan Mandiri Pertemuan 01: {$t[0]['title']}",
                            'category' => 'practice',
                            'count' => 2,
                        ],
                    ],
                    [
                        'week_number' => 2,
                        'title' => $t[1]['title'],
                        'summary' => $t[1]['focus'],
                        'week_type' => 'regular',
                        'objectives' => ["Menganalisis prinsip {$t[1]['title']}", "Menyelesaikan latihan soal {$t[1]['title']}"],
                        'activities' => ['Membaca materi inti', 'Menonton video pembelajaran', 'Mengumpulkan PR Pertemuan 02'],
                        'material' => $makeMaterial($t[1], 2),
                        'assignment' => [
                            'title' => "Pekerjaan Rumah (PR) Pertemuan 02: {$t[1]['title']}",
                            'type' => 'homework',
                            'instructions' => "Kerjakan latihan terstruktur mengenai {$t[1]['title']} dan tuliskan alasan/langkah pengerjaan secara jelas.",
                            'rubric' => [
                                ['criterion' => 'Ketepatan konsep', 'max_points' => 60, 'description' => 'Jawaban sesuai konsep materi'],
                                ['criterion' => 'Kejelasan penjelasan', 'max_points' => 40, 'description' => 'Langkah disusun runtut'],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'unit_number' => 2,
                'title' => "Unit 02: Penerapan & Ujian Tengah Semester {$subj}",
                'description' => "Pendalaman aplikasi paruh pertama dan evaluasi tengah semester (UTS/PTS).",
                'weeks' => [
                    [
                        'week_number' => 3,
                        'title' => $t[2]['title'],
                        'summary' => $t[2]['focus'],
                        'week_type' => 'regular',
                        'objectives' => ["Menerapkan {$t[2]['title']} pada studi kasus", 'Menyusun kesimpulan dari hasil pengamatan'],
                        'activities' => ['Eksplorasi contoh kasus', 'Menonton video pembelajaran', 'Mengerjakan Kuis Pertemuan 03'],
                        'material' => $makeMaterial($t[2], 3),
                        'generate_assessment' => [
                            'title' => "Kuis Pertemuan 03: {$t[2]['title']}",
                            'category' => 'quiz',
                            'count' => 2,
                        ],
                    ],
                    [
                        'week_number' => 4,
                        'title' => $t[3]['title'],
                        'summary' => $t[3]['focus'],
                        'week_type' => 'regular',
                        'objectives' => ["Mengintegrasikan materi Pertemuan 01–04 ({$t[3]['title']})", 'Mempersiapkan diri menghadapi UTS/PTS'],
                        'activities' => ['Membaca rangkuman paruh semester', 'Menonton video pembelajaran', 'Mengumpulkan PR Persiapan UTS'],
                        'material' => $makeMaterial($t[3], 4),
                        'assignment' => [
                            'title' => "Pekerjaan Rumah (PR) Pertemuan 04: Persiapan UTS {$subj}",
                            'type' => 'homework',
                            'instructions' => "Susun ringkasan konsep Pertemuan 01–04 dan selesaikan 3 soal pemecahan masalah {$subj}.",
                            'rubric' => [
                                ['criterion' => 'Kelengkapan ringkasan', 'max_points' => 50, 'description' => 'Mencakup seluruh topik paruh pertama'],
                                ['criterion' => 'Ketepatan analisis', 'max_points' => 50, 'description' => 'Pemecahan masalah tepat'],
                            ],
                        ],
                    ],
                    [
                        'week_number' => 5,
                        'title' => "Ujian Tengah Semester (UTS/PTS) {$subj} Kelas {$grade}",
                        'summary' => "Evaluasi tengah semester mencakup materi Pertemuan 01 hingga Pertemuan 04 ({$subj} Fase D).",
                        'week_type' => 'uts_pts',
                        'objectives' => ["Menunjukkan capaian kompetensi paruh pertama semester {$subj}"],
                        'activities' => ['Mengerjakan Ujian Tengah Semester (UTS/PTS) secara mandiri dan jujur'],
                        'generate_assessment' => [
                            'title' => "Ujian Tengah Semester (UTS/PTS) {$subj} Kelas {$grade}",
                            'category' => 'uts_pts',
                            'count' => 2,
                        ],
                    ],
                ],
            ],
            [
                'unit_number' => 3,
                'title' => "Unit 03: Pendalaman Paruh Kedua {$subj}",
                'description' => "Pengembangan konsep lanjutan setelah UTS menuju penguasaan utuh Fase D.",
                'weeks' => [
                    [
                        'week_number' => 6,
                        'title' => $t[4]['title'],
                        'summary' => $t[4]['focus'],
                        'week_type' => 'regular',
                        'objectives' => ["Memahami konsep lanjutan {$t[4]['title']}", "Menghubungkan {$t[4]['title']} dengan materi paruh pertama"],
                        'activities' => ['Membaca materi lanjutan', 'Menonton video pembelajaran', 'Latihan Mandiri Pertemuan 06'],
                        'material' => $makeMaterial($t[4], 6),
                        'generate_assessment' => [
                            'title' => "Latihan Mandiri Pertemuan 06: {$t[4]['title']}",
                            'category' => 'practice',
                            'count' => 2,
                        ],
                    ],
                    [
                        'week_number' => 7,
                        'title' => $t[5]['title'],
                        'summary' => $t[5]['focus'],
                        'week_type' => 'regular',
                        'objectives' => ["Menganalisis persoalan kontekstual {$t[5]['title']}"],
                        'activities' => ['Diskusi terpandu', 'Menonton video pembelajaran', 'Mengumpulkan PR Pertemuan 07'],
                        'material' => $makeMaterial($t[5], 7),
                        'assignment' => [
                            'title' => "Pekerjaan Rumah (PR) Pertemuan 07: {$t[5]['title']}",
                            'type' => 'homework',
                            'instructions' => "Selesaikan tugas analisis tentang {$t[5]['title']} dengan menyertakan contoh nyata di sekitar Anda.",
                            'rubric' => [
                                ['criterion' => 'Kedalaman analisis', 'max_points' => 60, 'description' => 'Argumen kuat dan relevan'],
                                ['criterion' => 'Kerapian penyajian', 'max_points' => 40, 'description' => 'Struktur jawaban rapi'],
                            ],
                        ],
                    ],
                ],
            ],
            [
                'unit_number' => 4,
                'title' => "Unit 04: Integrasi, Remedial & Ujian Akhir Semester {$subj}",
                'description' => "Sintesis materi semester, pengayaan/remedial, UAS/PAS, dan proyek akhir opsional.",
                'weeks' => [
                    [
                        'week_number' => 8,
                        'title' => $t[6]['title'],
                        'summary' => $t[6]['focus'],
                        'week_type' => 'regular',
                        'objectives' => ["Mengevaluasi penerapan {$t[6]['title']} secara kritis"],
                        'activities' => ['Membaca studi kasus', 'Menonton video pembelajaran', 'Refleksi hasil belajar'],
                        'material' => $makeMaterial($t[6], 8),
                    ],
                    [
                        'week_number' => 9,
                        'title' => "Review Semester, Remedial & Pengayaan: {$t[7]['title']}",
                        'summary' => "Penguatan materi akhir ({$t[7]['focus']}) sekaligus remedial/pengayaan sebelum UAS.",
                        'week_type' => 'remedial_enrichment',
                        'objectives' => ["Menuntaskan indikator {$t[7]['title']}", 'Memperbaiki topik yang belum tuntas sebelum UAS'],
                        'activities' => ['Review menyeluruh Pertemuan 01–09', 'Menonton video pembelajaran', 'Tugas Remedial / Pengayaan'],
                        'material' => $makeMaterial($t[7], 9),
                        'assignment' => [
                            'title' => "Tugas Pengayaan & Remedial Pertemuan 09: {$subj}",
                            'type' => 'remedial',
                            'instructions' => "Pilih jalur remedial (ulangi 2 topik tersulit) atau pengayaan (buat soal pemecahan masalah sendiri beserta pembahasannya).",
                            'rubric' => [
                                ['criterion' => 'Ketuntasan materi', 'max_points' => 70, 'description' => 'Menunjukkan perbaikan/pendalaman konsep'],
                                ['criterion' => 'Refleksi mandiri', 'max_points' => 30, 'description' => 'Menuliskan catatan belajar pribadi'],
                            ],
                        ],
                    ],
                    [
                        'week_number' => 10,
                        'title' => "Ujian Akhir Semester (UAS/PAS) {$subj} Kelas {$grade}",
                        'summary' => "Asesmen akhir semester 1 untuk mengukur ketercapaian menyeluruh {$track['cp_code']} beserta proyek akhir opsional.",
                        'week_type' => 'uas_pas',
                        'objectives' => ["Menuntaskan Ujian Akhir Semester (UAS/PAS) {$subj} Kelas {$grade}"],
                        'activities' => ['Mengerjakan Ujian Akhir Semester (UAS/PAS)', 'Mengumpulkan Proyek Akhir Mapel (opsional)'],
                        'assignment' => [
                            'title' => "Proyek Akhir Mapel (Opsional): Portofolio {$subj} Kelas {$grade}",
                            'type' => 'final_project',
                            'instructions' => "Buat karya ringkas/laporan penerapan salah satu topik terbaik dari Pertemuan 01–09 {$subj}.",
                            'rubric' => [
                                ['criterion' => 'Orisinalitas & ketepatan isi', 'max_points' => 60, 'description' => 'Sesuai konsep Kurikulum Merdeka Fase D'],
                                ['criterion' => 'Kualitas presentasi', 'max_points' => 40, 'description' => 'Komunikatif dan terstruktur'],
                            ],
                        ],
                        'generate_assessment' => [
                            'title' => "Ujian Akhir Semester (UAS/PAS) {$subj} Kelas {$grade}",
                            'category' => 'uas_pas',
                            'count' => 2,
                        ],
                    ],
                ],
            ],
        ];
    }

    /**
     * Composes a comprehensive, long-form 8-section editorial learning material
     * with a verified YouTube educational video, worked examples, glossary,
     * simplified mode, visual accessibility notes, and curriculum references.
     *
     * @param  array<string, mixed>  $track
     * @param  array<string, mixed>  $topicItem
     * @return array{title: string, description: string, standard_body: string, simplified_body: string}
     */
    private function composeRichMaterial(
        array $track,
        array $topicItem,
        string $grade,
        string $subj,
        string $ref,
        int $meetingNumber,
    ): array {
        $topic = $topicItem['title'];
        $focus = $topicItem['focus'];
        $example = $topicItem['example'];
        $meetingLabel = 'Pertemuan '.str_pad((string) $meetingNumber, 2, '0', STR_PAD_LEFT);
        $phasePart = $meetingNumber <= 4
            ? 'Paruh Pertama (Menuju UTS/PTS Pertemuan 05)'
            : 'Paruh Kedua (Menuju UAS/PAS Pertemuan 10)';

        $video = $this->verifiedVideoForTopic($track['code'], $meetingNumber, $topic);
        $cpReg = $track['code'] === 'KAI'
            ? 'Permendikdasmen No. 13 Tahun 2025 (Mata Pelajaran Pilihan Koding dan Kecerdasan Artifisial).'
            : 'Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 tentang Capaian Pembelajaran Fase D SMP/MTs.';

        $customDeep = $this->deepTopicSupplement($track['code'], $meetingNumber);

        $explanation = $customDeep['explanation'] ?? (
            "1. Landasan Konsep {$topic}\n".
            "{$topic} merupakan bagian penting dalam {$subj} Kelas {$grade} (Kurikulum Merdeka Fase D) yang berfokus pada kemampuan {$focus}. Memahami konsep ini secara utuh membantu siswa tidak hanya menghafal istilah, tetapi juga menalar hubungan sebab-akibat serta menerapkannya pada situasi nyata di sekolah maupun di rumah.\n\n".
            "Dalam alur belajar semester ini ({$meetingLabel} — {$phasePart}), materi ini membangun fondasi untuk capaian {$track['cp_code']}: {$track['cp_description']}\n\n".
            "2. Prinsip Utama & Struktur Pemahaman\n".
            "- Fokus Inti: {$focus}.\n".
            "- Pendekatan Sistematis: Identifikasi informasi yang diketahui terlebih dahulu, hubungkan dengan aturan atau konsep baku {$subj}, lalu susun jawaban secara runtut.\n".
            "- Keterkaitan Materi: Konsep pada {$meetingLabel} terhubung langsung dengan latihan mandiri, pekerjaan rumah, serta soal asesmen tengah/akhir semester.\n".
            "- Ketelitian Bahasa & Satuan: Pastikan istilah, simbol, satuan, atau bukti yang digunakan selalu jelas dan dapat dipertanggungjawabkan.\n\n".
            "3. Contoh Penerapan Bertahap\n".
            "Kasus Kontekstual: {$example}\n".
            "Langkah 1: Cermati informasi kunci pada permasalahan dan tentukan konsep {$topic} yang relevan.\n".
            "Langkah 2: Terapkan prinsip utama ({$focus}) secara bertahap tanpa melewatkan detail penting.\n".
            "Langkah 3: Periksa kembali kesesuaian hasil akhir dengan pertanyaan dan konteks kehidupan sehari-hari.\n\n".
            "4. Kesalahan Umum yang Perlu Dihindari\n".
            "- Langsung menebak hasil tanpa menuliskan alasan atau langkah analisis yang jelas.\n".
            "- Mengabaikan konteks soal, satuan pengukuran, atau hubungan antar konsep pada pertemuan sebelumnya.\n".
            "- Tidak memeriksa ulang jawaban akhir terhadap logika dan aturan baku {$subj}."
        );

        $glossary = $customDeep['glossary'] ?? (
            "- {$topic}: Pokok bahasan utama {$meetingLabel} pada {$subj} Kelas {$grade}.\n".
            "- Capaian Pembelajaran ({$track['cp_code']}): Kompetensi utuh Fase D yang menjadi rujukan tujuan belajar.\n".
            "- Tujuan Pembelajaran ({$track['tp_code']}): {$track['tp_description']}\n".
            "- Analisis Kontekstual: Cara menerapkan konsep pelajaran pada kasus nyata di lingkungan sekitar."
        );

        $simplified = $customDeep['simplified'] ?? (
            "Langkah 1: Kenali Topiknya\n".
            "Pada {$meetingLabel} ini kita belajar tentang {$topic}. Intinya adalah {$focus}.\n\n".
            "Langkah 2: Pahami Cara Kerjanya\n".
            "- Baca informasi yang diketahui pelan-pelan.\n".
            "- Hubungkan dengan aturan utama pada {$subj}.\n".
            "- Kerjakan satu langkah demi satu langkah agar tidak keliru.\n\n".
            "Langkah 3: Lihat Contoh Nyata\n".
            "Contoh: {$example}\n\n".
            "Langkah 4: Latihan Singkat\n".
            "Coba jelaskan ulang inti {$topic} dengan bahasamu sendiri, tonton video pembelajaran di bawah, lalu kerjakan latihan pertemuan ini."
        );

        $visualGuide = $customDeep['visual'] ?? (
            "Gunakan peta konsep 3 tahap (Konsep Inti -> Prinsip Utama -> Contoh Penerapan) untuk memvisualisasikan {$topic}. ".
            "Tonton video pembelajaran terverifikasi dari {$video['provider']} dengan mengaktifkan fitur subtitle (CC) bila membutuhkan dukungan teks berjalan."
        );

        $review = $customDeep['review'] ?? (
            "Rangkuman: {$topic} menekankan penguasaan {$focus}. Penguasaan yang kuat pada {$meetingLabel} membantu siswa lebih siap menghadapi latihan, PR, serta UTS/UAS.\n\n".
            "Pertanyaan Ulasan:\n".
            "1. Jelaskan dengan bahasamu sendiri apa fokus utama dari materi {$topic}.\n".
            "2. Mengapa contoh berikut relevan dengan konsep ini: {$example}\n".
            "3. Berikan satu contoh penerapan {$topic} lain yang sering kamu jumpai di sekolah atau rumah."
        );

        $standardBody = implode("\n\n", [
            "[INFORMASI MATERI]\n".
            "Jenjang & Fase: SMP / MTs — Kurikulum Merdeka Fase D (Kelas {$grade})\n".
            "Mata Pelajaran: {$subj}\n".
            "Posisi Semester: {$meetingLabel} · {$phasePart}\n".
            "Topik Utama: {$topic}\n".
            "Estimasi Durasi: 2 × 40 menit (80 menit)\n".
            "Prasyarat: Pemahaman konsep dasar {$subj} dari pertemuan atau jenjang sebelumnya.\n".
            'Catatan Kurikulum: Urutan pertemuan disusun progresif agar siswa menguasai fondasi sebelum UTS (Pertemuan 05) dan UAS (Pertemuan 10).',

            "[TUJUAN PEMBELAJARAN]\n".
            "1. Menjelaskan pengertian dan prinsip utama pada materi {$topic} dengan bahasa yang runtut.\n".
            "2. Menganalisis keterkaitan konsep {$focus} dalam berbagai contoh soal dan studi kasus.\n".
            "3. Menerapkan {$topic} untuk memecahkan masalah kontekstual sehari-hari secara tepat.\n".
            "4. Merefleksikan pemahaman melalui latihan mandiri dan diskusi kelas sesuai {$track['tp_code']}.",

            "[PENJELASAN MATERI]\n{$explanation}",

            "[VIDEO PEMBELAJARAN]\n".
            "Judul: {$video['title']}\n".
            "Penyedia: {$video['provider']}\n".
            "URL: {$video['url']}\n".
            "Bahasa: Bahasa Indonesia\n".
            "Caption: Aktifkan tombol CC (Subtitle otomatis YouTube) bila memerlukan teks berjalan.\n".
            "Relevansi: Mendukung pemahaman visual dan audio pada topik {$topic} ({$subj} Kelas {$grade} Kurikulum Merdeka).\n".
            "Ringkasan: {$video['summary']}",

            "[KONSEP KUNCI & GLOSARIUM]\n{$glossary}",

            "[MODE SEDERHANA]\n{$simplified}",

            "[SARAN VISUAL & MEDIA]\n{$visualGuide}",

            "[RANGKUMAN & PERTANYAAN ULASAN]\n{$review}",

            "[REFERENSI KURIKULUM]\n".
            "Kode CP & TP: {$track['cp_code']} / {$track['tp_code']}\n".
            "Buku Teks Rujukan: {$ref}\n".
            "Dasar Regulasi: {$cpReg}\n".
            'Portal Resmi: '.self::KURIKULUM_URL.' dan '.self::SIBI_URL,
        ]);

        return [
            'title' => $topic,
            'description' => "Materi {$meetingLabel} {$subj} Kelas {$grade} (Kurikulum Merdeka Fase D): {$focus}. Dilengkapi pembahasan mendalam, contoh bertahap, glosarium, mode sederhana, dan video pembelajaran terverifikasi.",
            'standard_body' => $standardBody,
            'simplified_body' => $simplified,
        ];
    }

    /**
     * Deep handcrafted supplements for flagship topics (e.g., Math P01-P06, IPA P01-P02, BIND P01, INF P01).
     *
     * @return array{explanation?: string, glossary?: string, simplified?: string, visual?: string, review?: string}
     */
    private function deepTopicSupplement(string $subjectCode, int $meetingNumber): array
    {
        if ($subjectCode === 'MTK' && $meetingNumber === 1) {
            return [
                'explanation' => "1. Landasan Konsep Bilangan Bulat dan Garis Bilangan\n".
                    "Bilangan bulat mencakup seluruh bilangan negatif (..., −4, −3, −2, −1), nol (0), dan bilangan positif (1, 2, 3, 4, ...). Pada garis bilangan horizontal, titik 0 berperan sebagai titik acuan (titik asal). Setiap pergeseran satu satuan ke kanan menaikkan nilai sebesar 1, sedangkan setiap pergeseran satu satuan ke kiri menurunkan nilai sebesar 1.\n\n".
                    "Karena posisi menentukan nilai, bilangan yang berada lebih di kanan selalu bernilai lebih besar. Oleh sebab itu, −2 > −7 meskipun angka 7 tampak lebih besar jika tandanya diabaikan. Jarak suatu bilangan dari titik nol disebut nilai mutlak dan selalu bernilai positif atau nol (contoh: |−7| = 7 dan |7| = 7).\n\n".
                    "2. Aturan Operasi Hitung Bilangan Bulat\n".
                    "- Penjumlahan bertanda sama: Jumlahkan nilai mutlak kedua bilangan, lalu pertahankan tandanya. Contoh: (−6) + (−4) = −10 dan 8 + 5 = 13.\n".
                    "- Penjumlahan bertanda berbeda: Kurangkan nilai mutlak yang lebih besar dengan yang lebih kecil, lalu ikuti tanda bilangan bernilai mutlak lebih besar. Contoh: (−4) + 9 = +5 dan (−11) + 4 = −7.\n".
                    "- Pengurangan sebagai penjumlahan lawan: Mengurangi suatu bilangan sama artinya dengan menambahkan lawannya, yaitu a − b = a + (−b). Contoh: 5 − (−3) = 5 + 3 = 8.\n".
                    "- Perkalian dan pembagian: Dua bilangan bertanda sama menghasilkan nilai positif ((+) × (+) = (+), (−) × (−) = (+)), sedangkan dua bilangan bertanda berbeda menghasilkan nilai negatif ((+) × (−) = (−)).\n\n".
                    "3. Contoh Penerapan Bertahap di Kehidupan Sehari-hari\n".
                    "Kasus A (Suhu Ruang Pendingin): Suhu awal lemari pendingin adalah −4 °C. Setelah pintu dibuka, suhu naik 9 °C. Berapakah suhu sekarang?\n".
                    "Langkah 1: Tandai posisi awal −4 pada garis bilangan (4 satuan di sebelah kiri nol).\n".
                    "Langkah 2: Karena suhu naik 9 °C, geser 9 satuan ke kanan dari −4: melewati nol (4 satuan), lalu lanjut 5 satuan ke kanan.\n".
                    "Langkah 3: Hasil operasi adalah −4 + 9 = 5 °C.\n\n".
                    "Kasus B (Kedalaman Laut): Seorang penyelam berada pada kedalaman 12 meter di bawah permukaan laut (−12 m), lalu naik 5 meter ke arah permukaan.\n".
                    "Langkah 1: Posisi awal = −12 m; pergerakan naik = +5 m.\n".
                    "Langkah 2: Hitung −12 + 5 = −7 m.\n".
                    "Langkah 3: Artinya penyelam kini berada 7 meter di bawah permukaan laut.\n\n".
                    "4. Kesalahan Umum yang Perlu Dihindari\n".
                    "- Mengira −10 lebih besar daripada −3 karena 10 > 3 (selalu cek posisi pada garis bilangan).\n".
                    "- Lupa mengubah tanda saat bertemu pengurangan bilangan negatif seperti 6 − (−2) yang seharusnya menjadi 6 + 2 = 8.\n".
                    "- Tertukar antara aturan tanda penjumlahan dan aturan tanda perkalian.",
                'glossary' => "- Bilangan bulat: Himpunan bilangan negatif, nol, dan bilangan positif tanpa bagian pecahan atau desimal.\n".
                    "- Garis bilangan: Garis lurus bernomor berurutan yang menunjukkan posisi dan perbandingan nilai bilangan dari kiri (kecil) ke kanan (besar).\n".
                    "- Nilai mutlak: Jarak suatu bilangan terhadap titik nol pada garis bilangan; nilainya tidak pernah negatif.\n".
                    "- Lawan bilangan (invers penjumlahan): Pasangan bilangan yang jika dijumlahkan menghasilkan nol, misalnya +7 dan −7.",
                'simplified' => "Langkah 1: Bayangkan Termometer Suhu\n".
                    "Angka di atas nol adalah bilangan positif (+). Angka di bawah nol adalah bilangan negatif (−). Nol (0) berada tepat di tengah.\n\n".
                    "Langkah 2: Bandingkan Posisi Kiri dan Kanan\n".
                    "Pada garis bilangan, semakin ke kanan nilainya semakin besar. Jadi −2 lebih besar daripada −7.\n\n".
                    "Langkah 3: Aturan Cepat Tambah & Kurang\n".
                    "- Tambah angka positif → geser ke kanan.\n".
                    "- Kurang angka positif atau tambah angka negatif → geser ke kiri.\n".
                    "- Kurang bertemu negatif (contoh: 5 − (−3)) → berubah jadi tambah (5 + 3 = 8).\n\n".
                    "Langkah 4: Coba Contoh Suhu\n".
                    "Suhu awal −4 °C lalu naik 9 °C. Dari −4 maju 9 langkah ke kanan → berhenti di +5 °C.",
                'visual' => "Gambar garis bilangan horizontal dari −10 hingga +10 dengan titik 0 ditandai tegas. Gambarkan anak panah melengkung 9 satuan ke kanan dari −4 menuju +5 untuk memvisualisasikan operasi −4 + 9 = 5.",
                'review' => "Rangkuman: Bilangan bulat membantu menyatakan besaran berarah seperti suhu di bawah nol, kedalaman laut, dan selisih transaksi. Kunci utamanya adalah membaca posisi garis bilangan serta ketelitian tanda positif dan negatif.\n\n".
                    "Pertanyaan Ulasan:\n".
                    "1. Mana yang lebih besar antara −8 dan −3? Jelaskan menggunakan garis bilangan.\n".
                    "2. Hitung hasil dari (−12) + 18 − (−4) beserta langkahnya.\n".
                    "3. Jika suhu freezer −6 °C diturunkan lagi 5 °C, berapakah suhu akhir freezer tersebut?",
            ];
        }

        $supplements = [
            'MTK:2' => [
                'explanation' => "1. Pengertian Bilangan Rasional, Pecahan & Desimal\n".
                    "Bilangan rasional adalah setiap bilangan yang dapat dinyatakan dalam bentuk pecahan a/b dengan a, b bilangan bulat dan b ≠ 0. Bentuk ini mencakup pecahan biasa (3/4), pecahan campuran (1 1/2), bilangan desimal berhingga (0,75), serta desimal berulang (0,333... = 1/3).\n\n".
                    "2. Operasi Hitung Pecahan & Desimal\n".
                    "- Pecahan senilai: Mengalikan atau membagi pembilang dan penyebut dengan bilangan bukan nol yang sama tidak mengubah nilai pecahan (contoh: 2/3 = 4/6 = 6/9).\n".
                    "- Penjumlahan & pengurangan: Samakan penyebut terlebih dahulu menggunakan KPK penyebut, lalu jumlahkan/kurangkan pembilangnya.\n".
                    "- Perkalian pecahan: Kalikan pembilang dengan pembilang dan penyebut dengan penyebut ((a/b) × (c/d) = (a×c)/(b×d)).\n".
                    "- Pembagian pecahan: Kalikan dengan kebalikan pecahan pembagi ((a/b) ÷ (c/d) = (a/b) × (d/c)).\n\n".
                    "3. Contoh Penerapan Bertahap\n".
                    "Kasus: Ibu memiliki 2/3 liter sirup lalu membeli lagi 1/6 liter. Berapa total sirup seluruhnya?\n".
                    "Langkah 1: Cari KPK dari 3 dan 6 yaitu 6.\n".
                    "Langkah 2: Ubah 2/3 menjadi 4/6 agar berpenyebut sama.\n".
                    "Langkah 3: Jumlahkan 4/6 + 1/6 = 5/6 liter.\n\n".
                    "4. Kesalahan Umum yang Perlu Dihindari\n".
                    "- Menjumlahkan pembilang dan penyebut secara langsung (2/3 + 1/6 BUKAN 3/9).\n".
                    "- Lupa menyederhanakan hasil akhir ke bentuk pecahan paling sederhana.",
                'glossary' => "- Bilangan rasional: Bilangan berbentuk a/b (b ≠ 0) termasuk pecahan dan desimal.\n- Pembilang & Penyebut: Angka atas (bagian diambil) dan angka bawah (total bagian sama besar).\n- KPK: Kelipatan Persekutuan Terkecil untuk menyamakan penyebut pecahan.",
            ],
            'MTK:6' => [
                'explanation' => "1. Mengenal Unsur Bentuk Aljabar\n".
                    "Bentuk aljabar menggunakan huruf (variabel) untuk mewakili nilai yang belum diketahui atau dapat berubah. Contohnya pada 5x + 3y − 7: huruf x dan y adalah variabel, angka 5 dan 3 adalah koefisien, sedangkan −7 adalah konstanta.\n\n".
                    "2. Suku Sejenis & Penyederhanaan\n".
                    "- Suku sejenis: Suku-suku yang memiliki variabel dan pangkat variabel sama persis (contoh: 5x dan −2x sejenis; 5x dan 5x² tidak sejenis).\n".
                    "- Penjumlahan & pengurangan aljabar: Hanya suku sejenis yang boleh digabungkan dengan menjumlahkan atau mengurangkan koefisiennya.\n".
                    "- Sifat distributif: a(b + c) = ab + ac berguna saat membuka tanda kurung.\n\n".
                    "3. Contoh Penerapan Bertahap\n".
                    "Kasus: Sederhanakan 5x + 3 − 2x + 7.\n".
                    "Langkah 1: Kelompokkan suku sejenis: (5x − 2x) + (3 + 7).\n".
                    "Langkah 2: Hitung masing-masing kelompok: 3x + 10.\n".
                    "Langkah 3: Karena 3x dan 10 tidak sejenis, bentuk paling sederhana adalah 3x + 10.\n\n".
                    "4. Kesalahan Umum yang Perlu Dihindari\n".
                    "- Menggabungkan suku bervariabel dengan konstanta (3x + 10 TIDAK boleh menjadi 13x).\n".
                    "- Melupakan tanda negatif yang melekat di depan suku saat memindahkan posisi.",
                'glossary' => "- Variabel: Simbol huruf pengganti bilangan yang belum diketahui.\n- Koefisien: Bilangan pengali tepat di depan variabel.\n- Konstanta: Bilangan tetap yang tidak memuat variabel.\n- Suku sejenis: Suku dengan variabel dan pangkat yang identik.",
            ],
            'IPA:1' => [
                'explanation' => "1. Hakikat Sains & Cabang Ilmu IPA\n".
                    "Sains adalah proses sistematis mempelajari alam semesta melalui pengamatan, percobaan, dan penalaran berbasis bukti. Di SMP, IPA memadukan Fisika (materi, gerak, energi), Kimia (zat dan perubahannya), Biologi (makhluk hidup & ekosistem), serta Ilmu Bumi & Antariksa.\n\n".
                    "2. Langkah Metode Ilmiah\n".
                    "- Observasi & Rumusan Masalah: Mengamati fenomena lalu menyusun pertanyaan ilmiah yang dapat diuji.\n".
                    "- Hipotesis: Dugaan sementara yang logis berdasarkan pengetahuan awal.\n".
                    "- Merancang Percobaan: Menetapkan variabel bebas (diubah), variabel terikat (diukur), dan variabel kontrol (dibuat sama).\n".
                    "- Analisis Data & Kesimpulan: Menyajikan data tabel/grafik untuk menerima atau merevisi hipotesis.\n\n".
                    "3. Contoh Penerapan Bertahap\n".
                    "Kasus: Menguji pengaruh cahaya matahari terhadap tinggi kecambah kacang hijau.\n".
                    "Langkah 1: Variabel bebas = tempat terang vs tempat gelap.\n".
                    "Langkah 2: Variabel terikat = tinggi batang kecambah (cm) tiap hari selama 7 hari.\n".
                    "Langkah 3: Variabel kontrol = jenis biji, jumlah air, dan media kapas dibuat sama persis.\n\n".
                    "4. Sikap Ilmiah & Keselamatan Laboratorium\n".
                    "- Jujur mencatat data apa adanya meski berbeda dari hipotesis awal.\n".
                    "- Selalu menaati simbol keselamatan laboratorium dan bimbingan guru saat praktikum.",
                'glossary' => "- Hipotesis: Jawaban sementara terhadap rumusan masalah yang perlu diuji eksperimen.\n- Variabel bebas: Faktor yang sengaja diubah peneliti.\n- Variabel terikat: Hasil yang diamati/diukur akibat perubahan variabel bebas.\n- Variabel kontrol: Faktor yang dijaga tetap sama agar percobaan adil.",
            ],
            'BIND:1' => [
                'explanation' => "1. Hakikat dan Tujuan Teks Deskripsi\n".
                    "Teks deskripsi adalah tulisan yang menggambarkan objek, tempat, suasana, atau peristiwa secara konkret dan terperinci sehingga pembaca seolah-olah melihat, mendengar, dan merasakan langsung objek tersebut.\n\n".
                    "2. Struktur Teks Deskripsi\n".
                    "- Identifikasi (Gambaran Umum): Memperkenalkan nama objek, lokasi, dan konteks umum.\n".
                    "- Deskripsi Bagian: Merinci bagian-bagian objek berdasarkan pengamatan pancaindra (warna, ukuran, suara, aroma, suasana).\n".
                    "- Simpulan / Kesan Umum: Menyampaikan kesan menyeluruh penulis terhadap objek.\n\n".
                    "3. Kaidah Kebahasaan & EYD V\n".
                    "- Kata konkret & kalimat perincian: Ubah kalimat umum 'Kelas kami nyaman' menjadi 'Kelas VII B diterangi cahaya matahari pagi melalui jendela kaca lebar dan tertata rapi'.\n".
                    "- Pembedaan kata depan 'di' dan awalan 'di-': Penunjuk tempat ditulis terpisah ('di perpustakaan'), sedangkan kata kerja pasif ditulis serangkai ('dibaca', 'disimpan').\n\n".
                    "4. Contoh Penerapan Bertahap\n".
                    "Kasus: Menulis deskripsi perpustakaan sekolah.\n".
                    "Langkah 1 (Identifikasi): Perpustakaan sekolah terletak di lantai dua dekat taman baca.\n".
                    "Langkah 2 (Deskripsi Bagian): Rak kayu cokelat berjajar rapi berisi buku fiksi dan sains, sementara pendingin udara menjaga ruang tetap sejuk.\n".
                    "Langkah 3 (Kesan): Suasana tenang membuat siswa betah membaca saat jam istirahat.",
                'glossary' => "- Identifikasi: Pembuka yang mengenalkan identitas dan letak objek.\n- Citraan indra: Pilihan kata yang melibatkan penglihatan, pendengaran, atau perabaan.\n- Kalimat perincian: Kalimat penjelas yang mengubah gambaran umum menjadi detail nyata.",
            ],
            'INF:1' => [
                'explanation' => "1. Apa Itu Berpikir Komputasional?\n".
                    "Berpikir komputasional (computational thinking) adalah cara memecahkan persoalan kompleks secara sistematis, logis, dan efisien sehingga langkah penyelesaiannya mudah dijalankan oleh manusia maupun komputer.\n\n".
                    "2. Empat Pilar Berpikir Komputasional\n".
                    "- Dekomposisi: Memecah masalah besar menjadi bagian-bagian kecil yang mudah ditangani.\n".
                    "- Pengenalan Pola: Menemukan kesamaan atau keteraturan yang berulang agar solusi dapat dipakai kembali.\n".
                    "- Abstraksi: Memilih informasi paling penting dan mengabaikan detail yang tidak berpengaruh.\n".
                    "- Algoritma: Menyusun urutan langkah kerja yang jelas, terbatas, dan tidak ambigu.\n\n".
                    "3. Contoh Penerapan Bertahap\n".
                    "Kasus: Menyusun jadwal belajar mingguan menjelang UTS.\n".
                    "Langkah 1 (Dekomposisi): Daftar seluruh mata pelajaran dan topik yang diujikan.\n".
                    "Langkah 2 (Pola & Abstraksi): Kelompokkan mapel hitungan dan bacaan; fokus pada topik tersulit.\n".
                    "Langkah 3 (Algoritma): Tetapkan slot belajar 45 menit per mapel + 10 menit latihan soal secara berurutan.\n\n".
                    "4. Kesalahan Umum yang Perlu Dihindari\n".
                    "- Menulis langkah algoritma yang terlalu samar (misalnya 'kerjakan saja') tanpa urutan jelas.\n".
                    "- Terjebak detail kecil yang tidak relevan sebelum melakukan abstraksi.",
                'glossary' => "- Dekomposisi: Pemecahan masalah besar menjadi sub-masalah kecil.\n- Pengenalan pola: Identifikasi kesamaan aturan pada data atau kejadian.\n- Abstraksi: Penyaringan informasi inti dengan mengabaikan detail tidak relevan.\n- Algoritma: Urutan langkah logis dan terukur untuk menyelesaikan persoalan.",
            ],
            'BING:1' => [
                'explanation' => "1. Polite Greetings & Self-Introduction Expressions\n".
                    "In English, greeting others politely sets a friendly tone for communication. Use 'Good morning/afternoon/evening' for formal situations (with teachers) and 'Hello / Hi, how are you?' with classmates.\n\n".
                    "2. Key Sentence Patterns for Self-Introduction\n".
                    "- Stating Name & Grade: 'Hello, my name is Dirga. I am a seventh-grade student.'\n".
                    "- Stating Origin & Residence: 'I come from Bandung and I live on Jalan Merdeka.'\n".
                    "- Sharing Hobbies & Interests: 'My hobbies are reading science books and playing badminton.'\n".
                    "- Asking Back Politely: 'Nice to meet you. What is your name?'\n\n".
                    "3. Step-by-Step Dialogue Example\n".
                    "Kasus: Memperkenalkan diri di hari pertama kelas VII.\n".
                    "Langkah 1 (Greeting): 'Good morning, everyone.'\n".
                    "Langkah 2 (Identity): 'Let me introduce myself. My name is Dirga, and I am in Class VII B.'\n".
                    "Langkah 3 (Closing): 'I enjoy learning Mathematics and coding. Nice to meet you all!'\n\n".
                    "4. Common Mistakes to Avoid\n".
                    "- Saying 'My name Dirga' without the linking verb 'is' (correct: 'My name is Dirga').\n".
                    "- Confusing 'I am 13 years old' with 'I have 13 years'.",
                'glossary' => "- Greeting: Ungkapan sapaan sopan saat bertemu seseorang.\n- Self-introduction: Perkenalan diri singkat mencakup nama, asal, kelas, dan hobi.\n- Linking verb (to be): Kata kerja penghubung am, is, are.",
            ],
            'IPS:1' => [
                'explanation' => "1. Letak Astronomis dan Letak Geografis Indonesia\n".
                    "Secara astronomis, Indonesia terletak pada 6° LU – 11° LS dan 95° BT – 141° BT sehingga beriklim tropis dan terbagi menjadi tiga zona waktu (WIB, WITA, WIT). Secara geografis, Indonesia berada di posisi silang antara Benua Asia dan Australia serta Samudra Hindia dan Samudra Pasifik.\n\n".
                    "2. Komponen Utama Peta\n".
                    "- Judul & Orientasi (Mata Angin): Menunjukkan isi peta dan arah utara.\n".
                    "- Skala Peta: Perbandingan jarak pada peta dengan jarak sebenarnya di permukaan bumi (contoh: 1 : 500.000).\n".
                    "- Legenda & Simbol: Keterangan arti simbol titik (kota), garis (sungai/jalan), dan warna (ketinggian/kedalaman).\n\n".
                    "3. Contoh Penerapan Bertahap\n".
                    "Kasus: Menghitung jarak sebenarnya jika jarak di peta 4 cm dengan skala 1 : 250.000.\n".
                    "Langkah 1: Jarak sebenarnya = jarak peta × penyebut skala = 4 × 250.000 cm.\n".
                    "Langkah 2: Hasil = 1.000.000 cm.\n".
                    "Langkah 3: Ubah ke kilometer (bagi 100.000) → 10 km.",
                'glossary' => "- Letak astronomis: Posisi wilayah berdasarkan garis lintang dan garis bujur.\n- Letak geografis: Posisi wilayah berdasarkan kenyataan di permukaan bumi.\n- Skala peta: Perbandingan jarak di peta terhadap jarak sebenarnya.",
            ],
            'PPKN:1' => [
                'explanation' => "1. Latar Belakang Pembentukan BPUPKI\n".
                    "Menjelang kemerdekaan Indonesia, Badan Penyelidik Usaha-Usaha Persiapan Kemerdekaan Indonesia (BPUPKI) dibentuk untuk merumuskan dasar negara. Sidang pertama berlangsung pada 29 Mei – 1 Juni 1945 dengan tiga tokoh pengusul utama: Moh. Yamin, Soepomo, dan Ir. Soekarno.\n\n".
                    "2. Perumusan hingga Penetapan Pancasila\n".
                    "- 1 Juni 1945: Ir. Soekarno menyampaikan gagasan lima dasar negara yang diberi nama Pancasila (diperingati sebagai Hari Lahir Pancasila).\n".
                    "- 22 Juni 1945: Panitia Sembilan merumuskan Piagam Jakarta (Jakarta Charter).\n".
                    "- 18 Agustus 1945: PPKI mengesahkan UUD NRI Tahun 1945 dengan rumusan final lima sila Pancasila dalam Pembukaan alinea keempat demi persatuan seluruh bangsa.\n\n".
                    "3. Teladan Musyawarah Para Pendiri Bangsa\n".
                    "Kasus: Perubahan kalimat sila pertama pada 18 Agustus 1945.\n".
                    "Langkah 1: Para tokoh mendengarkan aspirasi wakil rakyat dari Indonesia Timur.\n".
                    "Langkah 2: Mengutamakan persatuan dan keutuhan NKRI di atas kepentingan golongan.\n".
                    "Langkah 3: Menyepakati rumusan 'Ketuhanan Yang Maha Esa' secara mufakat.",
                'glossary' => "- BPUPKI: Badan penyelidik yang merumuskan dasar negara dan rancangan UUD.\n- Panitia Sembilan: Tim kecil perumus Piagam Jakarta.\n- PPKI: Panitia Persiapan Kemerdekaan Indonesia yang mengesahkan Pancasila pada 18 Agustus 1945.",
            ],
            'PABP:1' => [
                'explanation' => "1. Makna Keimanan dan Ketakwaan dalam Kehidupan Pelajar\n".
                    "Keimanan adalah keyakinan teguh di dalam hati yang diucapkan dengan lisan dan diwujudkan melalui perbuatan terpuji. Ketakwaan tercermin dari ketaatan menjalankan perintah Tuhan dan menjauhi larangan-Nya secara sadar meski tidak diawasi orang lain.\n\n".
                    "2. Wujud Nyata Akhlak Mulia di Sekolah\n".
                    "- Kejujuran akademik: Mengerjakan tugas dan ujian dengan kemampuan sendiri.\n".
                    "- Kedisiplinan & tanggung jawab: Hadir tepat waktu, menjaga kebersihan kelas, dan menepati janji.\n".
                    "- Empati & toleransi: Menghormati perbedaan latar belakang dan membantu teman yang kesulitan.\n\n".
                    "3. Contoh Penerapan Bertahap\n".
                    "Kasus: Menemukan dompet teman yang terjatuh di halaman sekolah.\n".
                    "Langkah 1: Mengamankan barang temuan tanpa membuka isinya secara sembarangan.\n".
                    "Langkah 2: Melaporkan kepada guru piket atau wali kelas agar diumumkan.\n".
                    "Langkah 3: Mengembalikan utuh kepada pemiliknya sebagai wujud sifat amanah.",
                'glossary' => "- Iman: Keyakinan dalam hati yang dibuktikan lewat ucapan dan perbuatan.\n- Takwa: Kesadaran menjalankan kebaikan dan menjauhi keburukan di mana pun berada.\n- Amanah: Sikap dapat dipercaya dalam menjaga titipan dan tanggung jawab.",
            ],
            'PJOK:1' => [
                'explanation' => "1. Mengapa Pemanasan Wajib Sebelum Berolahraga?\n".
                    "Pemanasan (warm-up) selama 5–10 menit secara bertahap menaikkan suhu otot, melancarkan aliran darah, dan melumasi persendian sehingga risiko cedera seperti kram atau terkilir berkurang drastis.\n\n".
                    "2. Perbedaan Peregangan Dinamis dan Statis\n".
                    "- Peregangan dinamis (sebelum inti): Gerakan aktif terkontrol seperti jalan di tempat, ayunan lengan, dan putaran bahu untuk menyiapkan otot.\n".
                    "- Pendinginan & peregangan statis (setelah inti): Menahan posisi regangan 15–30 detik sambil mengatur napas agar detak jantung turun perlahan.\n\n".
                    "3. Contoh Urutan Pemanasan Aman 7 Menit\n".
                    "Langkah 1: Jalan cepat / jogging ringan 2 menit.\n".
                    "Langkah 2: Mobilisasi sendi leher, bahu, pinggang, lutut, dan pergelangan kaki 3 menit.\n".
                    "Langkah 3: Gerakan dinamis ringan menyesuaikan cabang olahraga 2 menit.",
                'glossary' => "- Pemanasan (warm-up): Aktivitas bertahap sebelum latihan inti untuk mencegah cedera.\n- Peregangan dinamis: Peregangan disertai gerakan aktif terkontrol.\n- Pendinginan (cool-down): Gerakan ringan pascaolahraga untuk memulihkan detak jantung.",
            ],
            'SENI:1' => [
                'explanation' => "1. Enam Unsur Pokok Seni Rupa\n".
                    "Setiap karya visual (gambar, poster, lukisan, desain digital) tersusun dari unsur dasar: titik, garis (lurus, lengkung, tegas, tipis), bidang/bentuk, warna, tekstur (kesan permukaan halus/kasar), serta gelap-terang (value) yang menciptakan ilusi volume.\n\n".
                    "2. Teori Warna Dasar\n".
                    "- Warna primer: Merah, kuning, dan biru (tidak dapat dihasilkan dari campuran warna lain).\n".
                    "- Warna sekunder: Hasil campuran dua warna primer (biru + kuning = hijau; merah + kuning = jingga; merah + biru = ungu).\n".
                    "- Kontras warna: Perbedaan terang-gelap yang membuat objek utama dan teks poster mudah dibaca.\n\n".
                    "3. Contoh Penerapan Bertahap\n".
                    "Kasus: Membuat sketsa buah apel di atas meja.\n".
                    "Langkah 1: Tentukan proporsi bentuk dasar menggunakan garis tipis.\n".
                    "Langkah 2: Tentukan arah sumber cahaya untuk membedakan sisi terang dan bayangan.\n".
                    "Langkah 3: Berikan arsiran bertahap (gelap-terang) agar apel tampak bervolume tiga dimensi.",
                'glossary' => "- Unsur rupa: Elemen pembentuk karya visual (titik, garis, bentuk, warna, tekstur, gelap-terang).\n- Warna primer: Warna dasar merah, kuning, dan biru.\n- Gelap-terang (value): Tingkat pencahayaan pada objek yang membentuk kesan ruang.",
            ],
            'KAI:1' => [
                'explanation' => "1. Apa Itu Koding dan Urutan Instruksi (Sequence)?\n".
                    "Koding adalah proses menerjemahkan langkah penyelesaian masalah (algoritma) menjadi perintah terstruktur yang dipahami komputer. Komputer mengeksekusi instruksi secara berurutan (sequence) dari atas ke bawah secara persis tanpa menebak maksud penulis.\n\n".
                    "2. Siklus Input → Proses → Output\n".
                    "- Masukan (Input): Data yang diterima program (misalnya angka nilai ujian atau klik tombol).\n".
                    "- Proses (Process): Pengolahan data menggunakan aturan logika, perhitungan, atau percabangan.\n".
                    "- Keluaran (Output): Hasil yang ditampilkan kepada pengguna (teks, grafik, atau suara).\n\n".
                    "3. Contoh Penerapan Bertahap\n".
                    "Kasus: Program sederhana menghitung luas persegi panjang.\n".
                    "Langkah 1 (Input): Baca nilai panjang = 8 dan lebar = 5.\n".
                    "Langkah 2 (Proses): Hitung luas = panjang × lebar (8 × 5 = 40).\n".
                    "Langkah 3 (Output): Tampilkan 'Luas persegi panjang = 40 cm²'.",
                'glossary' => "- Sequence (Urutan): Eksekusi perintah program satu per satu dari awal hingga akhir.\n- Input/Output: Data masukan yang diberikan ke program dan hasil keluaran yang dihasilkan.\n- Debugging: Proses mencari dan memperbaiki kesalahan logika atau penulisan kode.",
            ],
        ];

        $key = "{$subjectCode}:{$meetingNumber}";
        return $supplements[$key] ?? [];
    }

    /**
     * Returns a 100% live-verified YouTube educational video (verified via YouTube oEmbed)
     * matched to each subject and meeting topic.
     *
     * @return array{title: string, provider: string, url: string, summary: string}
     */
    private function verifiedVideoForTopic(string $subjectCode, int $meetingNumber, string $topic): array
    {
        $catalog = [
            'MTK' => [
                1 => [
                    'title' => 'Jenis-Jenis Bilangan dan Pengenalan Bilangan Bulat - Part 1 Bilangan Bulat 2023 - Matematika SMP',
                    'provider' => 'Le GuruLes (YouTube Edukasi Matematika SMP)',
                    'url' => 'https://www.youtube.com/watch?v=W5BRnhGJoaw',
                    'summary' => 'Mengulas jenis-jenis bilangan, posisi bilangan bulat negatif dan positif pada garis bilangan, serta cara membandingkan dan mengurutkan bilangan bulat.',
                ],
                2 => [
                    'title' => 'Bilangan Bulat (2) - Penjumlahan Bilangan Bulat, Pengurangan Bilangan Bulat - Matematika SMP',
                    'provider' => 'Le GuruLes (YouTube Edukasi Matematika SMP)',
                    'url' => 'https://www.youtube.com/watch?v=BUmPeO5qTw0',
                    'summary' => 'Membahas aturan penjumlahan, pengurangan, dan contoh soal bertahap operasi hitung bilangan untuk siswa SMP.',
                ],
                3 => [
                    'title' => 'Rasio (Perbandingan): Matematika Kelas 7 SMP',
                    'provider' => 'Sigma Smart Study (YouTube Matematika SMP)',
                    'url' => 'https://www.youtube.com/watch?v=R833NLk3vZU',
                    'summary' => 'Menjelaskan konsep rasio, penyederhanaan perbandingan dua besaran, dan penerapannya dalam soal cerita sehari-hari.',
                ],
                6 => [
                    'title' => 'Bentuk Aljabar (1) - Pengenalan Aljabar, Bentuk Aljabar, Mengurutkan Aljabar - Matematika SMP',
                    'provider' => 'Le GuruLes (YouTube Edukasi Matematika SMP)',
                    'url' => 'https://www.youtube.com/watch?v=eW7LZDdXhLo',
                    'summary' => 'Mengenalkan variabel, koefisien, konstanta, suku sejenis, serta cara menyusun dan menyederhanakan bentuk aljabar.',
                ],
                7 => [
                    'title' => 'Penyelesaian Persamaan Linear Satu Variabel - Part 2 PLSV - Matematika Kelas 7',
                    'provider' => 'Le GuruLes (YouTube Edukasi Matematika SMP)',
                    'url' => 'https://www.youtube.com/watch?v=BaRTjK0GMRo',
                    'summary' => 'Mendemonstrasikan langkah sistematis menyelesaikan Persamaan Linear Satu Variabel (PLSV) dan mengecek kebenaran solusi.',
                ],
                'default' => [
                    'title' => 'Sistem Persamaan Linear & Pemecahan Masalah Matematika SMP',
                    'provider' => 'Seekor Lebah (YouTube Pembelajaran Matematika SMP)',
                    'url' => 'https://www.youtube.com/watch?v=6blFBrVKcyA',
                    'summary' => 'Membahas strategi pemodelan masalah matematika SMP secara runtut dari informasi soal hingga verifikasi jawaban.',
                ],
            ],
            'IPA' => [
                1 => [
                    'title' => 'BAB 1 Hakikat Ilmu Sains dan Metode Ilmiah: Apa Itu Sains? IPA Kelas 7 Kurikulum Merdeka',
                    'provider' => 'Anita Fitria (YouTube Pembelajaran IPA SMP)',
                    'url' => 'https://www.youtube.com/watch?v=1ImZIdmywTc',
                    'summary' => 'Menguraikan hakikat sains, cabang ilmu IPA, sikap ilmiah, dan langkah-langkah metode ilmiah untuk siswa SMP.',
                ],
                2 => [
                    'title' => 'BAB 1 Pengukuran | Hakikat Ilmu Sains dan Metode Ilmiah IPA Kelas 7 Kurikulum Merdeka',
                    'provider' => 'Anita Fitria (YouTube Pembelajaran IPA SMP)',
                    'url' => 'https://www.youtube.com/watch?v=u91YZML2QFU',
                    'summary' => 'Menjelaskan besaran pokok, satuan internasional (SI), pembacaan alat ukur, dan pencatatan hasil pengamatan ilmiah.',
                ],
                'default' => [
                    'title' => 'Klasifikasi Makhluk Hidup | IPA Kelas VII SMP Kurikulum Merdeka',
                    'provider' => 'DN Channel (YouTube Pembelajaran IPA SMP)',
                    'url' => 'https://www.youtube.com/watch?v=8N1vZI9Z8wo',
                    'summary' => 'Membahas ciri makhluk hidup, pengelompokan ilmiah, serta pengamatan fenomena IPA secara terstruktur.',
                ],
            ],
            'BIND' => [
                1 => [
                    'title' => 'Bahasa Indonesia Kelas VII | Teks Deskripsi | Kurikulum Merdeka',
                    'provider' => 'Fitra Noviandara (YouTube Bahasa Indonesia SMP)',
                    'url' => 'https://www.youtube.com/watch?v=YTvFJQRUxS4',
                    'summary' => 'Mengulas pengertian, tujuan, ciri, struktur teks, dan kebahasaan teks deskripsi Kurikulum Merdeka.',
                ],
                'default' => [
                    'title' => 'Materi Teks Deskripsi & Kaidah Kebahasaan | Bahasa Indonesia Kelas 7 Kurikulum Merdeka',
                    'provider' => 'Feni Afriani (YouTube Pembelajaran Bahasa Indonesia SMP)',
                    'url' => 'https://www.youtube.com/watch?v=IB18q5r-YLY',
                    'summary' => 'Menjelaskan struktur paragraf, pemilihan kata konkret, ejaan baku, dan keterampilan menyusun teks berbahasa Indonesia yang baik.',
                ],
            ],
            'BING' => [
                1 => [
                    'title' => 'Belajar Bahasa Inggris: Greeting and Introduction - Kelas 7 SMP Kurikulum Merdeka',
                    'provider' => 'DT 4 Lesson (YouTube Bahasa Inggris SMP)',
                    'url' => 'https://www.youtube.com/watch?v=PMtoRc5vS10',
                    'summary' => 'Mempraktikkan ungkapan sapaan (greetings), perkenalan diri, pelafalan, dan percakapan sehari-hari berbahasa Inggris.',
                ],
                'default' => [
                    'title' => 'Bahasa Inggris Kelas 7 SMP Chapter 1 About Me | Kurikulum Merdeka',
                    'provider' => "Lulu's Learning (YouTube Bahasa Inggris SMP)",
                    'url' => 'https://www.youtube.com/watch?v=_yo1sZhHgp4',
                    'summary' => 'Membahas kosakata, tata bahasa dasar, dan latihan komunikasi buku English for Nusantara Kurikulum Merdeka.',
                ],
            ],
            'IPS' => [
                'default' => [
                    'title' => 'IPS Kelas 7: Aktivitas Kegiatan Ekonomi | Kurikulum Merdeka',
                    'provider' => 'BIMBEL ONLINE (YouTube Pembelajaran IPS SMP)',
                    'url' => 'https://www.youtube.com/watch?v=bFD_rYz6-Kc',
                    'summary' => 'Menjelaskan keterkaitan aktivitas ekonomi, interaksi sosial, dan dinamika kehidupan masyarakat Indonesia pada materi IPS SMP.',
                ],
            ],
            'PPKN' => [
                'default' => [
                    'title' => 'Rangkuman Materi Bab 3 Patuh Terhadap Norma - Pendidikan Pancasila Kelas 7 Kurikulum Merdeka',
                    'provider' => 'Indra Edu (YouTube Pendidikan Pancasila SMP)',
                    'url' => 'https://www.youtube.com/watch?v=HaZVnZsYV-o',
                    'summary' => 'Mengulas nilai-nilai Pancasila, macam-macam norma dalam masyarakat, serta penerapannya di lingkungan sekolah dan warga negara.',
                ],
            ],
            'INF' => [
                'default' => [
                    'title' => 'Berpikir Komputasional | Informatika Kelas 7 Bagian 1',
                    'provider' => 'Ayootech (YouTube Pembelajaran Informatika SMP)',
                    'url' => 'https://www.youtube.com/watch?v=PI4Sl0Yhe-E',
                    'summary' => 'Memaparkan empat pilar berpikir komputasional (dekomposisi, pola, abstraksi, algoritma) dan penerapannya pada Informatika SMP.',
                ],
            ],
            'PABP' => [
                'default' => [
                    'title' => '10 Poin Penting Materi PAI Kelas 7 Bab 1-5 Kurikulum Merdeka',
                    'provider' => 'hammad (YouTube Pembelajaran PAI SMP)',
                    'url' => 'https://www.youtube.com/watch?v=ccA2ctC8XjU',
                    'summary' => 'Merangkum nilai keimanan, akhlak mulia, kejujuran, ibadah, dan keteladanan perilaku terpuji bagi pelajar SMP.',
                ],
            ],
            'PJOK' => [
                'default' => [
                    'title' => 'Rangkuman Materi PJOK Kelas 7 Kurikulum Merdeka Bab 1 Meningkatkan Keterampilan Gerak',
                    'provider' => 'Indra Edu (YouTube Pembelajaran PJOK SMP)',
                    'url' => 'https://www.youtube.com/watch?v=jO1VtRPpvrI',
                    'summary' => 'Menjelaskan keterampilan gerak dasar, pemanasan aman, kebugaran jasmani, dan penerapan gaya hidup aktif serta sehat.',
                ],
            ],
            'SENI' => [
                'default' => [
                    'title' => 'Konsep Menggambar, Unsur-Unsur Rupa, Prinsip-Prinsip Komposisi | Seni Rupa Kelas 7 Kurikulum Merdeka',
                    'provider' => 'Ani Rahayuningsih SPd (YouTube Seni Rupa SMP)',
                    'url' => 'https://www.youtube.com/watch?v=4H_XxCuNzVY',
                    'summary' => 'Membahas unsur seni rupa (titik, garis, bentuk, warna) dan prinsip komposisi visual untuk berkarya seni dan prakarya.',
                ],
            ],
            'KAI' => [
                'default' => [
                    'title' => 'Pengenalan Koding dan Berpikir Komputasional | KKA Kelas 7',
                    'provider' => 'Anita Fitria (YouTube Koding & Kecerdasan Artifisial SMP)',
                    'url' => 'https://www.youtube.com/watch?v=U5B3ar_vtKI',
                    'summary' => 'Mengenalkan dasar pemrograman terstruktur, logika komputasional, dan pemanfaatan kecerdasan artifisial secara bijak bagi siswa SMP.',
                ],
            ],
        ];

        $group = $catalog[$subjectCode] ?? $catalog['INF'];
        $entry = $group[$meetingNumber] ?? $group['default'];

        return [
            'title' => $entry['title'],
            'provider' => $entry['provider'],
            'url' => $entry['url'],
            'summary' => "{$entry['summary']} (Relevan untuk topik {$topic}).",
        ];
    }

    /**
     * Non-destructively upgrades any pre-existing published materials that still use
     * short Markdown (`## `) or lack a verified `[VIDEO PEMBELAJARAN]` section.
     */
    private function upgradeLegacyMaterials(School $school): void
    {
        $legacyMaterials = LearningMaterial::query()
            ->with(['classSubject.subject', 'classSubject.classroom'])
            ->where('school_id', $school->id)
            ->where('content_type', 'text')
            ->where(function ($q): void {
                $q->where('body', 'not like', '%[VIDEO PEMBELAJARAN]%')
                    ->orWhere('body', 'like', '%## %');
            })
            ->get();

        foreach ($legacyMaterials as $material) {
            $subjectCode = strtoupper((string) ($material->classSubject?->subject?->code ?? 'INF'));
            $canonicalCode = match ($subjectCode) {
                'BIN' => 'BIND',
                'BIG' => 'BING',
                'PP' => 'PPKN',
                'PAI' => 'PABP',
                'SBDP' => 'SENI',
                default => $subjectCode,
            };
            $subjectName = (string) ($material->classSubject?->subject?->name ?? 'Pembelajaran SMP');
            $grade = (string) ($material->classSubject?->classroom?->grade_level ?? 'VII');
            $video = $this->verifiedVideoForTopic($canonicalCode, 1, $material->title);

            $videoBlock = "[VIDEO PEMBELAJARAN]\n".
                "Judul: {$video['title']}\n".
                "Penyedia: {$video['provider']}\n".
                "URL: {$video['url']}\n".
                "Bahasa: Bahasa Indonesia\n".
                "Caption: Aktifkan tombol CC (Subtitle otomatis YouTube) bila memerlukan teks berjalan.\n".
                "Relevansi: Mendukung pemahaman visual dan audio pada topik {$material->title} ({$subjectName} Kelas {$grade} Kurikulum Merdeka).\n".
                "Ringkasan: {$video['summary']}";

            $body = (string) $material->body;

            // Case 1: Already structured with [PENJELASAN MATERI] — inject [VIDEO PEMBELAJARAN] right after it.
            if (str_contains($body, '[PENJELASAN MATERI]') && ! str_contains($body, '[VIDEO PEMBELAJARAN]')) {
                if (str_contains($body, '[KONSEP KUNCI & GLOSARIUM]')) {
                    $material->body = str_replace(
                        '[KONSEP KUNCI & GLOSARIUM]',
                        "{$videoBlock}\n\n[KONSEP KUNCI & GLOSARIUM]",
                        $body,
                    );
                } else {
                    $material->body = trim($body)."\n\n{$videoBlock}";
                }
                $material->save();
                continue;
            }

            // Case 2: Old short `## ` markdown material — upgrade to full rich 8-section editorial body.
            $trackStub = [
                'code' => $canonicalCode,
                'name' => $subjectName,
                'cp_code' => "CP-{$canonicalCode}-D",
                'cp_description' => "Menguasai konsep inti {$subjectName} Kurikulum Merdeka Fase D secara runtut dan aplikatif.",
                'tp_code' => "TP-{$canonicalCode}.1",
                'tp_description' => "Memahami dan menerapkan materi {$material->title} dalam kehidupan sehari-hari.",
            ];
            $topicStub = [
                'title' => $material->title,
                'focus' => trim((string) $material->description) ?: "Memahami konsep inti {$material->title}",
                'example' => "Penerapan langsung {$material->title} pada persoalan nyata siswa SMP Kelas {$grade}.",
            ];
            $ref = "Buku {$subjectName} SMP/MTs Kelas {$grade} Kurikulum Merdeka — Kemendikdasmen (".self::SIBI_URL.')';
            $meetingNum = str_contains(strtolower($material->title), 'aljabar') ? 6 : 1;
            $composed = $this->composeRichMaterial($trackStub, $topicStub, $grade, $subjectName, $ref, $meetingNum);

            $material->description = $composed['description'];
            $material->body = $composed['standard_body'];
            $material->save();
        }
    }

    /**
     * Generates 10 unique, multi-type, multi-difficulty questions per grade + subject.
     *
     * @param  array<string, mixed>  $track
     * @return array<int, array<string, mixed>>
     */
    private function buildQuestionBankForTrack(array $track, string $grade): array
    {
        $questions = $track['seed_questions'] ?? [];
        $topics = $track['topics'];

        // Ensure at least 10 distinct questions per subject so Practice (2) + Quiz (2) + UTS (2) + Practice (2) + UAS (2) have ZERO repeats.
        $idx = 0;
        while (count($questions) < 10) {
            $topic = $topics[$idx % count($topics)];
            $num = count($questions) + 1;
            $type = match ($num % 3) {
                1 => 'multiple_choice',
                2 => 'true_false',
                default => 'short_answer',
            };
            $difficulty = match ($num % 3) {
                1 => 'easy',
                2 => 'medium',
                default => 'hard',
            };

            if ($type === 'multiple_choice') {
                $questions[] = [
                    'topic' => $topic['title'],
                    'type' => 'multiple_choice',
                    'difficulty' => $difficulty,
                    'prompt' => "[{$track['code']}-{$grade} #{$num}] Manakah pernyataan yang paling tepat mengenai {$topic['title']}?",
                    'options' => [
                        ['label' => $topic['focus'], 'is_correct' => true],
                        ['label' => "Topik ini tidak memiliki keterkaitan dengan {$track['name']}", 'is_correct' => false],
                        ['label' => 'Hanya berlaku di luar konteks pembelajaran sekolah', 'is_correct' => false],
                        ['label' => 'Tidak memerlukan langkah analisis atau pembuktian', 'is_correct' => false],
                    ],
                    'answer_key' => $topic['focus'],
                    'explanation' => "Fokus utama {$topic['title']} adalah: {$topic['focus']}.",
                    'points' => 20,
                ];
            } elseif ($type === 'true_false') {
                $questions[] = [
                    'topic' => $topic['title'],
                    'type' => 'true_false',
                    'difficulty' => $difficulty,
                    'prompt' => "[{$track['code']}-{$grade} #{$num}] Benar atau Salah: {$topic['example']}",
                    'answer_key' => 'Benar',
                    'explanation' => "Pernyataan tersebut merupakan contoh penerapan yang tepat pada materi {$topic['title']}.",
                    'points' => 20,
                ];
            } else {
                $questions[] = [
                    'topic' => $topic['title'],
                    'type' => 'short_answer',
                    'difficulty' => $difficulty,
                    'prompt' => "[{$track['code']}-{$grade} #{$num}] Jelaskan secara singkat inti penerapan materi {$topic['title']} pada {$track['name']} Kelas {$grade}.",
                    'answer_key' => $topic['focus'],
                    'explanation' => "Jawaban yang diharapkan mencakup: {$topic['focus']}.",
                    'points' => 20,
                ];
            }
            $idx++;
        }

        return $questions;
    }

    /**
     * All 11 SMP Kurikulum Merdeka Fase D subjects with grade-appropriate topics.
     *
     * @return array<int, array<string, mixed>>
     */
    private function subjectTracks(string $grade): array
    {
        $gNum = match ($grade) {
            'VII' => '7',
            'VIII' => '8',
            default => '9',
        };

        return [
            [
                'code' => 'MTK',
                'name' => 'Matematika',
                'cp_code' => "CP-MTK-D-{$gNum}",
                'cp_description' => 'Peserta didik mengoperasikan bilangan, aljabar, geometri, dan statistika dalam pemecahan masalah nyata.',
                'tp_code' => "TP-MTK-{$gNum}.1",
                'tp_description' => "Menyelesaikan persoalan bilangan, aljabar, dan geometri Kelas {$grade}.",
                'reference_label' => "Buku Matematika SMP/MTs Kelas {$grade} Kurikulum Merdeka — Kemendikdasmen",
                'reference_url' => self::SIBI_URL,
                'topics' => [
                    ['title' => 'Bilangan Bulat & Garis Bilangan', 'focus' => 'Membandingkan dan mengoperasikan bilangan bulat negatif, nol, dan positif', 'example' => 'Suhu -4°C yang naik 9°C menjadi 5°C (-4 + 9 = 5).'],
                    ['title' => 'Bilangan Rasional & Pecahan', 'focus' => 'Menyamakan penyebut, pecahan senilai, dan desimal dalam kehidupan sehari-hari', 'example' => '2/3 + 1/6 = 4/6 + 1/6 = 5/6.'],
                    ['title' => 'Rasio & Perbandingan Senilai', 'focus' => 'Menghitung skala peta, resep, dan perbandingan senilai/berbalik nilai', 'example' => 'Perbandingan 12 : 18 disederhanakan menjadi 2 : 3.'],
                    ['title' => 'Pemecahan Masalah Aritmetika Sosial', 'focus' => 'Menghitung harga beli, jual, diskon, dan persentase untung/rugi', 'example' => 'Diskon 20% untuk barang Rp50.000 adalah Rp10.000 sehingga harga bayar Rp40.000.'],
                    ['title' => 'Bentuk Aljabar & Suku Sejenis', 'focus' => 'Mengenal variabel, koefisien, konstanta, dan penyederhanaan suku sejenis', 'example' => '5x + 3 - 2x + 7 = 3x + 10.'],
                    ['title' => 'Persamaan Linear Satu Variabel', 'focus' => 'Menentukan nilai variabel yang memenuhi persamaan linear', 'example' => 'Jika 3a - 4 = 11 maka 3a = 15 sehingga a = 5.'],
                    ['title' => 'Garis, Sudut & Bangun Datar', 'focus' => 'Menghitung sudut berpelurus, berpenyiku, luas, dan keliling bangun datar', 'example' => 'Dua sudut saling berpelurus memiliki jumlah 180°.'],
                    ['title' => 'Penyajian Data & Diagram', 'focus' => 'Membaca tabel frekuensi, diagram batang, dan rata-rata sederhana', 'example' => 'Rata-rata dari nilai 70, 80, dan 90 adalah 80.'],
                ],
                'seed_questions' => [
                    [
                        'topic' => 'Bilangan Bulat & Garis Bilangan',
                        'type' => 'multiple_choice',
                        'difficulty' => 'easy',
                        'prompt' => 'Suhu ruang pendingin awalnya -4°C lalu dinaikkan 9°C. Berapakah suhu ruang pendingin sekarang?',
                        'options' => [
                            ['label' => '5°C', 'is_correct' => true],
                            ['label' => '-5°C', 'is_correct' => false],
                            ['label' => '13°C', 'is_correct' => false],
                            ['label' => '-13°C', 'is_correct' => false],
                        ],
                        'answer_key' => '5°C',
                        'explanation' => '-4 + 9 = 5°C.',
                        'points' => 20,
                    ],
                    [
                        'topic' => 'Bilangan Bulat & Garis Bilangan',
                        'type' => 'true_false',
                        'difficulty' => 'easy',
                        'prompt' => 'Hasil perkalian dua bilangan bulat negatif selalu bernilai positif.',
                        'answer_key' => 'Benar',
                        'explanation' => 'Sifat perkalian bilangan bulat: (-) × (-) = (+).',
                        'points' => 20,
                    ],
                    [
                        'topic' => 'Bilangan Rasional & Pecahan',
                        'type' => 'multiple_choice',
                        'difficulty' => 'medium',
                        'prompt' => 'Hasil dari 2/3 + 1/6 dalam bentuk pecahan paling sederhana adalah…',
                        'options' => [
                            ['label' => '5/6', 'is_correct' => true],
                            ['label' => '3/9', 'is_correct' => false],
                            ['label' => '1/2', 'is_correct' => false],
                            ['label' => '7/6', 'is_correct' => false],
                        ],
                        'answer_key' => '5/6',
                        'explanation' => '4/6 + 1/6 = 5/6.',
                        'points' => 20,
                    ],
                    [
                        'topic' => 'Bentuk Aljabar & Suku Sejenis',
                        'type' => 'short_answer',
                        'difficulty' => 'medium',
                        'prompt' => 'Sederhanakan bentuk aljabar 5x + 3 - 2x + 7.',
                        'answer_key' => '3x + 10',
                        'explanation' => '(5x - 2x) + (3 + 7) = 3x + 10.',
                        'points' => 20,
                    ],
                    [
                        'topic' => 'Persamaan Linear Satu Variabel',
                        'type' => 'multiple_choice',
                        'difficulty' => 'hard',
                        'prompt' => 'Jika 3a - 4 = 11, maka nilai a adalah…',
                        'options' => [
                            ['label' => '5', 'is_correct' => true],
                            ['label' => '3', 'is_correct' => false],
                            ['label' => '7', 'is_correct' => false],
                            ['label' => '15', 'is_correct' => false],
                        ],
                        'answer_key' => '5',
                        'explanation' => '3a = 15, sehingga a = 5.',
                        'points' => 20,
                    ],
                ],
            ],
            [
                'code' => 'IPA',
                'name' => 'Ilmu Pengetahuan Alam',
                'cp_code' => "CP-IPA-D-{$gNum}",
                'cp_description' => 'Peserta didik melakukan pengukuran fisis, memahami zat, energi, sel, serta ekosistem secara ilmiah.',
                'tp_code' => "TP-IPA-{$gNum}.1",
                'tp_description' => "Menerapkan metode ilmiah, pengukuran SI, dan analisis fenomena alam Kelas {$grade}.",
                'reference_label' => "Buku IPA SMP/MTs Kelas {$grade} Kurikulum Merdeka — Kemendikdasmen",
                'reference_url' => self::SIBI_URL,
                'topics' => [
                    ['title' => 'Hakikat Sains & Metode Ilmiah', 'focus' => 'Merumuskan masalah, hipotesis, variabel percobaan, dan kesimpulan ilmiah', 'example' => 'Menguji pengaruh intensitas cahaya terhadap pertumbuhan kecambah.'],
                    ['title' => 'Pengukuran Besaran Pokok & Satuan SI', 'focus' => 'Menggunakan mistar, neraca, stopwatch, dan termometer dengan satuan SI', 'example' => 'Satuan SI untuk panjang adalah meter (m) dan massa adalah kilogram (kg).'],
                    ['title' => 'Wujud Zat & Model Partikel', 'focus' => 'Membedakan susunan partikel zat padat, cair, dan gas', 'example' => 'Partikel zat padat tersusun sangat rapat sehingga bentuknya tetap.'],
                    ['title' => 'Perubahan Fisika & Perubahan Kimia', 'focus' => 'Mengidentifikasi perubahan wujud tanpa zat baru vs reaksi pembentuk zat baru', 'example' => 'Es mencair adalah perubahan fisika, sedangkan kayu terbakar menjadi abu adalah perubahan kimia.'],
                    ['title' => 'Suhu, Kalor & Pemuaian', 'focus' => 'Memahami perpindahan kalor secara konduksi, konveksi, dan radiasi', 'example' => 'Celah pada rel kereta api memberi ruang pemuaian saat suhu siang tinggi.'],
                    ['title' => 'Gerak Lurus & Gaya', 'focus' => 'Menghitung kelajuan rata-rata serta memahami Hukum Newton', 'example' => 'Kelajuan = jarak dibagi waktu (v = s / t).'],
                    ['title' => 'Klasifikasi Makhluk Hidup & Sel', 'focus' => 'Mengenali ciri makhluk hidup, kunci dikotomi, dan organel sel', 'example' => 'Kloroplas pada sel tumbuhan berperan dalam proses fotosintesis.'],
                    ['title' => 'Ekosistem & Pelestarian Lingkungan', 'focus' => 'Menganalisis rantai makanan, interaksi biotik-abiotik, dan konservasi', 'example' => 'Tumbuhan hijau berperan sebagai produsen dalam rantai makanan.'],
                ],
                'seed_questions' => [
                    [
                        'topic' => 'Pengukuran Besaran Pokok & Satuan SI',
                        'type' => 'multiple_choice',
                        'difficulty' => 'easy',
                        'prompt' => 'Satuan Internasional (SI) untuk besaran pokok massa adalah…',
                        'options' => [
                            ['label' => 'Kilogram (kg)', 'is_correct' => true],
                            ['label' => 'Gram (g)', 'is_correct' => false],
                            ['label' => 'Meter (m)', 'is_correct' => false],
                            ['label' => 'Sekon (s)', 'is_correct' => false],
                        ],
                        'answer_key' => 'Kilogram (kg)',
                        'explanation' => 'Satuan SI massa adalah kilogram (kg).',
                        'points' => 20,
                    ],
                ],
            ],
            [
                'code' => 'BIND',
                'name' => 'Bahasa Indonesia',
                'cp_code' => "CP-BIN-D-{$gNum}",
                'cp_description' => 'Peserta didik memahami, menganalisis, dan memproduksi berbagai jenis teks lisan maupun tulis secara santun dan efektif.',
                'tp_code' => "TP-BIN-{$gNum}.1",
                'tp_description' => "Menganalisis struktur dan kebahasaan teks deskripsi, prosedur, berita, dan persuasi Kelas {$grade}.",
                'reference_label' => "Buku Bahasa Indonesia SMP/MTs Kelas {$grade} Kurikulum Merdeka — Kemendikdasmen",
                'reference_url' => self::SIBI_URL,
                'topics' => [
                    ['title' => 'Struktur Teks Deskripsi', 'focus' => 'Mengenali identifikasi, deskripsi bagian, dan simpulan/kesan', 'example' => 'Paragraf deskripsi melukiskan suasana perpustakaan sekolah secara rinci.'],
                    ['title' => 'Kebahasaan & Kata Konkret', 'focus' => 'Menggunakan kata konkret, kalimat perincian, dan majas personifikasi', 'example' => 'Angin pagi menyapa dedaunan di halaman sekolah.'],
                    ['title' => 'Puisi Rakyat & Cerita Fantasi', 'focus' => 'Memahami pantun, gurindam, dan alur cerita imajinatif', 'example' => 'Pantun bersajak a-b-a-b dengan dua baris sampiran dan dua baris isi.'],
                    ['title' => 'Teks Prosedur Langkah Terstruktur', 'focus' => 'Menyusun tujuan, alat/bahan, dan langkah kerja menggunakan kalimat imperatif', 'example' => 'Gunakan kata kerja perintah seperti potonglah, aduklah, dan sajikan.'],
                    ['title' => 'Teks Berita & Unsur ADIKSIMBA', 'focus' => 'Menemukan apa, di mana, kapan, siapa, mengapa, dan bagaimana dalam berita', 'example' => 'Teras berita (lead) memuat informasi paling penting di paragraf pertama.'],
                    ['title' => 'Teks Tanggapan & Buku Fiksi-Nonfiksi', 'focus' => 'Menyampaikan apresiasi dan kritik santun terhadap karya bacaan', 'example' => 'Tanggapan yang baik disertai alasan objektif dan bahasa santun.'],
                    ['title' => 'Surat Pribadi & Surat Resmi', 'focus' => 'Membedakan struktur kop surat, salam pembuka, isi, dan penutup', 'example' => 'Surat resmi sekolah memiliki kop surat, nomor surat, dan perihal.'],
                    ['title' => 'Menyunting Ejaan & Kalimat Efektif', 'focus' => 'Menerapkan EYD V, tanda baca, dan kepaduan antarparagraf', 'example' => 'Huruf kapital digunakan pada awal kalimat dan nama geografis.'],
                ],
            ],
            [
                'code' => 'BING',
                'name' => 'Bahasa Inggris',
                'cp_code' => "CP-BIG-D-{$gNum}",
                'cp_description' => 'Peserta didik berkomunikasi dalam bahasa Inggris secara lisan dan tulis pada konteks kehidupan sehari-hari dan sekolah.',
                'tp_code' => "TP-BIG-{$gNum}.1",
                'tp_description' => "Menggunakan ungkapan perkenalan, deskripsi, rutinitas, dan teks naratif sederhana Kelas {$grade}.",
                'reference_label' => "Buku English for Nusantara SMP/MTs Kelas {$grade} — Kemendikdasmen",
                'reference_url' => self::SIBI_URL,
                'topics' => [
                    ['title' => 'Greetings & Self-Introduction', 'focus' => 'Memperkenalkan diri, asal, hobi, dan menyapa secara sopan', 'example' => 'Hello, my name is Dirga and I am in seventh grade.'],
                    ['title' => 'Family, Friends & Pronouns', 'focus' => 'Menggunakan subject pronouns dan possessive adjectives secara tepat', 'example' => 'She is my sister; her favorite subject is Science.'],
                    ['title' => 'Daily Routines & Simple Present Tense', 'focus' => 'Mendeskripsikan kegiatan harian dan jadwal sekolah', 'example' => 'I wake up at five thirty and go to school at six thirty.'],
                    ['title' => 'Describing People & Places', 'focus' => 'Menggunakan kata sifat (adjectives) untuk menggambarkan tokoh dan tempat', 'example' => 'Our school library is clean, bright, and comfortable.'],
                    ['title' => 'Food, Drinks & Procedure Text', 'focus' => 'Menyebutkan bahan dan langkah membuat makanan sederhana', 'example' => 'First, wash the fruit. Next, cut it into small pieces.'],
                    ['title' => 'Asking & Giving Directions', 'focus' => 'Menjelaskan lokasi ruangan sekolah dengan preposisi tempat', 'example' => 'The science lab is next to the computer room.'],
                    ['title' => 'Past Experiences (Simple Past Tense)', 'focus' => 'Menceritakan pengalaman kegiatan sekolah di masa lampau', 'example' => 'Last week, our class visited the national museum.'],
                    ['title' => 'Short Notices & Functional Texts', 'focus' => 'Memahami pengumuman sekolah, jadwal, dan pesan singkat', 'example' => 'Please keep the classroom clean after lessons.'],
                ],
            ],
            [
                'code' => 'IPS',
                'name' => 'Ilmu Pengetahuan Sosial',
                'cp_code' => "CP-IPS-D-{$gNum}",
                'cp_description' => 'Peserta didik memahami konektivitas ruang, interaksi sosial, aktivitas ekonomi, serta dinamika masyarakat Indonesia.',
                'tp_code' => "TP-IPS-{$gNum}.1",
                'tp_description' => "Menganalisis kondisi geografis, interaksi sosial, dan kegiatan ekonomi Kelas {$grade}.",
                'reference_label' => "Buku IPS SMP/MTs Kelas {$grade} Kurikulum Merdeka — Kemendikdasmen",
                'reference_url' => self::SIBI_URL,
                'topics' => [
                    ['title' => 'Lokasi Geografis & Peta Indonesia', 'focus' => 'Membaca komponen peta, letak astronomis, dan letak geografis Indonesia', 'example' => 'Indonesia terletak di antara Benua Asia dan Australia serta Samudra Hindia dan Pasifik.'],
                    ['title' => 'Interaksi Sosial & Lembaga Sosial', 'focus' => 'Memahami syarat interaksi sosial dan peran keluarga serta sekolah', 'example' => 'Kerja bakti sekolah merupakan contoh interaksi sosial asosiatif (kerja sama).'],
                    ['title' => 'Kebutuhan Manusia & Kelangkaan', 'focus' => 'Membedakan kebutuhan primer, sekunder, tersier, dan skala prioritas', 'example' => 'Menyusun skala prioritas membantu mengelola uang saku secara bijak.'],
                    ['title' => 'Kegiatan Ekonomi: Produksi, Distribusi, Konsumsi', 'focus' => 'Menjelaskan keterkaitan produsen, distributor, dan konsumen', 'example' => 'Petani memproduksi padi, pedagang menyalurkan beras, dan keluarga mengonsumsinya.'],
                    ['title' => 'Keberagaman Budaya Nusantara', 'focus' => 'Menghargai keragaman bahasa daerah, rumah adat, dan tradisi', 'example' => 'Bhinneka Tunggal Ika menyatukan keberagaman budaya di Indonesia.'],
                    ['title' => 'Potensi Sumber Daya Alam', 'focus' => 'Membedakan SDA terbarukan dan tidak terbarukan serta pemanfaatan berkelanjutan', 'example' => 'Hutan mangrove melindungi pesisir dari abrasi laut.'],
                    ['title' => 'Perubahan Sosial & Globalisasi', 'focus' => 'Menganalisis dampak positif dan tantangan teknologi informasi', 'example' => 'Globalisasi mempermudah akses sumber belajar lintas negara.'],
                    ['title' => 'Pemberdayaan Masyarakat & Literasi Finansial', 'focus' => 'Mengenal menabung, koperasi sekolah, dan kewirausahaan pelajar', 'example' => 'Menyisihkan sebagian uang saku secara rutin melatih literasi finansial.'],
                ],
            ],
            [
                'code' => 'PPKN',
                'name' => 'Pendidikan Pancasila',
                'cp_code' => "CP-PP-D-{$gNum}",
                'cp_description' => 'Peserta didik memahami sejarah Pancasila, UUD NRI 1945, norma, dan persatuan dalam keberagaman.',
                'tp_code' => "TP-PP-{$gNum}.1",
                'tp_description' => "Mengamalkan nilai Pancasila, norma masyarakat, dan hak-kewajiban warga negara Kelas {$grade}.",
                'reference_label' => "Buku Pendidikan Pancasila SMP/MTs Kelas {$grade} — Kemendikdasmen",
                'reference_url' => self::SIBI_URL,
                'topics' => [
                    ['title' => 'Sejarah Kelahiran Pancasila', 'focus' => 'Memahami sidang BPUPKI, Piagam Jakarta, dan penetapan 18 Agustus 1945', 'example' => 'Hari Lahir Pancasila diperingati setiap tanggal 1 Juni.'],
                    ['title' => 'Nilai-Nilai Pancasila di Sekolah', 'focus' => 'Menerapkan sila 1–5 dalam pergaulan dan musyawarah kelas', 'example' => 'Memilih ketua kelas melalui musyawarah mencerminkan sila keempat.'],
                    ['title' => 'Norma & Aturan dalam Masyarakat', 'focus' => 'Membedakan norma agama, kesusilaan, kesopanan, dan hukum', 'example' => 'Mematuhi rambu lalu lintas merupakan bentuk ketaatan pada norma hukum.'],
                    ['title' => 'Hak & Kewajiban Pelajar', 'focus' => 'Menyeimbangkan hak memperoleh pendidikan dan kewajiban menjaga ketertiban', 'example' => 'Setiap siswa berhak belajar dengan nyaman dan wajib menghormati guru serta teman.'],
                    ['title' => 'UUD NRI Tahun 1945 & Konstitusi', 'focus' => 'Memahami kedudukan UUD 1945 sebagai hukum dasar negara', 'example' => 'Pembukaan UUD 1945 memuat tujuan negara Republik Indonesia.'],
                    ['title' => 'Keberagaman & Toleransi', 'focus' => 'Menumbuhkan sikap saling menghormati perbedaan suku, agama, dan budaya', 'example' => 'Menghargai teman yang sedang beribadah memperkuat kerukunan sekolah.'],
                    ['title' => 'Gotong Royong & Kerja Sama', 'focus' => 'Mempraktikkan budaya gotong royong di kelas dan lingkungan rumah', 'example' => 'Piket kelas bersama meringankan pekerjaan dan mempererat kebersamaan.'],
                    ['title' => 'Menjaga Keutuhan NKRI', 'focus' => 'Menunjukkan cinta tanah air dan bijak bermedia sosial', 'example' => 'Menyaring informasi sebelum membagikan berita mencegah perpecahan.'],
                ],
            ],
            [
                'code' => 'INF',
                'name' => 'Informatika',
                'cp_code' => "CP-INF-D-{$gNum}",
                'cp_description' => 'Peserta didik menerapkan berpikir komputasional, sistem komputer, analisis data, dan literasi digital aman.',
                'tp_code' => "TP-INF-{$gNum}.1",
                'tp_description' => "Menerapkan dekomposisi, pola, algoritma, dan keamanan digital Kelas {$grade}.",
                'reference_label' => "Buku Informatika SMP/MTs Kelas {$grade} Kurikulum Merdeka — Kemendikdasmen",
                'reference_url' => self::KURIKULUM_URL,
                'topics' => [
                    ['title' => 'Berpikir Komputasional: Dekomposisi & Pola', 'focus' => 'Memecah persoalan kompleks menjadi sub-masalah terstruktur', 'example' => 'Menyusun jadwal belajar harian dengan memecah tugas per mata pelajaran.'],
                    ['title' => 'Algoritma & Diagram Alir (Flowchart)', 'focus' => 'Menuliskan langkah penyelesaian masalah secara urut dan logis', 'example' => 'Flowchart menggunakan simbol proses (persegi panjang) dan keputusan (belah ketupat).'],
                    ['title' => 'Sistem Komputer: Perangkat Keras & Lunak', 'focus' => 'Membedakan input, proses, output, dan sistem operasi', 'example' => 'Keyboard adalah perangkat masukan, sedangkan monitor adalah perangkat keluaran.'],
                    ['title' => 'Jaringan Komputer & Internet Aman', 'focus' => 'Memahami cara kerja jaringan lokal, internet, dan perlindungan kata sandi', 'example' => 'Jangan membagikan kata sandi akun sekolah kepada orang lain.'],
                    ['title' => 'Pengolahan Data & Lembar Kerja', 'focus' => 'Menggunakan rumus dasar SUM, AVERAGE, dan pengurutan data', 'example' => 'Fungsi AVERAGE menghitung nilai rata-rata dari sekumpulan angka.'],
                    ['title' => 'Struktur Data Pohon (Tree) & Graf', 'focus' => 'Memodelkan hierarki folder dan rute antarlokasi', 'example' => 'Struktur folder komputer dan silsilah keluarga berbentuk pohon (tree).'],
                    ['title' => 'Etika Digital & Jejak Digital', 'focus' => 'Menerapkan etika berkomunikasi, hak cipta, dan verifikasi fakta', 'example' => 'Mencantumkan sumber kutipan saat menggunakan gambar atau artikel belajar.'],
                    ['title' => 'Praktik Lintas Bidang Informatika', 'focus' => 'Merancang solusi digital sederhana untuk kebutuhan kelas', 'example' => 'Membuat poster edukasi kebersihan kelas menggunakan aplikasi desain.'],
                ],
            ],
            [
                'code' => 'PABP',
                'name' => 'Pendidikan Agama dan Budi Pekerti',
                'cp_code' => "CP-PABP-D-{$gNum}",
                'cp_description' => 'Peserta didik menghayati nilai keimanan, ibadah, akhlak mulia, dan moderasi beragama dalam kehidupan sehari-hari.',
                'tp_code' => "TP-PABP-{$gNum}.1",
                'tp_description' => "Menerapkan nilai kejujuran, hormat, disiplin ibadah, dan toleransi Kelas {$grade}.",
                'reference_label' => "Buku Pendidikan Agama dan Budi Pekerti SMP Kelas {$grade} — Kemendikdasmen",
                'reference_url' => self::SIBI_URL,
                'topics' => [
                    ['title' => 'Nilai Keimanan & Ketakwaan', 'focus' => 'Memahami makna beriman dan meneladani sifat terpuji dalam keseharian', 'example' => 'Membiasakan berdoa sebelum dan sesudah belajar.'],
                    ['title' => 'Kejujuran & Amanah Pelajar', 'focus' => 'Menjaga kejujuran saat ujian, berkata benar, dan bertanggung jawab', 'example' => 'Mengerjakan ujian dengan kemampuan sendiri tanpa menyontek.'],
                    ['title' => 'Hormat kepada Orang Tua & Guru', 'focus' => 'Menunjukkan sikap santun, patuh, dan menghargai bimbingan guru', 'example' => 'Menyapa guru dengan ramah dan mendengarkan penjelasan dengan baik.'],
                    ['title' => 'Disiplin Ibadah & Kebersihan Diri', 'focus' => 'Membiasakan ibadah tepat waktu dan menjaga kebersihan lingkungan', 'example' => 'Kebersihan ruang kelas mencerminkan kepedulian dan kedisiplinan.'],
                    ['title' => 'Empati & Kepedulian Sosial', 'focus' => 'Menolong sesama dan berbagi kepada teman yang membutuhkan', 'example' => 'Menjenguk atau mendoakan teman sekelas yang sedang sakit.'],
                    ['title' => 'Etika Pergaulan & Komunikasi Santun', 'focus' => 'Menghindari perundungan dan menjaga ucapan di dunia nyata maupun digital', 'example' => 'Menggunakan kata-kata sopan dalam grup diskusi kelas.'],
                    ['title' => 'Toleransi & Kerukunan Umat', 'focus' => 'Menghargai perbedaan keyakinan dalam semangat persaudaraan', 'example' => 'Bekerja sama dalam tugas kelompok tanpa membeda-bedakan latar belakang.'],
                    ['title' => 'Refleksi Akhlak Mulia Semester', 'focus' => 'Mengevaluasi kebiasaan baik selama satu semester', 'example' => 'Menyusun komitmen perilaku positif untuk semester berikutnya.'],
                ],
            ],
            [
                'code' => 'PJOK',
                'name' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan',
                'cp_code' => "CP-PJOK-D-{$gNum}",
                'cp_description' => 'Peserta didik mengembangkan keterampilan gerak, kebugaran jasmani, sportivitas, serta pola hidup sehat.',
                'tp_code' => "TP-PJOK-{$gNum}.1",
                'tp_description' => "Mempraktikkan gerak spesifik olahraga, kebugaran, dan pola hidup sehat Kelas {$grade}.",
                'reference_label' => "Buku PJOK SMP/MTs Kelas {$grade} Kurikulum Merdeka — Kemendikdasmen",
                'reference_url' => self::SIBI_URL,
                'topics' => [
                    ['title' => 'Pemanasan & Pencegahan Cedera', 'focus' => 'Memahami peregangan dinamis dan statis sebelum dan sesudah olahraga', 'example' => 'Pemanasan 5–10 menit meningkatkan aliran darah ke otot.'],
                    ['title' => 'Permainan Bola Besar & Kerja Sama Tim', 'focus' => 'Mengenal teknik dasar passing, kontrol bola, dan sportivitas', 'example' => 'Operan akurat dan komunikasi tim sangat penting dalam permainan beregu.'],
                    ['title' => 'Atletik: Lari Jarak Pendek & Estafet', 'focus' => 'Memahami start jongkok, ayunan lengan, dan teknik memasuki garis finis', 'example' => 'Aba-aba start lari jarak pendek adalah bersedia, siap, ya.'],
                    ['title' => 'Kebugaran Jasmani & Daya Tahan', 'focus' => 'Melatih kekuatan, kelenturan, kecepatan, dan daya tahan jantung-paru', 'example' => 'Jogging ringan teratur membantu meningkatkan kebugaran kardiorespirasi.'],
                    ['title' => 'Permainan Bola Kecil & Koordinasi', 'focus' => 'Melatih koordinasi mata dan tangan pada bulu tangkis/tenis meja', 'example' => 'Pukulan servis yang benar mengawali permainan secara sah.'],
                    ['title' => 'Senam Lantai & Keseimbangan', 'focus' => 'Memahami gerak guling depan dan sikap keseimbangan secara aman', 'example' => 'Gunakan matras dan pendampingan guru saat berlatih senam lantai.'],
                    ['title' => 'Gizi Seimbang & Pola Hidup Sehat', 'focus' => 'Mengenal prinsip Isi Piringku, hidrasi, dan istirahat cukup', 'example' => 'Minum air putih cukup dan tidur 8 jam mendukung konsentrasi belajar.'],
                    ['title' => 'Keselamatan & Pertolongan Pertama Ringan', 'focus' => 'Mengetahui langkah dasar penanganan luka ringan dan kram', 'example' => 'Istirahatkan bagian tubuh yang cedera dan segera lapor guru/UKS.'],
                ],
            ],
            [
                'code' => 'SENI',
                'name' => 'Seni dan Prakarya',
                'cp_code' => "CP-SENI-D-{$gNum}",
                'cp_description' => 'Peserta didik mengapresiasi dan berkarya seni rupa, musik, maupun prakarya berbasis bahan lokal secara kreatif.',
                'tp_code' => "TP-SENI-{$gNum}.1",
                'tp_description' => "Menerapkan unsur rupa, komposisi, dan perancangan karya prakarya Kelas {$grade}.",
                'reference_label' => "Buku Seni & Prakarya SMP/MTs Kelas {$grade} — Kemendikdasmen",
                'reference_url' => self::SIBI_URL,
                'topics' => [
                    ['title' => 'Unsur Seni Rupa: Garis, Bentuk & Warna', 'focus' => 'Mengenal warna primer, sekunder, tekstur, dan gelap terang', 'example' => 'Campuran biru dan kuning menghasilkan warna sekunder hijau.'],
                    ['title' => 'Prinsip Komposisi & Proporsi', 'focus' => 'Menata keseimbangan, irama, dan pusat perhatian dalam gambar', 'example' => 'Komposisi seimbang membuat karya visual nyaman dipandang.'],
                    ['title' => 'Menggambar Flora, Fauna & Alam Benda', 'focus' => 'Membuat sketsa objek nyata dengan teknik arsiran', 'example' => 'Teknik arsir silang membantu membentuk kesan dimensi ruang.'],
                    ['title' => 'Ragam Hias Nusantara', 'focus' => 'Mengapresiasi motif batik, ukiran, dan tenun daerah Indonesia', 'example' => 'Motif geometris dan flora banyak dijumpai pada kain tradisional Nusantara.'],
                    ['title' => 'Desain Poster & Tipografi Edukatif', 'focus' => 'Memadukan pesan singkat, hierarki teks, dan ilustrasi', 'example' => 'Judul poster harus mudah dibaca dari jarak beberapa meter.'],
                    ['title' => 'Prakarya Bahan Alam & Daur Ulang', 'focus' => 'Merancang kerajinan fungsional ramah lingkungan', 'example' => 'Kertas bekas dapat diolah menjadi sampul buku catatan kreatif.'],
                    ['title' => 'Apresiasi Seni Musik & Ritme', 'focus' => 'Mengenali tempo, dinamika, dan alat musik tradisional', 'example' => 'Angklung merupakan alat musik tradisional dari bambu yang dimainkan bersama.'],
                    ['title' => 'Pameran Mini & Kurasi Karya Kelas', 'focus' => 'Menyajikan karya seni lengkap dengan keterangan konsep', 'example' => 'Label karya memuat judul, pembuat, media, dan tahun pembuatan.'],
                ],
            ],
            [
                'code' => 'KAI',
                'name' => 'Koding dan Kecerdasan Artifisial (Pilihan)',
                'cp_code' => "CP-KAI-D-{$gNum}",
                'cp_description' => 'Peserta didik memahami dasar pemrograman terstruktur, logika percabangan/perulangan, serta pemanfaatan AI yang etis.',
                'tp_code' => "TP-KAI-{$gNum}.1",
                'tp_description' => "Menyusun logika pemrograman dasar dan memahami prinsip kerja AI Kelas {$grade}.",
                'reference_label' => "Panduan Mata Pelajaran Pilihan Koding & KA SMP — Kemendikdasmen",
                'reference_url' => self::KURIKULUM_URL,
                'topics' => [
                    ['title' => 'Pengenalan Koding & Logika Program', 'focus' => 'Memahami instruksi berurutan (sequence), masukan, dan keluaran program', 'example' => 'Program menjalankan perintah dari atas ke bawah sesuai urutan instruksi.'],
                    ['title' => 'Variabel & Tipe Data Dasar', 'focus' => 'Menggunakan angka, teks (string), dan boolean dalam program sederhana', 'example' => 'Variabel nama = "Dirga" menyimpan tipe data teks (string).'],
                    ['title' => 'Percabangan Logika (If-Else)', 'focus' => 'Membuat keputusan otomatis berdasarkan kondisi benar/salah', 'example' => 'Jika nilai >= 75 maka tampilkan "Tuntas", selain itu "Perlu Remedial".'],
                    ['title' => 'Perulangan (Looping) Efisien', 'focus' => 'Mengulang instruksi otomatis menggunakan for/while loop', 'example' => 'Perulangan mencetak angka 1 sampai 10 tanpa menulis 10 baris print terpisah.'],
                    ['title' => 'Apa Itu Kecerdasan Artifisial (AI)?', 'focus' => 'Membedakan program berbasis aturan tetap dan sistem belajar dari data', 'example' => 'AI mengenali pola gambar atau suara setelah dilatih dengan banyak contoh data.'],
                    ['title' => 'Data Latih & Bias pada AI', 'focus' => 'Memahami pentingnya data yang bersih, beragam, dan akurat', 'example' => 'Jika data latih tidak seimbang, hasil prediksi AI bisa kurang akurat.'],
                    ['title' => 'Prompting Efektif & Etika Penggunaan AI', 'focus' => 'Menggunakan AI sebagai asisten belajar tanpa plagiarisme', 'example' => 'Selalu verifikasi jawaban AI dengan buku pelajaran resmi.'],
                    ['title' => 'Proyek Mini Koding & AI untuk Sekolah', 'focus' => 'Merancang ide aplikasi sederhana pemecah masalah di kelas', 'example' => 'Merancang kuis interaktif pengingat jadwal piket dan belajar kelas.'],
                ],
            ],
        ];
    }
}
