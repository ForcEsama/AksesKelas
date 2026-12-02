<?php

namespace Tests\Feature;

use App\Http\Middleware\ThrottleLoginAttempts;
use Illuminate\Cache\RateLimiter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class LoginRateLimitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    public function test_ip_limiter_configuration_defaults_to_thirty_attempts_and_fifteen_minutes(): void
    {
        $this->assertSame(30, config('auth.login_rate_limit.ip_max_attempts'));
        $this->assertSame(900, config('auth.login_rate_limit.ip_decay_seconds'));
    }

    public function test_api_login_returns_429_after_five_failed_attempts_for_the_same_login_and_ip(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->postJson('/api/login', [
                'email' => 'attempt@example.test',
            ])->assertUnprocessable();
        }

        $this->postJson('/api/login', [
            'email' => 'attempt@example.test',
        ])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['message', 'data']);
    }

    public function test_api_login_normalizes_the_login_identifier_before_counting_failures(): void
    {
        foreach ([
            'attempt@example.test',
            'ATTEMPT@example.test',
            'attempt@example.test',
            'ATTEMPT@example.test',
            'attempt@example.test',
        ] as $email) {
            $this->postJson('/api/login', [
                'email' => $email,
            ])->assertUnprocessable();
        }

        $this->postJson('/api/login', [
            'email' => 'attempt@example.test',
        ])->assertTooManyRequests();
    }

    public function test_api_login_also_limits_failures_by_ip_across_different_logins(): void
    {
        for ($attempt = 0; $attempt < 30; $attempt++) {
            $this->postJson('/api/login', [
                'email' => "attempt{$attempt}@example.test",
            ])->assertUnprocessable();
        }

        $this->postJson('/api/login', [
            'email' => 'another@example.test',
        ])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }

    public function test_api_login_uses_custom_ip_limit_and_decay_configuration(): void
    {
        config([
            'auth.login_rate_limit.ip_max_attempts' => 2,
            'auth.login_rate_limit.ip_decay_seconds' => 60,
        ]);

        foreach (['first@example.test', 'second@example.test'] as $email) {
            $this->postJson('/api/login', [
                'email' => $email,
            ])->assertUnprocessable();
        }

        $response = $this->postJson('/api/login', [
            'email' => 'third@example.test',
        ])->assertTooManyRequests()->assertHeader('Retry-After');

        $retryAfter = (int) $response->headers->get('Retry-After');
        $this->assertGreaterThan(0, $retryAfter);
        $this->assertLessThanOrEqual(60, $retryAfter);
    }

    public function test_api_login_limits_invalid_credentials(): void
    {
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));

        $ownsUsersTable = ! Schema::hasTable('users');

        if ($ownsUsersTable) {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('email');
            });
        }

        try {
            $email = Str::uuid().'@example.test';

            for ($attempt = 0; $attempt < 5; $attempt++) {
                $this->postJson('/api/login', [
                    'email' => $email,
                    'password' => 'not-a-valid-password',
                    'device_name' => 'rate-limit-test',
                ])->assertUnauthorized();
            }

            $this->postJson('/api/login', [
                'email' => $email,
                'password' => 'not-a-valid-password',
                'device_name' => 'rate-limit-test',
            ])->assertTooManyRequests();
        } finally {
            if ($ownsUsersTable) {
                Schema::drop('users');
            }
        }
    }

    public function test_successful_api_attempt_clears_the_identity_bucket(): void
    {
        $middleware = new ThrottleLoginAttempts(app(RateLimiter::class));
        $request = Request::create('/api/login', 'POST', [
            'email' => 'reset@example.test',
        ], server: ['REMOTE_ADDR' => '192.0.2.10']);

        for ($attempt = 0; $attempt < 4; $attempt++) {
            $middleware->handle($request, fn () => response()->json([], 422), 'api');
        }

        $middleware->handle($request, fn () => response()->json([], 200), 'api');

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->assertSame(422, $middleware->handle(
                $request,
                fn () => response()->json([], 422),
                'api',
            )->getStatusCode());
        }

        $this->assertSame(429, $middleware->handle(
            $request,
            fn () => response()->json([], 422),
            'api',
        )->getStatusCode());
    }

    public function test_website_login_returns_429_after_five_failed_attempts_for_the_same_login_and_ip(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post('/login', [
                'email' => 'attempt@example.test',
            ])->assertSessionHasErrors('password');
        }

        $this->post('/login', [
            'email' => 'attempt@example.test',
        ])
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }
}
