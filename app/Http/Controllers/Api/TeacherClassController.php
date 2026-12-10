<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\LearningMaterialAccess;
use App\Support\ApiResponse;
use Illuminate\Http\Request;

class TeacherClassController extends Controller
{
    public function materialMappings(Request $request, LearningMaterialAccess $access)
    {
        $items = $access->teacherMappings($request->user())
            ->with(['classroom:id,name', 'subject:id,code,name'])
            ->orderBy('class_id')->orderBy('sort_order')->get(['id', 'class_id', 'subject_id'])
            ->map(static fn ($mapping): array => [
                'id' => $mapping->id,
                'class_id' => $mapping->class_id,
                'class_name' => $mapping->classroom?->name,
                'subject' => $mapping->subject?->name,
            ]);

        return ApiResponse::success('Daftar kelas dan mata pelajaran yang ditugaskan berhasil diambil.', $items);
    }

    // Menampilkan kelas yang ditugaskan kepada Guru yang login
    public function index(Request $request)
    {
        $teacher = $request->user();
        $school = $teacher->school;
        $academicYear = $school?->currentAcademicYear;

        if (! $school?->is_active || ! $academicYear?->is_active) {
            return ApiResponse::success(
                'Guru belum memiliki kelas pada tahun ajaran berjalan.',
                [],
            );
        }

        $classes = $teacher->teachingClasses()
            ->where('classes.is_active', true)
            ->where('classes.school_id', $school->id)
            ->where('classes.academic_year_id', $academicYear->id)
            ->where('classes.academic_year', $academicYear->name)
            ->wherePivot('is_active', true)
            ->wherePivot('school_id', $school->id)
            ->wherePivot('academic_year_id', $academicYear->id)
            ->wherePivot('academic_year', $academicYear->name)
            ->wherePivot('academic_year', function ($query) {
                $query->select('academic_year')
                    ->from('classes')
                    ->whereColumn('classes.id', 'class_members.class_id');
            })
            ->with('school:id,name')
            ->orderBy('classes.name')
            ->get();

        return ApiResponse::success(
            'Daftar kelas yang ditugaskan berhasil diambil.',
            $classes,
        );
    }
}
