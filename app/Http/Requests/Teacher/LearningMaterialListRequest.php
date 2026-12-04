<?php

namespace App\Http\Requests\Teacher;

use App\Models\LearningMaterial;
use Illuminate\Foundation\Http\FormRequest;

class LearningMaterialListRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('viewAny', LearningMaterial::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'class_id' => ['sometimes', 'integer', 'min:1'],
            'class_subject_id' => ['sometimes', 'integer'],
            'status' => ['sometimes', 'in:draft,published,archived'],
        ];
    }
}
