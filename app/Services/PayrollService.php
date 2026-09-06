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
use App\Services\AccountingService;
use App\Services\LeaveService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    protected $accountingService;
    protected $leaveService;

    public function __construct(AccountingService $accountingService, LeaveService $leaveService)
    {
        $this->accountingService = $accountingService;
        $this->leaveService = $leaveService;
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
        $calendarDays = $startOfMonth->daysInMonth;

        foreach ($employees as $employee) {
            // Check idempotency
            $existingPayroll = Payroll::where('employee_id', $employee->id)->where('period', $period)->first();
            if ($existingPayroll && $existingPayroll->status !== 'void' && $existingPayroll->status !== 'rejected') {
                continue; // Skip if payroll already exists and not voided/rejected
            }

            // Get active contract
            $contract = $employee->getActiveContract();
            $basicSalary = $contract ? ($contract->basic_salary ?? 0) : 0;

            // Prorate calculation logic
            // For now, we will simulate prorating based on 'working_days'
            $prorateFactor = 1.0; 
            
            // Check if hired this month
            if ($employee->hire_date && $employee->hire_date > $startOfMonth) {
                if ($employee->hire_date > $endOfMonth) {
                    continue; // Hired after this month
                }
                // Prorate simple by calendar days if hired mid-month (will be improved by actual attendance)
                $activeDays = $employee->hire_date->diffInDays($endOfMonth) + 1;
                $prorateFactor = $activeDays / $calendarDays;
            }

            // Check if resigned this month
            if ($employee->resignation_date && $employee->resignation_date >= $startOfMonth && $employee->resignation_date <= $endOfMonth) {
                $activeDays = $startOfMonth->diffInDays($employee->resignation_date) + 1;
                $prorateFactor = $activeDays / $calendarDays;
            }

            $effectiveBasicSalary = $basicSalary * $prorateFactor;

            DB::transaction(function () use ($employee, $period, $startOfMonth, $endOfMonth, $effectiveBasicSalary, $prorateFactor, $existingPayroll) {
                if ($existingPayroll) {
                    $existingPayroll->delete(); // Soft delete old draft/void
                }

                $payroll = Payroll::create([
                    'employee_id' => $employee->id,
                    'period' => $period,
                    'start_date' => $startOfMonth,
                    'end_date' => $endOfMonth,
                    'basic_salary' => $effectiveBasicSalary,
                    'status' => 'draft',
                ]);

                // Calculate components
                $totalEarnings = 0;
                $totalDeductions = 0;

                // Unpaid Leave Deduction
                $unpaidDays = $this->leaveService->getUnpaidLeaveDays($employee->id, $period);
                $dailyRate = $effectiveBasicSalary / 30; // standard assumption or working days
                $unpaidLeaveDeduction = $unpaidDays * $dailyRate;
                
                $finalBasicSalary = clone $effectiveBasicSalary;
                if ($unpaidLeaveDeduction > 0) {
                    $finalBasicSalary -= $unpaidLeaveDeduction;
                    
                    // Add to details
                    PayrollDetail::create([
                        'payroll_id' => $payroll->payroll_id,
                        'name' => 'Potongan Cuti Tidak Dibayar (' . $unpaidDays . ' hari)',
                        'type' => 'deduction',
                        'amount' => $unpaidLeaveDeduction
                    ]);
                    $totalDeductions += $unpaidLeaveDeduction;
                }

                // 1. Basic Salary Component implicitly exists, but we can also treat it as a component. 
                // For this, we just use the basic_salary column and consider it earning.
                $totalEarnings += $effectiveBasicSalary; // Wait, actually basic_salary is the base, so we keep it. The deduction offsets it.

                // 1.5 Fetch unpaid overtimes
                $overtimes = \App\Models\OvertimeRequest::where('employee_id', $employee->id)
                    ->where('status', 'approved')
                    ->where('is_paid', false)
                    ->whereBetween('overtime_date', [$startOfMonth, $endOfMonth])
                    ->get();
                
                $totalOvertime = $overtimes->sum('total_amount');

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

                // 2. Fetch active global components and employee specific overrides
                $components = PayrollComponent::where('is_active', true)->get();
                $overrides = $employee->payrollComponents()->where('is_active', true)->get()->keyBy('payroll_component_id');

                foreach ($components as $comp) {
                    $amount = $comp->default_amount;
                    if (isset($overrides[$comp->component_id]) && $overrides[$comp->component_id]->amount !== null) {
                        $amount = $overrides[$comp->component_id]->amount;
                    }

                    // Apply Prorate Method based on component setting
                    if ($comp->prorate_method === 'calendar_days') {
                        $amount = $amount * $prorateFactor;
                    } elseif ($comp->prorate_method === 'working_days') {
                        // In real life, calculate based on presence_logs vs presence_schedules
                        $amount = $amount * $prorateFactor; 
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
                    'take_home_pay' => $totalEarnings - $totalDeductions,
                    'status' => 'calculated'
                ]);
            });
        }
    }

    /**
     * Approve payroll and post accrual journal.
     */
    public function approvePayroll(Payroll $payroll)
    {
        if ($payroll->status !== 'pending_approval' && $payroll->status !== 'calculated') {
            throw new \Exception("Hanya payroll berstatus calculated / pending_approval yang dapat disetujui.");
        }

        DB::transaction(function () use ($payroll) {
            $payroll->update(['status' => 'approved']);

            $acctSalaryExpense = Setting::where('key', 'acct_default_salary_expense')->value('value');
            $acctSalaryPayable = Setting::where('key', 'acct_default_salary_payable')->value('value');
            
            if (!$acctSalaryExpense || !$acctSalaryPayable) {
                throw new \Exception("Akun Beban Gaji atau Hutang Gaji belum dikonfigurasi di Pengaturan.");
            }

            // Create Journal
            $journalGroupId = $this->accountingService->generateJournalGroupId();
            $memo = "Accrual Gaji {$payroll->employee->full_name} Periode {$payroll->period}";

            // Debit: Salary Expense
            $this->accountingService->createManualJournal([
                'journal_group_id' => $journalGroupId,
                'transaction_date' => now(),
                'account_id' => $acctSalaryExpense,
                'debit' => $payroll->total_earnings, // Gross earnings
                'credit' => 0,
                'memo' => $memo,
                'branch_id' => $payroll->employee->branch_id,
                'reference_type' => 'payroll',
                'reference_id' => $payroll->payroll_id
            ]);

            // For deductions, we map to their specific payable accounts, or reduce salary payable
            // To simplify, let's credit the specific accounts.
            $salaryPayableAmount = $payroll->total_earnings;
            
            foreach ($payroll->details()->where('type', 'deduction')->get() as $deduction) {
                $comp = $deduction->component;
                if ($comp && $comp->account_id) {
                    $this->accountingService->createManualJournal([
                        'journal_group_id' => $journalGroupId,
                        'transaction_date' => now(),
                        'account_id' => $comp->account_id,
                        'debit' => 0,
                        'credit' => $deduction->amount,
                        'memo' => "Potongan {$comp->name} - {$payroll->employee->full_name} Periode {$payroll->period}",
                        'branch_id' => $payroll->employee->branch_id,
                        'reference_type' => 'payroll',
                        'reference_id' => $payroll->payroll_id
                    ]);
                    $salaryPayableAmount -= $deduction->amount;
                } else {
                    // If no specific account, just reduce take home pay (and thus payable)
                    $salaryPayableAmount -= $deduction->amount;
                }
            }

            // Credit: Salary Payable (THP)
            $this->accountingService->createManualJournal([
                'journal_group_id' => $journalGroupId,
                'transaction_date' => now(),
                'account_id' => $acctSalaryPayable,
                'debit' => 0,
                'credit' => $salaryPayableAmount,
                'memo' => "Hutang THP Gaji {$payroll->employee->full_name} Periode {$payroll->period}",
                'branch_id' => $payroll->employee->branch_id,
                'reference_type' => 'payroll',
                'reference_id' => $payroll->payroll_id
            ]);

            $payroll->update(['journal_group_id' => $journalGroupId]);
        });
    }

    /**
     * Pay payroll and post payment journal.
     */
    public function payPayroll(Payroll $payroll, $bankAccountId)
    {
        if ($payroll->status !== 'approved') {
            throw new \Exception("Hanya payroll berstatus approved yang dapat dibayar.");
        }

        DB::transaction(function () use ($payroll, $bankAccountId) {
            $payroll->update([
                'status' => 'paid',
                'payment_date' => now(),
                'bank_account_id' => $bankAccountId
            ]);

            $acctSalaryPayable = Setting::where('key', 'acct_default_salary_payable')->value('value');
            $bankAccount = \App\Models\CompanyBankAccount::find($bankAccountId);

            if (!$acctSalaryPayable || !$bankAccount || !$bankAccount->chart_of_account_id) {
                throw new \Exception("Konfigurasi Akun Hutang Gaji atau Kas/Bank pengeluar tidak valid.");
            }

            $journalGroupId = $this->accountingService->generateJournalGroupId();
            $memo = "Pembayaran Gaji {$payroll->employee->full_name} Periode {$payroll->period}";

            // Debit: Salary Payable
            $this->accountingService->createManualJournal([
                'journal_group_id' => $journalGroupId,
                'transaction_date' => now(),
                'account_id' => $acctSalaryPayable,
                'debit' => $payroll->take_home_pay,
                'credit' => 0,
                'memo' => $memo,
                'branch_id' => $payroll->employee->branch_id,
                'reference_type' => 'payroll_payment',
                'reference_id' => $payroll->payroll_id
            ]);

            // Credit: Bank/Cash
            $this->accountingService->createManualJournal([
                'journal_group_id' => $journalGroupId,
                'transaction_date' => now(),
                'account_id' => $bankAccount->chart_of_account_id,
                'debit' => 0,
                'credit' => $payroll->take_home_pay,
                'memo' => $memo,
                'branch_id' => $payroll->employee->branch_id,
                'reference_type' => 'payroll_payment',
                'reference_id' => $payroll->payroll_id
            ]);

            $payroll->update(['payment_journal_group_id' => $journalGroupId]);

            // Mark Overtimes as Paid
            \App\Models\OvertimeRequest::where('employee_id', $payroll->employee_id)
                ->where('status', 'approved')
                ->where('is_paid', false)
                ->whereBetween('overtime_date', [$payroll->start_date, $payroll->end_date])
                ->update(['is_paid' => true]);
        });
    }

    /**
     * Void a payroll (reversal)
     */
    public function voidPayroll(Payroll $payroll)
    {
        DB::transaction(function () use ($payroll) {
            if ($payroll->status === 'paid') {
                throw new \Exception("Payroll yang sudah dibayar tidak dapat di-void secara langsung, harap reverse payment terlebih dahulu.");
            }

            if ($payroll->status === 'approved' && $payroll->journal_group_id) {
                // Balikkan jurnal accrual
                $journals = \App\Models\ManualJournal::where('journal_group_id', $payroll->journal_group_id)->get();
                $reversalGroupId = $this->accountingService->generateJournalGroupId();
                
                foreach ($journals as $j) {
                    $this->accountingService->createManualJournal([
                        'journal_group_id' => $reversalGroupId,
                        'transaction_date' => now(),
                        'account_id' => $j->account_id,
                        'debit' => $j->credit, // Reverse
                        'credit' => $j->debit, // Reverse
                        'memo' => "VOID: " . $j->memo,
                        'branch_id' => $j->branch_id,
                        'reference_type' => 'payroll_void',
                        'reference_id' => $payroll->payroll_id
                    ]);
                }
            }

            $payroll->update(['status' => 'void']);
        });
    }
}
