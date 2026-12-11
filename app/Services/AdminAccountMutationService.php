<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

class AdminAccountMutationService
{
    public function __construct(
        private readonly AdminStepUpService $stepUp,
        private readonly AdminAuditLogger $audit,
        private readonly AccountAccessRevoker $accessRevoker,
    ) {}

    public function authorize(
        Request $request,
        string $grant,
        string $action,
        string $targetType,
        int|string $targetId,
        array $parameters,
    ): void {
        $token = $request->user()->currentAccessToken();
        $type = $token instanceof PersonalAccessToken ? 'api_token' : 'web_session';
        $identifier = $token instanceof PersonalAccessToken
            ? (string) $token->getKey()
            : (string) $request->session()->getId();

        $this->stepUp->consume(
            $request->user(),
            $type,
            $identifier,
            $grant,
            $action,
            $targetType,
            $targetId,
            $parameters,
        );
    }

    public function record(Request $request, string $action, User $target): void
    {
        $this->audit->record(
            $request->user(),
            $action,
            'success',
            'user',
            $target->id,
            metadata: ['reason_code' => $action === 'admin.user.created' ? 'ACCOUNT_CREATION' : 'ACCOUNT_DETAILS_CHANGE'],
        );
    }

    public function revokeCredentials(User $user): void
    {
        $this->accessRevoker->revoke($user);
    }
}
