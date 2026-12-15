<?php

namespace App\Providers;

use App\Services\StudentAccessibilityPreferenceResolver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
        if (! app()->runningInConsole() && (app()->isProduction() || request()->header('X-Forwarded-Proto') === 'https')) {
            URL::forceScheme('https');
        }
        RateLimiter::for('student-material-audio', function ($request): Limit {
            $userId = $request->user()?->getAuthIdentifier() ?? 'guest';
            $perMinute = max(1, (int) config('learning_material_audio.edge.rate_limit_per_minute', 10));

            return Limit::perMinute($perMinute)->by($userId.'|'.$request->ip());
        });

        View::composer([
            'student.dashboard',
            'student.recommendations',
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
