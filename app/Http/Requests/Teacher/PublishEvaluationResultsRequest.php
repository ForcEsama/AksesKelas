<?php

namespace App\Http\Requests\Teacher;

use App\Models\Evaluation;
use Illuminate\Foundation\Http\FormRequest;

class PublishEvaluationResultsRequest extends FormRequest
{
    public function authorize(): bool
    {
        $evaluation = $this->route('evaluation');

        return $this->user()?->is_active
            && $this->user()->hasRole('teacher')
            && $evaluation instanceof Evaluation;
    }

    public function rules(): array
    {
        return [
            'confirmed' => ['required', 'accepted'],
            'attempt_ids' => ['sometimes', 'array', 'min:1', 'max:100'],
            'attempt_ids.*' => ['required', 'integer', 'min:1', 'distinct'],
        ];
    }
}
