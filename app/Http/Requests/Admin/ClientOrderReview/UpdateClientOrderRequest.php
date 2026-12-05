<?php

namespace App\Http\Requests\Admin\ClientOrderReview;

use Illuminate\Foundation\Http\FormRequest;

class UpdateClientOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('reject-client-orders');
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('products') && is_array($this->products)) {
            $products = $this->products;
            foreach ($products as $key => $item) {
                if (isset($item['quantity']) && is_string($item['quantity'])) {
                    $products[$key]['quantity'] = str_replace(',', '.', $item['quantity']);
                }
            }
            $this->merge(['products' => $products]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'document_notes' => 'nullable|string|max:1000',
            'revision_notes' => 'nullable|string|max:1000',
            'products' => 'required|array|min:1',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.quantity' => 'required|numeric|min:0.01',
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
            'document_notes' => 'Catatan Dokumen',
            'revision_notes' => 'Catatan Revisi',
            'products' => 'Daftar Produk',
            'products.*.product_id' => 'Produk',
            'products.*.quantity' => 'Kuantitas',
        ];
    }
}
