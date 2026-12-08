<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\ClassSubject;
use App\Models\Evaluation;
use App\Models\EvaluationQuestion;
use App\Models\EvaluationQuestionOption;
use App\Models\LearningMaterial;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds realistic, curriculum-aligned SMP Fase D (Grades VII-IX) subjects,
 * learning materials, and linked evaluations into existing AksesKelas tables.
 *
 * Curriculum references:
 * - Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025), Fase D SMP/MTs.
 * - Permendikdasmen No. 13 Tahun 2025 (struktur kurikulum SMP dan mata pelajaran pilihan KAI).
 *
 * Note: Grade-level sequencing is a proposed learning progression within Fase D
 * and requires teacher validation rather than representing a nationally mandated chapter order.
 */
class SmpFaseDCurriculumSeeder extends Seeder
{
    private const CP_REF = 'Kepka BSKAP Kemendikdasmen No. 046/H/KR/2025 (16 Juli 2025) tentang Capaian Pembelajaran Fase D SMP/MTs';

    private const PERMEN_REF = 'Permendikdasmen No. 13 Tahun 2025 tentang Perubahan atas Permendikbudristek No. 12 Tahun 2024';

    private const PORTAL_KURIKULUM = 'https://kurikulum.kemendikdasmen.go.id';

    private const PORTAL_BUKU = 'https://buku.kemdikbud.go.id';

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
            ->whereHas('userRoles.role', fn ($query) => $query->where('slug', 'teacher'))
            ->orderBy('id')
            ->first();
        if (! $teacher) {
            return;
        }

        DB::transaction(function () use ($school, $academicYear, $teacher): void {
            $subjects = $this->seedSubjects($school);
            $classes = $this->ensureGradeClasses($school, $academicYear, $teacher);

            foreach ($this->curriculumBlueprints() as $entry) {
                $classRoom = $classes[$entry['grade']] ?? null;
                $subject = $subjects[$entry['subject_code']] ?? null;
                if (! $classRoom || ! $subject) {
                    continue;
                }

                $classSubject = ClassSubject::query()->firstOrCreate(
                    [
                        'class_id' => $classRoom->id,
                        'subject_id' => $subject->id,
                    ],
                    [
                        'school_id' => $school->id,
                        'is_active' => true,
                        'sort_order' => $entry['sort_order'],
                        'assigned_at' => now(),
                    ]
                );

                if (! $classSubject->is_active) {
                    $classSubject->forceFill([
                        'is_active' => true,
                        'removed_at' => null,
                    ])->save();
                }

                $material = LearningMaterial::query()->firstOrNew([
                    'school_id' => $school->id,
                    'class_subject_id' => $classSubject->id,
                    'title' => $entry['material']['title'],
                ]);

                $material->forceFill([
                    'school_id' => $school->id,
                    'class_subject_id' => $classSubject->id,
                    'created_by' => $teacher->id,
                    'title' => $entry['material']['title'],
                    'description' => $entry['material']['summary'],
                    'content_type' => 'text',
                    'body' => $this->formatMaterialBody($entry, $subject->name),
                    'status' => 'published',
                    'published_at' => $material->published_at ?? now()->subDays($entry['published_days_ago']),
                ])->save();

                if (isset($entry['evaluation'])) {
                    $this->seedEvaluation($school, $classSubject, $teacher, $entry['evaluation']);
                }
            }
        });
    }

    /**
     * @return array<string, Subject>
     */
    private function seedSubjects(School $school): array
    {
        $definitions = [
            ['code' => 'PABP', 'name' => 'Pendidikan Agama dan Budi Pekerti', 'description' => 'Pembentukan akhlak mulia, pemahaman ajaran agama, dan toleransi pada Fase D SMP.'],
            ['code' => 'PPKN', 'name' => 'Pendidikan Pancasila', 'description' => 'Pengamalan nilai Pancasila, UUD NRI Tahun 1945, Bhinneka Tunggal Ika, dan NKRI pada Fase D SMP.'],
            ['code' => 'BIND', 'name' => 'Bahasa Indonesia', 'description' => 'Literasi menyimak, membaca, memirsa, berbicara, dan menulis beragam teks Fase D SMP.'],
            ['code' => 'MTK', 'name' => 'Matematika', 'description' => 'Bilangan, aljabar, pengukuran, geometri, serta analisis data dan peluang Fase D SMP.'],
            ['code' => 'IPA', 'name' => 'Ilmu Pengetahuan Alam', 'description' => 'Pemahaman sains dan keterampilan proses inkuiri tentang makhluk hidup, zat, energi, dan bumi Fase D SMP.'],
            ['code' => 'IPS', 'name' => 'Ilmu Pengetahuan Sosial', 'description' => 'Konektivitas ruang, interaksi sosial, ekonomi, dan dinamika masyarakat Indonesia Fase D SMP.'],
            ['code' => 'BING', 'name' => 'Bahasa Inggris', 'description' => 'Komunikasi lisan, tulisan, dan multimodal Bahasa Inggris kontekstual remaja Fase D SMP.'],
            ['code' => 'PJOK', 'name' => 'Pendidikan Jasmani, Olahraga, dan Kesehatan', 'description' => 'Keterampilan gerak, kebugaran jasmani, dan perilaku hidup sehat inklusif Fase D SMP.'],
            ['code' => 'INF', 'name' => 'Informatika', 'description' => 'Berpikir komputasional, TIK, sistem komputer, jaringan, analisis data, dan dampak sosial informatika Fase D SMP.'],
            ['code' => 'SENI', 'name' => 'Seni dan Prakarya', 'description' => 'Apresiasi, kreasi seni rupa/budaya, dan rekayasa/kerajinan prakarya kontekstual Fase D SMP.'],
            ['code' => 'KAI', 'name' => 'Koding dan Kecerdasan Artifisial (Pilihan)', 'description' => 'Mata pelajaran pilihan sesuai Permendikdasmen No. 13 Tahun 2025 yang diselenggarakan bila sekolah menawarkan.'],
        ];

        $map = [];
        foreach ($definitions as $item) {
            $subject = Subject::query()->firstOrNew([
                'school_id' => $school->id,
                'code' => $item['code'],
            ]);
            $subject->forceFill([
                'school_id' => $school->id,
                'code' => $item['code'],
                'name' => $item['name'],
                'description' => $item['description'],
                'is_active' => true,
            ])->save();

            $map[$item['code']] = $subject;
        }

        return $map;
    }

    /**
     * Ensures representative SMP classes exist for Grades VII, VIII, and IX.
     * Reuses the student's active Grade VII class (e.g., VII B) when present.
     *
     * @return array<string, ClassRoom>
     */
    private function ensureGradeClasses(School $school, AcademicYear $academicYear, User $teacher): array
    {
        $gradeSeven = ClassRoom::query()
            ->where('school_id', $school->id)
            ->where('academic_year_id', $academicYear->id)
            ->where('grade_level', 'VII')
            ->where('is_active', true)
            ->whereHas('studentMemberships', fn ($query) => $query->where('is_active', true))
            ->first();

        if (! $gradeSeven) {
            $gradeSeven = ClassRoom::query()->firstOrCreate(
                [
                    'school_id' => $school->id,
                    'name' => 'VII B',
                    'academic_year' => $academicYear->name,
                ],
                [
                    'grade_level' => 'VII',
                    'academic_year_id' => $academicYear->id,
                    'description' => 'Kelas VII B - Program Pembelajaran Inklusif AksesKelas',
                    'is_active' => true,
                ]
            );
        }

        $gradeEight = ClassRoom::query()->firstOrCreate(
            [
                'school_id' => $school->id,
                'name' => 'VIII A',
                'academic_year' => $academicYear->name,
            ],
            [
                'grade_level' => 'VIII',
                'academic_year_id' => $academicYear->id,
                'description' => 'Kelas VIII A - Program Pembelajaran Inklusif Fase D SMP',
                'is_active' => true,
            ]
        );

        $gradeNine = ClassRoom::query()->firstOrCreate(
            [
                'school_id' => $school->id,
                'name' => 'IX A',
                'academic_year' => $academicYear->name,
            ],
            [
                'grade_level' => 'IX',
                'academic_year_id' => $academicYear->id,
                'description' => 'Kelas IX A - Program Pembelajaran Inklusif Fase D SMP',
                'is_active' => true,
            ]
        );

        foreach ([$gradeSeven, $gradeEight, $gradeNine] as $classRoom) {
            ClassMember::query()->firstOrCreate(
                [
                    'class_id' => $classRoom->id,
                    'user_id' => $teacher->id,
                    'academic_year' => $academicYear->name,
                ],
                [
                    'school_id' => $school->id,
                    'member_role' => 'teacher',
                    'academic_year_id' => $academicYear->id,
                    'is_active' => true,
                    'joined_at' => now(),
                ]
            );
        }

        return [
            'VII' => $gradeSeven,
            'VIII' => $gradeEight,
            'IX' => $gradeNine,
        ];
    }

    /**
     * @param  array<string, mixed>  $entry
     */
    private function formatMaterialBody(array $entry, string $subjectName): string
    {
        $m = $entry['material'];
        $cpNote = $entry['subject_code'] === 'KAI'
            ? self::PERMEN_REF.' (Mata pelajaran pilihan, diselenggarakan sesuai kesiapan sekolah).'
            : self::CP_REF.'.';

        $blocks = [
            "[INFORMASI MATERI]\n".
            "Jenjang & Fase: SMP / Fase D (Usulan Progresi Kelas {$entry['grade']})\n".
            "Mata Pelajaran: {$subjectName}\n".
            "Topik: {$m['topic']}\n".
            "Estimasi Durasi: {$m['duration']}\n".
            "Prasyarat: {$m['prerequisites']}\n".
            'Catatan Kurikulum: Urutan kelas merupakan usulan progresi belajar dalam Fase D yang memerlukan validasi guru, bukan urutan bab wajib nasional.',

            "[TUJUAN PEMBELAJARAN]\n".$m['objectives'],

            "[PENJELASAN MATERI]\n".$m['explanation'],
        ];

        if (! empty($m['video'])) {
            $v = $m['video'];
            $blocks[] = "[VIDEO PEMBELAJARAN]\n".
                "Judul: {$v['title']}\n".
                "Penyedia: {$v['provider']}\n".
                "URL: {$v['url']}\n".
                "Bahasa: {$v['language']}\n".
                "Caption: {$v['captions']}\n".
                "Relevansi: {$v['relevance']}\n".
                "Ringkasan: {$v['summary']}";
        }

        $sourceBook = ! empty($m['book_reference'])
            ? "Buku Teks Rujukan (SIBI): {$m['book_reference']}\n"
            : '';

        $blocks[] = "[KONSEP KUNCI & GLOSARIUM]\n".$m['glossary'];
        $blocks[] = "[MODE SEDERHANA]\n".$m['simplified'];
        $blocks[] = "[SARAN VISUAL & MEDIA]\n".$m['visual_media'];
        $blocks[] = "[RANGKUMAN & PERTANYAAN ULASAN]\n".$m['review'];
        $blocks[] = "[REFERENSI KURIKULUM]\n".
            "Elemen CP Fase D: {$m['cp_element']}\n".
            $sourceBook.
            "Dasar Regulasi: {$cpNote}\n".
            'Tautan Resmi: '.self::PORTAL_KURIKULUM.' dan '.self::PORTAL_BUKU;

        return implode("\n\n", $blocks);
    }

    /**
     * @param  array<string, mixed>  $evalData
     */
    private function seedEvaluation(
        School $school,
        ClassSubject $classSubject,
        User $teacher,
        array $evalData
    ): void {
        $evaluation = Evaluation::query()->firstOrNew([
            'school_id' => $school->id,
            'class_subject_id' => $classSubject->id,
            'title' => $evalData['title'],
        ]);

        $evaluation->forceFill([
            'school_id' => $school->id,
            'class_subject_id' => $classSubject->id,
            'created_by' => $teacher->id,
            'title' => $evalData['title'],
            'instructions' => $evalData['instructions'],
            'status' => 'published',
            'opens_at' => $evaluation->opens_at ?? now()->subDays(2),
            'closes_at' => $evaluation->closes_at ?? now()->addDays(14),
            'published_at' => $evaluation->published_at ?? now()->subDays(2),
        ])->save();

        foreach ($evalData['questions'] as $index => $qData) {
            $position = $index + 1;
            $question = EvaluationQuestion::query()->firstOrNew([
                'evaluation_id' => $evaluation->id,
                'position' => $position,
            ]);

            $question->forceFill([
                'evaluation_id' => $evaluation->id,
                'school_id' => $school->id,
                'position' => $position,
                'type' => $qData['type'],
                'prompt' => $qData['prompt'],
                'max_points' => $qData['max_points'],
                'is_required' => true,
                'is_active' => true,
            ])->save();

            if (! empty($qData['options'])) {
                foreach ($qData['options'] as $optIndex => $optData) {
                    $optPos = $optIndex + 1;
                    $option = EvaluationQuestionOption::query()->firstOrNew([
                        'question_id' => $question->id,
                        'position' => $optPos,
                    ]);
                    $option->forceFill([
                        'question_id' => $question->id,
                        'evaluation_id' => $evaluation->id,
                        'school_id' => $school->id,
                        'position' => $optPos,
                        'label' => $optData['label'],
                        'is_correct' => (bool) $optData['is_correct'],
                    ])->save();
                }
            }
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function curriculumBlueprints(): array
    {
        return [
            // =================================================================
            // KELAS VII (Fase D - 10 Mapel Wajib + 1 Mapel Pilihan KAI)
            // =================================================================
            [
                'grade' => 'VII',
                'subject_code' => 'MTK',
                'sort_order' => 1,
                'published_days_ago' => 1,
                'material' => [
                    'title' => 'Bilangan Bulat dan Bilangan Rasional dalam Kehidupan Sehari-hari',
                    'topic' => 'Operasi Bilangan Bulat dan Bilangan Rasional',
                    'summary' => 'Memahami perbandingan, garis bilangan, serta operasi hitung bilangan bulat negatif dan pecahan/desimal pada konteks suhu, elevasi, dan keuangan.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Operasi dasar bilangan cacah dan pecahan sederhana di Fase C (SD).',
                    'objectives' => "1. Membaca, menulis, dan membandingkan bilangan bulat positif, nol, negatif, serta bilangan rasional.\n2. Menyelesaikan operasi penjumlahan, pengurangan, perkalian, dan pembagian bilangan bulat dan rasional.\n3. Menerapkan operasi bilangan pada masalah kontekstual (suhu ruang dingin, ketinggian tempat, dan pembagian porsi).",
                    'explanation' => "1. Landasan Konsep Bilangan Bulat\nBilangan bulat mencakup seluruh bilangan negatif (..., −3, −2, −1), nol (0), dan bilangan positif (1, 2, 3, ...). Nol berperan sebagai titik acuan (titik asal) pada garis bilangan horizontal. Setiap langkah ke kanan menaikkan nilai sebesar 1 satuan, sedangkan setiap langkah ke kiri menurunkan nilai sebesar 1 satuan. Oleh karena itu, −2 > −7 meskipun angka 7 tampak lebih besar secara nilai mutlak.\n\n2. Aturan Operasi Hitung Bilangan Bulat\n- Penjumlahan dengan tanda sama: jumlahkan nilai mutlaknya, pertahankan tandanya. Contoh: (−6) + (−4) = −10.\n- Penjumlahan dengan tanda berbeda: kurangkan nilai mutlak lebih besar dengan yang lebih kecil, lalu ikuti tanda bilangan bernilai mutlak lebih besar. Contoh: (−4) + 7 = +3.\n- Pengurangan setara dengan penjumlahan lawan bilangan: a − b = a + (−b). Contoh: 5 − (−3) = 5 + 3 = 8.\n- Perkalian dan pembagian: dua bilangan bertanda sama menghasilkan positif; dua bilangan bertanda berbeda menghasilkan negatif.\n\n3. Bilangan Rasional (Pecahan & Desimal)\nBilangan rasional adalah bilangan yang dapat dinyatakan dalam bentuk a/b dengan a dan b bilangan bulat serta b ≠ 0. Contohnya 3/4 = 0,75, −1/2 = −0,5, dan 2 1/5 = 2,2. Untuk menjumlahkan pecahan berpenyebut berbeda, samakan penyebut menggunakan KPK terlebih dahulu.\n\n4. Contoh Penerapan Nyata Bertahap\nKasus A (Suhu Ruang Vaksin): Suhu awal lemari pendingin adalah −4 °C. Setelah pemadaman listrik selama 2 jam, suhu naik 7 °C. Langkah: posisi awal −4 bergerak 7 satuan ke kanan → −4 + 7 = 3 °C.\nKasus B (Pembagian Bahan Praktik): Pita sepanjang 2,5 meter dipotong menjadi bagian berukuran 0,5 meter. Langkah: ubah ke pecahan 2,5 = 5/2 dan 0,5 = 1/2, lalu hitung (5/2) ÷ (1/2) = (5/2) × (2/1) = 5 potong pita.",
                    'glossary' => "- Bilangan bulat: himpunan bilangan negatif, nol, dan positif tanpa bagian pecahan.\n- Nilai mutlak: jarak suatu bilangan dari titik nol pada garis bilangan (selalu tidak negatif).\n- Bilangan rasional: bilangan yang dapat ditulis sebagai a/b (b ≠ 0), termasuk pecahan dan desimal.\n- Garis bilangan: representasi visual urutan bilangan dari kiri (lebih kecil) ke kanan (lebih besar).",
                    'simplified' => "Langkah 1: Mengenal Bilangan Bulat\nBayangkan termometer suhu. Angka di atas nol itu positif (+). Angka di bawah nol itu negatif (−).\n\nLangkah 2: Membandingkan Angka\nDi garis bilangan, angka di sebelah kanan selalu lebih besar. Jadi −2 lebih besar daripada −7.\n\nLangkah 3: Menghitung Tambah dan Kurang\n- Tambah (+) berarti bergerak ke kanan.\n- Kurang (−) berarti bergerak ke kiri.\n- Contoh: suhu −4 °C lalu naik 7 °C. Dari −4 maju 7 langkah ke kanan → hasilnya 3 °C.\n\nLangkah 4: Mengenal Bilangan Rasional\nBilangan rasional adalah angka yang bisa ditulis sebagai pecahan (seperti 1/2) atau desimal (seperti 0,5). Contoh: pita 2,5 meter dibagi potongan 0,5 meter (2,5 ÷ 0,5) menghasilkan 5 potong.",
                    'book_reference' => 'Dicky Susanto, dkk. (2022). Matematika untuk SMP/MTs Kelas VII. Pusat Perbukuan Kemendikbudristek (SIBI: https://buku.kemdikbud.go.id).',
                    'video' => [
                        'title' => 'Jenis-Jenis Bilangan dan Pengenalan Bilangan Bulat - Part 1 Bilangan Bulat 2023 - Matematika SMP',
                        'provider' => 'Le GuruLes (YouTube Edukasi Matematika SMP)',
                        'url' => 'https://www.youtube.com/watch?v=W5BRnhGJoaw',
                        'language' => 'Bahasa Indonesia',
                        'captions' => 'Gunakan tombol CC (Subtitle otomatis YouTube) bila memerlukan teks berjalan.',
                        'relevance' => 'Menjelaskan pengenalan jenis bilangan, posisi bilangan bulat pada garis bilangan, dan perbandingan bilangan bulat untuk Kelas VII SMP.',
                        'summary' => 'Video membahas perbedaan bilangan asli, cacah, dan bulat, cara membaca posisi bilangan negatif dan positif di garis bilangan, serta latihan membandingkan dan mengurutkan bilangan bulat.',
                    ],
                    'visual_media' => "Gunakan diagram garis bilangan horizontal dari -10 sampai +10 dengan penanda panah arah naik (+) ke kanan dan turun (-) ke kiri. Sertakan teks alternatif: 'Garis bilangan dari -10 ke 10 menunjukkan perpindahan 7 satuan ke kanan dari -4 menuju 3'.",
                    'review' => "Rangkuman: Bilangan bulat membantu menyatakan besaran berarah seperti suhu di bawah nol, sedangkan bilangan rasional menyatakan bagian dari keseluruhan.\n\nPertanyaan Ulasan:\n1. Mana yang lebih besar antara -8 dan -3? Jelaskan dengan garis bilangan.\n2. Hitung hasil dari (-12) + 18 - (-4).\n3. Ubah 3/8 menjadi bentuk desimal.",
                    'cp_element' => 'Bilangan (Fase D)',
                ],
                'evaluation' => [
                    'title' => 'Latihan Evaluasi: Bilangan Bulat & Rasional (Kelas VII)',
                    'instructions' => "Terhubung dengan materi: Bilangan Bulat dan Bilangan Rasional dalam Kehidupan Sehari-hari.\nTujuan: Mengukur pemahaman perbandingan dan operasi bilangan bulat serta rasional.\nEstimasi durasi: 25 menit.\nPetunjuk: Kerjakan semua soal secara mandiri. Soal objektif dinilai otomatis; soal uraian singkat dinilai guru dengan rubrik (ketepatan langkah 50%, hasil akhir 30%, penjelasan satuan/konteks 20%).",
                    'questions' => [
                        [
                            'type' => 'multiple_choice',
                            'prompt' => 'Suhu di puncak gunung pada pagi hari adalah −3 °C. Pada siang hari suhu naik 9 °C. Berapakah suhu pada siang hari?',
                            'max_points' => 30,
                            'options' => [
                                ['label' => '−12 °C', 'is_correct' => false],
                                ['label' => '6 °C', 'is_correct' => true],
                                ['label' => '12 °C', 'is_correct' => false],
                                ['label' => '−6 °C', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'true_false',
                            'prompt' => 'Pada garis bilangan horizontal, bilangan -7 terletak di sebelah kiri bilangan -2, sehingga -7 lebih kecil daripada -2.',
                            'max_points' => 20,
                            'options' => [
                                ['label' => 'Benar', 'is_correct' => true],
                                ['label' => 'Salah', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'short_answer',
                            'prompt' => 'Seorang penyelam berada pada kedalaman 12 meter di bawah permukaan laut (-12 m), lalu naik 4,5 meter. Tuliskan operasi hitungnya dan tentukan posisi penyelam sekarang beserta satuannya.',
                            'max_points' => 50,
                        ],
                    ],
                ],
            ],
            [
                'grade' => 'VII',
                'subject_code' => 'IPA',
                'sort_order' => 2,
                'published_days_ago' => 2,
                'material' => [
                    'title' => 'Klasifikasi Makhluk Hidup dan Kunci Dikotomi Sederhana',
                    'topic' => 'Ciri Makhluk Hidup dan Sistem Klasifikasi Lima Kingdom',
                    'summary' => 'Mengidentifikasi ciri makhluk hidup, mengelompokkan organisme berdasarkan persamaan ciri, serta menggunakan kunci dikotomi sederhana.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Pengenalan hewan, tumbuhan, dan ekosistem dasar di Fase C.',
                    'objectives' => "1. Membedakan makhluk hidup dan benda tak hidup berdasarkan ciri kehidupan.\n2. Menjelaskan tujuan klasifikasi makhluk hidup dan urutan takson.\n3. Menggunakan kunci dikotomi sederhana untuk mengidentifikasi tumbuhan atau hewan di lingkungan sekolah.",
                    'explanation' => "1. Membedakan Makhluk Hidup dan Benda Tak Hidup\nSuatu objek digolongkan sebagai makhluk hidup apabila memenuhi keseluruhan ciri kehidupan secara terpadu: (a) bernapas (respirasi untuk menghasilkan energi), (b) memerlukan nutrisi, (c) bergerak aktif atau pasif, (d) tumbuh (pertambahan ukuran yang tidak dapat kembali) dan berkembang (menuju kedewasaan), (e) berkembang biak untuk melestarikan jenis, (f) peka terhadap rangsang (iritabilitas), (g) mengeluarkan zat sisa (ekskresi), dan (h) beradaptasi dengan lingkungannya.\n\n2. Tujuan dan Hierarki Taksonomi\nIlmu pengelompokan makhluk hidup disebut taksonomi. Klasifikasi bertujuan mempermudah pengenalan spesies, mengetahui hubungan kekerabatan evolusioner, dan memberi nama ilmiah universal (tata nama binomial: Genus + spesies, contoh: Oryza sativa untuk padi). Urutan takson dari kelompok paling luas ke paling spesifik adalah: Kingdom -> Filum (hewan) / Divisi (tumbuhan) -> Kelas -> Ordo -> Famili -> Genus -> Spesies.\n\n3. Cara Kerja Kunci Dikotomi\nKunci dikotomi memuat pasangan pernyataan ciri berlawanan (a dan b) secara bertingkat. Siswa mengamati satu organisme lalu memilih pernyataan yang sesuai hingga menemukan kelompoknya.\nContoh:\n1a. Bertulang belakang (Vertebrata) -> lanjut ke nomor 2\n1b. Tidak bertulang belakang (Invertebrata) -> contoh: belalang\n2a. Bernapas dengan insang sepanjang hidup -> Pisces (ikan nila)\n2b. Bernapas dengan paru-paru dan menyusui -> Mamalia (kucing).",
                    'glossary' => "- Taksonomi: cabang biologi yang mengelompokkan makhluk hidup berdasarkan persamaan ciri.\n- Binomial nomenklatur: sistem penamaan ilmiah dua kata (Genus dan spesies).\n- Kunci dikotomi: daftar ciri berpasangan berlawanan untuk mengidentifikasi organisme.\n- Iritabilitas: kepekaan makhluk hidup terhadap rangsangan cahaya, sentuhan, atau suhu.",
                    'simplified' => "Langkah 1: Ciri Makhluk Hidup\nMakhluk hidup bisa bernapas, makan, tumbuh besar, punya keturunan, dan bereaksi saat disentuh atau terkena cahaya. Mobil bisa bergerak dan butuh bensin, tetapi tidak tumbuh dan tidak berkembang biak, jadi mobil bukan makhluk hidup.\n\nLangkah 2: Mengapa Perlu Dikelompokkan?\nDi bumi ada jutaan jenis hewan dan tumbuhan. Pengelompokan (klasifikasi) membuat kita lebih mudah mengenali hewan atau tumbuhan yang mirip.\n\nLangkah 3: Urutan Kelompok (Takson)\nDari kelompok paling besar ke paling kecil: Kingdom -> Filum/Divisi -> Kelas -> Ordo -> Famili -> Genus -> Spesies.\n\nLangkah 4: Memakai Kunci Dikotomi\nKunci dikotomi mirip permainan tebak-tebakan Ya/Tidak. Kamu cek satu ciri, lalu ikuti nomor petunjuk sampai ketemu nama kelompok hewannya.",
                    'book_reference' => 'Victoriani Inabuy, Cece Sutia, Okky Fajar Tri Maryana, Budiyanti Dwi Hardanie, & Sri Handayani Lestari (2021). Ilmu Pengetahuan Alam untuk SMP Kelas VII. Pusat Perbukuan Kemendikbudristek (SIBI: https://buku.kemdikbud.go.id).',
                    'video' => [
                        'title' => 'Klasifikasi Makhluk Hidup | IPA Kelas VII SMP Kurikulum Merdeka',
                        'provider' => 'DN Channel (YouTube Pembelajaran IPA SMP)',
                        'url' => 'https://www.youtube.com/watch?v=8N1vZI9Z8wo',
                        'language' => 'Bahasa Indonesia',
                        'captions' => 'Gunakan fitur CC di pemutar YouTube untuk mengaktifkan subtitle otomatis.',
                        'relevance' => 'Membahas ciri makhluk hidup, tujuan klasifikasi, urutan takson, dan pengenalan kunci dikotomi sesuai Bab Klasifikasi Makhluk Hidup IPA Kelas VII.',
                        'summary' => 'Video menguraikan perbedaan benda hidup dan tak hidup, dasar pengelompokan makhluk hidup, serta langkah membaca kunci klasifikasi sederhana.',
                    ],
                    'visual_media' => "Sediakan bagan pohon kunci dikotomi 4 hewan (ikan, katak, burung, kucing) dengan kontras tinggi dan deskripsi teks penuh agar dapat dibaca screen reader.",
                    'review' => "Rangkuman: Klasifikasi membantu mengenali hubungan kekerabatan antar makhluk hidup secara sistematis.\n\nPertanyaan Ulasan:\n1. Mengapa mobil yang bergerak dan membutuhkan bahan bakar tidak disebut makhluk hidup?\n2. Urutkan tingkat takson dari Kingdom sampai Spesies.",
                    'cp_element' => 'Pemahaman IPA & Keterampilan Proses (Fase D)',
                ],
                'evaluation' => [
                    'title' => 'Evaluasi Pemahaman: Klasifikasi Makhluk Hidup (Kelas VII)',
                    'instructions' => "Terhubung dengan materi: Klasifikasi Makhluk Hidup dan Kunci Dikotomi Sederhana.\nTujuan: Menguji pemahaman ciri kehidupan, urutan takson, dan penerapan kunci dikotomi.\nEstimasi durasi: 20 menit.\nRubrik jawaban singkat: Ketepatan ciri pembeda (50%), contoh nyata sesuai konteks (30%), kejelasan bahasa (20%).",
                    'questions' => [
                        [
                            'type' => 'multiple_choice',
                            'prompt' => 'Urutan tingkatan takson hewan dari kelompok yang paling umum ke paling khusus adalah...',
                            'max_points' => 40,
                            'options' => [
                                ['label' => 'Kingdom - Filum - Kelas - Ordo - Famili - Genus - Spesies', 'is_correct' => true],
                                ['label' => 'Spesies - Genus - Famili - Ordo - Kelas - Filum - Kingdom', 'is_correct' => false],
                                ['label' => 'Kingdom - Kelas - Filum - Famili - Ordo - Genus - Spesies', 'is_correct' => false],
                                ['label' => 'Kingdom - Ordo - Filum - Kelas - Genus - Famili - Spesies', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'true_false',
                            'prompt' => 'Kunci dikotomi disusun dalam bentuk pasangan pernyataan ciri yang saling berlawanan.',
                            'max_points' => 20,
                            'options' => [
                                ['label' => 'Benar', 'is_correct' => true],
                                ['label' => 'Salah', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'short_answer',
                            'prompt' => 'Pilih dua makhluk hidup di sekitar sekolah atau rumahmu, lalu sebutkan dua persamaan dan dua perbedaan ciri yang dapat digunakan untuk mengelompokkannya.',
                            'max_points' => 40,
                        ],
                    ],
                ],
            ],
            [
                'grade' => 'VII',
                'subject_code' => 'BIND',
                'sort_order' => 3,
                'published_days_ago' => 3,
                'material' => [
                    'title' => 'Memahami dan Menulis Teks Deskripsi Lingkungan Sekitar',
                    'topic' => 'Struktur dan Kebahasaan Teks Deskripsi',
                    'summary' => 'Menganalisis struktur identifikasi dan deskripsi bagian serta menyusun teks deskripsi yang kaya citraan indra dan ejaan baku.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Menulis paragraf sederhana dan penggunaan tanda baca dasar.',
                    'objectives' => "1. Mengidentifikasi tujuan, struktur (identifikasi dan deskripsi bagian), serta kosakata pancaindra pada teks deskripsi.\n2. Memperbaiki penggunaan huruf kapital dan kata depan (di-, ke-, dari) secara tepat.\n3. Menulis teks deskripsi singkat tentang ruang belajar atau tempat berkesan di lingkungan sekitar.",
                    'explanation' => "1. Hakikat dan Tujuan Teks Deskripsi\nTeks deskripsi adalah teks yang melukiskan objek, tempat, suasana, atau peristiwa secara konkret dan terperinci sehingga pembaca memperoleh gambaran indrawi seolah-olah melihat, mendengar, atau merasakannya secara langsung.\n\n2. Struktur Teks Deskripsi\n- Identifikasi (Gambaran Umum): memperkenalkan nama objek, lokasi geografis, serta informasi pengantar.\n- Deskripsi Bagian: merinci bagian-bagian objek berdasarkan pengamatan pancaindra (warna, ukuran, tata letak, suara, aroma, atau suasana).\n- Simpulan / Kesan Umum (opsional): menyampaikan kesan menyeluruh penulis terhadap objek.\n\n3. Kaidah Kebahasaan dan Ejaan Baku (EYD V)\n- Kata konkret dan kalimat perincian: ganti kalimat umum 'Ruang kelas nyaman' menjadi 'Ruang kelas VII B diterangi cahaya matahari pagi dari jendela besar di sisi timur'.\n- Citraan indra: visual (rak kayu cokelat), auditori (suara halaman buku dibalik), dan taktil (udara pagi yang sejuk).\n- Pembedaan kata depan 'di' dan awalan 'di-': kata depan penunjuk tempat ditulis terpisah ('di perpustakaan', 'di atas meja'), sedangkan imbuhan kata kerja pasif ditulis serangkai ('disimpan', 'dibaca').",
                    'glossary' => "- Identifikasi: bagian pembuka yang memperkenalkan identitas dan lokasi objek.\n- Kalimat perincian: kalimat yang memperjelas gambaran umum menjadi detail nyata.\n- Citraan indra: pilihan kata yang melibatkan penglihatan, pendengaran, atau perabaan.\n- Kata depan (preposisi): kata tugas penanda tempat/arah (di, ke, dari) yang ditulis terpisah.",
                    'simplified' => "Langkah 1: Apa itu Teks Deskripsi?\nTeks deskripsi adalah tulisan yang menggambarkan suatu tempat atau benda dengan jelas, seperti sedang memotret pakai kata-kata.\n\nLangkah 2: Dua Bagian Utama\n- Identifikasi: kenalkan nama tempat/bendanya dan letaknya.\n- Deskripsi Bagian: ceritakan detailnya (warnanya, bentuknya, suasananya).\n\nLangkah 3: Memakai Kata yang Jelas\nDaripada hanya menulis 'Perpustakaan bagus', tulis lebih jelas: 'Perpustakaan memiliki rak buku rapi dan kursi baca yang nyaman'.\n\nLangkah 4: Aturan Penulisan 'di'\n- Tempat -> tulis terpisah (contoh: di kelas, di meja).\n- Kata kerja -> tulis sambung (contoh: ditulis, dibaca).",
                    'book_reference' => 'Rakhma Subarna, Sofie Dewayani, & Cicilia Erni Setyowati (2021). Bahasa Indonesia untuk SMP Kelas VII. Pusat Perbukuan Kemendikbudristek (SIBI: https://buku.kemdikbud.go.id).',
                    'video' => [
                        'title' => 'Materi Teks Deskripsi | Mapel Bahasa Indonesia Kelas 7 | Kurikulum Merdeka',
                        'provider' => 'Feni Afriani (YouTube Pembelajaran Bahasa Indonesia SMP)',
                        'url' => 'https://www.youtube.com/watch?v=IB18q5r-YLY',
                        'language' => 'Bahasa Indonesia',
                        'captions' => 'Aktifkan fitur CC di pemutar YouTube bila memerlukan teks berjalan.',
                        'relevance' => 'Menjelaskan tujuan, ciri, struktur identifikasi dan deskripsi bagian, serta kaidah kebahasaan teks deskripsi Kelas VII.',
                        'summary' => 'Video mengulas pengertian teks deskripsi, contoh kalimat perincian pancaindra, struktur teks, dan cara membedakan penggunaan kata depan.',
                    ],
                    'visual_media' => "Sertakan kartu contoh foto ruang perpustakaan sekolah dengan teks alternatif rinci yang menggambarkan pencahayaan, rak buku, dan suasana tenang sebagai pemantik menulis.",
                    'review' => "Rangkuman: Teks deskripsi yang baik memadukan struktur runtut, pilihan kata konkret, dan ejaan tepat.\n\nPertanyaan Ulasan:\n1. Apa perbedaan bagian identifikasi dan deskripsi bagian?\n2. Perbaiki kalimat: 'Buku cerita itu diletakan dimeja belajar'.",
                    'cp_element' => 'Membaca dan Memirsa; Menulis (Fase D)',
                ],
                'evaluation' => [
                    'title' => 'Tugas Evaluasi: Struktur & Kebahasaan Teks Deskripsi (Kelas VII)',
                    'instructions' => "Terhubung dengan materi: Memahami dan Menulis Teks Deskripsi Lingkungan Sekitar.\nTujuan: Menguji pemahaman struktur teks deskripsi, kaidah ejaan, dan keterampilan menulis paragraf deskripsi.\nEstimasi durasi: 25 menit.\nRubrik paragraf deskripsi: Kelengkapan struktur (40%), penggunaan kata konkret/indra (30%), ketepatan ejaan & kata depan (30%).",
                    'questions' => [
                        [
                            'type' => 'multiple_choice',
                            'prompt' => 'Penulisan kata depan dan imbuhan yang tepat terdapat pada kalimat...',
                            'max_points' => 30,
                            'options' => [
                                ['label' => 'Catatan pelajaran itu disimpan di dalam map biru.', 'is_correct' => true],
                                ['label' => 'Catatan pelajaran itu di simpan didalam map biru.', 'is_correct' => false],
                                ['label' => 'Catatan pelajaran itu disimpan didalam map biru.', 'is_correct' => false],
                                ['label' => 'Catatan pelajaran itu di simpan di dalam map biru.', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'true_false',
                            'prompt' => 'Bagian identifikasi pada teks deskripsi berfungsi memperkenalkan nama dan gambaran umum objek yang akan dijelaskan.',
                            'max_points' => 20,
                            'options' => [
                                ['label' => 'Benar', 'is_correct' => true],
                                ['label' => 'Salah', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'short_answer',
                            'prompt' => 'Tuliskan satu paragraf teks deskripsi (4 sampai 5 kalimat) tentang ruang belajar atau sudut favoritmu di sekolah dengan memperhatikan penulisan kata depan yang tepat.',
                            'max_points' => 50,
                        ],
                    ],
                ],
            ],
            [
                'grade' => 'VII',
                'subject_code' => 'PPKN',
                'sort_order' => 4,
                'published_days_ago' => 4,
                'material' => [
                    'title' => 'Norma, Aturan, dan Penerapan Nilai Pancasila di Sekolah',
                    'topic' => 'Macam-macam Norma dan Perilaku Sesuai Nilai Pancasila',
                    'summary' => 'Memahami fungsi norma kesopanan, kesusilaan, agama, dan hukum serta penerapannya dalam kehidupan sehari-hari di lingkungan sekolah inklusif.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Pengenalan aturan di rumah dan sekolah pada Fase C.',
                    'objectives' => "1. Menjelaskan pengertian dan fungsi empat macam norma dalam masyarakat.\n2. Memberikan contoh perilaku menghargai keberagaman di sekolah inklusif sesuai sila-sila Pancasila.\n3. Menganalisis akibat pelanggaran norma terhadap ketertiban bersama.",
                    'explanation' => "Norma adalah pedoman perilaku yang disepakati bersama agar kehidupan berjalan tertib, adil, dan saling menghormati. Terdapat empat jenis norma: norma agama, norma kesusilaan, norma kesopanan, dan norma hukum.\n\nDi lingkungan sekolah inklusif, penerapan norma dan nilai Pancasila tampak saat siswa saling membantu teman yang membutuhkan dukungan belajar, antre secara tertib, berbicara santun, dan tidak mengejek perbedaan latar belakang maupun cara belajar.",
                    'glossary' => "- Norma hukum: aturan tertulis yang dibuat lembaga berwenang dan memiliki sanksi tegas.\n- Norma kesopanan: aturan pergaulan tentang tata krama dan saling menghormati.\n- Inklusif: sikap terbuka dan adil yang memberi kesempatan setara bagi semua warga sekolah.",
                    'simplified' => "1. Norma adalah aturan agar semua orang hidup rukun dan tertib.\n2. Ada 4 norma: agama, kesusilaan (hati nurani), kesopanan (tata krama), dan hukum (aturan tertulis negara).\n3. Contoh di sekolah: menyapa guru dengan sopan, menaati tata tertib, dan menghargai setiap teman.",
                    'visual_media' => "Gunakan tabel perbandingan 4 kolom (Jenis Norma, Sumber, Contoh di Sekolah, Sanksi) dengan header tabel jelas (`<th>`) agar mudah dinavigasi pembaca layar.",
                    'review' => "Rangkuman: Ketaatan pada norma menjaga hak dan kenyamanan seluruh warga sekolah.\n\nPertanyaan Ulasan:\n1. Sebutkan perbedaan norma kesopanan dan norma hukum.\n2. Berikan dua contoh pengamalan sila kedua Pancasila di kelas.",
                    'book_reference' => 'Yayat Suryatna, Ai Tin Sumartini, Devita Puspa Sari, & Dwi Indah Mustiko Ningrum (2023). Pendidikan Pancasila untuk SMP/MTs Kelas VII. Pusat Perbukuan Kemendikbudristek (SIBI: https://buku.kemdikbud.go.id).',
                    'cp_element' => 'Undang-Undang Dasar NRI Tahun 1945; Pancasila (Fase D)',
                ],
                'evaluation' => [
                    'title' => 'Evaluasi: Norma dan Nilai Pancasila di Lingkungan Sekolah (Kelas VII)',
                    'instructions' => "Terhubung dengan materi: Norma, Aturan, dan Penerapan Nilai Pancasila di Sekolah.\nEstimasi durasi: 20 menit.\nRubrik jawaban singkat: Kesesuaian dengan jenis norma/sila (50%), contoh nyata di sekolah (30%), alasan manfaatnya (20%).",
                    'questions' => [
                        [
                            'type' => 'multiple_choice',
                            'prompt' => 'Norma yang bersumber dari aturan tertulis pemerintah dan memiliki sanksi tegas serta memaksa adalah...',
                            'max_points' => 40,
                            'options' => [
                                ['label' => 'Norma kesopanan', 'is_correct' => false],
                                ['label' => 'Norma hukum', 'is_correct' => true],
                                ['label' => 'Norma kesusilaan', 'is_correct' => false],
                                ['label' => 'Norma kebiasaan', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'true_false',
                            'prompt' => 'Menghargai perbedaan cara belajar teman sekelas merupakan perwujudan nilai kemanusiaan dan persatuan dalam Pancasila.',
                            'max_points' => 20,
                            'options' => [
                                ['label' => 'Benar', 'is_correct' => true],
                                ['label' => 'Salah', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'short_answer',
                            'prompt' => 'Jelaskan satu contoh aturan kelas yang paling penting menurutmu dan uraikan mengapa aturan tersebut membantu semua siswa belajar dengan nyaman.',
                            'max_points' => 40,
                        ],
                    ],
                ],
            ],
            [
                'grade' => 'VII',
                'subject_code' => 'IPS',
                'sort_order' => 5,
                'published_days_ago' => 5,
                'material' => [
                    'title' => 'Konektivitas Antarruang dan Interaksi Sosial di Masyarakat',
                    'topic' => 'Kondisi Geografis Indonesia dan Bentuk Interaksi Sosial',
                    'summary' => 'Memahami hubungan antarwilayah Indonesia serta bentuk interaksi sosial asosiatif (kerja sama) dan disosiatif dalam kehidupan sehari-hari.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Pengetahuan peta dasar Indonesia dan keragaman wilayah Fase C.',
                    'objectives' => "1. Menjelaskan mengapa perbedaan potensi sumber daya antarwilayah mendorong konektivitas antarruang.\n2. Membedakan interaksi sosial asosiatif dan disosiatif beserta contohnya.",
                    'explanation' => "Setiap wilayah di Indonesia memiliki karakteristik geografis dan sumber daya berbeda. Wilayah pesisir menghasilkan ikan, sedangkan wilayah pegunungan menghasilkan sayuran. Perbedaan ini mendorong saling melengkapi (complementarity) melalui distribusi barang dan transportasi.\n\nInteraksi sosial adalah hubungan timbal balik antarindividu atau kelompok. Bentuk asosiatif mempererat persatuan (kerja sama, gotong royong, akomodasi), sedangkan bentuk disosiatif mengarah pada persaingan atau pertentangan yang perlu dikelola secara sehat.",
                    'glossary' => "- Konektivitas antarruang: keterhubungan antarwilayah melalui perpindahan manusia, barang, dan informasi.\n- Interaksi asosiatif: interaksi yang mengarah pada kerja sama dan persatuan.\n- Akomodasi: upaya meredakan perselisihan untuk mencapai kesepakatan.",
                    'simplified' => "1. Tiap daerah menghasilkan barang berbeda (pantai: ikan, gunung: sayur), sehingga daerah saling terhubung lewat perdagangan.\n2. Interaksi asosiatif adalah hubungan yang menyatukan, seperti kerja kelompok dan gotong royong.\n3. Jika ada perbedaan pendapat, kita selesaikan lewat musyawarah (akomodasi).",
                    'visual_media' => "Peta sederhana jalur distribusi komoditas pesisir ke pegunungan disertai deskripsi teks alur distribusi agar tetap aksesibel tanpa bergantung warna peta.",
                    'review' => "Rangkuman: Konektivitas ruang dan kerja sama sosial menjadi penggerak utama kehidupan ekonomi dan sosial.\n\nPertanyaan Ulasan:\n1. Berikan contoh barang di rumahmu yang berasal dari daerah lain.\n2. Sebutkan dua contoh interaksi asosiatif di lingkungan tempat tinggalmu.",
                    'cp_element' => 'Pemahaman Konsep IPS; Keterampilan Proses (Fase D)',
                ],
            ],
            [
                'grade' => 'VII',
                'subject_code' => 'BING',
                'sort_order' => 6,
                'published_days_ago' => 6,
                'material' => [
                    'title' => 'Introducing Yourself, Daily Routines, and School Schedules',
                    'topic' => 'Self-Introduction & Simple Present Tense for Daily Activities',
                    'summary' => 'Using polite English expressions to introduce oneself, state hobbies, and describe daily school routines using simple present tense.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Basic English vocabulary (greetings, numbers, days of the week).',
                    'objectives' => "1. Introduce yourself and ask for basic personal information politely in English.\n2. Describe daily school schedules using simple present tense (I study, She reads).\n3. Read a short student profile and answer comprehension questions accurately.",
                    'explanation' => "To introduce yourself in English, you can say:\n'Hello, my name is Sinta. I am a seventh-grade student at Sekolah Pilot AksesKelas. I live in Bandung and I enjoy reading science articles.'\n\nSimple Present Tense is used for habits and schedules:\n- Subject I/You/We/They + base verb: 'We study Mathematics on Monday.'\n- Subject He/She/It + verb-s/es: 'Raka goes to the library at 10 a.m.'",
                    'glossary' => "- Routine: kegiatan yang dilakukan secara teratur setiap hari atau setiap minggu.\n- Simple Present Tense: bentuk kata kerja untuk menyatakan fakta umum dan kebiasaan.\n- Schedule: jadwal pelajaran atau kegiatan.",
                    'simplified' => "1. Perkenalan singkat: 'Hello, my name is [Nama]. I am in Grade 7.'\n2. Untuk jadwal rutin, gunakan kata kerja dasar: 'I study English on Tuesday.'\n3. Khusus subjek He/She/It, tambahkan -s/-es pada kata kerja: 'She reads a book.'",
                    'visual_media' => "Sertakan contoh kartu jadwal mingguan (Monday-Friday) dalam tabel teks terstruktur dan audio pelafalan lambat (0.75x - 1.00x) melalui fitur TTS.",
                    'review' => "Summary: Use clear greetings for introductions and remember the -s/-es rule for third-person singular subjects.\n\nReview Questions:\n1. Write 3 sentences about your Monday school schedule.\n2. Complete: 'My teacher ___ (explain) the lesson clearly.'",
                    'cp_element' => 'Menyimak-Berbicara; Membaca-Memirsa; Menulis-Mempresentasikan (Fase D)',
                ],
            ],
            [
                'grade' => 'VII',
                'subject_code' => 'INF',
                'sort_order' => 7,
                'published_days_ago' => 7,
                'material' => [
                    'title' => 'Berpikir Komputasional: Dekomposisi, Pola, Abstraksi, dan Algoritma',
                    'topic' => 'Empat Pilar Berpikir Komputasional',
                    'summary' => 'Memecahkan masalah sehari-hari secara sistematis menggunakan dekomposisi, pengenalan pola, abstraksi, dan penyusunan algoritma langkah demi langkah.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Pengalaman menyusun langkah kerja sederhana.',
                    'objectives' => "1. Menjelaskan empat pilar berpikir komputasional dengan bahasa sendiri.\n2. Menyusun algoritma penyelesaian masalah sederhana secara runtut dan tidak ambigu.\n3. Mengidentifikasi pola berulang untuk membuat solusi lebih efisien.",
                    'explanation' => "1. Pengertian Berpikir Komputasional\nBerpikir komputasional (computational thinking) adalah pendekatan pemecahan masalah secara sistematis, logis, dan terukur sehingga solusinya dapat dipahami manusia maupun dieksekusi oleh sistem komputer. Kemampuan ini tidak terbatas pada pemrograman, melainkan berguna untuk merencanakan kegiatan, mengolah data, dan menyelesaikan persoalan harian.\n\n2. Empat Pilar Utama Berpikir Komputasional\n- Dekomposisi: menguraikan persoalan besar menjadi beberapa subpersoalan yang lebih kecil dan mudah dikelola.\n- Pengenalan Pola (Pattern Recognition): mengidentifikasi kesamaan, keteraturan, atau pengulangan di antara subpersoalan sehingga solusi yang sama dapat digunakan ulang.\n- Abstraksi: menyaring informasi untuk mempertahankan elemen penting dan menyingkirkan detail yang tidak berpengaruh pada solusi.\n- Algoritma: merumuskan urutan langkah kerja yang jelas, terbatas, dan tidak ambigu dari keadaan awal hingga tujuan tercapai.\n\n3. Studi Kasus: Mengatur Jadwal Piket Kelas VII B\n- Dekomposisi: pecah tugas menjadi menyapu lantai, merapikan meja, menghapus papan tulis, dan memeriksa lampu.\n- Pola: jadwal berulang setiap hari Senin sampai Jumat dengan pembagian 5 kelompok tetap.\n- Abstraksi: fokus pada nama siswa, hari tugas, dan jenis pekerjaan (abaikan warna tas atau hobi siswa).\n- Algoritma: (1) Datang 15 menit lebih awal, (2) Cek daftar tugas kelompok, (3) Kerjakan tugas sesuai pembagian, (4) Periksa kerapian bersama, (5) Tandai selesai pada lembar piket.",
                    'glossary' => "- Dekomposisi: pemecahan masalah kompleks menjadi bagian-bagian kecil.\n- Pengenalan pola: menemukan kesamaan atau aturan yang berulang pada data/masalah.\n- Abstraksi: memilih informasi inti dan mengabaikan detail yang tidak relevan.\n- Algoritma: urutan langkah logis dan jelas untuk menyelesaikan masalah.",
                    'simplified' => "Langkah 1: Dekomposisi (Pecah Masalah)\nMasalah besar terasa berat. Pecah dulu jadi tugas-tugas kecil yang mudah dikerjakan satu per satu.\n\nLangkah 2: Pengenalan Pola (Cari yang Berulang)\nLihat bagian mana yang sama atau berulang. Misalnya jadwal piket yang berulang setiap minggu.\n\nLangkah 3: Abstraksi (Ambil yang Penting Saja)\nFokus pada informasi yang benar-benar dibutuhkan. Abaikan hal yang tidak memengaruhi hasil.\n\nLangkah 4: Algoritma (Tulis Langkah Berurutan)\nBuat daftar langkah dari nomor 1 sampai selesai secara urut dan jelas agar siapa pun bisa mengikutinya.",
                    'book_reference' => 'Maresha Caroline Wijanto, Irya Wisnubhadra, Vania Natali, dkk. (2021). Informatika untuk SMP Kelas VII. Pusat Perbukuan Kemendikbudristek (SIBI: https://buku.kemdikbud.go.id).',
                    'video' => [
                        'title' => 'Berpikir Komputasional | Informatika Kelas 7 Bagian 1 | Guru Teknik',
                        'provider' => 'Ayootech (YouTube Pembelajaran Informatika SMP)',
                        'url' => 'https://www.youtube.com/watch?v=PI4Sl0Yhe-E',
                        'language' => 'Bahasa Indonesia',
                        'captions' => 'Gunakan fitur CC di pemutar YouTube untuk mengaktifkan subtitle otomatis.',
                        'relevance' => 'Menjelaskan konsep dasar berpikir komputasional dan penerapan 4 pilarnya pada mata pelajaran Informatika Kelas VII Kurikulum Merdeka.',
                        'summary' => 'Video menguraikan cara memecah masalah kompleks (dekomposisi), mengenali pola, melakukan abstraksi, dan menyusun algoritma langkah demi langkah.',
                    ],
                    'visual_media' => "Diagram alir (flowchart) 4 kotak berurutan untuk algoritma berangkat sekolah disertai daftar bernomor sebagai alternatif teks bagi pembaca layar.",
                    'review' => "Rangkuman: Berpikir komputasional membantu kita menyelesaikan masalah lebih rapi, cepat, dan mudah diperiksa ulang.\n\nPertanyaan Ulasan:\n1. Jelaskan perbedaan abstraksi dan dekomposisi.\n2. Buat 5 langkah algoritma menyiapkan tas sekolah sesuai jadwal besok.",
                    'cp_element' => 'Berpikir Komputasional (BK) (Fase D)',
                ],
                'evaluation' => [
                    'title' => 'Evaluasi: Empat Pilar Berpikir Komputasional (Kelas VII)',
                    'instructions' => "Terhubung dengan materi: Berpikir Komputasional: Dekomposisi, Pola, Abstraksi, dan Algoritma.\nEstimasi durasi: 20 menit.\nRubrik jawaban singkat: Urutan langkah logis (50%), kejelasan/tidak ambigu (30%), kelengkapan awal hingga selesai (20%).",
                    'questions' => [
                        [
                            'type' => 'multiple_choice',
                            'prompt' => 'Memecah tugas membuat majalah dinding kelas menjadi bagian penulisan artikel, ilustrasi, dan tata letak merupakan penerapan pilar...',
                            'max_points' => 40,
                            'options' => [
                                ['label' => 'Dekomposisi', 'is_correct' => true],
                                ['label' => 'Abstraksi', 'is_correct' => false],
                                ['label' => 'Enkripsi', 'is_correct' => false],
                                ['label' => 'Kompilasi', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'true_false',
                            'prompt' => 'Algoritma harus ditulis secara urut dan jelas agar setiap orang yang mengikutinya mendapatkan hasil yang konsisten.',
                            'max_points' => 20,
                            'options' => [
                                ['label' => 'Benar', 'is_correct' => true],
                                ['label' => 'Salah', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'short_answer',
                            'prompt' => 'Tuliskan algoritma 5 langkah untuk mencari satu buku tertentu di rak perpustakaan sekolah.',
                            'max_points' => 40,
                        ],
                    ],
                ],
            ],
            [
                'grade' => 'VII',
                'subject_code' => 'PABP',
                'sort_order' => 8,
                'published_days_ago' => 8,
                'material' => [
                    'title' => 'Akhlak Mulia: Kejujuran, Empati, dan Toleransi dalam Pergaulan Remaja',
                    'topic' => 'Penerapan Nilai Kejujuran dan Saling Menghargai',
                    'summary' => 'Memahami makna kejujuran, empati, dan toleransi antarumat beragama sebagai wujud perilaku berakhlak mulia di lingkungan sekolah dan masyarakat.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Pemahaman perilaku terpuji dalam kehidupan sehari-hari di Fase C.',
                    'objectives' => "1. Menjelaskan makna kejujuran dan empati dalam kehidupan remaja.\n2. Menunjukkan contoh sikap toleransi dan saling menghormati antar teman yang berbeda latar belakang.",
                    'explanation' => "Kejujuran adalah kesesuaian antara niat, ucapan, dan perbuatan. Dalam belajar, kejujuran ditunjukkan dengan mengerjakan tugas secara mandiri, mengakui kesalahan bila keliru, dan tidak menyontek.\n\nEmpati dan toleransi mendorong kita memahami perasaan orang lain serta menghormati keyakinan dan kebiasaan baik teman di sekolah tanpa merendahkan siapa pun.",
                    'glossary' => "- Kejujuran: keselarasan antara perkataan dan tindakan yang benar.\n- Empati: kemampuan memahami dan peduli terhadap kondisi orang lain.\n- Toleransi: sikap saling menghormati perbedaan keyakinan dan latar belakang.",
                    'simplified' => "1. Jujur berarti berkata dan bertindak sesuai kenyataan, termasuk saat mengerjakan tugas.\n2. Empati berarti peduli pada kesulitan teman.\n3. Toleransi berarti menghormati perbedaan di sekolah agar suasana belajar damai.",
                    'visual_media' => "Gunakan skenario studi kasus bergambar tentang kerja kelompok yang adil dan saling menghargai, lengkap dengan transkrip dialog.",
                    'review' => "Rangkuman: Kejujuran membangun kepercayaan, sementara empati dan toleransi menjaga kerukunan.\n\nPertanyaan Ulasan:\n1. Mengapa jujur saat evaluasi penting bagi perkembangan belajarmu sendiri?\n2. Berikan satu contoh sikap empati di kelas.",
                    'cp_element' => 'Akhlak / Budi Pekerti (Fase D)',
                ],
            ],
            [
                'grade' => 'VII',
                'subject_code' => 'PJOK',
                'sort_order' => 9,
                'published_days_ago' => 9,
                'material' => [
                    'title' => 'Kebugaran Jasmani, Pemanasan Aman, dan Pola Hidup Sehat Remaja',
                    'topic' => 'Aktivitas Kebugaran Jasmani yang Adaptif dan Gizi Seimbang',
                    'summary' => 'Memahami komponen kebugaran jasmani, pentingnya pemanasan dan pendinginan, serta latihan gerak yang dapat disesuaikan dengan kemampuan setiap siswa.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Pengetahuan gerak dasar lokomotor dan nonlokomotor.',
                    'objectives' => "1. Menjelaskan fungsi pemanasan sebelum olahraga dan pendinginan setelah olahraga.\n2. Mengidentifikasi komponen kebugaran jasmani (daya tahan, kekuatan, kelenturan) dan variasi gerak yang aman.\n3. Menerapkan kebiasaan gizi seimbang dan istirahat cukup.",
                    'explanation' => "Kebugaran jasmani adalah kemampuan tubuh melakukan aktivitas sehari-hari tanpa kelelahan berlebihan. Setiap latihan fisik sebaiknya dimulai dengan pemanasan (5 sampai 10 menit) untuk meningkatkan aliran darah dan mencegah cedera, lalu diakhiri dengan pendinginan.\n\nAktivitas kebugaran bersifat adaptif: peregangan lengan, jalan cepat, atau latihan pernapasan dapat disesuaikan intensitasnya mengikuti kondisi masing-masing siswa agar semua dapat berpartisipasi dengan aman.",
                    'glossary' => "- Pemanasan (warm-up): gerakan ringan sebelum latihan inti untuk menyiapkan otot dan sendi.\n- Kelenturan: kemampuan sendi bergerak secara nyaman dalam rentang gerak yang aman.\n- Gizi seimbang: pola makan harian yang memuat karbohidrat, protein, sayur, buah, dan air cukup.",
                    'simplified' => "1. Selalu mulai olahraga dengan pemanasan 5-10 menit agar otot tidak kaget.\n2. Akhiri dengan pendinginan agar detak jantung kembali tenang.\n3. Gerakan olahraga bisa disesuaikan dengan kemampuan tubuh masing-masing.",
                    'visual_media' => "Ilustrasi langkah peregangan leher, bahu, dan pergelangan tangan yang dapat dilakukan sambil berdiri maupun duduk, lengkap dengan deskripsi teks setiap pose.",
                    'review' => "Rangkuman: Olahraga teratur yang aman, gizi seimbang, dan tidur cukup menjaga fokus belajar.\n\nPertanyaan Ulasan:\n1. Mengapa pemanasan tidak boleh dilewatkan sebelum latihan inti?\n2. Sebutkan tiga komponen kebugaran jasmani.",
                    'cp_element' => 'Keterampilan Gerak; Gaya Hidup Aktif dan Sehat (Fase D)',
                ],
            ],
            [
                'grade' => 'VII',
                'subject_code' => 'SENI',
                'sort_order' => 10,
                'published_days_ago' => 10,
                'material' => [
                    'title' => 'Unsur Seni Rupa dan Prinsip Komposisi pada Karya Poster Edukasi',
                    'topic' => 'Garis, Bentuk, Warna, Tipografi, dan Keseimbangan Visual',
                    'summary' => 'Mengenal unsur dasar seni rupa dan menerapkannya untuk merancang poster informasi sekolah yang rapi, kontras, dan mudah dibaca semua orang.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Menggambar bentuk dasar dan mengenal warna primer/sekunder.',
                    'objectives' => "1. Mengidentifikasi unsur seni rupa (garis, bentuk, warna, tekstur, ruang) pada karya poster.\n2. Menerapkan prinsip hierarki visual dan kontras warna agar informasi mudah dibaca.",
                    'explanation' => "Poster edukasi yang efektif memadukan unsur seni rupa (garis, bidang, warna, ruang kosong) dengan prinsip desain seperti keseimbangan, penekanan (focal point), dan kesatuan.\n\nSalah satu prinsip terpenting adalah keterbacaan: gunakan kontras warna yang kuat antara teks dan latar belakang, ukuran judul yang jauh lebih besar daripada isi, serta ruang kosong yang cukup agar mata pembaca tidak lelah.",
                    'glossary' => "- Komposisi: penataan unsur visual dalam satu bidang karya agar harmonis.\n- Focal point: pusat perhatian utama yang pertama kali dilihat pembaca.\n- Kontras: perbedaan tingkat terang-gelap warna untuk memperjelas keterbacaan.",
                    'simplified' => "1. Unsur seni rupa meliputi garis, bentuk, warna, tekstur, dan ruang kosong.\n2. Poster yang baik punya satu judul besar yang jelas, warna teks kontras dengan latar, dan tidak terlalu penuh.\n3. Ruang kosong membantu pembaca menangkap pesan lebih cepat.",
                    'visual_media' => "Perbandingan visual dua poster sederhana (satu terlalu padat, satu tersusun rapi dengan hierarki judul dan kontras kuat) beserta deskripsi teks alasan perbedaannya.",
                    'review' => "Rangkuman: Prinsip komposisi dan kontras membuat karya seni sekaligus komunikatif dan inklusif.\n\nPertanyaan Ulasan:\n1. Apa fungsi ruang kosong (whitespace) dalam sebuah poster?\n2. Mengapa warna teks abu-abu muda di atas latar putih sebaiknya dihindari?",
                    'cp_element' => 'Mengalami; Menciptakan; Merefleksikan (Seni Rupa Fase D)',
                ],
            ],
            [
                'grade' => 'VII',
                'subject_code' => 'KAI',
                'sort_order' => 11,
                'published_days_ago' => 11,
                'material' => [
                    'title' => 'Pengenalan Logika Koding Blok dan Prinsip Dasar Kecerdasan Artifisial',
                    'topic' => 'Urutan Perintah, Percabangan Sederhana, dan Cara Kerja AI Sehari-hari',
                    'summary' => 'Materi mata pelajaran pilihan (Permendikdasmen No. 13/2025): memahami logika urutan/percabangan serta mengenal contoh dan batasan kecerdasan artifisial secara kritis.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Berpikir komputasional dasar (urutan langkah/algoritma).',
                    'objectives' => "1. Menyusun logika perintah berurutan dan percabangan 'jika-maka' (if-else) sederhana.\n2. Mengidentifikasi contoh pemanfaatan Kecerdasan Artifisial (AI) di sekitar kita (penerjemah teks, pembaca suara, filter spam).\n3. Menjelaskan mengapa hasil AI tetap harus diperiksa ulang oleh manusia.",
                    'explanation' => "Dalam pemrograman dasar, komputer menjalankan instruksi secara tepat sesuai urutan (sekuens) dan dapat mengambil keputusan menggunakan percabangan (jika syarat terpenuhi, lakukan A; jika tidak, lakukan B).\n\nKecerdasan Artifisial (AI) adalah sistem komputer yang dilatih menggunakan data dalam jumlah besar untuk mengenali pola, misalnya mengubah teks menjadi suara atau merekomendasikan bacaan. Namun, AI tidak memiliki kesadaran atau tanggung jawab moral, serta bisa keliru jika datanya bias atau tidak lengkap. Oleh karena itu, manusia tetap menjadi pengambil keputusan utama.",
                    'glossary' => "- Percabangan (if-else): aturan logika yang memilih tindakan berdasarkan syarat benar atau salah.\n- Kecerdasan Artifisial (AI): sistem perangkat lunak yang mengenali pola dari data untuk membantu tugas tertentu.\n- Verifikasi fakta: pemeriksaan kebenaran informasi dengan sumber tepercaya.",
                    'simplified' => "1. Koding memberi instruksi jelas ke komputer menggunakan urutan langkah dan syarat 'jika-maka'.\n2. AI belajar dari banyak contoh data untuk membantu tugas seperti menerjemahkan bahasa atau membaca teks.\n3. AI bisa salah, jadi kita harus selalu memeriksa kembali hasilnya.",
                    'visual_media' => "Diagram blok alur 'Jika nilai >= 75 maka Tuntas, Jika tidak maka Latihan Ulang' disajikan sebagai blok teks terstruktur yang mudah dibaca screen reader.",
                    'review' => "Rangkuman: Logika koding melatih ketelitian bernalar, sementara literasi AI melatih kita memanfaatkan teknologi secara kritis dan etis.\n\nPertanyaan Ulasan:\n1. Buat satu contoh aturan 'jika-maka' dalam kegiatan sekolah.\n2. Mengapa jawaban AI tidak boleh langsung dianggap pasti benar?",
                    'cp_element' => 'Koding dan Kecerdasan Artifisial (Mata Pelajaran Pilihan SMP)',
                ],
                'evaluation' => [
                    'title' => 'Evaluasi Pilihan: Logika Percabangan & Literasi AI (Kelas VII)',
                    'instructions' => "Terhubung dengan materi: Pengenalan Logika Koding Blok dan Prinsip Dasar Kecerdasan Artifisial (Mata Pelajaran Pilihan).\nEstimasi durasi: 20 menit.\nRubrik jawaban singkat: Ketepatan struktur jika-maka (50%), relevansi konteks (30%), kejelasan penulisan (20%).",
                    'questions' => [
                        [
                            'type' => 'multiple_choice',
                            'prompt' => 'Pernyataan berikut yang paling tepat tentang penggunaan Kecerdasan Artifisial (AI) dalam belajar adalah...',
                            'max_points' => 40,
                            'options' => [
                                ['label' => 'AI membantu mengolah informasi, tetapi hasilnya tetap harus diperiksa ulang dengan sumber tepercaya.', 'is_correct' => true],
                                ['label' => 'Semua jawaban AI selalu 100% benar dan tidak perlu dicek lagi.', 'is_correct' => false],
                                ['label' => 'AI dapat menggantikan seluruh proses berpikir siswa.', 'is_correct' => false],
                                ['label' => 'AI bekerja tanpa menggunakan data sama sekali.', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'true_false',
                            'prompt' => 'Struktur percabangan (jika-maka) memungkinkan program memilih tindakan berbeda tergantung kondisi yang terjadi.',
                            'max_points' => 20,
                            'options' => [
                                ['label' => 'Benar', 'is_correct' => true],
                                ['label' => 'Salah', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'short_answer',
                            'prompt' => 'Tuliskan satu contoh aturan percabangan (JIKA ... MAKA ... SELAIN ITU ...) untuk pengingat membawa payung sebelum berangkat sekolah.',
                            'max_points' => 40,
                        ],
                    ],
                ],
            ],

            // =================================================================
            // KELAS VIII (Usulan Progresi Fase D - Kesulitan Menengah)
            // =================================================================
            [
                'grade' => 'VIII',
                'subject_code' => 'MTK',
                'sort_order' => 1,
                'published_days_ago' => 2,
                'material' => [
                    'title' => 'Sistem Persamaan Linear Dua Variabel (SPLDV) untuk Masalah Kontekstual',
                    'topic' => 'Pemodelan SPLDV dengan Metode Substitusi dan Eliminasi',
                    'summary' => 'Menyusun model matematika dua variabel dari persoalan harga barang dan menyelesaikannya menggunakan metode substitusi serta eliminasi.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Persamaan linear satu variabel dan operasi bentuk aljabar (Kelas VII).',
                    'objectives' => "1. Mengubah masalah kontekstual menjadi dua persamaan linear dua variabel.\n2. Menentukan penyelesaian SPLDV dengan metode substitusi atau eliminasi.\n3. Memeriksa kembali kebenaran nilai variabel pada persamaan awal.",
                    'explanation' => "1. Bentuk Umum SPLDV\nSistem Persamaan Linear Dua Variabel (SPLDV) adalah pasangan dua persamaan linear dengan dua variabel (umumnya x dan y) berpangkat satu: a1x + b1y = c1 dan a2x + b2y = c2. Penyelesaian SPLDV adalah pasangan nilai (x, y) yang memenuhi kedua persamaan sekaligus.\n\n2. Metode Penyelesaian (Eliminasi, Substitusi, dan Gabungan)\n- Eliminasi: menyamakan koefisien salah satu variabel lalu menjumlahkan atau mengurangkan kedua persamaan agar variabel tersebut hilang.\n- Substitusi: menyatakan satu variabel dalam bentuk variabel lain, lalu memasukkannya ke persamaan kedua.\n- Metode Gabungan: menggunakan eliminasi untuk menemukan nilai variabel pertama, lalu substitusi untuk menemukan variabel kedua (paling cepat dan akurat).\n\n3. Contoh Soal Bertahap\nHarga 2 buku tulis (x) dan 1 pensil (y) adalah Rp11.000 -> 2x + y = 11.000 (Persamaan 1).\nHarga 1 buku tulis (x) dan 1 pensil (y) adalah Rp7.000 -> x + y = 7.000 (Persamaan 2).\nLangkah 1 (Eliminasi y): (2x + y) - (x + y) = 11.000 - 7.000 -> x = 4.000.\nLangkah 2 (Substitusi x = 4.000 ke Persamaan 2): 4.000 + y = 7.000 -> y = 3.000.\nLangkah 3 (Verifikasi): 2(4.000) + 3.000 = 11.000 (cocok). Jadi harga 1 buku Rp4.000 dan 1 pensil Rp3.000.",
                    'glossary' => "- Variabel: huruf pengganti nilai yang belum diketahui (x, y).\n- Koefisien: bilangan pengali di depan variabel.\n- Eliminasi: menghilangkan satu variabel dengan penjumlahan atau pengurangan persamaan.\n- Substitusi: mengganti satu variabel dengan nilai yang sudah ditemukan.",
                    'simplified' => "Langkah 1: Beri Nama Huruf\nMisalkan harga buku = x, harga pensil = y.\n\nLangkah 2: Tulis Dua Persamaan\n2x + y = 11.000 dan x + y = 7.000.\n\nLangkah 3: Hilangkan Satu Huruf (Eliminasi)\nKurangkan persamaan atas dengan bawah: 2x - x = x, y - y = 0, 11.000 - 7.000 = 4.000. Jadi x = 4.000.\n\nLangkah 4: Masukkan Nilainya (Substitusi)\nGanti x dengan 4.000 di x + y = 7.000 -> 4.000 + y = 7.000 -> y = 3.000.",
                    'book_reference' => 'Mohammad Tohir, Abdur Rahman Asari, Ahmad Choirul Anam, & Ibnu Taufiq (2022). Matematika untuk SMP/MTs Kelas VIII. Pusat Perbukuan Kemendikbudristek (SIBI: https://buku.kemdikbud.go.id).',
                    'video' => [
                        'title' => 'SISTEM PERSAMAAN LINEAR DUA VARIABEL (METODE GABUNGAN)',
                        'provider' => 'Seekor Lebah (YouTube Pembelajaran Matematika SMP)',
                        'url' => 'https://www.youtube.com/watch?v=6blFBrVKcyA',
                        'language' => 'Bahasa Indonesia',
                        'captions' => 'Gunakan fitur CC di pemutar YouTube untuk mengaktifkan subtitle otomatis.',
                        'relevance' => 'Mendemonstrasikan langkah penyelesaian SPLDV dengan metode gabungan eliminasi dan substitusi secara runtut.',
                        'summary' => 'Video membahas cara menyamakan koefisien pada eliminasi, dilanjutkan substitusi untuk memperoleh himpunan penyelesaian (x, y) pada beberapa contoh soal SMP.',
                    ],
                    'visual_media' => "Grafik dua garis lurus yang berpotongan di titik (4000, 3000) dengan label sumbu jelas dan deskripsi teks koordinat titik potong.",
                    'review' => "Rangkuman: SPLDV efektif menyelesaikan persoalan yang melibatkan dua besaran tak diketahui sekaligus.\n\nPertanyaan Ulasan:\n1. Selesaikan SPLDV: x + y = 10 dan x - y = 2.",
                    'cp_element' => 'Aljabar (Fase D)',
                ],
                'evaluation' => [
                    'title' => 'Evaluasi Progresi: SPLDV (Kelas VIII)',
                    'instructions' => "Terhubung dengan materi: Sistem Persamaan Linear Dua Variabel (Kelas VIII).\nEstimasi durasi: 25 menit.\nRubrik jawaban singkat: Model persamaan tepat (40%), langkah eliminasi/substitusi benar (40%), kesimpulan dengan satuan (20%).",
                    'questions' => [
                        [
                            'type' => 'multiple_choice',
                            'prompt' => 'Jika x + y = 12 dan x - y = 4, maka nilai x dan y berturut-turut adalah...',
                            'max_points' => 40,
                            'options' => [
                                ['label' => 'x = 8 dan y = 4', 'is_correct' => true],
                                ['label' => 'x = 6 dan y = 6', 'is_correct' => false],
                                ['label' => 'x = 9 dan y = 3', 'is_correct' => false],
                                ['label' => 'x = 4 dan y = 8', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'short_answer',
                            'prompt' => 'Harga 2 pulpen dan 1 penghapus Rp10.000, sedangkan 1 pulpen dan 1 penghapus Rp6.000. Tentukan harga 1 pulpen dan 1 penghapus beserta langkahnya.',
                            'max_points' => 60,
                        ],
                    ],
                ],
            ],
            [
                'grade' => 'VIII',
                'subject_code' => 'IPA',
                'sort_order' => 2,
                'published_days_ago' => 3,
                'material' => [
                    'title' => 'Usaha, Daya, dan Pesawat Sederhana dalam Aktivitas Sehari-hari',
                    'topic' => 'Rumus Usaha (W = F x s) dan Keuntungan Mekanis Bidang Miring serta Tuas',
                    'summary' => 'Menghitung usaha serta menganalisis prinsip kerja tuas, katrol, dan bidang miring termasuk jalur landai (ramp) yang memudahkan mobilitas semua orang.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Konsep gaya, satuan Newton, dan perpindahan (Kelas VII).',
                    'objectives' => "1. Menghitung besar usaha (W = F x s) beserta satuan Joule.\n2. Menjelaskan cara kerja bidang miring dan tuas dalam memperkecil gaya kuasa.\n3. Mengaitkan konsep bidang miring dengan rancangan jalur landai ramah akses di sekolah.",
                    'explanation' => "Dalam fisika, usaha (W) terjadi jika gaya (F) menyebabkan benda berpindah sejauh s searah gaya: W = F x s (satuan Joule).\n\nPesawat sederhana membantu mempermudah pekerjaan dengan memperkecil gaya yang diperlukan atau mengubah arah gaya. Pada bidang miring (seperti jalur landai/ramp di gedung sekolah), keuntungan mekanisnya adalah KM = panjang lintasan (l) / tinggi (h). Semakin landai bidang miring, semakin kecil gaya dorong yang diperlukan.",
                    'glossary' => "- Usaha (W): hasil kali gaya dengan perpindahan searah gaya (Joule).\n- Keuntungan Mekanis (KM): perbandingan beban dengan gaya kuasa.\n- Bidang miring: permukaan datar miring yang mengurangi gaya untuk memindahkan beban ke tempat lebih tinggi.",
                    'simplified' => "1. Usaha = Gaya x Jarak perpindahan (W = F x s).\n2. Bidang miring seperti jalur landai (ramp) membuat dorongan lebih ringan karena jarak tempuh dibuat lebih panjang dan landai.\n3. Contoh pesawat sederhana lain: gunting (tuas) dan katrol sumur.",
                    'visual_media' => "Skema bidang miring dengan label tinggi h = 1 m dan panjang l = 4 m (KM = 4) beserta teks alternatif lengkap.",
                    'review' => "Rangkuman: Pesawat sederhana tidak menghilangkan usaha, tetapi memperkecil gaya kuasa agar pekerjaan lebih ringan dan aman.\n\nPertanyaan Ulasan:\n1. Gaya 50 N mendorong meja berpindah 3 m. Berapa usaha yang dilakukan?",
                    'cp_element' => 'Pemahaman IPA (Usaha, Energi, dan Pesawat Sederhana) (Fase D)',
                ],
            ],
            [
                'grade' => 'VIII',
                'subject_code' => 'BIND',
                'sort_order' => 3,
                'published_days_ago' => 4,
                'material' => [
                    'title' => 'Menganalisis Sebab-Akibat dalam Teks Eksplanasi Fenomena Alam',
                    'topic' => 'Struktur dan Konjungsi Kausalitas Teks Eksplanasi',
                    'summary' => 'Memahami struktur identifikasi fenomena, rangkaian kejadian, dan ulasan serta penggunaan konjungsi sebab-akibat dan kronologis pada teks eksplanasi.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Teks deskripsi dan paragraf efektif (Kelas VII).',
                    'objectives' => "1. Mengidentifikasi struktur teks eksplanasi (identifikasi fenomena, penggambaran rangkaian kejadian, ulasan).\n2. Menggunakan konjungsi kausalitas (karena, sehingga, akibatnya) secara tepat.",
                    'explanation' => "Teks eksplanasi menjelaskan proses terjadinya suatu fenomena alam atau sosial secara faktual dan berurutan. Bagian utamanya adalah identifikasi fenomena, rangkaian kejadian (sebab-akibat atau kronologis), dan ulasan/kesimpulan.\n\nContoh konjungsi kausalitas: 'Curah hujan tinggi dan saluran air yang tersumbat menyebabkan air meluap ke jalan.'",
                    'glossary' => "- Teks eksplanasi: teks nonfiksi yang menerangkan proses 'mengapa' dan 'bagaimana' suatu peristiwa terjadi.\n- Konjungsi kausalitas: kata hubung penanda sebab-akibat (karena, sebab, sehingga).",
                    'simplified' => "1. Teks eksplanasi menjawab pertanyaan 'mengapa' dan 'bagaimana' suatu kejadian terjadi secara nyata.\n2. Strukturnya: pengenalan fenomena, urutan sebab-akibat, lalu ulasan.\n3. Gunakan kata hubung sebab-akibat seperti karena dan sehingga.",
                    'visual_media' => "Diagram alur siklus hujan (penguapan -> kondensasi -> presipitasi) dengan keterangan teks berurutan.",
                    'review' => "Rangkuman: Teks eksplanasi menyajikan fakta berurutan secara objektif tanpa opini berlebihan.\n\nPertanyaan Ulasan:\n1. Sebutkan tiga bagian struktur teks eksplanasi.",
                    'cp_element' => 'Membaca dan Memirsa; Menulis (Fase D)',
                ],
            ],

            // =================================================================
            // KELAS IX (Usulan Progresi Fase D - Kesulitan Lanjutan)
            // =================================================================
            [
                'grade' => 'IX',
                'subject_code' => 'MTK',
                'sort_order' => 1,
                'published_days_ago' => 2,
                'material' => [
                    'title' => 'Luas Permukaan dan Volume Bangun Ruang Sisi Lengkung (Tabung & Kerucut)',
                    'topic' => 'Pengukuran Tabung, Kerucut, dan Bola dalam Konteks Nyata',
                    'summary' => 'Menghitung luas permukaan dan volume tabung serta kerucut untuk menyelesaikan masalah kapasitas wadah dan kebutuhan bahan.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Luas dan keliling lingkaran serta Teorema Pythagoras (Kelas VIII).',
                    'objectives' => "1. Menentukan luas permukaan dan volume tabung serta kerucut.\n2. Menyelesaikan masalah kontekstual kapasitas tangki air dan kemasan berbentuk silinder.",
                    'explanation' => "Tabung memiliki dua alas lingkaran kongruen berjari-jari r dan tinggi t.\n- Volume tabung: V = π × r² × t.\n- Luas permukaan tabung tertutup: L = 2 × π × r × (r + t).\n\nContoh: Tangki air silinder memiliki r = 70 cm dan t = 100 cm (π = 22/7). Volumenya = (22/7) × 70 × 70 × 100 = 1.540.000 cm³ = 1.540 liter.\n\nVolume kerucut dengan jari-jari dan tinggi yang sama adalah 1/3 dari volume tabung: V = (1/3) × π × r² × t.",
                    'glossary' => "- Jari-jari (r): jarak dari titik pusat lingkaran ke tepi lingkaran.\n- Garis pelukis (s): sisi miring kerucut yang memenuhi s² = r² + t².\n- Kapasitas: daya tampung ruang (1 liter = 1.000 cm³).",
                    'simplified' => "1. Volume tabung = luas alas lingkaran × tinggi (π × r × r × t).\n2. Volume kerucut = 1/3 × volume tabung.\n3. Ingat konversi: 1.000 cm³ = 1 liter.",
                    'visual_media' => "Gambar jaring-jaring tabung (dua lingkaran + satu persegi panjang) dengan label r dan t yang jelas serta deskripsi teks dimensi.",
                    'review' => "Rangkuman: Rumus bangun ruang sisi lengkung memudahkan perencanaan kapasitas dan bahan kemasan.\n\nPertanyaan Ulasan:\n1. Hitung volume tabung dengan r = 7 cm dan t = 10 cm (pi = 22/7).",
                    'cp_element' => 'Pengukuran & Geometri (Fase D)',
                ],
                'evaluation' => [
                    'title' => 'Evaluasi Lanjutan: Bangun Ruang Sisi Lengkung (Kelas IX)',
                    'instructions' => "Terhubung dengan materi: Luas Permukaan dan Volume Bangun Ruang Sisi Lengkung (Kelas IX).\nEstimasi durasi: 25 menit.\nRubrik jawaban singkat: Ketepatan rumus (40%), ketelitian perhitungan (40%), konversi satuan (20%).",
                    'questions' => [
                        [
                            'type' => 'multiple_choice',
                            'prompt' => 'Sebuah tabung memiliki jari-jari 7 cm dan tinggi 10 cm (π = 22/7). Berapakah volumenya?',
                            'max_points' => 40,
                            'options' => [
                                ['label' => '1.540 cm³', 'is_correct' => true],
                                ['label' => '440 cm³', 'is_correct' => false],
                                ['label' => '770 cm³', 'is_correct' => false],
                                ['label' => '3.080 cm³', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'true_false',
                            'prompt' => 'Volume kerucut adalah sepertiga dari volume tabung yang memiliki jari-jari alas dan tinggi yang sama.',
                            'max_points' => 20,
                            'options' => [
                                ['label' => 'Benar', 'is_correct' => true],
                                ['label' => 'Salah', 'is_correct' => false],
                            ],
                        ],
                        [
                            'type' => 'short_answer',
                            'prompt' => 'Sebuah kaleng silinder berjari-jari 10 cm dan tinggi 20 cm (π = 3,14). Hitung volumenya dalam cm³ dan ubah ke satuan liter.',
                            'max_points' => 40,
                        ],
                    ],
                ],
            ],
            [
                'grade' => 'IX',
                'subject_code' => 'IPA',
                'sort_order' => 2,
                'published_days_ago' => 3,
                'material' => [
                    'title' => 'Pewarisan Sifat dan Penerapan Bioteknologi Pangan Konvensional',
                    'topic' => 'Gen, Kromosom, Persilangan Monohibrid, dan Fermentasi Pangan',
                    'summary' => 'Memahami dasar pewarisan sifat Mendel dan peran mikroorganisme dalam bioteknologi pangan lokal seperti tempe, tapai, dan yogurt.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Struktur sel dan klasifikasi makhluk hidup (Kelas VII-VIII).',
                    'objectives' => "1. Membedakan genotipe, fenotipe, sifat dominan, dan sifat resesif.\n2. Menjelaskan peran mikroorganisme pada produk bioteknologi konvensional di Indonesia.",
                    'explanation' => "Sifat makhluk hidup diwariskan melalui gen yang tersusun dalam kromosom. Sifat yang tampak disebut fenotipe (misalnya bunga merah), sedangkan susunan gennya disebut genotipe (MM atau Mm).\n\nBioteknologi konvensional memanfaatkan mikroorganisme secara langsung melalui fermentasi, misalnya jamur Rhizopus oryzae untuk membuat tempe dari kedelai dan bakteri Lactobacillus bulgaricus untuk membuat yogurt.",
                    'glossary' => "- Fenotipe: sifat yang dapat diamati secara langsung.\n- Genotipe: komposisi gen yang menentukan sifat.\n- Fermentasi: proses penguraian bahan organik oleh mikroorganisme untuk menghasilkan produk pangan.",
                    'simplified' => "1. Fenotipe = sifat yang kelihatan; Genotipe = kode gen di dalam sel.\n2. Bioteknologi konvensional memakai mikroorganisme seperti jamur dan bakteri untuk mengolah makanan (contoh: kedelai -> tempe).",
                    'visual_media' => "Tabel Punnett 2x2 untuk persilangan Mm x Mm ditulis dalam tabel HTML aksesibel lengkap dengan rasio fenotipe 3:1.",
                    'review' => "Rangkuman: Pemahaman genetika dan bioteknologi membantu meningkatkan kualitas pangan secara berkelanjutan.\n\nPertanyaan Ulasan:\n1. Sebutkan dua contoh produk bioteknologi pangan di sekitar rumahmu beserta mikroorganismenya.",
                    'cp_element' => 'Pemahaman IPA (Pewarisan Sifat & Bioteknologi) (Fase D)',
                ],
            ],
            [
                'grade' => 'IX',
                'subject_code' => 'BIND',
                'sort_order' => 3,
                'published_days_ago' => 4,
                'material' => [
                    'title' => 'Menyusun Argumen Berimbang dalam Teks Diskusi',
                    'topic' => 'Isu, Argumen Pro-Kontra, dan Simpulan pada Teks Diskusi',
                    'summary' => 'Menganalisis isu aktual secara kritis dan menulis teks diskusi yang memuat sudut pandang mendukung, menentang, serta simpulan yang adil.',
                    'duration' => '2 × 40 menit (80 menit)',
                    'prerequisites' => 'Teks eksplanasi dan teks tanggapan (Kelas VIII).',
                    'objectives' => "1. Membedakan bagian isu, argumen mendukung (pro), argumen menentang (kontra), dan simpulan.\n2. Menyajikan argumen berdasarkan bukti nyata dengan bahasa santun dan objektif.",
                    'explanation' => "Teks diskusi membahas satu persoalan dari minimal dua sudut pandang secara seimbang. Strukturnya terdiri atas: (1) Isu, (2) Argumen Mendukung (Pro), (3) Argumen Menentang (Kontra), dan (4) Simpulan/Saran.\n\nGunakan konjungsi pertentangan yang jelas seperti 'namun', 'sebaliknya', dan 'di sisi lain' untuk menghubungkan dua pandangan tanpa menyudutkan pihak tertentu.",
                    'glossary' => "- Isu: topik atau persoalan yang memiliki lebih dari satu sudut pandang.\n- Argumen pro/kontra: alasan pendukung dan alasan penentang yang disertai bukti.\n- Konjungsi pertentangan: kata hubung pembanding dua gagasan berbeda (namun, sedangkan).",
                    'simplified' => "1. Teks diskusi melihat satu masalah dari dua sisi: yang setuju (pro) dan yang tidak setuju (kontra).\n2. Tutup dengan simpulan yang adil dan masuk akal.\n3. Gunakan kata penghubung seperti namun dan di sisi lain.",
                    'visual_media' => "Tabel dua kolom Pro vs Kontra untuk isu 'Penggunaan Gawai untuk Mencatat Pelajaran di Kelas' dengan bukti konkret.",
                    'review' => "Rangkuman: Teks diskusi melatih berpikir kritis, terbuka, dan menghargai perbedaan pendapat.\n\nPertanyaan Ulasan:\n1. Mengapa teks diskusi perlu menyertakan bukti pada argumen pro dan kontra?",
                    'cp_element' => 'Berbicara dan Mempresentasikan; Menulis (Fase D)',
                ],
            ],
        ];
    }
}
