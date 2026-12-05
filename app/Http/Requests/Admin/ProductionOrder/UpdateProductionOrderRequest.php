<?php

namespace App\Http\Requests\Admin\ProductionOrder;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductionOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('edit-production-orders');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $orderId = $this->route('production_order') ?? $this->route('id');

        return [
            'po_number' => 'required|string|max:50|unique:production_orders,po_number,' . $orderId,
            'branch_id' => 'nullable|exists:branches,id',
            'bill_of_material_id' => 'nullable|exists:bill_of_materials,id',
            'product_id' => 'required|exists:products,product_id',
            'quantity' => 'required|numeric|min:0.0001',
            'start_date' => 'nullable|date',
            'completion_date' => 'nullable|date|after_or_equal:start_date',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.planned_quantity' => 'required|numeric|min:0.0001',
            'items.*.unit_id' => 'required|exists:units,unit_id',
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
            'po_number' => 'Nomor SPK',
            'branch_id' => 'Cabang / Lokasi Pabrik',
            'bill_of_material_id' => 'Formula BOM',
            'product_id' => 'Produk Jadi Target',
            'quantity' => 'Target Kuantitas Produksi',
            'start_date' => 'Tanggal Mulai Produksi',
            'completion_date' => 'Target Selesai Produksi',
            'notes' => 'Catatan / Instruksi Produksi',
            'items' => 'Daftar Bahan Baku',
            'items.*.product_id' => 'Bahan Baku Komponen',
            'items.*.planned_quantity' => 'Kuantitas Rencana',
            'items.*.unit_id' => 'Satuan Bahan',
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
            'items.required' => 'Minimal harus ada 1 bahan baku komponen yang dialokasikan.',
            'items.min' => 'Minimal harus ada 1 bahan baku komponen yang dialokasikan.',
            'completion_date.after_or_equal' => 'Target tanggal selesai tidak boleh lebih awal dari tanggal mulai produksi.',
        ];
    }
}
