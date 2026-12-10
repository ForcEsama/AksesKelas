<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ExplainLearningMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'selected_text' => ['required', 'string', 'min:1', 'max:500'],
            'mode' => ['required', 'string', Rule::in(['term', 'passage'])],
            'external_processing_approved' => ['required', 'accepted'],
        ];
    }
}
