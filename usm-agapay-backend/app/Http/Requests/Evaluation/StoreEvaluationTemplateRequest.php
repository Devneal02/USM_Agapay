<?php

namespace App\Http\Requests\Evaluation;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEvaluationTemplateRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'office_id' => [
                'nullable',
                'integer',
                Rule::exists('offices', 'id')->where('active', true),
            ],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'active' => ['sometimes', 'boolean'],
            'questions' => ['required', 'array', 'min:1', 'max:50'],
            'questions.*.question_text' => ['required', 'string', 'max:1000'],
            'questions.*.question_type' => ['required', Rule::in([
                'five_star',
                'likert',
                'numeric',
                'yes_no',
                'multiple_choice',
                'multi_select',
                'open_text',
            ])],
            'questions.*.options' => ['nullable', 'array', 'max:20'],
            'questions.*.options.*' => ['required', 'string', 'max:255'],
            'questions.*.sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
            'questions.*.required' => ['sometimes', 'boolean'],
        ];
    }
}
