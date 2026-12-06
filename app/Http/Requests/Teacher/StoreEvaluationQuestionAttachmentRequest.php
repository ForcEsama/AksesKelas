<?php

namespace App\Http\Requests\Teacher;

use App\Models\Evaluation;
use App\Services\EvaluationAccess;
use Illuminate\Foundation\Http\FormRequest;

class StoreEvaluationQuestionAttachmentRequest extends FormRequest
{
    public function authorize(EvaluationAccess $access): bool
    {
        return $this->route('evaluation') instanceof Evaluation
            && $access->canManageDraft($this->user(), $this->route('evaluation'));
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:5120', 'dimensions:max_width=4000,max_height=4000'],
            'alt_text' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }
}
