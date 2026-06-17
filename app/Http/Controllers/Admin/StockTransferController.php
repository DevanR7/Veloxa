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

class StockTransferController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-stock-transfers', only: ['index', 'show']),
            new Middleware('can:create-stock-transfers', only: ['create', 'store']),
            new Middleware('can:delete-stock-transfers', only: ['destroy']),
            new Middleware('can:process-stock-transfers', only: ['cancel']),
            new Middleware('can:process-stock-transfers', only: ['receive']),
        ];
    }

    public function __construct()
    { 
    }

    public function index(Request $request): View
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
        
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $transfers = $query->latest('transfer_date')->latest('transfer_id')->paginate(15)->appends($request->query());
        return view('admin.stock_transfers.index', compact('transfers'));
    }

    public function create(): View
    {
        $user = Auth::user();
        $branches = Branch::orderBy('name')->get();
        
        // FIX: MAPPING PRODUCT AGAR AMAN DIBACA ALPINE JS DI FRONTEND
        $branchId = $user->isGlobal() ? null : $user->branch_id;

        $products = Product::with('unit')
            ->where('is_active', true)
            ->orderBy('product_name')
            ->get()
            ->map(function ($product) use ($branchId) {
                // Ambil stok dari cabang user saat ini untuk preview di dropdown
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

        return view('admin.stock_transfers.create', compact('branches', 'products', 'user'));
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
                'transfer_number' => StockTransfer::generateNumber(),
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

    public function show($id): View
    {
        $transfer = StockTransfer::with(['originBranch', 'destinationBranch', 'creator', 'receiver', 'items.product.unit'])->findOrFail($id);
        return view('admin.stock_transfers.show', compact('transfer'));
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

    public function cancel($id): RedirectResponse
    {
        $transfer = StockTransfer::with('items')->findOrFail($id);

        if ($transfer->status === 'completed' || $transfer->status === 'cancelled') {
            return back()->with('error', 'Mutasi ini tidak bisa dibatalkan.');
        }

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

            $transfer->update(['status' => 'cancelled']);

            DB::commit();
            return back()->with('success', 'Mutasi berhasil dibatalkan.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan mutasi: ' . $e->getMessage());
        }
    }

    public function destroy($id): RedirectResponse
    {
        $transfer = StockTransfer::findOrFail($id);

        if (!in_array($transfer->status, ['draft', 'cancelled'])) {
            return back()->with('error', 'Hanya mutasi Draft atau Batal yang bisa dihapus.');
        }

        $transfer->delete(); 
        
        return redirect()->route('admin.stock-transfers.index')->with('success', 'Data mutasi berhasil dihapus.');
    }
}
