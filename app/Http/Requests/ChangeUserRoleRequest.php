<?php

namespace App\Http\Requests;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ChangeUserRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('admin') ?? false;
    }

    public function rules(): array
    {
        return [
            'role' => ['required', 'string', Rule::in(Role::VALID_SLUGS)],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }
}
