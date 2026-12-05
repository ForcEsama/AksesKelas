<?php

namespace App\Http\Requests\Student;

use App\Support\AccessibilityPreferenceRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateAccessibilityPreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return AccessibilityPreferenceRules::rules();
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $allowedFields = AccessibilityPreferenceRules::fields();
            $unknownFields = array_diff(array_keys($this->all()), $allowedFields);

            foreach ($unknownFields as $field) {
                $validator->errors()->add($field, 'Field ini tidak diizinkan.');
            }

            if (array_intersect(array_keys($this->all()), $allowedFields) === []) {
                $validator->errors()->add('preferences', 'Pilih setidaknya satu preferensi untuk diperbarui.');
            }
        });
    }
}
