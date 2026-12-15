<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssignmentSubmission extends Model
{
    public const STATUSES = ['submitted', 'graded', 'returned'];

    protected $fillable = [
        'school_id',
        'learning_assignment_id',
        'student_id',
        'submission_text',
        'attachment_path',
        'attachment_name',
        'submitted_at',
        'is_late',
        'status',
        'score',
        'rubric_scores',
        'teacher_feedback',
        'graded_by',
        'graded_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'immutable_datetime',
            'is_late' => 'boolean',
            'score' => 'float',
            'rubric_scores' => 'array',
            'graded_at' => 'immutable_datetime',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(LearningAssignment::class, 'learning_assignment_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function grader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'graded_by');
    }
}
