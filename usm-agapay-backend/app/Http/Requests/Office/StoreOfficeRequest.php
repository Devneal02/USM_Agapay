<?php

namespace App\Http\Requests\Office;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreOfficeRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('offices', 'code')],
            'description' => ['nullable', 'string', 'max:5000'],
            'active' => ['sometimes', 'boolean'],
            'schedules' => ['nullable', 'array', 'max:7'],
            'schedules.*.day_of_week' => ['required_with:schedules', 'integer', 'between:0,6', 'distinct'],
            'schedules.*.open_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.close_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.is_closed' => ['sometimes', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge([
                'code' => Str::upper(trim((string) $this->input('code'))),
            ]);
        }
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validateSchedules($validator),
        ];
    }

    protected function validateSchedules(Validator $validator): void
    {
        foreach ((array) $this->input('schedules', []) as $index => $schedule) {
            $isClosed = filter_var($schedule['is_closed'] ?? false, FILTER_VALIDATE_BOOLEAN);

            if ($isClosed) {
                continue;
            }

            if (empty($schedule['open_time'])) {
                $validator->errors()->add("schedules.{$index}.open_time", 'Open time is required unless the office is closed.');
            }

            if (empty($schedule['close_time'])) {
                $validator->errors()->add("schedules.{$index}.close_time", 'Close time is required unless the office is closed.');
            }

            if (! empty($schedule['open_time']) && ! empty($schedule['close_time'])
                && $schedule['close_time'] <= $schedule['open_time']) {
                $validator->errors()->add("schedules.{$index}.close_time", 'Close time must be after the open time.');
            }
        }
    }
}
