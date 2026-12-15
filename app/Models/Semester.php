<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Semester extends Model
{
    public const STATUSES = ['planned', 'active', 'completed'];

    protected $fillable = [
        'school_id',
        'academic_year_id',
        'term_number',
        'name',
        'start_date',
        'end_date',
        'midterm_start_date',
        'midterm_end_date',
        'final_exam_start_date',
        'final_exam_end_date',
        'status',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'term_number' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'midterm_start_date' => 'date',
            'midterm_end_date' => 'date',
            'final_exam_start_date' => 'date',
            'final_exam_end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function learningWeeks(): HasMany
    {
        return $this->hasMany(LearningWeek::class)->orderBy('week_number');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(LearningAssignment::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function completions(): HasMany
    {
        return $this->hasMany(StudentSemesterCompletion::class);
    }
}
