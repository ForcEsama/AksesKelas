<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentMyClassPageController extends Controller
{
    public function __invoke(Request $request): View
    {
        return view('student.my-class', [
            'studentName' => $request->user()->name,
        ]);
    }
}
