<?php

namespace App\Http\Requests\Teacher;

use App\Rules\LearningMaterialFile;
use Illuminate\Foundation\Http\FormRequest;

class StoreLearningMaterialAttachmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manageAttachment', $this->route('material')) ?? false;
    }

    public function rules(): array
    {
        $type = $this->route('material')?->content_type;

        return [
            'file' => [
                'required',
                'file',
                'max:'.config('learning_materials.max_file_size_kb'),
                new LearningMaterialFile(in_array($type, ['pdf', 'image', 'video'], true) ? $type : ''),
            ],
        ];
    }
}
