<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentSemesterCompletion extends Model
{
    public const STATUSES = ['in_progress', 'completed', 'needs_remedial'];

    protected $fillable = [
        'school_id',
        'semester_id',
        'class_id',
        'student_id',
        'weeks_completed',
        'weeks_total',
        'materials_completed',
        'materials_total',
        'assignments_completed',
        'assignments_total',
        'evaluations_completed',
        'evaluations_total',
        'average_score',
        'completion_status',
        'teacher_summary',
        'finalized_by',
        'finalized_at',
    ];

    protected function casts(): array
    {
        return [
            'weeks_completed' => 'integer',
            'weeks_total' => 'integer',
            'materials_completed' => 'integer',
            'materials_total' => 'integer',
            'assignments_completed' => 'integer',
            'assignments_total' => 'integer',
            'evaluations_completed' => 'integer',
            'evaluations_total' => 'integer',
            'average_score' => 'float',
            'finalized_at' => 'immutable_datetime',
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

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(ClassRoom::class, 'class_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function finalizer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'finalized_by');
    }
}
