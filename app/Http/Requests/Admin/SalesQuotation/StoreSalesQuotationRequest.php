<?php

namespace App\Http\Requests\Admin\SalesQuotation;

use Illuminate\Foundation\Http\FormRequest;

class StoreSalesQuotationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create-sales-orders');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'client_id' => 'required|exists:clients,client_id',
            'quotation_date' => 'required|date',
            'valid_until' => 'nullable|date|after_or_equal:quotation_date',
            'notes' => 'nullable|string',
            'terms_conditions' => 'nullable|string',
            'subtotal' => 'nullable|numeric|min:0',
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            'apply_disc_fee' => 'nullable|boolean',
            'disc_fee_percent' => 'nullable|numeric|min:0|max:100',
            'disc_fee_amount' => 'nullable|numeric|min:0',
            'apply_rounding_discount' => 'nullable|boolean',
            'rounding_discount_amount' => 'nullable|numeric',
            'use_custom_dpp_factor' => 'nullable|boolean',
            'custom_dpp_factor' => 'nullable|numeric',
            'taxable_amount' => 'nullable|numeric|min:0',
            'dpp' => 'nullable|numeric|min:0',
            'ppn' => 'nullable|numeric|min:0',
            'total_amount' => 'nullable|numeric|min:0',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'nullable|exists:products,product_id',
            'items.*.description' => 'nullable|string|max:255',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.selling_price' => 'required|numeric|min:0',
            'items.*.discounts' => 'nullable|array',
            'items.*.discounts.*.type' => 'nullable|string',
            'items.*.discounts.*.value' => 'nullable|numeric',
            'items.*.subtotal' => 'required|numeric',
        ];
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'client_id' => 'Pelanggan / Klien',
            'quotation_date' => 'Tanggal Penawaran',
            'valid_until' => 'Berlaku Hingga',
            'notes' => 'Catatan Penawaran',
            'terms_conditions' => 'Syarat & Ketentuan',
            'items' => 'Daftar Item Penawaran',
            'items.*.product_id' => 'Produk',
            'items.*.description' => 'Deskripsi Item',
            'items.*.quantity' => 'Kuantitas',
            'items.*.selling_price' => 'Harga Satuan',
            'items.*.subtotal' => 'Subtotal Item',
        ];
    }

    /**
     * Get custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'client_id.required' => 'Pelanggan / Klien wajib dipilih.',
            'items.required' => 'Minimal harus ada 1 item produk dalam penawaran harga.',
            'items.min' => 'Minimal harus ada 1 item produk dalam penawaran harga.',
            'valid_until.after_or_equal' => 'Tanggal berlaku hingga tidak boleh lebih awal dari tanggal penawaran.',
        ];
    }
}
