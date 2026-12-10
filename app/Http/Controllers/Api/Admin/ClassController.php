<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\ClassRoom;
use App\Models\School;
use Illuminate\Http\Request;

class ClassController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'school_id' => ['sometimes', 'integer', 'exists:schools,id'],
            'academic_year' => [
                'nullable',
                'string',
                'regex:/^\d{4}\/\d{4}$/',
            ],
            'is_active' => ['sometimes', 'boolean'],
            'search' => ['sometimes', 'string', 'max:120'],
        ]);

        $classes = ClassRoom::with('school:id,name')
            ->when(
                isset($validated['academic_year']),
                function ($query) use ($validated) {
                    $query->where(
                        'academic_year',
                        $validated['academic_year']
                    );
                }
            )
            ->when(isset($validated['school_id']), fn ($query) => $query->where('school_id', $validated['school_id']))
            ->when(isset($validated['is_active']), fn ($query) => $query->where('is_active', $validated['is_active']))
            ->when(isset($validated['search']), fn ($query) => $query->where(function ($search) use ($validated): void {
                $search->where('name', 'like', '%'.$validated['search'].'%')
                    ->orWhere('grade_level', 'like', '%'.$validated['search'].'%');
            }))
            ->orderBy('name')
            ->paginate(15);

        return response()->json([
            'message' => 'Daftar kelas berhasil diambil.',
            'data' => $classes,
        ], 200);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'school_id' => [
                'required',
                'integer',
                'exists:schools,id',
            ],
            'name' => [
                'required',
                'string',
                'max:100',
            ],
            'grade_level' => [
                'required',
                'string',
                'max:30',
            ],
            'academic_year' => [
                'required',
                'string',
                'regex:/^\d{4}\/\d{4}$/',
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $school = School::where('id', $validated['school_id'])
            ->where('is_active', true)
            ->first();

        if (! $school) {
            return response()->json([
                'message' => 'Sekolah tidak ditemukan atau tidak aktif.',
            ], 422);
        }

        $academicYear = AcademicYear::where('school_id', $school->id)
            ->where('name', $validated['academic_year'])
            ->where('is_active', true)
            ->first();

        if (! $academicYear) {
            return response()->json([
                'message' => 'Tahun ajaran belum terdaftar untuk sekolah tersebut.',
            ], 422);
        }

        $existingClass = ClassRoom::where(
            'school_id',
            $validated['school_id']
        )
            ->where('name', $validated['name'])
            ->where('academic_year', $validated['academic_year'])
            ->exists();

        if ($existingClass) {
            return response()->json([
                'message' => 'Nama kelas sudah digunakan pada tahun ajaran tersebut.',
            ], 422);
        }

        $class = ClassRoom::create([
            'school_id' => $validated['school_id'],
            'name' => $validated['name'],
            'grade_level' => $validated['grade_level'],
            'academic_year' => $validated['academic_year'],
            'academic_year_id' => $academicYear->id,
            'description' => $validated['description'] ?? null,
            'is_active' => true,
        ]);

        return response()->json([
            'message' => 'Kelas berhasil dibuat.',
            'data' => $class,
        ], 201);
    }

    public function show(ClassRoom $class)
    {
        $class->load('school:id,name');

        return response()->json([
            'message' => 'Detail kelas berhasil diambil.',
            'data' => $class,
        ], 200);
    }

    public function update(Request $request, ClassRoom $class)
    {
        $validated = $request->validate([
            'school_id' => [
                'required',
                'integer',
                'exists:schools,id',
            ],
            'name' => [
                'required',
                'string',
                'max:100',
            ],
            'grade_level' => [
                'required',
                'string',
                'max:30',
            ],
            'academic_year' => [
                'required',
                'string',
                'regex:/^\d{4}\/\d{4}$/',
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $school = School::where('id', $validated['school_id'])
            ->where('is_active', true)
            ->first();

        if (! $school) {
            return response()->json([
                'message' => 'Sekolah tidak ditemukan atau tidak aktif.',
            ], 422);
        }

        $academicYear = AcademicYear::where('school_id', $school->id)
            ->where('name', $validated['academic_year'])
            ->where('is_active', true)
            ->first();

        if (! $academicYear) {
            return response()->json([
                'message' => 'Tahun ajaran belum terdaftar untuk sekolah tersebut.',
            ], 422);
        }

        $yearOrSchoolChanged =
            (int) $class->school_id !== (int) $school->id
            || (int) $class->academic_year_id !== (int) $academicYear->id;

        if (
            $yearOrSchoolChanged
            && ($class->members()->exists() || $class->subjects()->exists())
        ) {
            return response()->json([
                'message' => 'Sekolah atau tahun ajaran kelas tidak dapat dipindahkan setelah memiliki anggota atau mata pelajaran.',
            ], 409);
        }

        $duplicate = ClassRoom::where(
            'school_id',
            $validated['school_id']
        )
            ->where('name', $validated['name'])
            ->where('academic_year', $validated['academic_year'])
            ->where('id', '!=', $class->id)
            ->exists();

        if ($duplicate) {
            return response()->json([
                'message' => 'Nama kelas sudah digunakan pada tahun ajaran tersebut.',
            ], 422);
        }

        $class->update([
            'school_id' => $validated['school_id'],
            'name' => $validated['name'],
            'grade_level' => $validated['grade_level'],
            'academic_year' => $validated['academic_year'],
            'academic_year_id' => $academicYear->id,
            'description' => $validated['description'] ?? null,
        ]);

        return response()->json([
            'message' => 'Kelas berhasil diperbarui.',
            'data' => $class->fresh(),
        ], 200);
    }

    public function destroy(ClassRoom $class)
    {
        if (! $class->is_active) {
            return response()->json([
                'message' => 'Kelas sudah tidak aktif.',
            ], 422);
        }

        $class->update([
            'is_active' => false,
        ]);

        return response()->json([
            'message' => 'Kelas berhasil dinonaktifkan.',
            'data' => $class->fresh(),
        ], 200);
    }
}
