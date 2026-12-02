<?php

namespace Tests\Integration;

use App\Models\ClassRoom;
use App\Models\Role;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class BackendApiMySqlIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('mysql', config('database.default'));
        $identity = DB::selectOne('SELECT DATABASE() AS db, VERSION() AS version, CURRENT_USER() AS db_user');
        $this->assertSame('akseskelas_migration_test', $identity->db);
        $this->assertStringStartsWith('8.4.3', $identity->version);
        $this->assertSame('root@localhost', $identity->db_user);
        $this->assertTrue(DB::table('migrations')->where('migration', '2026_11_30_140000_add_is_active_to_academic_years_table')->exists());

        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        if (DB::connection()->transactionLevel() > 0) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    public function test_admin_academic_and_subject_apis_use_existing_mysql_relationships(): void
    {
        $admin = $this->admin();
        $school = School::query()->firstOrFail();
        $class = ClassRoom::query()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->whereHas('academicYear', fn ($query) => $query->where('is_active', true))
            ->firstOrFail();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/academic-years?school_id='.$school->id)
            ->assertOk()
            ->assertJsonStructure(['message', 'data']);

        $year = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/academic-years', [
                'school_id' => $school->id,
                'name' => '2098/2099',
                'is_current' => false,
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/academic-years/'.$year, ['name' => '2099/2100'])
            ->assertOk()
            ->assertJsonPath('data.name', '2099/2100');

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/academic-years/'.$year.'/deactivate')
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/academic-years/'.$year.'/activate')
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $code = 'IT'.Str::upper(Str::random(8));
        $subject = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/subjects', [
                'school_id' => $school->id,
                'code' => $code,
                'name' => 'Integration Subject',
            ])
            ->assertCreated()
            ->json('data.id');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/subjects?school_id='.$school->id)
            ->assertOk()
            ->assertJsonStructure(['message', 'data']);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/subjects/'.$subject, ['name' => 'Integration Subject Updated'])
            ->assertOk();

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/classes/'.$class->id.'/subjects')
            ->assertOk();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/classes/'.$class->id.'/subjects', ['subject_id' => $subject])
            ->assertCreated();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/admin/classes/'.$class->id.'/subjects/'.$subject)
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/subjects/'.$subject.'/deactivate')
            ->assertOk()
            ->assertJsonPath('data.is_active', false);
    }

    public function test_api_login_keeps_legacy_fields_and_adds_the_standard_envelope(): void
    {
        $user = $this->makeUser('teacher', School::query()->firstOrFail()->id);
        $user->forceFill(['password' => Hash::make('Integration-Only-Test-Password')])->save();

        $response = $this->postJson('/api/login', [
            'email' => $user->email,
            'password' => 'Integration-Only-Test-Password',
            'device_name' => 'api-contract-test',
        ])->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.role', 'teacher')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('user.id', $user->id)
            ->assertJsonPath('token_type', 'Bearer');

        $this->assertNotEmpty($response->json('data.token'));
        $this->assertSame($response->json('token'), $response->json('data.token'));
        $this->assertTrue($user->tokens()->where('name', 'api-contract-test')->exists());
    }

    public function test_school_isolation_rejects_subject_mapping_from_another_school_on_mysql(): void
    {
        $admin = $this->admin();
        $school = School::query()->firstOrFail();
        $class = ClassRoom::query()
            ->where('school_id', $school->id)
            ->where('is_active', true)
            ->firstOrFail();
        $otherSchool = School::query()->create([
            'name' => 'Temporary Integration School',
            'code' => 'TMP'.Str::upper(Str::random(8)),
            'is_active' => true,
        ]);
        $subject = Subject::query()->create([
            'school_id' => $otherSchool->id,
            'code' => 'TEMP'.Str::upper(Str::random(6)),
            'name' => 'Temporary Subject',
            'is_active' => true,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/classes/'.$class->id.'/subjects', [
                'subject_id' => $subject->id,
            ])
            ->assertUnprocessable()
            ->assertJsonPath('data', null);
    }

    public function test_admin_and_teacher_dashboards_read_scoped_current_year_data(): void
    {
        $admin = $this->admin();
        $teacher = $this->makeUser('teacher', School::query()->firstOrFail()->id);
        $school = $teacher->school;
        $year = $school->currentAcademicYear;

        if (! $year?->is_active) {
            $this->markTestSkipped('No active current academic year is configured in the MySQL test database.');
        }

        $class = ClassRoom::query()
            ->where('school_id', $school->id)
            ->where('academic_year_id', $year->id)
            ->where('is_active', true)
            ->firstOrFail();
        DB::table('class_members')->insert([
            'class_id' => $class->id,
            'school_id' => $school->id,
            'user_id' => $teacher->id,
            'academic_year_id' => $year->id,
            'academic_year' => $year->name,
            'member_role' => 'teacher',
            'is_active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonStructure(['message', 'data' => ['schools', 'users', 'students', 'teachers', 'classes', 'academic_years']]);

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/dashboard')
            ->assertOk()
            ->assertJsonPath('data.academic_year.id', $year->id)
            ->assertJsonPath('data.classes_taught', 1);

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/classes')
            ->assertOk()
            ->assertJsonPath('data.0.id', $class->id);
    }

    private function admin(): User
    {
        return User::query()->whereHas('userRoles.role', fn ($query) => $query->where('slug', 'admin'))->firstOrFail();
    }

    private function makeUser(string $roleSlug, int $schoolId): User
    {
        $user = User::query()->create([
            'school_id' => $schoolId,
            'name' => 'Temporary API Integration',
            'email' => Str::uuid().'@example.test',
            'password' => Hash::make(Str::random(48)),
            'is_active' => true,
        ]);
        $user->userRoles()->create(['role_id' => Role::query()->where('slug', $roleSlug)->value('id')]);

        return $user;
    }
}
