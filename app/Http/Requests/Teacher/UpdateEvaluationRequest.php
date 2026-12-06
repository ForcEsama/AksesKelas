<?php

namespace App\Http\Requests\Teacher;

use App\Models\Evaluation;
use App\Services\EvaluationAccess;
use Illuminate\Foundation\Http\FormRequest;

class UpdateEvaluationRequest extends FormRequest
{
    public function authorize(EvaluationAccess $access): bool
    {
        $evaluation = $this->route('evaluation');

        return $evaluation instanceof Evaluation
            && $access->canManageDraft($this->user(), $evaluation);
    }

    public function rules(): array
    {
        return [
            'class_subject_id' => ['sometimes', 'required', 'integer', 'min:1'],
            'title' => ['sometimes', 'nullable', 'string', 'max:180'],
            'instructions' => ['sometimes', 'nullable', 'string', 'max:10000'],
            'opens_at' => ['sometimes', 'nullable', 'date_format:Y-m-d\\TH:i'],
            'closes_at' => ['sometimes', 'nullable', 'date_format:Y-m-d\\TH:i', 'after:opens_at'],
        ];
    }
}
