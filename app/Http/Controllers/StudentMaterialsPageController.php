<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentMaterialsPageController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('student.materials', [
            'studentName' => $request->user()->name,
        ]);
    }
}
