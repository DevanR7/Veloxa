<?php

namespace App\Services;

use App\Models\GeneralLedger;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Model;
use Exception;

class AccountingService
{
    /**
     * Mem-posting Jurnal Umum yang seimbang (balanced).
     *
     * @param string $journalGroupId ID unik untuk grup jurnal ini
     * @param \Illuminate\Support\Carbon|string $entryDate Tanggal transaksi
     * @param string $description Deskripsi umum untuk grup jurnal
     * @param array $debitEntries Array [[account_id, amount, description_override (opsional)], ...]
     * @param array $creditEntries Array [[account_id, amount, description_override (opsional)], ...]
     * @param Model $referenceModel Model Eloquent yang menjadi sumber (e.g., $invoice)
     * @param int|null $userId ID user yang melakukan aksi (opsional)
     * @throws \Exception Jika jurnal tidak seimbang (unbalanced)
     */
    public function postJournal(
        string $journalGroupId,
        $entryDate,
        string $description,
        array $debitEntries,
        array $creditEntries,
        Model $referenceModel,
        ?int $userId = null
    ) {
        // Pastikan tanggal diformat ke standar MySQL agar kompatibel dengan insert
        $formattedDate = \Carbon\Carbon::parse($entryDate)->format('Y-m-d H:i:s');

        DB::transaction(function () use ($journalGroupId, $formattedDate, $description, $debitEntries, $creditEntries, $referenceModel, $userId) {
            $entryDate = $formattedDate;

            // 1. Simpan status rekonsiliasi lama (jika ini update transaksi)
            // Agar jika transaksi diedit, status 'reconciled' pada baris jurnal yang akunnya sama tidak hilang (opsional, best effort)
            $oldReconMap = GeneralLedger::where('journal_group_id', $journalGroupId)
                ->whereNotNull('bank_reconciliation_id')
                ->pluck('bank_reconciliation_id', 'chart_of_account_id')
                ->toArray();

            // 2. Hapus jurnal lama dengan Group ID yang sama (Clean slate)
            GeneralLedger::where('journal_group_id', $journalGroupId)->delete();

            $totalDebit = 0;
            $totalCredit = 0;
            $journalsToCreate = [];

            // Ambil branch_id dari dokumen referensi (Invoice, PO, dll)
            // Karena kita pakai Query Builder insert(), trait Tenantable tidak akan trigger otomatis.
            $branchId = $referenceModel->branch_id ?? null;

            // 3. Proses Debit Entries
            foreach ($debitEntries as $entry) {
                $amount = round((float) $entry[1], 2); // Pastikan 2 desimal
                
                if ($amount > 0) {
                    $totalDebit += $amount;
                    $journalsToCreate[] = [
                        'branch_id' => $branchId, 
                        'journal_group_id' => $journalGroupId,
                        'chart_of_account_id' => $entry[0],
                        'entry_date' => $entryDate,
                        'debit' => $amount,
                        'credit' => 0,
                        'description' => $entry[2] ?? $description, 
                        'reference_type' => get_class($referenceModel),
                        'reference_id' => $referenceModel->getKey(),
                        'user_id' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            // 4. Proses Credit Entries
            foreach ($creditEntries as $entry) {
                $amount = round((float) $entry[1], 2); // Pastikan 2 desimal

                if ($amount > 0) {
                    $totalCredit += $amount;
                    $journalsToCreate[] = [
                        'branch_id' => $branchId, 
                        'journal_group_id' => $journalGroupId,
                        'chart_of_account_id' => $entry[0],
                        'entry_date' => $entryDate,
                        'debit' => 0,
                        'credit' => $amount,
                        'description' => $entry[2] ?? $description, 
                        'reference_type' => get_class($referenceModel),
                        'reference_id' => $referenceModel->getKey(),
                        'user_id' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            // 5. Restore Bank Reconciliation ID jika ada
            foreach ($journalsToCreate as &$journal) {
                $accId = $journal['chart_of_account_id'];
                if (isset($oldReconMap[$accId])) {
                    $journal['bank_reconciliation_id'] = $oldReconMap[$accId];
                }
            }
            unset($journal); 

            // === [FIX 4: MENGATASI SELISIH DESIMAL DENGAN AKUN PEMBULATAN] ===
            // 6. Validasi Balance dengan Toleransi Floating Point
            $selisih = round($totalDebit - $totalCredit, 2);

            if (abs($selisih) > 0.01) {
                throw new Exception("Jurnal tidak seimbang (Unbalanced) untuk $journalGroupId. Debit: $totalDebit, Kredit: $totalCredit. Selisih: " . $selisih);
            }

            // Jika ada selisih mikroskopis (misal 0.01), auto-balance ke Akun Pembulatan
            if (abs($selisih) > 0) {
                $roundingAccountId = app(\App\Services\AccountingSettingService::class)->getRoundingDifferenceId();
                
                // Jika belum diset di pengaturan, fallback sementara pakai ID akun paling aman (misal 1). Sebaiknya atur di UI Admin!
                $roundingAccountId = $roundingAccountId ?: 1; 

                if ($selisih > 0) {
                    // Debit lebih besar, maka tambah ke Kredit untuk menyamakan
                    $journalsToCreate[] = [
                        'branch_id' => $branchId,
                        'journal_group_id' => $journalGroupId,
                        'chart_of_account_id' => $roundingAccountId,
                        'entry_date' => $entryDate,
                        'debit' => 0,
                        'credit' => abs($selisih),
                        'description' => 'Penyesuaian Selisih Pembulatan Sistem', 
                        'reference_type' => get_class($referenceModel),
                        'reference_id' => $referenceModel->getKey(),
                        'user_id' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                } else {
                    // Kredit lebih besar, maka tambah ke Debit untuk menyamakan
                    $journalsToCreate[] = [
                        'branch_id' => $branchId,
                        'journal_group_id' => $journalGroupId,
                        'chart_of_account_id' => $roundingAccountId,
                        'entry_date' => $entryDate,
                        'debit' => abs($selisih),
                        'credit' => 0,
                        'description' => 'Penyesuaian Selisih Pembulatan Sistem', 
                        'reference_type' => get_class($referenceModel),
                        'reference_id' => $referenceModel->getKey(),
                        'user_id' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }
            // ==============================================================

            // 7. Bulk Insert untuk performa
            if (!empty($journalsToCreate)) {
                GeneralLedger::insert($journalsToCreate);
            }
        });
    }
}
