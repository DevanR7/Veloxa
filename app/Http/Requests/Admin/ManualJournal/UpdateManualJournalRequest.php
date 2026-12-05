<?php

namespace App\Http\Requests\Admin\ManualJournal;

use Illuminate\Foundation\Http\FormRequest;
use App\Traits\ValidatesAccountingPeriod;

class UpdateManualJournalRequest extends FormRequest
{
    use ValidatesAccountingPeriod;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()->can('edit-manual-journals');
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'entry_date' => 'required|date',
            'description' => 'required|string|max:1000',
            'entries' => 'required|array|min:2',
            'entries.*.account_id' => 'required|exists:chart_of_accounts,account_id',
            'entries.*.debit' => 'nullable|numeric|min:0',
            'entries.*.credit' => 'nullable|numeric|min:0',
            'entries.*.description' => 'nullable|string|max:255',
        ];
    }

    /**
     * Custom validation: tutup buku + keseimbangan debit/kredit.
     */
    public function withValidator($validator)
    {
        $validator->after(function ($validator) {
            // Cek Tutup Buku pada tanggal baru
            if ($this->entry_date && $this->isDateClosed($this->entry_date)) {
                $year = \Carbon\Carbon::parse($this->entry_date)->year;
                $validator->errors()->add('entry_date', "Tanggal baru berada di tahun $year yang sudah ditutup.");
            }

            // Validasi keseimbangan Debit = Kredit
            if (!$validator->errors()->has('entries')) {
                $this->validateJournalBalance($validator);
            }
        });
    }

    /**
     * Validasi bahwa total debit == total kredit dan tidak ada baris ganda.
     */
    protected function validateJournalBalance($validator): void
    {
        $entries = $this->input('entries', []);
        $totalDebit = 0;
        $totalCredit = 0;

        foreach ($entries as $index => $entry) {
            $debit = (float) ($entry['debit'] ?? 0);
            $credit = (float) ($entry['credit'] ?? 0);

            if ($debit > 0 && $credit > 0) {
                $validator->errors()->add(
                    "entries.{$index}",
                    'Satu baris tidak boleh memiliki Debit dan Kredit sekaligus.'
                );
                return;
            }

            $totalDebit += $debit;
            $totalCredit += $credit;
        }

        if ($totalDebit <= 0) {
            $validator->errors()->add('entries', 'Total jurnal tidak boleh Rp 0.');
        }

        if (round($totalDebit, 2) != round($totalCredit, 2)) {
            $validator->errors()->add('entries', 'Jurnal tidak seimbang! Total Debit harus sama dengan Total Kredit.');
        }
    }

    /**
     * Get custom attribute names for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'entry_date' => 'Tanggal Jurnal',
            'description' => 'Deskripsi / Keterangan',
            'entries' => 'Baris Jurnal',
            'entries.*.account_id' => 'Akun',
            'entries.*.debit' => 'Debit',
            'entries.*.credit' => 'Kredit',
            'entries.*.description' => 'Keterangan Baris',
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
            'entry_date.required' => 'Tanggal jurnal wajib diisi.',
            'description.required' => 'Deskripsi / keterangan jurnal wajib diisi.',
            'entries.required' => 'Minimal harus ada 2 baris jurnal (Debit & Kredit).',
            'entries.min' => 'Minimal harus ada 2 baris jurnal (Debit & Kredit).',
            'entries.*.account_id.required' => 'Akun wajib dipilih untuk setiap baris.',
        ];
    }
}
