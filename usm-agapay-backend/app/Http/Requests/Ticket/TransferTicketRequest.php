<?php

namespace App\Http\Requests\Ticket;

use App\Domain\Ticket\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferTicketRequest extends FormRequest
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
        $ticketId = $this->route('ticket');
        $currentServiceId = Ticket::query()->whereKey($ticketId)->value('service_id') ?? 0;

        return [
            'destination_service_id' => [
                'required',
                'integer',
                Rule::exists('services', 'id')->where('active', true),
                Rule::notIn([$currentServiceId]),
            ],
            'transfer_reason' => ['required', 'string', 'min:10', 'max:3000'],
        ];
    }

    public function messages(): array
    {
        return [
            'destination_service_id.not_in' => 'The destination service must be different from the current service.',
        ];
    }
}
