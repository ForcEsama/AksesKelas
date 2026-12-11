<?php

namespace Tests\Feature;

use App\Models\LearningMaterial;
use App\Models\User;
use App\Services\LearningMaterialService;
use Carbon\Carbon;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class LearningMaterialsApiTest extends TestCase
{
    /** @var list<string> */
    private array $testStorageRoots = [];

    private int $schoolId;

    private int $otherSchoolId;

    private int $yearId;

    private int $classId;

    private int $subjectId;

    private int $mappingId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSafeTestDatabase();
        $this->useIsolatedLocalStorage();
        $this->dropTestTables();
        $this->createTestTables();
        $this->createEvaluationTables();
        $this->seedBaseRows();
    }

    protected function tearDown(): void
    {
        $this->assertSafeTestDatabase();
        $this->dropTestTables();
        foreach ($this->testStorageRoots as $root) {
            (new Filesystem)->deleteDirectory($root);
        }
        parent::tearDown();
    }

    public function test_teacher_material_list_without_class_id_keeps_existing_behavior(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $material = $this->createMaterial($teacher, 'draft');

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials')
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $material->id);
    }

    public function test_approved_simplification_is_student_visible_only_for_unchanged_published_source(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $material = $this->createMaterial($teacher, 'published');
        $original = $material->body;

        $this->actingAs($student, 'sanctum')->getJson('/api/student/materials/'.$material->id)
            ->assertOk()->assertJsonPath('data.body', $original)->assertJsonMissingPath('data.simplified_body');

        DB::table('learning_material_revisions')->insert([
            'learning_material_id' => $material->id, 'revision' => 1, 'source_body' => $original,
            'source_hash' => hash('sha256', $original), 'simplified_body' => 'Versi sederhana untuk murid.',
            'review_status' => 'approved', 'generated_by' => $teacher->id, 'approved_by' => $teacher->id,
            'approved_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($student, 'sanctum')->getJson('/api/student/materials/'.$material->id)
            ->assertOk()->assertJsonPath('data.body', $original)
            ->assertJsonPath('data.simplified_body', 'Versi sederhana untuk murid.');

        $material->update(['body' => 'Isi asli telah diubah.']);
        $this->actingAs($student, 'sanctum')->getJson('/api/student/materials/'.$material->id)
            ->assertOk()->assertJsonPath('data.body', 'Isi asli telah diubah.')
            ->assertJsonMissingPath('data.simplified_body');
    }

    public function test_teacher_accessibility_checker_and_unconfigured_ai_return_honest_states(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $material = $this->createMaterial($teacher, 'draft');

        $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/materials/'.$material->id.'/accessibility-check')
            ->assertOk()->assertJsonPath('data.automated', true)->assertJsonPath('data.human_review_required.0', 'kontras warna pada dokumen');

        config(['inclusive_studio.ai.enabled' => false]);
        $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/materials/'.$material->id.'/simplification', [
            'external_processing_approved' => true,
        ])->assertServiceUnavailable();
        $this->assertSame('Isi pembelajaran.', $material->fresh()->body);
        $this->assertDatabaseCount('learning_material_revisions', 0);
    }

    public function test_teacher_simplification_uses_shared_ai_provider_transport(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $material = $this->createMaterial($teacher, 'draft');
        config([
            'inclusive_studio.ai.enabled' => true,
            'inclusive_studio.ai.endpoint' => 'https://provider.test/v1/chat/completions',
            'inclusive_studio.ai.api_key' => 'test-only-key',
            'inclusive_studio.ai.model' => 'test-model',
        ]);
        Http::fake([
            'https://provider.test/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Versi yang disederhanakan.']]],
            ]),
        ]);

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials/'.$material->id.'/simplification', [
                'external_processing_approved' => true,
            ])
            ->assertCreated()
            ->assertJsonPath('data.simplified_body', 'Versi yang disederhanakan.')
            ->assertJsonPath('data.review_status', 'generated');

        Http::assertSentCount(1);
        $this->assertSame('Isi pembelajaran.', $material->fresh()->body);
    }

    public function test_student_recommendations_are_scoped_unique_and_ai_explanation_fails_closed(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $material = $this->createMaterial($teacher, 'published');
        $draft = $this->createMaterial($teacher, 'draft');
        $olderMaterial = $this->createMaterial($teacher, 'published');
        $olderMaterial->forceFill(['published_at' => now()->subDays(31)])->save();
        $otherClass = $this->makeClass($this->schoolId, $this->yearId, 'VII C');
        $otherMapping = $this->makeMapping($otherClass, $this->subjectId, $this->schoolId);
        $foreign = $this->createMaterial($teacher, 'published', mappingId: $otherMapping);

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/recommendations')
            ->assertOk()
            ->assertJsonPath('data.sections.recently_published.0.id', $material->id)
            ->assertJsonPath('data.sections.recommended.0.id', $olderMaterial->id)
            ->assertJsonMissing(['id' => $draft->id])
            ->assertJsonMissing(['id' => $foreign->id]);

        $this->getJson('/api/student/recommendations?subject_id=999999')
            ->assertOk()
            ->assertJsonPath('data.sections.recommended', []);

        config([
            'inclusive_studio.ai.enabled' => true,
            'inclusive_studio.ai.endpoint' => 'https://provider.invalid/v1/chat/completions',
            'inclusive_studio.ai.api_key' => 'test-only-key',
            'inclusive_studio.ai.model' => 'test-model',
            'inclusive_studio.ai.approved_revision_hashes' => [],
        ]);
        Http::fake();
        $this->postJson('/api/student/materials/'.$material->id.'/explain', [
            'selected_text' => 'Isi pembelajaran.',
            'mode' => 'passage',
            'external_processing_approved' => true,
        ])->assertForbidden();
        Http::assertNothingSent();

        $this->postJson('/api/student/materials/'.$material->id.'/explain', [
            'selected_text' => 'teks dari materi lain',
            'mode' => 'term',
            'external_processing_approved' => true,
        ])->assertUnprocessable();
        Http::assertNothingSent();

        $this->getJson('/api/student/ai-learning/availability')
            ->assertOk()
            ->assertJsonPath('data.deterministic_recommendations_available', true);
    }

    public function test_simplified_text_requires_approval_for_the_selected_representation_hash(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $material = $this->createMaterial($teacher, 'published');
        $sourceHash = hash('sha256', (string) $material->body);
        DB::table('learning_material_revisions')->insert([
            'learning_material_id' => $material->id,
            'revision' => 1,
            'source_body' => $material->body,
            'source_hash' => $sourceHash,
            'simplified_body' => 'Penjelasan sederhana yang telah disetujui.',
            'review_status' => 'approved',
            'generated_by' => $teacher->id,
            'approved_by' => $teacher->id,
            'approved_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        config([
            'inclusive_studio.ai.enabled' => true,
            'inclusive_studio.ai.endpoint' => 'https://provider.invalid/v1/chat/completions',
            'inclusive_studio.ai.api_key' => 'test-only-key',
            'inclusive_studio.ai.model' => 'test-model',
            'inclusive_studio.ai.approved_revision_hashes' => [$sourceHash],
        ]);
        Http::fake();

        $this->actingAs($student, 'sanctum')
            ->postJson('/api/student/materials/'.$material->id.'/explain', [
                'selected_text' => 'Penjelasan sederhana',
                'mode' => 'passage',
                'external_processing_approved' => true,
            ])
            ->assertForbidden();

        Http::assertNothingSent();
    }

    public function test_teacher_evaluation_api_scopes_list_to_active_mappings_and_supports_draft_creation(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $evaluation = $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations', [
            'class_subject_id' => $this->mappingId,
            'title' => 'Kuis IPA',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.class.name', 'VII B')
            ->assertJsonPath('data.subject.name', 'Ilmu Pengetahuan Alam')
            ->json('data');

        $this->actingAs($teacher)->get(route('teacher.evaluations.edit', $evaluation['id']))
            ->assertOk()
            ->assertSee('Pratinjau Guru')
            ->assertSee('evaluation-preview-open');
        $this->assertDatabaseCount('evaluation_attempts', 0);

        $this->actingAs($teacher, 'sanctum')->getJson('/api/teacher/evaluations')
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $evaluation['id'])
            ->assertJsonPath('data.items.0.permissions.can_edit', true);

        $unassignedClass = $this->makeClass($this->schoolId, $this->yearId, 'VII C');
        $unassignedMapping = $this->makeMapping($unassignedClass, $this->subjectId, $this->schoolId);
        $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations', [
            'class_subject_id' => $unassignedMapping,
            'title' => 'Tidak boleh dibuat',
        ])->assertNotFound();

        $this->actingAs($teacher, 'sanctum')->getJson('/api/teacher/evaluations?status=invalid')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('status');
    }

    public function test_evaluation_question_validation_publish_immutability_and_schedule_use_jakarta_input(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $start = now('Asia/Jakarta')->subMinute()->format('Y-m-d\\TH:i');
        $end = now('Asia/Jakarta')->addHour()->format('Y-m-d\\TH:i');
        $evaluation = $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations', [
            'class_subject_id' => $this->mappingId,
            'title' => 'Evaluasi Bab 1',
            'opens_at' => $start,
            'closes_at' => $end,
        ])->assertCreated()->json('data');
        $question = $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations/'.$evaluation['id'].'/questions', [
            'type' => 'multiple_choice',
            'options' => [['label' => 'Pilihan 1', 'is_correct' => false], ['label' => 'Pilihan 2', 'is_correct' => false]],
        ])->assertCreated()->json('data');

        $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations/'.$evaluation['id'].'/publish')
            ->assertUnprocessable();

        $this->actingAs($teacher, 'sanctum')->patchJson('/api/teacher/evaluations/'.$evaluation['id'].'/questions/'.$question['id'], [
            'prompt' => 'Berapakah hasil 2 + 2?',
            'max_points' => '2.50',
            'options' => [['label' => '3', 'is_correct' => false], ['label' => '4', 'is_correct' => true]],
        ])->assertOk();

        $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations/'.$evaluation['id'].'/publish')
            ->assertOk()
            ->assertJsonPath('data.status', 'published')
            ->assertJsonPath('data.maximum_points', '2.50')
            ->assertJsonPath('data.questions.0.options.1.is_correct', true);

        $this->actingAs($teacher, 'sanctum')->patchJson('/api/teacher/evaluations/'.$evaluation['id'], ['title' => 'Tidak boleh berubah'])
            ->assertForbidden();
        $this->assertSame('Evaluasi Bab 1', DB::table('evaluations')->where('id', $evaluation['id'])->value('title'));
    }

    public function test_teacher_evaluation_questions_and_private_images_require_creator_authorization(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $collaborator = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $this->assign($collaborator, $this->classId, 'teacher');
        $evaluation = $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations', ['class_subject_id' => $this->mappingId])->json('data');
        $question = $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations/'.$evaluation['id'].'/questions', ['type' => 'short_answer'])->json('data');

        $this->actingAs($collaborator, 'sanctum')->getJson('/api/teacher/evaluations/'.$evaluation['id'])->assertOk();
        $this->actingAs($collaborator, 'sanctum')->patchJson('/api/teacher/evaluations/'.$evaluation['id'], ['title' => 'Bukan pemilik'])->assertForbidden();
        $this->actingAs($collaborator)->get(route('teacher.evaluations.edit', $evaluation['id']))
            ->assertOk()
            ->assertSee('Pratinjau')
            ->assertDontSee('Simpan draft');

        $upload = $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations/'.$evaluation['id'].'/questions/'.$question['id'].'/attachments', [
            'file' => UploadedFile::fake()->image('diagram.png', 10, 10),
            'alt_text' => 'Diagram penjelasan sains',
        ])->assertCreated()->json('data');

        $this->assertStringNotContainsString('file_path', json_encode($upload));
        $this->actingAs($teacher, 'sanctum')->get('/api/teacher/evaluations/'.$evaluation['id'].'/questions/'.$question['id'].'/attachments/'.$upload['id'])
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');
    }

    public function test_evaluation_types_order_schedule_boundaries_and_archive_window(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        Carbon::setTestNow(Carbon::parse('2026-12-10 08:00:00', 'Asia/Jakarta')->utc());

        try {
            $evaluation = $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations', [
                'class_subject_id' => $this->mappingId,
                'title' => 'Uji batas jadwal',
                'opens_at' => '2026-12-10T09:00',
                'closes_at' => '2026-12-10T10:00',
            ])->assertCreated()->json('data');

            $trueFalse = $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations/'.$evaluation['id'].'/questions', [
                'type' => 'true_false',
                'prompt' => 'Air membeku pada suhu 0°C.',
                'max_points' => '1.00',
                'options' => [['label' => 'Ya', 'is_correct' => true], ['label' => 'Tidak', 'is_correct' => false]],
            ])->assertCreated()->json('data');

            $shortAnswer = $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations/'.$evaluation['id'].'/questions', [
                'type' => 'short_answer',
                'prompt' => 'Jelaskan perubahan wujud air.',
                'max_points' => '2.50',
            ])->assertCreated()->json('data');

            $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations/'.$evaluation['id'].'/publish')
                ->assertUnprocessable()
                ->assertJsonValidationErrors('questions.0.options');

            $this->actingAs($teacher, 'sanctum')->patchJson('/api/teacher/evaluations/'.$evaluation['id'].'/questions/'.$trueFalse['id'], [
                'options' => [['label' => 'Benar', 'is_correct' => true], ['label' => 'Salah', 'is_correct' => false]],
            ])->assertOk();

            $this->actingAs($teacher, 'sanctum')->patchJson('/api/teacher/evaluations/'.$evaluation['id'].'/questions/reorder', [
                'question_ids' => [$shortAnswer['id'], $trueFalse['id']],
            ])->assertOk()->assertJsonPath('data.questions.0.id', $shortAnswer['id']);

            $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations/'.$evaluation['id'].'/publish')
                ->assertOk();

            Carbon::setTestNow(Carbon::parse('2026-12-10 09:00:00', 'Asia/Jakarta')->utc());
            $this->actingAs($teacher, 'sanctum')->getJson('/api/teacher/evaluations/'.$evaluation['id'])
                ->assertOk()->assertJsonPath('data.availability', 'open');
            $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations/'.$evaluation['id'].'/archive')
                ->assertConflict();

            Carbon::setTestNow(Carbon::parse('2026-12-10 10:00:00', 'Asia/Jakarta')->utc());
            $this->actingAs($teacher, 'sanctum')->getJson('/api/teacher/evaluations/'.$evaluation['id'])
                ->assertOk()->assertJsonPath('data.availability', 'closed');
            $this->actingAs($teacher, 'sanctum')->postJson('/api/teacher/evaluations/'.$evaluation['id'].'/archive')
                ->assertOk()->assertJsonPath('data.status', 'archived');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_teacher_material_list_filters_to_assigned_class_and_intersects_existing_filters(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $otherClassId = $this->makeClass($this->schoolId, $this->yearId, 'VII C');
        $otherMappingId = $this->makeMapping($otherClassId, $this->subjectId, $this->schoolId);
        $this->assign($teacher, $otherClassId, 'teacher');
        $inClass = $this->createMaterial($teacher, 'draft');
        $inOtherClass = $this->createMaterial($teacher, 'published', 'text', $otherMappingId);

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials?class_id='.$this->classId)
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $inClass->id);

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials?class_id='.$this->classId.'&class_subject_id='.$this->mappingId)
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.data.0.id', $inClass->id);

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials?class_id='.$this->classId.'&class_subject_id='.$otherMappingId)
            ->assertOk()
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.data', []);

        $this->assertNotSame($inClass->id, $inOtherClass->id);
    }

    public function test_teacher_material_class_filter_validates_input_and_hides_unavailable_class_existence(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $unassignedClassId = $this->makeClass($this->schoolId, $this->yearId, 'VII D');

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials?class_id=not-an-id')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('class_id');

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials?class_id=0')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('class_id');

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials?class_id='.$unassignedClassId)
            ->assertOk()
            ->assertJsonPath('data.total', 0)
            ->assertJsonPath('data.data', []);
    }

    public function test_teacher_material_class_and_status_filters_keep_pagination_scoped(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $first = $this->createMaterial($teacher, 'published');
        $second = $this->createMaterial($teacher, 'published');
        $this->createMaterial($teacher, 'draft');

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials?class_id='.$this->classId.'&status=published&per_page=1')
            ->assertOk()
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.per_page', 1)
            ->assertJsonPath('data.current_page', 1)
            ->assertJsonPath('data.data.0.id', $second->id);

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials?class_id='.$this->classId.'&status=published&per_page=1&page=2')
            ->assertOk()
            ->assertJsonPath('data.total', 2)
            ->assertJsonPath('data.current_page', 2)
            ->assertJsonPath('data.data.0.id', $first->id);
    }

    public function test_teacher_material_class_filter_excludes_cross_school_inactive_and_previous_year_assignments(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');

        DB::table('class_members')->where('user_id', $teacher->id)->update(['is_active' => false]);
        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials?class_id='.$this->classId)
            ->assertOk()
            ->assertJsonPath('data.total', 0);

        DB::table('class_members')->where('user_id', $teacher->id)->update(['is_active' => true]);
        $otherYearId = DB::table('academic_years')->insertGetId([
            'school_id' => $this->schoolId,
            'name' => '2025/2026',
            'is_current' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $oldClassId = $this->makeClass($this->schoolId, $otherYearId, 'VI A');
        DB::table('class_members')->insert([
            'class_id' => $oldClassId,
            'school_id' => $this->schoolId,
            'user_id' => $teacher->id,
            'member_role' => 'teacher',
            'academic_year' => '2025/2026',
            'academic_year_id' => $otherYearId,
            'is_active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials?class_id='.$oldClassId)
            ->assertOk()
            ->assertJsonPath('data.total', 0);

        $otherSchoolYearId = DB::table('academic_years')->insertGetId([
            'school_id' => $this->otherSchoolId,
            'name' => '2026/2027',
            'is_current' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherSchoolClassId = $this->makeClass($this->otherSchoolId, $otherSchoolYearId, 'VII A');
        $otherSchoolSubjectId = DB::table('subjects')->insertGetId([
            'school_id' => $this->otherSchoolId,
            'code' => 'MAT',
            'name' => 'Matematika',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherSchoolMappingId = $this->makeMapping($otherSchoolClassId, $otherSchoolSubjectId, $this->otherSchoolId);
        $otherSchoolTeacher = $this->makeUser('teacher', $this->otherSchoolId);
        $otherSchoolMaterial = $this->createMaterial($otherSchoolTeacher, 'draft', 'text', $otherSchoolMappingId);

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials?class_id='.$otherSchoolClassId)
            ->assertOk()
            ->assertJsonPath('data.total', 0)
            ->assertJsonMissing(['id' => $otherSchoolMaterial->id]);
    }

    public function test_teacher_create_material_page_only_exposes_authorized_class_subject_mappings(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $otherClassId = $this->makeClass($this->schoolId, $this->yearId, 'VII C');
        $unassignedMappingId = $this->makeMapping($otherClassId, $this->subjectId, $this->schoolId);

        $this->actingAs($teacher, 'web')
            ->get(route('teacher.materials.create', ['classId' => $this->classId]))
            ->assertOk()
            ->assertSee('Buat Materi')
            ->assertSee('VII B')
            ->assertSee('2026/2027')
            ->assertSee('Ilmu Pengetahuan Alam')
            ->assertSee('value="'.$this->mappingId.'"', false)
            ->assertDontSee('value="'.$unassignedMappingId.'"', false)
            ->assertSee('Simpan Draft');

        $this->actingAs($teacher, 'web')
            ->get(route('teacher.materials.create', ['classId' => $otherClassId]))
            ->assertNotFound();

        $student = $this->makeUser('student', $this->schoolId);
        $admin = $this->makeUser('admin', null);
        $inactiveTeacher = $this->makeUser('teacher', $this->schoolId, false);

        $this->actingAs($student, 'web')
            ->get(route('teacher.materials.create', ['classId' => $this->classId]))
            ->assertForbidden();

        $this->actingAs($admin, 'web')
            ->get(route('teacher.materials.create', ['classId' => $this->classId]))
            ->assertForbidden();

        $this->actingAs($inactiveTeacher, 'web')
            ->get(route('teacher.materials.create', ['classId' => $this->classId]))
            ->assertForbidden();
    }

    public function test_teacher_can_save_drafts_for_each_supported_content_type(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $inputs = [
            ['content_type' => 'text', 'body' => 'Isi materi uji.'],
            ['content_type' => 'link', 'external_url' => 'https://example.com/materi'],
            ['content_type' => 'pdf'],
            ['content_type' => 'image'],
            ['content_type' => 'video'],
        ];

        foreach ($inputs as $index => $input) {
            $response = $this->actingAs($teacher, 'sanctum')
                ->postJson('/api/teacher/materials', [
                    'class_subject_id' => $this->mappingId,
                    'title' => 'Draft uji format '.($index + 1),
                    ...$input,
                ])
                ->assertCreated()
                ->assertJsonPath('data.status', 'draft')
                ->assertJsonPath('data.content_type', $input['content_type']);

            $this->assertDatabaseHas('learning_materials', [
                'id' => $response->json('data.id'),
                'class_subject_id' => $this->mappingId,
                'created_by' => $teacher->id,
                'school_id' => $this->schoolId,
                'status' => 'draft',
                'content_type' => $input['content_type'],
            ]);
        }
    }

    public function test_teacher_create_material_api_rejects_missing_content_and_unsupported_format(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials', [
                'class_subject_id' => $this->mappingId,
                'title' => 'Draft teks tanpa isi',
                'content_type' => 'text',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('body');

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials', [
                'class_subject_id' => $this->mappingId,
                'title' => 'Format yang tidak didukung',
                'content_type' => 'audio',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('content_type');

        $this->assertSame(0, LearningMaterial::query()->count());
    }

    public function test_teacher_cannot_create_material_for_inactive_or_previous_year_assignment(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        DB::table('class_members')->where('user_id', $teacher->id)->update(['is_active' => false]);

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials', $this->textMaterialInput())
            ->assertForbidden();

        $oldYearId = DB::table('academic_years')->insertGetId([
            'school_id' => $this->schoolId,
            'name' => '2025/2026',
            'is_current' => false,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $oldClassId = $this->makeClass($this->schoolId, $oldYearId, 'VI A');
        $oldMappingId = $this->makeMapping($oldClassId, $this->subjectId, $this->schoolId);
        DB::table('class_members')->insert([
            'class_id' => $oldClassId,
            'school_id' => $this->schoolId,
            'user_id' => $teacher->id,
            'member_role' => 'teacher',
            'academic_year' => '2025/2026',
            'academic_year_id' => $oldYearId,
            'is_active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials', [
                'class_subject_id' => $oldMappingId,
                'title' => 'Draft tahun lalu',
                'content_type' => 'text',
                'body' => 'Tidak boleh disimpan.',
            ])
            ->assertForbidden();

        $this->assertSame(0, LearningMaterial::query()->count());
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

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials/'.$material->id.'/publish')
            ->assertForbidden();

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials/'.$material->id.'/archive')
            ->assertForbidden();
    }

    public function test_teacher_edit_page_is_limited_to_owned_material_in_the_matching_class(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $otherTeacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $this->assign($otherTeacher, $this->classId, 'teacher');
        $owned = $this->createMaterial($teacher, 'draft');
        $others = $this->createMaterial($otherTeacher, 'draft');
        $archived = $this->createMaterial($teacher, 'archived');

        $this->actingAs($teacher, 'web')
            ->get(route('teacher.materials.edit', ['classId' => $this->classId, 'material' => $owned->id]))
            ->assertOk()
            ->assertSee('Edit Materi')
            ->assertSee(e($owned->title))
            ->assertSee('PATCH', false)
            ->assertSee('api\\/teacher\\/materials\\/'.$owned->id, false);

        $this->actingAs($teacher, 'web')
            ->get(route('teacher.materials.edit', ['classId' => $this->classId, 'material' => $others->id]))
            ->assertNotFound();

        $this->actingAs($teacher, 'web')
            ->get(route('teacher.materials.edit', ['classId' => $this->classId + 900, 'material' => $owned->id]))
            ->assertNotFound();

        $this->actingAs($teacher, 'web')
            ->get(route('teacher.materials.edit', ['classId' => $this->classId, 'material' => $archived->id]))
            ->assertNotFound();
    }

    public function test_materials_list_page_only_marks_owned_non_archived_materials_as_editable(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $otherTeacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $this->assign($otherTeacher, $this->classId, 'teacher');
        $owned = $this->createMaterial($teacher, 'draft');
        $others = $this->createMaterial($otherTeacher, 'draft');
        $archived = $this->createMaterial($teacher, 'archived');

        $this->actingAs($teacher, 'web')
            ->get(route('teacher.materials', ['classId' => $this->classId]))
            ->assertOk()
            ->assertSee('editableMaterialIds = new Set(["'.$owned->id.'"]', false)
            ->assertDontSee('editableMaterialIds = new Set(["'.$others->id.'"]', false)
            ->assertDontSee('editableMaterialIds = new Set(["'.$archived->id.'"]', false);
    }

    public function test_other_roles_cannot_open_teacher_edit_page(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $student = $this->makeUser('student', $this->schoolId);
        $admin = $this->makeUser('admin', null);
        $this->assign($teacher, $this->classId, 'teacher');
        $material = $this->createMaterial($teacher, 'draft');
        $url = route('teacher.materials.edit', ['classId' => $this->classId, 'material' => $material->id]);

        $this->actingAs($student, 'web')->get($url)->assertForbidden();
        $this->actingAs($admin, 'web')->get($url)->assertForbidden();
    }

    public function test_patch_updates_allowed_fields_without_changing_identity_status_or_existing_attachments(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $this->assign($student, $this->classId, 'student');
        $material = $this->createMaterial($teacher, 'draft', 'image');
        $attachment = $material->attachments()->create([
            'disk' => 'local',
            'file_path' => 'learning-materials/test/keep.png',
            'original_name' => 'keep.png',
            'mime_type' => 'image/png',
            'file_size' => 128,
        ]);

        $this->actingAs($teacher, 'sanctum')
            ->patchJson('/api/teacher/materials/'.$material->id, [
                'title' => 'Judul diperbarui',
                'description' => 'Deskripsi diperbarui',
            ])
            ->assertOk()
            ->assertJsonPath('data.title', 'Judul diperbarui')
            ->assertJsonPath('data.description', 'Deskripsi diperbarui')
            ->assertJsonPath('data.status', 'draft')
            ->assertJsonPath('data.attachments.0.id', $attachment->id)
            ->assertJsonMissingPath('data.attachments.0.file_path');

        $material->refresh();
        $this->assertSame($teacher->id, $material->created_by);
        $this->assertSame($this->schoolId, $material->school_id);
        $this->assertSame($this->mappingId, $material->class_subject_id);
        $this->assertSame('image', $material->content_type);
        $this->assertSame(1, $material->attachments()->count());

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/materials/'.$material->id)
            ->assertOk()
            ->assertJsonPath('data.title', 'Judul diperbarui')
            ->assertJsonPath('data.description', 'Deskripsi diperbarui');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/materials')
            ->assertOk()
            ->assertJsonMissing(['id' => $material->id]);
    }

    public function test_patch_format_change_follows_draft_and_attachment_restrictions(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $withAttachment = $this->createMaterial($teacher, 'draft', 'image');
        $withAttachment->attachments()->create([
            'disk' => 'local',
            'file_path' => 'learning-materials/test/locked.png',
            'original_name' => 'locked.png',
            'mime_type' => 'image/png',
            'file_size' => 128,
        ]);
        $published = $this->createMaterial($teacher, 'published');

        $this->actingAs($teacher, 'sanctum')
            ->patchJson('/api/teacher/materials/'.$withAttachment->id, ['content_type' => 'text', 'body' => 'Materi baru'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('content_type');

        $this->actingAs($teacher, 'sanctum')
            ->patchJson('/api/teacher/materials/'.$published->id, [
                'content_type' => 'link',
                'external_url' => 'https://example.com/materi',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('content_type');

        $this->assertSame('image', $withAttachment->fresh()->content_type);
        $this->assertSame('text', $published->fresh()->content_type);
        $this->assertSame('Isi pembelajaran.', $published->fresh()->body);
    }

    public function test_draft_without_attachments_can_change_content_format_using_the_existing_patch_contract(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $material = $this->createMaterial($teacher, 'draft', 'text');

        $this->actingAs($teacher, 'sanctum')
            ->patchJson('/api/teacher/materials/'.$material->id, [
                'content_type' => 'link',
                'external_url' => 'https://example.com/materi',
            ])
            ->assertOk()
            ->assertJsonPath('data.content_type', 'link')
            ->assertJsonPath('data.external_url', 'https://example.com/materi')
            ->assertJsonPath('data.status', 'draft');

        $this->assertNull($material->fresh()->body);
    }

    public function test_archived_material_is_not_updateable(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $material = $this->createMaterial($teacher, 'archived');

        $this->actingAs($teacher, 'sanctum')
            ->patchJson('/api/teacher/materials/'.$material->id, ['title' => 'Tidak boleh berubah'])
            ->assertForbidden();

        $this->assertNotSame('Tidak boleh berubah', $material->fresh()->title);
        $this->assertSame('archived', $material->fresh()->status);
    }

    public function test_material_service_rechecks_archived_status_after_locking_for_update(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $material = $this->createMaterial($teacher, 'archived');

        try {
            app(LearningMaterialService::class)->update($teacher, $material, ['title' => 'Tidak boleh berubah']);
            $this->fail('Materi archived seharusnya ditolak oleh service.');
        } catch (HttpException $exception) {
            $this->assertSame(409, $exception->getStatusCode());
        }

        $this->assertNotSame('Tidak boleh berubah', $material->fresh()->title);
        $this->assertSame('archived', $material->fresh()->status);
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

    public function test_publish_requires_a_safe_link_or_active_file_attachment(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $unsafeLink = $this->createMaterial($teacher, 'draft', 'link');
        $unsafeLink->update(['external_url' => 'javascript:alert(1)']);

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials/'.$unsafeLink->id.'/publish')
            ->assertUnprocessable();

        $pdf = $this->createMaterial($teacher, 'draft', 'pdf');
        $path = 'learning-materials/test/'.Str::uuid().'.pdf';
        Storage::disk('local')->put($path, 'test-only PDF placeholder');
        $attachment = $pdf->attachments()->create([
            'disk' => 'local',
            'file_path' => $path,
            'original_name' => 'fixture.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 25,
        ]);
        $attachment->delete();

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials/'.$pdf->id.'/publish')
            ->assertUnprocessable();
        Storage::disk('local')->assertExists($path);
    }

    public function test_teacher_can_publish_complete_materials_for_each_supported_format(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');

        foreach (['text', 'link', 'pdf', 'image', 'video'] as $type) {
            $material = $this->createMaterial($teacher, 'draft', $type);
            if ($type === 'link') {
                $material->update(['external_url' => 'https://example.com/lesson']);
            }
            if (in_array($type, ['pdf', 'image', 'video'], true)) {
                $extension = ['pdf' => 'pdf', 'image' => 'png', 'video' => 'mp4'][$type];
                $path = 'learning-materials/test/'.Str::uuid().'.'.$extension;
                Storage::disk('local')->put($path, 'test-only attachment');
                $material->attachments()->create([
                    'disk' => 'local',
                    'file_path' => $path,
                    'original_name' => 'fixture.'.$extension,
                    'mime_type' => ['pdf' => 'application/pdf', 'image' => 'image/png', 'video' => 'video/mp4'][$type],
                    'file_size' => 20,
                ]);
            }

            $this->actingAs($teacher, 'sanctum')
                ->postJson('/api/teacher/materials/'.$material->id.'/publish')
                ->assertOk()
                ->assertJsonPath('data.status', 'published')
                ->assertJsonPath('data.id', $material->id);

            $this->assertNotNull($material->fresh()->published_at);
        }
    }

    public function test_archiving_published_material_retains_metadata_and_private_attachment_and_hides_it_from_students(): void
    {
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $this->assign($student, $this->classId, 'student');
        $material = $this->createMaterial($teacher, 'published', 'image');
        $path = 'learning-materials/test/'.Str::uuid().'.png';
        Storage::disk('local')->put($path, 'test-only private image');
        $attachment = $material->attachments()->create([
            'disk' => 'local',
            'file_path' => $path,
            'original_name' => 'fixture.png',
            'mime_type' => 'image/png',
            'file_size' => 24,
        ]);

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/materials/'.$material->id.'/archive')
            ->assertOk()
            ->assertJsonPath('data.status', 'archived');

        $this->assertDatabaseHas('learning_materials', ['id' => $material->id, 'status' => 'archived', 'deleted_at' => null]);
        $this->assertDatabaseHas('learning_material_attachments', ['id' => $attachment->id, 'learning_material_id' => $material->id, 'deleted_at' => null]);
        Storage::disk('local')->assertExists($path);

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/materials')
            ->assertOk()
            ->assertJsonMissing(['id' => $material->id]);
        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/materials/'.$material->id)
            ->assertForbidden();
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

    public function test_emergency_restrictions_cover_student_material_and_evaluation_delivery(): void
    {
        Schema::create('admin_emergency_content_states', function (Blueprint $table): void {
            $table->id();
            $table->string('resource_type', 40);
            $table->unsignedBigInteger('resource_id');
            $table->boolean('is_restricted')->default(true);
            $table->string('reason', 500);
            $table->unsignedBigInteger('changed_by');
            $table->timestamps();
            $table->unique(['resource_type', 'resource_id']);
        });

        $teacher = $this->makeUser('teacher', $this->schoolId);
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $this->assign($student, $this->classId, 'student');
        $material = $this->createMaterial($teacher, 'published', 'image');
        $path = 'learning-materials/test/'.Str::uuid().'.png';
        Storage::disk('local')->put($path, 'private test attachment');
        $attachment = $material->attachments()->create([
            'disk' => 'local', 'file_path' => $path, 'original_name' => 'fixture.png',
            'mime_type' => 'image/png', 'file_size' => 24,
        ]);
        $evaluationId = $this->createEvaluation($this->mappingId, 'published');
        DB::table('admin_emergency_content_states')->insert([
            ['resource_type' => 'material', 'resource_id' => $material->id, 'is_restricted' => true, 'reason' => 'Safety review', 'changed_by' => $teacher->id, 'created_at' => now(), 'updated_at' => now()],
            ['resource_type' => 'evaluation', 'resource_id' => $evaluationId, 'is_restricted' => true, 'reason' => 'Safety review', 'changed_by' => $teacher->id, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/materials')
            ->assertOk()
            ->assertJsonMissing(['id' => $material->id]);
        $this->getJson('/api/student/materials/'.$material->id)->assertForbidden();
        $this->get('/api/student/materials/'.$material->id.'/attachments/'.$attachment->id)->assertForbidden();
        $this->getJson('/api/student/materials/'.$material->id.'/audio')->assertForbidden();
        $this->postJson('/api/student/materials/'.$material->id.'/explain', [
            'selected_text' => 'Isi pembelajaran.', 'mode' => 'term', 'external_processing_approved' => true,
        ])->assertForbidden();
        $this->getJson('/api/student/recommendations')->assertOk()
            ->assertJsonPath('data.sections.recently_published', [])
            ->assertJsonPath('data.sections.recommended', []);
        $this->getJson('/api/student/evaluations')->assertOk()->assertJsonPath('data.items', []);
        $this->assertSame('private test attachment', Storage::disk('local')->get($path));
    }

    public function test_student_evaluations_are_limited_to_current_class_and_never_expose_answer_keys(): void
    {
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $evaluation = $this->createEvaluation($this->mappingId, 'published');
        $question = $this->createEvaluationQuestion($evaluation, 'multiple_choice');
        $this->createEvaluationOption($evaluation, $question, 'Pilihan A', false);
        $this->createEvaluationOption($evaluation, $question, 'Pilihan B', true);

        $otherClass = $this->makeClass($this->schoolId, $this->yearId, 'VII C');
        $otherMapping = $this->makeMapping($otherClass, $this->subjectId, $this->schoolId);
        $outside = $this->createEvaluation($otherMapping, 'published');
        $draft = $this->createEvaluation($this->mappingId, 'draft');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/evaluations')
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $evaluation)
            ->assertJsonMissing(['id' => $outside])
            ->assertJsonMissing(['id' => $draft]);

        $attempt = $this->actingAs($student, 'sanctum')
            ->postJson('/api/student/evaluations/'.$evaluation.'/attempt')
            ->assertOk()
            ->assertJsonPath('data.attempt.status', 'in_progress')
            ->assertJsonMissingPath('data.attempt.questions.0.options.0.is_correct')
            ->json('data.attempt');

        $this->assertSame(2, count($attempt['questions'][0]['options']));
        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/evaluations/'.$outside)
            ->assertNotFound();
    }

    public function test_student_evaluation_autosave_submit_and_idempotent_resume(): void
    {
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $evaluation = $this->createEvaluation($this->mappingId, 'published');
        $choice = $this->createEvaluationQuestion($evaluation, 'multiple_choice');
        $option = $this->createEvaluationOption($evaluation, $choice, 'Pilihan benar', true);
        $short = $this->createEvaluationQuestion($evaluation, 'short_answer', 2);

        $started = $this->actingAs($student, 'sanctum')
            ->postJson('/api/student/evaluations/'.$evaluation.'/attempt')
            ->assertOk()
            ->json('data.attempt');
        $attemptId = $started['id'];

        $this->actingAs($student, 'sanctum')
            ->putJson('/api/student/evaluations/'.$evaluation.'/attempts/'.$attemptId.'/answers/'.$choice, ['selected_option_id' => $option])
            ->assertOk()
            ->assertJsonPath('data.answer.selected_option_id', $option);
        $this->actingAs($student, 'sanctum')
            ->putJson('/api/student/evaluations/'.$evaluation.'/attempts/'.$attemptId.'/answers/'.$short, ['answer_text' => 'Jawaban tersimpan'])
            ->assertOk();

        $this->actingAs($student, 'sanctum')
            ->postJson('/api/student/evaluations/'.$evaluation.'/attempts/'.$attemptId.'/submit')
            ->assertOk()
            ->assertJsonPath('data.attempt.status', 'submitted');
        $this->actingAs($student, 'sanctum')
            ->postJson('/api/student/evaluations/'.$evaluation.'/attempt')
            ->assertOk()
            ->assertJsonPath('data.attempt.status', 'submitted');
        $this->assertSame(1, DB::table('evaluation_attempts')->where('evaluation_id', $evaluation)->where('student_id', $student->id)->count());
        $this->assertSame(2, DB::table('evaluation_answers')->where('attempt_id', $attemptId)->count());
        $this->assertEquals(1.0, (float) DB::table('evaluation_answers')->where('attempt_id', $attemptId)->where('question_id', $choice)->value('points_awarded'));
        $this->assertNull(DB::table('evaluation_answers')->where('attempt_id', $attemptId)->where('question_id', $short)->value('points_awarded'));
    }

    public function test_objective_grading_manual_feedback_and_published_student_result(): void
    {
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $evaluationId = $this->createEvaluation($this->mappingId, 'published');
        $teacherId = (int) DB::table('evaluations')->where('id', $evaluationId)->value('created_by');
        $teacher = User::query()->findOrFail($teacherId);
        $this->assign($teacher, $this->classId, 'teacher');
        $correctQuestion = $this->createEvaluationQuestion($evaluationId, 'multiple_choice', 1);
        $correctOption = $this->createEvaluationOption($evaluationId, $correctQuestion, 'Benar', true);
        $this->createEvaluationOption($evaluationId, $correctQuestion, 'Salah', false);
        $wrongQuestion = $this->createEvaluationQuestion($evaluationId, 'true_false', 2);
        $wrongOption = $this->createEvaluationOption($evaluationId, $wrongQuestion, 'Salah', false);
        $this->createEvaluationOption($evaluationId, $wrongQuestion, 'Benar', true);
        $shortQuestion = $this->createEvaluationQuestion($evaluationId, 'short_answer', 3);

        $attempt = $this->actingAs($student, 'sanctum')->postJson('/api/student/evaluations/'.$evaluationId.'/attempt')->assertOk()->json('data.attempt');
        foreach ([[$correctQuestion, $correctOption], [$wrongQuestion, $wrongOption]] as [$questionId, $optionId]) {
            $this->actingAs($student, 'sanctum')->putJson('/api/student/evaluations/'.$evaluationId.'/attempts/'.$attempt['id'].'/answers/'.$questionId, ['selected_option_id' => $optionId])->assertOk();
        }
        $this->actingAs($student, 'sanctum')->putJson('/api/student/evaluations/'.$evaluationId.'/attempts/'.$attempt['id'].'/answers/'.$shortQuestion, ['answer_text' => 'Uraian siswa'])->assertOk();
        $this->actingAs($student, 'sanctum')->postJson('/api/student/evaluations/'.$evaluationId.'/attempts/'.$attempt['id'].'/submit')->assertOk();
        $this->assertEquals(1.0, (float) DB::table('evaluation_answers')->where('attempt_id', $attempt['id'])->where('question_id', $correctQuestion)->value('points_awarded'));
        $this->assertEquals(0.0, (float) DB::table('evaluation_answers')->where('attempt_id', $attempt['id'])->where('question_id', $wrongQuestion)->value('points_awarded'));
        $this->assertNull(DB::table('evaluation_answers')->where('attempt_id', $attempt['id'])->where('question_id', $shortQuestion)->value('points_awarded'));

        $base = '/api/teacher/evaluations/'.$evaluationId.'/submissions/'.$attempt['id'];
        $this->actingAs($teacher, 'sanctum')->getJson('/api/teacher/evaluations/'.$evaluationId.'/submissions')
            ->assertOk()->assertJsonPath('data.summary.pending_manual_answers', 1)->assertJsonPath('data.summary.fully_graded_submissions', 0);
        $this->actingAs($teacher, 'sanctum')->getJson($base)->assertOk()->assertJsonPath('data.questions.0.options.0.is_correct', true);
        $this->actingAs($student, 'sanctum')->getJson('/api/student/evaluations/'.$evaluationId.'/result')
            ->assertOk()->assertJsonPath('data.available', false)->assertJsonMissingPath('data.earned_points');
        $this->actingAs($student, 'sanctum')->getJson($base)->assertForbidden();
        $this->actingAs($teacher, 'sanctum')->postJson($base.'/publish', ['confirmed' => true])->assertStatus(409);
        $this->actingAs($teacher, 'sanctum')->patchJson($base.'/answers/'.$shortQuestion, ['points' => '-0.01'])->assertUnprocessable();
        $this->actingAs($teacher, 'sanctum')->patchJson($base.'/answers/'.$shortQuestion, ['points' => '1.01'])->assertUnprocessable();
        $this->actingAs($teacher, 'sanctum')->patchJson($base.'/answers/'.$shortQuestion, ['points' => '0.001'])->assertUnprocessable();
        $this->actingAs($teacher, 'sanctum')->patchJson($base.'/answers/'.$shortQuestion, ['points' => '0.75', 'feedback' => 'Penjelasan sudah mengarah dengan baik.'])->assertOk();
        $this->assertEquals(0.75, (float) DB::table('evaluation_answers')->where('attempt_id', $attempt['id'])->where('question_id', $shortQuestion)->value('points_awarded'));
        $this->actingAs($teacher, 'sanctum')->getJson('/api/teacher/evaluations/'.$evaluationId.'/submissions')
            ->assertOk()->assertJsonPath('data.summary.fully_graded_submissions', 1)->assertJsonPath('data.summary.awaiting_publication', 1);
        $this->actingAs($teacher, 'sanctum')->postJson($base.'/publish', ['confirmed' => true])->assertOk();
        $this->actingAs($student, 'sanctum')->getJson('/api/student/evaluations/'.$evaluationId.'/result')
            ->assertOk()->assertJsonPath('data.available', true)->assertJsonPath('data.earned_points', '1.75')->assertJsonPath('data.maximum_points', '3.00')
            ->assertJsonMissingPath('data.questions.0.is_correct')->assertJsonMissingPath('data.questions.0.selected_option_id');
        $this->actingAs($teacher, 'sanctum')->postJson($base.'/publish', ['confirmed' => true])->assertOk();
        $this->assertSame(1, DB::table('evaluation_attempts')->where('id', $attempt['id'])->whereNotNull('results_published_at')->count());
        $otherStudent = $this->makeUser('student', $this->schoolId);
        $this->assign($otherStudent, $this->classId, 'student');
        $this->actingAs($otherStudent, 'sanctum')->getJson('/api/student/evaluations/'.$evaluationId.'/result')->assertNotFound();
    }

    public function test_all_objective_and_all_subjective_attempts_are_graded_by_type(): void
    {
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $objectiveEvaluation = $this->createEvaluation($this->mappingId, 'published');
        $multipleChoice = $this->createEvaluationQuestion($objectiveEvaluation, 'multiple_choice', 1);
        $wrong = $this->createEvaluationOption($objectiveEvaluation, $multipleChoice, 'Salah', false);
        $this->createEvaluationOption($objectiveEvaluation, $multipleChoice, 'Benar', true);
        $trueFalse = $this->createEvaluationQuestion($objectiveEvaluation, 'true_false', 2);
        $right = $this->createEvaluationOption($objectiveEvaluation, $trueFalse, 'Benar', true);
        $this->createEvaluationOption($objectiveEvaluation, $trueFalse, 'Salah', false);
        $attempt = $this->actingAs($student, 'sanctum')->postJson('/api/student/evaluations/'.$objectiveEvaluation.'/attempt')->assertOk()->json('data.attempt');
        foreach ([[$multipleChoice, $wrong], [$trueFalse, $right]] as [$questionId, $optionId]) {
            $this->actingAs($student, 'sanctum')->putJson('/api/student/evaluations/'.$objectiveEvaluation.'/attempts/'.$attempt['id'].'/answers/'.$questionId, ['selected_option_id' => $optionId])->assertOk();
        }
        $this->actingAs($student, 'sanctum')->postJson('/api/student/evaluations/'.$objectiveEvaluation.'/attempts/'.$attempt['id'].'/submit')->assertOk();
        $this->assertEquals(0.0, (float) DB::table('evaluation_answers')->where('attempt_id', $attempt['id'])->where('question_id', $multipleChoice)->value('points_awarded'));
        $this->assertEquals(1.0, (float) DB::table('evaluation_answers')->where('attempt_id', $attempt['id'])->where('question_id', $trueFalse)->value('points_awarded'));

        $subjectiveEvaluation = $this->createEvaluation($this->mappingId, 'published');
        $subjective = $this->createEvaluationQuestion($subjectiveEvaluation, 'short_answer');
        $subjectiveAttempt = $this->actingAs($student, 'sanctum')->postJson('/api/student/evaluations/'.$subjectiveEvaluation.'/attempt')->assertOk()->json('data.attempt');
        $this->actingAs($student, 'sanctum')->putJson('/api/student/evaluations/'.$subjectiveEvaluation.'/attempts/'.$subjectiveAttempt['id'].'/answers/'.$subjective, ['answer_text' => 'Uraian untuk dinilai'])->assertOk();
        $this->actingAs($student, 'sanctum')->postJson('/api/student/evaluations/'.$subjectiveEvaluation.'/attempts/'.$subjectiveAttempt['id'].'/submit')->assertOk();
        $this->assertNull(DB::table('evaluation_answers')->where('attempt_id', $subjectiveAttempt['id'])->where('question_id', $subjective)->value('points_awarded'));
        $this->assertNull(DB::table('evaluation_answers')->where('attempt_id', $subjectiveAttempt['id'])->where('question_id', $subjective)->value('graded_by'));
    }

    public function test_legacy_submissions_can_initialize_missing_objective_and_manual_answer_rows(): void
    {
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $evaluationId = $this->createEvaluation($this->mappingId, 'published');
        $teacher = User::query()->findOrFail(DB::table('evaluations')->where('id', $evaluationId)->value('created_by'));
        $this->assign($teacher, $this->classId, 'teacher');
        $objective = $this->createEvaluationQuestion($evaluationId, 'multiple_choice');
        $correct = $this->createEvaluationOption($evaluationId, $objective, 'Benar', true);
        $this->createEvaluationOption($evaluationId, $objective, 'Salah', false);
        $short = $this->createEvaluationQuestion($evaluationId, 'short_answer', 2);

        $attempt = $this->actingAs($student, 'sanctum')->postJson('/api/student/evaluations/'.$evaluationId.'/attempt')->assertOk()->json('data.attempt');
        $this->actingAs($student, 'sanctum')->putJson('/api/student/evaluations/'.$evaluationId.'/attempts/'.$attempt['id'].'/answers/'.$objective, ['selected_option_id' => $correct])->assertOk();
        $this->actingAs($student, 'sanctum')->putJson('/api/student/evaluations/'.$evaluationId.'/attempts/'.$attempt['id'].'/answers/'.$short, ['answer_text' => 'Respons tersimpan'])->assertOk();
        $this->actingAs($student, 'sanctum')->postJson('/api/student/evaluations/'.$evaluationId.'/attempts/'.$attempt['id'].'/submit')->assertOk();

        DB::table('evaluation_answers')->where('attempt_id', $attempt['id'])->delete();

        $base = '/api/teacher/evaluations/'.$evaluationId.'/submissions/'.$attempt['id'];
        $this->actingAs($teacher, 'sanctum')->getJson('/api/teacher/evaluations/'.$evaluationId.'/submissions?grading_status=pending')
            ->assertOk()->assertJsonPath('data.pagination.total', 1);
        $this->actingAs($teacher, 'sanctum')->getJson('/api/teacher/evaluations/'.$evaluationId.'/submissions?grading_status=complete')
            ->assertOk()->assertJsonPath('data.pagination.total', 0);
        $this->actingAs($teacher, 'sanctum')->postJson($base.'/initialize-objective-grades', [])->assertOk();
        $this->actingAs($teacher, 'sanctum')->postJson($base.'/initialize-objective-grades', [])->assertOk();
        $this->assertSame(1, DB::table('evaluation_answers')->where('attempt_id', $attempt['id'])->where('question_id', $objective)->count());
        $this->assertEquals(0.0, (float) DB::table('evaluation_answers')->where('attempt_id', $attempt['id'])->where('question_id', $objective)->value('points_awarded'));
        $this->assertSame(0, DB::table('evaluation_answers')->where('attempt_id', $attempt['id'])->where('question_id', $short)->count());

        $this->actingAs($teacher, 'sanctum')->patchJson($base.'/answers/'.$short, ['points' => '0.00', 'feedback' => 'Jawaban belum tersedia.'])->assertOk();
        $this->assertSame(1, DB::table('evaluation_answers')->where('attempt_id', $attempt['id'])->where('question_id', $short)->count());
        $this->assertSame(2, DB::table('evaluation_answers')->where('attempt_id', $attempt['id'])->count());
        $this->actingAs($teacher, 'sanctum')->getJson('/api/teacher/evaluations/'.$evaluationId.'/submissions?grading_status=pending')
            ->assertOk()->assertJsonPath('data.pagination.total', 0);
        $this->actingAs($teacher, 'sanctum')->getJson('/api/teacher/evaluations/'.$evaluationId.'/submissions?grading_status=complete')
            ->assertOk()->assertJsonPath('data.pagination.total', 1);
    }

    public function test_bulk_publication_is_creator_only_and_all_or_nothing(): void
    {
        $creator = $this->makeUser('teacher', $this->schoolId);
        $collaborator = $this->makeUser('teacher', $this->schoolId);
        $this->assign($creator, $this->classId, 'teacher');
        $this->assign($collaborator, $this->classId, 'teacher');
        $studentOne = $this->makeUser('student', $this->schoolId);
        $studentTwo = $this->makeUser('student', $this->schoolId);
        $this->assign($studentOne, $this->classId, 'student');
        $this->assign($studentTwo, $this->classId, 'student');
        $evaluationId = $this->createEvaluation($this->mappingId, 'published');
        DB::table('evaluations')->where('id', $evaluationId)->update(['created_by' => $creator->id]);
        $objective = $this->createEvaluationQuestion($evaluationId, 'multiple_choice');
        $option = $this->createEvaluationOption($evaluationId, $objective, 'Benar', true);
        $manual = $this->createEvaluationQuestion($evaluationId, 'short_answer', 2);
        $attempts = [];
        foreach ([$studentOne, $studentTwo] as $student) {
            $attempt = $this->actingAs($student, 'sanctum')->postJson('/api/student/evaluations/'.$evaluationId.'/attempt')->assertOk()->json('data.attempt');
            $attempts[] = $attempt['id'];
            $this->actingAs($student, 'sanctum')->putJson('/api/student/evaluations/'.$evaluationId.'/attempts/'.$attempt['id'].'/answers/'.$objective, ['selected_option_id' => $option])->assertOk();
            $this->actingAs($student, 'sanctum')->putJson('/api/student/evaluations/'.$evaluationId.'/attempts/'.$attempt['id'].'/answers/'.$manual, ['answer_text' => 'Jawaban tersedia'])->assertOk();
            $this->actingAs($student, 'sanctum')->postJson('/api/student/evaluations/'.$evaluationId.'/attempts/'.$attempt['id'].'/submit')->assertOk();
        }
        $teacherBase = '/api/teacher/evaluations/'.$evaluationId.'/submissions';
        $this->actingAs($creator, 'sanctum')->patchJson($teacherBase.'/'.$attempts[0].'/answers/'.$manual, ['points' => '0.25'])->assertOk();
        $this->actingAs($collaborator, 'sanctum')->postJson($teacherBase.'/'.$attempts[0].'/publish', ['confirmed' => true])->assertNotFound();
        $this->actingAs($creator, 'sanctum')->postJson('/api/teacher/evaluations/'.$evaluationId.'/results/publish', [
            'confirmed' => true,
            'attempt_ids' => $attempts,
        ])->assertStatus(409);
        $this->assertSame(0, DB::table('evaluation_attempts')->whereIn('id', $attempts)->whereNotNull('results_published_at')->count());
        $this->actingAs($creator, 'sanctum')->postJson('/api/teacher/evaluations/'.$evaluationId.'/results/publish', [
            'confirmed' => true,
            'attempt_ids' => [$attempts[0]],
        ])->assertOk()->assertJsonPath('data.selected_count', 1)->assertJsonPath('data.published_count', 1);
    }

    public function test_student_attempt_includes_authorized_private_question_image_url(): void
    {
        $student = $this->makeUser('student', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $evaluation = $this->createEvaluation($this->mappingId, 'draft');
        $teacher = User::query()->findOrFail(DB::table('evaluations')->where('id', $evaluation)->value('created_by'));
        $this->assign($teacher, $this->classId, 'teacher');
        $question = $this->createEvaluationQuestion($evaluation, 'short_answer');

        $attachment = $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/evaluations/'.$evaluation.'/questions/'.$question.'/attachments', [
                'file' => UploadedFile::fake()->image('diagram.png', 12, 12),
                'alt_text' => 'Ilustrasi pembelajaran sintetis',
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($teacher, 'sanctum')
            ->postJson('/api/teacher/evaluations/'.$evaluation.'/publish')
            ->assertOk();

        $attempt = $this->actingAs($student, 'sanctum')
            ->postJson('/api/student/evaluations/'.$evaluation.'/attempt')
            ->assertOk()
            ->assertJsonPath('data.attempt.questions.0.attachments.0.alt_text', 'Ilustrasi pembelajaran sintetis')
            ->json('data.attempt');

        $this->assertSame(
            route('api.student.evaluations.attachments.show', [$evaluation, $question, $attachment['id']]),
            $attempt['questions'][0]['attachments'][0]['url'],
        );

        $this->actingAs($student, 'sanctum')
            ->get($attempt['questions'][0]['attachments'][0]['url'])
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/evaluations/'.$evaluation.'/attempt')
            ->assertOk()
            ->assertJsonPath('data.attempt.questions.0.attachments.0.url', $attempt['questions'][0]['attachments'][0]['url']);
    }

    public function test_student_evaluation_routes_enforce_role_ownership_and_required_answers(): void
    {
        $student = $this->makeUser('student', $this->schoolId);
        $otherStudent = $this->makeUser('student', $this->schoolId);
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($student, $this->classId, 'student');
        $this->assign($otherStudent, $this->classId, 'student');
        $evaluation = $this->createEvaluation($this->mappingId, 'published');
        $question = $this->createEvaluationQuestion($evaluation, 'short_answer');
        $this->getJson('/api/student/evaluations')->assertUnauthorized();
        $attempt = $this->actingAs($student, 'sanctum')->postJson('/api/student/evaluations/'.$evaluation.'/attempt')->json('data.attempt');

        $this->actingAs($teacher, 'sanctum')->getJson('/api/student/evaluations')->assertForbidden();
        $this->actingAs($otherStudent, 'sanctum')
            ->putJson('/api/student/evaluations/'.$evaluation.'/attempts/'.$attempt['id'].'/answers/'.$question, ['answer_text' => 'Tidak boleh'])
            ->assertNotFound();
        $this->actingAs($student, 'sanctum')
            ->postJson('/api/student/evaluations/'.$evaluation.'/attempts/'.$attempt['id'].'/submit')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('answers');

        $this->assertDatabaseMissing('evaluation_answers', ['attempt_id' => $attempt['id']]);
    }

    public function test_student_evaluation_web_pages_are_role_protected_and_include_navigation(): void
    {
        $this->withoutVite();

        $student = $this->makeUser('student', $this->schoolId);
        $teacher = $this->makeUser('teacher', $this->schoolId);
        $this->assign($teacher, $this->classId, 'teacher');
        $evaluation = $this->createEvaluation($this->mappingId, 'published');

        $this->get('/evaluasi')->assertRedirect('/login');
        $this->actingAs($student)->get(route('student.evaluations'))
            ->assertOk()
            ->assertSee('Tugas &amp; Evaluasi', false)
            ->assertSee('data-detail-base="'.url('/evaluasi').'"', false)
            ->assertSee('student-evaluations');
        $this->actingAs($student)->get(route('student.evaluations.detail', 27))->assertOk();
        $this->actingAs($student)->get(route('student.evaluations.attempt', 27))->assertOk();
        $this->actingAs($student)->get(route('student.evaluations.result', 27))->assertOk()->assertSee('data-mode="result"', false);
        $this->actingAs($teacher)->get(route('student.evaluations'))->assertForbidden();
        $this->actingAs($teacher)->get(route('teacher.evaluations.grading', $evaluation))->assertOk()->assertSee('evaluation-grading');
        $this->actingAs($student)->get(route('teacher.evaluations.grading', $evaluation))->assertForbidden();
    }

    private function createEvaluation(int $mappingId, string $status): int
    {
        return DB::table('evaluations')->insertGetId([
            'school_id' => $this->schoolId,
            'class_subject_id' => $mappingId,
            'created_by' => $this->makeUser('teacher', $this->schoolId)->id,
            'title' => 'Evaluasi uji '.Str::uuid(),
            'instructions' => 'Baca soal dengan teliti.',
            'status' => $status,
            'opens_at' => now()->subHour(),
            'closes_at' => now()->addHour(),
            'published_at' => $status === 'published' ? now() : null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createEvaluationQuestion(int $evaluationId, string $type, int $position = 1): int
    {
        return DB::table('evaluation_questions')->insertGetId([
            'evaluation_id' => $evaluationId,
            'school_id' => $this->schoolId,
            'position' => $position,
            'type' => $type,
            'prompt' => 'Pertanyaan uji?',
            'max_points' => '1.00',
            'is_required' => true,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function createEvaluationOption(int $evaluationId, int $questionId, string $label, bool $correct): int
    {
        $position = (int) DB::table('evaluation_question_options')->where('question_id', $questionId)->max('position') + 1;

        return DB::table('evaluation_question_options')->insertGetId([
            'question_id' => $questionId,
            'evaluation_id' => $evaluationId,
            'school_id' => $this->schoolId,
            'position' => $position,
            'label' => $label,
            'is_correct' => $correct,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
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
        $this->useIsolatedLocalStorage();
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
        $this->useIsolatedLocalStorage();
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
        $this->useIsolatedLocalStorage();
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
        $this->useIsolatedLocalStorage();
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
        $this->useIsolatedLocalStorage();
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
        $this->useIsolatedLocalStorage();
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
        $this->useIsolatedLocalStorage();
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
            $table->unique(['id', 'school_id']);
        });
        Schema::create('accessibility_preferences', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->string('font_size', 16)->default('default');
            $table->string('font_family', 16)->default('poppins');
            $table->string('contrast_mode', 16)->default('standard');
            $table->string('line_spacing', 16)->default('normal');
            $table->string('paragraph_spacing', 16)->default('normal');
            $table->string('preferred_material_format', 16)->default('automatic');
            $table->decimal('audio_playback_speed', 3, 2)->default(1.00);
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
            $table->unique(['id', 'school_id']);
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
        Schema::create('learning_material_revisions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('learning_material_id');
            $table->unsignedInteger('revision')->default(1);
            $table->longText('source_body');
            $table->char('source_hash', 64);
            $table->longText('simplified_body')->nullable();
            $table->string('review_status', 24)->default('draft');
            $table->unsignedBigInteger('generated_by')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['learning_material_id', 'revision']);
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

    private function createEvaluationTables(): void
    {
        $migration = require database_path('migrations/2026_12_06_090000_create_evaluation_tables.php');
        $migration->up();
    }

    private function dropTestTables(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'evaluation_answers', 'evaluation_attempts', 'evaluation_question_attachments',
            'evaluation_question_options', 'evaluation_questions', 'evaluations',
            'learning_material_revisions', 'learning_material_attachments', 'learning_materials', 'class_subjects', 'subjects',
            'admin_emergency_content_states',
            'class_members', 'classes', 'academic_years', 'user_roles', 'roles',
            'accessibility_preferences', 'users',
            'schools', 'personal_access_tokens',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }

    private function assertSafeTestDatabase(): void
    {
        if (
            config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:'
            || filled(config('database.connections.sqlite.url'))
        ) {
            throw new \RuntimeException('Refusing test table changes unless the default database is SQLite in-memory.');
        }

        $connection = DB::connection();
        if ($connection->getDriverName() !== 'sqlite') {
            throw new \RuntimeException('Refusing test table changes because the active connection is not SQLite.');
        }

        $mainDatabase = collect($connection->select('PRAGMA database_list'))
            ->firstWhere('name', 'main');

        if (! $mainDatabase || $mainDatabase->file !== '') {
            throw new \RuntimeException('Refusing test table changes because SQLite is not using an in-memory database.');
        }
    }

    private function useIsolatedLocalStorage(): void
    {
        $root = sys_get_temp_dir().DIRECTORY_SEPARATOR.'akseskelas-learning-materials-api-'.Str::uuid();
        $diskConfig = config('filesystems.disks.local');
        $diskConfig['root'] = $root;

        Storage::set('local', Storage::build($diskConfig));
        $this->testStorageRoots[] = $root;
    }
}
