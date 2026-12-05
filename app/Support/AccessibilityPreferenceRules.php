<?php

namespace App\Support;

use App\Models\AccessibilityPreference;
use Illuminate\Validation\Rule;

class AccessibilityPreferenceRules
{
    /** Return the shared server-side allowlist used by Website and API updates. */
    public static function rules(): array
    {
        return [
            'font_size' => ['sometimes', 'required', 'string', Rule::in(AccessibilityPreference::ALLOWED_VALUES['font_size'])],
            'font_family' => ['sometimes', 'required', 'string', Rule::in(AccessibilityPreference::ALLOWED_VALUES['font_family'])],
            'contrast_mode' => ['sometimes', 'required', 'string', Rule::in(AccessibilityPreference::ALLOWED_VALUES['contrast_mode'])],
            'line_spacing' => ['sometimes', 'required', 'string', Rule::in(AccessibilityPreference::ALLOWED_VALUES['line_spacing'])],
            'paragraph_spacing' => ['sometimes', 'required', 'string', Rule::in(AccessibilityPreference::ALLOWED_VALUES['paragraph_spacing'])],
            'preferred_material_format' => ['sometimes', 'required', 'string', Rule::in(AccessibilityPreference::ALLOWED_VALUES['preferred_material_format'])],
            'audio_playback_speed' => ['sometimes', 'required', 'numeric', Rule::in(AccessibilityPreference::ALLOWED_VALUES['audio_playback_speed'])],
        ];
    }

    /** Return the complete set of preference keys accepted by update requests. */
    public static function fields(): array
    {
        return array_keys(AccessibilityPreference::DEFAULTS);
    }
}
