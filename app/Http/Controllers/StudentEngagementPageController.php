<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentEngagementPageController extends Controller
{
    public function progress(Request $request): View
    {
        return view('student.progress', [
            'studentName' => $request->user()->name,
        ]);
    }

    public function bookmarks(Request $request): View
    {
        return view('student.bookmarks', [
            'studentName' => $request->user()->name,
        ]);
    }

    public function notifications(Request $request): View
    {
        return view('student.notifications', [
            'studentName' => $request->user()->name,
        ]);
    }

    public function profile(Request $request): View
    {
        return view('student.profile', [
            'studentName' => $request->user()->name,
        ]);
    }
}
