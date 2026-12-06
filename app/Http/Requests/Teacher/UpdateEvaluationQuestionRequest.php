<?php

namespace App\Http\Requests\Teacher;

use App\Models\Evaluation;
use App\Services\EvaluationAccess;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEvaluationQuestionRequest extends FormRequest
{
    public function authorize(EvaluationAccess $access): bool
    {
        return $this->route('evaluation') instanceof Evaluation
            && $access->canManageDraft($this->user(), $this->route('evaluation'));
    }

    public function rules(): array
    {
        return [
            'type' => ['sometimes', 'required', Rule::in(['multiple_choice', 'true_false', 'short_answer'])],
            'prompt' => ['sometimes', 'nullable', 'string', 'max:20000'],
            'max_points' => ['sometimes', 'nullable', 'numeric', 'gt:0', 'max:10000'],
            'is_required' => ['sometimes', 'boolean'],
            'confirm_type_change' => ['sometimes', 'boolean'],
            'position' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'options' => ['sometimes', 'array', 'max:20'],
            'options.*.label' => ['required_with:options', 'string', 'max:1000'],
            'options.*.is_correct' => ['required_with:options', 'boolean'],
        ];
    }
}
