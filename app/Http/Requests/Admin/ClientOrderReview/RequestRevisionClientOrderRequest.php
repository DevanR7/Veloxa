<?php

namespace App\Http\Requests\Admin\ClientOrderReview;

use Illuminate\Foundation\Http\FormRequest;

class RequestRevisionClientOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('reject-client-orders');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'revision_notes' => 'required|string|max:1000',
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
            'revision_notes' => 'Catatan Instruksi Revisi',
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'revision_notes.required' => 'Catatan instruksi revisi wajib diisi.',
        ];
    }
}
