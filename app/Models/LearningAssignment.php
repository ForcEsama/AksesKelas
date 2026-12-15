<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LearningAssignment extends Model
{
    public const TYPES = ['homework', 'final_project', 'remedial', 'enrichment'];

    public const STATUSES = ['draft', 'published', 'archived'];

    protected $fillable = [
        'school_id',
        'semester_id',
        'class_subject_id',
        'learning_week_id',
        'created_by',
        'title',
        'instructions',
        'assignment_type',
        'max_score',
        'rubric',
        'due_at',
        'allow_late_submission',
        'status',
        'published_at',
    ];

    protected function casts(): array
    {
        return [
            'max_score' => 'integer',
            'rubric' => 'array',
            'due_at' => 'immutable_datetime',
            'allow_late_submission' => 'boolean',
            'published_at' => 'immutable_datetime',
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

    public function learningWeek(): BelongsTo
    {
        return $this->belongsTo(LearningWeek::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(AssignmentSubmission::class);
    }
}
