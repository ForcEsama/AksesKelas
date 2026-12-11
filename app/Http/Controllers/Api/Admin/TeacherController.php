<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\SessionRevocationUnavailable;
use App\Http\Controllers\Controller;
use App\Models\School;
use App\Models\User;
use App\Services\AdminAccountAccessService;
use App\Services\AdminAccountMutationService;
use App\Services\RoleAssignmentService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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

    public function store(Request $request, RoleAssignmentService $roleAssignments, AdminAccountMutationService $security)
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
            'step_up_grant' => ['required', 'string', 'size:64'],
        ]);
        $grant = $validated['step_up_grant'];
        unset($validated['step_up_grant']);
        $fields = array_keys($validated);
        sort($fields);
        $parameters = ['confirmed' => true, 'reason_code' => 'ACCOUNT_CREATION', 'role' => 'teacher', 'school_id' => (string) $validated['school_id'], 'fields' => $fields];

        $school = School::where('id', $validated['school_id'])
            ->where('is_active', true)
            ->first();

        if (! $school) {
            return response()->json([
                'message' => 'Sekolah tidak ditemukan atau tidak aktif.',
            ], 422);
        }

        $teacher = DB::transaction(function () use ($validated, $request, $roleAssignments, $security, $grant, $parameters) {
            $security->authorize($request, $grant, 'admin.user.create', 'user_creation', 'new', $parameters);
            $user = User::create([
                'school_id' => $validated['school_id'],
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'is_active' => true,
            ]);

            $roleAssignments->change($user, 'teacher', $request->user(), 'initial_teacher_account');
            $security->record($request, 'admin.user.created', $user);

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

    public function update(Request $request, User $teacher, AdminAccountMutationService $security)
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
            'step_up_grant' => ['required', 'string', 'size:64'],
        ]);
        $grant = $validated['step_up_grant'];
        unset($validated['step_up_grant']);
        $fields = array_keys($validated);
        sort($fields);
        $parameters = ['confirmed' => true, 'reason_code' => 'ACCOUNT_DETAILS_CHANGE', 'role' => 'teacher', 'fields' => $fields];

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

        try {
            DB::transaction(function () use ($request, $teacher, $validated, $grant, $parameters, $security): void {
                $locked = User::query()->lockForUpdate()->findOrFail($teacher->id);
                $this->ensureTeacher($locked);
                $security->authorize($request, $grant, 'admin.user.update', 'user', $locked->id, $parameters);
                $revoke = (isset($validated['email']) && $validated['email'] !== $locked->email)
                    || (isset($validated['school_id']) && (int) $validated['school_id'] !== (int) $locked->school_id)
                    || (! empty($validated['password']) && ! Hash::check($validated['password'], $locked->password));
                $locked->fill($validated)->save();
                if ($revoke) {
                    $security->revokeCredentials($locked);
                }
                $security->record($request, 'admin.user.updated', $locked);
            });
        } catch (SessionRevocationUnavailable $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return response()->json([
            'message' => 'Data Guru berhasil diperbarui.',
            'data' => $teacher->fresh()->load('school:id,name'),
        ], 200);
    }

    public function destroy(Request $request, User $teacher, AdminAccountAccessService $access)
    {
        $this->ensureTeacher($teacher);

        return $this->changeAccess($request, $teacher, false, $access);
    }

    public function activate(Request $request, User $teacher, AdminAccountAccessService $access)
    {
        $this->ensureTeacher($teacher);

        return $this->changeAccess($request, $teacher, true, $access);
    }

    private function changeAccess(Request $request, User $teacher, bool $active, AdminAccountAccessService $access)
    {
        $data = $request->validate([
            'reason_code' => ['required', 'string', 'in:POLICY_REVIEW,REQUESTED_REACTIVATION'],
            'confirmed' => ['required', 'accepted'],
            'step_up_grant' => ['required', 'string', 'size:64'],
        ]);

        try {
            $updated = $access->change($request, $teacher, 'teacher', $active, $data['reason_code'], $data['step_up_grant']);
        } catch (SessionRevocationUnavailable $exception) {
            return ApiResponse::error($exception->getMessage(), 409);
        }

        return ApiResponse::success($active ? 'Akun Guru berhasil diaktifkan.' : 'Akun Guru berhasil dinonaktifkan.', $updated);
    }
}
