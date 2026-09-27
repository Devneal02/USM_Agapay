<?php

namespace App\Http\Requests\Assignment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class OfficeTicketIndexRequest extends FormRequest
{
    private const ALLOWED_STATUSES = [
        'submitted',
        'open',
        'in_progress',
        'resolved',
        'waiting_for_evaluation',
        'closed',
        'cancelled_by_client',
        'cancelled_by_office',
        'transferred',
    ];

    private const ALLOWED_ARTA_STATUSES = [
        'on_track',
        'warning',
        'breach',
    ];

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['nullable', 'string', 'max:255'],
            'office_id' => ['nullable', 'integer', 'exists:offices,id'],
            'assigned_staff_id' => ['nullable', 'integer', 'exists:users,id'],
            'arta_status' => ['nullable', 'string', 'in:on_track,warning,breach'],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ($this->statuses() as $status) {
                    if (! in_array($status, self::ALLOWED_STATUSES, true)) {
                        $validator->errors()->add('status', "Unsupported ticket status [{$status}].");
                    }
                }
            },
        ];
    }

    /**
     * @return array<int, string>
     */
    public function statuses(): array
    {
        return collect(explode(',', (string) $this->query('status', '')))
            ->map(fn (string $status) => trim($status))
            ->filter()
            ->values()
            ->all();
    }
}
