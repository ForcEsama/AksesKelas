<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class StudentMyClassApiTest extends TestCase
{
    private int $schoolId;

    private int $otherSchoolId;

    private int $currentYearId;

    private int $oldYearId;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertSame('', config('database.connections.sqlite.url'));

        $this->dropTestTables();
        $this->createTestTables();
        $this->seedBaseRows();
    }

    protected function tearDown(): void
    {
        $this->dropTestTables();
        parent::tearDown();
    }

    public function test_student_receives_only_their_current_class_and_computed_roster_count(): void
    {
        $student = $this->makeUser($this->schoolId, 'student', 'current-student@example.test');
        $otherStudent = $this->makeUser($this->schoolId, 'student', 'other-student@example.test');
        $classId = $this->makeClass($this->schoolId, $this->currentYearId, 'VII B', '2026/2027');
        $this->makeMembership($student, $classId, $this->currentYearId, '2026/2027');
        $this->makeMembership($otherStudent, $classId, $this->currentYearId, '2026/2027');
        $this->makeSubject($this->schoolId, 'MAT', 'Matematika', $classId);

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/my-class')
            ->assertOk()
            ->assertJsonPath('data.class.id', $classId)
            ->assertJsonPath('data.class.student_count', 2)
            ->assertJsonPath('data.class.subjects.0.name', 'Matematika')
            ->assertJsonPath('data.class.homeroom_teacher', null)
            ->assertJsonPath('data.learning_summary.progress_percent', null)
            ->assertJsonMissingPath('data.class.students');
    }

    public function test_student_without_current_membership_gets_a_normal_empty_state(): void
    {
        $student = $this->makeUser($this->schoolId, 'student', 'no-class@example.test');
        $historicalClass = $this->makeClass($this->schoolId, $this->oldYearId, 'VI A', '2025/2026');
        $this->makeMembership($student, $historicalClass, $this->oldYearId, '2025/2026');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/my-class')
            ->assertOk()
            ->assertJsonPath('data.class', null)
            ->assertJsonPath('data.learning_summary.active_tasks', null);
    }

    public function test_active_student_can_open_web_dashboard_with_profile_and_current_class(): void
    {
        $student = $this->makeUser($this->schoolId, 'student', 'dashboard-web-student@example.test');
        $student->forceFill(['name' => 'Sinta Test'])->save();
        $classId = $this->makeClass($this->schoolId, $this->currentYearId, 'VII B', '2026/2027');
        $this->makeMembership($student, $classId, $this->currentYearId, '2026/2027');

        $this->actingAs($student, 'web')
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Sinta Test')
            ->assertSee('VII B')
            ->assertSee('2026/2027')
            ->assertSee('Test School')
            ->assertSee('Kelas aktif');
    }

    public function test_student_without_current_class_gets_web_dashboard_empty_state(): void
    {
        $student = $this->makeUser($this->schoolId, 'student', 'dashboard-no-class@example.test');
        $student->forceFill(['name' => 'Sinta Tanpa Kelas'])->save();

        $this->actingAs($student, 'web')
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Sinta Tanpa Kelas')
            ->assertSee('Anda belum memiliki kelas aktif')
            ->assertSee('Tahun ajaran belum tersedia');
    }

    public function test_teacher_and_admin_cannot_open_student_web_dashboard(): void
    {
        foreach (['teacher', 'admin'] as $role) {
            $user = $this->makeUser($this->schoolId, $role, 'dashboard-'.$role.'@example.test');

            $this->actingAs($user, 'web')
                ->get('/dashboard')
                ->assertForbidden();
        }
    }

    public function test_user_id_query_parameter_cannot_choose_another_students_class(): void
    {
        $student = $this->makeUser($this->schoolId, 'student', 'authenticated@example.test');
        $otherStudent = $this->makeUser($this->schoolId, 'student', 'target@example.test');
        $ownClass = $this->makeClass($this->schoolId, $this->currentYearId, 'VII A', '2026/2027');
        $otherClass = $this->makeClass($this->schoolId, $this->currentYearId, 'VII C', '2026/2027');
        $this->makeMembership($student, $ownClass, $this->currentYearId, '2026/2027');
        $this->makeMembership($otherStudent, $otherClass, $this->currentYearId, '2026/2027');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/my-class?user_id='.$otherStudent->id)
            ->assertOk()
            ->assertJsonPath('data.class.id', $ownClass)
            ->assertJsonMissing(['name' => 'VII C']);
    }

    public function test_student_cannot_access_admin_class_endpoints(): void
    {
        $student = $this->makeUser($this->schoolId, 'student', 'admin-block@example.test');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/admin/classes')
            ->assertForbidden()
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['message', 'data']);
    }

    public function test_teacher_cannot_access_student_endpoint(): void
    {
        $teacher = $this->makeUser($this->schoolId, 'teacher', 'teacher-block@example.test');

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/student/my-class')
            ->assertForbidden();
    }

    public function test_inactive_user_cannot_access_student_endpoint(): void
    {
        $student = $this->makeUser($this->schoolId, 'student', 'inactive@example.test', false);

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/my-class')
            ->assertForbidden();
    }

    public function test_unauthenticated_request_is_rejected(): void
    {
        $this->getJson('/api/student/my-class')->assertUnauthorized();
    }

    public function test_only_active_subjects_assigned_to_the_same_school_are_returned(): void
    {
        $student = $this->makeUser($this->schoolId, 'student', 'subject-student@example.test');
        $classId = $this->makeClass($this->schoolId, $this->currentYearId, 'VII D', '2026/2027');
        $this->makeMembership($student, $classId, $this->currentYearId, '2026/2027');

        $this->makeSubject($this->schoolId, 'IPA', 'IPA aktif', $classId, true, true);
        $this->makeSubject($this->schoolId, 'IPS', 'IPA nonaktif', $classId, false, true);
        $this->makeSubject($this->schoolId, 'SENI', 'Penetapan nonaktif', $classId, true, false);
        $this->makeSubject($this->otherSchoolId, 'MAT', 'Mata pelajaran sekolah lain', $classId, true, true);

        $response = $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/my-class')
            ->assertOk();

        $response->assertJsonPath('data.class.subjects_total', 1)
            ->assertJsonPath('data.class.subjects.0.name', 'IPA aktif')
            ->assertJsonMissing(['name' => 'IPA nonaktif'])
            ->assertJsonMissing(['name' => 'Penetapan nonaktif'])
            ->assertJsonMissing(['name' => 'Mata pelajaran sekolah lain']);
    }

    public function test_class_without_active_subjects_returns_an_empty_list_and_zero_count(): void
    {
        $student = $this->makeUser($this->schoolId, 'student', 'empty-subjects@example.test');
        $classId = $this->makeClass($this->schoolId, $this->currentYearId, 'VII E', '2026/2027');
        $this->makeMembership($student, $classId, $this->currentYearId, '2026/2027');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/my-class')
            ->assertOk()
            ->assertJsonPath('data.class.subjects', [])
            ->assertJsonPath('data.class.subjects_total', 0);
    }

    public function test_old_year_is_not_selected_over_the_school_current_year(): void
    {
        $student = $this->makeUser($this->schoolId, 'student', 'year-choice@example.test');
        $oldClass = $this->makeClass($this->schoolId, $this->oldYearId, 'VI A', '2025/2026');
        $currentClass = $this->makeClass($this->schoolId, $this->currentYearId, 'VII A', '2026/2027');
        $this->makeMembership($student, $oldClass, $this->oldYearId, '2025/2026');
        $this->makeMembership($student, $currentClass, $this->currentYearId, '2026/2027');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/my-class')
            ->assertOk()
            ->assertJsonPath('data.class.id', $currentClass)
            ->assertJsonPath('data.class.academic_year', '2026/2027');
    }

    public function test_missing_current_year_configuration_fails_closed(): void
    {
        DB::table('academic_years')->where('school_id', $this->schoolId)->update(['is_current' => false]);
        $student = $this->makeUser($this->schoolId, 'student', 'no-current-year@example.test');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/my-class')
            ->assertStatus(409)
            ->assertJsonPath('data', null);
    }

    public function test_inconsistent_current_membership_is_reported_without_selecting_a_class(): void
    {
        $student = $this->makeUser($this->schoolId, 'student', 'inconsistent@example.test');
        $oldClass = $this->makeClass($this->schoolId, $this->oldYearId, 'VI B', '2025/2026');
        $this->makeMembership($student, $oldClass, $this->currentYearId, '2026/2027');

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/my-class')
            ->assertStatus(409)
            ->assertJsonPath('data', null);
    }

    public function test_admin_class_creation_links_the_registered_academic_year(): void
    {
        $admin = $this->makeUser($this->schoolId, 'admin', 'class-admin@example.test');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/classes', [
                'school_id' => $this->schoolId,
                'name' => 'VIII A',
                'grade_level' => 'VIII',
                'academic_year' => '2026/2027',
            ])
            ->assertCreated()
            ->assertJsonPath('data.academic_year_id', $this->currentYearId);
    }

    public function test_admin_student_assignment_links_the_class_academic_year(): void
    {
        $admin = $this->makeUser($this->schoolId, 'admin', 'assignment-admin@example.test');
        $student = $this->makeUser($this->schoolId, 'student', 'assigned-student@example.test');
        $classId = $this->makeClass($this->schoolId, $this->currentYearId, 'VII F', '2026/2027');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/classes/'.$classId.'/students', [
                'student_id' => $student->id,
            ])
            ->assertCreated();

        $this->assertSame(
            $this->currentYearId,
            (int) DB::table('class_members')->where('user_id', $student->id)->value('academic_year_id')
        );
    }

    public function test_admin_teacher_assignment_links_the_class_academic_year(): void
    {
        $admin = $this->makeUser($this->schoolId, 'admin', 'teacher-admin@example.test');
        $teacher = $this->makeUser($this->schoolId, 'teacher', 'assigned-teacher@example.test');
        $classId = $this->makeClass($this->schoolId, $this->currentYearId, 'VII G', '2026/2027');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/classes/'.$classId.'/teachers', [
                'teacher_id' => $teacher->id,
            ])
            ->assertCreated();

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/classes/'.$classId.'/teachers', [
                'teacher_id' => $teacher->id,
            ])
            ->assertStatus(409)
            ->assertJsonPath('data', null);

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/admin/classes/'.$classId.'/teachers/'.$teacher->id)
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/classes/'.$classId.'/teachers', [
                'teacher_id' => $teacher->id,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->assertSame(
            $this->currentYearId,
            (int) DB::table('class_members')->where('user_id', $teacher->id)->value('academic_year_id')
        );
        $this->assertSame(1, DB::table('class_members')->where('user_id', $teacher->id)->count());
    }

    public function test_class_year_cannot_be_changed_while_membership_history_exists(): void
    {
        $admin = $this->makeUser($this->schoolId, 'admin', 'update-admin@example.test');
        $student = $this->makeUser($this->schoolId, 'student', 'member-for-update@example.test');
        $classId = $this->makeClass($this->schoolId, $this->currentYearId, 'VII H', '2026/2027');
        $this->makeMembership($student, $classId, $this->currentYearId, '2026/2027');

        $this->actingAs($admin, 'sanctum')
            ->putJson('/api/admin/classes/'.$classId, [
                'school_id' => $this->schoolId,
                'name' => 'VII H',
                'grade_level' => 'VII',
                'academic_year' => '2025/2026',
            ])
            ->assertStatus(409);
    }

    public function test_admin_academic_year_api_blocks_current_year_mutation_until_step_up_is_available(): void
    {
        $admin = $this->makeUser($this->schoolId, 'admin', 'academic-admin@example.test');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/academic-years?school_id='.$this->schoolId)
            ->assertOk()
            ->assertJsonPath('data.data.0.name', '2026/2027');

        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/academic-years', [
                'school_id' => $this->schoolId,
                'name' => '2027/2028',
                'is_current' => true,
            ])
            ->assertForbidden();

        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/academic-years', [
                'school_id' => $this->schoolId,
                'name' => '2027/2028',
            ])
            ->assertCreated()
            ->assertJsonPath('data.is_active', true);

        $yearId = $created->json('data.id');
        $this->assertDatabaseHas('academic_years', [
            'id' => $this->currentYearId,
            'is_current' => true,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/academic-years/'.$yearId)
            ->assertOk()
            ->assertJsonPath('data.id', $yearId);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/academic-years/99999999')
            ->assertNotFound()
            ->assertJsonPath('data', null)
            ->assertJsonStructure(['message', 'data']);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/academic-years/'.$yearId, ['is_current' => false])
            ->assertForbidden();

        $this->assertDatabaseHas('academic_years', [
            'id' => $this->currentYearId,
            'is_current' => true,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/academic-years/'.$yearId.'/deactivate')
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/academic-years/'.$yearId.'/activate')
            ->assertOk()
            ->assertJsonPath('data.is_active', true);
    }

    public function test_admin_subject_api_and_class_mapping_preserve_mapping_history(): void
    {
        $admin = $this->makeUser($this->schoolId, 'admin', 'subject-admin@example.test');
        $classId = $this->makeClass($this->schoolId, $this->currentYearId, 'VII Subject', '2026/2027');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/subjects?school_id='.$this->schoolId)
            ->assertOk();

        $created = $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/subjects', [
                'school_id' => $this->schoolId,
                'code' => 'BIO',
                'name' => 'Biologi',
                'description' => 'Ilmu hayat',
            ])
            ->assertCreated()
            ->assertJsonPath('data.code', 'BIO');

        $subjectId = $created->json('data.id');
        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/subjects/'.$subjectId, [
                'code' => 'BIO1',
                'name' => 'Biologi Dasar',
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Biologi Dasar');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/classes/'.$classId.'/subjects')
            ->assertOk()
            ->assertJsonPath('data', []);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/classes/'.$classId.'/subjects', [
                'subject_id' => $subjectId,
                'sort_order' => 2,
            ])
            ->assertCreated()
            ->assertJsonPath('data.subject.name', 'Biologi Dasar');

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/classes/'.$classId.'/subjects', [
                'subject_id' => $subjectId,
            ])
            ->assertStatus(409)
            ->assertJsonPath('data', null);

        $otherSchoolSubject = DB::table('subjects')->insertGetId([
            'school_id' => $this->otherSchoolId,
            'code' => 'GEO',
            'name' => 'Geografi',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/classes/'.$classId.'/subjects', [
                'subject_id' => $otherSchoolSubject,
            ])
            ->assertUnprocessable();

        $this->actingAs($admin, 'sanctum')
            ->deleteJson('/api/admin/classes/'.$classId.'/subjects/'.$subjectId)
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->actingAs($admin, 'sanctum')
            ->postJson('/api/admin/classes/'.$classId.'/subjects', [
                'subject_id' => $subjectId,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/subjects/'.$subjectId.'/deactivate')
            ->assertOk()
            ->assertJsonPath('data.is_active', false);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/subjects/'.$subjectId.'/activate')
            ->assertOk()
            ->assertJsonPath('data.is_active', true);

        $this->assertSame(1, DB::table('class_subjects')->where('class_id', $classId)->count());
    }

    public function test_dashboards_use_the_authenticated_user_and_current_school_year(): void
    {
        $admin = $this->makeUser($this->schoolId, 'admin', 'dashboard-admin@example.test');
        $teacher = $this->makeUser($this->schoolId, 'teacher', 'dashboard-teacher@example.test');
        $student = $this->makeUser($this->schoolId, 'student', 'dashboard-student@example.test');
        $currentClass = $this->makeClass($this->schoolId, $this->currentYearId, 'VII Current', '2026/2027');
        $oldClass = $this->makeClass($this->schoolId, $this->oldYearId, 'VI Old', '2025/2026');
        $this->makeSubject($this->schoolId, 'IPA', 'Ilmu Pengetahuan Alam', $currentClass);
        $this->makeMembership($student, $currentClass, $this->currentYearId, '2026/2027');
        $this->makeMembership($student, $oldClass, $this->oldYearId, '2025/2026');
        foreach ([[$teacher, $currentClass, $this->currentYearId, '2026/2027'], [$teacher, $oldClass, $this->oldYearId, '2025/2026']] as [$user, $classId, $yearId, $yearName]) {
            DB::table('class_members')->insert([
                'class_id' => $classId,
                'school_id' => $this->schoolId,
                'user_id' => $user->id,
                'academic_year_id' => $yearId,
                'academic_year' => $yearName,
                'member_role' => 'teacher',
                'is_active' => true,
                'joined_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($student, 'sanctum')
            ->getJson('/api/student/dashboard')
            ->assertOk()
            ->assertJsonPath('data.student.name', $student->name)
            ->assertJsonPath('data.student.school_name', 'Test School')
            ->assertJsonPath('data.class.name', 'VII Current')
            ->assertJsonPath('data.class.academic_year', '2026/2027');

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/dashboard')
            ->assertOk()
            ->assertJsonPath('data.classes_taught', 1)
            ->assertJsonPath('data.academic_year.name', '2026/2027');

        $this->actingAs($teacher, 'sanctum')
            ->getJson('/api/teacher/classes')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'VII Current');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.schools.total', 2)
            ->assertJsonPath('data.students.total', 1)
            ->assertJsonPath('data.teachers.total', 1)
            ->assertJsonPath('data.classes.total', 2)
            ->assertJsonPath('data.subjects.total', 1)
            ->assertJsonPath('data.student_placements.placed', 1)
            ->assertJsonPath('data.student_placements.unassigned', 0)
            ->assertJsonPath('data.teacher_assignments.assigned', 1)
            ->assertJsonPath('data.teacher_assignments.unassigned', 0);
    }

    public function test_admin_user_lists_filter_server_side_without_cross_school_records(): void
    {
        $admin = $this->makeUser($this->schoolId, 'admin', 'filter-admin@example.test');
        $student = $this->makeUser($this->schoolId, 'student', 'find-me@example.test');
        $unassigned = $this->makeUser($this->schoolId, 'student', 'unassigned@example.test');
        $foreign = $this->makeUser($this->otherSchoolId, 'student', 'foreign@example.test');
        $teacher = $this->makeUser($this->schoolId, 'teacher', 'assigned@example.test');
        $classId = $this->makeClass($this->schoolId, $this->currentYearId, 'VII Filter', '2026/2027');
        $otherClassId = $this->makeClass($this->schoolId, $this->currentYearId, 'VII Filter B', '2026/2027');
        $this->makeMembership($student, $classId, $this->currentYearId, '2026/2027');
        DB::table('class_members')->insert([
            'class_id' => $classId,
            'school_id' => $this->schoolId,
            'user_id' => $teacher->id,
            'academic_year_id' => $this->currentYearId,
            'academic_year' => '2026/2027',
            'member_role' => 'teacher',
            'is_active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->makeSubject($this->schoolId, 'BIO', 'Biologi', $classId);
        $subjectId = (int) DB::table('subjects')->where('code', 'BIO')->value('id');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/students?placement=assigned&class_id='.$classId.'&academic_year=2026%2F2027')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.id', $student->id);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/students?placement=unassigned&search=unassigned%40example.test')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.id', $unassigned->id);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/students?placement=unassigned&class_id='.$otherClassId.'&academic_year=2026%2F2027')
            ->assertOk()
            ->assertJsonCount(3, 'data.data')
            ->assertJsonFragment(['id' => $student->id])
            ->assertJsonFragment(['id' => $unassigned->id]);

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/teachers?class_id='.$classId.'&subject_id='.$subjectId.'&academic_year=2026%2F2027&search=assigned%40example.test')
            ->assertOk()
            ->assertJsonCount(1, 'data.data')
            ->assertJsonPath('data.data.0.id', $teacher->id);

        $this->assertNotSame($student->id, $foreign->id);
    }

    public function test_admin_monitoring_returns_current_class_summaries_and_profile_name_edit_only(): void
    {
        $this->createMonitoringTables();
        $admin = $this->makeUser($this->schoolId, 'admin', 'monitoring-admin@example.test');
        $student = $this->makeUser($this->schoolId, 'student', 'monitored-student@example.test');
        $teacher = $this->makeUser($this->schoolId, 'teacher', 'monitored-teacher@example.test');
        $classId = $this->makeClass($this->schoolId, $this->currentYearId, 'VII Monitoring', '2026/2027');
        $this->makeMembership($student, $classId, $this->currentYearId, '2026/2027');
        DB::table('class_members')->insert([
            'class_id' => $classId,
            'school_id' => $this->schoolId,
            'user_id' => $teacher->id,
            'academic_year_id' => $this->currentYearId,
            'academic_year' => '2026/2027',
            'member_role' => 'teacher',
            'is_active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->makeSubject($this->schoolId, 'MON', 'Monitoring', $classId);
        $mappingId = (int) DB::table('class_subjects')->where('class_id', $classId)->value('id');
        $materialId = DB::table('learning_materials')->insertGetId([
            'school_id' => $this->schoolId,
            'class_subject_id' => $mappingId,
            'created_by' => $teacher->id,
            'title' => 'Materi pecahan',
            'content_type' => 'text',
            'body' => 'Isi materi privat tidak boleh masuk ke ringkasan.',
            'status' => 'published',
            'published_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('student_material_progress')->insert([
            'user_id' => $student->id,
            'learning_material_id' => $materialId,
            'is_completed' => true,
            'completed_at' => now(),
            'last_accessed_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $evaluationId = DB::table('evaluations')->insertGetId([
            'school_id' => $this->schoolId,
            'class_subject_id' => $mappingId,
            'created_by' => $teacher->id,
            'title' => 'Evaluasi pecahan',
            'status' => 'published',
            'published_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $attemptId = DB::table('evaluation_attempts')->insertGetId([
            'evaluation_id' => $evaluationId,
            'school_id' => $this->schoolId,
            'student_id' => $student->id,
            'status' => 'submitted',
            'started_at' => now(),
            'submitted_at' => now(),
            'results_published_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $gradedQuestionId = DB::table('evaluation_questions')->insertGetId([
            'evaluation_id' => $evaluationId,
            'school_id' => $this->schoolId,
            'type' => 'multiple_choice',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $pendingQuestionId = DB::table('evaluation_questions')->insertGetId([
            'evaluation_id' => $evaluationId,
            'school_id' => $this->schoolId,
            'type' => 'short_answer',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        foreach ([[$gradedQuestionId, '2.00', $teacher->id], [$pendingQuestionId, null, null]] as [$questionId, $points, $graderId]) {
            DB::table('evaluation_answers')->insert([
                'attempt_id' => $attemptId,
                'evaluation_id' => $evaluationId,
                'school_id' => $this->schoolId,
                'question_id' => $questionId,
                'answer_text' => 'Jawaban privat',
                'points_awarded' => $points,
                'teacher_feedback' => 'Feedback privat',
                'graded_by' => $graderId,
                'graded_at' => $graderId ? now() : null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/students/'.$student->id.'/monitoring')
            ->assertOk()
            ->assertJsonPath('data.user.id', $student->id)
            ->assertJsonPath('data.classes.0.name', 'VII Monitoring')
            ->assertJsonPath('data.learning.materials_total', 1)
            ->assertJsonPath('data.learning.materials_completed', 1)
            ->assertJsonPath('data.learning.recent_materials.0.title', 'Materi pecahan')
            ->assertJsonPath('data.evaluations.total', 1)
            ->assertJsonPath('data.evaluations.records.0.status', 'submitted')
            ->assertJsonPath('data.evaluations.records.0.score', null)
            ->assertJsonMissingPath('data.answers')
            ->assertDontSee('Jawaban privat')
            ->assertDontSee('Feedback privat');

        $this->actingAs($admin, 'sanctum')
            ->getJson('/api/admin/teachers/'.$teacher->id.'/monitoring')
            ->assertOk()
            ->assertJsonPath('data.user.id', $teacher->id)
            ->assertJsonPath('data.classes.0.name', 'VII Monitoring')
            ->assertJsonPath('data.materials.published', 1)
            ->assertJsonPath('data.evaluations.submitted_attempts', 1)
            ->assertJsonPath('data.grading.graded_answers', 1)
            ->assertJsonPath('data.grading.pending_short_answers', 1)
            ->assertJsonMissingPath('data.grading.feedback');

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/profile', ['name' => 'Administrator Baru', 'email' => 'changed@example.test'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Administrator Baru')
            ->assertJsonPath('data.email', $admin->email);

        $this->assertDatabaseHas('users', [
            'id' => $admin->id,
            'name' => 'Administrator Baru',
            'email' => $admin->email,
        ]);
    }

    public function test_deactivation_and_reactivation_reject_legacy_calls_without_step_up(): void
    {
        config([
            'session.driver' => 'database',
            'session.connection' => 'sqlite',
            'session.table' => 'sessions',
        ]);
        app('session')->forgetDrivers();

        $admin = $this->makeUser($this->schoolId, 'admin', 'deactivate-admin@example.test');
        $student = $this->makeUser($this->schoolId, 'student', 'deactivate-student@example.test');
        $student->createToken('revocation-test');
        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $student->id,
            'payload' => 'session-payload',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/students/'.$student->id.'/deactivate')
            ->assertStatus(503);

        $this->assertTrue((bool) $student->fresh()->is_active);
        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => $student->id]);
        $this->assertDatabaseHas('sessions', ['user_id' => $student->id]);

        DB::table('users')->where('id', $student->id)->update(['is_active' => false]);
        $student->createToken('stale-test-only-token');
        DB::table('sessions')->insert([
            'id' => Str::random(40),
            'user_id' => $student->id,
            'payload' => 'stale-session-payload',
            'last_activity' => now()->timestamp,
        ]);

        $this->actingAs($admin, 'sanctum')
            ->patchJson('/api/admin/students/'.$student->id.'/activate')
            ->assertStatus(503);

        $this->assertFalse((bool) $student->fresh()->is_active);
        $this->assertSame(2, DB::table('personal_access_tokens')->where('tokenable_id', $student->id)->count());
        $this->assertSame(2, DB::table('sessions')->where('user_id', $student->id)->count());
    }

    private function createTestTables(): void
    {
        Schema::create('schools', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id')->nullable();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->boolean('is_active')->default(true);
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('user_roles', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('role_id');
            $table->timestamps();
            $table->unique(['user_id', 'role_id']);
        });

        Schema::create('academic_years', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('name', 20);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->boolean('is_current')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('classes', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->string('academic_year', 20);
            $table->string('name', 100);
            $table->string('grade_level', 30);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('class_members', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('academic_year_id');
            $table->string('academic_year', 20);
            $table->string('member_role', 20);
            $table->boolean('is_active')->default(true);
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();
        });

        Schema::create('subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->string('code', 30);
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('class_subjects', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_id');
            $table->unsignedBigInteger('subject_id');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('removed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sessions', function (Blueprint $table): void {
            $table->string('id')->primary();
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->text('payload');
            $table->integer('last_activity')->index();
        });

        $preferenceMigration = require database_path('migrations/2026_12_05_090000_create_accessibility_preferences_table.php');
        $preferenceMigration->up();
    }

    private function seedBaseRows(): void
    {
        $now = now();
        $this->schoolId = DB::table('schools')->insertGetId([
            'name' => 'Test School',
            'code' => 'TEST001',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->otherSchoolId = DB::table('schools')->insertGetId([
            'name' => 'Other Test School',
            'code' => 'TEST002',
            'is_active' => true,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->currentYearId = $this->makeAcademicYear($this->schoolId, '2026/2027', true);
        $this->oldYearId = $this->makeAcademicYear($this->schoolId, '2025/2026', false);

        foreach (['student', 'teacher', 'admin'] as $slug) {
            DB::table('roles')->insert([
                'name' => ucfirst($slug),
                'slug' => $slug,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    private function makeAcademicYear(int $schoolId, string $name, bool $isCurrent): int
    {
        return DB::table('academic_years')->insertGetId([
            'school_id' => $schoolId,
            'name' => $name,
            'is_current' => $isCurrent,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeUser(int $schoolId, string $role, string $email, bool $active = true): User
    {
        $user = User::create([
            'school_id' => $schoolId,
            'name' => $email,
            'email' => $email,
            'password' => 'test-password',
            'is_active' => $active,
        ]);

        $roleId = DB::table('roles')->where('slug', $role)->value('id');
        DB::table('user_roles')->insert([
            'user_id' => $user->id,
            'role_id' => $roleId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $user;
    }

    private function makeClass(int $schoolId, int $academicYearId, string $name, string $year): int
    {
        return DB::table('classes')->insertGetId([
            'school_id' => $schoolId,
            'academic_year_id' => $academicYearId,
            'academic_year' => $year,
            'name' => $name,
            'grade_level' => preg_replace('/\s.*/', '', $name),
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeMembership(User $user, int $classId, int $academicYearId, string $year): void
    {
        DB::table('class_members')->insert([
            'class_id' => $classId,
            'school_id' => DB::table('classes')->where('id', $classId)->value('school_id'),
            'user_id' => $user->id,
            'academic_year_id' => $academicYearId,
            'academic_year' => $year,
            'member_role' => 'student',
            'is_active' => true,
            'joined_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function makeSubject(
        int $schoolId,
        string $code,
        string $name,
        int $classId,
        bool $subjectActive = true,
        bool $assignmentActive = true,
    ): void {
        $subjectId = DB::table('subjects')->insertGetId([
            'school_id' => $schoolId,
            'code' => $code,
            'name' => $name,
            'is_active' => $subjectActive,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('class_subjects')->insert([
            'school_id' => $schoolId,
            'class_id' => $classId,
            'subject_id' => $subjectId,
            'is_active' => $assignmentActive,
            'sort_order' => 0,
            'assigned_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function dropTestTables(): void
    {
        Schema::disableForeignKeyConstraints();
        foreach ([
            'evaluation_answers',
            'evaluation_questions',
            'evaluation_attempts',
            'evaluations',
            'student_material_progress',
            'learning_materials',
            'accessibility_preferences',
            'class_subjects',
            'sessions',
            'personal_access_tokens',
            'subjects',
            'class_members',
            'classes',
            'academic_years',
            'user_roles',
            'roles',
            'users',
            'schools',
        ] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::enableForeignKeyConstraints();
    }

    private function createMonitoringTables(): void
    {
        Schema::create('learning_materials', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_subject_id');
            $table->unsignedBigInteger('created_by');
            $table->string('title');
            $table->string('content_type');
            $table->longText('body')->nullable();
            $table->string('status');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });
        Schema::create('student_material_progress', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('learning_material_id');
            $table->boolean('is_completed');
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('last_accessed_at')->nullable();
            $table->timestamps();
        });
        Schema::create('evaluations', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('class_subject_id');
            $table->unsignedBigInteger('created_by');
            $table->string('title')->nullable();
            $table->string('status');
            $table->timestamp('published_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('created_at')->nullable();
        });
        Schema::create('evaluation_attempts', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('evaluation_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('student_id');
            $table->string('status');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('results_published_at')->nullable();
            $table->timestamps();
        });
        Schema::create('evaluation_questions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('evaluation_id');
            $table->unsignedBigInteger('school_id');
            $table->string('type');
            $table->boolean('is_active');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
        });
        Schema::create('evaluation_answers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('attempt_id');
            $table->unsignedBigInteger('evaluation_id');
            $table->unsignedBigInteger('school_id');
            $table->unsignedBigInteger('question_id');
            $table->longText('answer_text')->nullable();
            $table->decimal('points_awarded', 8, 2)->nullable();
            $table->text('teacher_feedback')->nullable();
            $table->unsignedBigInteger('graded_by')->nullable();
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
        });
    }
}
