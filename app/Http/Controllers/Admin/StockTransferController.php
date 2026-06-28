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

        $transfers = $query->latest('transfer_date')->latest('transfer_id')->paginate(15)->appends($request->query());
        
        return Inertia::render('StockTransfers/Index', [
            'transfers' => $transfers,
            'filters' => $request->only(['search', 'tab'])
        ]);
    }

    public function create(): Response
    {
        $user = Auth::user();
        
        // Pisahkan HQ dan cabang biasa agar tidak double di frontend
        $hqBranch = Branch::where('is_hq', true)->first();
        $branches = Branch::where('is_hq', false)->orderBy('name')->get();
        
        $branchId = $user->isGlobal() ? null : $user->branch_id;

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
        
        $branchId = $user->isGlobal() ? null : $user->branch_id;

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
            }

            $transfer->update(['status' => 'in_transit']);

            DB::commit();
            return back()->with('success', 'Barang berhasil dikirim (Status: In Transit). Stok gudang asal telah dikurangi.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses pengiriman: ' . $e->getMessage());
        }
    }

    public function receive($id): RedirectResponse
    {
        $transfer = StockTransfer::with('items')->findOrFail($id);

        if ($transfer->status !== 'in_transit') return back()->with('error', 'Barang belum dikirim atau sudah diterima.');

        $user = Auth::user();
        
        if (!$user->isGlobal() && $user->branch_id !== $transfer->destination_branch_id) {
            return back()->with('error', 'Anda tidak berhak menerima stok untuk gudang ini.');
        }

        DB::beginTransaction();
        try {
            foreach ($transfer->items as $item) {
                $destStock = getStockRecord($item->product_id, true, $transfer->destination_branch_id);

                $incomingQty = $item->quantity;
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
            }

            $transfer->update([
                'status' => 'completed',
                'received_by' => Auth::id(),
                'received_date' => now()
            ]);

            DB::commit();
            return back()->with('success', 'Barang berhasil diterima. Stok dan HPP gudang Anda telah diperbarui.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses penerimaan: ' . $e->getMessage());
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
            // Jika sudah di jalan (In Transit), kembalikan barang ke gudang asal
            if ($transfer->status === 'in_transit') {
                foreach ($transfer->items as $item) {
                    $originStock = getStockRecord($item->product_id, true, $transfer->origin_branch_id);
                    if ($originStock) {
                        $originStock->increment('stock_quantity', $item->quantity);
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
}
