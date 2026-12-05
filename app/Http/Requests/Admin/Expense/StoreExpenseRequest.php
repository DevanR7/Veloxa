<?php

namespace App\Http\Requests\Admin\Expense;

use Illuminate\Foundation\Http\FormRequest;
use App\Traits\ValidatesAccountingPeriod;

class StoreExpenseRequest extends FormRequest
{
    use ValidatesAccountingPeriod;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('create-expenses');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'expense_date' => 'required|date',
            'amount' => 'required|numeric|min:1',
            'description' => 'required|string|max:1000',
            'chart_of_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cash_bank_account_id' => 'required|exists:chart_of_accounts,account_id',
            'cost_center_id' => 'nullable|exists:cost_centers,id',
            'reference_number' => 'nullable|string|max:255',
            'employee_id' => 'nullable|exists:employees,id',
            'project_id' => 'nullable|exists:projects,project_id',
            'attachment' => 'nullable|file|mimes:jpeg,png,jpg,webp,pdf|max:5120',
        ];
    }

    /**
     * Custom validation logic setelah rules standar lolos.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            if ($this->expense_date && $this->isDateClosed($this->expense_date)) {
                $validator->errors()->add('expense_date', 'Tanggal pengeluaran masuk periode tutup buku.');
            }
        });
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'expense_date' => 'Tanggal Pengeluaran',
            'amount' => 'Jumlah / Nominal',
            'description' => 'Deskripsi / Keterangan',
            'chart_of_account_id' => 'Akun Beban',
            'cash_bank_account_id' => 'Akun Kas / Bank',
            'cost_center_id' => 'Pusat Biaya',
            'reference_number' => 'No. Referensi',
            'employee_id' => 'Karyawan Penanggung Jawab',
            'project_id' => 'Proyek',
            'attachment' => 'Lampiran / Bukti',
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
            'amount.min' => 'Jumlah pengeluaran minimal Rp 1.',
            'description.required' => 'Deskripsi / keterangan pengeluaran wajib diisi.',
            'chart_of_account_id.required' => 'Akun Beban wajib dipilih.',
            'cash_bank_account_id.required' => 'Akun Kas / Bank pembayaran wajib dipilih.',
            'attachment.max' => 'Ukuran lampiran maksimal 5 MB.',
            'attachment.mimes' => 'Format lampiran harus berupa: jpeg, png, jpg, webp, atau pdf.',
        ];
    }
}
