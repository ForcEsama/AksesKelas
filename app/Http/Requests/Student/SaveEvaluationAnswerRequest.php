<?php

namespace App\Http\Requests\Student;

use Illuminate\Foundation\Http\FormRequest;

class SaveEvaluationAnswerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $allowed = ['selected_option_id', 'answer_text'];
        $unexpected = array_diff(array_keys($this->all()), $allowed);

        if ($unexpected !== []) {
            $this->merge(['_unexpected_fields' => array_values($unexpected)]);
        }
    }

    public function rules(): array
    {
        return [
            '_unexpected_fields' => ['prohibited'],
            'selected_option_id' => ['sometimes', 'nullable', 'integer', 'min:1'],
            'answer_text' => ['sometimes', 'nullable', 'string', 'max:20000'],
        ];
    }
}
