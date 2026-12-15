<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CurriculumOutcome extends Model
{
    public const GRADE_LEVELS = ['VII', 'VIII', 'IX'];

    protected $fillable = [
        'school_id',
        'subject_id',
        'fase',
        'grade_level',
        'cp_code',
        'cp_description',
        'tp_code',
        'tp_description',
        'atp_order',
        'semester_term',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'atp_order' => 'integer',
            'semester_term' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function learningWeeks(): HasMany
    {
        return $this->hasMany(LearningWeek::class);
    }
}
