<?php

namespace App\Http\Requests\Admin\StockOpname;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockOpnameRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create-stock-opnames');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'opname_date' => 'required|date',
            'notes' => 'nullable|string',
            'category_id' => 'nullable|exists:categories,category_id',
            'brand_id' => 'nullable|exists:brands,brand_id',
            'branch_id' => 'nullable|exists:branches,id',
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'opname_date.required' => 'Tanggal opname wajib diisi.',
            'opname_date.date' => 'Format tanggal opname tidak valid.',
            'category_id.exists' => 'Kategori produk yang dipilih tidak valid.',
            'brand_id.exists' => 'Merek produk yang dipilih tidak valid.',
            'branch_id.exists' => 'Lokasi gudang yang dipilih tidak valid.',
        ];
    }

    /**
     * Custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'opname_date' => 'Tanggal Opname',
            'notes' => 'Catatan / Keterangan',
            'category_id' => 'Kategori Produk',
            'brand_id' => 'Merek Produk',
            'branch_id' => 'Lokasi Gudang / Cabang',
        ];
    }
}
