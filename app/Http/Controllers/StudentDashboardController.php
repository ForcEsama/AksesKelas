<?php

namespace App\Http\Controllers;

use App\Services\StudentDashboardData;
use App\Services\StudentMyClassData;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentDashboardController extends Controller
{
    public function __invoke(
        Request $request,
        StudentDashboardData $dashboard,
        StudentMyClassData $myClassData,
    ): View {
        return view('student.dashboard', [
            'dashboard' => $dashboard->for($request->user(), $myClassData),
        ]);
    }
}
