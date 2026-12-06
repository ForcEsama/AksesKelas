<?php

namespace App\Http\Requests\Teacher;

use App\Models\Evaluation;
use App\Services\EvaluationAccess;
use Illuminate\Foundation\Http\FormRequest;

class ReorderEvaluationQuestionsRequest extends FormRequest
{
    public function authorize(EvaluationAccess $access): bool
    {
        return $this->route('evaluation') instanceof Evaluation
            && $access->canManageDraft($this->user(), $this->route('evaluation'));
    }

    public function rules(): array
    {
        return ['question_ids' => ['required', 'array', 'max:100'], 'question_ids.*' => ['required', 'integer', 'distinct', 'min:1']];
    }
}
