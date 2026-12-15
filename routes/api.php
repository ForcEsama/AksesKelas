<?php

use App\Http\Controllers\Api\Admin\AcademicYearController;
use App\Http\Controllers\Api\Admin\AdministratorTransferController;
use App\Http\Controllers\Api\Admin\ClassController;
use App\Http\Controllers\Api\Admin\ClassSubjectController;
use App\Http\Controllers\Api\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Api\Admin\EmergencyContentController;
use App\Http\Controllers\Api\Admin\EmergencyNotificationController;
use App\Http\Controllers\Api\Admin\MonitoringController as AdminMonitoringController;
use App\Http\Controllers\Api\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Api\Admin\SchoolLookupController;
use App\Http\Controllers\Api\Admin\SecurityController as AdminSecurityController;
use App\Http\Controllers\Api\Admin\StepUpController;
use App\Http\Controllers\Api\Admin\StudentAssignmentController;
use App\Http\Controllers\Api\Admin\StudentController;
use App\Http\Controllers\Api\Admin\SubjectController;
use App\Http\Controllers\Api\Admin\SystemConfigurationController;
use App\Http\Controllers\Api\Admin\TeacherAssignmentController;
use App\Http\Controllers\Api\Admin\TeacherController;
use App\Http\Controllers\Api\Admin\UserRoleController;
use App\Http\Controllers\Api\AdminMfaChallengeController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Student\AccessibilityPreferenceController;
use App\Http\Controllers\Api\StudentAiLearningController;
use App\Http\Controllers\Api\StudentDashboardController;
use App\Http\Controllers\Api\StudentEngagementController;
use App\Http\Controllers\Api\StudentEvaluationController;
use App\Http\Controllers\Api\StudentLearningMaterialController;
use App\Http\Controllers\Api\StudentMyClassController;
use App\Http\Controllers\Api\StudentStructuredLmsController;
use App\Http\Controllers\Api\TeacherAdministratorTransferController;
use App\Http\Controllers\Api\TeacherClassController;
use App\Http\Controllers\Api\TeacherDashboardController;
use App\Http\Controllers\Api\TeacherEngagementController;
use App\Http\Controllers\Api\TeacherEvaluationController;
use App\Http\Controllers\Api\TeacherInclusiveStudioController;
use App\Http\Controllers\Api\TeacherLearningMaterialController;
use App\Http\Controllers\Api\TeacherQuestionBankController;
use App\Http\Controllers\Api\TeacherStructuredLmsController;
use App\Http\Middleware\ThrottleLoginAttempts;
use Illuminate\Support\Facades\Route;

// =====================================================
// PUBLIC API
// =====================================================

// Login
Route::post('/login', [AuthController::class, 'login'])
    ->middleware(ThrottleLoginAttempts::class.':api');
Route::post('/login/mfa/enrollment', [AdminMfaChallengeController::class, 'enrollment'])
    ->middleware('throttle:5,1');
Route::post('/login/mfa/verify', [AdminMfaChallengeController::class, 'verify'])
    ->middleware('throttle:5,1');

// =====================================================
// PROTECTED API
// =====================================================

Route::middleware(['auth:sanctum', 'active'])->group(function () {

    // Logout dan profil pengguna
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'profile']);

    // =================================================
    // ADMIN API
    // =================================================

    Route::middleware(['role:admin'])
        ->prefix('admin')
        ->group(function () {

            Route::get('/schools', SchoolLookupController::class);
            Route::get('/system-config', [SystemConfigurationController::class, 'index']);
            Route::patch('/system-config/schools/{school}', [SystemConfigurationController::class, 'updateSchool'])->whereNumber('school')->middleware('throttle:5,1');
            Route::get('/emergency/content', [EmergencyContentController::class, 'index']);
            Route::get('/emergency/content/{type}/{id}', [EmergencyContentController::class, 'show'])->whereNumber('id');
            Route::post('/emergency/content/{type}/{id}/restrict', [EmergencyContentController::class, 'restrict'])->whereNumber('id')->middleware('throttle:5,1');
            Route::post('/emergency/content/{type}/{id}/restore', [EmergencyContentController::class, 'restore'])->whereNumber('id')->middleware('throttle:5,1');
            Route::get('/emergency/activity', [AdminSecurityController::class, 'emergencyActivityIndex']);
            Route::get('/emergency/notifications', [EmergencyNotificationController::class, 'index']);
            Route::post('/emergency/notifications', [EmergencyNotificationController::class, 'store'])->middleware('throttle:10,1');
            Route::get('/emergency/notifications/{notification}', [EmergencyNotificationController::class, 'show'])->whereNumber('notification');
            Route::patch('/emergency/notifications/{notification}', [EmergencyNotificationController::class, 'update'])->whereNumber('notification');
            Route::get('/emergency/notifications/{notification}/preview', [EmergencyNotificationController::class, 'preview'])->whereNumber('notification');
            Route::post('/emergency/notifications/{notification}/publish', [EmergencyNotificationController::class, 'publish'])->whereNumber('notification')->middleware('throttle:5,1');
            Route::post('/emergency/notifications/{notification}/cancel', [EmergencyNotificationController::class, 'cancel'])->whereNumber('notification')->middleware('throttle:5,1');

            // Dashboard Admin
            Route::get('/dashboard', AdminDashboardController::class);
            Route::patch('/profile', [AdminProfileController::class, 'update']);
            Route::get('/security/overview', [AdminSecurityController::class, 'overview']);
            Route::post('/security/step-up', [StepUpController::class, 'issue'])->middleware('throttle:5,1');
            Route::get('/audit-events', [AdminSecurityController::class, 'auditIndex']);
            Route::get('/audit-events/{event}', [AdminSecurityController::class, 'auditShow'])->whereNumber('event');
            Route::get('/sessions', [AdminSecurityController::class, 'sessions']);
            Route::post('/security/password', [AdminSecurityController::class, 'changePassword'])->middleware('throttle:5,1');
            Route::post('/security/mfa/replacement', [AdminSecurityController::class, 'beginAuthenticatorReplacement'])->middleware('throttle:5,1');
            Route::post('/security/mfa/replacement/confirm', [AdminSecurityController::class, 'confirmAuthenticatorReplacement'])->middleware('throttle:5,1');
            Route::post('/security/mfa/recovery-codes/regenerate', [AdminSecurityController::class, 'regenerateRecoveryCodes'])->middleware('throttle:5,1');
            Route::delete('/sessions/tokens/{tokenId}', [AdminSecurityController::class, 'revokeOwnToken'])->whereNumber('tokenId')->middleware('throttle:5,1');
            Route::delete('/sessions/web/{reference}', [AdminSecurityController::class, 'revokeOwnSession'])->middleware('throttle:5,1');
            Route::post('/sessions/revoke-others', [AdminSecurityController::class, 'revokeOtherSessions'])->middleware('throttle:5,1');
            Route::get('/users/{user}/sessions', [AdminSecurityController::class, 'userSessions']);
            Route::get('/users/{user}/access-history', [AdminSecurityController::class, 'userAccessHistory']);
            Route::delete('/users/{user}/sessions/tokens/{tokenId}', [AdminSecurityController::class, 'revokeUserToken'])->whereNumber('tokenId')->middleware('throttle:5,1');
            Route::delete('/users/{user}/sessions/web/{reference}', [AdminSecurityController::class, 'revokeUserSession'])->middleware('throttle:5,1');

            Route::get('/administrator-transfers/eligibility', [AdministratorTransferController::class, 'eligibility']);
            Route::get('/administrator-transfers', [AdministratorTransferController::class, 'index']);
            Route::post('/administrator-transfers/preview', [AdministratorTransferController::class, 'preview'])->middleware('throttle:10,1');
            Route::post('/administrator-transfers', [AdministratorTransferController::class, 'store'])->middleware('throttle:5,1');
            Route::post('/administrator-transfers/{transfer}/execute', [AdministratorTransferController::class, 'execute'])->whereNumber('transfer')->middleware('throttle:5,1');
            Route::post('/administrator-transfers/{transfer}/cancel', [AdministratorTransferController::class, 'cancel'])->whereNumber('transfer')->middleware('throttle:5,1');

            Route::get('/academic-years', [AcademicYearController::class, 'index']);
            Route::post('/academic-years', [AcademicYearController::class, 'store']);
            Route::get('/academic-years/{academicYear}', [AcademicYearController::class, 'show']);
            Route::patch('/academic-years/{academicYear}', [AcademicYearController::class, 'update']);
            Route::get('/academic-years/{academicYear}/switch-preview', [AcademicYearController::class, 'switchPreview']);
            Route::post('/academic-years/{academicYear}/switch', [AcademicYearController::class, 'switchCurrent'])->middleware('throttle:5,1');
            Route::patch('/academic-years/{academicYear}/activate', [AcademicYearController::class, 'activate']);
            Route::patch('/academic-years/{academicYear}/deactivate', [AcademicYearController::class, 'deactivate']);

            Route::get('/subjects', [SubjectController::class, 'index']);
            Route::post('/subjects', [SubjectController::class, 'store']);
            Route::patch('/subjects/{subject}', [SubjectController::class, 'update']);
            Route::patch('/subjects/{subject}/activate', [SubjectController::class, 'activate']);
            Route::patch('/subjects/{subject}/deactivate', [SubjectController::class, 'deactivate']);

            // -----------------------------------------
            // Pengelolaan Kelas
            // -----------------------------------------

            Route::get('/classes', [ClassController::class, 'index']);
            Route::post('/classes', [ClassController::class, 'store']);
            Route::get('/classes/{class}', [ClassController::class, 'show']);
            Route::put('/classes/{class}', [ClassController::class, 'update']);
            Route::delete('/classes/{class}', [ClassController::class, 'destroy']);

            Route::get('/classes/{class}/subjects', [ClassSubjectController::class, 'index']);
            Route::post('/classes/{class}/subjects', [ClassSubjectController::class, 'store']);
            Route::delete('/classes/{class}/subjects/{subject}', [ClassSubjectController::class, 'destroy']);

            // -----------------------------------------
            // Pengelolaan Guru
            // -----------------------------------------

            Route::get('/teachers', [TeacherController::class, 'index']);
            Route::post('/teachers', [TeacherController::class, 'store']);
            Route::get('/teachers/{teacher}', [TeacherController::class, 'show']);
            Route::get('/teachers/{teacher}/monitoring', [AdminMonitoringController::class, 'teacher']);
            Route::put('/teachers/{teacher}', [TeacherController::class, 'update']);

            Route::patch(
                '/teachers/{teacher}/deactivate',
                [TeacherController::class, 'destroy']
            );

            Route::patch(
                '/teachers/{teacher}/activate',
                [TeacherController::class, 'activate']
            );

            Route::patch('/users/{user}/role', [UserRoleController::class, 'update']);

            // -----------------------------------------
            // Penugasan Guru ke Kelas
            // -----------------------------------------

            Route::get(
                '/classes/{class}/teachers',
                [TeacherAssignmentController::class, 'index']
            );

            Route::post(
                '/classes/{class}/teachers',
                [TeacherAssignmentController::class, 'store']
            );

            Route::delete(
                '/classes/{class}/teachers/{teacher}',
                [TeacherAssignmentController::class, 'destroy']
            );

            // -----------------------------------------
            // Pengelolaan Siswa
            // -----------------------------------------

            Route::get('/students', [StudentController::class, 'index']);
            Route::post('/students', [StudentController::class, 'store']);
            Route::get('/students/{student}', [StudentController::class, 'show']);
            Route::get('/students/{student}/monitoring', [AdminMonitoringController::class, 'student']);
            Route::put('/students/{student}', [StudentController::class, 'update']);

            Route::patch(
                '/students/{student}/deactivate',
                [StudentController::class, 'destroy']
            );

            Route::patch(
                '/students/{student}/activate',
                [StudentController::class, 'activate']
            );

            // -----------------------------------------
            // Penempatan dan Pemindahan Siswa
            // -----------------------------------------

            Route::get(
                '/classes/{class}/students',
                [StudentAssignmentController::class, 'index']
            );

            Route::post(
                '/classes/{class}/students',
                [StudentAssignmentController::class, 'store']
            );

            Route::post(
                '/students/{student}/transfer-class',
                [StudentAssignmentController::class, 'transfer']
            );

        });

    // =================================================
    // TEACHER API
    // =================================================

    Route::middleware('role:teacher')
        ->prefix('teacher')
        ->group(function () {

            // Dashboard Guru
            Route::get('/dashboard', [TeacherDashboardController::class, 'show']);

            // Daftar kelas yang ditugaskan kepada Guru
            Route::get('/classes', [TeacherClassController::class, 'index']);
            Route::get('/material-mappings', [TeacherClassController::class, 'materialMappings']);
            Route::get('/student-progress', [TeacherEngagementController::class, 'studentProgress']);
            Route::get('/notifications', [TeacherEngagementController::class, 'notifications']);
            Route::post('/notifications/read', [TeacherEngagementController::class, 'markNotificationsRead']);
            Route::get('/profile', [TeacherEngagementController::class, 'profile']);
            Route::patch('/profile/password', [TeacherEngagementController::class, 'updatePassword']);
            Route::get('/administrator-transfers', [TeacherAdministratorTransferController::class, 'index']);
            Route::post('/administrator-transfers/{transfer}/mfa/enrollment', [TeacherAdministratorTransferController::class, 'beginMfaEnrollment'])->whereNumber('transfer')->middleware('throttle:5,1');
            Route::post('/administrator-transfers/{transfer}/mfa/enrollment/confirm', [TeacherAdministratorTransferController::class, 'confirmMfaEnrollment'])->whereNumber('transfer')->middleware('throttle:5,1');
            Route::post('/administrator-transfers/{transfer}/accept', [TeacherAdministratorTransferController::class, 'accept'])->whereNumber('transfer')->middleware('throttle:5,1');

            Route::get('/evaluations', [TeacherEvaluationController::class, 'index']);
            Route::get('/evaluations/{evaluation}/submissions', [TeacherEvaluationController::class, 'submissions'])->whereNumber('evaluation');
            Route::get('/evaluations/{evaluation}/submissions/{attempt}', [TeacherEvaluationController::class, 'submission'])->whereNumber('evaluation')->whereNumber('attempt');
            Route::patch('/evaluations/{evaluation}/submissions/{attempt}/answers/{question}', [TeacherEvaluationController::class, 'grade'])->whereNumber('evaluation')->whereNumber('attempt')->whereNumber('question');
            Route::post('/evaluations/{evaluation}/submissions/{attempt}/initialize-objective-grades', [TeacherEvaluationController::class, 'initializeObjectiveGrades'])->whereNumber('evaluation')->whereNumber('attempt');
            Route::post('/evaluations/{evaluation}/submissions/{attempt}/publish', [TeacherEvaluationController::class, 'publishSubmission'])->whereNumber('evaluation')->whereNumber('attempt');
            Route::post('/evaluations/{evaluation}/results/publish', [TeacherEvaluationController::class, 'publishResults'])->whereNumber('evaluation');
            Route::post('/evaluations', [TeacherEvaluationController::class, 'store']);
            Route::get('/evaluations/{evaluation}', [TeacherEvaluationController::class, 'show'])->whereNumber('evaluation');
            Route::patch('/evaluations/{evaluation}', [TeacherEvaluationController::class, 'update'])->whereNumber('evaluation');
            Route::post('/evaluations/{evaluation}/publish', [TeacherEvaluationController::class, 'publish'])->whereNumber('evaluation');
            Route::post('/evaluations/{evaluation}/archive', [TeacherEvaluationController::class, 'archive'])->whereNumber('evaluation');
            Route::post('/evaluations/{evaluation}/questions', [TeacherEvaluationController::class, 'storeQuestion'])->whereNumber('evaluation');
            Route::patch('/evaluations/{evaluation}/questions/reorder', [TeacherEvaluationController::class, 'reorderQuestions'])->whereNumber('evaluation');
            Route::patch('/evaluations/{evaluation}/questions/{question}', [TeacherEvaluationController::class, 'updateQuestion'])->whereNumber('evaluation')->whereNumber('question');
            Route::delete('/evaluations/{evaluation}/questions/{question}', [TeacherEvaluationController::class, 'destroyQuestion'])->whereNumber('evaluation')->whereNumber('question');
            Route::post('/evaluations/{evaluation}/questions/{question}/attachments', [TeacherEvaluationController::class, 'storeAttachment'])->whereNumber('evaluation')->whereNumber('question');
            Route::patch('/evaluations/{evaluation}/questions/{question}/attachments/{attachment}', [TeacherEvaluationController::class, 'updateAttachmentAlt'])->whereNumber('evaluation')->whereNumber('question')->whereNumber('attachment');
            Route::delete('/evaluations/{evaluation}/questions/{question}/attachments/{attachment}', [TeacherEvaluationController::class, 'destroyAttachment'])->whereNumber('evaluation')->whereNumber('question')->whereNumber('attachment');
            Route::get('/evaluations/{evaluation}/questions/{question}/attachments/{attachment}', [TeacherEvaluationController::class, 'showAttachment'])->whereNumber('evaluation')->whereNumber('question')->whereNumber('attachment')->name('api.teacher.evaluations.attachments.show');

            Route::get('/materials', [TeacherLearningMaterialController::class, 'index']);
            Route::post('/materials', [TeacherLearningMaterialController::class, 'store']);
            Route::post('/materials/extract', [TeacherInclusiveStudioController::class, 'extract'])->middleware('throttle:5,1');
            Route::post('/materials/{material}/simplification', [TeacherInclusiveStudioController::class, 'generate'])->middleware('throttle:5,1');
            Route::post('/materials/{material}/simplification/{revision}/save', [TeacherInclusiveStudioController::class, 'save']);
            Route::post('/materials/{material}/simplification/{revision}/approve', [TeacherInclusiveStudioController::class, 'approve']);
            Route::post('/materials/{material}/accessibility-check', [TeacherInclusiveStudioController::class, 'accessibility']);
            Route::get('/materials/{material}', [TeacherLearningMaterialController::class, 'show']);
            Route::patch('/materials/{material}', [TeacherLearningMaterialController::class, 'update']);
            Route::post('/materials/{material}/publish', [TeacherLearningMaterialController::class, 'publish']);
            Route::post('/materials/{material}/archive', [TeacherLearningMaterialController::class, 'archive']);
            Route::post('/materials/{material}/attachments', [TeacherLearningMaterialController::class, 'attach']);
            Route::delete(
                '/materials/{material}/attachments/{attachment}',
                [TeacherLearningMaterialController::class, 'removeAttachment'],
            );

            // Structured LMS: Semesters, Kurikulum Merdeka Fase D CP/TP/ATP, Learning Weeks, Assignments, Reports
            Route::prefix('lms')->group(function () {
                Route::get('/semesters', [TeacherStructuredLmsController::class, 'semesters']);
                Route::post('/semesters', [TeacherStructuredLmsController::class, 'storeSemester']);
                Route::get('/curriculum-outcomes', [TeacherStructuredLmsController::class, 'curriculumOutcomes']);
                Route::post('/curriculum-outcomes', [TeacherStructuredLmsController::class, 'storeCurriculumOutcome']);
                Route::get('/weeks', [TeacherStructuredLmsController::class, 'weeks']);
                Route::post('/weeks', [TeacherStructuredLmsController::class, 'storeWeek']);
                Route::patch('/weeks/{week}', [TeacherStructuredLmsController::class, 'updateWeek'])->whereNumber('week');
                Route::delete('/weeks/{week}', [TeacherStructuredLmsController::class, 'destroyWeek'])->whereNumber('week');
                Route::post('/weeks/{week}/attach-material', [TeacherStructuredLmsController::class, 'attachMaterial'])->whereNumber('week');
                Route::post('/weeks/{week}/attach-evaluation', [TeacherStructuredLmsController::class, 'attachEvaluation'])->whereNumber('week');
                Route::get('/assignments', [TeacherStructuredLmsController::class, 'assignments']);
                Route::post('/assignments', [TeacherStructuredLmsController::class, 'storeAssignment']);
                Route::get('/assignments/{assignment}/submissions', [TeacherStructuredLmsController::class, 'submissions'])->whereNumber('assignment');
                Route::post('/assignments/{assignment}/submissions/{submission}/grade', [TeacherStructuredLmsController::class, 'gradeSubmission'])->whereNumber('assignment')->whereNumber('submission');
                Route::get('/reports/semester', [TeacherStructuredLmsController::class, 'semesterReport']);
                Route::post('/semesters/{semester}/finalize-student/{student}', [TeacherStructuredLmsController::class, 'finalizeStudentCompletion'])->whereNumber('semester')->whereNumber('student');
            });

            Route::prefix('question-bank')->group(function () {
                Route::get('/', [TeacherQuestionBankController::class, 'index']);
                Route::post('/', [TeacherQuestionBankController::class, 'store']);
                Route::patch('/{item}', [TeacherQuestionBankController::class, 'update'])->whereNumber('item');
                Route::delete('/{item}', [TeacherQuestionBankController::class, 'destroy'])->whereNumber('item');
                Route::post('/generate-evaluation', [TeacherQuestionBankController::class, 'generateEvaluation']);
            });
        });

    // =================================================
    // STUDENT API
    // =================================================

    Route::middleware('role:student')
        ->prefix('student')
        ->group(function () {

            Route::get('/accessibility-preferences', [AccessibilityPreferenceController::class, 'show']);
            Route::patch('/accessibility-preferences', [AccessibilityPreferenceController::class, 'update']);
            Route::post('/accessibility-preferences/reset', [AccessibilityPreferenceController::class, 'reset']);
            Route::get('/my-class', [StudentMyClassController::class, 'show']);
            Route::get('/dashboard', [StudentDashboardController::class, 'show']);
            Route::get('/recommendations', [StudentAiLearningController::class, 'recommendations']);
            Route::get('/ai-learning/availability', [StudentAiLearningController::class, 'availability']);
            Route::post('/materials/{material}/explain', [StudentAiLearningController::class, 'explain'])
                ->whereNumber('material')->middleware('throttle:5,1');
            Route::get('/progress', [StudentEngagementController::class, 'progress']);
            Route::post('/materials/{material}/progress', [StudentEngagementController::class, 'toggleMaterialProgress'])
                ->whereNumber('material');
            Route::get('/bookmarks', [StudentEngagementController::class, 'bookmarks']);
            Route::post('/materials/{material}/bookmark', [StudentEngagementController::class, 'toggleBookmark'])
                ->whereNumber('material');
            Route::get('/profile', [StudentEngagementController::class, 'profile']);
            Route::patch('/profile', [StudentEngagementController::class, 'updateProfile']);
            Route::get('/notifications', [StudentEngagementController::class, 'notifications']);
            Route::post('/notifications/read', [StudentEngagementController::class, 'markNotificationsRead']);
            Route::get('/evaluations', [StudentEvaluationController::class, 'index']);
            Route::get('/evaluations/{evaluation}', [StudentEvaluationController::class, 'show'])->whereNumber('evaluation');
            Route::get('/evaluations/{evaluation}/result', [StudentEvaluationController::class, 'result'])->whereNumber('evaluation');
            Route::get('/evaluations/{evaluation}/attempt', [StudentEvaluationController::class, 'attempt'])->whereNumber('evaluation');
            Route::post('/evaluations/{evaluation}/attempt', [StudentEvaluationController::class, 'start'])->whereNumber('evaluation');
            Route::put('/evaluations/{evaluation}/attempts/{attempt}/answers/{question}', [StudentEvaluationController::class, 'saveAnswer'])
                ->whereNumber('evaluation')->whereNumber('attempt')->whereNumber('question');
            Route::post('/evaluations/{evaluation}/attempts/{attempt}/submit', [StudentEvaluationController::class, 'submit'])
                ->whereNumber('evaluation')->whereNumber('attempt');
            Route::get('/evaluations/{evaluation}/questions/{question}/attachments/{attachment}', [StudentEvaluationController::class, 'attachment'])
                ->whereNumber('evaluation')->whereNumber('question')->whereNumber('attachment')
                ->name('api.student.evaluations.attachments.show');
            Route::get('/materials', [StudentLearningMaterialController::class, 'index']);
            Route::get('/materials/{material}', [StudentLearningMaterialController::class, 'show']);
            Route::get('/materials/{material}/audio', [StudentLearningMaterialController::class, 'audio'])
                ->whereNumber('material')->middleware('throttle:student-material-audio');
            Route::post('/materials/{material}/audio', [StudentLearningMaterialController::class, 'selectedAudio'])
                ->whereNumber('material')->middleware('throttle:student-material-audio');
            Route::get(
                '/materials/{material}/attachments/{attachment}',
                [StudentLearningMaterialController::class, 'attachment'],
            );

            // Structured LMS: Weekly Learning Timeline, Objectives, Homework/Project Submission, Semester Summary
            Route::prefix('lms')->group(function () {
                Route::get('/subjects', [StudentStructuredLmsController::class, 'subjects']);
                Route::get('/subjects/{subject}', [StudentStructuredLmsController::class, 'subjectDetail'])->whereNumber('subject');
                Route::get('/timeline', [StudentStructuredLmsController::class, 'timeline']);
                Route::post('/weeks/{week}/objectives/{index}/toggle', [StudentStructuredLmsController::class, 'toggleObjective'])->whereNumber('week')->whereNumber('index');
                Route::post('/assignments/{assignment}/submit', [StudentStructuredLmsController::class, 'submitAssignment'])->whereNumber('assignment');
                Route::get('/semester-summary', [StudentStructuredLmsController::class, 'semesterSummary']);
            });
        });

});
