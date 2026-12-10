<?php

namespace App\Http\Middleware;

use App\Models\AdminMfaFactor;
use App\Models\User;
use App\Services\AdminMfaService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminMfaVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User || ! $user->hasRole('admin')) {
            return $next($request);
        }

        $factor = AdminMfaFactor::query()->where('user_id', $user->id)->first();
        if (! $factor?->enabled_at) {
            return $this->deny($request);
        }

        $accessToken = $user->currentAccessToken();
        if ($accessToken instanceof PersonalAccessToken) {
            $type = 'api_token';
            $identifier = (string) $accessToken->getKey();
        } else {
            $type = 'web_session';
            $identifier = (string) $request->session()->getId();
        }

        $credentialHash = AdminMfaService::credentialHash($type, $identifier);
        $verified = DB::table('admin_verified_credentials')
            ->where('user_id', $user->id)
            ->where('credential_type', $type)
            ->where('credential_hash', $credentialHash)
            ->whereNull('revoked_at')
            ->exists();

        if (! $verified) {
            return $this->deny($request);
        }

        return $next($request);
    }

    private function deny(Request $request): Response
    {
        if ($request->is('api/*')) {
            return response()->json([
                'message' => 'Verifikasi MFA administrator diperlukan untuk sesi ini.',
                'code' => 'admin_mfa_required',
            ], 403);
        }

        auth()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->withErrors([
            'credentials' => 'Silakan masuk kembali dan selesaikan verifikasi keamanan administrator.',
        ]);
    }
}
