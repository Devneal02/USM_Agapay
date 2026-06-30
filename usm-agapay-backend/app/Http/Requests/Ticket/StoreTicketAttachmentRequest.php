<?php

namespace App\Http\Requests\Ticket;

use Illuminate\Foundation\Http\FormRequest;

class StoreTicketAttachmentRequest extends FormRequest
{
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
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => [
                'required',
                'file',
                'max:10240',
                'mimes:pdf,docx,xlsx,xls,csv,jpg,jpeg,png,webp,gif,txt',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'files.*.mimes' => __('Attachments must be PDF, Word, Excel, JPG, PNG, WEBP, or TXT files.'),
            'files.*.max' => __('Attachments must not be larger than 10 MB.'),
        ];
    }
}
