<?php

namespace App\Http\Requests\Service;

use Illuminate\Validation\Rule;

class UpdateServiceRequest extends StoreServiceRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'office_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('offices', 'id')->where('active', true),
            ],
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'arta_classification' => ['sometimes', 'required', Rule::in(['simple', 'complex', 'highly_technical'])],
            'priority_level' => ['sometimes', Rule::in(['low', 'medium', 'high', 'critical'])],
            'active' => ['sometimes', 'boolean'],
            'evaluation_template_id' => ['nullable', 'integer', 'exists:evaluation_templates,id'],
        ];
    }
}
