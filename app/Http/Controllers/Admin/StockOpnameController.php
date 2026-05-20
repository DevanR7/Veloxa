<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Http\Controllers\BaseController;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;
use App\Http\Controllers\Controller;

class StockOpnameController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-stock-opnames', only: ['index', 'show']),
            new Middleware('can:create-stock-opnames', only: ['create', 'store']),
            new Middleware('can:delete-stock-opnames', only: ['destroy']),
        ];
    }

    use ValidatesAccountingPeriod;

    protected $accountingService;
    protected $accountingSettings;

    public function __construct(AccountingService $accountingService, AccountingSettingService $accountingSettingService)
    {
        $this->accountingService = $accountingService;
        $this->accountingSettings = $accountingSettingService;
    }

    public function index()
    {
        $opnames = StockOpname::with('user')->latest('opname_date')->paginate(15)->appends(request()->query());
        return view('admin.stock_opnames.index', compact('opnames'));
    }

    public function create()
    {
        $user = Auth::user();
        $branchId = $user->isGlobal() ? (\App\Models\Branch::where('is_hq', true)->first()->id ?? null) : $user->branch_id;

        $products = Product::with('unit')
            ->where('is_active', true) 
            ->orderBy('product_name')
            ->get()
            ->map(function ($product) use ($branchId) {
                $stockRecord = getStockRecord($product->product_id, false, $branchId);
                $qty = $stockRecord ? $stockRecord->stock_quantity : 0;
                
                return [
                    'id' => $product->product_id,
                    'name' => $product->product_name,
                    'code' => $product->product_code,
                    'stock' => (float) $qty, 
                    'unit' => $product->unit->name ?? 'pcs',
                    'image' => $product->image_path ? asset('storage/' . $product->image_path) : null,
                ];
            });

        return view('admin.stock_opnames.create', compact('products'));
    }

    public function store(Request $request)
    {   
        $validated = $request->validate([
            'opname_date' => 'required|date',
            'notes' => 'nullable|string',
            'products' => 'required|array',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.physical_qty' => 'required|numeric|min:0',
        ]);
        
        if ($this->isDateClosed($request->opname_date)) {
            return back()->with('error', 'Gagal: Tanggal Opname masuk periode tutup buku.')->withInput();
        }

        $inventoryAccountId = $this->accountingSettings->getInventoryId();
        $adjustmentAccountId = $this->accountingSettings->getInventoryAdjustmentId(); 

        if (!$inventoryAccountId || !$adjustmentAccountId) {
            return back()->with('error', 'Gagal: Akun Persediaan atau Akun Penyesuaian Stok belum diatur di Pengaturan.')->withInput();
        }

        DB::beginTransaction();
        try {
            $opname = StockOpname::create([
                'opname_number' => StockOpname::generateNumber(),
                'opname_date' => $validated['opname_date'],
                'notes' => $validated['notes'],
                'user_id' => Auth::id(),
                'status' => 'completed', 
                'total_adjustment_value' => 0
            ]);

            $totalAdjustmentValue = 0; 
            $itemsToInsert = [];

            foreach ($validated['products'] as $itemData) {
                $product = Product::find($itemData['product_id']);
                
                // Gunakan branch_id dari header opname
                $stockRecord = getStockRecord($itemData['product_id'], true, $opname->branch_id ?? null);
                if(!$stockRecord) continue;

                $systemQty = $stockRecord->stock_quantity;
                $physicalQty = (float) $itemData['physical_qty'];
                $difference = $physicalQty - $systemQty; 
                
                // FIX: Jika average cost 0 (belum ada histori beli), gunakan harga beli master product
                $cost = $stockRecord->average_cost;
                if ($cost <= 0) {
                    $cost = $product->purchase_price ?? 0;
                }

                $adjustmentValue = $difference * $cost;

                $itemsToInsert[] = [
                    'opname_id' => $opname->opname_id,
                    'product_id' => $product->product_id,
                    'system_qty' => $systemQty,
                    'physical_qty' => $physicalQty,
                    'difference' => $difference,
                    'cost_per_unit' => $cost,
                    'adjustment_value' => $adjustmentValue,
                    'created_at' => now(), 
                    'updated_at' => now()
                ];

                if (abs($difference) > 0.0001) {
                    $stockRecord->stock_quantity = $physicalQty; 
                    $stockRecord->save();
                    
                    $totalAdjustmentValue += $adjustmentValue;
                }
            }

            if (!empty($itemsToInsert)) {
                StockOpnameItem::insert($itemsToInsert);
            }

            $opname->update(['total_adjustment_value' => $totalAdjustmentValue]);

            // 3. Jurnal Akuntansi (Net Journal)
            if (abs($totalAdjustmentValue) > 0.01) {
                $journalGroupId = "SO-" . $opname->opname_number;
                $description = "Penyesuaian Stok Opname #" . $opname->opname_number;
                
                $debitEntries = [];
                $creditEntries = [];

                if ($totalAdjustmentValue < 0) {
                    $lossAmount = abs($totalAdjustmentValue);
                    $debitEntries[] = [$adjustmentAccountId, $lossAmount, "Selisih Kurang Stok (Loss)"];
                    $creditEntries[] = [$inventoryAccountId, $lossAmount, "Pengurangan Persediaan"];
                } else {
                    $gainAmount = $totalAdjustmentValue;
                    $debitEntries[] = [$inventoryAccountId, $gainAmount, "Penambahan Persediaan"];
                    $creditEntries[] = [$adjustmentAccountId, $gainAmount, "Selisih Lebih Stok (Gain)"];
                }

                $this->accountingService->postJournal(
                    $journalGroupId,
                    $validated['opname_date'],
                    $description,
                    $debitEntries,
                    $creditEntries,
                    $opname,
                    Auth::id()
                );
            }

            DB::commit();
            return redirect()->route('admin.stock-opnames.index')->with('success', 'Stock Opname berhasil disimpan. Stok fisik disinkronisasi.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal Stock Opname: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan data: ' . $e->getMessage());
        }
    }

    public function show(StockOpname $stockOpname)
    {
        $stockOpname->load('items.product', 'user');
        return view('admin.stock_opnames.show', compact('stockOpname'));
    }

    public function destroy(StockOpname $stockOpname): \Illuminate\Http\RedirectResponse
    {
        $journalGroupId = "SO-" . $stockOpname->opname_number;
        
        if ($error = $this->checkTransactionLock($stockOpname->opname_date, $journalGroupId)) {
            return back()->with('error', "Gagal Hapus: " . $error);
        }

        DB::beginTransaction();
        try {
            foreach ($stockOpname->items as $item) {
                $stockRecord = getStockRecord($item->product_id, true, $stockOpname->branch_id);
                if ($stockRecord) {
                    $stockRecord->decrement('stock_quantity', $item->difference);
                }
            }

            // --- UPGRADE: BUAT JURNAL REVERSAL, JANGAN DIHAPUS FISIK ---
            $originalEntries = DB::table('general_ledgers')->where('journal_group_id', $journalGroupId)->get();
            if ($originalEntries->isNotEmpty()) {
                $debitEntries = []; $creditEntries = [];
                foreach ($originalEntries as $entry) {
                    if ($entry->debit > 0) $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal SO: " . $entry->description];
                    if ($entry->credit > 0) $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal SO: " . $entry->description];
                }
                $this->accountingService->postJournal($journalGroupId . "-REV", now(), "Reversal Stock Opname #" . $stockOpname->opname_number, $debitEntries, $creditEntries, $stockOpname, Auth::id());
            }

            $stockOpname->delete();

            DB::commit();
            return redirect()->route('admin.stock-opnames.index')
                ->with('success', 'Stock Opname berhasil dibatalkan. Stok dikembalikan dan Jurnal direversal.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal hapus stock opname: ' . $e->getMessage());
            return back()->with('error', 'Gagal menghapus: ' . $e->getMessage());
        }
    }

    public function downloadWorksheet()
    {
        $user = Auth::user();
        $branchId = $user->isGlobal() ? (\App\Models\Branch::where('is_hq', true)->first()->id ?? null) : $user->branch_id;

        $products = Product::with('unit')
            ->where('is_active', true)
            ->orderBy('product_name', 'asc')
            ->get()
            ->map(function ($product) use ($branchId) {
                // FIX MULTI-BRANCH UNTUK CETAK PDF
                $stockRecord = getStockRecord($product->product_id, false, $branchId);
                $product->stock_quantity = $stockRecord ? $stockRecord->stock_quantity : 0;
                return $product;
            });

        $data = [
            'products' => $products,
            'date' => now(),
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.stock_opnames.pdf_worksheet', $data);
        $pdf->setPaper('a4', 'portrait');
        
        return $pdf->stream('Lembar-Kerja-Stock-Opname-' . now()->format('d-m-Y') . '.pdf');
    }
}