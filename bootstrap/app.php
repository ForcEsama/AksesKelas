<?php

use App\Http\Middleware\EnsureAdminMfaVerified;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\NormalizeApiResponse;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->statefulApi();
        $middleware->appendToGroup('api', NormalizeApiResponse::class);
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'active' => EnsureUserIsActive::class,
            'admin.mfa' => EnsureAdminMfaVerified::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($exception instanceof ValidationException) {
                return ApiResponse::error(
                    $exception->getMessage(),
                    422,
                    $exception->errors(),
                );
            }

            if ($exception instanceof AuthenticationException) {
                return ApiResponse::error('Unauthenticated.', 401);
            }

            if ($exception instanceof AuthorizationException) {
                return ApiResponse::error('Anda tidak memiliki izin untuk mengakses fitur ini.', 403);
            }

            if ($exception instanceof ModelNotFoundException) {
                return ApiResponse::error('Data yang diminta tidak ditemukan.', 404);
            }

            if ($exception instanceof TooManyRequestsHttpException) {
                return ApiResponse::error(
                    'Terlalu banyak permintaan. Coba kembali setelah beberapa saat.',
                    429,
                    headers: $exception->getHeaders(),
                );
            }

            if ($exception instanceof HttpExceptionInterface) {
                $status = $exception->getStatusCode();
                $message = $status >= 500
                    ? 'Terjadi kesalahan pada server.'
                    : ($exception->getMessage() ?: 'Permintaan API gagal.');

                return ApiResponse::error(
                    $message,
                    $status,
                    headers: $exception->getHeaders(),
                );
            }

            return ApiResponse::error('Terjadi kesalahan pada server.', 500);
        });
    })->create();
