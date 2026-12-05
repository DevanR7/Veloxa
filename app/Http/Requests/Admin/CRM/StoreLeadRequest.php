<?php

namespace App\Http\Requests\Admin\CRM;

use Illuminate\Foundation\Http\FormRequest;

class StoreLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create-leads');
    }

    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'first_name' => ['nullable', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone_number' => ['nullable', 'string', 'max:50'],
            'lead_stage_id' => ['required', 'exists:lead_stages,lead_stage_id'],
            'expected_value' => ['required', 'numeric', 'min:0'],
            'assigned_employee_id' => ['nullable', 'exists:employees,id'],
            'lead_source' => ['nullable', 'string', 'max:100'],
            'expected_closing_date' => ['nullable', 'date'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'company_name.required' => 'Nama perusahaan wajib diisi.',
            'lead_stage_id.required' => 'Tahap (stage) prospek wajib dipilih.',
            'lead_stage_id.exists' => 'Tahap prospek yang dipilih tidak valid.',
            'expected_value.required' => 'Estimasi nilai prospek wajib diisi.',
            'expected_value.numeric' => 'Estimasi nilai prospek harus berupa angka valid.',
            'expected_value.min' => 'Estimasi nilai prospek tidak boleh bernilai negatif.',
            'assigned_employee_id.exists' => 'Karyawan PIC yang dipilih tidak valid.',
            'email.email' => 'Format alamat email tidak valid.',
        ];
    }
}
