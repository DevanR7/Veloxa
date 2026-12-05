<?php

namespace App\Http\Requests\Admin\BillOfMaterial;

use Illuminate\Foundation\Http\FormRequest;

class StoreBillOfMaterialRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create-boms');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'bom_date' => 'required|date',
            'branch_id' => 'nullable|exists:branches,id',
            'product_id' => 'required|exists:products,product_id',
            'name' => 'required|string|max:255',
            'notes' => 'nullable|string',
            'status' => 'required|in:draft,waiting_approval',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.unit_id' => 'required|exists:units,unit_id',
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'bom_date.required' => 'Tanggal dokumen wajib diisi.',
            'bom_date.date' => 'Format tanggal dokumen tidak valid.',
            'product_id.required' => 'Produk jadi target wajib dipilih.',
            'product_id.exists' => 'Produk jadi yang dipilih tidak valid.',
            'branch_id.exists' => 'Cabang yang dipilih tidak valid.',
            'name.required' => 'Nama formula BOM wajib diisi.',
            'name.max' => 'Nama formula BOM maksimal 255 karakter.',
            'status.required' => 'Status dokumen wajib ditentukan.',
            'status.in' => 'Status awal dokumen harus Draf atau Menunggu Persetujuan.',
            'items.required' => 'Komposisi bahan baku wajib disertakan.',
            'items.min' => 'Formula BOM minimal harus memiliki 1 item bahan baku.',
            'items.*.product_id.required' => 'Bahan baku pada setiap baris wajib dipilih.',
            'items.*.product_id.exists' => 'Bahan baku yang dipilih tidak valid.',
            'items.*.quantity.required' => 'Kuantitas pemakaian bahan wajib diisi.',
            'items.*.quantity.min' => 'Kuantitas pemakaian bahan minimal 0.0001.',
            'items.*.unit_id.required' => 'Satuan pemakaian bahan wajib dipilih.',
            'items.*.unit_id.exists' => 'Satuan yang dipilih tidak valid.',
        ];
    }

    /**
     * Custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'bom_date' => 'Tanggal Dokumen',
            'branch_id' => 'Cabang / Lokasi',
            'product_id' => 'Produk Jadi Target',
            'name' => 'Nama Formula BOM',
            'notes' => 'Catatan & Instruksi',
            'status' => 'Status',
            'items' => 'Daftar Bahan Baku',
            'items.*.product_id' => 'Bahan Baku',
            'items.*.quantity' => 'Kuantitas Pemakaian',
            'items.*.unit_id' => 'Satuan',
        ];
    }
}
