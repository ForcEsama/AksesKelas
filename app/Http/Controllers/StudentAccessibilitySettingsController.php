<?php

namespace App\Http\Controllers;

use App\Http\Requests\Student\UpdateStudentAccessibilityPreferenceRequest;
use App\Services\StudentAccessibilityPreferenceResolver;
use App\Services\StudentAccessibilityPreferenceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StudentAccessibilitySettingsController extends Controller
{
    public function show(Request $request, StudentAccessibilityPreferenceResolver $preferences): View
    {
        return view('student.accessibility-settings', [
            'preferences' => $preferences->forRequest($request),
        ]);
    }

    public function update(
        UpdateStudentAccessibilityPreferenceRequest $request,
        StudentAccessibilityPreferenceService $preferences,
    ): RedirectResponse {
        $changes = $request->validated();
        $baseline = $changes['_baseline'] ?? null;
        unset($changes['_baseline']);

        if (is_array($baseline)) {
            foreach ($changes as $field => $value) {
                if (! array_key_exists($field, $baseline)) {
                    continue;
                }

                $submitted = $field === 'audio_playback_speed' ? (float) $value : $value;
                $initial = $field === 'audio_playback_speed' ? (float) $baseline[$field] : $baseline[$field];

                if ($submitted === $initial) {
                    unset($changes[$field]);
                }
            }
        }

        if ($changes !== []) {
            $preferences->update($request->user(), $changes);
        }

        return redirect()->route('student.accessibility-settings')->with('status', 'Pengaturan aksesibilitas berhasil disimpan.');
    }

    public function reset(Request $request, StudentAccessibilityPreferenceService $preferences): RedirectResponse
    {
        $preferences->reset($request->user());

        return redirect()->route('student.accessibility-settings')->with('status', 'Pengaturan aksesibilitas dikembalikan ke nilai awal.');
    }
}
