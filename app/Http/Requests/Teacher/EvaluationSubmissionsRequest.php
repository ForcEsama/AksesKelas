<?php

namespace App\Http\Requests\Teacher;

use App\Models\Evaluation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EvaluationSubmissionsRequest extends FormRequest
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
            'grading_status' => ['sometimes', Rule::in(['pending', 'complete'])],
            'publication_status' => ['sometimes', Rule::in(['published', 'unpublished'])],
            'search' => ['sometimes', 'string', 'max:120'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1'],
        ];
    }
}
