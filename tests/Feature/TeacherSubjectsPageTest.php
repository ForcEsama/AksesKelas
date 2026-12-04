<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class TeacherSubjectsPageTest extends TestCase
{
    private int $schoolId;

    private int $yearId;

    private int $teacherId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assertSame('sqlite', DB::connection()->getDriverName());
        $this->assertSame(':memory:', DB::connection()->getDatabaseName());
        $this->dropTestTables();
        $this->createTestTables();
        $this->seedBaseRows();
    }

    protected function tearDown(): void
    {
        $this->dropTestTables();
        parent::tearDown();
    }

    public function test_teacher_can_open_subject_page_and_see_only_active_current_assignments(): void
    {
        $firstClass = $this->makeClass($this->schoolId, $this->yearId, 'VII A');
        $secondClass = $this->makeClass($this->schoolId, $this->yearId, 'VII B');
        $otherSchool = $this->makeSchool('OTHER');
        $otherYear = $this->makeCurrentYear($otherSchool, '2026/2027');
        $otherSchoolClass = $this->makeClass($otherSchool, $otherYear, 'VII X');
        $oldYear = $this->makeYear($this->schoolId, '2025/2026', false);
        $oldClass = $this->makeClass($this->schoolId, $oldYear, 'VI A');

        $this->assignTeacher($firstClass);
        $this->assignTeacher($secondClass);
        $this->assignTeacher($otherSchoolClass, $otherSchool, $otherYear);
        $this->assignTeacher($oldClass, $this->schoolId, $oldYear);

        $subject = $this->makeSubject($this->schoolId, 'IPA', 'Ilmu Pengetahuan Alam');
        $firstMapping = $this->makeMapping($firstClass, $subject, $this->schoolId);
        $secondMapping = $this->makeMapping($secondClass, $subject, $this->schoolId);
        $this->makeMapping($otherSchoolClass, $subject, $otherSchool);
        $inactiveSubject = $this->makeSubject($this->schoolId, 'IPS', 'Ilmu Pengetahuan Sosial', false);
        $this->makeMapping($firstClass, $inactiveSubject, $this->schoolId);
        $oldSubject = $this->makeSubject($this->schoolId, 'PKN', 'Pendidikan Kewarganegaraan');
        $this->makeMapping($oldClass, $oldSubject, $this->schoolId);

        $this->actingAs(User::query()->findOrFail($this->teacherId), 'web')
            ->get(route('teacher.subjects'))
            ->assertOk()
            ->assertSee('Ilmu Pengetahuan Alam')
            ->assertSee('Kode IPA')
            ->assertSee('VII A')
            ->assertSee('VII B')
            ->assertDontSee('VII X')
            ->assertDontSee('VI A')
            ->assertDontSee('Ilmu Pengetahuan Sosial')
            ->assertDontSee('Pendidikan Kewarganegaraan')
            ->assertSee(route('teacher.materials', ['classId' => $firstClass, 'class_subject_id' => $firstMapping]), false)
            ->assertSee(route('teacher.materials.create', ['classId' => $secondClass, 'class_subject_id' => $secondMapping]), false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('subject-search', false)
            ->assertSee('subject-class-filter', false);
    }

    public function test_subjects_are_grouped_once_when_assigned_to_multiple_classes(): void
    {
        $classA = $this->makeClass($this->schoolId, $this->yearId, 'VIII A');
        $classB = $this->makeClass($this->schoolId, $this->yearId, 'VIII B');
        $this->assignTeacher($classA);
        $this->assignTeacher($classB);
        $subject = $this->makeSubject($this->schoolId, 'MAT', 'Matematika');
        $this->makeMapping($classA, $subject, $this->schoolId);
        $this->makeMapping($classB, $subject, $this->schoolId);

        $html = $this->actingAs(User::query()->findOrFail($this->teacherId), 'web')
            ->get(route('teacher.subjects'))
            ->assertOk()
            ->getContent();

        $this->assertSame(1, substr_count($html, ' data-subject-card '));
        $this->assertSame(2, substr_count($html, ' data-subject-assignment '));
        $this->assertStringContainsString('VIII A', $html);
        $this->assertStringContainsString('VIII B', $html);
    }

    public function test_teacher_with_no_active_subject_mappings_gets_an_empty_state(): void
    {
        $html = $this->actingAs(User::query()->findOrFail($this->teacherId), 'web')
            ->get(route('teacher.subjects'))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('Belum ada mata pelajaran yang ditugaskan', $html);
        $this->assertStringNotContainsString('subject-search', $html);
    }

    public function test_inactive_mapping_class_and_teacher_assignment_are_not_shown(): void
    {
        $inactiveMappingClass = $this->makeClass($this->schoolId, $this->yearId, 'IX A');
        $inactiveTeacherClass = $this->makeClass($this->schoolId, $this->yearId, 'IX B');
        $inactiveClass = $this->makeClass($this->schoolId, $this->yearId, 'IX C');
        $this->assignTeacher($inactiveMappingClass);
        $this->assignTeacher($inactiveTeacherClass);
        $this->assignTeacher($inactiveClass);

        $inactiveMappingSubject = $this->makeSubject($this->schoolId, 'BIO', 'Biologi');
        $inactiveTeacherSubject = $this->makeSubject($this->schoolId, 'KIM', 'Kimia');
        $inactiveClassSubject = $this->makeSubject($this->schoolId, 'FIS', 'Fisika');
        $this->makeMapping($inactiveMappingClass, $inactiveMappingSubject, $this->schoolId, false);
        $this->makeMapping($inactiveTeacherClass, $inactiveTeacherSubject, $this->schoolId);
        $this->makeMapping($inactiveClass, $inactiveClassSubject, $this->schoolId);
        DB::table('class_members')
            ->where('class_id', $inactiveTeacherClass)
            ->update(['is_active' => false]);
        DB::table('classes')
            ->where('id', $inactiveClass)
            ->update(['is_active' => false]);

        $this->actingAs(User::query()->findOrFail($this->teacherId), 'web')
            ->get(route('teacher.subjects'))
            ->assertOk()
            ->assertDontSee('Biologi')
            ->assertDontSee('Kimia')
            ->assertDontSee('Fisika');
    }

    public function test_subject_page_rejects_guests_other_roles_and_inactive_teachers(): void
    {
        $this->get(route('teacher.subjects'))->assertRedirect(route('login'));

        foreach (['student', 'admin'] as $role) {
            $userId = $this->makeUser($this->schoolId, $role);
            $this->actingAs(User::query()->findOrFail($userId), 'web')
                ->get(route('teacher.subjects'))
                ->assertForbidden();
        }

        $inactiveTeacherId = $this->makeUser($this->schoolId, 'teacher', false);
        $this->actingAs(User::query()->findOrFail($inactiveTeacherId), 'web')
            ->get(route('teacher.subjects'))
            ->assertForbidden();
    }

    public function test_subject_page_route_keeps_active_teacher_middleware(): void
    {
        $route = app('router')->getRoutes()->getByName('teacher.subjects');

        $this->assertNotNull($route);
        $this->assertSame('/guru/mata-pelajaran', '/'.$route->uri());
        $this->assertContains('auth', $route->gatherMiddleware());
        $this->assertContains('active', $route->gatherMiddleware());
        $this->assertContains('role:teacher', $route->gatherMiddleware());
    }

    public function test_material_and_create_pages_validate_subject_mapping_context(): void
    {
        $classId = $this->makeClass($this->schoolId, $this->yearId, 'IX A');
        $otherClassId = $this->makeClass($this->schoolId, $this->yearId, 'IX B');
        $this->assignTeacher($classId);
        $this->assignTeacher($otherClassId);
        $subject = $this->makeSubject($this->schoolId, 'FIS', 'Fisika');
        $mappingId = $this->makeMapping($classId, $subject, $this->schoolId);
        $otherMappingId = $this->makeMapping($otherClassId, $subject, $this->schoolId);
        $this->createMaterialsTable();
        $teacher = User::query()->findOrFail($this->teacherId);

        $this->actingAs($teacher, 'web')
            ->get(route('teacher.materials', ['classId' => $classId, 'class_subject_id' => $mappingId]))
            ->assertOk()
            ->assertSee('class_subject_id', false)
            ->assertSee('Filter mata pelajaran', false)
            ->assertSee('Fisika');

        $this->actingAs($teacher, 'web')
            ->get(route('teacher.materials.create', ['classId' => $classId, 'class_subject_id' => $mappingId]))
            ->assertOk()
            ->assertSee('value="'.$mappingId.'" selected', false);

        $this->actingAs($teacher, 'web')
            ->get(route('teacher.materials', ['classId' => $classId, 'class_subject_id' => $otherMappingId]))
            ->assertNotFound();

        $this->actingAs($teacher, 'web')
            ->get(route('teacher.materials.create', ['classId' => $classId, 'class_subject_id' => $otherMappingId]))
            ->assertNotFound();

        $this->actingAs($teacher, 'web')
            ->get(route('teacher.materials.create', ['classId' => $classId, 'class_subject_id' => 'invalid']))
            ->assertNotFound();
    }

    public function test_teacher_dashboard_uses_scoped_metrics_recent_materials_and_quick_actions(): void
    {
        $classA = $this->makeClass($this->schoolId, $this->yearId, 'X A');
        $classB = $this->makeClass($this->schoolId, $this->yearId, 'X B');
        $this->assignTeacher($classA);
        $this->assignTeacher($classB);
        $subject = $this->makeSubject($this->schoolId, 'MAT', 'Matematika');
        $mappingA = $this->makeMapping($classA, $subject, $this->schoolId);
        $mappingB = $this->makeMapping($classB, $subject, $this->schoolId);

        $studentId = $this->makeUser($this->schoolId, 'student');
        foreach ([$classA, $classB] as $classId) {
            $class = DB::table('classes')->where('id', $classId)->first();
            DB::table('class_members')->insert([
                'class_id' => $classId,
                'school_id' => $this->schoolId,
                'user_id' => $studentId,
                'member_role' => 'student',
                'academic_year' => $class->academic_year,
                'academic_year_id' => $this->yearId,
                'is_active' => true,
                'joined_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $otherSchoolId = $this->makeSchool('OTHER');
        $otherYearId = $this->makeCurrentYear($otherSchoolId, '2026/2027');
        $otherTeacherId = $this->makeUser($otherSchoolId, 'teacher');
        $peerTeacherId = $this->makeUser($this->schoolId, 'teacher');
        $otherClassId = $this->makeClass($otherSchoolId, $otherYearId, 'X C');
        DB::table('class_members')->insert([
            'class_id' => $otherClassId, 'school_id' => $otherSchoolId, 'user_id' => $otherTeacherId,
            'member_role' => 'teacher', 'academic_year' => '2026/2027', 'academic_year_id' => $otherYearId,
            'is_active' => true, 'joined_at' => now(), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $otherSubjectId = $this->makeSubject($otherSchoolId, 'SCI', 'Sains');
        $otherMappingId = $this->makeMapping($otherClassId, $otherSubjectId, $otherSchoolId);

        $oldYearId = $this->makeYear($this->schoolId, '2025/2026', false);
        $oldClassId = $this->makeClass($this->schoolId, $oldYearId, 'IX A');
        $this->assignTeacher($oldClassId, $this->schoolId, $oldYearId);
        $oldSubjectId = $this->makeSubject($this->schoolId, 'OLD', 'Mapel Lama');
        $oldMappingId = $this->makeMapping($oldClassId, $oldSubjectId, $this->schoolId);

        $inactiveMappingId = $this->makeMapping($classA, $this->makeSubject($this->schoolId, 'IPS', 'Ilmu Sosial'), $this->schoolId, false);

        $this->createMaterialsTable();
        $baseTime = now()->startOfMinute();
        $this->insertDashboardMaterial($this->schoolId, $mappingA, $this->teacherId, 'Draf Saya', 'draft', $baseTime->copy()->subDays(3));
        $this->insertDashboardMaterial($this->schoolId, $mappingA, $this->teacherId, 'Terbit Saya', 'published', $baseTime->copy()->subDays(2));
        $this->insertDashboardMaterial($this->schoolId, $mappingB, $this->teacherId, 'Arsip Saya', 'archived', $baseTime->copy()->subDay());
        $this->insertDashboardMaterial($this->schoolId, $mappingA, $peerTeacherId, 'Terbit Rekan', 'published', $baseTime);
        $this->insertDashboardMaterial($otherSchoolId, $otherMappingId, $otherTeacherId, 'Materi Sekolah Lain', 'published', $baseTime->copy()->addMinute());
        $this->insertDashboardMaterial($this->schoolId, $oldMappingId, $this->teacherId, 'Materi Tahun Lama', 'draft', $baseTime->copy()->addMinutes(2));
        $this->insertDashboardMaterial($this->schoolId, $inactiveMappingId, $this->teacherId, 'Materi Mapping Nonaktif', 'draft', $baseTime->copy()->addMinutes(3));

        $html = $this->actingAs(User::query()->findOrFail($this->teacherId), 'web')
            ->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('2026/2027')
            ->assertSee('Materi terbaru di kelas Anda')
            ->assertSee(route('teacher.classes', ['intent' => 'create']), false)
            ->assertSee(route('teacher.classes', ['intent' => 'materials']), false)
            ->assertSee(route('teacher.classes'), false)
            ->assertSee(route('teacher.subjects'), false)
            ->assertSee(route('teacher.materials', ['classId' => $classA, 'class_subject_id' => $mappingA]), false)
            ->assertSee('Draf Saya')
            ->assertSee('Terbit Rekan')
            ->assertDontSee('Materi Sekolah Lain')
            ->assertDontSee('Materi Tahun Lama')
            ->assertDontSee('Materi Mapping Nonaktif')
            ->getContent();

        foreach ([
            'classes-taught' => 2,
            'students-in-classes' => 1,
            'subjects-assigned' => 1,
            'materials-draft' => 1,
            'materials-published' => 1,
            'materials-archived' => 1,
        ] as $metric => $value) {
            $this->assertStringContainsString('data-dashboard-metric="'.$metric.'">'.$value.'</', $html);
        }

        $this->assertLessThan(strpos($html, 'Terbit Saya'), strpos($html, 'Terbit Rekan'));
    }

    public function test_teacher_dashboard_shows_empty_and_missing_academic_year_states(): void
    {
        $this->createMaterialsTable();
        $this->actingAs(User::query()->findOrFail($this->teacherId), 'web')
            ->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada kelas aktif')
            ->assertSee('Belum ada materi pada penugasan aktif.')
            ->assertSee('data-dashboard-metric="materials-draft">0<', false);

        DB::table('academic_years')->where('id', $this->yearId)->update(['is_active' => false]);
        $this->actingAs(User::query()->findOrFail($this->teacherId), 'web')
            ->get(route('teacher.dashboard'))
            ->assertOk()
            ->assertSee('Tahun ajaran aktif belum ditetapkan.')
            ->assertSee('Belum ada kelas aktif');
    }

    public function test_teacher_dashboard_preserves_the_existing_api_contract_and_role_protection(): void
    {
        $this->createMaterialsTable();
        $this->get(route('teacher.dashboard'))->assertRedirect(route('login'));
        $teacher = User::query()->findOrFail($this->teacherId);
        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/dashboard')
            ->assertOk()
            ->assertJsonPath('data.academic_year.name', '2026/2027')
            ->assertJsonPath('data.classes_taught', 0)
            ->assertJsonPath('data.students_in_classes', 0)
            ->assertJsonMissingPath('data.subjects_assigned');

        $this->actingAs($teacher, 'web')->get(route('teacher.dashboard'))->assertOk();

        foreach (['student', 'admin'] as $role) {
            $userId = $this->makeUser($this->schoolId, $role);
            $this->actingAs(User::query()->findOrFail($userId), 'web')
                ->get(route('teacher.dashboard'))
                ->assertForbidden();
        }

        $inactiveTeacherId = $this->makeUser($this->schoolId, 'teacher', false);
        $this->actingAs(User::query()->findOrFail($inactiveTeacherId), 'web')
            ->get(route('teacher.dashboard'))
            ->assertForbidden();
    }

    private function createTestTables(): void
    {
        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code');
            $table->boolean('is_active');
            $table->timestamps();
        });
        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('name');
            $table->boolean('is_current');
            $table->boolean('is_active');
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('name');
            $table->string('email');
            $table->string('password');
            $table->boolean('is_active');
            $table->timestamps();
        });
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug');
            $table->timestamps();
        });
        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->timestamps();
        });
        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->string('name');
            $table->string('academic_year');
            $table->boolean('is_active');
            $table->timestamps();
        });
        Schema::create('class_members', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('user_id');
            $table->string('member_role');
            $table->string('academic_year');
            $table->unsignedBigInteger('academic_year_id');
            $table->boolean('is_active');
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
        });
        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('code')->nullable();
            $table->string('name');
            $table->boolean('is_active');
            $table->timestamps();
        });
        Schema::create('class_subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('subject_id');
            $table->boolean('is_active');
            $table->unsignedInteger('sort_order');
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
        });
    }

    private function createMaterialsTable(): void
    {
        Schema::create('learning_materials', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_subject_id');
            $table->unsignedBigInteger('created_by');
            $table->string('title');
            $table->string('content_type')->default('text');
            $table->text('body')->nullable();
            $table->string('external_url')->nullable();
            $table->string('status');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->timestamp('deleted_at')->nullable();
        });
    }

    private function insertDashboardMaterial(int $schoolId, int $mappingId, int $creatorId, string $title, string $status, Carbon $createdAt): void
    {
        DB::table('learning_materials')->insert([
            'school_id' => $schoolId,
            'class_subject_id' => $mappingId,
            'created_by' => $creatorId,
            'title' => $title,
            'content_type' => 'text',
            'body' => 'Konten uji',
            'status' => $status,
            'published_at' => $status === 'published' ? $createdAt : null,
            'created_at' => $createdAt,
            'updated_at' => $createdAt,
        ]);
    }

    private function dropTestTables(): void
    {
        foreach (['learning_materials', 'class_subjects', 'subjects', 'class_members', 'classes', 'user_roles', 'roles', 'users', 'academic_years', 'schools'] as $table) {
            Schema::dropIfExists($table);
        }
    }

    private function seedBaseRows(): void
    {
        $this->schoolId = $this->makeSchool('AKS001');
        $this->yearId = $this->makeCurrentYear($this->schoolId, '2026/2027');
        $this->teacherId = $this->makeUser($this->schoolId, 'teacher');
    }

    private function makeSchool(string $code): int
    {
        return (int) DB::table('schools')->insertGetId([
            'name' => 'Sekolah '.$code,
            'code' => $code,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeCurrentYear(int $schoolId, string $name): int
    {
        return $this->makeYear($schoolId, $name, true);
    }

    private function makeYear(int $schoolId, string $name, bool $current): int
    {
        return (int) DB::table('academic_years')->insertGetId([
            'school_id' => $schoolId,
            'name' => $name,
            'is_current' => $current,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeUser(int $schoolId, string $role, bool $active = true): int
    {
        $userId = (int) DB::table('users')->insertGetId([
            'school_id' => $schoolId,
            'name' => 'Pengguna '.$role,
            'email' => uniqid($role.'-', true).'@test.invalid',
            'password' => 'not-a-real-password',
            'is_active' => $active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $roleId = DB::table('roles')->where('slug', $role)->value('id');
        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'name' => ucfirst($role),
                'slug' => $role,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
        DB::table('user_roles')->insert([
            'user_id' => $userId,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $userId;
    }

    private function makeClass(int $schoolId, int $yearId, string $name): int
    {
        $yearName = DB::table('academic_years')->where('id', $yearId)->value('name');

        return (int) DB::table('classes')->insertGetId([
            'school_id' => $schoolId,
            'academic_year_id' => $yearId,
            'name' => $name,
            'academic_year' => $yearName,
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function assignTeacher(int $classId, ?int $schoolId = null, ?int $yearId = null): void
    {
        $class = DB::table('classes')->where('id', $classId)->first();
        DB::table('class_members')->insert([
            'class_id' => $classId,
            'school_id' => $schoolId ?? (int) $class->school_id,
            'user_id' => $this->teacherId,
            'member_role' => 'teacher',
            'academic_year' => $class->academic_year,
            'academic_year_id' => $yearId ?? (int) $class->academic_year_id,
            'is_active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeSubject(int $schoolId, string $code, string $name, bool $active = true): int
    {
        return (int) DB::table('subjects')->insertGetId([
            'school_id' => $schoolId,
            'code' => $code,
            'name' => $name,
            'is_active' => $active,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeMapping(int $classId, int $subjectId, int $schoolId, bool $active = true): int
    {
        return (int) DB::table('class_subjects')->insertGetId([
            'school_id' => $schoolId,
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'is_active' => $active,
            'sort_order' => 0,
            'assigned_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
