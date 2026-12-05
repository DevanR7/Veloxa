<?php

namespace App\Http\Requests\Admin\CRM;

use Illuminate\Foundation\Http\FormRequest;

class ConvertLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('convert-leads');
    }

    public function rules(): array
    {
        return [
            'actual_value' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'actual_value.numeric' => 'Nilai kesepakatan akhir harus berupa angka.',
            'actual_value.min' => 'Nilai kesepakatan akhir tidak boleh bernilai negatif.',
        ];
    }
}
