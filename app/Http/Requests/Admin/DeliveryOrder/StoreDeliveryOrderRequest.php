<?php

namespace App\Http\Requests\Admin\DeliveryOrder;

use Illuminate\Foundation\Http\FormRequest;

class StoreDeliveryOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create-delivery-orders');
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
            'invoice_id' => 'nullable|exists:invoices,invoice_id',
            'delivery_date' => 'required|date',
            'driver_name' => 'nullable|string|max:150',
            'license_plate' => 'nullable|string|max:50',
            'shipping_provider_id' => 'nullable|exists:shipping_providers,shipping_provider_id',
            'courier_code' => 'nullable|string|max:50',
            'courier_service' => 'nullable|string|max:50',
            'tracking_number' => 'nullable|string|max:100',
            'shipping_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string',
            'cuts_stock' => 'boolean',
            'action' => 'required|string|in:draft,submit',

            // Item Pengiriman
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'items.*.unit_name' => 'nullable|string',
            'items.*.remarks' => 'nullable|string',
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
            'invoice_id' => 'Invoice Terkait',
            'delivery_date' => 'Tanggal Pengiriman',
            'driver_name' => 'Nama Pengemudi',
            'license_plate' => 'Plat Nomor Kendaraan',
            'shipping_provider_id' => 'Ekspedisi / Jasa Kirim',
            'tracking_number' => 'Nomor Resi',
            'shipping_cost' => 'Ongkos Kirim',
            'items' => 'Daftar Item Pengiriman',
            'items.*.product_id' => 'Produk',
            'items.*.quantity' => 'Kuantitas',
            'items.*.unit_name' => 'Satuan',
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
            'client_id.required' => 'Pelanggan wajib dipilih.',
            'delivery_date.required' => 'Tanggal pengiriman wajib diisi.',
            'items.required' => 'Minimal harus ada 1 item dalam Surat Jalan.',
            'items.min' => 'Minimal harus ada 1 item dalam Surat Jalan.',
            'items.*.quantity.min' => 'Kuantitas item tidak boleh kurang dari 0.01.',
            'action.in' => 'Aksi tidak valid. Pilih simpan sebagai Draft atau Ajukan.',
        ];
    }
}
