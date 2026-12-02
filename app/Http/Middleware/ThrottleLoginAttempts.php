<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ThrottleLoginAttempts
{
    private const IDENTITY_LIMIT = 5;

    private const DECAY_SECONDS = 900;

    public function __construct(private RateLimiter $limiter) {}

    public function handle(Request $request, Closure $next, string $channel): Response
    {
        $ip = $request->ip() ?? 'unknown';
        $email = mb_strtolower(trim((string) $request->input('email')));
        $identityKey = $this->identityKey($channel, $email, $ip);
        $ipKey = $this->ipKey($channel, $ip);
        $ipLimit = (int) config('auth.login_rate_limit.ip_max_attempts', 30);
        $ipDecaySeconds = (int) config('auth.login_rate_limit.ip_decay_seconds', 900);

        if ($this->limiter->tooManyAttempts($identityKey, self::IDENTITY_LIMIT)
            || $this->limiter->tooManyAttempts($ipKey, $ipLimit)) {
            $retryAfter = max(
                $this->limiter->availableIn($identityKey),
                $this->limiter->availableIn($ipKey),
            );

            return $this->tooManyAttemptsResponse($request, $channel, $retryAfter);
        }

        $response = $next($request);

        if ($this->isFailedAttempt($request, $response, $channel)) {
            $this->limiter->hit($identityKey, self::DECAY_SECONDS);
            $this->limiter->hit($ipKey, $ipDecaySeconds);
        } elseif ($this->isSuccessfulAttempt($response, $channel)) {
            // Keep the shared IP counter so another account cannot erase its failures.
            $this->limiter->clear($identityKey);
        }

        return $response;
    }

    private function identityKey(string $channel, string $email, string $ip): string
    {
        return sprintf(
            'auth-login:%s:identity:%s',
            $channel,
            hash('sha256', $email.'|'.$ip),
        );
    }

    private function ipKey(string $channel, string $ip): string
    {
        return sprintf('auth-login:%s:ip:%s', $channel, hash('sha256', $ip));
    }

    private function isFailedAttempt(Request $request, Response $response, string $channel): bool
    {
        if ($channel === 'api') {
            return in_array($response->getStatusCode(), [401, 403, 422], true);
        }

        return $response->isRedirection()
            && $request->session()->has('errors');
    }

    private function isSuccessfulAttempt(Response $response, string $channel): bool
    {
        return $channel === 'api'
            ? $response->isSuccessful()
            : $response->isRedirection() && $response->getStatusCode() === 302;
    }

    private function tooManyAttemptsResponse(
        Request $request,
        string $channel,
        int $retryAfter,
    ): Response {
        $headers = ['Retry-After' => (string) max(1, $retryAfter)];

        if ($channel === 'api' || $request->expectsJson()) {
            return response()->json([
                'message' => 'Terlalu banyak percobaan login. Coba lagi setelah beberapa saat.',
            ], 429, $headers);
        }

        return response(
            'Terlalu banyak percobaan login. Coba lagi setelah beberapa saat.',
            429,
            $headers,
        );
    }
}
