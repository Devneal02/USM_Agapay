<?php

namespace App\Http\Requests\Office;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOfficeScheduleRequest extends FormRequest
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
        return [
            'schedules' => ['required', 'array', 'size:7'],
            'schedules.*.day_of_week' => [
                'required',
                'integer',
                'between:0,6',
            ],
            'schedules.*.is_closed' => ['required', 'boolean'],
            'schedules.*.open_time' => [
                'nullable',
                'date_format:H:i',
                'required_if:schedules.*.is_closed,false',
            ],
            'schedules.*.close_time' => [
                'nullable',
                'date_format:H:i',
                'required_if:schedules.*.is_closed,false',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'schedules.size' => __('A weekly schedule must contain exactly 7 rows (Sunday through Saturday).'),
            'schedules.*.open_time.required_if' => __('An open time is required when the day is not closed.'),
            'schedules.*.close_time.required_if' => __('A close time is required when the day is not closed.'),
            'schedules.*.day_of_week.between' => __('Day of week must be 0 (Sunday) through 6 (Saturday).'),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'schedules.*.open_time' => 'open time',
            'schedules.*.close_time' => 'close time',
            'schedules.*.is_closed' => 'closed flag',
            'schedules.*.day_of_week' => 'day of week',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function prepareForValidation(): void
    {
        $rows = $this->input('schedules');

        if (! is_array($rows)) {
            return;
        }

        // Normalize booleans because some clients (notably JSON from the SPA)
        // may serialize booleans as 0/1 or "0"/"1".
        foreach ($rows as $index => $row) {
            if (! is_array($row)) {
                continue;
            }

            if (array_key_exists('is_closed', $row)) {
                $rows[$index]['is_closed'] = filter_var(
                    $row['is_closed'],
                    FILTER_VALIDATE_BOOLEAN,
                );
            }
        }

        $this->merge(['schedules' => $rows]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function validatedRows(): array
    {
        $rows = $this->validated('schedules') ?? [];

        $withValidator = validator(
            ['schedules' => $rows],
            [
                'schedules.*' => [
                    function (string $attribute, mixed $value, \Closure $fail): void {
                        $isClosed = (bool) ($value['is_closed'] ?? false);
                        $open = $value['open_time'] ?? null;
                        $close = $value['close_time'] ?? null;

                        if ($isClosed) {
                            return;
                        }

                        if (! is_string($open) || ! is_string($close) || $open === '' || $close === '') {
                            $fail("Open and close times are required for open days.");
                            return;
                        }

                        if (strcmp($close, $open) <= 0) {
                            $fail("Close time must be later than open time.");
                        }
                    },
                ],
            ],
        );

        if ($withValidator->fails()) {
            throw \Illuminate\Validation\ValidationException::withMessages(
                $withValidator->errors()->toArray(),
            );
        }

        return $rows;
    }
}
