<?php

namespace App\Http\Requests\Admin\CRM;

use Illuminate\Foundation\Http\FormRequest;

class StoreLeadActivityRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('view-leads');
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:call,email,whatsapp,meeting,note,task'],
            'description' => ['required', 'string'],
            'due_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'type.required' => 'Jenis aktivitas wajib dipilih.',
            'type.in' => 'Jenis aktivitas yang dipilih tidak valid.',
            'description.required' => 'Deskripsi atau hasil aktivitas wajib diisi.',
            'due_date.date' => 'Format tanggal jatuh tempo tidak valid.',
        ];
    }
}
