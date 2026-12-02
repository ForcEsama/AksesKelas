<?php

namespace App\Http\Requests\Teacher;

use App\Models\LearningMaterial;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateLearningMaterialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('material')) ?? false;
    }

    public function rules(): array
    {
        return [
            'title' => ['sometimes', 'required', 'string', 'max:180'],
            'description' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'content_type' => ['sometimes', 'required', Rule::in(LearningMaterial::CONTENT_TYPES)],
            'body' => ['sometimes', 'nullable', 'string', 'max:200000'],
            'external_url' => [
                'sometimes',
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

    public function after(): array
    {
        return [function (Validator $validator): void {
            $material = $this->route('material');
            $type = $this->input('content_type', $material->content_type);

            if ($type !== 'text' && $this->filled('body')) {
                $validator->errors()->add('body', 'Isi teks hanya berlaku untuk materi berformat teks.');
            }

            if ($type === 'text' && $material->content_type !== 'text' && ! $this->filled('body')) {
                $validator->errors()->add('body', 'Isi materi wajib saat format diubah menjadi teks.');
            }

            if ($type !== 'link' && $this->filled('external_url')) {
                $validator->errors()->add('external_url', 'Tautan hanya berlaku untuk materi berformat tautan.');
            }

            if ($type === 'link' && $material->content_type !== 'link' && ! $this->filled('external_url')) {
                $validator->errors()->add('external_url', 'Tautan wajib saat format diubah menjadi tautan.');
            }
        }];
    }
}
