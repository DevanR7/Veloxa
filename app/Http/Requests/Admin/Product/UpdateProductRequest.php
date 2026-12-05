<?php

namespace App\Http\Requests\Admin\Product;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('edit-products');
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('image') && !($this->file('image') instanceof \Illuminate\Http\UploadedFile)) {
            $this->offsetUnset('image');
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $product = $this->route('product');
        $productId = $product instanceof \App\Models\Product ? $product->product_id : $product;

        return [
            'supplier_id'      => ['required', 'exists:suppliers,supplier_id'],
            'product_code'     => ['required', 'string', 'max:50', Rule::unique('products', 'product_code')->ignore($productId, 'product_id')],
            'product_name'     => ['required', 'string', 'max:200'],
            'slug'             => ['nullable', 'string', 'max:255'],
            'category_id'      => ['nullable', 'exists:categories,category_id'],
            'brand_id'         => ['nullable', 'exists:brands,brand_id'],
            'unit_id'          => ['required', 'exists:units,unit_id'],
            'purchase_price'   => ['nullable', 'numeric', 'min:0'],
            'selling_price'    => ['nullable', 'numeric', 'min:0'],
            'reorder_point'    => ['nullable', 'numeric', 'min:0'],
            'description'      => ['nullable', 'string'],
            'image'            => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
            'gallery'          => ['nullable', 'array'],
            'gallery.*'        => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:10240'],
            'is_active'        => ['nullable', 'boolean'],
            'is_published_web' => ['nullable', 'boolean'],
            'is_featured'      => ['nullable', 'boolean'],
            'rating_avg'       => ['nullable', 'numeric', 'between:0,5'],
            'rating_count'     => ['nullable', 'integer', 'min:0'],
            'weight_gram'      => ['nullable', 'integer', 'min:0'],
            'length_cm'        => ['nullable', 'numeric', 'min:0'],
            'width_cm'         => ['nullable', 'numeric', 'min:0'],
            'height_cm'        => ['nullable', 'numeric', 'min:0'],
        ];
    }

    /**
     * Custom validation messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'supplier_id.required'  => 'Pemasok Utama (Supplier) wajib dipilih.',
            'supplier_id.exists'    => 'Pemasok yang dipilih tidak ditemukan.',
            'product_code.required' => 'Kode SKU / Barcode wajib diisi.',
            'product_code.unique'   => 'Kode SKU / Barcode ini sudah digunakan oleh produk lain.',
            'product_name.required' => 'Nama Produk wajib diisi.',
            'unit_id.required'      => 'Satuan Ukur (Unit) barang wajib dipilih.',
            'unit_id.exists'        => 'Satuan ukur yang dipilih tidak ditemukan.',
            'image.image'           => 'File foto utama harus berupa gambar.',
            'image.max'             => 'Ukuran foto utama maksimal 10MB.',
            'gallery.*.image'       => 'File foto galeri harus berupa gambar.',
            'gallery.*.max'         => 'Ukuran foto galeri maksimal 10MB.',
        ];
    }
}
