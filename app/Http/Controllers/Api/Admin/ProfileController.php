<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminAuditLogger;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProfileController extends Controller
{
    public function update(Request $request, AdminAuditLogger $audit): JsonResponse
    {
        $unexpected = array_diff(array_keys($request->all()), ['name']);
        if ($unexpected !== []) {
            throw ValidationException::withMessages([
                'profile' => 'Hanya nama yang dapat diubah melalui pengaturan profil administrator.',
            ]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);
        $user = DB::transaction(function () use ($request, $data, $audit): User {
            $locked = User::query()->lockForUpdate()->findOrFail($request->user()->id);
            $locked->update($data);
            $audit->record($locked, 'admin.profile.updated', 'success', 'user', $locked->id, metadata: ['reason_code' => 'PROFILE_NAME_UPDATE']);

            return $locked->fresh();
        });

        return ApiResponse::success('Profil administrator berhasil diperbarui.', [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
        ]);
    }
}
