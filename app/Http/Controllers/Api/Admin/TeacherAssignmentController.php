<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassMember;
use App\Models\ClassRoom;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeacherAssignmentController extends Controller
{
    // Menampilkan daftar Guru pada suatu kelas
    public function index(ClassRoom $class)
    {
        $teachers = $class->teachers()
            ->where('users.is_active', true)
            ->wherePivot('is_active', true)
            ->orderBy('users.name')
            ->get();

        return response()->json([
            'message' => 'Daftar Guru kelas berhasil diambil.',
            'data' => $teachers,
        ], 200);
    }

    // Menugaskan Guru ke kelas
    public function store(Request $request, ClassRoom $class)
    {
        $validated = $request->validate([
            'teacher_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],
        ]);

        $result = DB::transaction(function () use ($validated, $class): array {
            $lockedClass = ClassRoom::whereKey($class->id)->lockForUpdate()->firstOrFail();
            $teacher = User::whereKey($validated['teacher_id'])->lockForUpdate()->firstOrFail();

            if (! $lockedClass->is_active) {
                return ['status' => 422, 'message' => 'Kelas tidak aktif.'];
            }

            if (! $lockedClass->academic_year_id || ! $lockedClass->academicYear?->is_active) {
                return ['status' => 409, 'message' => 'Tahun ajaran kelas belum terhubung.'];
            }

            if (! $teacher->hasRole('teacher')) {
                return ['status' => 422, 'message' => 'Pengguna yang dipilih bukan Guru.'];
            }

            if (! $teacher->is_active) {
                return ['status' => 422, 'message' => 'Akun Guru tidak aktif.'];
            }

            if ($teacher->school_id !== $lockedClass->school_id) {
                return ['status' => 422, 'message' => 'Guru dan kelas harus berasal dari sekolah yang sama.'];
            }

            $membership = ClassMember::where('class_id', $lockedClass->id)
                ->where('user_id', $teacher->id)
                ->where('member_role', 'teacher')
                ->where('academic_year', $lockedClass->academic_year)
                ->lockForUpdate()
                ->first();

            if ($membership?->is_active) {
                return ['status' => 409, 'message' => 'Guru sudah ditugaskan pada kelas ini.'];
            }

            if ($membership) {
                $membership->update([
                    'school_id' => $lockedClass->school_id,
                    'academic_year_id' => $lockedClass->academic_year_id,
                    'is_active' => true,
                    'joined_at' => now(),
                    'left_at' => null,
                ]);
            } else {
                $membership = ClassMember::create([
                    'class_id' => $lockedClass->id,
                    'school_id' => $lockedClass->school_id,
                    'user_id' => $teacher->id,
                    'member_role' => 'teacher',
                    'academic_year' => $lockedClass->academic_year,
                    'academic_year_id' => $lockedClass->academic_year_id,
                    'is_active' => true,
                    'joined_at' => now(),
                    'left_at' => null,
                ]);
            }

            return [
                'status' => $membership->wasRecentlyCreated ? 201 : 200,
                'message' => 'Guru berhasil ditugaskan ke kelas.',
                'data' => $membership->load('user:id,name,email'),
            ];
        });

        if ($result['status'] >= 400) {
            return response()->json(['message' => $result['message']], $result['status']);
        }

        return response()->json([
            'message' => $result['message'],
            'data' => $result['data'],
        ], $result['status']);
    }

    // Mengakhiri penugasan Guru tanpa menghapus riwayat
    public function destroy(ClassRoom $class, User $teacher)
    {
        $membership = DB::transaction(function () use ($class, $teacher): ?ClassMember {
            ClassRoom::whereKey($class->id)->lockForUpdate()->firstOrFail();
            User::whereKey($teacher->id)->lockForUpdate()->firstOrFail();

            $membership = ClassMember::where('class_id', $class->id)
                ->where('user_id', $teacher->id)
                ->where('member_role', 'teacher')
                ->where('academic_year', $class->academic_year)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($membership) {
                $membership->update([
                    'is_active' => false,
                    'left_at' => now(),
                ]);
            }

            return $membership;
        });

        if (! $membership) {
            return response()->json([
                'message' => 'Penugasan Guru aktif tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'message' => 'Penugasan Guru berhasil diakhiri.',
            'data' => $membership->fresh()->load('user:id,name,email'),
        ], 200);
    }
}
