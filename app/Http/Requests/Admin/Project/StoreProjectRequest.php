<?php

namespace App\Http\Requests\Admin\Project;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create-projects');
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'client_id' => ['required', 'exists:clients,client_id'],
            'manager_id' => ['nullable', 'exists:employees,id'],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'estimated_budget' => ['nullable', 'numeric', 'min:0'],
            'estimated_revenue' => ['nullable', 'numeric', 'min:0'],
            'status' => ['required', 'in:draft,active,on_hold,completed,cancelled'],
            'description' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama proyek wajib diisi.',
            'client_id.required' => 'Klien pemilik proyek wajib dipilih.',
            'client_id.exists' => 'Klien yang dipilih tidak valid.',
            'manager_id.exists' => 'Manajer proyek yang dipilih tidak valid.',
            'start_date.required' => 'Tanggal mulai pelaksanaan wajib diisi.',
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'estimated_budget.numeric' => 'Estimasi anggaran harus berupa angka.',
            'estimated_budget.min' => 'Estimasi anggaran tidak boleh bernilai negatif.',
            'estimated_revenue.numeric' => 'Estimasi pendapatan harus berupa angka.',
            'estimated_revenue.min' => 'Estimasi pendapatan tidak boleh bernilai negatif.',
            'status.required' => 'Status proyek wajib dipilih.',
            'status.in' => 'Status proyek yang dipilih tidak valid.',
        ];
    }
}
