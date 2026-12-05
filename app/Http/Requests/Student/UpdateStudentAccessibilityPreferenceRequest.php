<?php

namespace App\Http\Requests\Student;

use App\Models\AccessibilityPreference;
use App\Support\AccessibilityPreferenceRules;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateStudentAccessibilityPreferenceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $rules = AccessibilityPreferenceRules::rules();
        $fields = AccessibilityPreferenceRules::fields();
        $rules['_baseline'] = ['sometimes', 'array:'.implode(',', $fields)];

        foreach (AccessibilityPreference::ALLOWED_VALUES as $field => $values) {
            $rules['_baseline.'.$field] = $field === 'audio_playback_speed'
                ? ['sometimes', 'numeric', Rule::in($values)]
                : ['sometimes', 'string', Rule::in($values)];
        }

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $input = $this->except(['_token', '_method', '_baseline']);
            $allowedFields = AccessibilityPreferenceRules::fields();

            foreach (array_diff(array_keys($input), $allowedFields) as $field) {
                $validator->errors()->add($field, 'Field ini tidak diizinkan.');
            }

            if (array_intersect(array_keys($input), $allowedFields) === []) {
                $validator->errors()->add('preferences', 'Pilih setidaknya satu preferensi untuk diperbarui.');
            }
        });
    }
}
