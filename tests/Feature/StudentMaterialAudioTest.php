<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\ClassSubject;
use App\Models\LearningMaterial;
use App\Models\Role;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use App\Services\LearningMaterialAudioService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StudentMaterialAudioTest extends TestCase
{
    private string $tempMp3 = '';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        Schema::disableForeignKeyConstraints();
        $this->dropTables();
        $this->createTables();
        Schema::enableForeignKeyConstraints();

        $this->tempMp3 = storage_path('app/private/tts/test_audio_fixture.mp3');
        File::ensureDirectoryExists(dirname($this->tempMp3));
        File::put($this->tempMp3, 'ID3-fake-mp3-bytes');
    }

    protected function tearDown(): void
    {
        @unlink($this->tempMp3);
        Schema::disableForeignKeyConstraints();
        $this->dropTables();
        Schema::enableForeignKeyConstraints();
        parent::tearDown();
    }

    public function test_authorized_student_can_stream_female_and_male_audio_and_invalid_voice_is_rejected(): void
    {
        [$student, $material, $draftMaterial] = $this->seedScenario();

        $tempMp3 = $this->tempMp3;
        app()->instance(LearningMaterialAudioService::class, new class($tempMp3) extends LearningMaterialAudioService
        {
            public function __construct(private readonly string $fixture) {}

            public function resolveAudioFile(LearningMaterial $material, string $voiceKey): string
            {
                return $this->fixture;
            }
        });

        $this->actingAs($student, 'web')
            ->get("/api/student/materials/{$material->id}/audio?voice=female")
            ->assertOk()
            ->assertHeader('Content-Type', 'audio/mpeg');

        $this->actingAs($student, 'web')
            ->get("/api/student/materials/{$material->id}/audio?voice=male")
            ->assertOk()
            ->assertHeader('Content-Type', 'audio/mpeg');

        $this->actingAs($student, 'web')
            ->getJson("/api/student/materials/{$material->id}/audio?voice=invalid-voice")
            ->assertUnprocessable();

        $this->actingAs($student, 'web')
            ->getJson("/api/student/materials/{$draftMaterial->id}/audio?voice=female")
            ->assertForbidden();
    }

    public function test_spoken_text_normalizes_math_symbols_for_indonesian_tts(): void
    {
        $service = new LearningMaterialAudioService;
        $material = new LearningMaterial([
            'title' => 'Bilangan Bulat',
            'description' => 'Suhu −4 °C naik 7 °C.',
            'body' => "[PENJELASAN MATERI]\nRumus: b ≠ 0 dan V = π × r² × t.",
        ]);

        $spoken = $service->buildSpokenText($material);

        $this->assertStringContainsString('derajat Celsius', $spoken);
        $this->assertStringContainsString('tidak sama dengan', $spoken);
        $this->assertStringContainsString('pi', $spoken);
        $this->assertStringContainsString('kali', $spoken);
        $this->assertStringContainsString('kuadrat', $spoken);
    }

    /**
     * @return array{0: User, 1: LearningMaterial, 2: LearningMaterial}
     */
    private function seedScenario(): array
    {
        $school = School::query()->create(['name' => 'SMP Pilot', 'code' => 'SMP1', 'is_active' => true]);
        $year = AcademicYear::query()->create(['school_id' => $school->id, 'name' => '2026/2027', 'is_current' => true, 'is_active' => true]);
        $teacherRole = Role::query()->create(['name' => 'Teacher', 'slug' => 'teacher']);
        $studentRole = Role::query()->create(['name' => 'Student', 'slug' => 'student']);

        $teacher = User::query()->create(['school_id' => $school->id, 'name' => 'Guru', 'email' => 'g@t.test', 'password' => bcrypt('x'), 'is_active' => true]);
        $teacher->userRoles()->create(['role_id' => $teacherRole->id]);

        $student = User::query()->create(['school_id' => $school->id, 'name' => 'Sinta', 'email' => 's@t.test', 'password' => bcrypt('x'), 'is_active' => true]);
        $student->userRoles()->create(['role_id' => $studentRole->id]);

        $classRoom = ClassRoom::query()->create(['school_id' => $school->id, 'name' => 'VII B', 'grade_level' => 'VII', 'academic_year' => $year->name, 'academic_year_id' => $year->id, 'is_active' => true]);
        ClassMember::query()->create(['class_id' => $classRoom->id, 'school_id' => $school->id, 'user_id' => $student->id, 'member_role' => 'student', 'academic_year' => $year->name, 'academic_year_id' => $year->id, 'is_active' => true, 'joined_at' => now()]);

        $subject = Subject::query()->create(['school_id' => $school->id, 'code' => 'MTK', 'name' => 'Matematika', 'is_active' => true]);
        $mapping = ClassSubject::query()->create(['school_id' => $school->id, 'class_id' => $classRoom->id, 'subject_id' => $subject->id, 'is_active' => true, 'sort_order' => 1, 'assigned_at' => now()]);

        $published = new LearningMaterial;
        $published->forceFill([
            'school_id' => $school->id,
            'class_subject_id' => $mapping->id,
            'created_by' => $teacher->id,
            'title' => 'Bilangan Bulat',
            'description' => 'Ringkasan',
            'content_type' => 'text',
            'body' => 'Materi uji.',
            'status' => 'published',
            'published_at' => now(),
        ])->save();

        $draft = new LearningMaterial;
        $draft->forceFill([
            'school_id' => $school->id,
            'class_subject_id' => $mapping->id,
            'created_by' => $teacher->id,
            'title' => 'Draft Materi',
            'description' => 'Draft',
            'content_type' => 'text',
            'body' => 'Belum terbit.',
            'status' => 'draft',
        ])->save();

        return [$student, $published, $draft];
    }

    private function dropTables(): void
    {
        foreach (['learning_material_attachments', 'learning_materials', 'class_subjects', 'class_members', 'classes', 'subjects', 'academic_years', 'user_roles', 'roles', 'users', 'schools'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function createTables(): void
    {
        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code', 30)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
            $table->unique(['id', 'school_id']);
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug', 50)->unique();
            $table->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->timestamps();
        });
        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('name', 20);
            $table->boolean('is_current')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('code', 30);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('name', 100);
            $table->string('grade_level', 30);
            $table->string('academic_year', 20);
            $table->unsignedBigInteger('academic_year_id');
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('class_members', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('user_id');
            $table->string('member_role', 20);
            $table->string('academic_year', 20);
            $table->unsignedBigInteger('academic_year_id');
            $table->boolean('is_active')->default(true);
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
        });
        Schema::create('class_subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('subject_id');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
            $table->unique(['id', 'school_id']);
        });

        (require database_path('migrations/2026_12_01_090000_create_learning_materials_tables.php'))->up();
    }
}
