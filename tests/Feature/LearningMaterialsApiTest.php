<?php

namespace Tests\Feature;

use App\Models\LearningMaterial;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class LearningMaterialsApiTest extends TestCase
{
    private int $schoolId;

    private int $otherSchoolId;

    private int $yearId;

    private int $classId;

    private int $subjectId;

    private int $mappingId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dropTestTables();
        $this->createTestTables();
        $this->seedBaseRows();
    }

    protected function tearDown(): void
    {
        Storage::disk('local')->deleteDirectory('learning-materials');
        $this->dropTestTables();
        parent::tearDown();
    }

    public function test_assigned_teacher_creates_owned_draft_and_client_cannot_set_authority_fields(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials', [
                'class_subject_id' => $this->mappingId,
                'title' => 'Sistem Tata Surya',
                'content_type' => 'text',
                'body' => 'Materi astronomi.',
                'school_id' => $this->otherSchoolId,
                'created_by' => 999999,
                'status' => 'published',
            ])
            ->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.subject.id', $this->subjectId);

        $this->assertDatabaseHas('learning_materials', [
            'school_id' => $this->schoolId,
            'created_by' => $teacher->id,
            'class_subject_id' => $this->mappingId,
            'status' => 'draft',
        ]);
    }

    public function test_unassigned_teacher_and_cross_school_teacher_cannot_create_material(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $otherTeacher = $this->makeUser('teacher', $this->otherSchoolId);

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials', $this->textMaterialInput())
            ->assertForbidden();

        $this->assign($otherTeacher, $this->classId, 'teacher');
        $this->actingAs($otherTeacher, 'sanctum')
            ->postJson('/api/teacher/materials', $this->textMaterialInput())
            ->assertForbidden();
    }

    public function test_teacher_can_manage_only_their_own_material_and_assigned_class(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $otherTeacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $this->assign($otherTeacher, $this->classId, 'teacher');
        $material = $this->createMaterial($otherTeacher, 'draft');

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials/'.$material->id)
            ->assertOk();

        $this->actingAs($teacher, 'sanctum')
            ->patchJson('/api/teacher/materials/'.$material->id, ['title' => 'Diubah'])
            ->assertForbidden();
    }

    public function test_teacher_publishes_complete_text_and_archived_material_cannot_be_republished(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $material = $this->createMaterial($teacher, 'draft');

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials/'.$material->id.'/publish')
            ->assertOk()
            ->assertJsonPath('data.status', 'published');

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials/'.$material->id.'/archive')
            ->assertOk()
            ->assertJsonPath('data.status', 'archived');

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials/'.$material->id.'/publish')
            ->assertForbidden();
    }

    public function test_publish_rejects_material_without_required_content(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $material = $this->createMaterial($teacher, 'draft', 'pdf');

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials/'.$material->id.'/publish')
            ->assertUnprocessable();
    }

    public function test_students_only_list_published_material_for_their_current_class(): void
    {
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $published = $this->createMaterial($this->makeUser('teacher', $this->schoolId), 'published');
        $draft = $this->createMaterial($this->makeUser('teacher', $this->schoolId), 'draft');
        $archived = $this->createMaterial($this->makeUser('teacher', $this->schoolId), 'archived');
        $otherClass = $this->makeClass($this->schoolId, $this->yearId, 'VII C');
        $otherMapping = $this->makeMapping($otherClass, $this->subjectId, $this->schoolId);
        $otherClassMaterial = $this->createMaterial($this->makeUser('teacher', $this->schoolId), 'published', 'text', $otherMapping);

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/materials')
            ->assertOk()
            ->assertJsonPath('data.data.0.id', $published->id)
            ->assertJsonMissing(['id' => $draft->id])
            ->assertJsonMissing(['id' => $archived->id])
            ->assertJsonMissing(['id' => $otherClassMaterial->id]);
    }

    public function test_student_detail_returns_published_material_for_assigned_class_only(): void
    {
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $material = $this->createMaterial($teacher, 'published');
        $draft = $this->createMaterial($teacher, 'draft');
        $otherClass = $this->makeClass($this->schoolId, $this->yearId, 'VII C');
        $otherMapping = $this->makeMapping($otherClass, $this->subjectId, $this->schoolId);
        $otherClassMaterial = $this->createMaterial($teacher, 'published', 'text', $otherMapping);

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/materials/'.$material->id)
            ->assertOk()
            ->assertJsonPath('data.id', $material->id)
            ->assertJsonPath('data.title', $material->title)
            ->assertJsonPath('data.content_type', 'text')
            ->assertJsonPath('data.body', 'Isi pembelajaran.')
            ->assertJsonPath('data.subject.code', 'IPA')
            ->assertJsonPath('data.subject.name', 'Ilmu Pengetahuan Alam')
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.attachments', [])
            ->assertJsonMissingPath('data.file_path')
            ->assertJsonMissingPath('data.teacher');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/materials/'.$draft->id)
            ->assertForbidden();
        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/materials/'.$otherClassMaterial->id)
            ->assertForbidden();
        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/materials/99999999')
            ->assertNotFound();
    }

    public function test_students_without_class_get_empty_material_list_and_cannot_read_other_class(): void
    {
        $student = $this->makeUser('student', $this->schoolId);
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $material = $this->createMaterial($teacher, 'published');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/materials')
            ->assertOk()
            ->assertJsonPath('data.data', [])
            ->assertJsonPath('data.total', 0);

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/materials/'.$material->id)
            ->assertForbidden();
    }

    public function test_wrong_roles_inactive_and_unauthenticated_users_are_rejected(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $student = $this->makeUser('student', $this->schoolId);
        $admin = $this->makeUser('admin', null);
        $inactive = $this->makeUser('student', $this->schoolId, false);

        $this->getJson('/api/student/materials')->assertUnauthorized();
        $this->actingAs($student, 'sanctum')->postJson('/api/teacher/materials', [])->assertForbidden();
        $this->actingAs($teacher, 'sanctum')->getJson('/api/student/materials')->assertForbidden();
        $this->actingAs($admin, 'sanctum')->getJson('/api/teacher/materials')->assertForbidden();
        $this->actingAs($inactive, 'sanctum')->getJson('/api/student/materials')->assertForbidden();
    }

    public function test_link_rejects_non_http_schemes_and_accepts_http_links(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials', [
                'class_subject_id' => $this->mappingId,
                'title' => 'Tautan berbahaya',
                'content_type' => 'link',
                'external_url' => 'javascript:alert(1)',
            ])
            ->assertUnprocessable();

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials', [
                'class_subject_id' => $this->mappingId,
                'title' => 'Sumber belajar',
                'content_type' => 'link',
                'external_url' => 'https://example.org/resource',
            ])
            ->assertCreated();
    }

    public function test_valid_image_is_stored_privately_and_metadata_does_not_expose_path(): void
    {
        Storage::fake('local');
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $material = $this->createMaterial($teacher, 'draft', 'image');

        $response = $this->actingAs($teacher, 'sanctum')
            ->post('/api/teacher/materials/'.$material->id.'/attachments', [
                'file' => UploadedFile::fake()->image('diagram.png', 4, 4),
            ])
            ->assertCreated();

        $this->assertArrayNotHasKey('file_path', $response->json('data'));
        $stored = DB::table('learning_material_attachments')->first();
        $this->assertNotNull($stored);
        Storage::disk('local')->assertExists($stored->file_path);
    }

    public function test_fake_mime_and_extension_mismatch_are_rejected(): void
    {
        Storage::fake('local');
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $material = $this->createMaterial($teacher, 'draft', 'pdf');

        $this->actingAs($teacher, 'sanctum')
            ->post('/api/teacher/materials/'.$material->id.'/attachments', [
                'file' => UploadedFile::fake()->createWithContent('spoof.pdf', 'not a pdf'),
            ])
            ->assertUnprocessable();

        $this->assertSame(0, DB::table('learning_material_attachments')->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_pdf_and_video_content_signatures_are_accepted(): void
    {
        Storage::fake('local');
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $pdf = $this->createMaterial($teacher, 'draft', 'pdf');
        $mp4 = $this->createMaterial($teacher, 'draft', 'video');

        $pdfResponse = $this->actingAs($teacher, 'sanctum')
            ->post('/api/teacher/materials/'.$pdf->id.'/attachments', [
                'file' => UploadedFile::fake()->createWithContent(
                    'materi.pdf',
                    "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\n%%EOF",
                ),
            ]);

        $pdfResponse->assertCreated();
        $this->assertSame('application/pdf', $pdfResponse->json('data.mime_type'));

        $videoContents = pack('N', 16).'ftypisom'.pack('N', 0);
        $videoResponse = $this->actingAs($teacher, 'sanctum')
            ->post('/api/teacher/materials/'.$mp4->id.'/attachments', [
                'file' => UploadedFile::fake()->createWithContent('clip.mp4', $videoContents),
            ]);

        $videoResponse->assertCreated();
        $this->assertContains($videoResponse->json('data.mime_type'), ['video/mp4', 'application/octet-stream']);

        $webm = $this->createMaterial($teacher, 'draft', 'video');
        $webmContents = hex2bin('1A45DFA3').str_repeat("\x00", 16).'webm';
        $this->actingAs($teacher, 'sanctum')
            ->post('/api/teacher/materials/'.$webm->id.'/attachments', [
                'file' => UploadedFile::fake()->createWithContent('clip.webm', $webmContents),
            ])
            ->assertCreated()
            ->assertJsonPath('data.mime_type', 'video/webm');
    }

    public function test_upload_size_limit_and_failed_database_write_do_not_leave_orphans(): void
    {
        Storage::fake('local');
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $material = $this->createMaterial($teacher, 'draft', 'image');
        config(['learning_materials.max_file_size_kb' => 1]);

        $this->actingAs($teacher, 'sanctum')
            ->post('/api/teacher/materials/'.$material->id.'/attachments', [
                'file' => UploadedFile::fake()->createWithContent('large.png', str_repeat('x', 2048)),
            ])
            ->assertUnprocessable();

        config(['learning_materials.max_file_size_kb' => 51200]);
        DB::statement("CREATE TRIGGER fail_learning_attachment BEFORE INSERT ON learning_material_attachments BEGIN SELECT RAISE(FAIL, 'test failure'); END");

        $this->actingAs($teacher, 'sanctum')
            ->post('/api/teacher/materials/'.$material->id.'/attachments', [
                'file' => UploadedFile::fake()->image('diagram.png', 4, 4),
            ])
            ->assertStatus(500);

        $this->assertSame(0, DB::table('learning_material_attachments')->count());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_student_download_requires_published_material_and_matching_attachment(): void
    {
        Storage::fake('local');
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $this->assign($student, $this->classId, 'student');
        $material = $this->createMaterial($teacher, 'published', 'image');
        $path = UploadedFile::fake()->image('cover.png', 2, 2)->store('learning-materials/test', 'local');
        $attachment = $material->attachments()->create([
            'disk' => 'local',
            'file_path' => $path,
            'original_name' => 'cover.png',
            'mime_type' => 'image/png',
            'file_size' => Storage::disk('local')->size($path),
        ]);

        $attachmentUrl = '/api/student/materials/'.$material->id.'/attachments/'.$attachment->id;
        $this->get($attachmentUrl)->assertUnauthorized();

        $this->actingAs($student, 'sanctum')
            ->get($attachmentUrl, ['Range' => 'bytes=0-3'])
            ->assertStatus(206)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'no-store, private');

        $draft = $this->createMaterial($teacher, 'draft', 'image');
        $this->actingAs($student, 'sanctum')
            ->get('/api/student/materials/'.$draft->id.'/attachments/'.$attachment->id)
            ->assertNotFound();

        $videoMaterial = $this->createMaterial($teacher, 'published', 'video');
        $videoPath = 'learning-materials/test/lesson.mp4';
        Storage::disk('local')->put($videoPath, 'sample-video-content');
        $videoAttachment = $videoMaterial->attachments()->create([
            'disk' => 'local',
            'file_path' => $videoPath,
            'original_name' => 'lesson.mp4',
            'mime_type' => 'video/mp4',
            'file_size' => Storage::disk('local')->size($videoPath),
        ]);

        $this->actingAs($student, 'sanctum')
            ->get('/api/student/materials/'.$videoMaterial->id.'/attachments/'.$videoAttachment->id, ['Range' => 'bytes=0-3'])
            ->assertStatus(206)
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_attachment_path_traversal_and_mismatched_parent_are_rejected(): void
    {
        Storage::fake('local');
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $material = $this->createMaterial($teacher, 'published');
        $otherMaterial = $this->createMaterial($teacher, 'published');
        $attachment = $material->attachments()->create([
            'disk' => 'local',
            'file_path' => '../outside.png',
            'original_name' => 'outside.png',
            'mime_type' => 'image/png',
            'file_size' => 10,
        ]);

        $this->actingAs($student, 'sanctum')
            ->get('/api/student/materials/'.$material->id.'/attachments/'.$attachment->id)
            ->assertNotFound();

        $this->actingAs($student, 'sanctum')
            ->get('/api/student/materials/'.$otherMaterial->id.'/attachments/'.$attachment->id)
            ->assertNotFound();
    }

    public function test_teacher_attachment_delete_soft_deletes_metadata_and_retains_private_file(): void
    {
        Storage::fake('local');
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $material = $this->createMaterial($teacher, 'draft', 'image');
        $path = UploadedFile::fake()->image('diagram.png', 2, 2)->store('learning-materials/test', 'local');
        $attachment = $material->attachments()->create([
            'disk' => 'local',
            'file_path' => $path,
            'original_name' => 'diagram.png',
            'mime_type' => 'image/png',
            'file_size' => Storage::disk('local')->size($path),
        ]);

        $this->actingAs($teacher, 'sanctum')
            ->deleteJson('/api/teacher/materials/'.$material->id.'/attachments/'.$attachment->id)
            ->assertOk();

        $this->assertSoftDeleted('learning_material_attachments', ['id' => $attachment->id]);
        Storage::disk('local')->assertExists($path);
    }

    public function test_pagination_and_subject_filter_remain_within_student_class(): void
    {
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $first = $this->createMaterial($teacher, 'published');
        $second = $this->createMaterial($teacher, 'published');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/materials?per_page=1&subject_id='.$this->subjectId)
            ->assertOk()
            ->assertJsonPath('data.per_page', 1)
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.data.0.id', $second->id);
    }

    private function textMaterialInput(): array
    {
        return [
            'class_subject_id' => $this->mappingId,
            'title' => 'Materi',
            'content_type' => 'text',
            'body' => 'Isi materi.',
        ];
    }

    private function createMaterial(User $creator, string $status, string $type = 'text', ?int $mappingId = null): LearningMaterial
    {
        return LearningMaterial::query()->forceCreate([
            'school_id' => $creator->school_id,
            'class_subject_id' => $mappingId ?? $this->mappingId,
            'created_by' => $creator->id,
            'title' => 'Materi '.Str::uuid(),
            'content_type' => $type,
            'body' => $type === 'text' ? 'Isi pembelajaran.' : null,
            'external_url' => null,
            'status' => $status,
            'published_at' => $status === 'published' ? now() : null,
        ]);
    }

    private function assign(User $user, int $classId, string $role): void
    {
        DB::table('class_members')->insert([
            'class_id' => $classId,
            'school_id' => $user->school_id,
            'user_id' => $user->id,
            'member_role' => $role,
            'academic_year' => '2026/2027',
            'academic_year_id' => $this->yearId,
            'is_active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeUser(string $role, ?int $schoolId, bool $active = true): User
    {
        $user = User::query()->create([
            'school_id' => $schoolId,
            'name' => 'User '.$role,
            'email' => Str::uuid().'@example.test',
            'password' => 'test-only-password',
            'is_active' => $active,
        ]);
        $roleId = DB::table('roles')->where('slug', $role)->value('id');
        DB::table('user_roles')->insert([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }

    private function makeClass(int $schoolId, int $yearId, string $name): int
    {
        return DB::table('classes')->insertGetId([
            'school_id' => $schoolId,
            'academic_year_id' => $yearId,
            'academic_year' => '2026/2027',
            'name' => $name,
            'grade_level' => 'VII',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeMapping(int $classId, int $subjectId, int $schoolId): int
    {
        return DB::table('class_subjects')->insertGetId([
            'school_id' => $schoolId,
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'is_active' => true,
            'sort_order' => 0,
            'assigned_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createTestTables(): void
    {
        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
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
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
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
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->string('academic_year', 20);
            $table->string('name', 100);
            $table->string('grade_level', 30);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('class_members', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->string('academic_year', 20);
            $table->string('member_role', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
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
        });
        Schema::create('learning_materials', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_subject_id');
            $table->unsignedBigInteger('created_by');
            $table->string('title', 180);
            $table->text('description')->nullable();
            $table->string('content_type', 20);
            $table->longText('body')->nullable();
            $table->text('external_url')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('learning_material_attachments', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('learning_material_id');
            $table->string('disk', 50);
            $table->string('file_path', 1024);
            $table->string('original_name', 255);
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('file_size');
            $table->timestamps();
            $table->softDeletes();
        });
        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    private function seedBaseRows(): void
    {
        $this->schoolId = DB::table('schools')->insertGetId(['name' => 'Sekolah Uji', 'code' => 'TEST001', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->otherSchoolId = DB::table('schools')->insertGetId(['name' => 'Sekolah Lain', 'code' => 'TEST002', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        foreach (['student', 'teacher', 'admin'] as $slug) {
            DB::table('roles')->insert(['name' => ucfirst($slug), 'slug' => $slug, 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->yearId = DB::table('academic_years')->insertGetId(['school_id' => $this->schoolId, 'name' => '2026/2027', 'is_current' => true, 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->classId = $this->makeClass($this->schoolId, $this->yearId, 'VII B');
        $this->subjectId = DB::table('subjects')->insertGetId(['school_id' => $this->schoolId, 'code' => 'IPA', 'name' => 'Ilmu Pengetahuan Alam', 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->mappingId = $this->makeMapping($this->classId, $this->subjectId, $this->schoolId);
    }

    private function dropTestTables(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'learning_material_attachments', 'learning_materials', 'class_subjects', 'subjects',
            'class_members', 'classes', 'academic_years', 'user_roles', 'roles', 'users',
            'schools', 'personal_access_tokens',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }
}
