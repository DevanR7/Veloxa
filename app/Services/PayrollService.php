<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeContract;
use App\Models\Payroll;
use App\Models\EmployeePayrollComponent;
use App\Models\CompanyBankAccount;
use App\Models\PayrollComponent;
use App\Models\PayrollDetail;
use App\Models\Setting;
use App\Models\ChartOfAccount;
use App\Models\GeneralLedger;
use App\Models\OvertimeRequest;
use App\Services\AccountingService;
use App\Services\LeaveService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Exception;

class PayrollService
{
    protected AccountingService $accountingService;
    protected LeaveService $leaveService;

    public function __construct(AccountingService $accountingService, LeaveService $leaveService)
    {
        $this->accountingService = $accountingService;
        $this->leaveService = $leaveService;
    }

    /**
     * Resolve account_id integer from ID or account_number or system fallback.
     */
    protected function resolveAccountId($identifier, string $type = '', string $fallbackCode = ''): ?int
    {
        if ($identifier) {
            if (is_numeric($identifier)) {
                $coa = ChartOfAccount::where('account_id', $identifier)
                    ->orWhere('account_number', (string) $identifier)
                    ->first();
                if ($coa) {
                    return $coa->account_id;
                }
            } else {
                $coa = ChartOfAccount::where('account_number', $identifier)->first();
                if ($coa) {
                    return $coa->account_id;
                }
            }
        }

        if ($fallbackCode) {
            $coa = ChartOfAccount::where('account_number', $fallbackCode)->first();
            if ($coa) {
                return $coa->account_id;
            }
        }

        if ($type) {
            $coa = ChartOfAccount::where('is_active', true)
                ->where(function ($q) use ($type) {
                    if ($type === 'expense') {
                        $q->whereIn('account_type', ['Beban', 'beban', 'expense', 'Operating Expense']);
                    } elseif ($type === 'liability') {
                        $q->whereIn('account_type', ['Liabilitas', 'liabilitas', 'liability', 'Current Liability']);
                    }
                })
                ->first();
            if ($coa) {
                return $coa->account_id;
            }
        }

        return null;
    }

    /**
     * Helper to reverse a General Ledger journal group.
     */
    protected function reverseJournalGroup(string $journalGroupId, string $description, $sourceModel)
    {
        $glEntries = GeneralLedger::where('journal_group_id', $journalGroupId)->get();
        if ($glEntries->isEmpty()) {
            return;
        }

        $reversalGroupId = $journalGroupId . "-REV";
        $debitEntries = [];
        $creditEntries = [];

        foreach ($glEntries as $gl) {
            if ((float) $gl->debit > 0) {
                $creditEntries[] = [$gl->chart_of_account_id, (float) $gl->debit, "REV: " . $gl->description];
            }
            if ((float) $gl->credit > 0) {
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
                $sourceModel,
                Auth::id() ?? 1
            );
        }
    }

    /**
     * Generate payroll for a specific period (e.g. "2026-08") and employees.
     */
    public function generatePayroll(string $period, array $employeeIds = [])
    {
        $query = Employee::where('status', 'active');
        if (!empty($employeeIds)) {
            $query->whereIn('id', $employeeIds);
        }
        $employees = $query->get();

        $startOfMonth = Carbon::createFromFormat('Y-m', $period)->startOfMonth();
        $endOfMonth = Carbon::createFromFormat('Y-m', $period)->endOfMonth();

        foreach ($employees as $employee) {
            $existingPayroll = Payroll::where('employee_id', $employee->id)->where('period', $period)->first();

            // If payroll exists and is already approved/paid, skip to preserve audited records
            if ($existingPayroll && in_array($existingPayroll->status, ['approved', 'paid'])) {
                continue;
            }

            // If existing payroll is a draft/calculated, recalculate it in-place
            if ($existingPayroll && in_array($existingPayroll->status, ['draft', 'calculated', 'pending_approval'])) {
                $this->recalculatePayroll($existingPayroll);
                continue;
            }

            // If existing payroll was voided/rejected, create a new draft record
            $this->calculateNewPayroll($employee, $period, $startOfMonth, $endOfMonth);
        }
    }

    /**
     * Internal calculation logic for a new draft payroll.
     */
    protected function calculateNewPayroll(Employee $employee, string $period, Carbon $startOfMonth, Carbon $endOfMonth): Payroll
    {
        return DB::transaction(function () use ($employee, $period, $startOfMonth, $endOfMonth) {
            $contract = $employee->getActiveContract();
            $basicSalary = $contract ? (float)($contract->basic_salary ?? 0) : 0;
            $calendarDays = $startOfMonth->daysInMonth;
            $prorateFactor = 1.0;

            if ($employee->hire_date && $employee->hire_date > $startOfMonth) {
                if ($employee->hire_date <= $endOfMonth) {
                    $activeDays = $employee->hire_date->diffInDays($endOfMonth) + 1;
                    $prorateFactor = $activeDays / $calendarDays;
                }
            }

            if ($employee->resignation_date && $employee->resignation_date >= $startOfMonth && $employee->resignation_date <= $endOfMonth) {
                $activeDays = $startOfMonth->diffInDays($employee->resignation_date) + 1;
                $prorateFactor = $activeDays / $calendarDays;
            }

            $effectiveBasicSalary = round($basicSalary * $prorateFactor, 2);

            $payroll = Payroll::create([
                'employee_id' => $employee->id,
                'period' => $period,
                'start_date' => $startOfMonth,
                'end_date' => $endOfMonth,
                'basic_salary' => $effectiveBasicSalary,
                'status' => 'draft',
            ]);

            $this->populatePayrollComponents($payroll, $employee, $effectiveBasicSalary, $prorateFactor, $period, $startOfMonth, $endOfMonth);

            return $payroll;
        });
    }

    /**
     * Recalculate an existing draft/calculated payroll.
     */
    public function recalculatePayroll(Payroll $payroll): Payroll
    {
        if (!in_array($payroll->status, ['draft', 'calculated', 'pending_approval'])) {
            throw new Exception("Payroll dengan status '{$payroll->status}' terkunci dan tidak dapat dikalkulasi ulang.");
        }

        return DB::transaction(function () use ($payroll) {
            $employee = $payroll->employee;
            if (!$employee) {
                throw new Exception("Karyawan untuk payroll #{$payroll->payroll_id} tidak ditemukan.");
            }

            $startOfMonth = Carbon::createFromFormat('Y-m', $payroll->period)->startOfMonth();
            $endOfMonth = Carbon::createFromFormat('Y-m', $payroll->period)->endOfMonth();
            $calendarDays = $startOfMonth->daysInMonth;
            $prorateFactor = 1.0;

            $contract = $employee->getActiveContract();
            $basicSalary = $contract ? (float)($contract->basic_salary ?? 0) : 0;

            if ($employee->hire_date && $employee->hire_date > $startOfMonth) {
                if ($employee->hire_date <= $endOfMonth) {
                    $activeDays = $employee->hire_date->diffInDays($endOfMonth) + 1;
                    $prorateFactor = $activeDays / $calendarDays;
                }
            }

            if ($employee->resignation_date && $employee->resignation_date >= $startOfMonth && $employee->resignation_date <= $endOfMonth) {
                $activeDays = $startOfMonth->diffInDays($employee->resignation_date) + 1;
                $prorateFactor = $activeDays / $calendarDays;
            }

            $effectiveBasicSalary = round($basicSalary * $prorateFactor, 2);

            // Clean existing details before re-populating
            $payroll->details()->delete();

            $payroll->update([
                'start_date' => $startOfMonth,
                'end_date' => $endOfMonth,
                'basic_salary' => $effectiveBasicSalary,
            ]);

            $this->populatePayrollComponents($payroll, $employee, $effectiveBasicSalary, $prorateFactor, $payroll->period, $startOfMonth, $endOfMonth);

            return $payroll->fresh(['details.component', 'employee']);
        });
    }

    /**
     * Populate payroll earnings and deductions details.
     */
    protected function populatePayrollComponents(
        Payroll $payroll,
        Employee $employee,
        float $effectiveBasicSalary,
        float $prorateFactor,
        string $period,
        Carbon $startOfMonth,
        Carbon $endOfMonth
    ) {
        $totalEarnings = $effectiveBasicSalary;
        $totalDeductions = 0;

        // 1. Unpaid Leave Deduction
        $unpaidDays = $this->leaveService->getUnpaidLeaveDays($employee->id, $period);
        $dailyRate = $effectiveBasicSalary > 0 ? ($effectiveBasicSalary / 30) : 0;
        $unpaidLeaveDeduction = round($unpaidDays * $dailyRate, 2);

        if ($unpaidLeaveDeduction > 0) {
            PayrollDetail::create([
                'payroll_id' => $payroll->payroll_id,
                'name' => 'Potongan Cuti Tidak Dibayar (' . $unpaidDays . ' hari)',
                'type' => 'deduction',
                'amount' => $unpaidLeaveDeduction
            ]);
            $totalDeductions += $unpaidLeaveDeduction;
        }

        // 2. Fetch unpaid overtimes
        $overtimes = OvertimeRequest::where('employee_id', $employee->id)
            ->where('status', 'approved')
            ->where('is_paid', false)
            ->whereBetween('overtime_date', [$startOfMonth, $endOfMonth])
            ->get();

        $totalOvertime = round((float) $overtimes->sum('total_amount'), 2);

        if ($totalOvertime > 0) {
            PayrollDetail::create([
                'payroll_id' => $payroll->payroll_id,
                'payroll_component_id' => null,
                'name' => 'Lembur (' . $overtimes->count() . ' Hari)',
                'type' => 'earning',
                'amount' => $totalOvertime,
            ]);
            $totalEarnings += $totalOvertime;
        }

        // 3. Fetch active global components and employee specific overrides
        $components = PayrollComponent::where('is_active', true)->get();
        $overrides = $employee->payrollComponents()->where('is_active', true)->get()->keyBy('payroll_component_id');

        foreach ($components as $comp) {
            $amount = (float) $comp->default_amount;
            if (isset($overrides[$comp->component_id]) && $overrides[$comp->component_id]->amount !== null) {
                $amount = (float) $overrides[$comp->component_id]->amount;
            }

            // Apply Prorate Method based on component setting
            if ($comp->prorate_method === 'calendar_days' || $comp->prorate_method === 'working_days') {
                $amount = round($amount * $prorateFactor, 2);
            }

            if ($amount > 0) {
                PayrollDetail::create([
                    'payroll_id' => $payroll->payroll_id,
                    'payroll_component_id' => $comp->component_id,
                    'name' => $comp->name,
                    'type' => $comp->type,
                    'amount' => $amount,
                ]);

                if ($comp->type === 'earning') {
                    $totalEarnings += $amount;
                } else {
                    $totalDeductions += $amount;
                }
            }
        }

        $payroll->update([
            'total_earnings' => $totalEarnings,
            'total_deductions' => $totalDeductions,
            'take_home_pay' => max(0, $totalEarnings - $totalDeductions),
            'status' => 'calculated'
        ]);
    }

    /**
     * Approve payroll, assign official gapless sequence number, and post accrual journal.
     */
    public function approvePayroll(Payroll $payroll): Payroll
    {
        if (!in_array($payroll->status, ['draft', 'calculated', 'pending_approval'])) {
            throw new Exception("Hanya payroll berstatus draf / kalkulasi yang dapat disetujui.");
        }

        return DB::transaction(function () use ($payroll) {
            // [SOP Penomoran Dokumen - Late Numbering]: Generate official gapless sequence number upon approval
            if (empty($payroll->payroll_number) || str_starts_with($payroll->payroll_number, 'DRAFT-')) {
                $payroll->payroll_number = Payroll::generateNumber($payroll->start_date ?? now(), $payroll->branch_id);
            }

            $salaryExpenseSetting = Setting::getValue('acct_default_salary_expense', '6101');
            $salaryPayableSetting = Setting::getValue('acct_default_salary_payable', '2108');

            $acctSalaryExpense = $this->resolveAccountId($salaryExpenseSetting, 'expense', '6101');
            $acctSalaryPayable = $this->resolveAccountId($salaryPayableSetting, 'liability', '2108');

            if (!$acctSalaryExpense || !$acctSalaryPayable) {
                throw new Exception("Akun Beban Gaji (6101) atau Hutang Gaji (2108) belum dikonfigurasi di Chart of Accounts.");
            }

            $journalGroupId = "PAY-ACCRUAL-" . $payroll->payroll_id;
            $description = "Accrual Beban & Hutang Gaji " . ($payroll->employee->full_name ?? '') . " Periode " . $payroll->period;

            $grossAmount = round((float) $payroll->total_earnings, 2);
            if ($grossAmount <= 0 && (float) $payroll->basic_salary > 0) {
                $grossAmount = round((float) $payroll->basic_salary, 2);
            }

            $debitEntries = [];
            $creditEntries = [];

            if ($grossAmount > 0) {
                $debitEntries[] = [$acctSalaryExpense, $grossAmount, "Beban Gaji " . ($payroll->employee->full_name ?? '') . " Periode " . $payroll->period];
            }

            $salaryPayableAmount = $grossAmount;

            foreach ($payroll->details()->where('type', 'deduction')->get() as $deduction) {
                $comp = $deduction->component;
                $deductAmount = round((float) $deduction->amount, 2);
                $compAccountId = $comp && $comp->account_id ? $this->resolveAccountId($comp->account_id) : null;

                if ($compAccountId && $deductAmount > 0) {
                    $creditEntries[] = [
                        $compAccountId,
                        $deductAmount,
                        "Potongan {$deduction->name} - " . ($payroll->employee->full_name ?? '')
                    ];
                } elseif ($deductAmount > 0) {
                    $creditEntries[] = [
                        $acctSalaryPayable,
                        $deductAmount,
                        "Hutang Potongan {$deduction->name} - " . ($payroll->employee->full_name ?? '')
                    ];
                }
                $salaryPayableAmount -= $deductAmount;
            }

            $salaryPayableAmount = round($salaryPayableAmount, 2);
            if ($salaryPayableAmount > 0) {
                $creditEntries[] = [
                    $acctSalaryPayable,
                    $salaryPayableAmount,
                    "Hutang Gaji (THP) " . ($payroll->employee->full_name ?? '') . " Periode " . $payroll->period
                ];
            }

            if (!empty($debitEntries) && !empty($creditEntries)) {
                $this->accountingService->postJournal(
                    $journalGroupId,
                    now(),
                    $description,
                    $debitEntries,
                    $creditEntries,
                    $payroll,
                    Auth::id() ?? 1
                );
                $payroll->journal_group_id = $journalGroupId;
            }

            $payroll->status = 'approved';
            $payroll->save();

            return $payroll;
        });
    }

    /**
     * Pay payroll and post disbursement payment journal.
     */
    public function payPayroll(Payroll $payroll, $bankAccountId): Payroll
    {
        if ($payroll->status !== 'approved') {
            throw new Exception("Hanya payroll berstatus disetujui (approved) yang dapat dibayar.");
        }

        return DB::transaction(function () use ($payroll, $bankAccountId) {
            $salaryPayableSetting = Setting::getValue('acct_default_salary_payable', '2108');
            $acctSalaryPayable = $this->resolveAccountId($salaryPayableSetting, 'liability', '2108');
            $bankAccount = CompanyBankAccount::find($bankAccountId);

            if (!$bankAccount) {
                throw new Exception("Rekening kas/bank pembayaran tidak ditemukan.");
            }

            $bankAccountIdCOA = $this->resolveAccountId($bankAccount->chart_of_account_id);

            if (!$acctSalaryPayable || !$bankAccountIdCOA) {
                throw new Exception("Konfigurasi Akun Hutang Gaji atau Kas/Bank pengeluar tidak valid di Chart of Accounts.");
            }

            $thp = round((float) $payroll->take_home_pay, 2);
            $journalGroupId = "PAY-PAYMENT-" . $payroll->payroll_id;
            $description = "Pembayaran Gaji " . ($payroll->employee->full_name ?? '') . " Periode " . $payroll->period;

            if ($thp > 0) {
                $debitEntries = [[$acctSalaryPayable, $thp, "Pelunasan Hutang Gaji " . ($payroll->employee->full_name ?? '')]];
                $creditEntries = [[$bankAccountIdCOA, $thp, "Pengeluaran Kas/Bank untuk Gaji " . ($payroll->employee->full_name ?? '')]];

                $this->accountingService->postJournal(
                    $journalGroupId,
                    now(),
                    $description,
                    $debitEntries,
                    $creditEntries,
                    $payroll,
                    Auth::id() ?? 1
                );

                $payroll->payment_journal_group_id = $journalGroupId;
            }

            // Mark Overtime Requests in this payroll period as paid
            OvertimeRequest::where('employee_id', $payroll->employee_id)
                ->where('status', 'approved')
                ->where('is_paid', false)
                ->whereBetween('overtime_date', [$payroll->start_date, $payroll->end_date])
                ->update(['is_paid' => true]);

            $payroll->status = 'paid';
            $payroll->payment_date = now();
            $payroll->bank_account_id = $bankAccountId;
            $payroll->save();

            return $payroll;
        });
    }

    /**
     * Void a payroll, reverse journals, reset overtime requests, and log cancellation.
     */
    public function voidPayroll(Payroll $payroll, ?string $reason = null): Payroll
    {
        return DB::transaction(function () use ($payroll, $reason) {
            if ($payroll->status === 'void') {
                return $payroll;
            }

            $cancelReason = $reason ?: 'Pembatalan (Void) Payroll ' . ($payroll->payroll_number ?? '#' . $payroll->payroll_id);

            // 1. Reverse Payment Journal if present
            if ($payroll->payment_journal_group_id) {
                $this->reverseJournalGroup(
                    $payroll->payment_journal_group_id,
                    "Reversal (Void) Pembayaran Gaji " . ($payroll->employee->full_name ?? '') . " #" . $payroll->payroll_number,
                    $payroll
                );
            }

            // 2. Reverse Accrual Journal if present
            if ($payroll->journal_group_id) {
                $this->reverseJournalGroup(
                    $payroll->journal_group_id,
                    "Reversal (Void) Accrual Gaji " . ($payroll->employee->full_name ?? '') . " #" . $payroll->payroll_number,
                    $payroll
                );
            }

            // 3. Reset Overtime Requests to unpaid so they can be included in future payroll runs
            OvertimeRequest::where('employee_id', $payroll->employee_id)
                ->whereBetween('overtime_date', [$payroll->start_date, $payroll->end_date])
                ->where('status', 'approved')
                ->update(['is_paid' => false]);

            // 4. [SOP Penomoran Dokumen]: If document has official number, mutate and log cancellation
            if ($payroll->payroll_number && !str_starts_with($payroll->payroll_number, 'DRAFT-')) {
                Payroll::cancelDocument($payroll, 'payroll_number', $cancelReason);
            }

            $payroll->status = 'void';
            $payroll->save();

            return $payroll;
        });
    }

    /**
     * Batch approve multiple payroll records.
     */
    public function batchApprove(array $payrollIds): array
    {
        $approvedCount = 0;
        $errors = [];

        foreach ($payrollIds as $id) {
            $payroll = Payroll::find($id);
            if (!$payroll) {
                continue;
            }

            if (!in_array($payroll->status, ['draft', 'calculated', 'pending_approval'])) {
                continue;
            }

            try {
                $this->approvePayroll($payroll);
                $approvedCount++;
            } catch (Exception $e) {
                $errors[] = "Payroll #{$payroll->payroll_id} ({$payroll->employee?->full_name}): " . $e->getMessage();
            }
        }

        return [
            'approved_count' => $approvedCount,
            'errors' => $errors
        ];
    }

    /**
     * Batch pay multiple payroll records.
     */
    public function batchPay(array $payrollIds, int $bankAccountId): array
    {
        $paidCount = 0;
        $errors = [];

        foreach ($payrollIds as $id) {
            $payroll = Payroll::find($id);
            if (!$payroll) {
                continue;
            }

            if ($payroll->status !== 'approved') {
                continue;
            }

            try {
                $this->payPayroll($payroll, $bankAccountId);
                $paidCount++;
            } catch (Exception $e) {
                $errors[] = "Payroll #{$payroll->payroll_id} ({$payroll->employee?->full_name}): " . $e->getMessage();
            }
        }

        return [
            'paid_count' => $paidCount,
            'errors' => $errors
        ];
    }
}
