<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentAssignmentController extends Controller
{
    /**
     * Menampilkan daftar siswa aktif dalam suatu kelas.
     */
    public function index(ClassRoom $class)
    {
        $members = ClassMember::with('user:id,name,email')
            ->where('class_id', $class->id)
            ->where('member_role', 'student')
            ->where('is_active', true)
            ->orderBy('joined_at')
            ->get();

        return response()->json([
            'message' => 'Daftar siswa berhasil diambil.',
            'data' => $members,
        ]);
    }

    /**
     * Memasukkan siswa ke kelas.
     */
    public function store(Request $request, ClassRoom $class)
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $result = DB::transaction(function () use ($validated, $class) {
            $student = User::whereKey($validated['student_id'])
                ->lockForUpdate()
                ->firstOrFail();

            if (! $student->hasRole('student')) {
                return [
                    'status' => 422,
                    'message' => 'Pengguna yang dipilih bukan siswa.',
                ];
            }

            if (! $student->is_active) {
                return [
                    'status' => 422,
                    'message' => 'Akun siswa sedang tidak aktif.',
                ];
            }

            if (! $class->is_active) {
                return [
                    'status' => 422,
                    'message' => 'Kelas sedang tidak aktif.',
                ];
            }

            if (! $class->academic_year_id || ! $class->academicYear?->is_active) {
                return [
                    'status' => 409,
                    'message' => 'Tahun ajaran kelas belum terhubung.',
                ];
            }

            if ($student->school_id !== $class->school_id) {
                return [
                    'status' => 422,
                    'message' => 'Siswa dan kelas harus berasal dari sekolah yang sama.',
                ];
            }

            $activeMembership = ClassMember::where('user_id', $student->id)
                ->where('member_role', 'student')
                ->where('academic_year', $class->academic_year)
                ->where('is_active', true)
                ->first();

            if ($activeMembership) {
                return [
                    'status' => 409,
                    'message' => $activeMembership->class_id == $class->id
                        ? 'Siswa sudah terdaftar di kelas ini.'
                        : 'Siswa sudah memiliki kelas aktif pada tahun ajaran ini. Gunakan fitur pindah kelas.',
                ];
            }

            $membership = ClassMember::where('class_id', $class->id)
                ->where('user_id', $student->id)
                ->where('academic_year', $class->academic_year)
                ->where('member_role', 'student')
                ->first();

            if ($membership) {
                $membership->update([
                    'school_id' => $class->school_id,
                    'academic_year_id' => $class->academic_year_id,
                    'is_active' => true,
                    'joined_at' => now(),
                    'left_at' => null,
                ]);
            } else {
                $membership = ClassMember::create([
                    'class_id' => $class->id,
                    'school_id' => $class->school_id,
                    'user_id' => $student->id,
                    'member_role' => 'student',
                    'academic_year' => $class->academic_year,
                    'academic_year_id' => $class->academic_year_id,
                    'is_active' => true,
                    'joined_at' => now(),
                ]);
            }

            return [
                'status' => 201,
                'message' => 'Siswa berhasil dimasukkan ke kelas.',
                'data' => $membership->load('user:id,name,email'),
            ];
        });

        return response()->json(
            $result,
            $result['status']
        );
    }

    /**
     * Memindahkan siswa ke kelas lain tanpa menghapus riwayat.
     */
    public function transfer(Request $request, User $student)
    {
        $validated = $request->validate([
            'class_id' => ['required', 'integer', 'exists:classes,id'],
        ]);

        $result = DB::transaction(function () use ($validated, $student) {
            $student = User::whereKey($student->id)
                ->lockForUpdate()
                ->firstOrFail();

            $targetClass = ClassRoom::findOrFail($validated['class_id']);

            if (! $student->hasRole('student')) {
                return [
                    'status' => 422,
                    'message' => 'Pengguna yang dipilih bukan siswa.',
                ];
            }

            if (! $student->is_active) {
                return [
                    'status' => 422,
                    'message' => 'Akun siswa sedang tidak aktif.',
                ];
            }

            if (! $targetClass->is_active) {
                return [
                    'status' => 422,
                    'message' => 'Kelas tujuan sedang tidak aktif.',
                ];
            }

            if (! $targetClass->academic_year_id || ! $targetClass->academicYear?->is_active) {
                return [
                    'status' => 409,
                    'message' => 'Tahun ajaran kelas tujuan belum terhubung.',
                ];
            }

            if ($student->school_id !== $targetClass->school_id) {
                return [
                    'status' => 422,
                    'message' => 'Siswa dan kelas tujuan harus berasal dari sekolah yang sama.',
                ];
            }

            $oldMembership = ClassMember::where('user_id', $student->id)
                ->where('member_role', 'student')
                ->where('academic_year', $targetClass->academic_year)
                ->where('is_active', true)
                ->first();

            if ($oldMembership && $oldMembership->class_id == $targetClass->id) {
                return [
                    'status' => 409,
                    'message' => 'Siswa sudah berada di kelas tujuan.',
                ];
            }

            if ($oldMembership) {
                $oldMembership->update([
                    'is_active' => false,
                    'left_at' => now(),
                ]);
            }

            $newMembership = ClassMember::where('class_id', $targetClass->id)
                ->where('user_id', $student->id)
                ->where('academic_year', $targetClass->academic_year)
                ->where('member_role', 'student')
                ->first();

            if ($newMembership) {
                $newMembership->update([
                    'school_id' => $targetClass->school_id,
                    'academic_year_id' => $targetClass->academic_year_id,
                    'is_active' => true,
                    'joined_at' => now(),
                    'left_at' => null,
                ]);
            } else {
                $newMembership = ClassMember::create([
                    'class_id' => $targetClass->id,
                    'school_id' => $targetClass->school_id,
                    'user_id' => $student->id,
                    'member_role' => 'student',
                    'academic_year' => $targetClass->academic_year,
                    'academic_year_id' => $targetClass->academic_year_id,
                    'is_active' => true,
                    'joined_at' => now(),
                ]);
            }

            return [
                'status' => 200,
                'message' => 'Siswa berhasil dipindahkan. Riwayat kelas sebelumnya tetap tersimpan.',
                'data' => $newMembership->load('user:id,name,email'),
            ];
        });

        return response()->json(
            $result,
            $result['status']
        );
    }
}
