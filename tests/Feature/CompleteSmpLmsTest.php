<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\ClassSubject;
use App\Models\Evaluation;
use App\Models\EvaluationQuestion;
use App\Models\LearningMaterial;
use App\Models\LearningMaterialRevision;
use App\Models\LearningUnit;
use App\Models\QuestionBankItem;
use App\Models\Role;
use App\Models\School;
use App\Models\Semester;
use App\Models\User;
use Database\Seeders\CompleteSmpLmsSeeder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CompleteSmpLmsTest extends TestCase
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

        Schema::create('learning_material_revisions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('learning_material_id');
            $table->unsignedInteger('revision');
            $table->text('source_body');
            $table->string('source_hash', 64);
            $table->text('simplified_body');
            $table->string('review_status')->default('draft');
            $table->foreignId('generated_by')->nullable();
            $table->foreignId('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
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

        Schema::create('evaluation_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('evaluation_id');
            $table->foreignId('school_id');
            $table->unsignedInteger('position')->default(1);
            $table->string('type')->default('multiple_choice');
            $table->text('prompt');
            $table->decimal('max_points', 6, 2)->default(10);
            $table->boolean('is_required')->default(true);
            $table->boolean('is_active')->default(true);
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::create('evaluation_question_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('question_id');
            $table->foreignId('evaluation_id');
            $table->foreignId('school_id');
            $table->unsignedInteger('position')->default(1);
            $table->string('label');
            $table->boolean('is_correct')->default(false);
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

        (require database_path('migrations/2026_12_13_100000_create_structured_lms_tables.php'))->up();
        (require database_path('migrations/2026_12_13_120000_create_question_bank_and_units_tables.php'))->up();
    }

    public function test_complete_smp_seeder_covers_grades_vii_to_ix_with_simplified_revisions_and_non_repeating_question_bank(): void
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
        DB::table('user_roles')->insert(['user_id' => $teacher->id, 'role_id' => $teacherRole->id, 'created_at' => now(), 'updated_at' => now()]);

        $student = User::create([
            'school_id' => $school->id,
            'name' => 'Dirga Pratama',
            'email' => 'dirga@school.test',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        DB::table('user_roles')->insert(['user_id' => $student->id, 'role_id' => $studentRole->id, 'created_at' => now(), 'updated_at' => now()]);

        $academicYear = AcademicYear::create([
            'school_id' => $school->id,
            'name' => '2026/2027',
            'start_date' => now()->subWeeks(2)->toDateString(),
            'end_date' => now()->addWeeks(38)->toDateString(),
            'is_current' => true,
            'is_active' => true,
        ]);

        (new CompleteSmpLmsSeeder())->seedForContext($school, $academicYear, $teacher);

        // Verify Semester 1 & 2, Grades VII-IX, Learning Units, Standard + Approved Simplified Materials
        $this->assertSame(2, Semester::count());
        $this->assertEqualsCanonicalizing(['VII', 'VIII', 'IX'], ClassRoom::pluck('grade_level')->all());
        $this->assertGreaterThanOrEqual(8, LearningUnit::count());
        $this->assertGreaterThanOrEqual(8, LearningMaterial::count());
        $this->assertSame(
            LearningMaterial::count(),
            LearningMaterialRevision::where('review_status', 'approved')->count(),
            'Every seeded material must have an approved Simplified revision.',
        );

        // Verify Question Bank spans all 3 question types and 3 difficulty levels
        $this->assertGreaterThanOrEqual(18, QuestionBankItem::count());
        $this->assertEqualsCanonicalizing(
            ['multiple_choice', 'true_false', 'short_answer'],
            QuestionBankItem::distinct()->pluck('type')->all(),
        );
        $this->assertEqualsCanonicalizing(
            ['easy', 'medium', 'hard'],
            QuestionBankItem::distinct()->pluck('difficulty')->all(),
        );

        // Verify Grade VII Matematika has 10 progressive meetings: P01-P04 -> P05 UTS -> P06-P09 -> P10 UAS
        $grade7Class = ClassRoom::where('grade_level', 'VII')->firstOrFail();
        $mtkCs = ClassSubject::where('class_id', $grade7Class->id)
            ->whereHas('subject', fn ($q) => $q->where('code', 'MTK'))
            ->firstOrFail();

        $mtkEvals = Evaluation::where('class_subject_id', $mtkCs->id)->get();
        $this->assertEqualsCanonicalizing(['practice', 'quiz', 'uts_pts', 'practice', 'uas_pas'], $mtkEvals->pluck('assessment_category')->all());

        $usedBankIds = EvaluationQuestion::whereIn('evaluation_id', $mtkEvals->pluck('id'))
            ->pluck('question_bank_item_id')
            ->all();
        $this->assertCount(10, $usedBankIds);
        $this->assertCount(10, array_unique($usedBankIds), 'Practice, Quiz, UTS, and UAS must not repeat identical bank questions.');

        // Enroll student in Grade VII and verify timeline exposes learning_unit hierarchy
        ClassMember::create([
            'class_id' => $grade7Class->id,
            'user_id' => $student->id,
            'member_role' => 'student',
            'academic_year' => '2026/2027',
            'academic_year_id' => $academicYear->id,
            'is_active' => true,
            'joined_at' => now(),
        ]);

        Sanctum::actingAs($student);
        $timeline = $this->getJson('/api/student/lms/timeline');
        $timeline->assertOk()
            ->assertJsonPath('data.semester.term_number', 1)
            ->assertJsonPath('data.weeks.0.learning_unit.unit_number', 1);

        // Verify subject-first catalog (/api/student/lms/subjects) & 10-pertemuan progressive detail (/api/student/lms/subjects/{subject})
        $subjectsRes = $this->getJson('/api/student/lms/subjects');
        $subjectsRes->assertOk()
            ->assertJsonPath('data.has_class', true)
            ->assertJsonPath('data.subjects.0.code', 'MTK')
            ->assertJsonPath('data.subjects.0.meetings_total', 10)
            ->assertJsonPath('data.subjects.0.has_uts', true)
            ->assertJsonPath('data.subjects.0.has_uas', true);

        $subjectDetailRes = $this->getJson("/api/student/lms/subjects/{$mtkCs->subject_id}");
        $subjectDetailRes->assertOk()
            ->assertJsonPath('data.subject.code', 'MTK')
            ->assertJsonCount(10, 'data.meetings')
            ->assertJsonPath('data.meetings.0.week_number', 1)
            ->assertJsonPath('data.meetings.0.is_locked', false)
            ->assertJsonPath('data.meetings.4.week_number', 5)
            ->assertJsonPath('data.meetings.4.week_type', 'uts_pts')
            ->assertJsonPath('data.meetings.4.is_locked', true)
            ->assertJsonPath('data.meetings.9.week_number', 10)
            ->assertJsonPath('data.meetings.9.week_type', 'uas_pas')
            ->assertJsonPath('data.meetings.9.is_locked', true);

        // Locked meeting rejects objective toggle with 423 Locked while remaining visible as preview
        $lockedWeekId = $subjectDetailRes->json('data.meetings.4.id');
        $this->postJson("/api/student/lms/weeks/{$lockedWeekId}/objectives/0/toggle")
            ->assertStatus(423);

        // Verify web page /materi/mapel/{subject}
        $this->actingAs($student, 'web')
            ->get("/materi/mapel/{$mtkCs->subject_id}")
            ->assertOk()
            ->assertSee('Semua Mata Pelajaran')
            ->assertSee("/api/student/lms/subjects/{$mtkCs->subject_id}");

        // Teacher Question Bank API CRUD + non-repeating generator
        Sanctum::actingAs($teacher);
        $createRes = $this->postJson('/api/teacher/question-bank', [
            'subject_id' => $mtkCs->subject_id,
            'grade_level' => 'VII',
            'semester_term' => 1,
            'topic' => 'Perbandingan',
            'type' => 'short_answer',
            'difficulty' => 'medium',
            'prompt' => 'Sederhanakan perbandingan 12 : 18.',
            'answer_key' => '2 : 3',
            'explanation' => 'Bagi kedua bilangan dengan FPB(12,18) = 6.',
            'points' => 20,
        ]);
        $createRes->assertCreated();
        $newBankId = $createRes->json('data.id');

        $genRes = $this->postJson('/api/teacher/question-bank/generate-evaluation', [
            'semester_id' => Semester::where('term_number', 1)->value('id'),
            'class_subject_id' => $mtkCs->id,
            'title' => 'Kuis Tambahan Perbandingan',
            'assessment_category' => 'quiz',
            'question_count' => 1,
            'randomize' => true,
            'avoid_duplicates' => true,
        ]);
        $genRes->assertCreated()
            ->assertJsonPath('data.selected_count', 1)
            ->assertJsonPath('data.evaluation.questions.0.question_bank_item_id', $newBankId);
    }
}
