<?php

namespace App\Http\Requests\Admin\ProductReview;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProductReviewRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('edit-product-reviews');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'product_id'    => ['required', 'exists:products,product_id'],
            'client_id'     => ['nullable', 'exists:clients,client_id'],
            'reviewer_name' => ['required', 'string', 'max:255'],
            'rating'        => ['required', 'integer', 'min:1', 'max:5'],
            'comment'       => ['nullable', 'string', 'max:2000'],
            'image'         => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'delete_image'  => ['nullable', 'boolean'],
            'is_visible'    => ['boolean'],
        ];
    }

    /**
     * Custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'product_id'    => 'Produk',
            'client_id'     => 'Klien Terdaftar',
            'reviewer_name' => 'Nama Pengulas',
            'rating'        => 'Rating Penilaian',
            'comment'       => 'Isi Komentar Ulasan',
            'image'         => 'Foto Ulasan',
            'is_visible'    => 'Status Visibilitas',
        ];
    }
}
