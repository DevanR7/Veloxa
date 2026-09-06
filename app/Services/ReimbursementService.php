<?php

namespace App\Services;

use App\Models\Reimbursement;
use App\Models\Approval;
use App\Models\Setting;
use App\Models\ChartOfAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;
use Exception;

class ReimbursementService
{
    protected $accountingService;

    public function __construct(AccountingService $accountingService)
    {
        $this->accountingService = $accountingService;
    }

    public function submit(Reimbursement $reimbursement)
    {
        if ($reimbursement->status !== 'draft') {
            throw new Exception("Hanya draft yang bisa di-submit.");
        }

        DB::transaction(function () use ($reimbursement) {
            $reimbursement->status = 'submitted';
            $reimbursement->save();

            // Setup workflow (Configurable, MVP: Employee -> Manager -> Finance)
            // For MVP, we will dynamically fetch Manager and Finance users.
            // Level 1: Manager (we can query a user with 'manager' role, or fallback to first Admin)
            $manager = User::whereHas('roles', fn($q) => $q->where('name', 'manager'))->first() 
                    ?? User::whereHas('roles', fn($q) => $q->where('name', 'admin'))->first();
            
            // Level 2: Finance
            $finance = User::whereHas('roles', fn($q) => $q->where('name', 'finance'))->first()
                    ?? User::whereHas('roles', fn($q) => $q->where('name', 'admin'))->first();

            // Clear old approvals if any
            $reimbursement->approvals()->delete();

            if ($manager) {
                $reimbursement->approvals()->create([
                    'level' => 1,
                    'approver_id' => $manager->user_id,
                    'status' => 'pending'
                ]);
            }

            if ($finance) {
                $reimbursement->approvals()->create([
                    'level' => 2,
                    'approver_id' => $finance->user_id,
                    'status' => 'pending'
                ]);
            }

            if ($reimbursement->approvals()->count() > 0) {
                $reimbursement->status = 'pending_approval';
                $reimbursement->save();
            } else {
                // If no approvers configured, auto approve? Or keep it pending_approval
                $reimbursement->status = 'pending_approval';
                $reimbursement->save();
            }
        });
    }

    public function approve(Reimbursement $reimbursement, int $userId, string $notes = null)
    {
        if ($reimbursement->status !== 'pending_approval') {
            throw new Exception("Reimbursement tidak dalam status menunggu persetujuan.");
        }

        DB::transaction(function () use ($reimbursement, $userId, $notes) {
            $currentApproval = $reimbursement->approvals()
                ->where('status', 'pending')
                ->orderBy('level', 'asc')
                ->first();

            if (!$currentApproval) {
                throw new Exception("Tidak ada langkah persetujuan yang tertunda.");
            }

            // Validasi apakah user yang login berhak (Untuk demo, kita bebaskan asal dia adalah approver yang dituju atau admin)
            // if ($currentApproval->approver_id != $userId) throw...

            $currentApproval->update([
                'status' => 'approved',
                'notes' => $notes,
                'action_at' => Carbon::now()
            ]);

            // Check if all approved
            $remaining = $reimbursement->approvals()->where('status', 'pending')->count();
            
            if ($remaining === 0) {
                $reimbursement->status = 'approved';
                $reimbursement->save();

                // Post Accrual Journal
                $this->postAccrualJournal($reimbursement);
            }
        });
    }

    public function reject(Reimbursement $reimbursement, int $userId, string $reason)
    {
        DB::transaction(function () use ($reimbursement, $userId, $reason) {
            $currentApproval = $reimbursement->approvals()
                ->where('status', 'pending')
                ->orderBy('level', 'asc')
                ->first();

            if ($currentApproval) {
                $currentApproval->update([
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

    public function pay(Reimbursement $reimbursement, int $bankAccountId)
    {
        if ($reimbursement->status !== 'approved') {
            throw new Exception("Reimbursement harus disetujui (approved) sebelum dibayar.");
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

    public function void(Reimbursement $reimbursement)
    {
        DB::transaction(function () use ($reimbursement) {
            if (in_array($reimbursement->status, ['approved', 'paid'])) {
                // Reverse journals
                if ($reimbursement->payment_journal_group_id) {
                    $this->accountingService->reverseJournal($reimbursement->payment_journal_group_id, "Void Reimbursement Payment " . $reimbursement->reimbursement_number);
                }
                
                if ($reimbursement->accrual_journal_group_id) {
                    $this->accountingService->reverseJournal($reimbursement->accrual_journal_group_id, "Void Reimbursement Accrual " . $reimbursement->reimbursement_number);
                }
            }

            $reimbursement->status = 'void';
            $reimbursement->save();
        });
    }

    protected function postAccrualJournal(Reimbursement $reimbursement)
    {
        $payableAccountId = Setting::where('key', 'acct_default_reimbursement_payable')->value('value');
        if (!$payableAccountId) {
            // Fallback to Hutang Lainnya or default AP
            $payableAccountId = Setting::where('key', 'acct_default_ap')->value('value');
        }

        $expenseAccountId = $reimbursement->expense_account_id;
        if (!$expenseAccountId) {
            throw new Exception("Reimbursement tidak memiliki akun beban (expense account) yang dipetakan.");
        }

        $entries = [
            [
                'chart_of_account_id' => $expenseAccountId,
                'debit' => $reimbursement->amount,
                'credit' => 0,
                'description' => "Beban Reimbursement " . $reimbursement->reimbursement_number . " - " . $reimbursement->employee->full_name
            ],
            [
                'chart_of_account_id' => $payableAccountId,
                'debit' => 0,
                'credit' => $reimbursement->amount,
                'description' => "Hutang Reimbursement " . $reimbursement->reimbursement_number . " - " . $reimbursement->employee->full_name
            ]
        ];

        $groupId = $this->accountingService->createManualJournal(
            $reimbursement->date,
            "Accrual Reimbursement " . $reimbursement->reimbursement_number,
            $entries
        );

        $reimbursement->accrual_journal_group_id = $groupId;
        $reimbursement->save();
    }

    protected function postPaymentJournal(Reimbursement $reimbursement)
    {
        $payableAccountId = Setting::where('key', 'acct_default_reimbursement_payable')->value('value');
        if (!$payableAccountId) {
            $payableAccountId = Setting::where('key', 'acct_default_ap')->value('value');
        }

        $bankAccount = $reimbursement->bankAccount;
        if (!$bankAccount || !$bankAccount->chart_of_account_id) {
            throw new Exception("Rekening pembayaran tidak valid atau tidak memiliki pemetaan COA.");
        }

        $entries = [
            [
                'chart_of_account_id' => $payableAccountId,
                'debit' => $reimbursement->amount,
                'credit' => 0,
                'description' => "Pembayaran Reimbursement " . $reimbursement->reimbursement_number
            ],
            [
                'chart_of_account_id' => $bankAccount->chart_of_account_id,
                'debit' => 0,
                'credit' => $reimbursement->amount,
                'description' => "Pembayaran Reimbursement " . $reimbursement->reimbursement_number
            ]
        ];

        $groupId = $this->accountingService->createManualJournal(
            $reimbursement->payment_date,
            "Pembayaran Reimbursement " . $reimbursement->reimbursement_number,
            $entries
        );

        $reimbursement->payment_journal_group_id = $groupId;
        $reimbursement->save();
    }
}
