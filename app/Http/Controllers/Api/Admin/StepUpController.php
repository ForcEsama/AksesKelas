<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminStepUpService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class StepUpController extends Controller
{
    public function issue(Request $request, AdminStepUpService $stepUp): JsonResponse
    {
        $data = $request->validate([
            'action' => ['required', 'string', 'regex:/^[a-z][a-z0-9_.-]{2,99}$/'],
            'target_type' => ['nullable', 'string', 'max:100'],
            'target_id' => ['nullable', 'string', 'max:100'],
            'parameters' => ['sometimes', 'array', 'max:20'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'password' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'min:6', 'max:32'],
        ]);
        $encodedParameters = json_encode($data['parameters'] ?? [], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        abort_if(strlen($encodedParameters) > 8192, 422, 'Parameter otorisasi terlalu besar.');

        [$type, $identifier] = $this->credentialContext($request);
        $grant = $stepUp->issue(
            $request->user(),
            $type,
            $identifier,
            $data['action'],
            $data['target_type'] ?? null,
            $data['target_id'] ?? null,
            $data['parameters'] ?? [],
            $data['reason'],
            $data['password'],
            $data['code'],
        );

        return ApiResponse::success('Otorisasi ulang berlaku untuk tindakan yang ditentukan.', $grant)
            ->header('Cache-Control', 'no-store, private');
    }

    /** Resolve only the credential that authenticated the current request. */
    private function credentialContext(Request $request): array
    {
        $token = $request->user()->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            return ['api_token', (string) $token->getKey()];
        }

        return ['web_session', (string) $request->session()->getId()];
    }
}
