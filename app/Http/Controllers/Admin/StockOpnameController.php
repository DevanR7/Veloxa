<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Http\Controllers\Controller;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Product;
use App\Models\ProductStock; // <-- IMPORT MODEL INI
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Services\AccountingService;
use App\Services\AccountingSettingService;
use App\Traits\ValidatesAccountingPeriod;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;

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

    public function index(Request $request): Response
    {
        $query = StockOpname::with('user', 'branch');

        if ($request->filled('search')) {
            $query->where('opname_number', 'like', '%' . $request->search . '%');
        }

        $opnames = $query->latest('opname_date')->paginate(15)->withQueryString();
        
        // TAMBAHAN: Kirim data kategori dan brand untuk opsi filter cetak
        $categories = \App\Models\Category::orderBy('name')->get()->map(fn($item) => ['value' => $item->category_id, 'label' => $item->name]);
        $brands     = \App\Models\Brand::orderBy('name')->get()->map(fn($item) => ['value' => $item->brand_id, 'label' => $item->name]);

        return Inertia::render('StockOpnames/Index', [
            'opnames' => $opnames,
            'filters' => $request->only('search'),
            'categories' => $categories,
            'brands' => $brands
        ]);
    }

    public function create(): Response
    {
        $user = Auth::user();
        $branchId = $user->isGlobal() ? (\App\Models\Branch::where('is_hq', true)->first()->id ?? null) : $user->branch_id;

        $products = Product::with('unit')
            ->where('is_active', true) 
            ->orderBy('product_name')
            ->get()
            ->map(function ($product) use ($branchId) {
                // PERBAIKAN: Query langsung ke ProductStock
                $stockRecord = ProductStock::where('product_id', $product->product_id)
                                           ->where('branch_id', $branchId)
                                           ->first();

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

        return Inertia::render('StockOpnames/Create', [
            'products' => $products
        ]);
    }

    public function store(Request $request): RedirectResponse
    {   
        $validated = $request->validate([
            'opname_date' => 'required|date',
            'notes' => 'nullable|string',
            'products' => 'required|array',
            'products.*.product_id' => 'required|exists:products,product_id',
            'products.*.physical_qty' => 'required|numeric|min:0',
        ]);
        
        // Memformat tanggal ke standar MySQL agar kompatibel dengan kolom DATETIME
        $validated['opname_date'] = \Carbon\Carbon::parse($validated['opname_date'])->format('Y-m-d H:i:s');
        
        if ($this->isDateClosed($validated['opname_date'])) {
            return back()->with('error', 'Gagal: Tanggal Opname masuk periode tutup buku.');
        }

        $inventoryAccountId = $this->accountingSettings->getInventoryId();
        $adjustmentAccountId = $this->accountingSettings->getInventoryAdjustmentId(); 

        if (!$inventoryAccountId || !$adjustmentAccountId) {
            return back()->with('error', 'Gagal: Akun Persediaan atau Akun Penyesuaian Stok belum diatur di Pengaturan.');
        }

        DB::beginTransaction();
        try {
            $user = Auth::user();
            $branchId = $user->isGlobal() ? (\App\Models\Branch::where('is_hq', true)->first()->id ?? null) : $user->branch_id;

            $opname = StockOpname::create([
                'branch_id' => $branchId,
                'opname_number' => StockOpname::generateNumber(),
                'opname_date' => $validated['opname_date'],
                'notes' => $validated['notes'],
                'user_id' => $user->user_id,
                'status' => 'completed', 
                'total_adjustment_value' => 0
            ]);

            $totalAdjustmentValue = 0; 
            $itemsToInsert = [];

            foreach ($validated['products'] as $itemData) {
                $product = Product::find($itemData['product_id']);
                
                // PERBAIKAN: Gunakan firstOrCreate agar aman jika produk belum punya baris stok di cabang ini
                $stockRecord = ProductStock::firstOrCreate(
                    ['product_id' => $itemData['product_id'], 'branch_id' => $opname->branch_id],
                    ['stock_quantity' => 0, 'purchase_price' => 0, 'selling_price' => 0, 'average_cost' => 0]
                );

                $systemQty = $stockRecord->stock_quantity;
                $physicalQty = (float) $itemData['physical_qty'];
                $difference = $physicalQty - $systemQty; 
                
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

    public function show(StockOpname $stockOpname): Response
    {
        $stockOpname->load(['items.product.unit', 'user', 'branch']);
        return Inertia::render('StockOpnames/Show', compact('stockOpname'));
    }

    public function destroy(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        if ($stockOpname->status === 'cancelled') {
            return back()->with('error', 'Stock Opname ini sudah dibatalkan.');
        }

        $request->validate([
            'cancel_reason' => 'required|string|max:1000'
        ]);

        $journalGroupId = "SO-" . $stockOpname->opname_number;
        
        if ($error = $this->checkTransactionLock($stockOpname->opname_date, $journalGroupId)) {
            return back()->with('error', "Gagal Hapus: " . $error);
        }

        DB::beginTransaction();
        try {
            foreach ($stockOpname->items as $item) {
                // PERBAIKAN: Query langsung
                $stockRecord = ProductStock::where('product_id', $item->product_id)
                                           ->where('branch_id', $stockOpname->branch_id)
                                           ->first();
                if ($stockRecord) {
                    $stockRecord->decrement('stock_quantity', $item->difference);
                }
            }

            $originalEntries = DB::table('general_ledgers')->where('journal_group_id', $journalGroupId)->get();
            if ($originalEntries->isNotEmpty()) {
                $debitEntries = []; $creditEntries = [];
                foreach ($originalEntries as $entry) {
                    if ($entry->debit > 0) $creditEntries[] = [$entry->chart_of_account_id, $entry->debit, "Reversal SO: " . $entry->description];
                    if ($entry->credit > 0) $debitEntries[] = [$entry->chart_of_account_id, $entry->credit, "Reversal SO: " . $entry->description];
                }
                $this->accountingService->postJournal($journalGroupId . "-REV", now(), "Reversal Stock Opname #" . $stockOpname->opname_number, $debitEntries, $creditEntries, $stockOpname, Auth::id());
            }

            StockOpname::cancelDocument($stockOpname, 'opname_number', $request->cancel_reason);
            $stockOpname->update(['status' => 'cancelled']);

            DB::commit();
            return redirect()->route('admin.stock-opnames.index')->with('success', 'Stock Opname berhasil dibatalkan (Void). Stok dikembalikan dan Jurnal direversal.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal hapus stock opname: ' . $e->getMessage());
            return back()->with('error', 'Gagal menghapus: ' . $e->getMessage());
        }
    }

    public function forceDestroy(StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('delete', $stockOpname);

        if ($stockOpname->status !== 'cancelled') {
            return back()->with('error', 'Hanya Stock Opname yang sudah Dibatalkan yang bisa dihapus permanen.');
        }

        DB::beginTransaction();
        try {
            StockOpname::forceDestroyDocument($stockOpname, 'opname_number');
            $stockOpname->items()->delete();
            $stockOpname->delete();

            DB::commit();
            return redirect()->route('admin.stock-opnames.index')
                ->with('success', 'Stock Opname dihapus sepenuhnya dari Database.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal hapus permanen: ' . $e->getMessage());
        }
    }

    public function printWorksheet(Request $request)
    {
        $user = Auth::user();
        $branchId = $user->isGlobal() ? (\App\Models\Branch::where('is_hq', true)->first()->id ?? null) : $user->branch_id;

        // TAMBAHAN: Terapkan Query Filter
        $query = Product::with('unit:unit_id,name')->where('is_active', true);

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }
        
        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }

        $products = $query->orderBy('product_name', 'asc')
            ->get(['product_id', 'product_code', 'product_name', 'unit_id']) 
            ->map(function ($product) use ($branchId) {
                $stockRecord = \App\Models\ProductStock::where('product_id', $product->product_id)
                                           ->where('branch_id', $branchId)
                                           ->first(['stock_quantity']);
                
                return [
                    'code' => $product->product_code,
                    'name' => $product->product_name,
                    'unit' => $product->unit->name ?? 'Pcs',
                    'system_qty' => $stockRecord ? (float) $stockRecord->stock_quantity : 0,
                ];
            });

        $categoryName = $request->filled('category_id') ? (\App\Models\Category::find($request->category_id)->name ?? 'Semua') : 'Semua';
        $brandName = $request->filled('brand_id') ? (\App\Models\Brand::find($request->brand_id)->name ?? 'Semua') : 'Semua';

        return Inertia::render('StockOpnames/PrintWorksheet', [
            'products' => $products,
            'printDate' => now()->format('d M Y, H:i'),
            'branchName' => \App\Models\Branch::find($branchId)->name ?? 'Kantor Pusat (HQ)',
            // Kirim kembali info filter apa yang sedang aktif untuk dicetak di header PDF
            'filterInfo' => [
                'category' => $categoryName,
                'brand' => $brandName
            ]
        ]);
    }
}
