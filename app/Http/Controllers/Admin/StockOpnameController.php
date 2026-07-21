<?php

namespace App\Http\Controllers\Admin;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use App\Http\Controllers\Controller;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Product;
use App\Models\ProductStock;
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
use Illuminate\Support\Facades\Gate;

class StockOpnameController extends Controller implements HasMiddleware
{
    use ValidatesAccountingPeriod;

    public static function middleware(): array
    {
        return [
            new Middleware('can:view-stock-opnames', only: ['index', 'show']),
            new Middleware('can:create-stock-opnames', only: ['create', 'store', 'edit', 'update']),
            new Middleware('can:approve-stock-opnames', only: ['approve', 'reject']),
            new Middleware('can:delete-stock-opnames', only: ['destroy', 'forceDestroy']),
        ];
    }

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

        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('opname_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('opname_date', '<=', $request->date_to);
        }

        $opnames = $query->latest('opname_date')->latest('opname_id')->paginate(15)->withQueryString();
        
        $categories = \App\Models\Category::orderBy('name')->get()->map(fn($item) => ['value' => $item->category_id, 'label' => $item->name]);
        $brands     = \App\Models\Brand::orderBy('name')->get()->map(fn($item) => ['value' => $item->brand_id, 'label' => $item->name]);
        $branches   = \App\Models\Branch::orderBy('name')->get()->map(fn($item) => ['value' => $item->id, 'label' => $item->name]);

        return Inertia::render('StockOpnames/Index', [
            'opnames' => $opnames,
            'filters' => $request->only('search', 'status', 'branch_id', 'date_from', 'date_to'),
            'categories' => $categories,
            'brands' => $brands,
            'branches' => $branches,
            'canApprove' => Auth::user()->can('approve-stock-opnames'),
        ]);
    }

    public function create(): Response
    {
        $categories = \App\Models\Category::orderBy('name')->get()->map(fn($item) => ['value' => $item->category_id, 'label' => $item->name]);
        $brands     = \App\Models\Brand::orderBy('name')->get()->map(fn($item) => ['value' => $item->brand_id, 'label' => $item->name]);

        return Inertia::render('StockOpnames/Create', [
            'categories' => $categories,
            'brands' => $brands
        ]);
    }

    public function store(Request $request): RedirectResponse
    {   
        $validated = $request->validate([
            'opname_date' => 'required|date',
            'notes' => 'nullable|string',
            'category_id' => 'nullable|exists:categories,category_id',
            'brand_id' => 'nullable|exists:brands,brand_id',
        ]);
        
        $validated['opname_date'] = \Carbon\Carbon::parse($validated['opname_date'])->format('Y-m-d H:i:s');
        
        if ($this->isDateClosed($validated['opname_date'])) {
            return back()->with('error', 'Gagal: Tanggal Opname masuk periode tutup buku.');
        }

        DB::beginTransaction();
        try {
            $user = Auth::user();
            $branchId = $user->isGlobal() ? (\App\Models\Branch::where('is_hq', true)->first()->id ?? null) : $user->branch_id;

            $opname = StockOpname::create([
                'branch_id' => $branchId,
                'opname_number' => StockOpname::generateNumber($validated['opname_date']),
                'opname_date' => $validated['opname_date'],
                'notes' => $validated['notes'],
                'user_id' => $user->user_id,
                'status' => 'draft', 
                'total_adjustment_value' => 0
            ]);

            $query = Product::where('is_active', true);
            if (!empty($validated['category_id'])) {
                $query->where('category_id', $validated['category_id']);
            }
            if (!empty($validated['brand_id'])) {
                $query->where('brand_id', $validated['brand_id']);
            }

            $products = $query->get();
            $itemsToInsert = [];

            foreach ($products as $product) {
                $stockRecord = ProductStock::firstOrCreate(
                    ['product_id' => $product->product_id, 'branch_id' => $branchId],
                    ['stock_quantity' => 0, 'purchase_price' => 0, 'selling_price' => 0, 'average_cost' => 0]
                );

                $systemQty = $stockRecord->stock_quantity;
                $cost = $stockRecord->average_cost;
                if ($cost <= 0) {
                    $cost = $product->purchase_price ?? 0;
                }

                $itemsToInsert[] = [
                    'opname_id' => $opname->opname_id,
                    'product_id' => $product->product_id,
                    'system_qty' => $systemQty,
                    'physical_qty' => $systemQty, 
                    'difference' => 0,
                    'cost_per_unit' => $cost,
                    'adjustment_value' => 0,
                    'created_at' => now(), 
                    'updated_at' => now()
                ];
            }

            if (!empty($itemsToInsert)) {
                foreach(array_chunk($itemsToInsert, 500) as $chunk) {
                    StockOpnameItem::insert($chunk);
                }
            }

            DB::commit();
            return redirect()->route('admin.stock-opnames.edit', $opname->opname_id)->with('success', 'Draft Opname berhasil dibuat. Silakan input hasil hitung fisik.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal buat draft Stock Opname: ' . $e->getMessage());
            return back()->with('error', 'Gagal membuat draft: ' . $e->getMessage());
        }
    }

    public function edit(StockOpname $stockOpname)
    {
        if ($stockOpname->status !== 'draft') {
            return redirect()->route('admin.stock-opnames.show', $stockOpname->opname_id)->with('error', 'Stock Opname ini sudah diajukan/selesai/dibatalkan.');
        }

        $stockOpname->load(['items.product.unit', 'branch']);
        
        return Inertia::render('StockOpnames/Edit', [
            'stockOpname' => $stockOpname,
            'canApprove' => Auth::user()->can('approve-stock-opnames')
        ]);
    }

    public function update(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        if ($stockOpname->status !== 'draft') {
            return back()->with('error', 'Opname ini tidak bisa diubah karena bukan draft.');
        }

        $validated = $request->validate([
            'action' => 'required|in:save_draft,submit_approval,complete',
            'items' => 'required|array',
            'items.*.opname_item_id' => 'required|exists:stock_opname_items,opname_item_id',
            'items.*.physical_qty' => 'required|numeric|min:0',
        ]);

        if ($validated['action'] === 'complete') {
            if (!Auth::user()->can('approve-stock-opnames')) {
                return back()->with('error', 'Anda tidak memiliki hak akses untuk langsung memposting Opname ini.');
            }
            if ($this->isDateClosed($stockOpname->opname_date)) {
                return back()->with('error', 'Gagal: Tanggal Opname masuk periode tutup buku.');
            }
            $inventoryAccountId = $this->accountingSettings->getInventoryId();
            $adjustmentAccountId = $this->accountingSettings->getInventoryAdjustmentId(); 

            if (!$inventoryAccountId || !$adjustmentAccountId) {
                return back()->with('error', 'Gagal: Akun Persediaan atau Akun Penyesuaian Stok belum diatur di Pengaturan.');
            }
        }

        DB::beginTransaction();
        try {
            $totalAdjustmentValue = 0;
            $inputItems = collect($validated['items'])->keyBy('opname_item_id');

            foreach ($stockOpname->items as $item) {
                if ($inputItems->has($item->opname_item_id)) {
                    $input = $inputItems->get($item->opname_item_id);
                    $physicalQty = (float) $input['physical_qty'];
                    
                    $difference = $physicalQty - $item->system_qty;
                    $adjustmentValue = $difference * $item->cost_per_unit;

                    $item->physical_qty = $physicalQty;
                    $item->difference = $difference;
                    $item->adjustment_value = $adjustmentValue;
                    $item->save();

                    $totalAdjustmentValue += $adjustmentValue;

                    if ($validated['action'] === 'complete') {
                        if (abs($difference) > 0.0001) {
                            $stockRecord = ProductStock::where('product_id', $item->product_id)
                                ->where('branch_id', $stockOpname->branch_id)
                                ->first();
                            if ($stockRecord) {
                                $stockRecord->stock_quantity = $physicalQty; 
                                $stockRecord->save();

                                // [NEW] Record stock movement
                                \App\Services\InventoryService::recordMovement(
                                    $item->product_id,
                                    $stockOpname->branch_id,
                                    'stock_opname',
                                    $stockOpname->opname_id,
                                    $stockOpname->opname_number,
                                    'Penyesuaian Stok',
                                    $difference > 0 ? $difference : 0,
                                    $difference < 0 ? abs($difference) : 0,
                                    0, // opname typically adjusts quantity without specific unit cost tracking on the movement itself for now
                                    Auth::id(),
                                    $stockOpname->opname_date
                                );
                            }
                        }
                    }
                }
            }

            if ($validated['action'] === 'submit_approval') {
                $stockOpname->update([
                    'status' => 'pending_approval',
                    'total_adjustment_value' => $totalAdjustmentValue
                ]);
                DB::commit();
                return redirect()->route('admin.stock-opnames.index')->with('success', 'Hasil hitung fisik berhasil diajukan untuk Approval Manajer.');
            }

            if ($validated['action'] === 'complete') {
                $stockOpname->update([
                    'status' => 'completed',
                    'total_adjustment_value' => $totalAdjustmentValue
                ]);

                if (abs($totalAdjustmentValue) > 0.01) {
                    $journalGroupId = "SO-" . $stockOpname->opname_number;
                    $description = "Penyesuaian Stok Opname #" . $stockOpname->opname_number;
                    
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
                        $stockOpname->opname_date,
                        $description,
                        $debitEntries,
                        $creditEntries,
                        $stockOpname,
                        Auth::id()
                    );
                }
                DB::commit();
                return redirect()->route('admin.stock-opnames.index')->with('success', 'Stock Opname berhasil diposting. Stok dan Jurnal telah di-update.');
            }

            $stockOpname->update(['total_adjustment_value' => $totalAdjustmentValue]);
            DB::commit();
            return back()->with('success', 'Progress Opname berhasil disimpan.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal update Stock Opname: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    public function approve(StockOpname $stockOpname): RedirectResponse
    {
        if (!in_array($stockOpname->status, ['draft', 'pending_approval'])) {
            return back()->with('error', 'Stock Opname ini tidak dapat disetujui karena status bukan Pending/Draft.');
        }

        if ($this->isDateClosed($stockOpname->opname_date)) {
            return back()->with('error', 'Gagal: Tanggal Opname masuk periode tutup buku.');
        }

        $inventoryAccountId = $this->accountingSettings->getInventoryId();
        $adjustmentAccountId = $this->accountingSettings->getInventoryAdjustmentId(); 

        if (!$inventoryAccountId || !$adjustmentAccountId) {
            return back()->with('error', 'Gagal: Akun Persediaan atau Akun Penyesuaian Stok belum diatur di Pengaturan.');
        }

        DB::beginTransaction();
        try {
            $totalAdjustmentValue = 0;

            foreach ($stockOpname->items as $item) {
                $difference = $item->physical_qty - $item->system_qty;
                $adjustmentValue = $difference * $item->cost_per_unit;

                $item->difference = $difference;
                $item->adjustment_value = $adjustmentValue;
                $item->save();

                $totalAdjustmentValue += $adjustmentValue;

                if (abs($difference) > 0.0001) {
                    $stockRecord = ProductStock::where('product_id', $item->product_id)
                        ->where('branch_id', $stockOpname->branch_id)
                        ->first();
                    if ($stockRecord) {
                        $stockRecord->stock_quantity = $item->physical_qty; 
                        $stockRecord->save();

                        // [NEW] Record stock movement
                        \App\Services\InventoryService::recordMovement(
                            $item->product_id,
                            $stockOpname->branch_id,
                            'stock_opname',
                            $stockOpname->opname_id,
                            $stockOpname->opname_number,
                            'Penyesuaian Stok',
                            $difference > 0 ? $difference : 0,
                            $difference < 0 ? abs($difference) : 0,
                            0,
                            Auth::id(),
                            $stockOpname->opname_date
                        );
                    }
                }
            }

            $stockOpname->update([
                'status' => 'completed',
                'total_adjustment_value' => $totalAdjustmentValue
            ]);

            if (abs($totalAdjustmentValue) > 0.01) {
                $journalGroupId = "SO-" . $stockOpname->opname_number;
                $description = "Penyesuaian Stok Opname #" . $stockOpname->opname_number;
                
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
                    $stockOpname->opname_date,
                    $description,
                    $debitEntries,
                    $creditEntries,
                    $stockOpname,
                    Auth::id()
                );
            }

            DB::commit();
            return redirect()->route('admin.stock-opnames.index')->with('success', 'Stock Opname berhasil disetujui & diposting. Stok fisik dan Jurnal Akuntansi telah diperbarui.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal approve Stock Opname: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyetujui: ' . $e->getMessage());
        }
    }

    public function reject(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        if ($stockOpname->status !== 'pending_approval') {
            return back()->with('error', 'Hanya pengajuan Opname berstatus Pending Approval yang dapat ditolak.');
        }

        $validated = $request->validate([
            'reject_reason' => 'required|string|max:1000'
        ]);

        DB::beginTransaction();
        try {
            $notes = $stockOpname->notes ? ($stockOpname->notes . "\n\n[CATATAN PENOLAKAN]: " . $validated['reject_reason']) : ("[CATATAN PENOLAKAN]: " . $validated['reject_reason']);
            
            $stockOpname->update([
                'status' => 'draft',
                'notes' => $notes
            ]);

            DB::commit();
            return redirect()->route('admin.stock-opnames.index')->with('success', 'Pengajuan Stock Opname ditolak dan dikembalikan ke status Draft untuk perbaikan.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menolak Stock Opname: ' . $e->getMessage());
            return back()->with('error', 'Gagal menolak: ' . $e->getMessage());
        }
    }

    public function show(StockOpname $stockOpname): Response
    {
        $stockOpname->load(['items.product.unit', 'user', 'branch']);
        return Inertia::render('StockOpnames/Show', [
            'stockOpname' => $stockOpname,
            'canApprove' => Auth::user()->can('approve-stock-opnames')
        ]);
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
            'filterInfo' => [
                'category' => $categoryName,
                'brand' => $brandName
            ]
        ]);
    }
}
