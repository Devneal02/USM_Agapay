<?php

namespace App\Http\Requests\Faq;

use Illuminate\Foundation\Http\FormRequest;

class IndexFaqRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'category' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
            'q' => ['nullable', 'string', 'max:100'],
            'active' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:500'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        if ($this->has('active') && in_array($this->input('active'), ['true', 'false'], true)) {
            $merge['active'] = $this->input('active') === 'true';
        }
        if (!empty($merge)) {
            $this->merge($merge);
        }
    }
}
