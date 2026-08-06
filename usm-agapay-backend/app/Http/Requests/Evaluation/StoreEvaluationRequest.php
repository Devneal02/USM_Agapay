<?php

namespace App\Http\Requests\Evaluation;

use Illuminate\Foundation\Http\FormRequest;

class StoreEvaluationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('evaluations.submit') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = [
            'answers' => ['required', 'array', 'min:1'],
        ];

        // ticket_id is required when posting to /evaluations,
        // but not when posting to /tickets/{ticket}/evaluate
        if (! $this->route('ticket')) {
            $rules['ticket_id'] = ['required', 'string', 'exists:tickets,id'];
        }

        return $rules;
    }
}
