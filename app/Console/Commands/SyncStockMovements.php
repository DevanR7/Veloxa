<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use App\Models\StockMovement;
use App\Models\ProductStock;
use App\Services\InventoryService;

class SyncStockMovements extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:sync-stock-movements {--fresh : Truncate the table before syncing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Sync historical transactions into stock_movements ledger';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Starting Stock Movements Sync...');

        if ($this->option('fresh')) {
            $this->warn('Truncating stock_movements table...');
            StockMovement::truncate();
        }

        // We will read from the same tables used by the old StockCardController
        $purchases = DB::table('purchase_order_items as poi')
            ->join('purchase_orders as po', 'poi.po_id', '=', 'po.po_id')
            ->where('po.status', 'completed')
            ->selectRaw("'purchase_order' as source, po.order_date as date, po.po_id as id, po.po_number as reference, 'Pembelian Barang' as description, poi.quantity as qty, po.created_at, po.branch_id, poi.product_id, po.user_id_admin as created_by, poi.price_per_unit as cost");

        $invoices = DB::table('invoice_items as ii')
            ->join('invoices as si', 'ii.invoice_id', '=', 'si.invoice_id')
            ->whereNotIn('si.status', ['draft', 'cancelled'])
            ->selectRaw("'invoice' as source, si.order_date as date, si.invoice_id as id, si.invoice_number as reference, 'Penjualan Barang' as description, ii.quantity as qty, si.created_at, si.branch_id, ii.product_id, NULL as created_by, ii.price_per_unit as cost");

        $invoiceReturns = DB::table('invoice_return_items as sri')
            ->join('invoice_returns as sr', 'sri.return_id', '=', 'sr.return_id')
            ->selectRaw("'invoice_return' as source, sr.return_date as date, sr.return_id as id, sr.return_number as reference, 'Retur Penjualan' as description, sri.quantity as qty, sr.created_at, sr.branch_id, sri.product_id, sr.user_id as created_by, 0 as cost");

        $purchaseReturns = DB::table('purchase_return_items as pri')
            ->join('purchase_returns as pr', 'pri.return_id', '=', 'pr.return_id')
            ->selectRaw("'purchase_return' as source, pr.return_date as date, pr.return_id as id, pr.return_number as reference, 'Retur Pembelian' as description, pri.quantity as qty, pr.created_at, pr.branch_id, pri.product_id, pr.user_id as created_by, pri.price_per_unit as cost");

        $opnames = DB::table('stock_opname_items as soi')
            ->join('stock_opnames as so', 'soi.opname_id', '=', 'so.opname_id')
            ->where('so.status', 'completed')
            ->selectRaw("'stock_opname' as source, so.opname_date as date, so.opname_id as id, so.opname_number as reference, 'Penyesuaian Stok' as description, soi.difference as qty, so.created_at, so.branch_id, soi.product_id, so.user_id as created_by, 0 as cost");

        // Stock Transfers are currently tricky because they weren't in the old query.
        // For sending (out of origin):
        $transfersOut = DB::table('stock_transfer_items as sti')
            ->join('stock_transfers as st', 'sti.transfer_id', '=', 'st.transfer_id')
            ->whereIn('st.status', ['in_transit', 'completed', 'partially_received'])
            ->selectRaw("'stock_transfer' as source, st.transfer_date as date, st.transfer_id as id, st.transfer_number as reference, 'Transfer Keluar' as description, sti.quantity * -1 as qty, st.created_at, st.origin_branch_id as branch_id, sti.product_id, st.created_by, sti.cost_per_unit as cost");

        // For receiving (into destination):
        $transfersIn = DB::table('stock_transfer_items as sti')
            ->join('stock_transfers as st', 'sti.transfer_id', '=', 'st.transfer_id')
            ->whereIn('st.status', ['completed', 'partially_received'])
            ->selectRaw("'stock_transfer' as source, st.received_date as date, st.transfer_id as id, st.transfer_number as reference, 'Transfer Masuk' as description, sti.received_quantity as qty, st.updated_at as created_at, st.destination_branch_id as branch_id, sti.product_id, st.received_by as created_by, sti.cost_per_unit as cost")
            ->where('sti.received_quantity', '>', 0);
            
        // For return of rejected (into origin):
        $transfersReturn = DB::table('stock_transfer_items as sti')
            ->join('stock_transfers as st', 'sti.transfer_id', '=', 'st.transfer_id')
            ->where('st.returns_processed', true)
            ->selectRaw("'stock_transfer' as source, st.updated_at as date, st.transfer_id as id, st.transfer_number as reference, 'Retur Transfer Ditolak' as description, sti.rejected_quantity as qty, st.updated_at as created_at, st.origin_branch_id as branch_id, sti.product_id, st.created_by, sti.cost_per_unit as cost")
            ->where('sti.rejected_quantity', '>', 0);

        $transactions = $purchases
            ->unionAll($invoices)
            ->unionAll($invoiceReturns)
            ->unionAll($purchaseReturns)
            ->unionAll($opnames)
            ->unionAll($transfersOut)
            ->unionAll($transfersIn)
            ->unionAll($transfersReturn)
            ->orderBy('date')
            ->orderBy('created_at')
            ->get();

        $bar = $this->output->createProgressBar(count($transactions));
        $bar->start();

        // Track running balances in memory during sync for historical accuracy
        $balances = []; // $balances[$branchId][$productId] = 0;

        foreach ($transactions as $trx) {
            $in = 0;
            $out = 0;

            switch ($trx->source) {
                case 'purchase_order':
                    $in = $trx->qty;
                    break;
                case 'invoice':
                    $out = $trx->qty;
                    break;
                case 'invoice_return':
                    $in = $trx->qty;
                    break;
                case 'purchase_return':
                    $out = $trx->qty;
                    break;
                case 'stock_opname':
                    if ($trx->qty >= 0) $in = $trx->qty;
                    else $out = abs($trx->qty);
                    break;
                case 'stock_transfer':
                    if ($trx->qty >= 0) $in = $trx->qty;
                    else $out = abs($trx->qty);
                    break;
            }

            $branchId = $trx->branch_id;
            $productId = $trx->product_id;

            if (!isset($balances[$branchId])) {
                $balances[$branchId] = [];
            }
            if (!isset($balances[$branchId][$productId])) {
                $balances[$branchId][$productId] = 0;
            }

            $balances[$branchId][$productId] += ($in - $out);

            StockMovement::create([
                'branch_id' => $branchId,
                'product_id' => $productId,
                'reference_type' => $trx->source,
                'reference_id' => $trx->id,
                'reference_number' => $trx->reference,
                'description' => $trx->description,
                'qty_in' => $in,
                'qty_out' => $out,
                'balance_after' => $balances[$branchId][$productId],
                'cost_per_unit' => $trx->cost,
                'created_by' => $trx->created_by,
                'movement_date' => \Carbon\Carbon::parse($trx->date)->toDateString(),
                'created_at' => $trx->created_at,
                'updated_at' => $trx->created_at,
            ]);

            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        
        $this->info('Fixing current ProductStock balances to match ledger...');
        foreach ($balances as $bId => $products) {
            foreach ($products as $pId => $finalBalance) {
                ProductStock::updateOrCreate(
                    ['branch_id' => $bId ?: null, 'product_id' => $pId],
                    ['stock_quantity' => $finalBalance]
                );
            }
        }
        $this->info('Stock Movements synchronization completed successfully!');
    }
}
