<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherClassesPageController extends Controller
{
    /** Render the assigned-class page for the authenticated teacher. */
    public function __invoke(Request $request): View
    {
        $intent = $request->query('intent');
        $allowedIntents = ['materials', 'create', 'draft', 'published'];

        return view('teacher.classes', [
            'teacher' => $request->user(),
            'materialIntent' => in_array($intent, $allowedIntents, true) ? $intent : null,
        ]);
    }
}
