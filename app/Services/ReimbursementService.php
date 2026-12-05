<?php

namespace App\Services;

use App\Models\Reimbursement;
use App\Models\Approval;
use App\Models\Setting;
use App\Models\ChartOfAccount;
use App\Models\GeneralLedger;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;
use Exception;

class ReimbursementService
{
    protected $accountingService;

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    /**
     * Submit reimbursement for approval workflow.
     */
    public function submit(Reimbursement $reimbursement)
    {
        if (!in_array($reimbursement->status, ['draft', 'rejected'])) {
            throw new Exception("Hanya draf atau klaim yang ditolak yang dapat diajukan.");
        }

        DB::transaction(function () use ($reimbursement) {
            // [SOP Late Numbering]: Jika masih berawalan DRAFT-, terbitkan nomor urut resmi
            if (str_starts_with($reimbursement->reimbursement_number, 'DRAFT-')) {
                $reimbursement->reimbursement_number = Reimbursement::generateNumber($reimbursement->date, $reimbursement->branch_id);
            }

            $reimbursement->status = 'submitted';
            $reimbursement->rejection_reason = null;
            $reimbursement->save();

            // Setup workflow (Level 1: Manager/HR, Level 2: Finance)
            $manager = User::whereHas('roles', fn($q) => $q->whereIn('name', ['manager', 'general_manager', 'operations_manager']))
                ->first()
                ?? User::whereHas('roles', fn($q) => $q->whereIn('name', ['administrator', 'executive_admin']))->first();

            $finance = User::whereHas('roles', fn($q) => $q->whereIn('name', ['finance', 'finance_operator']))
                ->first()
                ?? User::whereHas('roles', fn($q) => $q->whereIn('name', ['administrator', 'executive_admin']))->first();

            // Clear old approvals if any
            $reimbursement->approvals()->delete();

            $level = 1;
            if ($manager) {
                $reimbursement->approvals()->create([
                    'level' => $level++,
                    'approver_id' => $manager->user_id,
                    'status' => 'pending'
                ]);
            }

            if ($finance && (!$manager || $finance->user_id !== $manager->user_id)) {
                $reimbursement->approvals()->create([
                    'level' => $level++,
                    'approver_id' => $finance->user_id,
                    'status' => 'pending'
                ]);
            }

            // If no approver record created, fallback to current user or first admin
            if ($reimbursement->approvals()->count() === 0) {
                $fallbackUser = Auth::user() ?? User::first();
                if ($fallbackUser) {
                    $reimbursement->approvals()->create([
                        'level' => 1,
                        'approver_id' => $fallbackUser->user_id,
                        'status' => 'pending'
                    ]);
                }
            }

            $reimbursement->status = 'pending_approval';
            $reimbursement->save();
        });
    }

    /**
     * Revert reimbursement back to draft (withdraw submission or revise rejected claim).
     */
    public function revertToDraft(Reimbursement $reimbursement)
    {
        if (!in_array($reimbursement->status, ['submitted', 'pending_approval', 'rejected'])) {
            throw new Exception("Hanya klaim yang sedang menunggu persetujuan atau ditolak yang dapat ditarik kembali ke draf.");
        }

        DB::transaction(function () use ($reimbursement) {
            // [SOP Late Numbering]: Kembalikan ke nomor draf sementara agar nomor resmi terlepas dan jika dihapus tidak meninggalkan gap
            $reimbursement->reimbursement_number = Reimbursement::generateDraftNumber();
            $reimbursement->status = 'draft';
            $reimbursement->rejection_reason = null;
            $reimbursement->save();

            // Bersihkan antrean persetujuan yang belum tuntas
            $reimbursement->approvals()->delete();
        });
    }

    /**
     * Approve reimbursement (single level or final).
     */
    public function approve(Reimbursement $reimbursement, int $userId, ?string $notes = null)
    {
        if ($reimbursement->status !== 'pending_approval') {
            throw new Exception("Reimbursement tidak dalam status menunggu persetujuan.");
        }

        DB::transaction(function () use ($reimbursement, $userId, $notes) {
            $currentApproval = $reimbursement->approvals()
                ->where('status', 'pending')
                ->orderBy('level', 'asc')
                ->first();

            if ($currentApproval) {
                $currentApproval->update([
                    'approver_id' => $userId,
                    'status' => 'approved',
                    'notes' => $notes,
                    'action_at' => Carbon::now()
                ]);
            }

            // Check if any remaining pending approvals
            $remaining = $reimbursement->approvals()->where('status', 'pending')->count();

            if ($remaining === 0) {
                $reimbursement->status = 'approved';
                $reimbursement->save();

                // Post Accrual Journal
                $this->postAccrualJournal($reimbursement);
            }
        });
    }

    /**
     * Reject reimbursement with mandatory reason.
     */
    public function reject(Reimbursement $reimbursement, int $userId, string $reason)
    {
        DB::transaction(function () use ($reimbursement, $userId, $reason) {
            $currentApproval = $reimbursement->approvals()
                ->where('status', 'pending')
                ->orderBy('level', 'asc')
                ->first();

            if ($currentApproval) {
                $currentApproval->update([
                    'approver_id' => $userId,
                    'status' => 'rejected',
                    'notes' => $reason,
                    'action_at' => Carbon::now()
                ]);
            }

            $reimbursement->status = 'rejected';
            $reimbursement->rejection_reason = $reason;
            $reimbursement->save();
        });
    }

    /**
     * Pay reimbursement from company bank account.
     */
    public function pay(Reimbursement $reimbursement, int $bankAccountId)
    {
        if ($reimbursement->status !== 'approved') {
            throw new Exception("Reimbursement harus berstatus disetujui (approved) sebelum dapat dibayar.");
        }

        DB::transaction(function () use ($reimbursement, $bankAccountId) {
            $reimbursement->status = 'paid';
            $reimbursement->payment_date = Carbon::now();
            $reimbursement->bank_account_id = $bankAccountId;
            $reimbursement->save();

            // Post Payment Journal
            $this->postPaymentJournal($reimbursement);
        });
    }

    /**
     * Void reimbursement and reverse all associated journals.
     */
    public function void(Reimbursement $reimbursement, ?string $reason = null)
    {
        DB::transaction(function () use ($reimbursement, $reason) {
            $cancelReason = $reason ?: 'Pembatalan (Void) Klaim Reimbursement ' . $reimbursement->reimbursement_number;

            if (in_array($reimbursement->status, ['approved', 'paid'])) {
                // 1. Reverse Payment Journal if present
                if ($reimbursement->payment_journal_group_id) {
                    $this->reverseJournalGroup(
                        $reimbursement->payment_journal_group_id,
                        "Reversal (Void) Pembayaran Reimbursement " . $reimbursement->reimbursement_number,
                        $reimbursement
                    );
                }

                // 2. Reverse Accrual Journal if present
                if ($reimbursement->accrual_journal_group_id) {
                    $this->reverseJournalGroup(
                        $reimbursement->accrual_journal_group_id,
                        "Reversal (Void) Accrual Reimbursement " . $reimbursement->reimbursement_number,
                        $reimbursement
                    );
                }
            }

            // [SOP Penomoran Dokumen]: Mutasi nomor dan catat ke DocumentCancellationLog
            Reimbursement::cancelDocument($reimbursement, 'reimbursement_number', $cancelReason);

            $reimbursement->status = 'void';
            $reimbursement->save();
        });
    }

    /**
     * Post Accrual Journal (Debit Expense vs Credit Payable).
     */
    protected function postAccrualJournal(Reimbursement $reimbursement)
    {
        $payableAccountId = Setting::where('key', 'acct_default_reimbursement_payable')->value('value')
            ?: Setting::where('key', 'acct_default_ap')->value('value');

        if (!$payableAccountId) {
            $coa = ChartOfAccount::where('account_number', '2101')
                ->orWhere('account_number', '2104')
                ->orWhere('account_number', '2108')
                ->first();
            $payableAccountId = $coa?->account_id;
        }

        if (!$payableAccountId) {
            $coa = ChartOfAccount::where('is_active', true)
                ->whereIn('account_type', ['Liabilitas', 'liabilitas', 'current_liability', 'liability'])
                ->where('account_name', 'like', '%hutang%')
                ->first();
            $payableAccountId = $coa?->account_id;
        }

        if (!$payableAccountId) {
            throw new Exception("Akun Hutang Reimbursement / Hutang Usaha belum dikonfigurasi di Pengaturan.");
        }

        $expenseAccountId = $reimbursement->expense_account_id;
        if (!$expenseAccountId) {
            throw new Exception("Reimbursement tidak memiliki akun beban (expense account) yang dipetakan.");
        }

        $amount = round((float) $reimbursement->amount, 2);
        if ($amount <= 0) {
            throw new Exception("Nominal reimbursement tidak valid.");
        }

        $employeeName = $reimbursement->employee ? $reimbursement->employee->full_name : 'Pegawai';
        $journalGroupId = "REIM-ACCRUAL-" . $reimbursement->reimbursement_id;
        $description = "Accrual Beban & Hutang Reimbursement " . $reimbursement->reimbursement_number . " - " . $employeeName;

        $debitEntries = [
            [$expenseAccountId, $amount, "Beban Reimbursement " . $reimbursement->reimbursement_number . " - " . $employeeName]
        ];

        $creditEntries = [
            [$payableAccountId, $amount, "Hutang Reimbursement " . $reimbursement->reimbursement_number . " - " . $employeeName]
        ];

        $this->accountingService->postJournal(
            $journalGroupId,
            $reimbursement->date ?: now(),
            $description,
            $debitEntries,
            $creditEntries,
            $reimbursement,
            Auth::id()
        );

        $reimbursement->accrual_journal_group_id = $journalGroupId;
        $reimbursement->save();
    }

    /**
     * Post Payment Journal (Debit Payable vs Credit Kas/Bank).
     */
    protected function postPaymentJournal(Reimbursement $reimbursement)
    {
        $payableAccountId = Setting::where('key', 'acct_default_reimbursement_payable')->value('value')
            ?: Setting::where('key', 'acct_default_ap')->value('value');

        if (!$payableAccountId) {
            $coa = ChartOfAccount::where('account_number', '2101')
                ->orWhere('account_number', '2104')
                ->orWhere('account_number', '2108')
                ->first();
            $payableAccountId = $coa?->account_id;
        }

        if (!$payableAccountId) {
            $coa = ChartOfAccount::where('is_active', true)
                ->whereIn('account_type', ['Liabilitas', 'liabilitas', 'current_liability', 'liability'])
                ->where('account_name', 'like', '%hutang%')
                ->first();
            $payableAccountId = $coa?->account_id;
        }

        if (!$payableAccountId) {
            throw new Exception("Akun Hutang Reimbursement belum dikonfigurasi.");
        }

        $bankAccount = $reimbursement->bankAccount;
        if (!$bankAccount || !$bankAccount->chart_of_account_id) {
            throw new Exception("Rekening pembayaran kas/bank tidak valid atau tidak memiliki pemetaan COA.");
        }

        $amount = round((float) $reimbursement->amount, 2);
        if ($amount <= 0) {
            throw new Exception("Nominal pembayaran reimbursement tidak valid.");
        }

        $employeeName = $reimbursement->employee ? $reimbursement->employee->full_name : 'Pegawai';
        $journalGroupId = "REIM-PAY-" . $reimbursement->reimbursement_id;
        $description = "Pembayaran Reimbursement " . $reimbursement->reimbursement_number . " (" . $employeeName . ") via " . $bankAccount->bank_name;

        $debitEntries = [
            [$payableAccountId, $amount, "Pelunasan Hutang Reimbursement " . $reimbursement->reimbursement_number . " - " . $employeeName]
        ];

        $creditEntries = [
            [$bankAccount->chart_of_account_id, $amount, "Pengeluaran Kas/Bank untuk Reimbursement " . $reimbursement->reimbursement_number]
        ];

        $this->accountingService->postJournal(
            $journalGroupId,
            $reimbursement->payment_date ?: now(),
            $description,
            $debitEntries,
            $creditEntries,
            $reimbursement,
            Auth::id()
        );

        $reimbursement->payment_journal_group_id = $journalGroupId;
        $reimbursement->save();
    }

    /**
     * Helper to reverse an existing journal group by inverting debit & credit entries.
     */
    protected function reverseJournalGroup(string $originalGroupId, string $description, Reimbursement $reimbursement)
    {
        $glEntries = GeneralLedger::where('journal_group_id', $originalGroupId)->get();
        if ($glEntries->isEmpty()) {
            return;
        }

        $reversalGroupId = $originalGroupId . "-REV";
        $debitEntries = [];
        $creditEntries = [];

        foreach ($glEntries as $gl) {
            if ((float) $gl->debit > 0) {
                // Was debit, now becomes credit
                $creditEntries[] = [$gl->chart_of_account_id, (float) $gl->debit, "REV: " . $gl->description];
            }
            if ((float) $gl->credit > 0) {
                // Was credit, now becomes debit
                $debitEntries[] = [$gl->chart_of_account_id, (float) $gl->credit, "REV: " . $gl->description];
            }
        }

        if (!empty($debitEntries) && !empty($creditEntries)) {
            $this->accountingService->postJournal(
                $reversalGroupId,
                now(),
                $description,
                $debitEntries,
                $creditEntries,
                $reimbursement,
                Auth::id()
            );
        }
    }
}
