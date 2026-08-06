<?php

namespace App\Http\Requests\SystemAdmin;

use App\Domain\Auth\Enums\PresentationProfile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('roles.edit') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $role = $this->route('role');

        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('roles', 'display_name')->where('guard_name', 'web')->ignore($role),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'presentation_profile' => ['sometimes', Rule::enum(PresentationProfile::class)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ];
    }
}