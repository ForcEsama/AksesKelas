<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningWeek extends Model
{
    public const WEEK_TYPES = ['regular', 'uts_pts', 'uas_pas', 'project', 'remedial_enrichment'];

    public const STATUSES = ['draft', 'published', 'archived'];

    protected $fillable = [
        'school_id',
        'semester_id',
        'class_subject_id',
        'learning_unit_id',
        'curriculum_outcome_id',
        'created_by',
        'week_number',
        'title',
        'summary',
        'start_date',
        'end_date',
        'week_type',
        'learning_objectives',
        'activities',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'week_number' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'learning_objectives' => 'array',
            'activities' => 'array',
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

    public function learningUnit(): BelongsTo
    {
        return $this->belongsTo(LearningUnit::class);
    }

    public function curriculumOutcome(): BelongsTo
    {
        return $this->belongsTo(CurriculumOutcome::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function materials(): HasMany
    {
        return $this->hasMany(LearningMaterial::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(LearningAssignment::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function objectiveCompletions(): HasMany
    {
        return $this->hasMany(StudentObjectiveCompletion::class);
    }
}
