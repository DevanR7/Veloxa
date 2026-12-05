<?php

namespace App\Http\Requests\Admin\PurchaseOrder;

use Illuminate\Foundation\Http\FormRequest;
use App\Traits\ValidatesAccountingPeriod;

class UpdatePurchaseOrderRequest extends FormRequest
{
    use ValidatesAccountingPeriod;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('edit-purchase-orders');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'supplier_id' => 'required|exists:suppliers,supplier_id',
            'order_date' => 'required|date',
            'due_date' => 'nullable|date|after_or_equal:order_date',
            'supplier_invoice_number' => 'nullable|string|max:100',
            'requester_employee_id' => 'nullable|exists:employees,id',
            'notes' => 'nullable|string',

            // Produk Items (termasuk item_id untuk update)
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.item_id' => 'nullable|exists:purchase_order_items,item_id',
            'products.*.quantity' => 'required|numeric|min:0.01',
            'products.*.price_per_unit' => 'required|numeric|min:0',
            'products.*.discounts' => 'nullable|array',
            'products.*.update_master_price' => 'nullable|boolean',

            // Diskon & Pembulatan
            'apply_disc_fee' => 'sometimes|boolean',
            'disc_fee_percent' => 'nullable|numeric|min:0|max:100',
            'disc_fee_amount' => 'nullable|numeric|min:0',
            'apply_rounding_discount' => 'sometimes|boolean',
            'rounding_discount_amount' => 'nullable|numeric|min:0',
            'use_custom_dpp_factor' => 'sometimes|boolean',
            'custom_dpp_factor' => 'nullable|numeric|min:0',

            // Pajak
            'tax_id' => 'nullable|exists:taxes,id',
            'withholding_tax_id' => 'nullable|exists:taxes,id',
            'efaktur_number' => 'nullable|string|max:19',

            // Biaya Tambahan
            'additional_costs' => 'nullable|array',
            'additional_costs.*.description' => 'nullable|string|max:255',
            'additional_costs.*.amount' => 'required_with:additional_costs|numeric|min:0',

            // Mata Uang
            'currency_code' => 'nullable|string|max:3',
            'exchange_rate' => 'nullable|numeric|min:0.000001',

            // Proyek
            'project_id' => 'nullable|exists:projects,project_id',
        ];
    }

    /**
     * Custom validation logic setelah rules standar lolos.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($this->order_date && $this->isDateClosed($this->order_date)) {
                $validator->errors()->add('order_date', 'Tanggal baru berada dalam periode tahun buku yang sudah ditutup.');
            }
        });
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'supplier_id' => 'Supplier',
            'order_date' => 'Tanggal Pesanan',
            'due_date' => 'Tanggal Jatuh Tempo',
            'supplier_invoice_number' => 'No. Faktur Supplier',
            'requester_employee_id' => 'Pemohon',
            'products' => 'Daftar Produk',
            'products.*.product_id' => 'Produk',
            'products.*.quantity' => 'Kuantitas',
            'products.*.price_per_unit' => 'Harga Satuan',
            'tax_id' => 'Pajak',
            'withholding_tax_id' => 'PPh',
            'efaktur_number' => 'No. eFaktur',
            'additional_costs.*.description' => 'Deskripsi Biaya Tambahan',
            'additional_costs.*.amount' => 'Jumlah Biaya Tambahan',
            'project_id' => 'Proyek',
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
            'supplier_id.required' => 'Supplier wajib dipilih.',
            'products.required' => 'Minimal harus ada 1 produk dalam pesanan pembelian.',
            'products.min' => 'Minimal harus ada 1 produk dalam pesanan pembelian.',
            'products.*.quantity.min' => 'Kuantitas produk tidak boleh kurang dari 0.01.',
            'due_date.after_or_equal' => 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal pesanan.',
        ];
    }
}
