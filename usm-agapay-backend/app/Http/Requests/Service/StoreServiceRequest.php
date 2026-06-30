<?php

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreServiceRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'office_id' => [
                'required',
                'integer',
                Rule::exists('offices', 'id')->where('active', true),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'arta_classification' => ['required', Rule::in(['simple', 'complex', 'highly_technical'])],
            'priority_level' => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])],
            'active' => ['sometimes', 'boolean'],
            'evaluation_template_id' => ['nullable', 'integer', 'exists:evaluation_templates,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'office_id.exists' => __('The selected office is unavailable.'),
        ];
    }
}
