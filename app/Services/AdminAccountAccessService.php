<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\PersonalAccessToken;

class AdminAccountAccessService
{
    public function __construct(
        private readonly AdminStepUpService $stepUp,
        private readonly AccountAccessRevoker $accessRevoker,
        private readonly AdminAuditLogger $audit,
    ) {}

    /** Change Student or Teacher access only after a credential-bound, single-use Admin grant. */
    public function change(Request $request, User $target, string $expectedRole, bool $active, string $reasonCode, string $grant): User
    {
        abort_unless(in_array($expectedRole, ['student', 'teacher'], true) && $target->hasRole($expectedRole), 404);
        $user = $request->user();
        $parameters = ['confirmed' => true, 'reason_code' => $reasonCode];
        $token = $user->currentAccessToken();
        $credentialType = $token instanceof PersonalAccessToken ? 'api_token' : 'web_session';
        $credentialIdentifier = $token instanceof PersonalAccessToken
            ? (string) $token->getKey()
            : (string) $request->session()->getId();

        return DB::transaction(function () use ($target, $expectedRole, $active, $reasonCode, $grant, $user, $parameters, $credentialType, $credentialIdentifier): User {
            $locked = User::query()->lockForUpdate()->findOrFail($target->getKey());
            abort_unless($locked->hasRole($expectedRole), 404);
            $action = $active ? 'user_access.activate' : 'user_access.deactivate';
            $this->stepUp->consume(
                $user,
                $credentialType,
                $credentialIdentifier,
                $grant,
                $action,
                'user',
                $locked->getKey(),
                $parameters,
            );

            $before = (bool) $locked->is_active;
            if ($before !== $active) {
                $this->accessRevoker->revoke($locked);
                $locked->update(['is_active' => $active]);
            }

            $this->audit->record($user, $action, $before === $active ? 'noop' : 'success', 'user', $locked->getKey(), metadata: [
                'status_before' => $before ? 'active' : 'inactive',
                'status_after' => $active ? 'active' : 'inactive',
                'reason_code' => $reasonCode,
            ]);

            return $locked->fresh();
        });
    }
}
