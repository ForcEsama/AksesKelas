<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use App\Services\AdminAuditLogger;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\PersonalAccessToken;
use PragmaRX\Google2FA\Google2FA;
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
            'admin_emergency_notifications', 'admin_emergency_content_states', 'admin_audit_events',
            'admin_step_up_grants', 'admin_verified_credentials', 'admin_auth_challenges',
            'admin_mfa_recovery_codes', 'admin_mfa_factors', 'personal_access_tokens',
            'user_roles', 'roles', 'schools', 'users',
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
