<?php

namespace App\Http\Controllers;

use App\Http\Requests\Student\UpdateStudentAccessibilityPreferenceRequest;
use App\Models\AccessibilityPreference;
use App\Services\StudentAccessibilityPreferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentAccessibilitySettingsController extends Controller
{
    public function show(Request $request): View
    {
        return view('student.accessibility-settings', [
            'preferences' => $request->user()->accessibilityPreference?->effectiveValues() ?? AccessibilityPreference::DEFAULTS,
        ]);
    }

    public function update(
        UpdateStudentAccessibilityPreferenceRequest $request,
        StudentAccessibilityPreferenceService $preferences,
    ): RedirectResponse {
        $preferences->update($request->user(), $request->validated());

        return redirect()->route('student.accessibility-settings')->with('status', 'Pengaturan aksesibilitas berhasil disimpan.');
    }

    public function reset(Request $request, StudentAccessibilityPreferenceService $preferences): RedirectResponse
    {
        $preferences->reset($request->user());

        return redirect()->route('student.accessibility-settings')->with('status', 'Pengaturan aksesibilitas dikembalikan ke nilai awal.');
    }
}
