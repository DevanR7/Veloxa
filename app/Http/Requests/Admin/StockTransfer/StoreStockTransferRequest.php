<?php

namespace App\Http\Requests\Admin\StockTransfer;

use Illuminate\Foundation\Http\FormRequest;

class StoreStockTransferRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create-stock-transfers');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'transfer_date' => 'required|date',
            'origin_branch_id' => 'nullable|exists:branches,id',
            'destination_branch_id' => 'nullable|exists:branches,id|different:origin_branch_id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.quantity' => 'required|numeric|min:0.01',
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'destination_branch_id.different' => 'Cabang tujuan tidak boleh sama dengan cabang asal.',
            'items.required' => 'Daftar barang mutasi wajib diisi.',
            'items.min' => 'Minimal sertakan 1 barang untuk dimutasi.',
            'items.*.product_id.required' => 'Produk pada baris mutasi wajib dipilih.',
            'items.*.product_id.exists' => 'Produk yang dipilih tidak valid.',
            'items.*.quantity.required' => 'Jumlah barang wajib diisi.',
            'items.*.quantity.min' => 'Jumlah barang minimal 0.01.',
        ];
    }

    /**
     * Custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'transfer_date' => 'Tanggal Mutasi',
            'origin_branch_id' => 'Gudang Asal',
            'destination_branch_id' => 'Gudang Tujuan',
            'notes' => 'Catatan',
            'items' => 'Barang Mutasi',
        ];
    }
}
