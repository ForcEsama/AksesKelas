<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class StudentRecommendationsPageController extends Controller
{
    public function __invoke(): View
    {
        return view('student.recommendations');
    }
}
