<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\School;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class SchoolLookupController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $schools = School::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return ApiResponse::success('Daftar sekolah aktif berhasil diambil.', $schools);
    }
}
