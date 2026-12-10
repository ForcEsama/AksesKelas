<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AdminMfaService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminMfaChallengeController extends Controller
{
    public function enrollment(Request $request, AdminMfaService $mfa): JsonResponse
    {
        $data = $request->validate(['challenge_id' => ['required', 'string', 'size:64']]);

        return ApiResponse::success(
            'Pindai QR menggunakan aplikasi authenticator, lalu masukkan kodenya.',
            $mfa->beginEnrollment($data['challenge_id'], 'api'),
        )->header('Cache-Control', 'no-store, private');
    }

    public function verify(Request $request, AdminMfaService $mfa): JsonResponse
    {
        $data = $request->validate([
            'challenge_id' => ['required', 'string', 'size:64'],
            'code' => ['required', 'string', 'min:6', 'max:32'],
        ]);
        $result = $mfa->verifyChallenge($data['challenge_id'], $data['code'], 'api');
        $user = $result['user'];
        $token = DB::transaction(function () use ($user, $mfa) {
            $issued = $user->createToken('android', ['*'], now()->addDays(30));
            $mfa->registerVerifiedCredential($user, 'api_token', (string) $issued->accessToken->getKey());

            return $issued;
        });

        return ApiResponse::success('Verifikasi administrator berhasil.', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'school_id' => $user->school_id,
                'role' => 'admin',
                'roles' => $user->userRoles()->with('role:id,name,slug')->get()->pluck('role'),
            ],
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'recovery_codes' => $result['recovery_codes'],
        ])->header('Cache-Control', 'no-store, private');
    }
}
