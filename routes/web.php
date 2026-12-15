<?php

use App\Http\Controllers\Admin\AdminPageController;
use App\Http\Controllers\Api\Admin\StepUpController;
use App\Http\Controllers\Api\TeacherEvaluationController;
use App\Http\Controllers\Auth\AdminMfaWebController;
use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\StudentAccessibilitySettingsController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudentEngagementPageController;
use App\Http\Controllers\StudentEvaluationsPageController;
use App\Http\Controllers\StudentMaterialDetailPageController;
use App\Http\Controllers\StudentMaterialsPageController;
use App\Http\Controllers\StudentMyClassPageController;
use App\Http\Controllers\StudentRecommendationsPageController;
use App\Http\Controllers\StructuredLmsPageController;
use App\Http\Controllers\TeacherClassesPageController;
use App\Http\Controllers\TeacherCreateMaterialPageController;
use App\Http\Controllers\TeacherDashboardPageController;
use App\Http\Controllers\TeacherEditMaterialPageController;
use App\Http\Controllers\TeacherEngagementPageController;
use App\Http\Controllers\TeacherEvaluationsPageController;
use App\Http\Controllers\TeacherInclusiveStudioPageController;
use App\Http\Controllers\TeacherMaterialsPageController;
use App\Http\Controllers\TeacherSubjectsPageController;
use App\Http\Middleware\ThrottleLoginAttempts;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('home'))->name('home');
Route::get('/demo', fn () => view('demo', [
    'apkDownloadUrl' => config('demo.apk_download_url'),
    'demoStudentEmail' => config('demo.student_email'),
]))->name('demo');
Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [WebAuthController::class, 'login'])
    ->middleware(ThrottleLoginAttempts::class.':web')
    ->name('login.submit');
Route::get('/admin/mfa', [AdminMfaWebController::class, 'show'])->name('admin.mfa.show');
Route::post('/admin/mfa', [AdminMfaWebController::class, 'verify'])
    ->middleware('throttle:5,1')
    ->name('admin.mfa.verify');
Route::middleware(['auth', 'active', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminPageController::class, 'show'])->name('dashboard');
        Route::post('/security/step-up', [StepUpController::class, 'issue'])
            ->middleware('throttle:5,1')
            ->name('security.step-up');
        Route::get('/{section}', [AdminPageController::class, 'show'])
            ->whereIn('section', ['students', 'teachers', 'classes', 'subjects', 'academic-years', 'monitoring-students', 'monitoring-teachers', 'profile', 'security', 'audit-log', 'sessions', 'system-config', 'emergency-content', 'emergency-notifications', 'emergency-activity', 'administrator-transfer'])
            ->name('section');
    });
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/guru', TeacherDashboardPageController::class)
        ->middleware('role:teacher')
        ->name('teacher.dashboard');
    Route::get('/guru/kelas', TeacherClassesPageController::class)
        ->middleware('role:teacher')
        ->name('teacher.classes');
    Route::get('/guru/mata-pelajaran', TeacherSubjectsPageController::class)
        ->middleware('role:teacher')
        ->name('teacher.subjects');
    Route::get('/guru/studio-konten', TeacherInclusiveStudioPageController::class)
        ->middleware('role:teacher')
        ->name('teacher.studio');
    Route::get('/guru/evaluasi', [TeacherEvaluationsPageController::class, 'index'])
        ->middleware('role:teacher')
        ->name('teacher.evaluations.index');
    Route::get('/guru/evaluasi/buat', [TeacherEvaluationsPageController::class, 'create'])
        ->middleware('role:teacher')
        ->name('teacher.evaluations.create');
    Route::get('/guru/evaluasi/{evaluation}/penilaian', [TeacherEvaluationsPageController::class, 'grading'])
        ->whereNumber('evaluation')
        ->middleware('role:teacher')
        ->name('teacher.evaluations.grading');
    Route::get('/guru/evaluasi/{evaluation}/penilaian/{attempt}', [TeacherEvaluationsPageController::class, 'submission'])
        ->whereNumber('evaluation')->whereNumber('attempt')
        ->middleware('role:teacher')
        ->name('teacher.evaluations.grading.submission');
    Route::get('/guru/evaluasi/{evaluation}', [TeacherEvaluationsPageController::class, 'edit'])
        ->whereNumber('evaluation')
        ->middleware('role:teacher')
        ->name('teacher.evaluations.edit');
    Route::get('/guru/evaluasi/{evaluation}/soal/{question}/lampiran/{attachment}', [TeacherEvaluationController::class, 'showAttachment'])
        ->whereNumber('evaluation')->whereNumber('question')->whereNumber('attachment')
        ->middleware('role:teacher')
        ->name('teacher.evaluations.attachments.show');
    Route::get('/guru/kelas/{classId}/materi', TeacherMaterialsPageController::class)
        ->whereNumber('classId')
        ->middleware('role:teacher')
        ->name('teacher.materials');
    Route::get('/guru/kelas/{classId}/materi/buat', TeacherCreateMaterialPageController::class)
        ->whereNumber('classId')
        ->middleware('role:teacher')
        ->name('teacher.materials.create');
    Route::get('/guru/kelas/{classId}/materi/{material}/edit', TeacherEditMaterialPageController::class)
        ->whereNumber('classId')
        ->whereNumber('material')
        ->middleware('role:teacher')
        ->name('teacher.materials.edit');
    Route::get('/guru/perkembangan-siswa', [TeacherEngagementPageController::class, 'studentProgress'])
        ->middleware('role:teacher')
        ->name('teacher.student-progress');
    Route::get('/guru/rencana-belajar', [StructuredLmsPageController::class, 'teacherLearningPlan'])
        ->middleware('role:teacher')
        ->name('teacher.learning-plan');
    Route::get('/guru/notifikasi', [TeacherEngagementPageController::class, 'notifications'])
        ->middleware('role:teacher')
        ->name('teacher.notifications');
    Route::get('/guru/pengalihan-administrator', [TeacherEngagementPageController::class, 'administratorTransfer'])
        ->middleware('role:teacher')
        ->name('teacher.administrator-transfer');
    Route::get('/guru/profil', [TeacherEngagementPageController::class, 'profile'])
        ->middleware('role:teacher')
        ->name('teacher.profile');
    Route::get('/dashboard', StudentDashboardController::class)
        ->middleware('role:student')
        ->name('student.dashboard');
    Route::get('/rekomendasi-belajar', StudentRecommendationsPageController::class)
        ->middleware('role:student')
        ->name('student.recommendations');
    Route::get('/kelas-saya', StudentMyClassPageController::class)
        ->middleware('role:student')
        ->name('student.my-class');
    Route::get('/rencana-belajar', [StructuredLmsPageController::class, 'studentLearningPlan'])
        ->middleware('role:student')
        ->name('student.learning-plan');
    Route::get('/materi', StudentMaterialsPageController::class)
        ->middleware('role:student')
        ->name('student.materials');
    Route::get('/materi/mapel/{subject}', [StructuredLmsPageController::class, 'studentSubjectDetail'])
        ->whereNumber('subject')
        ->middleware('role:student')
        ->name('student.materials.subject');
    Route::get('/materi/{material}', StudentMaterialDetailPageController::class)
        ->whereNumber('material')
        ->middleware('role:student')
        ->name('student.materials.detail');
    Route::get('/evaluasi', [StudentEvaluationsPageController::class, 'index'])
        ->middleware('role:student')
        ->name('student.evaluations');
    Route::get('/evaluasi/{evaluation}', [StudentEvaluationsPageController::class, 'show'])
        ->whereNumber('evaluation')
        ->middleware('role:student')
        ->name('student.evaluations.detail');
    Route::get('/evaluasi/{evaluation}/pengerjaan', [StudentEvaluationsPageController::class, 'attempt'])
        ->whereNumber('evaluation')
        ->middleware('role:student')
        ->name('student.evaluations.attempt');
    Route::get('/evaluasi/{evaluation}/hasil', [StudentEvaluationsPageController::class, 'result'])
        ->whereNumber('evaluation')
        ->middleware('role:student')
        ->name('student.evaluations.result');
    Route::get('/siswa/pengaturan-aksesibilitas', [StudentAccessibilitySettingsController::class, 'show'])
        ->middleware('role:student')
        ->name('student.accessibility-settings');
    Route::post('/siswa/pengaturan-aksesibilitas', [StudentAccessibilitySettingsController::class, 'update'])
        ->middleware('role:student')
        ->name('student.accessibility-settings.update');
    Route::post('/siswa/pengaturan-aksesibilitas/reset', [StudentAccessibilitySettingsController::class, 'reset'])
        ->middleware('role:student')
        ->name('student.accessibility-settings.reset');
    Route::get('/progres', [StudentEngagementPageController::class, 'progress'])
        ->middleware('role:student')
        ->name('student.progress');
    Route::get('/bookmark', [StudentEngagementPageController::class, 'bookmarks'])
        ->middleware('role:student')
        ->name('student.bookmarks');
    Route::get('/notifikasi', [StudentEngagementPageController::class, 'notifications'])
        ->middleware('role:student')
        ->name('student.notifications');
    Route::get('/profil', [StudentEngagementPageController::class, 'profile'])
        ->middleware('role:student')
        ->name('student.profile');
    Route::get('/auth/success', [WebAuthController::class, 'success'])->name('auth.success');
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');
});
