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
use Laravel\Sanctum\Sanctum;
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
        $notificationMigration = require database_path('migrations/2026_12_11_100000_extend_admin_emergency_notifications.php');
        $notificationMigration->up();
    }

    protected function tearDown(): void
    {
        foreach ([
            'admin_emergency_notification_recipients', 'admin_emergency_notifications', 'admin_emergency_content_states', 'admin_audit_events', 'sessions',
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
        Schema::dropIfExists('admin_emergency_notification_recipients');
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
        Schema::dropIfExists('admin_emergency_notification_recipients');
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

    public function test_password_change_requires_step_up_and_revokes_all_access_credentials(): void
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
        $issued = $admin->createToken('Admin Android');
        DB::table('sessions')->insert(['id' => 'admin-session', 'user_id' => $admin->id, 'payload' => '', 'last_activity' => now()->timestamp]);
        $secret = app(Google2FA::class)->generateSecretKey();
        AdminMfaFactor::query()->create(['user_id' => $admin->id, 'secret_encrypted' => Crypt::encryptString($secret), 'enabled_at' => now()]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $issued->accessToken->id);
        $client = $this->withToken($issued->plainTextToken);
        $parameters = ['confirmed' => true, 'reason_code' => 'PASSWORD_ROTATION'];
        $grant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'admin.password.change', 'target_type' => 'user', 'target_id' => (string) $admin->id,
            'parameters' => $parameters, 'reason' => 'PASSWORD_ROTATION', 'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertOk()->json('data.grant');

        $client->postJson('/api/admin/security/password', [
            'step_up_grant' => $grant, 'password' => 'new-secure-admin-password', 'password_confirmation' => 'new-secure-admin-password',
        ])->assertOk()->assertJsonPath('data.reauthentication_required', true);

        $this->assertTrue(Hash::check('new-secure-admin-password', $admin->fresh()->password));
        $this->assertSame(0, $admin->tokens()->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $admin->id)->count());
        $this->assertSame(0, DB::table('admin_verified_credentials')->where('user_id', $admin->id)->whereNull('revoked_at')->count());
        $this->assertSame(1, DB::table('admin_audit_events')->where('action', 'admin.password.changed')->where('outcome', 'success')->count());
    }

    public function test_recovery_code_regeneration_replaces_hashes_once_and_revokes_sessions(): void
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
        $issued = $admin->createToken('Admin Android');
        DB::table('sessions')->insert(['id' => 'admin-session', 'user_id' => $admin->id, 'payload' => '', 'last_activity' => now()->timestamp]);
        $secret = app(Google2FA::class)->generateSecretKey();
        $factor = AdminMfaFactor::query()->create(['user_id' => $admin->id, 'secret_encrypted' => Crypt::encryptString($secret), 'enabled_at' => now()]);
        $oldRecoveryHash = Hash::make('AAAAAAAAAAAAAAAA');
        $factor->recoveryCodes()->create(['code_hash' => $oldRecoveryHash]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $issued->accessToken->id);
        $client = $this->withToken($issued->plainTextToken);
        $parameters = ['confirmed' => true, 'reason_code' => 'RECOVERY_CODE_ROTATION'];
        $grant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'admin.mfa.recovery.regenerate', 'target_type' => 'admin_mfa_factor', 'target_id' => (string) $factor->id,
            'parameters' => $parameters, 'reason' => 'RECOVERY_CODE_ROTATION', 'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertOk()->json('data.grant');

        $response = $client->postJson('/api/admin/security/mfa/recovery-codes/regenerate', ['step_up_grant' => $grant])->assertOk();
        $codes = $response->json('data.recovery_codes');
        $this->assertCount(10, $codes);
        $this->assertSame(10, $factor->recoveryCodes()->count());
        $this->assertFalse($factor->recoveryCodes()->where('code_hash', $oldRecoveryHash)->exists());
        foreach ($codes as $code) {
            $normalized = str_replace('-', '', $code);
            $this->assertTrue($factor->recoveryCodes()->get()->contains(fn ($row) => Hash::check($normalized, $row->code_hash)));
        }
        $this->assertSame(0, $admin->tokens()->count());
        $this->assertSame(0, DB::table('sessions')->where('user_id', $admin->id)->count());
        $this->assertSame(1, DB::table('admin_audit_events')->where('action', 'admin.mfa.recovery_codes_regenerated')->where('outcome', 'success')->count());
    }

    public function test_teacher_account_update_requires_bound_step_up_and_records_audit(): void
    {
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Sekolah Uji', 'code' => 'SUJI', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $teacherRole = Role::query()->create(['name' => 'Guru', 'slug' => 'teacher']);
        $teacher = User::factory()->create(['school_id' => $schoolId, 'is_active' => true]);
        $teacher->userRoles()->create(['role_id' => $teacherRole->id]);
        $admin = $this->admin();
        $issued = $admin->createToken('Admin Android');
        $secret = app(Google2FA::class)->generateSecretKey();
        AdminMfaFactor::query()->create([
            'user_id' => $admin->id,
            'secret_encrypted' => Crypt::encryptString($secret),
            'enabled_at' => now(),
        ]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $issued->accessToken->id);
        $client = $this->withToken($issued->plainTextToken);
        $parameters = [
            'confirmed' => true,
            'reason_code' => 'ACCOUNT_DETAILS_CHANGE',
            'role' => 'teacher',
            'fields' => ['email', 'name', 'school_id'],
        ];

        $client->putJson("/api/admin/teachers/{$teacher->id}", [
            'school_id' => $schoolId,
            'name' => 'Nama Guru Baru',
            'email' => $teacher->email,
            'step_up_grant' => str_repeat('x', 64),
        ])->assertForbidden();
        $this->assertNotSame('Nama Guru Baru', $teacher->fresh()->name);

        $grant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'admin.user.update',
            'target_type' => 'user',
            'target_id' => (string) $teacher->id,
            'parameters' => $parameters,
            'reason' => 'ACCOUNT_DETAILS_CHANGE',
            'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertOk()->json('data.grant');

        $client->putJson("/api/admin/teachers/{$teacher->id}", [
            'school_id' => $schoolId,
            'name' => 'Nama Guru Baru',
            'email' => $teacher->email,
            'step_up_grant' => $grant,
        ])->assertOk()->assertJsonPath('data.name', 'Nama Guru Baru');
        $this->assertSame(1, DB::table('admin_audit_events')->where('action', 'admin.user.updated')->where('target_id', (string) $teacher->id)->count());
        $client->putJson("/api/admin/teachers/{$teacher->id}", [
            'school_id' => $schoolId,
            'name' => 'Nama Lain',
            'email' => $teacher->email,
            'step_up_grant' => $grant,
        ])->assertForbidden();
        $this->assertSame('Nama Guru Baru', $teacher->fresh()->name);
    }

    public function test_admin_can_revoke_one_other_api_token_with_bound_step_up(): void
    {
        $admin = $this->admin();
        $issued = $admin->createToken('Admin Android');
        $target = $admin->createToken('Perangkat lama');
        $secret = app(Google2FA::class)->generateSecretKey();
        AdminMfaFactor::query()->create([
            'user_id' => $admin->id,
            'secret_encrypted' => Crypt::encryptString($secret),
            'enabled_at' => now(),
        ]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $issued->accessToken->id);
        $client = $this->withToken($issued->plainTextToken);
        $parameters = ['confirmed' => true, 'reason_code' => 'SESSION_REVIEW'];
        $client->deleteJson("/api/admin/sessions/tokens/{$issued->accessToken->id}", [
            ...$parameters,
            'step_up_grant' => str_repeat('x', 64),
        ])->assertStatus(409);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $issued->accessToken->id]);
        $grant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'admin.session.revoke',
            'target_type' => 'api_token',
            'target_id' => (string) $target->accessToken->id,
            'parameters' => $parameters,
            'reason' => 'SESSION_REVIEW',
            'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertOk()->json('data.grant');

        $client->deleteJson("/api/admin/sessions/tokens/{$target->accessToken->id}", [
            ...$parameters, 'step_up_grant' => $grant,
        ])->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['id' => $target->accessToken->id]);
        $this->assertDatabaseHas('personal_access_tokens', ['id' => $issued->accessToken->id]);
        $this->assertSame(1, DB::table('admin_audit_events')->where('action', 'admin.session.token_revoked')->count());
    }

    public function test_authenticator_replacement_keeps_old_factor_until_new_factor_is_confirmed(): void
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
        $issued = $admin->createToken('Admin Android');
        $oldSecret = app(Google2FA::class)->generateSecretKey();
        $factor = AdminMfaFactor::query()->create([
            'user_id' => $admin->id,
            'secret_encrypted' => Crypt::encryptString($oldSecret),
            'enabled_at' => now(),
        ]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $issued->accessToken->id);
        $client = $this->withToken($issued->plainTextToken);
        $parameters = ['confirmed' => true, 'reason_code' => 'AUTHENTICATOR_REPLACEMENT'];

        $beginGrant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'admin.mfa.replace.begin',
            'target_type' => 'admin_mfa_factor',
            'target_id' => (string) $factor->id,
            'parameters' => $parameters,
            'reason' => 'AUTHENTICATOR_REPLACEMENT',
            'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($oldSecret),
        ])->assertOk()->json('data.grant');

        $pending = $client->postJson('/api/admin/security/mfa/replacement', [
            'step_up_grant' => $beginGrant,
        ])->assertOk()->json('data');
        $this->assertSame($oldSecret, Crypt::decryptString($factor->fresh()->secret_encrypted));
        $this->assertNotSame($oldSecret, $pending['secret']);

        // Advance the fixture's replay floor; the production verifier still checks the current TOTP window.
        $factor->refresh()->forceFill(['last_totp_step' => max(0, (int) $factor->last_totp_step - 1)])->save();
        $confirmGrant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'admin.mfa.replace.confirm',
            'target_type' => 'admin_mfa_factor',
            'target_id' => (string) $factor->id,
            'parameters' => $parameters,
            'reason' => 'AUTHENTICATOR_REPLACEMENT',
            'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($oldSecret),
        ])->assertOk()->json('data.grant');

        $replacementCode = app(Google2FA::class)->getCurrentOtp($pending['secret']);
        $client->postJson('/api/admin/security/mfa/replacement/confirm', [
            'step_up_grant' => $confirmGrant,
            'code' => $replacementCode,
        ])->assertOk()->assertJsonCount(10, 'data.recovery_codes');

        $this->assertSame($pending['secret'], Crypt::decryptString($factor->fresh()->secret_encrypted));
        $this->assertNull($factor->fresh()->pending_secret_encrypted);
        $this->assertSame(10, $factor->recoveryCodes()->count());
        $this->assertSame(0, $admin->tokens()->count());
        $this->assertSame(1, DB::table('admin_audit_events')->where('action', 'admin.mfa.replaced')->count());
    }

    public function test_audit_search_and_detail_return_only_allowlisted_metadata(): void
    {
        $admin = $this->admin();
        $issued = $admin->createToken('Admin Android');
        $secret = app(Google2FA::class)->generateSecretKey();
        AdminMfaFactor::query()->create([
            'user_id' => $admin->id,
            'secret_encrypted' => Crypt::encryptString($secret),
            'enabled_at' => now(),
        ]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $issued->accessToken->id);
        $event = app(AdminAuditLogger::class)->record(
            $admin,
            'admin.user.updated',
            'success',
            'user',
            42,
            metadata: ['reason_code' => 'ACCOUNT_DETAILS_CHANGE', 'secret' => 'must-not-be-returned'],
        );

        $client = $this->withToken($issued->plainTextToken);
        $client->getJson('/api/admin/audit-events?search=admin.user.updated&scope=all')
            ->assertOk()
            ->assertJsonFragment(['action' => 'admin.user.updated']);
        $client->getJson("/api/admin/audit-events/{$event->id}")
            ->assertOk()
            ->assertJsonPath('data.metadata.reason_code', 'ACCOUNT_DETAILS_CHANGE')
            ->assertJsonMissingPath('data.metadata.secret');
    }

    public function test_admin_profile_edit_is_name_only_and_audited(): void
    {
        $admin = $this->admin();
        $issued = $admin->createToken('Admin Android');
        $secret = app(Google2FA::class)->generateSecretKey();
        AdminMfaFactor::query()->create([
            'user_id' => $admin->id,
            'secret_encrypted' => Crypt::encryptString($secret),
            'enabled_at' => now(),
        ]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $issued->accessToken->id);
        $client = $this->withToken($issued->plainTextToken);

        $client->patchJson('/api/admin/profile', ['name' => 'Nama Admin Baru'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Nama Admin Baru');
        $client->patchJson('/api/admin/profile', [
            'name' => 'Nama yang Tidak Boleh Tersimpan',
            'email' => 'changed@example.test',
        ])->assertUnprocessable();

        $this->assertSame('Nama Admin Baru', $admin->fresh()->name);
        $this->assertSame(1, DB::table('admin_audit_events')->where('action', 'admin.profile.updated')->count());
    }

    public function test_school_system_configuration_is_allowlisted_step_up_bound_and_audited(): void
    {
        $admin = $this->admin();
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Sekolah Lama', 'code' => 'OLD01', 'email' => 'old@example.test',
            'phone' => '021000', 'address' => 'Alamat lama', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $issued = $admin->createToken('Admin Android');
        $secret = app(Google2FA::class)->generateSecretKey();
        AdminMfaFactor::query()->create(['user_id' => $admin->id, 'secret_encrypted' => Crypt::encryptString($secret), 'enabled_at' => now()]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $issued->accessToken->id);
        $client = $this->withToken($issued->plainTextToken);
        $values = ['name' => 'Sekolah Baru'];
        $parameters = ['confirmed' => true, 'reason_code' => 'SCHOOL_IDENTITY_UPDATE', 'values' => $values];
        $grant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'admin.system_config.school.update', 'target_type' => 'school', 'target_id' => (string) $schoolId,
            'parameters' => $parameters, 'reason' => 'SCHOOL_IDENTITY_UPDATE', 'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertOk()->json('data.grant');

        $client->patchJson("/api/admin/system-config/schools/{$schoolId}", [
            ...$values, 'confirmed' => true, 'reason_code' => 'SCHOOL_IDENTITY_UPDATE', 'step_up_grant' => $grant,
        ])->assertOk()->assertJsonPath('data.school.name', 'Sekolah Baru');
        $client->patchJson("/api/admin/system-config/schools/{$schoolId}", ['is_active' => false])
            ->assertUnprocessable();
        $this->assertSame('Sekolah Baru', DB::table('schools')->where('id', $schoolId)->value('name'));
        $this->assertTrue((bool) DB::table('schools')->where('id', $schoolId)->value('is_active'));
        $this->assertSame(1, DB::table('admin_audit_events')->where('action', 'admin.system_config.school.updated')->count());
    }

    public function test_emergency_notification_publication_snapshots_same_school_recipients_and_read_state(): void
    {
        $admin = $this->admin();
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Sekolah Uji', 'code' => 'E2E01', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherSchoolId = DB::table('schools')->insertGetId([
            'name' => 'Sekolah Lain', 'code' => 'E2E02', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        DB::table('academic_years')->insert([
            'school_id' => $schoolId, 'name' => '2026/2027', 'is_current' => true, 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $teacherRole = Role::query()->create(['name' => 'Guru', 'slug' => 'teacher']);
        $studentRole = Role::query()->create(['name' => 'Siswa', 'slug' => 'student']);
        $teacher = User::factory()->create(['school_id' => $schoolId, 'is_active' => true]);
        $student = User::factory()->create(['school_id' => $schoolId, 'is_active' => true]);
        $remote = User::factory()->create(['school_id' => $otherSchoolId, 'is_active' => true]);
        $teacher->userRoles()->create(['role_id' => $teacherRole->id]);
        $student->userRoles()->create(['role_id' => $studentRole->id]);
        $remote->userRoles()->create(['role_id' => $studentRole->id]);

        $issued = $admin->createToken('Admin Android');
        $secret = app(Google2FA::class)->generateSecretKey();
        AdminMfaFactor::query()->create(['user_id' => $admin->id, 'secret_encrypted' => Crypt::encryptString($secret), 'enabled_at' => now()]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $issued->accessToken->id);
        $client = $this->withToken($issued->plainTextToken);
        $notification = $client->postJson('/api/admin/emergency/notifications', [
            'school_id' => $schoolId, 'title' => 'Informasi penting', 'body' => 'Pemberitahuan sintetis untuk pengujian.',
            'recipient_type' => 'all_school', 'recipient_ids' => [], 'reason' => 'Uji fungsional notifikasi',
        ])->assertCreated()->json('data');
        $oldPreview = $client->getJson("/api/admin/emergency/notifications/{$notification['id']}/preview")
            ->assertOk()->assertJsonPath('data.recipient_count', 2)->json('data');
        $client->patchJson("/api/admin/emergency/notifications/{$notification['id']}", ['title' => 'Judul berubah setelah pratinjau'])
            ->assertOk();
        $client->postJson("/api/admin/emergency/notifications/{$notification['id']}/publish", [
            'step_up_grant' => str_repeat('x', 64), 'confirmed' => true, 'reason_code' => 'EMERGENCY_RESPONSE',
            'reason' => 'Uji publikasi sintetis', 'configuration_hash' => $oldPreview['configuration_hash'],
        ])->assertStatus(409);
        $this->assertSame(0, DB::table('admin_emergency_notification_recipients')->where('notification_id', $notification['id'])->count());

        $preview = $client->getJson("/api/admin/emergency/notifications/{$notification['id']}/preview")
            ->assertOk()->assertJsonPath('data.recipient_count', 2)->json('data');
        $parameters = ['confirmed' => true, 'reason_code' => 'EMERGENCY_RESPONSE', 'reason' => 'Uji publikasi sintetis', 'configuration_hash' => $preview['configuration_hash']];
        $grant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'admin.emergency.notification.publish', 'target_type' => 'emergency_notification', 'target_id' => (string) $notification['id'],
            'parameters' => $parameters, 'reason' => 'EMERGENCY_RESPONSE', 'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertOk()->json('data.grant');
        $client->postJson("/api/admin/emergency/notifications/{$notification['id']}/publish", [
            'step_up_grant' => $grant, 'confirmed' => true, 'reason_code' => 'EMERGENCY_RESPONSE', 'reason' => 'Uji publikasi sintetis',
            'configuration_hash' => $preview['configuration_hash'],
        ])->assertOk()->assertJsonPath('data.status', 'published')->assertJsonPath('data.recipients_count', 2);
        $client->postJson("/api/admin/emergency/notifications/{$notification['id']}/publish", [
            'step_up_grant' => $grant, 'confirmed' => true, 'reason_code' => 'EMERGENCY_RESPONSE', 'reason' => 'Uji publikasi sintetis',
            'configuration_hash' => $preview['configuration_hash'],
        ])->assertStatus(409);

        $this->assertSame('student', $student->fresh()->activeRole()?->slug);
        Sanctum::actingAs($student, ['*']);
        $studentResponse = $this->getJson('/api/student/notifications');
        $studentResponse->assertOk()->assertJsonFragment(['category' => 'emergency', 'title' => 'Judul berubah setelah pratinjau']);
        $this->assertSame(2, DB::table('admin_emergency_notification_recipients')->where('notification_id', $notification['id'])->count());
        $this->assertDatabaseMissing('admin_emergency_notification_recipients', ['notification_id' => $notification['id'], 'user_id' => $remote->id]);
        $this->postJson('/api/student/notifications/read', ['keys' => ['emergency:'.$notification['id']]])->assertOk();
        $this->assertNotNull(DB::table('admin_emergency_notification_recipients')->where('notification_id', $notification['id'])->where('user_id', $student->id)->value('read_at'));
        $this->assertSame(1, DB::table('admin_audit_events')->where('action', 'admin.emergency.notification.published')->where('outcome', 'success')->count());
        $this->assertSame(2, DB::table('admin_audit_events')->where('action', 'admin.emergency.notification.published')->where('outcome', 'denied')->count());
    }

    public function test_emergency_notification_cancellation_preserves_recipient_history(): void
    {
        $admin = $this->admin();
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Sekolah Uji', 'code' => 'CXL01', 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $role = Role::query()->create(['name' => 'Siswa', 'slug' => 'student']);
        $student = User::factory()->create(['school_id' => $schoolId, 'is_active' => true]);
        $student->userRoles()->create(['role_id' => $role->id]);
        $issued = $admin->createToken('Admin Android');
        $secret = app(Google2FA::class)->generateSecretKey();
        AdminMfaFactor::query()->create(['user_id' => $admin->id, 'secret_encrypted' => Crypt::encryptString($secret), 'enabled_at' => now()]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $issued->accessToken->id);
        $client = $this->withToken($issued->plainTextToken);
        $notification = $client->postJson('/api/admin/emergency/notifications', [
            'school_id' => $schoolId, 'title' => 'Pesan uji', 'body' => 'Isi sintetis untuk uji lifecycle.',
            'recipient_type' => 'students', 'reason' => 'Pembuatan draf untuk tes.',
        ])->assertCreated()->json('data');
        $preview = $client->getJson("/api/admin/emergency/notifications/{$notification['id']}/preview")->assertOk()->json('data');
        $publishParameters = ['confirmed' => true, 'reason_code' => 'EMERGENCY_RESPONSE', 'reason' => 'Uji publish', 'configuration_hash' => $preview['configuration_hash']];
        $publishGrant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'admin.emergency.notification.publish', 'target_type' => 'emergency_notification', 'target_id' => (string) $notification['id'],
            'parameters' => $publishParameters, 'reason' => 'EMERGENCY_RESPONSE', 'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertOk()->json('data.grant');
        $client->postJson("/api/admin/emergency/notifications/{$notification['id']}/publish", [
            'step_up_grant' => $publishGrant, ...$publishParameters,
        ])->assertOk();

        $totp = app(Google2FA::class);
        $nextCode = $totp->oathTotp($secret, $totp->getTimestamp() + 1);
        $cancelParameters = ['confirmed' => true, 'reason_code' => 'EMERGENCY_RESPONSE', 'reason' => 'Uji pembatalan'];
        $cancelGrant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'admin.emergency.notification.cancel', 'target_type' => 'emergency_notification', 'target_id' => (string) $notification['id'],
            'parameters' => $cancelParameters, 'reason' => 'EMERGENCY_RESPONSE', 'password' => 'admin-test-password',
            'code' => $nextCode,
        ])->assertOk()->json('data.grant');
        $client->postJson("/api/admin/emergency/notifications/{$notification['id']}/cancel", [
            'step_up_grant' => $cancelGrant, ...$cancelParameters,
        ])->assertOk();

        $this->assertDatabaseHas('admin_emergency_notifications', ['id' => $notification['id'], 'status' => 'cancelled']);
        $this->assertDatabaseHas('admin_emergency_notification_recipients', ['notification_id' => $notification['id'], 'user_id' => $student->id]);
        $this->assertSame(1, DB::table('admin_audit_events')->where('action', 'admin.emergency.notification.cancelled')->where('outcome', 'success')->count());
    }

    public function test_teacher_creation_requires_action_bound_step_up(): void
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
        Schema::create('user_role_histories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id');
            $table->unsignedBigInteger('old_role_id')->nullable();
            $table->unsignedBigInteger('new_role_id');
            $table->unsignedBigInteger('changed_by')->nullable();
            $table->timestamp('changed_at');
            $table->string('reason');
            $table->timestamp('created_at')->nullable();
        });
        $schoolId = DB::table('schools')->insertGetId([
            'name' => 'Sekolah Uji', 'code' => 'SUJ02', 'is_active' => true,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Role::query()->create(['name' => 'Guru', 'slug' => 'teacher']);
        $admin = $this->admin();
        $issued = $admin->createToken('Admin Android');
        $secret = app(Google2FA::class)->generateSecretKey();
        AdminMfaFactor::query()->create([
            'user_id' => $admin->id,
            'secret_encrypted' => Crypt::encryptString($secret),
            'enabled_at' => now(),
        ]);
        app(AdminMfaService::class)->registerVerifiedCredential($admin, 'api_token', (string) $issued->accessToken->id);
        $client = $this->withToken($issued->plainTextToken);
        $payload = [
            'school_id' => $schoolId,
            'name' => 'Guru Baru',
            'email' => 'guru.baru@example.test',
            'password' => 'teacher-test-password',
        ];
        $client->postJson('/api/admin/teachers', $payload + ['step_up_grant' => str_repeat('x', 64)])
            ->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'guru.baru@example.test']);

        $parameters = [
            'confirmed' => true,
            'reason_code' => 'ACCOUNT_CREATION',
            'role' => 'teacher',
            'school_id' => (string) $schoolId,
            'fields' => ['email', 'name', 'password', 'school_id'],
        ];
        $grant = $client->postJson('/api/admin/security/step-up', [
            'action' => 'admin.user.create',
            'target_type' => 'user_creation',
            'target_id' => 'new',
            'parameters' => $parameters,
            'reason' => 'ACCOUNT_CREATION',
            'password' => 'admin-test-password',
            'code' => app(Google2FA::class)->getCurrentOtp($secret),
        ])->assertOk()->json('data.grant');

        $created = $client->postJson('/api/admin/teachers', $payload + ['step_up_grant' => $grant])
            ->assertCreated()
            ->assertJsonPath('data.name', 'Guru Baru');
        $this->assertDatabaseHas('user_roles', ['user_id' => $created->json('data.id'), 'role_id' => Role::query()->where('slug', 'teacher')->value('id')]);
        $this->assertSame(1, DB::table('admin_audit_events')->where('action', 'admin.user.created')->count());
        $client->getJson('/api/admin/users/'.$created->json('data.id').'/access-history')
            ->assertOk()
            ->assertJsonFragment(['action' => 'admin.user.created']);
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
            $table->string('email')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address', 1000)->nullable();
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
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('class_id')->nullable();
            $table->string('member_role')->nullable();
            $table->boolean('is_active')->default(false);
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
