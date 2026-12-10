<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\SessionRevocationUnavailable;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;
use App\Services\AccountAccessRevoker;
use App\Services\RoleAssignmentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StudentController extends Controller
{
    public function index(Request $request)
    {
        $filters = $request->validate([
            'school_id' => ['sometimes', 'integer', 'exists:schools,id'],
            'is_active' => ['sometimes', 'boolean'],
            'search' => ['sometimes', 'string', 'max:120'],
            'class_id' => ['sometimes', 'integer', 'exists:classes,id'],
            'academic_year' => ['sometimes', 'string', 'regex:/^\\d{4}\\/\\d{4}$/'],
            'placement' => ['sometimes', 'in:assigned,unassigned'],
        ]);

        $students = User::whereHas('userRoles.role', function ($query) {
            $query->where('slug', 'student');
        })
            ->with(['school:id,name', 'userRoles.role:id,name,slug'])
            ->when(isset($filters['school_id']), fn ($query) => $query->where('school_id', $filters['school_id']))
            ->when(isset($filters['is_active']), fn ($query) => $query->where('is_active', $filters['is_active']))
            ->when(isset($filters['search']), fn ($query) => $query->where(function ($search) use ($filters): void {
                $search->where('name', 'like', '%'.$filters['search'].'%')
                    ->orWhere('email', 'like', '%'.$filters['search'].'%');
            }))
            ->when(($filters['placement'] ?? null) !== 'unassigned' && (isset($filters['class_id']) || isset($filters['academic_year']) || ($filters['placement'] ?? null) === 'assigned'), fn ($query) => $query->whereHas('classMemberships', function ($membership) use ($filters): void {
                $membership->where('member_role', 'student')->where('is_active', true)
                    ->when(isset($filters['class_id']), fn ($membership) => $membership->where('class_id', $filters['class_id']))
                    ->when(isset($filters['academic_year']), fn ($membership) => $membership->where('academic_year', $filters['academic_year']));
            }))
            ->when(($filters['placement'] ?? null) === 'unassigned', fn ($query) => $query->whereDoesntHave('classMemberships', function ($membership) use ($filters): void {
                $membership->where('member_role', 'student')->where('is_active', true)
                    ->when(isset($filters['class_id']), fn ($membership) => $membership->where('class_id', $filters['class_id']))
                    ->when(isset($filters['academic_year']), fn ($membership) => $membership->where('academic_year', $filters['academic_year']));
            }))
            ->orderBy('name')
            ->paginate(15);

        return response()->json([
            'message' => 'Daftar Siswa berhasil diambil.',
            'data' => $students,
        ]);
    }

    public function store(Request $request, RoleAssignmentService $roleAssignments)
    {
        $validated = $request->validate([
            'school_id' => ['required', 'exists:schools,id'],
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $school = School::where('id', $validated['school_id'])
            ->where('is_active', true)
            ->first();

        if (! $school) {
            return response()->json([
                'message' => 'Sekolah tidak ditemukan atau tidak aktif.',
            ], 422);
        }

        $student = DB::transaction(function () use ($validated, $request, $roleAssignments) {
            $student = User::create([
                'school_id' => $validated['school_id'],
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'is_active' => true,
            ]);

            $roleAssignments->change($student, 'student', $request->user(), 'initial_student_account');

            return $student;
        });

        return response()->json([
            'message' => 'Akun Siswa berhasil dibuat.',
            'data' => $student->load('school:id,name', 'userRoles.role:id,name,slug'),
        ], 201);
    }

    public function show(User $student)
    {
        if (! $student->hasRole('student')) {
            return response()->json([
                'message' => 'Pengguna tersebut bukan akun Siswa.',
            ], 404);
        }

        $student->load([
            'school:id,name',
            'userRoles.role:id,name,slug',
            'studentClasses',
        ]);

        return response()->json([
            'message' => 'Detail Siswa berhasil diambil.',
            'data' => $student,
        ]);
    }

    public function update(Request $request, User $student)
    {
        if (! $student->hasRole('student')) {
            return response()->json([
                'message' => 'Pengguna tersebut bukan akun Siswa.',
            ], 404);
        }

        $validated = $request->validate([
            'school_id' => ['sometimes', 'required', 'exists:schools,id'],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'email' => [
                'sometimes',
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($student->id),
            ],
            'password' => ['sometimes', 'required', 'string', 'min:8'],
        ]);

        if (isset($validated['school_id'])) {
            $school = School::where('id', $validated['school_id'])
                ->where('is_active', true)
                ->first();

            if (! $school) {
                return response()->json([
                    'message' => 'Sekolah tidak ditemukan atau tidak aktif.',
                ], 422);
            }

            if (
                (int) $validated['school_id'] !== (int) $student->school_id
                && $student->classMemberships()->exists()
            ) {
                return response()->json([
                    'message' => 'Sekolah akun tidak dapat diubah karena riwayat keanggotaan kelas masih tersimpan.',
                ], 409);
            }
        }

        if (isset($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        }

        $student->update($validated);

        return response()->json([
            'message' => 'Data Siswa berhasil diperbarui.',
            'data' => $student->fresh()->load('school:id,name'),
        ]);
    }

    public function destroy(User $student, AccountAccessRevoker $accessRevoker)
    {
        if (! $student->hasRole('student')) {
            return response()->json([
                'message' => 'Pengguna tersebut bukan akun Siswa.',
            ], 404);
        }

        if (! $student->is_active) {
            return response()->json([
                'message' => 'Akun Siswa sudah tidak aktif.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($student, $accessRevoker): void {
                $locked = User::query()->lockForUpdate()->findOrFail($student->id);
                $locked->update(['is_active' => false]);
                $accessRevoker->revoke($locked);
            });
        } catch (SessionRevocationUnavailable $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return response()->json([
            'message' => 'Akun Siswa berhasil dinonaktifkan.',
        ]);
    }

    public function activate(User $student, AccountAccessRevoker $accessRevoker)
    {
        if (! $student->hasRole('student')) {
            return response()->json([
                'message' => 'Pengguna tersebut bukan akun Siswa.',
            ], 404);
        }

        if ($student->is_active) {
            return response()->json([
                'message' => 'Akun Siswa sudah aktif.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($student, $accessRevoker): void {
                $locked = User::query()->lockForUpdate()->findOrFail($student->id);
                $accessRevoker->revoke($locked);
                $locked->update(['is_active' => true]);
            });
        } catch (SessionRevocationUnavailable $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return response()->json([
            'message' => 'Akun Siswa berhasil diaktifkan.',
            'data' => $student->fresh(),
        ]);
    }
}
