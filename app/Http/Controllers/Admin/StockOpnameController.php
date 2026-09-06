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
use App\Models\Setting;
use App\Exports\StockOpnameWorksheetExport;
use Maatwebsite\Excel\Facades\Excel;

class StockOpnameController extends Controller implements HasMiddleware
{
    use ValidatesAccountingPeriod;

    public static function middleware(): array
    {
        return [
            new Middleware('can:viewAny,App\Models\StockOpname', only: ['index', 'printWorksheet']),
            new Middleware('can:create,App\Models\StockOpname', only: ['create', 'store']),
            new Middleware('can:reorganize,App\Models\StockOpname', only: ['reorganizeNumbers']),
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
        $user = Auth::user();

        $baseQuery = StockOpname::query();
        if (!$user->isGlobal()) {
            $baseQuery->where('branch_id', $user->branch_id);
        }

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->where('status', 'draft')->count(),
            'pending_approval' => (clone $baseQuery)->where('status', 'pending_approval')->count(),
            'completed' => (clone $baseQuery)->where('status', 'completed')->count(),
            'cancelled' => (clone $baseQuery)->where('status', 'cancelled')->count(),
        ];

        $query = StockOpname::with('user', 'branch');

        if (!$user->isGlobal()) {
            $query->where('branch_id', $user->branch_id);
        }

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

        $opnames = $query->latest('opname_date')->latest('opname_id')->paginate(request('per_page', 15))->withQueryString();
        
        $categories = \App\Models\Category::orderBy('name')->get()->map(fn($item) => ['value' => $item->category_id, 'label' => $item->name]);
        $brands     = \App\Models\Brand::orderBy('name')->get()->map(fn($item) => ['value' => $item->brand_id, 'label' => $item->name]);
        $branches   = \App\Models\Branch::orderBy('name')->get()->map(fn($item) => ['value' => $item->id, 'label' => $item->name]);

        $printTemplates = app(\App\Services\PrintTemplateService::class)->getTemplatesForModule('stock_opname')
            ->map(fn($t) => [
                'value' => $t->id,
                'label' => $t->name . ($t->is_default ? ' (Default)' : ''),
                'is_default' => $t->is_default,
            ]);

        return Inertia::render('StockOpnames/Index', [
            'opnames' => $opnames,
            'counts' => $counts,
            'filters' => $request->only('search', 'status', 'branch_id', 'date_from', 'date_to'),
            'categories' => $categories,
            'brands' => $brands,
            'branches' => $branches,
            'printTemplates' => $printTemplates,
            'canApprove' => Auth::user()->can('approve-stock-opnames'),
        ]);
    }

    public function create(): Response
    {
        $categories = \App\Models\Category::orderBy('name')->get()->map(fn($item) => ['value' => $item->category_id, 'label' => $item->name]);
        $brands     = \App\Models\Brand::orderBy('name')->get()->map(fn($item) => ['value' => $item->brand_id, 'label' => $item->name]);
        $branches   = \App\Models\Branch::orderBy('name')->get()->map(fn($item) => ['value' => $item->id, 'label' => $item->name]);

        return Inertia::render('StockOpnames/Create', [
            'categories' => $categories,
            'brands' => $brands,
            'branches' => $branches,
            'defaultBranchId' => Auth::user()->isGlobal() ? (\App\Models\Branch::where('is_hq', true)->first()->id ?? null) : Auth::user()->branch_id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {   
        $validated = $request->validate([
            'opname_date' => 'required|date',
            'notes' => 'nullable|string',
            'category_id' => 'nullable|exists:categories,category_id',
            'brand_id' => 'nullable|exists:brands,brand_id',
            'branch_id' => 'nullable|exists:branches,id',
        ]);
        
        $validated['opname_date'] = \Carbon\Carbon::parse($validated['opname_date'])->format('Y-m-d H:i:s');
        
        if ($this->isDateClosed($validated['opname_date'])) {
            return back()->with('error', 'Gagal: Tanggal Opname masuk periode tutup buku.');
        }

        DB::beginTransaction();
        try {
            $user = Auth::user();
            $branchId = ($user->isGlobal() && !empty($validated['branch_id']))
                ? (int) $validated['branch_id']
                : ($user->branch_id ?: (\App\Models\Branch::where('is_hq', true)->first()->id ?? 1));

            $opname = StockOpname::create([
                'branch_id' => $branchId,
                'opname_number' => StockOpname::generateDraftNumber(),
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
        Gate::authorize('update', $stockOpname);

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
            'notes' => 'nullable|string',
            'items' => 'required|array',
            'items.*.opname_item_id' => 'required|exists:stock_opname_items,opname_item_id',
            'items.*.physical_qty' => 'required|numeric|min:0',
        ]);

        if ($validated['action'] === 'save_draft') {
            Gate::authorize('update', $stockOpname);
        } elseif ($validated['action'] === 'submit_approval') {
            Gate::authorize('submit', $stockOpname);
        } elseif ($validated['action'] === 'complete') {
            Gate::authorize('approve', $stockOpname);
        }

        if ($validated['action'] === 'complete') {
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
            // SOP Late Numbering: Terbitkan nomor resmi saat diajukan untuk approval atau diselesaikan
            if (in_array($validated['action'], ['submit_approval', 'complete']) && str_starts_with($stockOpname->opname_number, 'DRAFT-')) {
                $stockOpname->opname_number = StockOpname::generateNumber($stockOpname->opname_date, $stockOpname->branch_id);
                $stockOpname->save();
            }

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

                                // Record stock movement
                                \App\Services\InventoryService::recordMovement(
                                    $item->product_id,
                                    $stockOpname->branch_id,
                                    'stock_opname',
                                    $stockOpname->opname_id,
                                    $stockOpname->opname_number,
                                    'Penyesuaian Stok',
                                    $difference > 0 ? $difference : 0,
                                    $difference < 0 ? abs($difference) : 0,
                                    $stockRecord->average_cost ?? 0,
                                    Auth::id(),
                                    $stockOpname->opname_date
                                );
                            }
                        }
                    }
                }
            }

            $notes = array_key_exists('notes', $validated) ? $validated['notes'] : $stockOpname->notes;

            if ($validated['action'] === 'submit_approval') {
                $stockOpname->update([
                    'status' => 'pending_approval',
                    'notes' => $notes,
                    'total_adjustment_value' => $totalAdjustmentValue
                ]);
                DB::commit();
                return redirect()->route('admin.stock-opnames.show', $stockOpname->opname_id)->with('success', 'Hasil hitung fisik berhasil diajukan untuk Approval Manajer.');
            }

            if ($validated['action'] === 'complete') {
                $stockOpname->update([
                    'status' => 'completed',
                    'notes' => $notes,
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
                return redirect()->route('admin.stock-opnames.show', $stockOpname->opname_id)->with('success', 'Stock Opname berhasil diposting. Stok dan Jurnal telah di-update.');
            }

            $stockOpname->update([
                'notes' => $notes,
                'total_adjustment_value' => $totalAdjustmentValue
            ]);
            DB::commit();
            return redirect()->route('admin.stock-opnames.show', $stockOpname->opname_id)->with('success', 'Progress hitung fisik Opname berhasil disimpan.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal update Stock Opname: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyimpan: ' . $e->getMessage());
        }
    }

    public function requestApproval(StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('submit', $stockOpname);

        if ($stockOpname->status !== 'draft') {
            return back()->with('error', 'Hanya dokumen Draf yang dapat diajukan untuk Approval.');
        }

        DB::beginTransaction();
        try {
            $updateData = [
                'status' => 'pending_approval'
            ];

            // SOP Late Numbering: Generate nomor resmi saat diajukan untuk approval
            if (str_starts_with($stockOpname->opname_number, 'DRAFT-')) {
                $updateData['opname_number'] = StockOpname::generateNumber($stockOpname->opname_date, $stockOpname->branch_id);
            }

            $stockOpname->update($updateData);

            DB::commit();
            return redirect()->route('admin.stock-opnames.show', $stockOpname->opname_id)
                ->with('success', 'Hasil hitung fisik Stock Opname berhasil diajukan untuk Approval.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal mengajukan approval Stock Opname: ' . $e->getMessage());
            return back()->with('error', 'Gagal mengajukan approval: ' . $e->getMessage());
        }
    }

    public function approve(StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('approve', $stockOpname);

        if ($stockOpname->status !== 'pending_approval') {
            return back()->with('error', 'Stock Opname ini tidak dapat disetujui karena status bukan Pending Approval.');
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
            // Safety check jika nomor masih draf
            if (str_starts_with($stockOpname->opname_number, 'DRAFT-')) {
                $stockOpname->opname_number = StockOpname::generateNumber($stockOpname->opname_date, $stockOpname->branch_id);
                $stockOpname->save();
            }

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

                        // Record stock movement
                        \App\Services\InventoryService::recordMovement(
                            $item->product_id,
                            $stockOpname->branch_id,
                            'stock_opname',
                            $stockOpname->opname_id,
                            $stockOpname->opname_number,
                            'Penyesuaian Stok',
                            $difference > 0 ? $difference : 0,
                            $difference < 0 ? abs($difference) : 0,
                            $stockRecord->average_cost ?? 0,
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
            return redirect()->route('admin.stock-opnames.show', $stockOpname->opname_id)->with('success', 'Stock Opname berhasil disetujui & diposting. Stok fisik dan Jurnal Akuntansi telah diperbarui.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal approve Stock Opname: ' . $e->getMessage());
            return back()->with('error', 'Gagal menyetujui: ' . $e->getMessage());
        }
    }

    public function reject(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('reject', $stockOpname);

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
            return redirect()->route('admin.stock-opnames.show', $stockOpname->opname_id)->with('success', 'Pengajuan Stock Opname ditolak dan dikembalikan ke status Draft untuk perbaikan.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menolak Stock Opname: ' . $e->getMessage());
            return back()->with('error', 'Gagal menolak: ' . $e->getMessage());
        }
    }

    public function revertToDraft(StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('revert', $stockOpname);

        if ($stockOpname->status !== 'pending_approval') {
            return back()->with('error', 'Hanya dokumen yang sedang Menunggu Persetujuan yang dapat ditarik kembali ke Draf.');
        }

        DB::beginTransaction();
        try {
            $stockOpname->update([
                'status' => 'draft',
                'opname_number' => StockOpname::generateDraftNumber()
            ]);

            \App\Models\AuditLog::log(
                action: 'reverted',
                subjectType: StockOpname::class,
                subjectId: $stockOpname->opname_id,
                oldData: null,
                newData: ['status' => 'draft'],
                description: 'Menarik pengajuan stock opname kembali ke status Draf'
            );

            DB::commit();
            return redirect()->route('admin.stock-opnames.show', $stockOpname->opname_id)->with('success', 'Pengajuan Stock Opname berhasil ditarik kembali ke Draf.');
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal menarik stock opname ke draf: ' . $e->getMessage());
            return back()->with('error', 'Gagal menarik dokumen: ' . $e->getMessage());
        }
    }

    public function show(StockOpname $stockOpname): Response
    {
        Gate::authorize('view', $stockOpname);

        $stockOpname->load(['items.product.unit', 'user', 'branch', 'cancellationLog.user', 'activities.user']);
        return Inertia::render('StockOpnames/Show', [
            'stockOpname' => $stockOpname,
            'canApprove' => Auth::user()->can('approve-stock-opnames'),
            'canReject' => Auth::user()->can('reject-stock-opnames') || Auth::user()->can('approve-stock-opnames'),
            'canRevert' => Auth::user()->can('revert-stock-opnames') || Auth::user()->can('create-stock-opnames') || Auth::user()->can('approve-stock-opnames'),
            'canCancel' => Auth::user()->can('cancel-stock-opnames') || Auth::user()->can('delete-stock-opnames'),
            'canDelete' => Auth::user()->can('delete-stock-opnames'),
            'canEdit' => Auth::user()->can('edit-stock-opnames') || Auth::user()->can('create-stock-opnames'),
            'canSubmit' => Auth::user()->can('submit-stock-opnames') || Auth::user()->can('create-stock-opnames'),
        ]);
    }

    public function destroy(Request $request, StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('cancel', $stockOpname);

        if ($stockOpname->status === 'cancelled') {
            return back()->with('error', 'Stock Opname ini sudah dibatalkan.');
        }

        $request->validate([
            'cancel_reason' => 'required|string|max:1000'
        ]);

        $journalGroupId = "SO-" . $stockOpname->opname_number;
        
        if ($stockOpname->status === 'completed') {
            if ($error = $this->checkTransactionLock($stockOpname->opname_date, $journalGroupId)) {
                return back()->with('error', "Gagal Hapus: " . $error);
            }
        }

        DB::beginTransaction();
        try {
            if ($stockOpname->status === 'completed') {
                foreach ($stockOpname->items as $item) {
                    $stockRecord = ProductStock::where('product_id', $item->product_id)
                                               ->where('branch_id', $stockOpname->branch_id)
                                               ->first();
                    if ($stockRecord) {
                        $stockRecord->decrement('stock_quantity', $item->difference);

                        \App\Services\InventoryService::recordMovement(
                            $item->product_id,
                            $stockOpname->branch_id,
                            'stock_opname',
                            $stockOpname->opname_id,
                            $stockOpname->opname_number,
                            'Pembatalan Penyesuaian Stok',
                            $item->difference < 0 ? abs($item->difference) : 0,
                            $item->difference > 0 ? $item->difference : 0,
                            $stockRecord->average_cost ?? 0,
                            Auth::id(),
                            now()
                        );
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
            }

            StockOpname::cancelDocument($stockOpname, 'opname_number', $request->cancel_reason);
            $stockOpname->update(['status' => 'cancelled']);

            DB::commit();
            return redirect()->route('admin.stock-opnames.show', $stockOpname->opname_id)->with('success', 'Stock Opname berhasil dibatalkan (Void). Stok dikembalikan dan Jurnal direversal.');

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal hapus stock opname: ' . $e->getMessage());
            return back()->with('error', 'Gagal menghapus: ' . $e->getMessage());
        }
    }

    public function forceDestroy(StockOpname $stockOpname): RedirectResponse
    {
        Gate::authorize('delete', $stockOpname);

        if ($stockOpname->status !== 'cancelled' && $stockOpname->status !== 'draft') {
            return back()->with('error', 'Hanya Stock Opname Draf atau yang sudah Dibatalkan yang bisa dihapus permanen.');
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

    public function reorganizeNumbers(Request $request): RedirectResponse
    {
        Gate::authorize('reorganize', StockOpname::class);

        $user = Auth::user();
        if (!$user->can('reorganize-stock-opnames') && !$user->isGlobal()) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk mereorganisasi nomor Stock Opname.');
        }

        DB::beginTransaction();
        try {
            $query = StockOpname::query()
                ->where('status', '!=', 'cancelled')
                ->where('opname_number', 'NOT LIKE', 'DRAFT-%')
                ->where('opname_number', 'NOT LIKE', '%-VOID-%')
                ->where('opname_number', 'NOT LIKE', '%-CANC-%');

            if (!$user->isGlobal() && $user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            }

            $opnames = $query->orderBy('opname_date', 'asc')->orderBy('opname_id', 'asc')->get();

            if ($opnames->isEmpty()) {
                return back()->with('info', 'Tidak ada dokumen Stock Opname resmi yang perlu direorganisasi.');
            }

            // Step 1: Temporarily set numbers to unique temp placeholder to free up sequence
            foreach ($opnames as $so) {
                DB::table('stock_opnames')->where('opname_id', $so->opname_id)->update([
                    'opname_number' => 'TEMP-REORG-SOP-' . $so->opname_id
                ]);
            }

            // Step 2: Group by branch and year_month, then sequentially re-generate gapless numbers
            $grouped = $opnames->groupBy(function ($so) {
                $ym = \Carbon\Carbon::parse($so->opname_date)->format('Y-m');
                $branchId = $so->branch_id ?: 0;
                return "{$branchId}_{$ym}";
            });

            $prefix = strtoupper(\App\Models\Setting::getValue('prefix_sop', 'SOP'));
            $hqCode = strtoupper(\App\Models\Setting::getValue('hq_code_alias', 'HQ'));
            $branches = \App\Models\Branch::all()->keyBy('id');

            $updatedCount = 0;

            foreach ($grouped as $groupKey => $groupOpnames) {
                $seq = 1;
                $lastYm = '';
                $currentBranchId = null;

                foreach ($groupOpnames as $so) {
                    $d = \Carbon\Carbon::parse($so->opname_date);
                    $year = $d->format('Y');
                    $month = $d->format('m');
                    $lastYm = $d->format('Ym');
                    $currentBranchId = $so->branch_id;
                    
                    $branch = $so->branch_id ? ($branches->get($so->branch_id)) : null;
                    $branchCode = $branch ? strtoupper($branch->code) : $hqCode;
                    
                    $seqPadded = str_pad($seq, 4, '0', STR_PAD_LEFT);
                    $newNumber = "{$prefix}/{$branchCode}/{$year}/{$month}/{$seqPadded}";

                    $oldNumber = $so->opname_number; // original from memory

                    DB::table('stock_opnames')->where('opname_id', $so->opname_id)->update([
                        'opname_number' => $newNumber
                    ]);

                    // Sync related records (General Ledger & Stock Movements)
                    DB::table('general_ledgers')->where('journal_group_id', "SO-{$oldNumber}")->update([
                        'journal_group_id' => "SO-{$newNumber}",
                        'description' => DB::raw("REPLACE(description, '{$oldNumber}', '{$newNumber}')")
                    ]);

                    DB::table('stock_movements')
                        ->where('reference_type', 'stock_opname')
                        ->where('reference_id', $so->opname_id)
                        ->update(['reference_number' => $newNumber]);

                    if ($oldNumber !== $newNumber) {
                        \App\Models\AuditLog::log(
                            action: 'reorganized',
                            subjectType: StockOpname::class,
                            subjectId: $so->opname_id,
                            oldData: ['opname_number' => $oldNumber],
                            newData: ['opname_number' => $newNumber],
                            description: "Nomor Stock Opname direorganisasi dari $oldNumber menjadi $newNumber."
                        );
                        $updatedCount++;
                    }

                    $seq++;
                }

                // Update invoice_counters
                if ($lastYm) {
                    $counterQuery = DB::table('invoice_counters')
                        ->where('ym', $lastYm)
                        ->where('counter_group', 'stock_opnames');
                    if ($currentBranchId) {
                        $counterQuery->where('branch_id', $currentBranchId);
                    }
                    $counterQuery->update(['last_sequence' => $seq - 1]);
                }
            }

            DB::commit();
            return back()->with('success', "Penomoran urut Stock Opname (Gap Reorganizer) berhasil diproses untuk {$opnames->count()} dokumen.");
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Gagal reorganisasi stock opname: ' . $e->getMessage());
            return back()->with('error', 'Terjadi kesalahan saat mereorganisasi nomor: ' . $e->getMessage());
        }
    }

    public function printWorksheet(Request $request)
    {
        $this->authorize('viewAny', StockOpname::class);

        @ini_set('memory_limit', '512M');
        @set_time_limit(300);

        $user = Auth::user();
        $branchId = $request->filled('branch_id') 
            ? (int) $request->branch_id 
            : ($user->branch_id ?: (\App\Models\Branch::where('is_hq', true)->first()->id ?? 1));

        $categoryName = 'Semua';
        $brandName = 'Semua';
        $batchInfo = null;

        if ($request->filled('opname_id')) {
            $opname = StockOpname::with(['items.product.unit', 'branch'])->find($request->opname_id);
            if ($opname) {
                $branchId = $opname->branch_id;
                $products = $opname->items->map(function ($item) {
                    return [
                        'code' => $item->product->product_code ?? '-',
                        'name' => $item->product->product_name ?? '-',
                        'unit' => $item->product->unit->name ?? 'Pcs',
                        'system_qty' => (float) $item->system_qty,
                    ];
                });
            }
        }

        if (!isset($products)) {
            $query = Product::query()
                ->leftJoin('product_stocks', function ($join) use ($branchId) {
                    $join->on('products.product_id', '=', 'product_stocks.product_id')
                         ->where('product_stocks.branch_id', '=', $branchId);
                })
                ->leftJoin('units', 'products.unit_id', '=', 'units.unit_id')
                ->where('products.is_active', true);

            if ($request->filled('category_id')) {
                $query->where('products.category_id', $request->category_id);
                $categoryName = \App\Models\Category::find($request->category_id)->name ?? 'Semua';
            }
            
            if ($request->filled('brand_id')) {
                $query->where('products.brand_id', $request->brand_id);
                $brandName = \App\Models\Brand::find($request->brand_id)->name ?? 'Semua';
            }

            // Batch / pagination support for massive catalogs (shared-hosting friendly)
            if ($request->filled('limit') && (int) $request->limit > 0) {
                $limit = (int) $request->limit;
                $offset = (int) $request->get('offset', 0);
                $query->skip($offset)->take($limit);
                $batchInfo = 'Item ' . ($offset + 1) . ' s/d ' . ($offset + $limit);
            }

            $products = $query->groupBy('products.product_id', 'products.product_code', 'products.product_name', 'units.name')
                ->orderBy('products.product_name', 'asc')
                ->select([
                    'products.product_id',
                    'products.product_code as code',
                    'products.product_name as name',
                    'units.name as unit',
                    DB::raw('COALESCE(MAX(product_stocks.stock_quantity), 0) as system_qty')
                ])
                ->get();
        }

        $branch = \App\Models\Branch::find($branchId);
        $branchName = $branch ? $branch->name : 'Kantor Pusat (HQ)';

        if ($request->get('action') === 'XLSX' || $request->get('format') === 'excel' || $request->get('format') === 'xlsx') {
            $settings = Setting::getAllSettings();
            $companyName = $settings['company_name'] ?? '';
            $filename = 'Lembar_Kerja_Opname_' . preg_replace('/[^A-Za-z0-9_-]/', '_', $branchName) . '_' . date('Ymd_His') . '.xlsx';

            return Excel::download(
                new StockOpnameWorksheetExport(
                    $products,
                    $branchName,
                    [
                        'category' => $categoryName,
                        'brand' => $brandName,
                        'batch_info' => $batchInfo
                    ],
                    $companyName
                ),
                $filename
            );
        }

        $pdfService = app(\App\Services\ReportPdfService::class);
        return $pdfService->generateStockOpnameWorksheetPdf(
            $products,
            $branchName,
            [
                'category' => $categoryName,
                'brand' => $brandName,
                'batch_info' => $batchInfo
            ],
            $request->get('action', 'I'),
            $request->get('template_id')
        );
    }
}
