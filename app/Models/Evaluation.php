<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    public const STATUSES = ['draft', 'published', 'archived'];

    public const ASSESSMENT_CATEGORIES = [
        'practice',
        'quiz',
        'homework',
        'uts_pts',
        'uas_pas',
        'final_project',
        'remedial',
        'enrichment',
    ];

    protected $fillable = [
        'semester_id',
        'learning_week_id',
        'assessment_category',
        'title',
        'instructions',
        'opens_at',
        'closes_at',
    ];

    protected function casts(): array
    {
        return [
            'opens_at' => 'immutable_datetime',
            'closes_at' => 'immutable_datetime',
            'published_at' => 'immutable_datetime',
            'archived_at' => 'immutable_datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function classSubject(): BelongsTo
    {
        return $this->belongsTo(ClassSubject::class);
    }

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function learningWeek(): BelongsTo
    {
        return $this->belongsTo(LearningWeek::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(EvaluationQuestion::class)->where('is_active', true)->orderBy('position');
    }

    public function attempts(): HasMany
    {
        return $this->hasMany(EvaluationAttempt::class);
    }
}
