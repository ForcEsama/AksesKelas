<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TeacherDashboardData;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TeacherDashboardController extends Controller
{
    public function show(Request $request, TeacherDashboardData $dashboard): JsonResponse
    {
        return ApiResponse::success(
            'Ringkasan dashboard guru berhasil diambil.',
            $dashboard->for($request->user()),
        );
    }
}
