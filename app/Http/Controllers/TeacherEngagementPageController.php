<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherEngagementPageController extends Controller
{
    public function studentProgress(Request $request): View
    {
        return view('teacher.student-progress', [
            'teacherName' => $request->user()->name,
        ]);
    }

    public function notifications(Request $request): View
    {
        return view('teacher.notifications', [
            'teacherName' => $request->user()->name,
        ]);
    }

    public function administratorTransfer(Request $request): View
    {
        return view('teacher.administrator-transfer', [
            'teacherName' => $request->user()->name,
        ]);
    }

    public function profile(Request $request): View
    {
        return view('teacher.profile', [
            'teacherName' => $request->user()->name,
        ]);
    }
}
