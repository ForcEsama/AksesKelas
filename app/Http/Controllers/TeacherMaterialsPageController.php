<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherMaterialsPageController extends Controller
{
    /** Render the read-only materials list shell for a class route. */
    public function __invoke(Request $request, int $classId): View
    {
        return view('teacher.materials', [
            'teacher' => $request->user(),
            'classId' => $classId,
        ]);
    }
}
