<?php

namespace App\Http\Requests\Student;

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
            'subject_id' => ['sometimes', 'integer'],
        ];
    }
}
