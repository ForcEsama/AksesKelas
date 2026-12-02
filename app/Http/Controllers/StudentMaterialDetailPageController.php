<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentMaterialDetailPageController extends Controller
{
    public function __invoke(Request $request, int $material): View
    {
        return view('student.material-detail', [
            'studentName' => $request->user()->name,
            'materialId' => $material,
        ]);
    }
}
