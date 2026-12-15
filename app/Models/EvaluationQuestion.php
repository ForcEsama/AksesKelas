<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class EvaluationQuestion extends Model
{
    use SoftDeletes;

    public const TYPES = ['multiple_choice', 'true_false', 'short_answer'];

    protected $fillable = [
        'question_bank_item_id',
        'position',
        'type',
        'prompt',
        'max_points',
        'is_required',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'max_points' => 'decimal:2',
            'is_required' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function evaluation(): BelongsTo
    {
        return $this->belongsTo(Evaluation::class);
    }

    public function questionBankItem(): BelongsTo
    {
        return $this->belongsTo(QuestionBankItem::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(EvaluationQuestionOption::class, 'question_id')->orderBy('position');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(EvaluationQuestionAttachment::class, 'question_id')->orderBy('id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(EvaluationAnswer::class, 'question_id');
    }
}
