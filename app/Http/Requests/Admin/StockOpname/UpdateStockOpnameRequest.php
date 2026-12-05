<?php

namespace App\Http\Requests\Admin\StockOpname;

use Illuminate\Foundation\Http\FormRequest;

class UpdateStockOpnameRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $action = $this->input('action');

        if ($action === 'save_draft') {
            return $this->user()->can('edit-stock-opnames') || $this->user()->can('create-stock-opnames');
        } elseif ($action === 'submit_approval') {
            return $this->user()->can('submit-stock-opnames') || $this->user()->can('create-stock-opnames');
        } elseif ($action === 'complete') {
            return $this->user()->can('approve-stock-opnames');
        }

        return $this->user()->can('edit-stock-opnames') || $this->user()->can('create-stock-opnames');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'action' => 'required|in:save_draft,submit_approval,complete',
            'notes' => 'nullable|string',
            'items' => 'required|array',
            'items.*.opname_item_id' => 'required|exists:stock_opname_items,opname_item_id',
            'items.*.physical_qty' => 'required|numeric|min:0',
        ];
    }

    /**
     * Custom validation messages.
     */
    public function messages(): array
    {
        return [
            'action.required' => 'Aksi update wajib ditentukan.',
            'action.in' => 'Aksi update tidak valid.',
            'items.required' => 'Data hasil hitung fisik wajib disertakan.',
            'items.*.opname_item_id.required' => 'ID item opname wajib diisi.',
            'items.*.opname_item_id.exists' => 'ID item opname tidak valid di database.',
            'items.*.physical_qty.required' => 'Kuantitas fisik wajib diisi.',
            'items.*.physical_qty.numeric' => 'Kuantitas fisik harus berupa angka.',
            'items.*.physical_qty.min' => 'Kuantitas fisik tidak boleh bernilai negatif.',
        ];
    }

    /**
     * Custom attribute names for validation errors.
     */
    public function attributes(): array
    {
        return [
            'action' => 'Aksi',
            'notes' => 'Catatan',
            'items' => 'Item Opname',
            'items.*.physical_qty' => 'Kuantitas Fisik',
        ];
    }
}
