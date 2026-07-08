<?php

namespace App\Http\Requests\Faq;

class UpdateFaqRequest extends StoreFaqRequest
{
    public function rules(): array
    {
        return [
            'question' => ['sometimes', 'required', 'string', 'max:500'],
            'answer' => ['sometimes', 'required', 'string', 'max:10000'],
            'category' => ['nullable', 'string', 'max:100'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:32767'],
            'active' => ['sometimes', 'boolean'],
        ];
    }
}
