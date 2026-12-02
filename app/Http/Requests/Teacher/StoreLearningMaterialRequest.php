<?php

namespace App\Http\Requests\Teacher;

use App\Models\LearningMaterial;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreLearningMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', LearningMaterial::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'class_subject_id' => ['required', 'integer', 'exists:class_subjects,id'],
            'title' => ['required', 'string', 'max:180'],
            'description' => ['nullable', 'string', 'max:10000'],
            'content_type' => ['required', Rule::in(LearningMaterial::CONTENT_TYPES)],
            'body' => ['required_if:content_type,text', 'prohibited_unless:content_type,text', 'nullable', 'string', 'max:200000'],
            'external_url' => [
                'required_if:content_type,link',
                'prohibited_unless:content_type,link',
                'nullable',
                'url',
                'max:2048',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value !== null && ! in_array(parse_url($value, PHP_URL_SCHEME), ['http', 'https'], true)) {
                        $fail('Tautan materi harus menggunakan HTTP atau HTTPS.');
                    }
                },
            ],
        ];
    }
}
