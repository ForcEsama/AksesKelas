<?php

namespace Tests\Feature;

use App\Models\AdminMfaFactor;
use App\Models\Role;
use App\Models\User;
use App\Services\AdminAuditLogger;
use App\Services\AdminMfaService;
use App\Services\AdminStepUpService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;
use PragmaRX\Google2FA\Google2FA;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Tests\TestCase;

class AdminMfaAuthenticationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->createBaseSchema();

        $migration = require database_path('migrations/2026_12_11_090000_create_admin_security_tables.php');
        $migration->up();
    }

    protected function tearDown(): void
    {
        foreach ([
            'admin_emergency_notifications', 'admin_emergency_content_states', 'admin_audit_events', 'sessions',
            'admin_step_up_grants', 'admin_verified_credentials', 'admin_auth_challenges',
            'admin_mfa_recovery_codes', 'admin_mfa_factors', 'personal_access_tokens',
            'user_roles', 'roles', 'class_members', 'classes', 'academic_years', 'schools', 'users',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        parent::tearDown();
    }

    public function test_admin_api_login_requires_enrollment_before_issuing_token(): void
    {
        $admin = $this->admin();

        $challengeResponse = $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'admin-test-password',
            'device_name' => 'Admin Android',
        ])->assertAccepted()
            ->assertJsonPath('purpose', 'enroll');

        $challengeId = $challengeResponse->json('challenge_id');
        $this->assertIsString($challengeId);
        $this->assertSame(0, PersonalAccessToken::query()->count());

        $enrollment = $this->postJson('/api/login/mfa/enrollment', [
            'challenge_id' => $challengeId,
        ])->assertOk()->assertHeader('Cache-Control', 'no-store, private');

        $secret = $enrollment->json('data.secret');
        $this->assertIsString($secret);

        $code = app(Google2FA::class)->getCurrentOtp($secret);
        $verified = $this->postJson('/api/login/mfa/verify', [
            'challenge_id' => $challengeId,
            'code' => $code,
        ])->assertOk()->assertHeader('Cache-Control', 'no-store, private');

        $token = $verified->json('data.token');
        $this->assertIsString($token);
        $this->assertCount(10, $verified->json('data.recovery_codes'));
        $this->assertSame(1, PersonalAccessToken::query()->count());

        $this->postJson('/api/login/mfa/verify', [
            'challenge_id' => $challengeId,
            'code' => $code,
        ])->assertUnauthorized();
        $this->assertSame(1, PersonalAccessToken::query()->count());

        $this->withToken($token)->getJson('/api/admin/schools')->assertOk();
    }

    public function test_admin_api_access_denies_credentials_without_verified_mfa_binding(): void
    {
        $admin = $this->admin();
        $token = $admin->createToken('unverified')->plainTextToken;

        $this->withToken($token)
            ->getJson('/api/admin/schools')
            ->assertForbidden();
    }

    public function test_admin_login_fails_closed_when_security_schema_is_missing(): void
    {
        $admin = $this->admin();
        Schema::dropIfExists('admin_emergency_notifications');
        Schema::dropIfExists('admin_emergency_content_states');
        Schema::dropIfExists('admin_audit_events');
        Schema::dropIfExists('admin_step_up_grants');
        Schema::dropIfExists('admin_verified_credentials');
        Schema::dropIfExists('admin_auth_challenges');
        Schema::dropIfExists('admin_mfa_recovery_codes');
        Schema::dropIfExists('admin_mfa_factors');

        $this->postJson('/api/login', [
            'email' => $admin->email,
            'password' => 'admin-test-password',
            'device_name' => 'Admin Android',
        ])->assertStatus(503)->assertJsonPath('code', 'admin_security_unavailable');

        $this->assertSame(0, PersonalAccessToken::query()->count());

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'admin-test-password',
        ])->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertSame(0, PersonalAccessToken::query()->count());
    }

    public function test_admin_mfa_middleware_returns_controlled_unavailable_without_security_tables(): void
    {
        $admin = $this->admin();
        $token = $admin->createToken('unverified')->plainTextToken;
        Schema::dropIfExists('admin_emergency_notifications');
        Schema::dropIfExists('admin_emergency_content_states');
        Schema::dropIfExists('admin_audit_events');
        Schema::dropIfExists('admin_step_up_grants');
        Schema::dropIfExists('admin_verified_credentials');
        Schema::dropIfExists('admin_auth_challenges');
        Schema::dropIfExists('admin_mfa_recovery_codes');
        Schema::dropIfExists('admin_mfa_factors');

        $this->withToken($token)->getJson('/api/admin/security/overview')
            ->assertStatus(503)
            ->assertJsonPath('code', 'admin_security_unavailable');
    }

    public function test_website_admin_password_login_enters_restricted_mfa_flow(): void
    {
        $admin = $this->admin();

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'admin-test-password',
        ])->assertRedirect(route('admin.mfa.show'));

        $this->assertGuest();
        $this->assertIsString(session('admin_mfa_challenge'));
        $this->get('/admin')->assertRedirect(route('login'));

        $this->get(route('admin.mfa.show'))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Pindai QR ini dengan aplikasi authenticator.');
    }

    public function test_audit_log_discards_free_text_reason_and_unapproved_metadata(): void
    {
        $event = app(AdminAuditLogger::class)->record(
            null,
            'admin.test.event',
            'success',
            reason: 'Free text is not a reason code',
            metadata: ['reason_code' => 'SAFE_CODE', 'recovery_code' => 'not-allowlisted'],
        );

        $this->assertNull($event->reason);
        $this->assertSame(['reason_code' => 'SAFE_CODE'], $event->metadata);
    }

    public function test_step_up_grant_is_bound_to_credential_action_and_consumed_once(): void
    {
        $admin = $this->admin();
        $issuedToken = $admin->createToken('Admin Android');
        $token = $issuedToken->accessToken;
        $secret = app(Google2FA::class)->generateSecretKey();
        AdminMfaFactor::query()->create([
            'user_id' => $admin->id,
            'secret_encrypted' => Crypt::encryptString($secret),
            'enabled_at' => now(),
        ]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $token->id);

        $response = $this->withToken($issuedToken->plainTextToken)->postJson('/api/admin/security/step-up', [
            'action' => 'user_access.deactivate',
            'target_type' => 'user',
            'target_id' => '19',
            'parameters' => ['reason_code' => 'POLICY_REVIEW'],
            'reason' => 'Review requested by school owner',
            'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $grant = $response->json('data');

        $service = app(AdminStepUpService::class);
        try {
            $service->consume($admin, 'api_token', (string) $token->id, $grant['grant'], 'user_access.activate', 'user', 19, ['reason_code' => 'POLICY_REVIEW']);
            $this->fail('A grant must not authorize a different action.');
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }

        $service->consume($admin, 'api_token', (string) $token->id, $grant['grant'], 'user_access.deactivate', 'user', 19, ['reason_code' => 'POLICY_REVIEW']);
        $this->assertSame(1, DB::table('admin_step_up_grants')->whereNotNull('consumed_at')->count());

        try {
            $service->consume($admin, 'api_token', (string) $token->id, $grant['grant'], 'user_access.deactivate', 'user', 19, ['reason_code' => 'POLICY_REVIEW']);
            $this->fail('A consumed grant must not be reusable.');
        } catch (HttpExceptionInterface $exception) {
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_academic_year_switch_requires_step_up_and_audits_atomic_transition(): void
    {
        $admin = $this->admin();
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Sekolah Uji', 'code' => 'TEST01', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $currentId = DB::table('academic_years')->insertGetId([
            'school_id' => $schoolId, 'name' => '2025/2026', 'is_current' => true, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $targetId = DB::table('academic_years')->insertGetId([
            'school_id' => $schoolId, 'name' => '2026/2027', 'is_current' => false, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('classes')->insert([
            ['academic_year_id' => $currentId], ['academic_year_id' => $targetId],
        ]);
        DB::table('class_members')->insert([
            ['academic_year_id' => $currentId], ['academic_year_id' => $targetId],
        ]);

        $issuedToken = $admin->createToken('Admin Android');
        $token = $issuedToken->accessToken;
        $secret = app(Google2FA::class)->generateSecretKey();
        AdminMfaFactor::query()->create([
            'user_id' => $admin->id,
            'secret_encrypted' => Crypt::encryptString($secret),
            'enabled_at' => now(),
        ]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $token->id);

        $client = $this->withToken($issuedToken->plainTextToken);
        $client->getJson("/api/admin/academic-years/{$targetId}/switch-preview")
            ->assertOk()
            ->assertJsonPath('data.current.id', $currentId)
            ->assertJsonPath('data.current.classes', 1)
            ->assertJsonPath('data.target.memberships', 1);

        config(['admin_security.allow_current_academic_year_switch' => true]);
        $client->patchJson("/api/admin/academic-years/{$targetId}", ['is_current' => true])->assertForbidden();
        $client->postJson('/api/admin/academic-years', [
            'school_id' => $schoolId, 'name' => '2027/2028', 'is_current' => true,
        ])->assertForbidden();

        $client->postJson("/api/admin/academic-years/{$targetId}/switch", [
            'reason_code' => 'NEW_ACADEMIC_PERIOD', 'confirmed' => true, 'step_up_grant' => str_repeat('x', 64),
        ])->assertForbidden();
        $this->assertTrue((bool) DB::table('academic_years')->where('id', $currentId)->value('is_current'));
        $this->assertFalse((bool) DB::table('academic_years')->where('id', $targetId)->value('is_current'));

        $parameters = ['confirmed' => true, 'reason_code' => 'NEW_ACADEMIC_PERIOD'];
        $grant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'academic_year.switch',
            'target_type' => 'academic_year',
            'target_id' => (string) $targetId,
            'parameters' => $parameters,
            'reason' => 'NEW_ACADEMIC_PERIOD',
            'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertOk()->json('data.grant');

        $client->postJson("/api/admin/academic-years/{$targetId}/switch", [
            ...$parameters, 'step_up_grant' => $grant,
        ])->assertOk()->assertJsonPath('data.id', $targetId)->assertJsonPath('data.is_current', true);

        $this->assertFalse((bool) DB::table('academic_years')->where('id', $currentId)->value('is_current'));
        $this->assertSame(1, DB::table('academic_years')->where('school_id', $schoolId)->where('is_current', true)->count());
        $this->assertSame(1, DB::table('admin_audit_events')->where('action', 'admin.academic_year.switched')->where('target_id', (string) $targetId)->where('outcome', 'success')->count());
        $client->postJson("/api/admin/academic-years/{$targetId}/switch", [
            ...$parameters, 'step_up_grant' => $grant,
        ])->assertForbidden();
    }

    public function test_student_deactivation_uses_single_use_step_up_and_revokes_access_atomically(): void
    {
        config(['session.driver' => 'database', 'session.table' => 'sessions', 'session.connection' => null]);
        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
        $admin = $this->admin();
        $studentRole = Role::query()->create(['name' => 'Siswa', 'slug' => 'student']);
        $student = User::factory()->create(['is_active' => true]);
        $student->userRoles()->create(['role_id' => $studentRole->id]);
        $studentToken = $student->createToken('Siswa Android')->accessToken;
        DB::table('sessions')->insert([
            'id' => 'student-session', 'user_id' => $student->id, 'payload' => '', 'last_activity' => now()->timestamp,
        ]);

        $issuedToken = $admin->createToken('Admin Android');
        $secret = app(Google2FA::class)->generateSecretKey();
        AdminMfaFactor::query()->create([
            'user_id' => $admin->id,
            'secret_encrypted' => Crypt::encryptString($secret),
            'enabled_at' => now(),
        ]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $issuedToken->accessToken->id);
        $client = $this->withToken($issuedToken->plainTextToken);
        $parameters = ['confirmed' => true, 'reason_code' => 'POLICY_REVIEW'];

        $client->patchJson("/api/admin/students/{$student->id}/deactivate", [
            ...$parameters, 'step_up_grant' => str_repeat('x', 64),
        ])->assertForbidden();
        $this->assertTrue((bool) $student->fresh()->is_active);
        $this->assertSame(1, DB::table('sessions')->where('user_id', $student->id)->count());
        $this->assertSame(1, $student->tokens()->count());

        $grant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'user_access.deactivate',
            'target_type' => 'user',
            'target_id' => (string) $student->id,
            'parameters' => $parameters,
            'reason' => 'POLICY_REVIEW',
            'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertOk()->json('data.grant');

        $client->patchJson("/api/admin/students/{$student->id}/deactivate", [
            ...$parameters, 'step_up_grant' => $grant,
        ])->assertOk()->assertJsonPath('data.is_active', false);

        $this->assertSame(0, $student->tokens()->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $student->id)->count());
        $this->assertSame(1, DB::table('admin_audit_events')->where('action', 'user_access.deactivate')->where('target_id', (string) $student->id)->where('outcome', 'success')->count());
        $client->patchJson("/api/admin/students/{$student->id}/deactivate", [
            ...$parameters, 'step_up_grant' => $grant,
        ])->assertForbidden();
    }

    public function test_teacher_deactivation_uses_single_use_step_up_and_revokes_access_atomically(): void
    {
        config(['session.driver' => 'database', 'session.table' => 'sessions', 'session.connection' => null]);
        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
        $admin = $this->admin();
        $teacherRole = Role::query()->create(['name' => 'Guru', 'slug' => 'teacher']);
        $teacher = User::factory()->create(['is_active' => true]);
        $teacher->userRoles()->create(['role_id' => $teacherRole->id]);
        $teacher->createToken('Guru Android');
        DB::table('sessions')->insert([
            'id' => 'teacher-session', 'user_id' => $teacher->id, 'payload' => '', 'last_activity' => now()->timestamp,
        ]);

        $issuedToken = $admin->createToken('Admin Android');
        $secret = app(Google2FA::class)->generateSecretKey();
        AdminMfaFactor::query()->create([
            'user_id' => $admin->id,
            'secret_encrypted' => Crypt::encryptString($secret),
            'enabled_at' => now(),
        ]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $issuedToken->accessToken->id);
        $client = $this->withToken($issuedToken->plainTextToken);
        $parameters = ['confirmed' => true, 'reason_code' => 'POLICY_REVIEW'];

        $client->patchJson("/api/admin/teachers/{$teacher->id}/deactivate", [
            ...$parameters, 'step_up_grant' => str_repeat('x', 64),
        ])->assertForbidden();
        $this->assertTrue((bool) $teacher->fresh()->is_active);
        $this->assertSame(1, $teacher->tokens()->count());
        $this->assertSame(1, DB::table('sessions')->where('user_id', $teacher->id)->count());

        $grant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'user_access.deactivate',
            'target_type' => 'user',
            'target_id' => (string) $teacher->id,
            'parameters' => $parameters,
            'reason' => 'POLICY_REVIEW',
            'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertOk()->json('data.grant');

        $client->patchJson("/api/admin/teachers/{$teacher->id}/deactivate", [
            ...$parameters, 'step_up_grant' => $grant,
        ])->assertOk()->assertJsonPath('data.is_active', false);
        $this->assertSame(0, $teacher->tokens()->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $teacher->id)->count());
        $this->assertSame(1, DB::table('admin_audit_events')->where('action', 'user_access.deactivate')->where('target_id', (string) $teacher->id)->where('outcome', 'success')->count());
    }

    private function admin(): User
    {
        $role = Role::query()->create(['name' => 'Administrator', 'slug' => 'admin']);
        $admin = User::factory()->create([
            'password' => Hash::make('admin-test-password'),
            'is_active' => true,
        ]);
        $admin->userRoles()->create(['role_id' => $role->id]);

        return $admin;
    }

    private function createBaseSchema(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->string('remember_token')->nullable();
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
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->restrictOnDelete();
            $table->timestamps();
        });
        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('name');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('academic_year_id');
        });
        Schema::create('class_members', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('academic_year_id');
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
}
