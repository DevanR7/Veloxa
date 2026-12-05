<?php

namespace App\Http\Requests\Admin\ProjectMaterialUsage;

use Illuminate\Foundation\Http\FormRequest;

class StoreProjectMaterialUsageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('create-projects') || $this->user()->hasRole(['admin', 'super-admin']);
    }

    public function rules(): array
    {
        return [
            'project_id' => 'required|exists:projects,project_id',
            'usage_date' => 'required|date',
            'status' => 'required|in:draft,posted',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.quantity' => 'required|numeric|min:0.01',
        ];
    }

    public function messages(): array
    {
        return [
            'project_id.required' => 'Proyek wajib dipilih.',
            'project_id.exists' => 'Proyek yang dipilih tidak valid.',
            'usage_date.required' => 'Tanggal pemakaian wajib diisi.',
            'usage_date.date' => 'Format tanggal pemakaian tidak valid.',
            'status.required' => 'Status pemakaian wajib dipilih.',
            'status.in' => 'Status pemakaian harus draf atau terposting.',
            'items.required' => 'Minimal satu material/barang harus ditambahkan.',
            'items.min' => 'Minimal satu material/barang harus ditambahkan.',
            'items.*.product_id.required' => 'Material/barang wajib dipilih.',
            'items.*.product_id.exists' => 'Material/barang yang dipilih tidak valid.',
            'items.*.quantity.required' => 'Kuantitas material wajib diisi.',
            'items.*.quantity.min' => 'Kuantitas material minimal 0.01.',
        ];
    }
}
