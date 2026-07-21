<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\Branch;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;
use Inertia\Response;

class StockTransferController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-stock-transfers', only: ['index', 'show']),
            new Middleware('can:create-stock-transfers', only: ['create', 'store']),
            new Middleware('can:edit-stock-transfers', only: ['edit', 'update']),
            new Middleware('can:delete-stock-transfers', only: ['destroy']),
            new Middleware('can:process-stock-transfers', only: ['cancel']),
            new Middleware('can:process-stock-transfers', only: ['receive']),
            new Middleware('stock.freeze', only: ['store', 'edit', 'update', 'destroy', 'cancel', 'receive']),
        ];
    }

    public function __construct()
    { 
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $query = StockTransfer::with(['originBranch', 'destinationBranch', 'creator']);

        if (!$user->isGlobal()) {
            $query->where(function($q) use ($user) {
                $q->where('origin_branch_id', $user->branch_id)
                  ->orWhere('destination_branch_id', $user->branch_id);
            });
        }

        if ($request->filled('search')) {
            $query->where('transfer_number', 'like', '%' . $request->search . '%');
        }
        
        $tab = $request->input('tab', 'all');
        match ($tab) {
            'draft' => $query->where('status', 'draft'),
            'in_transit' => $query->where('status', 'in_transit'),
            'completed' => $query->where('status', 'completed'),
            'cancelled' => $query->where('status', 'cancelled'),
            default => null,
        };

        if ($request->filled('origin_branch_id')) {
            $origin = $request->origin_branch_id === 'hq' ? null : $request->origin_branch_id;
            $query->where('origin_branch_id', $origin);
        }

        if ($request->filled('destination_branch_id')) {
            $dest = $request->destination_branch_id === 'hq' ? null : $request->destination_branch_id;
            $query->where('destination_branch_id', $dest);
        }

        $transfers = $query->latest('transfer_date')->latest('transfer_id')->paginate(15)->appends($request->query());
        
        $branches = Branch::orderBy('name')->get()->map(function($b) {
            return [
                'id' => $b->is_hq ? 'hq' : $b->id,
                'name' => $b->name . ($b->is_hq ? ' (HQ)' : '')
            ];
        });

        return Inertia::render('StockTransfers/Index', [
            'transfers' => $transfers,
            'branches' => $branches,
            'filters' => $request->only(['search', 'tab', 'origin_branch_id', 'destination_branch_id'])
        ]);
    }

    public function create(Request $request): Response
    {
        $user = Auth::user();
        
        // Pisahkan HQ dan cabang biasa agar tidak double di frontend
        $hqBranch = Branch::where('is_hq', true)->first();
        $branches = Branch::where('is_hq', false)->orderBy('name')->get();
        
        $branchId = $user->isGlobal() 
            ? ($request->input('branch_id') === 'hq' ? null : ($request->input('branch_id') ?: null)) 
            : $user->branch_id;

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
                ];
            });

        return Inertia::render('StockTransfers/Create', [
            'branches' => $branches,
            'hqBranch' => $hqBranch ? ['id' => null, 'name' => $hqBranch->name . ' (Gudang Utama HQ)'] : ['id' => null, 'name' => 'Kantor Pusat (Gudang Utama HQ)'],
            'products' => $products,
            'isGlobalUser' => $user->isGlobal(),
            'userBranchId' => $user->branch_id
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();

        $validated = $request->validate([
            'transfer_date' => 'required|date',
            'origin_branch_id' => 'nullable|exists:branches,id', // null = HQ
            'destination_branch_id' => 'nullable|exists:branches,id|different:origin_branch_id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.quantity' => 'required|numeric|min:0.01',
        ], [
            'destination_branch_id.different' => 'Cabang tujuan tidak boleh sama dengan cabang asal.'
        ]);

        if (!$user->isGlobal()) {
            $validated['origin_branch_id'] = $user->branch_id;
        }

        $getEffectiveBranchId = function($bId) {
            if (!$bId) {
                $hq = Branch::where('is_hq', true)->first();
                return $hq ? $hq->id : null;
            }
            $b = Branch::find($bId);
            return $b ? ($b->inventory_source_branch_id ?? $b->id) : $bId;
        };

        if ($getEffectiveBranchId($validated['origin_branch_id']) === $getEffectiveBranchId($validated['destination_branch_id'])) {
            return back()->with('error', 'Gudang asal dan gudang tujuan menggunakan sumber stok induk yang sama. Mutasi stok tidak diperlukan karena kedua lokasi berbagi kumpulan stok terintegrasi yang sama.')->withInput();
        }

        DB::beginTransaction();
        try {
            $transfer = StockTransfer::create([
                'transfer_number' => StockTransfer::generateNumber($validated['transfer_date']),
                'origin_branch_id' => $validated['origin_branch_id'],
                'destination_branch_id' => $validated['destination_branch_id'],
                'created_by' => $user->user_id,
                'transfer_date' => $validated['transfer_date'],
                'status' => 'draft',
                'notes' => $validated['notes']
            ]);

            $itemsToInsert = [];
            foreach ($validated['items'] as $item) {
                // Ambil snapshot harga (HPP) dari Gudang Asal
                $stockRecord = getStockRecord($item['product_id'], false, $transfer->origin_branch_id);
                $cost = $stockRecord ? $stockRecord->average_cost : 0;

                $itemsToInsert[] = [
                    'transfer_id' => $transfer->transfer_id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'cost_per_unit' => $cost,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            StockTransferItem::insert($itemsToInsert);

            DB::commit();
            return redirect()->route('admin.stock-transfers.show', $transfer->transfer_id)->with('success', 'Draft Mutasi Stok berhasil dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat mutasi: ' . $e->getMessage())->withInput();
        }
    }

    public function edit($id): Response
    {
        $transfer = StockTransfer::with('items')->findOrFail($id);

        if ($transfer->status !== 'draft') {
            abort(403, 'Hanya dokumen Draf yang dapat diubah.');
        }

        $user = Auth::user();
        
        $hqBranch = Branch::where('is_hq', true)->first();
        $branches = Branch::where('is_hq', false)->orderBy('name')->get();
        
        $branchId = $user->isGlobal() ? $transfer->origin_branch_id : $user->branch_id;

        // Validasi: Hanya cabang asal atau Admin Global yang boleh mengedit
        if (!$user->isGlobal() && $transfer->origin_branch_id !== $branchId) {
            abort(403, 'Anda tidak memiliki akses untuk mengubah dokumen ini. Dokumen hanya bisa diubah oleh Gudang Asal.');
        }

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
                ];
            });

        return Inertia::render('StockTransfers/Edit', [
            'transfer' => $transfer,
            'branches' => $branches,
            'hqBranch' => $hqBranch ? ['id' => null, 'name' => $hqBranch->name . ' (Gudang Utama HQ)'] : ['id' => null, 'name' => 'Kantor Pusat (Gudang Utama HQ)'],
            'products' => $products,
            'isGlobalUser' => $user->isGlobal(),
            'userBranchId' => $user->branch_id
        ]);
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $transfer = StockTransfer::findOrFail($id);

        if ($transfer->status !== 'draft') {
            return back()->with('error', 'Hanya dokumen Draf yang dapat diubah.');
        }

        $user = Auth::user();
        $branchId = $user->isGlobal() ? null : $user->branch_id;

        // Validasi: Hanya cabang asal atau Admin Global yang boleh mengedit
        if (!$user->isGlobal() && $transfer->origin_branch_id !== $branchId) {
            return back()->with('error', 'Anda tidak memiliki akses untuk mengubah dokumen ini. Dokumen hanya bisa diubah oleh Gudang Asal.');
        }

        $validated = $request->validate([
            'transfer_date' => 'required|date',
            'origin_branch_id' => 'nullable|exists:branches,id',
            'destination_branch_id' => 'nullable|exists:branches,id|different:origin_branch_id',
            'notes' => 'nullable|string',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,product_id',
            'items.*.quantity' => 'required|numeric|min:0.01',
        ], [
            'destination_branch_id.different' => 'Cabang tujuan tidak boleh sama dengan cabang asal.'
        ]);

        if (!$user->isGlobal()) {
            $validated['origin_branch_id'] = $user->branch_id;
        }

        $getEffectiveBranchId = function($bId) {
            if (!$bId) {
                $hq = Branch::where('is_hq', true)->first();
                return $hq ? $hq->id : null;
            }
            $b = Branch::find($bId);
            return $b ? ($b->inventory_source_branch_id ?? $b->id) : $bId;
        };

        if ($getEffectiveBranchId($validated['origin_branch_id']) === $getEffectiveBranchId($validated['destination_branch_id'])) {
            return back()->with('error', 'Gudang asal dan gudang tujuan menggunakan sumber stok induk yang sama. Mutasi stok tidak diperlukan karena kedua lokasi berbagi kumpulan stok terintegrasi yang sama.')->withInput();
        }

        DB::beginTransaction();
        try {
            $newDate = \Carbon\Carbon::parse($validated['transfer_date']);
            $oldDate = \Carbon\Carbon::parse($transfer->transfer_date);
            
            $updateData = [
                'origin_branch_id' => $validated['origin_branch_id'],
                'destination_branch_id' => $validated['destination_branch_id'],
                'transfer_date' => $validated['transfer_date'],
                'notes' => $validated['notes']
            ];

            if ($newDate->format('Ym') !== $oldDate->format('Ym')) {
                $updateData['transfer_number'] = StockTransfer::generateNumber($validated['transfer_date']);
            }

            $transfer->update($updateData);

            // Hapus items lama
            $transfer->items()->delete();

            $itemsToInsert = [];
            foreach ($validated['items'] as $item) {
                $stockRecord = getStockRecord($item['product_id'], false, $transfer->origin_branch_id);
                $cost = $stockRecord ? $stockRecord->average_cost : 0;

                $itemsToInsert[] = [
                    'transfer_id' => $transfer->transfer_id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'cost_per_unit' => $cost,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }

            StockTransferItem::insert($itemsToInsert);

            DB::commit();
            return redirect()->route('admin.stock-transfers.show', $transfer->transfer_id)->with('success', 'Draft Mutasi Stok berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui mutasi: ' . $e->getMessage())->withInput();
        }
    }

    public function show($id): Response
    {
        $transfer = StockTransfer::findOrFail($id);
        
        $transfer->load([
            'originBranch', 
            'destinationBranch', 
            'creator', 
            'receiver', 
            'items.product.unit',
            'activities.user'
        ]);
        
        if ($transfer->status === 'cancelled') {
            // Relasi cancellationLog aslinya menggunakan trait HasDocumentNumbering
            $transfer->load('cancellationLog.user');
        }

        return Inertia::render('StockTransfers/Show', [
            'transfer' => $transfer
        ]);
    }

    public function send($id): RedirectResponse
    {
        $transfer = StockTransfer::with('items')->findOrFail($id);

        if ($transfer->status !== 'draft') return back()->with('error', 'Mutasi sudah diproses.');

        $user = Auth::user();
        
        if (!$user->isGlobal() && $user->branch_id !== $transfer->origin_branch_id) {
            return back()->with('error', 'Anda tidak berhak mengirim stok dari gudang ini.');
        }

        DB::beginTransaction();
        try {
            foreach ($transfer->items as $item) {
                // Lock dan kurangi stok pengirim
                $originStock = getStockRecord($item->product_id, true, $transfer->origin_branch_id);
                
                if (!$originStock || $originStock->stock_quantity < $item->quantity) {
                    $product = Product::find($item->product_id);
                    throw new \Exception("Stok {$product->product_name} tidak mencukupi di gudang asal. (Tersedia: " . ($originStock ? $originStock->stock_quantity : 0) . ")");
                }

                $originStock->decrement('stock_quantity', $item->quantity);
                
                // Update snapshot HPP terkini saat barang benar-benar keluar
                $item->update(['cost_per_unit' => $originStock->average_cost]);

                // [NEW] Record stock movement (Keluar)
                \App\Services\InventoryService::recordMovement(
                    $item->product_id,
                    $transfer->origin_branch_id,
                    'stock_transfer',
                    $transfer->transfer_id,
                    $transfer->transfer_number,
                    'Transfer Keluar',
                    0,
                    $item->quantity,
                    $originStock->average_cost,
                    Auth::id(),
                    now()
                );
            }

            $transfer->update(['status' => 'in_transit']);

            DB::commit();
            return back()->with('success', 'Barang berhasil dikirim (Status: In Transit). Stok gudang asal telah dikurangi.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses pengiriman: ' . $e->getMessage());
        }
    }

    public function receive(Request $request, $id): RedirectResponse
    {
        $transfer = StockTransfer::with('items')->findOrFail($id);

        if ($transfer->status !== 'in_transit') return back()->with('error', 'Barang belum dikirim atau sudah diterima.');

        $user = Auth::user();
        
        if (!$user->isGlobal() && $user->branch_id !== $transfer->destination_branch_id) {
            return back()->with('error', 'Anda tidak berhak menerima stok untuk gudang ini.');
        }

        $validated = $request->validate([
            'items' => 'required|array',
            'items.*.item_id' => 'required|exists:stock_transfer_items,item_id',
            'items.*.received_quantity' => 'required|numeric|min:0',
            'items.*.rejected_quantity' => 'required|numeric|min:0',
            'items.*.reject_reason' => 'nullable|string|max:255',
        ]);

        DB::beginTransaction();
        try {
            $hasRejects = false;
            $hasReceives = false;
            $itemsMap = collect($validated['items'])->keyBy('item_id');

            foreach ($transfer->items as $item) {
                $inputItem = $itemsMap->get($item->item_id);
                if (!$inputItem) continue;

                $receivedQty = (float) $inputItem['received_quantity'];
                $rejectedQty = (float) $inputItem['rejected_quantity'];

                // Validasi total qty tidak melebihi yang dikirim
                if (($receivedQty + $rejectedQty) > $item->quantity) {
                    throw new \Exception("Total terima dan tolak untuk {$item->product->product_name} melebihi kuantitas yang dikirim.");
                }

                $item->received_quantity = $receivedQty;
                $item->rejected_quantity = $rejectedQty;
                $item->reject_reason = $inputItem['reject_reason'] ?? null;
                $item->save();

                if ($receivedQty > 0) $hasReceives = true;
                if ($rejectedQty > 0) $hasRejects = true;

                // Tambahkan stok HANYA untuk barang yang diterima
                if ($receivedQty > 0) {
                    $destStock = getStockRecord($item->product_id, true, $transfer->destination_branch_id);

                    $incomingQty = $receivedQty;
                    $incomingCost = $item->cost_per_unit; 

                    $oldStock = (float) $destStock->stock_quantity;
                    $oldCost = (float) $destStock->average_cost;

                    $totalNewStock = $oldStock + $incomingQty;
                    $newAvgCost = $oldCost;

                    if ($totalNewStock > 0) {
                        if ($oldStock < 0) {
                            $newAvgCost = $incomingCost;
                        } else {
                            $totalOldValue = $oldStock * $oldCost;
                            $totalNewValue = $incomingQty * $incomingCost;
                            $newAvgCost = ($totalOldValue + $totalNewValue) / $totalNewStock;
                        }
                    } else {
                        $newAvgCost = $incomingCost;
                    }

                    $destStock->stock_quantity = $totalNewStock;
                    $destStock->average_cost = round($newAvgCost, 4);
                    $destStock->save();

                    // [NEW] Record stock movement (Masuk)
                    \App\Services\InventoryService::recordMovement(
                        $item->product_id,
                        $transfer->destination_branch_id,
                        'stock_transfer',
                        $transfer->transfer_id,
                        $transfer->transfer_number,
                        'Transfer Masuk',
                        $receivedQty,
                        0,
                        $incomingCost,
                        Auth::id(),
                        now()
                    );
                }
            }

            $newStatus = 'completed';
            if ($hasRejects && !$hasReceives) {
                $newStatus = 'rejected';
            } elseif ($hasRejects && $hasReceives) {
                $newStatus = 'partially_received';
            }

            $transfer->update([
                'status' => $newStatus,
                'received_by' => Auth::id(),
                'received_date' => now(),
                'returns_processed' => $hasRejects ? false : true // Jika tidak ada retur, urusan selesai
            ]);

            DB::commit();
            return back()->with('success', 'Penerimaan berhasil diproses.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses penerimaan: ' . $e->getMessage());
        }
    }

    public function processReturn(Request $request, $id): RedirectResponse
    {
        $transfer = StockTransfer::with('items')->findOrFail($id);

        if (!in_array($transfer->status, ['partially_received', 'rejected']) || $transfer->returns_processed) {
            return back()->with('error', 'Status mutasi tidak memerlukan proses retur.');
        }

        $user = Auth::user();
        
        if (!$user->isGlobal() && $user->branch_id !== $transfer->origin_branch_id) {
            return back()->with('error', 'Anda tidak berhak memproses retur untuk gudang asal ini.');
        }

        $request->validate([
            'reject_notes' => 'nullable|string|max:1000'
        ]);

        DB::beginTransaction();
        try {
            foreach ($transfer->items as $item) {
                if ($item->rejected_quantity > 0) {
                    $originStock = getStockRecord($item->product_id, true, $transfer->origin_branch_id);
                    
                    if ($originStock) {
                        $incomingQty = $item->rejected_quantity;
                        $incomingCost = $item->cost_per_unit; // Kembalikan dengan harga saat keluar

                        $oldStock = (float) $originStock->stock_quantity;
                        $oldCost = (float) $originStock->average_cost;

                        $totalNewStock = $oldStock + $incomingQty;
                        $newAvgCost = $oldCost;

                        if ($totalNewStock > 0) {
                            if ($oldStock < 0) {
                                $newAvgCost = $incomingCost;
                            } else {
                                $totalOldValue = $oldStock * $oldCost;
                                $totalNewValue = $incomingQty * $incomingCost;
                                $newAvgCost = ($totalOldValue + $totalNewValue) / $totalNewStock;
                            }
                        } else {
                            $newAvgCost = $incomingCost;
                        }

                        $originStock->stock_quantity = $totalNewStock;
                        $originStock->average_cost = round($newAvgCost, 4);
                        $originStock->save();

                        // [NEW] Record stock movement (Masuk - Retur Transfer)
                        \App\Services\InventoryService::recordMovement(
                            $item->product_id,
                            $transfer->origin_branch_id,
                            'stock_transfer',
                            $transfer->transfer_id,
                            $transfer->transfer_number,
                            'Retur Transfer Ditolak',
                            $incomingQty,
                            0,
                            $incomingCost,
                            Auth::id(),
                            now()
                        );
                    }
                }
            }

            $transfer->update([
                'returns_processed' => true,
                'reject_notes' => $request->input('reject_notes') ?: $transfer->reject_notes
            ]);

            DB::commit();
            return back()->with('success', 'Barang retur berhasil dimasukkan kembali ke Gudang Asal dengan penyesuaian HPP.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses retur: ' . $e->getMessage());
        }
    }

    public function createReplacement($id): RedirectResponse
    {
        $oldTransfer = StockTransfer::with('items.product')->findOrFail($id);

        if (!in_array($oldTransfer->status, ['partially_received', 'rejected'])) {
            return back()->with('error', 'Hanya mutasi berstatus Ditolak atau Sebagian Diterima yang dapat dibuatkan mutasi pengganti.');
        }

        $user = Auth::user();

        DB::beginTransaction();
        try {
            $newTransfer = StockTransfer::create([
                'transfer_number' => StockTransfer::generateNumber(now()),
                'origin_branch_id' => $oldTransfer->origin_branch_id,
                'destination_branch_id' => $oldTransfer->destination_branch_id,
                'created_by' => $user->user_id,
                'transfer_date' => now(),
                'status' => 'draft',
                'notes' => 'Mutasi pengganti untuk penolakan barang pada dokumen #' . $oldTransfer->transfer_number
            ]);

            $itemsToInsert = [];
            foreach ($oldTransfer->items as $item) {
                if ($item->rejected_quantity > 0) {
                    $stockRecord = getStockRecord($item->product_id, false, $newTransfer->origin_branch_id);
                    $cost = $stockRecord ? $stockRecord->average_cost : 0;

                    $itemsToInsert[] = [
                        'transfer_id' => $newTransfer->transfer_id,
                        'product_id' => $item->product_id,
                        'quantity' => $item->rejected_quantity,
                        'cost_per_unit' => $cost,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            if (empty($itemsToInsert)) {
                throw new \Exception("Tidak ada barang yang ditolak untuk dikirim ulang.");
            }

            StockTransferItem::insert($itemsToInsert);

            DB::commit();
            return redirect()->route('admin.stock-transfers.edit', $newTransfer->transfer_id)->with('success', 'Mutasi pengganti berhasil diinisiasi sebagai Draft.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat mutasi pengganti: ' . $e->getMessage());
        }
    }

    public function cancel(Request $request, $id): RedirectResponse
    {
        $transfer = StockTransfer::with('items')->findOrFail($id);

        if ($transfer->status === 'completed' || $transfer->status === 'cancelled') {
            return back()->with('error', 'Mutasi ini tidak bisa dibatalkan.');
        }

        $request->validate([
            'cancel_reason' => 'required|string|max:1000'
        ]);

        DB::beginTransaction();
        try {
            // Jika sudah di jalan (In Transit), kembalikan barang ke gudang asal beserta nilainya (HPP)
            if ($transfer->status === 'in_transit') {
                foreach ($transfer->items as $item) {
                    $originStock = getStockRecord($item->product_id, true, $transfer->origin_branch_id);
                    if ($originStock) {
                        $incomingQty = $item->quantity;
                        $incomingCost = $item->cost_per_unit; 

                        $oldStock = (float) $originStock->stock_quantity;
                        $oldCost = (float) $originStock->average_cost;

                        $totalNewStock = $oldStock + $incomingQty;
                        $newAvgCost = $oldCost;

                        if ($totalNewStock > 0) {
                            if ($oldStock < 0) {
                                $newAvgCost = $incomingCost;
                            } else {
                                $totalOldValue = $oldStock * $oldCost;
                                $totalNewValue = $incomingQty * $incomingCost;
                                $newAvgCost = ($totalOldValue + $totalNewValue) / $totalNewStock;
                            }
                        } else {
                            $newAvgCost = $incomingCost;
                        }

                        $originStock->stock_quantity = $totalNewStock;
                        $originStock->average_cost = round($newAvgCost, 4);
                        $originStock->save();

                        // [NEW] Record stock movement (Masuk - Batal Transfer)
                        \App\Services\InventoryService::recordMovement(
                            $item->product_id,
                            $transfer->origin_branch_id,
                            'stock_transfer',
                            $transfer->transfer_id,
                            $transfer->transfer_number,
                            'Pembatalan Transfer',
                            $incomingQty,
                            0,
                            $incomingCost,
                            Auth::id(),
                            now()
                        );
                    }
                }
            }

            StockTransfer::cancelDocument($transfer, 'transfer_number', $request->cancel_reason);
            $transfer->update(['status' => 'cancelled']);

            DB::commit();
            return back()->with('success', 'Mutasi berhasil dibatalkan (Void).');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan mutasi: ' . $e->getMessage());
        }
    }

    public function forceDestroy($id): RedirectResponse
    {
        $transfer = StockTransfer::findOrFail($id);

        if ($transfer->status !== 'cancelled') {
            return back()->with('error', 'Hanya mutasi yang sudah Dibatalkan yang bisa dihapus permanen.');
        }

        DB::beginTransaction();
        try {
            StockTransfer::forceDestroyDocument($transfer, 'transfer_number');
            $transfer->items()->delete();
            $transfer->delete();

            DB::commit();
            return redirect()->route('admin.stock-transfers.index')
                ->with('success', 'Data mutasi dihapus permanen dari Database.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal hapus permanen: ' . $e->getMessage());
        }
    }

    public function createReturn($id): RedirectResponse
    {
        $transfer = StockTransfer::with('items')->findOrFail($id);

        if (!in_array($transfer->status, ['completed', 'partially_received'])) {
            return back()->with('error', 'Hanya mutasi yang sudah Diterima yang bisa dibuat Mutasi Balik.');
        }

        DB::beginTransaction();
        try {
            $returnTransfer = StockTransfer::create([
                'transfer_number' => StockTransfer::generateNumber(now()),
                'origin_branch_id' => $transfer->destination_branch_id,
                'destination_branch_id' => $transfer->origin_branch_id,
                'status' => 'draft',
                'transfer_date' => now(),
                'created_by' => auth()->id(),
                'notes' => 'Mutasi Balik (Return) dari ' . $transfer->transfer_number,
            ]);

            foreach ($transfer->items as $item) {
                if ($item->received_quantity > 0) {
                    $returnTransfer->items()->create([
                        'product_id' => $item->product_id,
                        'quantity' => $item->received_quantity, // By default return everything received
                    ]);
                }
            }

            DB::commit();
            return redirect()->route('admin.stock-transfers.edit', $returnTransfer->transfer_id)
                ->with('success', 'Draft Mutasi Balik berhasil dibuat. Silakan sesuaikan jumlah barang yang ingin diretur lalu kirim.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat Mutasi Balik: ' . $e->getMessage());
        }
    }
}
