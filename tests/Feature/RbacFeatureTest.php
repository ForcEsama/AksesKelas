<?php

namespace Tests\Feature;

use App\Exceptions\RoleAssignmentConflict;
use App\Models\Role;
use App\Models\User;
use App\Models\UserRoleHistory;
use App\Services\RoleAssignmentService;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use LogicException;
use Tests\TestCase;

class RbacFeatureTest extends TestCase
{
    private string $password;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        config([
            'session.driver' => 'database',
            'session.connection' => 'sqlite',
            'session.table' => 'sessions',
        ]);
        app('session')->forgetDrivers();

        $this->createTables();
        foreach (Role::VALID_SLUGS as $slug) {
            Role::query()->create(['name' => ucfirst($slug), 'slug' => $slug]);
        }
        $this->password = Str::random(48);
    }

    protected function tearDown(): void
    {
        foreach ([
            'class_members', 'sessions', 'personal_access_tokens', 'user_role_histories',
            'user_roles', 'roles', 'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_api_login_accepts_a_single_valid_role_and_rejects_an_account_without_role(): void
    {
        $student = $this->makeUser('student');
        $this->postJson('/api/login', $this->loginPayload($student))
            ->assertOk()
            ->assertJsonPath('user.roles.0.slug', 'student')
            ->assertJsonPath('token_type', 'Bearer');

        $unassigned = $this->makeUser(null);
        $this->postJson('/api/login', $this->loginPayload($unassigned))
            ->assertForbidden()
            ->assertJsonMissingPath('token');
    }

    public function test_api_login_rejects_multiple_and_unknown_roles_without_issuing_tokens(): void
    {
        $multiRole = $this->makeUser('student');
        $multiRole->userRoles()->create(['role_id' => Role::where('slug', 'teacher')->value('id')]);

        $this->postJson('/api/login', $this->loginPayload($multiRole))
            ->assertForbidden()
            ->assertJsonMissingPath('token');

        $unknownRole = $this->makeUser(null);
        $role = Role::query()->create(['name' => 'Guest', 'slug' => 'guest']);
        $unknownRole->userRoles()->create(['role_id' => $role->id]);

        $this->postJson('/api/login', $this->loginPayload($unknownRole))
            ->assertForbidden()
            ->assertJsonMissingPath('token');

        $this->assertSame(0, DB::table('personal_access_tokens')->count());
    }

    public function test_api_login_rejects_inactive_accounts(): void
    {
        $inactive = $this->makeUser('student', false);

        $this->postJson('/api/login', $this->loginPayload($inactive))
            ->assertForbidden()
            ->assertJsonMissingPath('token');
    }

    public function test_website_login_uses_the_same_single_valid_role_rule(): void
    {
        $student = $this->makeUser('student');
        $this->post('/login', [
            'email' => $student->email,
            'password' => $this->password,
        ])->assertRedirect('/auth/success');
        $this->get('/auth/success')->assertRedirect('/dashboard');
        $this->post('/logout')->assertRedirect('/login');

        Auth::forgetGuards();
        $multiRole = $this->makeUser('student');
        $multiRole->userRoles()->create(['role_id' => Role::where('slug', 'teacher')->value('id')]);
        $this->post('/login', [
            'email' => $multiRole->email,
            'password' => $this->password,
        ])->assertSessionHasErrors('credentials');
        $this->assertGuest('web');

        Auth::forgetGuards();
        $unknownRole = $this->makeUser(null);
        $unknown = Role::query()->create(['name' => 'Guest', 'slug' => 'guest']);
        $unknownRole->userRoles()->create(['role_id' => $unknown->id]);
        $this->post('/login', [
            'email' => $unknownRole->email,
            'password' => $this->password,
        ])->assertSessionHasErrors('credentials');
        $this->assertGuest('web');

        Auth::forgetGuards();
        $inactive = $this->makeUser('student', false);
        $this->post('/login', [
            'email' => $inactive->email,
            'password' => $this->password,
        ])->assertSessionHasErrors('credentials');
        $this->assertGuest('web');
    }

    public function test_website_login_rejects_an_incorrect_password(): void
    {
        $student = $this->makeUser('student');

        $this->post('/login', [
            'email' => $student->email,
            'password' => Str::random(48),
        ])->assertSessionHasErrors('credentials');

        $this->assertGuest('web');
    }

    public function test_website_login_persists_a_remember_token_when_requested(): void
    {
        $student = $this->makeUser('student');

        $this->post('/login', [
            'email' => $student->email,
            'password' => $this->password,
            'remember' => '1',
        ])->assertRedirect('/auth/success');

        $this->assertNotNull($student->fresh()->getRememberToken());
    }

    public function test_role_middleware_allows_only_the_single_matching_role(): void
    {
        foreach (Role::VALID_SLUGS as $requiredRole) {
            $this->app['router']
                ->get('/api/test-role/'.$requiredRole, fn () => response()->json(['message' => 'ok']))
                ->middleware(['auth:sanctum', 'active', 'role:'.$requiredRole]);
        }

        foreach (Role::VALID_SLUGS as $role) {
            $user = $this->makeUser($role);
            foreach (Role::VALID_SLUGS as $requiredRole) {
                Auth::forgetGuards();
                $expectedStatus = $role === $requiredRole ? 200 : 403;
                $this->actingAs($user, 'sanctum')
                    ->getJson('/api/test-role/'.$requiredRole)
                    ->assertStatus($expectedStatus);
            }
        }

        $multiRole = $this->makeUser('student');
        $multiRole->userRoles()->create(['role_id' => Role::where('slug', 'teacher')->value('id')]);
        Auth::forgetGuards();
        $this->actingAs($multiRole, 'sanctum')
            ->getJson('/api/test-role/student')
            ->assertForbidden();
    }

    public function test_role_change_records_history_and_revokes_tokens_and_database_sessions(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');
        $student->createToken('test-device');
        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $student->id,
            'payload' => 'session-data',
            'last_activity' => now()->timestamp,
        ]);

        Auth::forgetGuards();
        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/users/'.$student->id.'/role', [
                'role' => 'teacher',
                'reason' => 'Perubahan penugasan akun',
            ])
            ->assertOk()
            ->assertJsonPath('data.role', 'teacher')
            ->assertJsonPath('data.sessions_revoked', true);

        $student->refresh();
        $this->assertSame('teacher', $student->activeRole()?->slug);
        $history = UserRoleHistory::query()->where('user_id', $student->id)->sole();
        $this->assertSame('student', $history->oldRole->slug);
        $this->assertSame('teacher', $history->newRole->slug);
        $this->assertSame($admin->id, $history->changed_by);
        $this->assertSame(0, $student->tokens()->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $student->id)->count());
    }

    public function test_role_change_rejects_a_second_global_admin_without_mutation(): void
    {
        $admin = $this->makeUser('admin');
        $teacher = $this->makeUser('teacher');
        $historyCount = UserRoleHistory::query()->count();

        Auth::forgetGuards();
        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/users/'.$teacher->id.'/role', [
                'role' => 'admin',
                'reason' => 'Perubahan kebutuhan akses',
            ])
            ->assertStatus(409);

        $this->assertSame('teacher', $teacher->fresh()->activeRole()?->slug);
        $this->assertSame($historyCount, UserRoleHistory::query()->count());
    }

    public function test_role_change_requires_active_memberships_to_be_ended_first(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');
        DB::table('class_members')->insert([
            'user_id' => $student->id,
            'is_active' => true,
        ]);

        Auth::forgetGuards();
        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/users/'.$student->id.'/role', [
                'role' => 'teacher',
                'reason' => 'Perubahan kebutuhan akses',
            ])
            ->assertStatus(409);

        $this->assertSame('student', $student->fresh()->activeRole()?->slug);
        $this->assertSame(0, UserRoleHistory::query()->where('user_id', $student->id)->count());
    }

    public function test_role_history_model_is_append_only(): void
    {
        $student = $this->makeUser('student');
        $history = UserRoleHistory::query()->create([
            'user_id' => $student->id,
            'new_role_id' => Role::where('slug', 'student')->value('id'),
            'changed_at' => now(),
            'reason' => 'snapshot_initial_backfill',
            'created_at' => now(),
        ]);

        try {
            $history->update(['reason' => 'changed']);
            $this->fail('Updating role history should be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Role history is append-only.', $exception->getMessage());
        }

        try {
            $history->delete();
            $this->fail('Deleting role history should be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Role history is append-only.', $exception->getMessage());
        }

        $this->assertDatabaseHas('user_role_histories', ['id' => $history->id]);
    }

    public function test_change_role_rolls_back_assignment_history_token_and_session_on_failure(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');
        $student->createToken('test-device');
        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $student->id,
            'payload' => 'session-data',
            'last_activity' => now()->timestamp,
        ]);
        DB::statement("CREATE TRIGGER fail_role_history BEFORE INSERT ON user_role_histories BEGIN SELECT RAISE(ABORT, 'test transaction failure'); END");

        try {
            try {
                app(RoleAssignmentService::class)->change(
                    $student,
                    'teacher',
                    $admin,
                    'Uji transaksi',
                );
                $this->fail('The forced history failure should abort the role change.');
            } catch (RoleAssignmentConflict|QueryException $exception) {
                $this->assertNotSame('teacher', $student->fresh()->activeRole()?->slug);
            }
        } finally {
            DB::statement('DROP TRIGGER IF EXISTS fail_role_history');
        }

        $this->assertSame('student', $student->fresh()->activeRole()?->slug);
        $this->assertSame(0, UserRoleHistory::query()->where('user_id', $student->id)->count());
        $this->assertSame(1, $student->tokens()->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $student->id)->count());
    }

    public function test_old_database_website_session_cannot_be_restored_after_role_change(): void
    {
        $admin = $this->makeUser('admin');
        $student = $this->makeUser('student');

        $loginResponse = $this->post('/login', [
            'email' => $student->email,
            'password' => $this->password,
        ]);
        $loginResponse->assertRedirect('/auth/success');
        $sessionHandler = app('session')->driver()->getHandler();
        $sessionId = app('session')->driver()->getId();
        $this->assertDatabaseHas('sessions', [
            'id' => $sessionId,
            'user_id' => $student->id,
        ]);

        app(RoleAssignmentService::class)->change(
            $student,
            'teacher',
            $admin,
            'Perubahan role untuk pengujian',
        );
        $this->assertDatabaseMissing('sessions', ['user_id' => $student->id]);
        $this->assertSame('', $sessionHandler->read($sessionId));
    }

    private function makeUser(?string $role, bool $active = true): User
    {
        $user = User::query()->create([
            'name' => 'RBAC Test User',
            'email' => Str::uuid().'@example.test',
            'password' => Hash::make($this->password),
            'is_active' => $active,
        ]);

        if ($role !== null) {
            $user->userRoles()->create(['role_id' => Role::where('slug', $role)->value('id')]);
        }

        return $user;
    }

    private function loginPayload(User $user): array
    {
        return [
            'email' => $user->email,
            'password' => $this->password,
            'device_name' => 'rbac-test',
        ];
    }

    private function createTables(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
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
            $table->text('description')->nullable();
            $table->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->timestamps();
            $table->unique(['user_id', 'role_id']);
        });
        Schema::create('user_role_histories', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('old_role_id')->nullable();
            $table->unsignedBigInteger('new_role_id');
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamp('changed_at');
            $table->string('reason');
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
        Schema::create('class_members', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('class_id')->nullable();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->string('member_role', 20)->nullable();
            $table->string('academic_year', 20)->nullable();
            $table->unsignedBigInteger('academic_year_id')->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
        });
        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('name')->nullable();
            $table->string('academic_year', 20)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }
}
