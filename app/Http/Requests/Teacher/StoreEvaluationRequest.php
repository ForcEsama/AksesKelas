<?php

namespace App\Http\Requests\Teacher;

use Illuminate\Foundation\Http\FormRequest;

class StoreEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->is_active && $this->user()?->hasRole('teacher');
    }

    public function rules(): array
    {
        return [
            'class_subject_id' => ['required', 'integer', 'min:1'],
            'title' => ['nullable', 'string', 'max:180'],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'opens_at' => ['nullable', 'date_format:Y-m-d\\TH:i'],
            'closes_at' => ['nullable', 'date_format:Y-m-d\\TH:i', 'after:opens_at'],
        ];
    }
}
