<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherClassesPageController extends Controller
{
    /** Render the assigned-class page for the authenticated teacher. */
    public function __invoke(Request $request): View
    {
        return view('teacher.classes', ['teacher' => $request->user()]);
    }
}
