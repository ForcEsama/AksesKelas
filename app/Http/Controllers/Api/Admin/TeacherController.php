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
use Illuminate\Validation\Rule;

class TeacherController extends Controller
{
    private function ensureTeacher(User $teacher): void
    {
        abort_unless(
            $teacher->hasRole('teacher'),
            404,
            'Data Guru tidak ditemukan.'
        );
    }

    public function index(Request $request)
    {
        $validated = $request->validate([
            'school_id' => ['nullable', 'integer', 'exists:schools,id'],
            'is_active' => ['nullable', 'boolean'],
            'search' => ['sometimes', 'string', 'max:120'],
            'class_id' => ['sometimes', 'integer', 'exists:classes,id'],
            'subject_id' => ['sometimes', 'integer', 'exists:subjects,id'],
            'academic_year' => ['sometimes', 'string', 'regex:/^\\d{4}\\/\\d{4}$/'],
        ]);

        $teachers = User::query()
            ->whereHas('userRoles.role', function ($query) {
                $query->where('slug', 'teacher');
            })
            ->with('school:id,name')
            ->when(
                isset($validated['school_id']),
                function ($query) use ($validated) {
                    $query->where('school_id', $validated['school_id']);
                }
            )
            ->when(
                isset($validated['is_active']),
                function ($query) use ($validated) {
                    $query->where('is_active', $validated['is_active']);
                }
            )
            ->when(isset($validated['search']), fn ($query) => $query->where(function ($search) use ($validated): void {
                $search->where('name', 'like', '%'.$validated['search'].'%')
                    ->orWhere('email', 'like', '%'.$validated['search'].'%');
            }))
            ->when(isset($validated['class_id']) || isset($validated['subject_id']) || isset($validated['academic_year']), fn ($query) => $query->whereHas('classMemberships', function ($membership) use ($validated): void {
                $membership->where('member_role', 'teacher')->where('is_active', true)
                    ->when(isset($validated['class_id']), fn ($membership) => $membership->where('class_id', $validated['class_id']))
                    ->when(isset($validated['academic_year']), fn ($membership) => $membership->where('academic_year', $validated['academic_year']))
                    ->when(isset($validated['subject_id']), fn ($membership) => $membership->whereHas('classroom.subjects', fn ($subjects) => $subjects->where('subjects.id', $validated['subject_id'])->where('class_subjects.is_active', true)));
            }))
            ->orderBy('name')
            ->paginate(15);

        return response()->json([
            'message' => 'Daftar Guru berhasil diambil.',
            'data' => $teachers,
        ], 200);
    }

    public function store(Request $request, RoleAssignmentService $roleAssignments)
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
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                'unique:users,email',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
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

        $teacher = DB::transaction(function () use ($validated, $request, $roleAssignments) {
            $user = User::create([
                'school_id' => $validated['school_id'],
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'is_active' => true,
            ]);

            $roleAssignments->change($user, 'teacher', $request->user(), 'initial_teacher_account');

            return $user;
        });

        $teacher->load('school:id,name');

        return response()->json([
            'message' => 'Akun Guru berhasil dibuat.',
            'data' => $teacher,
        ], 201);
    }

    public function show(User $teacher)
    {
        $this->ensureTeacher($teacher);

        $teacher->load([
            'school:id,name',
            'userRoles.role',
            'teachingClasses:id,school_id,name,grade_level,academic_year',
        ]);

        return response()->json([
            'message' => 'Detail Guru berhasil diambil.',
            'data' => $teacher,
        ], 200);
    }

    public function update(Request $request, User $teacher)
    {
        $this->ensureTeacher($teacher);

        $validated = $request->validate([
            'school_id' => [
                'required',
                'integer',
                'exists:schools,id',
            ],
            'name' => [
                'required',
                'string',
                'max:255',
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($teacher->id),
            ],
            'password' => [
                'nullable',
                'string',
                'min:8',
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

        if (
            (int) $validated['school_id'] !== (int) $teacher->school_id
            && $teacher->classMemberships()->exists()
        ) {
            return response()->json([
                'message' => 'Sekolah akun tidak dapat diubah karena riwayat keanggotaan kelas masih tersimpan.',
            ], 409);
        }

        $teacher->school_id = $validated['school_id'];
        $teacher->name = $validated['name'];
        $teacher->email = $validated['email'];

        if (! empty($validated['password'])) {
            $teacher->password = $validated['password'];
        }

        $teacher->save();

        return response()->json([
            'message' => 'Data Guru berhasil diperbarui.',
            'data' => $teacher->fresh()->load('school:id,name'),
        ], 200);
    }

    public function destroy(User $teacher, AccountAccessRevoker $accessRevoker)
    {
        $this->ensureTeacher($teacher);

        if (! $teacher->is_active) {
            return response()->json([
                'message' => 'Akun Guru sudah tidak aktif.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($teacher, $accessRevoker): void {
                $locked = User::query()->lockForUpdate()->findOrFail($teacher->id);
                $locked->update(['is_active' => false]);
                $accessRevoker->revoke($locked);
            });
        } catch (SessionRevocationUnavailable $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return response()->json([
            'message' => 'Akun Guru berhasil dinonaktifkan.',
        ], 200);
    }

    public function activate(User $teacher, AccountAccessRevoker $accessRevoker)
    {
        $this->ensureTeacher($teacher);

        if ($teacher->is_active) {
            return response()->json([
                'message' => 'Akun Guru sudah aktif.',
            ], 422);
        }

        try {
            DB::transaction(function () use ($teacher, $accessRevoker): void {
                $locked = User::query()->lockForUpdate()->findOrFail($teacher->id);
                $accessRevoker->revoke($locked);
                $locked->update(['is_active' => true]);
            });
        } catch (SessionRevocationUnavailable $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return response()->json([
            'message' => 'Akun Guru berhasil diaktifkan kembali.',
            'data' => $teacher->fresh()->load('school:id,name'),
        ], 200);
    }
}
