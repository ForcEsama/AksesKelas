<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\Student\UpdateAccessibilityPreferenceRequest;
use App\Models\AccessibilityPreference;
use App\Services\StudentAccessibilityPreferenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AccessibilityPreferenceController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $preference = $request->user()->accessibilityPreference;

        return response()->json([
            'message' => 'Preferensi aksesibilitas berhasil diambil.',
            'data' => $preference?->effectiveValues() ?? AccessibilityPreference::DEFAULTS,
        ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }

    public function update(
        UpdateAccessibilityPreferenceRequest $request,
        StudentAccessibilityPreferenceService $preferences,
    ): JsonResponse {
        $preference = $preferences->update($request->user(), $request->validated());

        return response()->json([
            'message' => 'Preferensi aksesibilitas berhasil disimpan.',
            'data' => $preference->effectiveValues(),
        ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }

    public function reset(Request $request, StudentAccessibilityPreferenceService $preferences): JsonResponse
    {
        if ($request->all() !== []) {
            throw ValidationException::withMessages([
                'preferences' => 'Atur ulang tidak menerima payload atau parameter preferensi.',
            ]);
        }

        $preference = $preferences->reset($request->user());

        return response()->json([
            'message' => 'Preferensi aksesibilitas berhasil diatur ulang.',
            'data' => $preference->effectiveValues(),
        ], 200, [], JSON_PRESERVE_ZERO_FRACTION);
    }
}
