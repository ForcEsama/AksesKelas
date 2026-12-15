<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\ClassSubject;
use App\Models\Evaluation;
use App\Models\LearningMaterial;
use App\Models\Role;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StructuredLmsWorkflowTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Config::set('database.default', 'sqlite');
        Config::set('database.connections.sqlite.database', ':memory:');
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->string('name');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(true);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->timestamps();
        });

        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('role_id');
            $table->timestamps();
        });

        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->string('name');
            $table->string('grade_level')->nullable();
            $table->string('academic_year');
            $table->foreignId('academic_year_id')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('class_members', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('class_id');
            $table->foreignId('user_id');
            $table->string('member_role');
            $table->string('academic_year');
            $table->foreignId('academic_year_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->string('name');
            $table->string('code')->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('class_subjects', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('class_id');
            $table->foreignId('subject_id');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('learning_materials', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('class_subject_id');
            $table->foreignId('created_by')->nullable();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('content_type')->default('text');
            $table->text('body')->nullable();
            $table->string('external_url')->nullable();
            $table->string('status')->default('published');
            $table->timestamp('published_at')->nullable();
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('student_material_progress', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id')->nullable();
            $table->foreignId('user_id');
            $table->foreignId('learning_material_id');
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('evaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('school_id');
            $table->foreignId('class_subject_id');
            $table->foreignId('created_by')->nullable();
            $table->string('title');
            $table->text('instructions')->nullable();
            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();
            $table->string('status')->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();
        });

        Schema::create('evaluation_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('evaluation_id');
            $table->foreignId('student_id');
            $table->string('status')->default('in_progress');
            $table->timestamp('submitted_at')->nullable();
            $table->decimal('final_score', 6, 2)->nullable();
            $table->decimal('max_score', 6, 2)->default(100);
            $table->timestamp('results_published_at')->nullable();
            $table->timestamps();
        });

        Schema::create('accessibility_preferences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->string('font_size')->default('normal');
            $table->string('font_family')->default('default');
            $table->string('contrast_mode')->default('normal');
            $table->string('line_spacing')->default('normal');
            $table->boolean('reduced_motion')->default(false);
            $table->timestamps();
        });

        $migration = require database_path('migrations/2026_12_13_100000_create_structured_lms_tables.php');
        $migration->up();
    }

    private function seedSchoolContext(): array
    {
        $school = School::create(['name' => 'SMP Negeri 1 Pilot']);
        $teacherRole = Role::create(['name' => 'Guru', 'slug' => 'teacher']);
        $studentRole = Role::create(['name' => 'Siswa', 'slug' => 'student']);

        $teacher = User::create([
            'school_id' => $school->id,
            'name' => 'Ibu Ratna',
            'email' => 'ratna@school.test',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        DB::table('user_roles')->insert([
            'user_id' => $teacher->id,
            'role_id' => $teacherRole->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $student = User::create([
            'school_id' => $school->id,
            'name' => 'Dirga Pratama',
            'email' => 'dirga@school.test',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        DB::table('user_roles')->insert([
            'user_id' => $student->id,
            'role_id' => $studentRole->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $academicYear = AcademicYear::create([
            'school_id' => $school->id,
            'name' => '2026/2027',
            'start_date' => '2026-07-13',
            'end_date' => '2027-06-19',
            'is_current' => true,
            'is_active' => true,
        ]);

        $classroom = ClassRoom::create([
            'school_id' => $school->id,
            'name' => 'VII B',
            'grade_level' => 'VII',
            'academic_year' => '2026/2027',
            'academic_year_id' => $academicYear->id,
            'is_active' => true,
        ]);

        ClassMember::create([
            'class_id' => $classroom->id,
            'user_id' => $teacher->id,
            'member_role' => 'teacher',
            'academic_year' => '2026/2027',
            'academic_year_id' => $academicYear->id,
            'is_active' => true,
            'joined_at' => now(),
        ]);

        ClassMember::create([
            'class_id' => $classroom->id,
            'user_id' => $student->id,
            'member_role' => 'student',
            'academic_year' => '2026/2027',
            'academic_year_id' => $academicYear->id,
            'is_active' => true,
            'joined_at' => now(),
        ]);

        $subject = Subject::create([
            'school_id' => $school->id,
            'name' => 'Matematika',
            'code' => 'MTK',
            'is_active' => true,
        ]);

        $classSubject = ClassSubject::create([
            'school_id' => $school->id,
            'class_id' => $classroom->id,
            'subject_id' => $subject->id,
            'is_active' => true,
            'sort_order' => 1,
            'assigned_at' => now(),
        ]);

        $material = new LearningMaterial([
            'title' => 'Operasi Bilangan Bulat',
            'description' => 'Konsep dan latihan bilangan bulat.',
            'content_type' => 'text',
            'body' => 'Materi bilangan bulat Fase D.',
            'status' => 'published',
            'published_at' => now(),
        ]);
        $material->school_id = $school->id;
        $material->class_subject_id = $classSubject->id;
        $material->created_by = $teacher->id;
        $material->save();

        $evaluation = new Evaluation([
            'title' => 'PTS Matematika Ganjil',
            'instructions' => 'Kerjakan dengan teliti.',
            'opens_at' => now()->subDay(),
            'closes_at' => now()->addDays(5),
        ]);
        $evaluation->school_id = $school->id;
        $evaluation->class_subject_id = $classSubject->id;
        $evaluation->created_by = $teacher->id;
        $evaluation->status = 'published';
        $evaluation->published_at = now();
        $evaluation->save();

        return compact('school', 'teacher', 'student', 'academicYear', 'classroom', 'subject', 'classSubject', 'material', 'evaluation');
    }

    public function test_full_school_lms_lifecycle_from_scheduling_to_semester_completion(): void
    {
        $ctx = $this->seedSchoolContext();
        $teacher = $ctx['teacher'];
        $student = $ctx['student'];

        // 1. Teacher configures flexible semester calendar (not hardcoded to 16 weeks)
        Sanctum::actingAs($teacher);
        $semResponse = $this->postJson('/api/teacher/lms/semesters', [
            'academic_year_id' => $ctx['academicYear']->id,
            'term_number' => 1,
            'name' => 'Semester Ganjil 2026/2027',
            'start_date' => now()->subWeeks(2)->toDateString(),
            'end_date' => now()->addWeeks(12)->toDateString(),
            'midterm_start_date' => now()->addWeeks(4)->toDateString(),
            'midterm_end_date' => now()->addWeeks(5)->toDateString(),
            'is_active' => true,
        ]);
        $semResponse->assertCreated();
        $semesterId = $semResponse->json('data.id');

        // 2. Teacher maps Kurikulum Merdeka Fase D CP -> TP/ATP
        $outcomeResponse = $this->postJson('/api/teacher/lms/curriculum-outcomes', [
            'subject_id' => $ctx['subject']->id,
            'grade_level' => 'VII',
            'cp_code' => 'CP-MTK-D-01',
            'cp_description' => 'Mengoperasikan bilangan bulat dan rasional secara kontekstual.',
            'tp_code' => 'TP-MTK-7.1',
            'tp_description' => 'Menyelesaikan operasi hitung bilangan bulat.',
            'atp_order' => 1,
            'semester_term' => 1,
        ]);
        $outcomeResponse->assertCreated();
        $outcomeId = $outcomeResponse->json('data.id');

        // 3. Teacher creates ongoing week (Week 1) and upcoming UTS/PTS week (Week 2)
        $week1Res = $this->postJson('/api/teacher/lms/weeks', [
            'semester_id' => $semesterId,
            'class_subject_id' => $ctx['classSubject']->id,
            'curriculum_outcome_id' => $outcomeId,
            'week_number' => 1,
            'title' => 'Bilangan Bulat & Garis Bilangan',
            'start_date' => now()->subDays(2)->toDateString(),
            'end_date' => now()->addDays(4)->toDateString(),
            'week_type' => 'regular',
            'learning_objectives' => [
                'Memahami posisi bilangan bulat pada garis bilangan',
                'Menyelesaikan penjumlahan dan pengurangan bilangan bulat',
            ],
            'activities' => ['Diskusi kelompok', 'Latihan terbimbing'],
        ]);
        $week1Res->assertCreated();
        $week1Id = $week1Res->json('data.id');

        $week2Res = $this->postJson('/api/teacher/lms/weeks', [
            'semester_id' => $semesterId,
            'class_subject_id' => $ctx['classSubject']->id,
            'week_number' => 2,
            'title' => 'Penilaian Tengah Semester (PTS)',
            'start_date' => now()->addDays(7)->toDateString(),
            'end_date' => now()->addDays(12)->toDateString(),
            'week_type' => 'uts_pts',
        ]);
        $week2Res->assertCreated();
        $week2Id = $week2Res->json('data.id');

        // 4. Teacher attaches existing LearningMaterial & Evaluation (reusing existing entities)
        $this->postJson("/api/teacher/lms/weeks/{$week1Id}/attach-material", [
            'learning_material_id' => $ctx['material']->id,
        ])->assertOk();

        $this->postJson("/api/teacher/lms/weeks/{$week2Id}/attach-evaluation", [
            'evaluation_id' => $ctx['evaluation']->id,
            'assessment_category' => 'uts_pts',
        ])->assertOk();

        // 5. Teacher schedules homework with rubric
        $assignRes = $this->postJson('/api/teacher/lms/assignments', [
            'semester_id' => $semesterId,
            'class_subject_id' => $ctx['classSubject']->id,
            'learning_week_id' => $week1Id,
            'title' => 'PR Latihan Bilangan Bulat',
            'instructions' => 'Selesaikan 5 soal cerita bilangan bulat.',
            'assignment_type' => 'homework',
            'max_score' => 100,
            'due_at' => now()->addDays(3)->toIso8601String(),
            'rubric' => [
                ['criterion' => 'Ketepatan hitung', 'max_points' => 60, 'description' => 'Hasil akhir benar'],
                ['criterion' => 'Langkah penyelesaian', 'max_points' => 40, 'description' => 'Proses runtut'],
            ],
        ]);
        $assignRes->assertCreated();
        $assignmentId = $assignRes->json('data.id');

        // 6. Student views timeline -> sees ongoing Week 1, upcoming Week 2, outstanding tasks, and next activity
        Sanctum::actingAs($student);
        $timelineRes = $this->getJson('/api/student/lms/timeline');
        $timelineRes->assertOk()
            ->assertJsonPath('data.has_class', true)
            ->assertJsonPath('data.weeks.0.timeline_status', 'ongoing')
            ->assertJsonPath('data.weeks.1.timeline_status', 'upcoming')
            ->assertJsonPath('data.weeks.0.materials.0.id', $ctx['material']->id)
            ->assertJsonPath('data.weeks.1.evaluations.0.assessment_category', 'uts_pts');

        // 7. Student completes learning objectives, marks material done, and submits homework
        $this->postJson("/api/student/lms/weeks/{$week1Id}/objectives/0/toggle")
            ->assertOk()
            ->assertJsonPath('data.completed', true);
        $this->postJson("/api/student/lms/weeks/{$week1Id}/objectives/1/toggle")
            ->assertOk()
            ->assertJsonPath('data.completed', true);
        $this->postJson("/api/student/materials/{$ctx['material']->id}/progress")
            ->assertOk();

        $subRes = $this->postJson("/api/student/lms/assignments/{$assignmentId}/submit", [
            'submission_text' => 'Jawaban nomor 1-5 telah diselesaikan secara runtut.',
        ]);
        $subRes->assertCreated();
        $submissionId = $subRes->json('data.id');

        // 8. Teacher grades submission via rubric scores + feedback
        Sanctum::actingAs($teacher);
        $gradeRes = $this->postJson("/api/teacher/lms/assignments/{$assignmentId}/submissions/{$submissionId}/grade", [
            'rubric_scores' => [
                ['criterion' => 'Ketepatan hitung', 'points' => 55],
                ['criterion' => 'Langkah penyelesaian', 'points' => 35],
            ],
            'teacher_feedback' => 'Langkah penyelesaian sangat rapi, tingkatkan ketelitian tanda negatif.',
        ]);
        $gradeRes->assertOk()
            ->assertJsonPath('data.score', 90)
            ->assertJsonPath('data.status', 'graded');

        // 9. Teacher views class & individual semester report and finalizes student semester completion
        $reportRes = $this->getJson("/api/teacher/lms/reports/semester?semester_id={$semesterId}");
        $reportRes->assertOk()
            ->assertJsonPath('data.classes.0.class_id', $ctx['classroom']->id)
            ->assertJsonPath('data.classes.0.students.0.student_id', $student->id)
            ->assertJsonPath('data.classes.0.students.0.average_score', 90);

        $finalizeRes = $this->postJson("/api/teacher/lms/semesters/{$semesterId}/finalize-student/{$student->id}", [
            'class_id' => $ctx['classroom']->id,
            'completion_status' => 'completed',
            'teacher_summary' => 'Siswa menuntaskan seluruh CP Fase D Matematika dengan sangat baik.',
        ]);
        $finalizeRes->assertOk()
            ->assertJsonPath('data.completion_status', 'completed');

        // 10. Student sees finalized semester summary, completed Week 1, grade & feedback
        Sanctum::actingAs($student);
        $summaryRes = $this->getJson("/api/student/lms/semester-summary?semester_id={$semesterId}");
        $summaryRes->assertOk()
            ->assertJsonPath('data.semester_summary.completion_status', 'completed')
            ->assertJsonPath('data.semester_summary.average_score', 90)
            ->assertJsonPath('data.semester_summary.objectives_completed', 2);

        $finalTimeline = $this->getJson("/api/student/lms/timeline?semester_id={$semesterId}");
        $finalTimeline->assertOk()
            ->assertJsonPath('data.weeks.0.timeline_status', 'completed')
            ->assertJsonPath('data.weeks.0.assignments.0.submission.score', 90);
    }

    public function test_role_boundaries_and_web_pages_for_structured_lms(): void
    {
        $ctx = $this->seedSchoolContext();

        $this->actingAs($ctx['student'])->get('/rencana-belajar')->assertOk()->assertSee('Rencana Belajar Semester');
        $this->actingAs($ctx['teacher'])->get('/guru/rencana-belajar')->assertOk()->assertSee('Rencana Belajar');

        // Student cannot access teacher LMS API or page
        Sanctum::actingAs($ctx['student']);
        $this->getJson('/api/teacher/lms/weeks')->assertForbidden();
        $this->actingAs($ctx['student'])->get('/guru/rencana-belajar')->assertForbidden();

        // Teacher cannot access student LMS API or page
        Sanctum::actingAs($ctx['teacher']);
        $this->getJson('/api/student/lms/timeline')->assertForbidden();
        $this->actingAs($ctx['teacher'])->get('/rencana-belajar')->assertForbidden();
    }
}
