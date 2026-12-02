<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\MyClassDataConflict;
use App\Http\Controllers\Controller;
use App\Services\StudentDashboardData;
use App\Services\StudentMyClassData;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentDashboardController extends Controller
{
    public function show(
        Request $request,
        StudentDashboardData $dashboard,
        StudentMyClassData $myClassData,
    ): JsonResponse {
        try {
            return ApiResponse::success(
                'Dashboard siswa berhasil diambil.',
                $dashboard->for($request->user(), $myClassData),
            );
        } catch (MyClassDataConflict $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }
    }
}
