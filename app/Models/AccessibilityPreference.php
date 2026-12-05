<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AccessibilityPreference extends Model
{
    public const DEFAULTS = [
        'font_size' => 'default',
        'font_family' => 'poppins',
        'contrast_mode' => 'standard',
        'line_spacing' => 'normal',
        'paragraph_spacing' => 'normal',
        'preferred_material_format' => 'automatic',
        'audio_playback_speed' => 1.00,
    ];

    public const ALLOWED_VALUES = [
        'font_size' => ['default', 'large', 'larger'],
        'font_family' => ['poppins', 'system'],
        'contrast_mode' => ['standard', 'high'],
        'line_spacing' => ['normal', 'relaxed', 'wide'],
        'paragraph_spacing' => ['normal', 'relaxed', 'wide'],
        'preferred_material_format' => ['automatic', 'text', 'audio', 'visual', 'simplified'],
        'audio_playback_speed' => [0.75, 1.00, 1.25, 1.50, 1.75, 2.00],
    ];

    protected $fillable = [
        'user_id',
        'font_size',
        'font_family',
        'contrast_mode',
        'line_spacing',
        'paragraph_spacing',
        'preferred_material_format',
        'audio_playback_speed',
    ];

    protected function casts(): array
    {
        return [
            'audio_playback_speed' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Return persisted values merged with the approved defaults for API output. */
    public function effectiveValues(): array
    {
        return array_merge(self::DEFAULTS, $this->only(array_keys(self::DEFAULTS)));
    }
}
