<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningUnit extends Model
{
    public const STATUSES = ['draft', 'published', 'archived'];

    protected $fillable = [
        'school_id',
        'semester_id',
        'class_subject_id',
        'curriculum_outcome_id',
        'created_by',
        'unit_number',
        'title',
        'description',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'unit_number' => 'integer',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    public function curriculumOutcome(): BelongsTo
    {
        return $this->belongsTo(CurriculumOutcome::class);
    }

    public function weeks(): HasMany
    {
        return $this->hasMany(LearningWeek::class)->orderBy('week_number');
    }
}
