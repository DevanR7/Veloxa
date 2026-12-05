<?php

namespace App\Http\Requests\Admin\SalesOrder;

use Illuminate\Foundation\Http\FormRequest;

class StoreSalesOrderRequest extends FormRequest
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
        $isDraft = $this->boolean('is_draft');

        return [
            'client_id' => 'required|exists:clients,client_id',
            'order_date' => 'required|date',
            'due_date' => 'nullable|date',
            'sales_id' => 'nullable|exists:employees,id',
            'serving_employee_id' => 'nullable|exists:employees,id',
            'primary_commission_percentage' => 'nullable|numeric|min:0|max:100',
            'serving_commission_percentage' => 'nullable|numeric|min:0|max:100',
            'notes' => 'nullable|string',

            // Kalkulasi Harga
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

            // Produk Items — opsional jika draft
            'products' => $isDraft ? 'nullable|array' : 'required|array|min:1',
            'products.*.product_id' => 'required_with:products|exists:products,product_id',
            'products.*.quantity' => 'required_with:products|numeric|min:0.01',
            'products.*.selling_price' => 'required_with:products|numeric|min:0',
            'products.*.discounts' => 'nullable|array',
            'products.*.discounts.*.type' => 'nullable|string',
            'products.*.discounts.*.value' => 'nullable|numeric',
            'products.*.subtotal' => 'required_with:products|numeric',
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
            'order_date' => 'Tanggal Pesanan',
            'due_date' => 'Tanggal Jatuh Tempo',
            'sales_id' => 'Sales / Tenaga Penjual',
            'serving_employee_id' => 'Karyawan Pelayanan',
            'products' => 'Daftar Produk',
            'products.*.product_id' => 'Produk',
            'products.*.quantity' => 'Kuantitas',
            'products.*.selling_price' => 'Harga Jual',
            'products.*.subtotal' => 'Subtotal Item',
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
            'products.required' => 'Minimal harus ada 1 produk dalam pesanan penjualan.',
            'products.min' => 'Minimal harus ada 1 produk dalam pesanan penjualan.',
            'products.*.quantity.min' => 'Kuantitas produk tidak boleh kurang dari 0.01.',
        ];
    }
}
