<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDashboardData;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(AdminDashboardData $dashboard): JsonResponse
    {
        return ApiResponse::success(
            'Ringkasan dashboard admin berhasil diambil.',
            $dashboard->for(),
        );
    }
}
