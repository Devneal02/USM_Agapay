<?php

namespace App\Http\Requests\Ticket;

use App\Domain\Ticket\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasPermissionTo('tickets.create') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'office_id' => [
                'prohibited',
            ],
            'service_id' => [
                'required',
                'integer',
                Rule::exists('services', 'id')->where('active', true),
            ],
            'title' => ['required', 'string', 'min:5', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:5000'],
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => [
                'file',
                'max:10240', // 10MB per file
                'mimes:pdf,docx,xlsx,xls,csv,jpg,jpeg,png,webp,gif,txt',
            ],
        ];
    }

    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $validator) {
            $client = $this->user();
            if (! $client) {
                return;
            }

            $hasActiveTicket = Ticket::query()
                ->where('client_id', $client->id)
                ->whereIn('status', ['submitted', 'open', 'in_progress', 'resolved', 'waiting_for_evaluation'])
                ->exists();

            if ($hasActiveTicket) {
                $validator->errors()->add(
                    'ticket',
                    'You already have an active ticket. Please wait until it is completed and submit the required evaluation before creating a new ticket.'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'office_id.prohibited' => __('Select a service only. The office is assigned automatically from the selected service.'),
            'service_id.exists' => __('The selected service is unavailable.'),
        ];
    }
}
