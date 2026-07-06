<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\DashboardDailySnapshot;
use App\Models\Branch;
use App\Models\Payment;
use App\Models\Expense;
use App\Models\PurchaseOrderPayment;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\CompanyBankAccount;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class GenerateDashboardSnapshots extends Command
{
    protected $signature = 'dashboard:snapshot {--date= : Format YYYY-MM-DD (Default: yesterday)}';
    protected $description = 'Generate daily dashboard snapshots for performance optimization';

    public function handle()
    {
        $dateStr = $this->option('date');
        $date = $dateStr ? Carbon::parse($dateStr) : Carbon::yesterday();
        $dateFormatted = $date->format('Y-m-d');

        $this->info("Generating snapshots for: {$dateFormatted}");

        $branches = Branch::pluck('id')->toArray();
        // Add null to represent "Global" aggregation
        array_push($branches, null);

        foreach ($branches as $branchId) {
            $this->generateForBranch($dateFormatted, $branchId);
        }

        $this->info("Snapshots generated successfully.");
    }

    private function generateForBranch($date, $branchId)
    {
        // 1. Revenue (Completed Payments on this date)
        $revenue = Payment::when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereDate('payment_date', $date)
            ->where('status', 'completed')
            ->sum('amount');

        // 2. Expense (Operational + PO Payments on this date)
        $opsExpense = Expense::when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereDate('expense_date', $date)
            ->sum('amount');
            
        $poExpense = PurchaseOrderPayment::when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereDate('payment_date', $date)
            ->where('status', 'completed')
            ->sum('amount');
            
        $expense = $opsExpense + $poExpense;

        // 2.5 COGS (Harga Pokok Penjualan)
        $cogs = \App\Models\InvoiceItem::whereHas('invoice', function($q) use ($branchId, $date) {
                if ($branchId) $q->where('branch_id', $branchId);
                $q->whereDate('order_date', $date)->where('status', '!=', 'cancelled');
            })->sum(DB::raw('quantity * hpp'));

        // 3. AR Outstanding (Total unpaid invoices up to this date)
        $ar = Invoice::when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereDate('order_date', '<=', $date)
            ->whereIn('status', ['unpaid', 'partially_paid'])
            ->where('status', '!=', 'cancelled')
            ->sum(DB::raw('total_amount - amount_paid'));

        // 4. AP Outstanding (Total unpaid POs up to this date)
        $ap = PurchaseOrder::when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereDate('order_date', '<=', $date)
            ->whereIn('payment_status', ['unpaid', 'partially_paid'])
            ->where('status', '!=', 'cancelled')
            ->sum(DB::raw('grand_total - amount_paid - total_returned'));

        // 5. Cash Balance (Up to this date)
        $cashAccountIds = CompanyBankAccount::whereNotNull('chart_of_account_id')->pluck('chart_of_account_id')->toArray();
        $cash = 0;
        if(!empty($cashAccountIds)) {
            $cash = \App\Models\GeneralLedger::whereIn('chart_of_account_id', $cashAccountIds)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereDate('entry_date', '<=', $date)
                ->sum(DB::raw('debit - credit'));
        }

        // 6. Stock Value
        $stock = 0;
        if (is_null($branchId)) {
            $stock = \App\Models\ProductStock::sum(DB::raw('stock_quantity * purchase_price'));
        } else {
            $stock = \App\Models\ProductStock::where('branch_id', $branchId)->sum(DB::raw('stock_quantity * purchase_price'));
        }

        DashboardDailySnapshot::updateOrCreate(
            [
                'snapshot_date' => $date,
                'branch_id' => $branchId,
            ],
            [
                'revenue' => $revenue,
                'expense' => $expense,
                'cogs' => $cogs,
                'ar_outstanding' => $ar,
                'ap_outstanding' => $ap,
                'cash_balance' => $cash,
                'stock_value' => $stock,
            ]
        );
    }
}
