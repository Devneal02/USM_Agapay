<?php

namespace App\Http\Requests\Office;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOfficeStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array($this->user()?->role, ['office_admin', 'system_admin'], true);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where('role', 'service_staff')->where('status', 'active'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'user_id.exists' => __('The selected user must be an active service staff account.'),
        ];
    }
}
