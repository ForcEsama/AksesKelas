<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentObjectiveCompletion extends Model
{
    protected $fillable = [
        'school_id',
        'student_id',
        'learning_week_id',
        'objective_index',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'objective_index' => 'integer',
            'completed_at' => 'immutable_datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }

    public function learningWeek(): BelongsTo
    {
        return $this->belongsTo(LearningWeek::class);
    }
}
