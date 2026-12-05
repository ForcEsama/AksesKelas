<?php

namespace App\Services;

use App\Models\AccessibilityPreference;
use App\Models\User;
use Illuminate\Http\Request;

class StudentAccessibilityPreferenceResolver
{
    private const REQUEST_CACHE_KEY = self::class.'.resolved';

    /**
     * Resolve the authenticated student's saved preferences without creating a record.
     * Values are allowlisted before they reach HTML attributes, and the request-local cache
     * avoids repeating the role and preference queries across composed student views.
     */
    public function forRequest(Request $request): array
    {
        $student = $request->user();

        if (! $student instanceof User || ! $student->is_active || ! $student->hasRole('student')) {
            return AccessibilityPreference::DEFAULTS;
        }

        $cache = $request->attributes->get(self::REQUEST_CACHE_KEY, []);
        $userId = (string) $student->getKey();

        if (array_key_exists($userId, $cache)) {
            return $cache[$userId];
        }

        $stored = $student->accessibilityPreference()->first();
        $resolved = AccessibilityPreference::DEFAULTS;

        foreach (AccessibilityPreference::ALLOWED_VALUES as $field => $allowedValues) {
            $value = $stored?->getAttribute($field);

            if ($field === 'audio_playback_speed' && $value !== null) {
                $value = (float) $value;
            }

            if (in_array($value, $allowedValues, true)) {
                $resolved[$field] = $value;
            }
        }

        $cache[$userId] = $resolved;
        $request->attributes->set(self::REQUEST_CACHE_KEY, $cache);

        return $resolved;
    }
}
