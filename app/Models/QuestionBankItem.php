<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QuestionBankItem extends Model
{
    public const TYPES = ['multiple_choice', 'true_false', 'short_answer'];

    public const DIFFICULTIES = ['easy', 'medium', 'hard'];

    protected $fillable = [
        'school_id',
        'subject_id',
        'curriculum_outcome_id',
        'created_by',
        'grade_level',
        'semester_term',
        'topic',
        'learning_objective',
        'type',
        'difficulty',
        'prompt',
        'options',
        'answer_key',
        'explanation',
        'points',
        'usage_count',
        'last_used_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'semester_term' => 'integer',
            'options' => 'array',
            'points' => 'float',
            'usage_count' => 'integer',
            'last_used_at' => 'immutable_datetime',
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

    public function curriculumOutcome(): BelongsTo
    {
        return $this->belongsTo(CurriculumOutcome::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function evaluationQuestions(): HasMany
    {
        return $this->hasMany(EvaluationQuestion::class);
    }
}
