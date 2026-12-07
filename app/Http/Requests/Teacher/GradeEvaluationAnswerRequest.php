<?php

namespace App\Http\Requests\Teacher;

use App\Models\Evaluation;
use Illuminate\Foundation\Http\FormRequest;

class GradeEvaluationAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active
            && $this->user()->hasRole('teacher')
            && $this->route('evaluation') instanceof Evaluation;
    }

    public function rules(): array
    {
        return [
            'points' => ['required', 'string', 'regex:/^\d{1,6}(?:\.\d{1,2})?$/'],
            'feedback' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
