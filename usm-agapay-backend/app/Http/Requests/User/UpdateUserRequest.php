<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'role' => ['sometimes', Rule::in(['client', 'service_staff', 'office_admin', 'system_admin'])],
            'status' => ['sometimes', 'string', 'in:active,inactive,suspended'],
            'office_ids' => ['sometimes', 'array', 'max:20'],
            'office_ids.*' => ['integer', 'distinct', 'exists:offices,id'],
        ];
    }
}
