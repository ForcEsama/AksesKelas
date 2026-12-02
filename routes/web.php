<?php

use App\Http\Controllers\Auth\WebAuthController;
use App\Http\Controllers\Admin\AdminPageController;
use App\Http\Controllers\StudentDashboardController;
use App\Http\Controllers\StudentMaterialDetailPageController;
use App\Http\Controllers\StudentMaterialsPageController;
use App\Http\Controllers\StudentMyClassPageController;
use App\Http\Controllers\TeacherDashboardPageController;
use App\Http\Middleware\ThrottleLoginAttempts;
use Illuminate\Support\Facades\Route;

Route::get('/', [WebAuthController::class, 'showLogin'])->name('home');
Route::get('/login', [WebAuthController::class, 'showLogin'])->name('login');
Route::post('/login', [WebAuthController::class, 'login'])
    ->middleware(ThrottleLoginAttempts::class.':web')
    ->name('login.submit');
Route::middleware(['auth', 'active', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::get('/', [AdminPageController::class, 'show'])->name('dashboard');
        Route::get('/{section}', [AdminPageController::class, 'show'])
            ->whereIn('section', ['students', 'teachers', 'classes', 'subjects', 'academic-years', 'monitoring-students', 'monitoring-teachers'])
            ->name('section');
    });
Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/guru', TeacherDashboardPageController::class)
        ->middleware('role:teacher')
        ->name('teacher.dashboard');
    Route::get('/dashboard', StudentDashboardController::class)
        ->middleware('role:student')
        ->name('student.dashboard');
    Route::get('/kelas-saya', StudentMyClassPageController::class)
        ->middleware('role:student')
        ->name('student.my-class');
    Route::get('/materi', StudentMaterialsPageController::class)
        ->middleware('role:student')
        ->name('student.materials');
    Route::get('/materi/{material}', StudentMaterialDetailPageController::class)
        ->whereNumber('material')
        ->middleware('role:student')
        ->name('student.materials.detail');
    Route::get('/auth/success', [WebAuthController::class, 'success'])->name('auth.success');
    Route::post('/logout', [WebAuthController::class, 'logout'])->name('logout');
});
