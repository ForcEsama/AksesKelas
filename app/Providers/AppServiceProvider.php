<?php

namespace App\Providers;

use App\Services\StudentAccessibilityPreferenceResolver;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer([
            'student.dashboard',
            'student.my-class',
            'student.materials',
            'student.material-detail',
            'student.accessibility-settings',
            'student.evaluations',
            'student.evaluation-detail',
            'student.evaluation-attempt',
            'student.evaluation-result',
            'student.progress',
            'student.bookmarks',
            'student.notifications',
            'student.profile',
        ], function ($view): void {
            $preferences = app(StudentAccessibilityPreferenceResolver::class)->forRequest(request());

            $view->with('studentAccessibilityPreferences', $preferences);
        });
    }
}
