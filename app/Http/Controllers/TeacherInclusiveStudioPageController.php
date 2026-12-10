<?php

namespace App\Http\Controllers;

use App\Services\LearningMaterialAccess;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TeacherInclusiveStudioPageController extends Controller
{
    public function __invoke(Request $request, LearningMaterialAccess $access): View
    {
        $mappings = $access->teacherMappings($request->user())
            ->with(['classroom:id,name,academic_year', 'subject:id,code,name'])
            ->orderBy('class_id')->orderBy('sort_order')->get(['id', 'class_id', 'subject_id']);

        return view('teacher.inclusive-studio', ['teacher' => $request->user(), 'mappings' => $mappings]);
    }
}
