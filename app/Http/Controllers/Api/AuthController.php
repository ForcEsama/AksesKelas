<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminMfaService;
use App\Services\AdminSecurityReadiness;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Laravel\Sanctum\PersonalAccessToken;

class AuthController extends Controller
{
    // Login pengguna
    public function login(Request $request, AdminMfaService $mfa, AdminSecurityReadiness $securityReadiness)
    {
        $validator = Validator::make($request->all(), [
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Data login tidak valid.',
                'errors' => $validator->errors(),
            ], 422);
        }

        $credentials = $validator->validated();

        $user = User::where('email', $credentials['email'])->first();

        if (
            ! $user ||
            ! Hash::check($credentials['password'], $user->password)
        ) {
            return response()->json([
                'message' => 'Email atau password salah.',
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'message' => 'Akun Anda tidak aktif. Hubungi Admin.',
            ], 403);
        }

        if (! $user->activeRole()) {
            return response()->json([
                'message' => 'Role akun tidak valid. Hubungi administrator.',
            ], 403);
        }

        if ($user->hasRole('admin')) {
            if (! $securityReadiness->isAvailable()) {
                return response()->json([
                    'message' => 'Login administrator sementara tidak tersedia karena skema keamanan belum siap.',
                    'code' => 'admin_security_unavailable',
                ], 503);
            }

            return response()->json([
                'message' => 'Verifikasi keamanan administrator diperlukan.',
                ...$mfa->issueChallenge($user, 'api'),
            ], 202);
        }

        $token = $user->createToken(
            $credentials['device_name'],
            ['*'],
            now()->addDays(30),
        )->plainTextToken;

        return response()->json([
            'message' => 'Login berhasil.',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'school_id' => $user->school_id,
                'role' => $user->activeRole()?->slug,
                'roles' => $user->userRoles()
                    ->with('role:id,name,slug')
                    ->get()
                    ->pluck('role'),
            ],
            'token' => $token,
            'token_type' => 'Bearer',
        ], 200);
    }

    // Logout pengguna dan cabut token saat ini
    public function logout(Request $request)
    {
        $accessToken = $request->user()->currentAccessToken();

        if (! $accessToken instanceof PersonalAccessToken) {
            return response()->json([
                'message' => 'Logout API memerlukan token Bearer.',
            ], 400);
        }

        $accessToken->delete();

        return response()->json([
            'message' => 'Logout berhasil.',
        ], 200);
    }

    // Profil pengguna yang sedang login
    public function profile(Request $request)
    {
        $user = $request->user();

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'school_id' => $user->school_id,
                'role' => $user->activeRole()?->slug,
                'roles' => $user->userRoles()
                    ->with('role:id,name,slug')
                    ->get()
                    ->pluck('role'),
            ],
        ], 200);
    }
}
