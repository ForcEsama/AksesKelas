<?php

namespace Tests\Feature;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

class TokenManagementTest extends TestCase
{
    private User $user;

    private string $password;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        $this->dropTestTables();
        $this->createTestTables();
        $this->seedUser();
    }

    protected function tearDown(): void
    {
        $this->dropTestTables();
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_api_login_sets_a_thirty_day_per_token_expiry(): void
    {
        $issuedAt = CarbonImmutable::parse('2026-11-30 12:00:00');
        Carbon::setTestNow($issuedAt);

        $response = $this->login();
        $this->assertSame(200, $response->getStatusCode(), 'Token issuance failed.');
        $token = $response->json('token');
        $this->assertIsString($token);

        $storedToken = DB::table('personal_access_tokens')->first();
        $this->assertSame(
            $issuedAt->addDays(30)->toDateTimeString(),
            CarbonImmutable::parse($storedToken->expires_at)->toDateTimeString(),
        );

        $this->getJson('/api/user', [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk();

        Carbon::setTestNow($issuedAt->addDays(30)->addSecond());
        Auth::forgetGuards();

        $this->getJson('/api/user', [
            'Authorization' => 'Bearer '.$token,
        ])->assertUnauthorized();
    }

    public function test_bearer_logout_revokes_only_the_current_token(): void
    {
        $token = $this->issuedToken();

        $this->postJson('/api/logout', [], [
            'Authorization' => 'Bearer '.$token,
        ])->assertOk();

        Auth::forgetGuards();
        $this->getJson('/api/user', [
            'Authorization' => 'Bearer '.$token,
        ])->assertUnauthorized();

        $this->assertSame(0, DB::table('personal_access_tokens')->count());
    }

    public function test_stateful_cookie_cannot_be_used_as_a_bearer_logout_token(): void
    {
        $this->actingAs($this->user, 'web')
            ->postJson('/api/logout')
            ->assertBadRequest()
            ->assertJsonPath('message', 'Logout API memerlukan token Bearer.');

        $this->assertAuthenticatedAs($this->user, 'web');
    }

    public function test_website_session_logout_remains_separate(): void
    {
        $this->actingAs($this->user, 'web')
            ->post('/logout')
            ->assertRedirect('/login');

        $this->assertGuest('web');
    }

    public function test_legacy_token_backfill_uses_creation_time_and_keeps_rows(): void
    {
        $issuedAt = CarbonImmutable::parse('2026-10-20 08:00:00');
        Carbon::setTestNow('2026-11-30 12:00:00');
        $this->insertToken('legacy-one', $issuedAt, null);
        $this->insertToken('legacy-two', $issuedAt->addDays(5), null);
        $alreadyExpiring = $issuedAt->addDays(20)->addDays(30);
        $this->insertToken('existing-expiry', $issuedAt->addDays(20), $alreadyExpiring);

        $this->backfillMigration()->up();

        $rows = DB::table('personal_access_tokens')->get()->keyBy('name');
        $this->assertCount(3, $rows);
        $this->assertSame(
            $issuedAt->addDays(30)->toDateTimeString(),
            CarbonImmutable::parse($rows['legacy-one']->expires_at)->toDateTimeString(),
        );
        $this->assertSame(
            $issuedAt->addDays(35)->toDateTimeString(),
            CarbonImmutable::parse($rows['legacy-two']->expires_at)->toDateTimeString(),
        );
        $this->assertSame(
            $alreadyExpiring->toDateTimeString(),
            CarbonImmutable::parse($rows['existing-expiry']->expires_at)->toDateTimeString(),
        );
    }

    public function test_legacy_backfill_stops_before_writing_when_creation_time_is_missing(): void
    {
        $this->insertToken('invalid-legacy', null, null);

        try {
            $this->backfillMigration()->up();
            $this->fail('Backfill should reject a token without its creation time.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Token expiry backfill stopped because a legacy token has no creation time.',
                $exception->getMessage(),
            );
        }

        $this->assertSame(
            1,
            DB::table('personal_access_tokens')->whereNull('expires_at')->count(),
        );
    }

    private function login()
    {
        return $this->postJson('/api/login', [
            'email' => $this->user->email,
            'password' => $this->password,
            'device_name' => 'test-device',
        ]);
    }

    private function issuedToken(): string
    {
        $response = $this->login();
        $this->assertSame(200, $response->getStatusCode(), 'Token issuance failed.');

        return $response->json('token');
    }

    private function seedUser(): void
    {
        $this->password = Str::random(48);
        $this->user = User::create([
            'name' => 'Token Test User',
            'email' => Str::uuid().'@example.test',
            'password' => Hash::make($this->password),
            'is_active' => true,
        ]);

        $roleId = DB::table('roles')->insertGetId([
            'name' => 'Siswa',
            'slug' => 'student',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('user_roles')->insert([
            'user_id' => $this->user->id,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function insertToken(
        string $name,
        ?CarbonImmutable $createdAt,
        ?CarbonImmutable $expiresAt,
    ): void {
        DB::table('personal_access_tokens')->insert([
            'tokenable_type' => User::class,
            'tokenable_id' => $this->user->id,
            'name' => $name,
            'token' => hash('sha256', Str::random(48)),
            'abilities' => '["*"]',
            'last_used_at' => null,
            'expires_at' => $expiresAt,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    private function backfillMigration(): object
    {
        return require database_path(
            'migrations/2026_11_30_090000_backfill_personal_access_token_expirations.php'
        );
    }

    private function createTestTables(): void
    {
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->boolean('is_active')->default(true);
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

        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->text('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamps();
        });
    }

    private function dropTestTables(): void
    {
        if (config('database.default') !== 'sqlite'
            || config('database.connections.sqlite.database') !== ':memory:') {
            return;
        }

        Schema::dropIfExists('personal_access_tokens');
        Schema::dropIfExists('user_roles');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('users');
    }
}
