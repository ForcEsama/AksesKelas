<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);
        $request->user()->update($data);

        return ApiResponse::success('Profil administrator berhasil diperbarui.', [
            'id' => $request->user()->id,
            'name' => $request->user()->fresh()->name,
            'email' => $request->user()->email,
        ]);
    }
}
