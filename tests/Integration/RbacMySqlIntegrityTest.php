<?php

namespace Tests\Integration;

use App\Models\AcademicYear;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\Role;
use App\Models\School;
use App\Models\User;
use App\Models\UserRoleHistory;
use App\Services\RoleAssignmentService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class RbacMySqlIntegrityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('mysql', config('database.default'));
        $identity = DB::selectOne('SELECT DATABASE() AS db, VERSION() AS version');
        $this->assertSame('akseskelas_migration_test', $identity->db);
        $this->assertStringStartsWith('8.4.3', $identity->version);
        $this->assertTrue(
            DB::table('migrations')->whereIn('migration', [
                '2026_11_30_100000_create_user_role_histories_and_enforce_single_role',
                '2026_11_30_100100_enforce_school_relationship_integrity',
            ])->count() === 2
        );

        config([
            'session.driver' => 'database',
            'session.connection' => 'mysql',
            'session.table' => 'sessions',
        ]);
        app('session')->forgetDrivers();

        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        if (DB::connection()->transactionLevel() > 0) {
            DB::rollBack();
        }

        parent::tearDown();
    }

    public function test_migration_backfills_role_snapshot_without_losing_assignments(): void
    {
        $this->assertSame(3, DB::table('users')->count());
        $this->assertSame(3, DB::table('user_roles')->count());
        $this->assertSame(3, UserRoleHistory::query()
            ->where('reason', 'snapshot_initial_backfill')
            ->count());
        $this->assertSame(0, DB::table('user_role_histories')
            ->whereNotNull('changed_by')
            ->where('reason', 'snapshot_initial_backfill')
            ->count());
    }

    public function test_user_role_unique_valid_slug_check_admin_guard_and_foreign_keys_are_enforced(): void
    {
        $student = $this->makeUser('student');
        $teacherId = Role::where('slug', 'teacher')->value('id');

        $this->assertConstraintViolation(fn () => DB::table('user_roles')->insert([
            'user_id' => $student->id,
            'role_id' => $teacherId,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $this->assertConstraintViolation(fn () => DB::table('roles')->insert([
            'name' => 'Guest',
            'slug' => 'guest',
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $this->assertConstraintViolation(fn () => DB::table('user_roles')->insert([
            'user_id' => 999999999,
            'role_id' => $teacherId,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $this->assertConstraintViolation(fn () => DB::table('user_roles')->insert([
            'user_id' => $student->id,
            'role_id' => 999999999,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $admin = $this->makeUser('teacher');
        $this->assertConstraintViolation(fn () => $admin->userRoles()->update([
            'role_id' => Role::where('slug', 'admin')->value('id'),
        ]));
    }

    public function test_composite_school_and_academic_year_foreign_keys_reject_mismatches(): void
    {
        [$schoolA, $yearA, $classA] = $this->makeClassScope('A');
        [$schoolB, $yearB, $classB] = $this->makeClassScope('B');
        $studentA = $this->makeUser('student', $schoolA->id);
        $studentB = $this->makeUser('student', $schoolB->id);

        $this->assertConstraintViolation(fn () => DB::table('classes')->insert([
            'school_id' => $schoolA->id,
            'name' => 'Mismatch year class',
            'grade_level' => 'VII',
            'academic_year' => $yearB->name,
            'academic_year_id' => $yearB->id,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]));

        $this->assertConstraintViolation(fn () => $this->insertMembership(
            $classA,
            $schoolA->id,
            $studentB,
            $yearA,
        ));

        $membershipId = $this->insertMembership($classA, $schoolA->id, $studentA, $yearA);
        $this->assertSame(1, ClassMember::query()->whereKey($membershipId)->count());

        $this->assertConstraintViolation(fn () => DB::table('classes')
            ->where('id', $classA->id)
            ->delete());
        $this->assertConstraintViolation(fn () => DB::table('users')
            ->where('id', $studentA->id)
            ->update(['school_id' => $schoolB->id]));
    }

    public function test_role_change_is_atomic_and_revokes_mysql_tokens_and_sessions(): void
    {
        $admin = User::query()->whereHas('userRoles.role', fn ($query) => $query->where('slug', 'admin'))->firstOrFail();
        $school = DB::table('schools')->first();
        $student = $this->makeUser('student', $school?->id);
        $token = $student->createToken('mysql-integration');
        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $student->id,
            'payload' => 'test-only-session',
            'last_activity' => now()->timestamp,
        ]);

        $changed = app(RoleAssignmentService::class)->change(
            $student,
            'teacher',
            $admin,
            'MySQL integration test',
        );

        $this->assertTrue($changed);
        $this->assertSame('teacher', $student->fresh()->activeRole()?->slug);
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $token->accessToken->id]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $student->id]);
        $history = UserRoleHistory::query()->where('user_id', $student->id)->sole();
        $this->assertSame('student', $history->oldRole->slug);
        $this->assertSame('teacher', $history->newRole->slug);
        $this->assertSame($admin->id, $history->changed_by);
    }

    private function makeUser(string $roleSlug, ?int $schoolId = null): User
    {
        $user = User::query()->create([
            'school_id' => $schoolId,
            'name' => 'MySQL RBAC Integration',
            'email' => Str::uuid().'@example.test',
            'password' => Hash::make(Str::random(48)),
            'is_active' => true,
        ]);
        $user->userRoles()->create(['role_id' => Role::where('slug', $roleSlug)->value('id')]);

        return $user;
    }

    /** @return array{School, AcademicYear, ClassRoom} */
    private function makeClassScope(string $suffix): array
    {
        $school = School::query()->create([
            'name' => 'Integration School '.$suffix,
            'code' => 'INT'.Str::upper(Str::random(8)),
            'is_active' => true,
        ]);
        $year = AcademicYear::query()->create([
            'school_id' => $school->id,
            'name' => '2026/2027',
            'is_current' => true,
        ]);
        $class = ClassRoom::query()->create([
            'school_id' => $school->id,
            'name' => 'VII '.$suffix,
            'grade_level' => 'VII',
            'academic_year' => $year->name,
            'academic_year_id' => $year->id,
            'is_active' => true,
        ]);

        return [$school, $year, $class];
    }

    private function insertMembership(ClassRoom $class, int $schoolId, User $user, AcademicYear $year): int
    {
        return DB::table('class_members')->insertGetId([
            'class_id' => $class->id,
            'school_id' => $schoolId,
            'user_id' => $user->id,
            'member_role' => 'student',
            'academic_year' => $year->name,
            'academic_year_id' => $year->id,
            'is_active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function assertConstraintViolation(callable $operation): void
    {
        try {
            $operation();
            $this->fail('The database accepted a row that violates an RBAC integrity constraint.');
        } catch (QueryException) {
            $this->addToAssertionCount(1);
        }
    }
}
