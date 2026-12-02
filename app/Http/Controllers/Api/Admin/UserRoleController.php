<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\RoleAssignmentConflict;
use App\Http\Controllers\Controller;
use App\Http\Requests\ChangeUserRoleRequest;
use App\Models\User;
use App\Services\RoleAssignmentService;
use Illuminate\Http\JsonResponse;

class UserRoleController extends Controller
{
    public function update(
        ChangeUserRoleRequest $request,
        User $user,
        RoleAssignmentService $roles,
    ): JsonResponse {
        try {
            $changed = $roles->change(
                $user,
                $request->validated('role'),
                $request->user(),
                $request->validated('reason'),
            );
        } catch (RoleAssignmentConflict $exception) {
            return response()->json(['message' => $exception->getMessage()], 409);
        }

        return response()->json([
            'message' => $changed
                ? 'Role akun berhasil diubah. Semua sesi dan token lama telah dicabut.'
                : 'Akun sudah menggunakan role tersebut; tidak ada perubahan.',
            'data' => [
                'user_id' => $user->id,
                'role' => $request->validated('role'),
                'sessions_revoked' => $changed,
            ],
        ]);
    }
}
