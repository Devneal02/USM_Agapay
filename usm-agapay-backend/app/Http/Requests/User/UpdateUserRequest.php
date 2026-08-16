<?php

namespace App\Http\Requests\User;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'status' => ['sometimes', 'string', 'in:active,warning,suspended,disabled'],
            'office_ids' => ['sometimes', 'array', 'max:20'],
            'office_ids.*' => ['integer', 'distinct', 'exists:offices,id'],
        ];
    }
}
