<?php

namespace App\Http\Requests\Service;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IndexServiceRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'office_id' => ['nullable', 'integer', 'exists:offices,id'],
            'active' => ['nullable', 'boolean'],
            'arta_classification' => ['nullable', Rule::in(['simple', 'complex', 'highly_technical'])],
            'priority_level' => ['nullable', Rule::in(['low', 'medium', 'high', 'critical'])],
            'search' => ['nullable', 'string', 'max:100'],
            'q' => ['nullable', 'string', 'max:100'],
            'manage' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        if ($this->has('manage') && in_array($this->input('manage'), ['true', 'false'], true)) {
            $merge['manage'] = $this->input('manage') === 'true';
        }
        if ($this->has('active') && in_array($this->input('active'), ['true', 'false'], true)) {
            $merge['active'] = $this->input('active') === 'true';
        }
        if (!empty($merge)) {
            $this->merge($merge);
        }
    }
}
