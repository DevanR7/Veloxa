<?php

namespace App\Http\Requests\Admin\OrderChangeRequest;

use Illuminate\Foundation\Http\FormRequest;

class ReconcileOrderChangeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('process-order-change-requests');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'admin_notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.price_per_unit' => 'required|numeric|min:0',
            'items.*.discounts' => 'nullable|array',
            'items.*.subtotal' => 'required|numeric|min:0',
            'reconciled_subtotal' => 'required|numeric|min:0',
            'reconciled_discount_percentage' => 'nullable|numeric|min:0|max:100',
            'reconciled_discount_amount' => 'nullable|numeric|min:0',
            'reconciled_total' => 'required|numeric|min:0',
        ];
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'admin_notes' => 'Catatan Admin',
            'items' => 'Daftar Item',
            'items.*.product_id' => 'Produk',
            'items.*.quantity' => 'Jumlah',
            'items.*.price_per_unit' => 'Harga Satuan',
            'items.*.subtotal' => 'Subtotal Item',
            'reconciled_subtotal' => 'Subtotal Rekonsiliasi',
            'reconciled_discount_percentage' => 'Persentase Diskon Rekonsiliasi',
            'reconciled_discount_amount' => 'Jumlah Diskon Rekonsiliasi',
            'reconciled_total' => 'Total Rekonsiliasi',
        ];
    }
}
