<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EvaluationQuestionAttachment extends Model
{
    use SoftDeletes;

    protected $fillable = ['alt_text'];

    protected $hidden = ['disk', 'file_path'];

    protected function casts(): array
    {
        return ['file_size' => 'integer'];
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(EvaluationQuestion::class, 'question_id');
    }
}
