<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\MyClassDataConflict;
use App\Http\Controllers\Controller;
use App\Services\StudentMyClassData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudentMyClassController extends Controller
{
    public function show(Request $request, StudentMyClassData $myClass): JsonResponse
    {
        try {
            $data = $myClass->for($request->user());
        } catch (MyClassDataConflict $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
                'data' => null,
            ], 409);
        }

        return response()->json([
            'message' => $data['class'] === null
                ? 'Siswa belum memiliki kelas aktif.'
                : 'Kelas siswa berhasil diambil.',
            'data' => $data,
        ], 200);
    }
}
