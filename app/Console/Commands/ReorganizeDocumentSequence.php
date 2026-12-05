<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\PurchaseOrder;
use App\Models\StockTransfer;
use App\Models\StockOpname;
use App\Models\Reimbursement;
use App\Models\Payroll;

class ReorganizeDocumentSequence extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tds:reorganize-sequence {module} {year_month} {branch_id?}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'DANGEROUS: Reorganize document sequence to fill gaps (Rescue tool). Modules: po, stf, sop, reim, pay, invoice, do, etc. Year-Month format: YYYYMM (e.g., 202608)';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $module = $this->argument('module');
        $ym = $this->argument('year_month');
        $branchId = $this->argument('branch_id');

        $this->warn('WARNING: This is a highly dangerous rescue tool that shifts official document numbers.');
        $this->warn('It violates strict accounting audit trails. Only use this if the documents have NOT been sent to external parties.');
        
        if (!$this->confirm('Are you absolutely sure you want to shift document numbers?', false)) {
            $this->info('Operation cancelled.');
            return;
        }

        DB::beginTransaction();
        try {
            if ($module === 'po') {
                $this->reorganizePO($ym, $branchId);
            } elseif ($module === 'stf') {
                $this->reorganizeSTF($ym, $branchId);
            } elseif ($module === 'sop') {
                $this->reorganizeSOP($ym, $branchId);
            } elseif ($module === 'reim') {
                $this->reorganizeReim($ym, $branchId);
            } elseif ($module === 'pay') {
                $this->reorganizePay($ym, $branchId);
            } else {
                $this->error("Module '{$module}' is not supported yet for reorganization.");
                DB::rollBack();
                return;
            }

            DB::commit();
            $this->info("Sequence for {$module} in {$ym} reorganized successfully.");
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Failed to reorganize: " . $e->getMessage());
        }
    }

    private function reorganizePO($ym, $branchId)
    {
        $year = substr($ym, 0, 4);
        $month = substr($ym, 4, 2);

        // Cari semua PO di bulan tersebut yang bukan Draft dan bukan VOID/CANC
        $query = PurchaseOrder::whereYear('order_date', $year)
            ->whereMonth('order_date', $month)
            ->where('po_number', 'NOT LIKE', 'DRAFT-%')
            ->where('po_number', 'NOT LIKE', '%-VOID%')
            ->where('po_number', 'NOT LIKE', '%-CANC%')
            ->orderBy('created_at', 'asc');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $pos = $query->get();

        $this->info("Found " . $pos->count() . " active POs to reorganize.");

        $sequence = 1;
        foreach ($pos as $po) {
            $oldNumber = $po->po_number;
            
            $seqPadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
            $searchString = "/{$year}/{$month}/";
            
            if (strpos($oldNumber, $searchString) !== false) {
                $parts = explode($searchString, $oldNumber);
                $base = $parts[0]; 
                $suffixParts = explode('/', $parts[1]);
                $suffix = isset($suffixParts[1]) ? '/' . $suffixParts[1] : '';
                
                $newNumber = $base . $searchString . $seqPadded . $suffix;
                
                if ($oldNumber !== $newNumber) {
                    $this->line("Shifting: {$oldNumber} -> {$newNumber}");
                    DB::table('purchase_orders')->where('po_id', $po->po_id)->update(['po_number' => $newNumber]);
                }
            }
            
            $sequence++;
        }

        $groupName = 'purchase_orders';
        $counterQuery = DB::table('invoice_counters')
            ->where('ym', $ym)
            ->where('counter_group', $groupName);

        if ($branchId) {
            $counterQuery->where('branch_id', $branchId);
        }

        $counterQuery->update(['last_sequence' => $sequence - 1]);
        $this->info("Counter reset to " . ($sequence - 1));
    }

    private function reorganizeSTF($ym, $branchId)
    {
        $year = substr($ym, 0, 4);
        $month = substr($ym, 4, 2);

        $query = StockTransfer::whereYear('transfer_date', $year)
            ->whereMonth('transfer_date', $month)
            ->where('transfer_number', 'NOT LIKE', 'DRAFT-%')
            ->where('transfer_number', 'NOT LIKE', '%-VOID%')
            ->where('transfer_number', 'NOT LIKE', '%-CANC%')
            ->orderBy('created_at', 'asc');

        if ($branchId) {
            $query->where('origin_branch_id', $branchId);
        }

        $transfers = $query->get();

        $this->info("Found " . $transfers->count() . " active Stock Transfers to reorganize.");

        $sequence = 1;
        foreach ($transfers as $transfer) {
            $oldNumber = $transfer->transfer_number;
            
            $seqPadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
            $searchString = "/{$year}/{$month}/";
            
            if (strpos($oldNumber, $searchString) !== false) {
                $parts = explode($searchString, $oldNumber);
                $base = $parts[0]; 
                $suffixParts = explode('/', $parts[1]);
                $suffix = isset($suffixParts[1]) ? '/' . $suffixParts[1] : '';
                
                $newNumber = $base . $searchString . $seqPadded . $suffix;
                
                if ($oldNumber !== $newNumber) {
                    $this->line("Shifting: {$oldNumber} -> {$newNumber}");
                    DB::table('stock_transfers')->where('transfer_id', $transfer->transfer_id)->update(['transfer_number' => $newNumber]);
                }
            }
            
            $sequence++;
        }

        $groupName = 'stock_transfers';
        $counterQuery = DB::table('invoice_counters')
            ->where('ym', $ym)
            ->where('counter_group', $groupName);

        if ($branchId) {
            $counterQuery->where('branch_id', $branchId);
        }

        $counterQuery->update(['last_sequence' => $sequence - 1]);
        $this->info("Counter reset to " . ($sequence - 1));
    }

    private function reorganizeSOP($ym, $branchId)
    {
        $year = substr($ym, 0, 4);
        $month = substr($ym, 4, 2);

        $query = StockOpname::whereYear('opname_date', $year)
            ->whereMonth('opname_date', $month)
            ->where('opname_number', 'NOT LIKE', 'DRAFT-%')
            ->where('opname_number', 'NOT LIKE', '%-VOID%')
            ->where('opname_number', 'NOT LIKE', '%-CANC%')
            ->orderBy('created_at', 'asc');

        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        $opnames = $query->get();

        $this->info("Found " . $opnames->count() . " active Stock Opnames to reorganize.");

        $sequence = 1;
        foreach ($opnames as $opname) {
            $oldNumber = $opname->opname_number;
            
            $seqPadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
            $searchString = "/{$year}/{$month}/";
            
            if (strpos($oldNumber, $searchString) !== false) {
                $parts = explode($searchString, $oldNumber);
                $base = $parts[0]; 
                $suffixParts = explode('/', $parts[1]);
                $suffix = isset($suffixParts[1]) ? '/' . $suffixParts[1] : '';
                
                $newNumber = $base . $searchString . $seqPadded . $suffix;
                
                if ($oldNumber !== $newNumber) {
                    $this->line("Shifting: {$oldNumber} -> {$newNumber}");
                    DB::table('stock_opnames')->where('opname_id', $opname->opname_id)->update(['opname_number' => $newNumber]);

                    // Sync related records (General Ledger & Stock Movements)
                    DB::table('general_ledgers')->where('journal_group_id', "SO-{$oldNumber}")->update([
                        'journal_group_id' => "SO-{$newNumber}",
                        'description' => DB::raw("REPLACE(description, '{$oldNumber}', '{$newNumber}')")
                    ]);

                    DB::table('stock_movements')
                        ->where('reference_type', 'stock_opname')
                        ->where('reference_id', $opname->opname_id)
                        ->update(['reference_number' => $newNumber]);
                }
            }
            
            $sequence++;
        }

        $groupName = 'stock_opnames';
        $counterQuery = DB::table('invoice_counters')
            ->where('ym', $ym)
            ->where('counter_group', $groupName);

        if ($branchId) {
            $counterQuery->where('branch_id', $branchId);
        }

        $counterQuery->update(['last_sequence' => $sequence - 1]);
        $this->info("Counter reset to " . ($sequence - 1));
    }

    private function reorganizeReim($ym, $branchId)
    {
        $year = substr($ym, 0, 4);
        $month = substr($ym, 4, 2);

        $query = Reimbursement::whereYear('date', $year)
            ->whereMonth('date', $month)
            ->where('reimbursement_number', 'NOT LIKE', 'DRAFT-%')
            ->where('reimbursement_number', 'NOT LIKE', '%-VOID%')
            ->where('reimbursement_number', 'NOT LIKE', '%-CANC%')
            ->orderBy('created_at', 'asc');

        if ($branchId) {
            $query->whereHas('employee', fn($q) => $q->where('branch_id', $branchId));
        }

        $reimbursements = $query->get();

        $this->info("Found " . $reimbursements->count() . " active Reimbursements to reorganize.");

        $sequence = 1;
        foreach ($reimbursements as $reim) {
            $oldNumber = $reim->reimbursement_number;
            
            $seqPadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
            $searchString = "/{$year}/{$month}/";
            
            if (strpos($oldNumber, $searchString) !== false) {
                $parts = explode($searchString, $oldNumber);
                $base = $parts[0]; 
                $suffixParts = explode('/', $parts[1]);
                $suffix = isset($suffixParts[1]) ? '/' . $suffixParts[1] : '';
                
                $newNumber = $base . $searchString . $seqPadded . $suffix;
                
                if ($oldNumber !== $newNumber) {
                    $this->line("Shifting: {$oldNumber} -> {$newNumber}");
                    DB::table('reimbursements')->where('reimbursement_id', $reim->reimbursement_id)->update(['reimbursement_number' => $newNumber]);

                    // Sync related General Ledger descriptions
                    DB::table('general_ledgers')
                        ->where('reference_type', Reimbursement::class)
                        ->where('reference_id', $reim->reimbursement_id)
                        ->update([
                            'description' => DB::raw("REPLACE(description, '{$oldNumber}', '{$newNumber}')")
                        ]);
                }
            }
            
            $sequence++;
        }

        $groupName = 'reimbursements';
        $counterQuery = DB::table('invoice_counters')
            ->where('ym', $ym)
            ->where('counter_group', $groupName);

        if ($branchId) {
            $counterQuery->where('branch_id', $branchId);
        }

        $counterQuery->update(['last_sequence' => $sequence - 1]);
        $this->info("Counter reset to " . ($sequence - 1));
    }

    private function reorganizePay($ym, $branchId)
    {
        $year = substr($ym, 0, 4);
        $month = substr($ym, 4, 2);

        $query = Payroll::whereYear('start_date', $year)
            ->whereMonth('start_date', $month)
            ->where('payroll_number', 'NOT LIKE', 'DRAFT-%')
            ->where('payroll_number', 'NOT LIKE', '%-VOID%')
            ->where('payroll_number', 'NOT LIKE', '%-CANC%')
            ->orderBy('created_at', 'asc');

        if ($branchId) {
            $query->whereHas('employee', fn($q) => $q->where('branch_id', $branchId));
        }

        $payrolls = $query->get();

        $this->info("Found " . $payrolls->count() . " active Payrolls to reorganize.");

        $sequence = 1;
        foreach ($payrolls as $payroll) {
            $oldNumber = $payroll->payroll_number;
            $seqPadded = str_pad($sequence, 4, '0', STR_PAD_LEFT);
            $searchString = "/{$year}/{$month}/";

            if (strpos($oldNumber, $searchString) !== false) {
                $parts = explode($searchString, $oldNumber);
                $base = $parts[0];
                $suffixParts = explode('/', $parts[1]);
                $suffix = isset($suffixParts[1]) ? '/' . $suffixParts[1] : '';

                $newNumber = $base . $searchString . $seqPadded . $suffix;

                if ($oldNumber !== $newNumber) {
                    $this->line("Shifting: {$oldNumber} -> {$newNumber}");
                    DB::table('payrolls')->where('payroll_id', $payroll->payroll_id)->update(['payroll_number' => $newNumber]);

                    // Sync related General Ledger descriptions
                    DB::table('general_ledgers')
                        ->where('reference_type', Payroll::class)
                        ->where('reference_id', $payroll->payroll_id)
                        ->update([
                            'description' => DB::raw("REPLACE(description, '{$oldNumber}', '{$newNumber}')")
                        ]);
                }
            }

            $sequence++;
        }

        $groupName = 'payrolls';
        $counterQuery = DB::table('invoice_counters')
            ->where('ym', $ym)
            ->where('counter_group', $groupName);

        if ($branchId) {
            $counterQuery->where('branch_id', $branchId);
        }

        $counterQuery->update(['last_sequence' => $sequence - 1]);
        $this->info("Counter reset to " . ($sequence - 1));
    }
}
