<?php

namespace App\Http\Requests\Office;

use Illuminate\Validation\Rule;

class UpdateOfficeRequest extends StoreOfficeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $office = $this->route('office');
        $officeId = is_object($office) ? $office->getKey() : $office;

        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'code' => [
                'sometimes',
                'required',
                'string',
                'max:30',
                'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('offices', 'code')->ignore($officeId),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'active' => ['sometimes', 'boolean'],
            'schedules' => ['nullable', 'array', 'max:7'],
            'schedules.*.day_of_week' => ['required_with:schedules', 'integer', 'between:0,6', 'distinct'],
            'schedules.*.open_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.close_time' => ['nullable', 'date_format:H:i'],
            'schedules.*.is_closed' => ['sometimes', 'boolean'],
        ];
    }
}
