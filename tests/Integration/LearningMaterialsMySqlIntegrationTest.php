<?php

namespace Tests\Integration;

use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class LearningMaterialsMySqlIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('mysql', config('database.default'));
        $identity = DB::selectOne('SELECT DATABASE() AS db, VERSION() AS version, CURRENT_USER() AS db_user');
        $this->assertSame('akseskelas_migration_test', $identity->db);
        $this->assertStringStartsWith('8.4.3', $identity->version);
        $this->assertSame('root@localhost', $identity->db_user);
        $this->assertTrue(DB::table('migrations')->where('migration', '2026_12_01_090000_create_learning_materials_tables')->exists());

        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        if (DB::connection()->transactionLevel() > 0) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    public function test_mysql_material_constraints_accept_consistent_rows_and_reject_cross_school_links(): void
    {
        $scope = DB::table('schools as s')
            ->join('academic_years as ay', 'ay.school_id', '=', 's.id')
            ->join('classes as c', 'c.school_id', '=', 's.id')
            ->where('ay.is_current', true)
            ->where('ay.is_active', true)
            ->whereColumn('c.academic_year_id', 'ay.id')
            ->where('c.is_active', true)
            ->select(['s.id as school_id', 'ay.id as year_id', 'c.id as class_id', 'ay.name as year_name'])
            ->first();

        $this->assertNotNull($scope, 'The test database needs one active class in a current school year.');

        $teacher = $this->makeTeacher((int) $scope->school_id);
        $otherSchoolId = DB::table('schools')->insertGetId([
            'name' => 'Temporary constraint test school',
            'code' => 'TMP'.Str::upper(Str::random(8)),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $otherTeacher = $this->makeTeacher($otherSchoolId);

        $membershipId = DB::table('class_members')->insertGetId([
            'class_id' => $scope->class_id,
            'school_id' => $scope->school_id,
            'user_id' => $teacher->id,
            'member_role' => 'teacher',
            'academic_year' => $scope->year_name,
            'academic_year_id' => $scope->year_id,
            'is_active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $subjectId = DB::table('subjects')->insertGetId([
            'school_id' => $scope->school_id,
            'code' => 'TST'.Str::upper(Str::random(6)),
            'name' => 'Temporary integration subject',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $mappingId = DB::table('class_subjects')->insertGetId([
            'school_id' => $scope->school_id,
            'class_id' => $scope->class_id,
            'subject_id' => $subjectId,
            'is_active' => true,
            'sort_order' => 0,
            'assigned_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $materialId = DB::table('learning_materials')->insertGetId([
            'school_id' => $scope->school_id,
            'class_subject_id' => $mappingId,
            'created_by' => $teacher->id,
            'title' => 'Temporary MySQL integration material',
            'content_type' => 'text',
            'body' => 'Temporary test content',
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $attachmentId = DB::table('learning_material_attachments')->insertGetId([
            'learning_material_id' => $materialId,
            'disk' => 'local',
            'file_path' => 'integration-test/private-random-file.pdf',
            'original_name' => 'test.pdf',
            'mime_type' => 'application/pdf',
            'file_size' => 128,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertTrue(DB::table('class_members')->where('id', $membershipId)->exists());
        $this->assertTrue(DB::table('learning_material_attachments')->where('id', $attachmentId)->exists());
        $this->assertConstraintViolation(fn () => DB::table('learning_materials')->insert([
            'school_id' => $otherSchoolId,
            'class_subject_id' => $mappingId,
            'created_by' => $otherTeacher->id,
            'title' => 'Rejected cross-school mapping',
            'content_type' => 'text',
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]));
        $this->assertConstraintViolation(fn () => DB::table('learning_materials')->insert([
            'school_id' => $scope->school_id,
            'class_subject_id' => $mappingId,
            'created_by' => $otherTeacher->id,
            'title' => 'Rejected cross-school author',
            'content_type' => 'text',
            'status' => 'draft',
            'created_at' => now(),
            'updated_at' => now(),
        ]));
        $this->assertConstraintViolation(fn () => DB::table('learning_materials')->where('id', $materialId)->delete());
    }

    private function makeTeacher(int $schoolId): User
    {
        $user = User::query()->create([
            'school_id' => $schoolId,
            'name' => 'Temporary integration teacher',
            'email' => Str::uuid().'@example.test',
            'password' => Str::random(48),
            'is_active' => true,
        ]);
        $roleId = DB::table('roles')->where('slug', 'teacher')->value('id');
        $this->assertNotNull($roleId, 'The test database must contain the teacher role.');
        $user->userRoles()->create(['role_id' => $roleId]);

        return $user;
    }

    private function assertConstraintViolation(callable $operation): void
    {
        try {
            $operation();
            $this->fail('MySQL accepted a row that violates a learning-material integrity constraint.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }
}
