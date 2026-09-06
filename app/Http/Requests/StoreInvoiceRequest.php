<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use App\Traits\ValidatesAccountingPeriod; // Gunakan trait tutup buku

class StoreInvoiceRequest extends FormRequest
{
    use ValidatesAccountingPeriod;

    public function authorize(): bool
    {
        return $this->user()->can('create-invoices');
    }

    public function rules(): array
    {
        return [
            'client_id' => 'required|exists:clients,client_id',
            'order_date' => 'required|date',
            'due_date' => 'required|date|after_or_equal:order_date',
            'client_order_id' => 'nullable|exists:orders,order_id',
            'total_coly' => 'nullable|integer|min:0',
            
            // Produk Items
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.quantity' => 'required|numeric|min:0.01',
            'products.*.custom_price' => 'required|numeric|min:0', 
            'products.*.update_master_price' => 'nullable|boolean', 
            'products.*.discounts' => 'nullable|array',
            'products.*.discounts.*' => 'numeric|min:0|max:100',
            
            // Biaya Tambahan
            'additional_costs' => 'nullable|array',
            'additional_costs.*.description' => 'required_with:additional_costs|string|max:255',
            'additional_costs.*.amount' => 'required_with:additional_costs|numeric|min:0',
            
            // Pajak & Diskon Global (Calculator)
            'discount_percentage' => 'nullable|numeric|min:0|max:100',
            'discount_amount' => 'nullable|numeric|min:0',
            
            'apply_disc_fee' => 'nullable|boolean',
            'disc_fee_percent' => 'nullable|numeric|min:0|max:100',
            'disc_fee_amount' => 'nullable|numeric|min:0',
            
            'apply_rounding_discount' => 'nullable|boolean',
            'rounding_discount_amount' => 'nullable|numeric',
            
            'use_custom_dpp_factor' => 'nullable|boolean',
            'custom_dpp_factor' => 'nullable|numeric|min:0',
            
            'tax_id' => 'nullable|exists:taxes,id',
            'withholding_tax_id' => 'nullable|exists:taxes,id',
            'efaktur_number' => 'nullable|string|max:19',
            
            // Lainnya
            'delivery_status' => 'nullable|in:pending,processing,packing,shipping,delivered,returned',
            'notes' => 'nullable|string',
            'salesperson_employee_id' => 'nullable|exists:employees,id',
            'project_id' => 'nullable|exists:projects,project_id',
            'currency_code' => 'nullable|string|max:3',
            'exchange_rate' => 'nullable|numeric|min:0.000001',
        ];
    }

    // Custom Validation logic setelah rules standar lolos
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Cek Tutup Buku
            if ($this->isDateClosed($this->order_date)) {
                $validator->errors()->add('order_date', 'Tanggal invoice berada dalam periode tahun buku yang sudah ditutup.');
            }
        });
    }

    public function messages()
    {
        return [
            'products.required' => 'Minimal harus ada 1 produk.',
            'products.*.quantity.min' => 'Jumlah produk tidak boleh 0.',
        ];
    }
}
