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
            new Middleware('can:viewAny,App\Models\StockTransfer', only: ['index']),
            new Middleware('can:create,App\Models\StockTransfer', only: ['create', 'store', 'createReplacement', 'createReturn']),
            new Middleware('can:reorganize,App\Models\StockTransfer', only: ['reorganizeNumbers']),
            new Middleware('stock.freeze', only: ['store', 'edit', 'update', 'destroy', 'cancel', 'receive', 'send']),
        ];
    }

    public function __construct()
    { 
    }

    public function index(Request $request): Response
    {
        $user = Auth::user();

        $baseQuery = StockTransfer::query();
        if (!$user->isGlobal()) {
            $baseQuery->where(function($q) use ($user) {
                $q->where('origin_branch_id', $user->branch_id)
                  ->orWhere('destination_branch_id', $user->branch_id);
            });
        }

        $counts = [
            'all' => (clone $baseQuery)->count(),
            'draft' => (clone $baseQuery)->where('status', 'draft')->count(),
            'pending_approval' => (clone $baseQuery)->where('status', 'pending_approval')->count(),
            'approved' => (clone $baseQuery)->where('status', 'approved')->count(),
            'in_transit' => (clone $baseQuery)->where('status', 'in_transit')->count(),
            'completed' => (clone $baseQuery)->where('status', 'completed')->count(),
            'partially_received' => (clone $baseQuery)->where('status', 'partially_received')->count(),
            'cancelled' => (clone $baseQuery)->where('status', 'cancelled')->count(),
        ];

        $query = StockTransfer::with(['originBranch', 'destinationBranch', 'creator', 'approver']);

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
            'pending_approval' => $query->where('status', 'pending_approval'),
            'approved' => $query->where('status', 'approved'),
            'in_transit' => $query->where('status', 'in_transit'),
            'completed' => $query->where('status', 'completed'),
            'partially_received' => $query->where('status', 'partially_received'),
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

        $transfers = $query->latest('transfer_date')->latest('transfer_id')->paginate(request('per_page', 15))->appends($request->query());
        
        $branches = Branch::orderBy('name')->get()->map(function($b) {
            return [
                'id' => $b->is_hq ? 'hq' : $b->id,
                'name' => $b->name . ($b->is_hq ? ' (HQ)' : '')
            ];
        });

        return Inertia::render('StockTransfers/Index', [
            'transfers' => $transfers,
            'counts' => $counts,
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
                'transfer_number' => StockTransfer::generateDraftNumber(),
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
        $this->authorize('update', $transfer);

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
        $this->authorize('update', $transfer);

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
        $this->authorize('view', $transfer);
        
        $transfer->load([
            'originBranch', 
            'destinationBranch', 
            'creator', 
            'approver',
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

    public function submitForApproval($id): RedirectResponse
    {
        $transfer = StockTransfer::with('items')->findOrFail($id);
        $this->authorize('submit', $transfer);

        if (!in_array($transfer->status, ['draft', 'rejected'])) {
            return back()->with('error', 'Hanya dokumen Draf yang dapat diajukan untuk persetujuan.');
        }

        $user = Auth::user();
        if (!$user->isGlobal() && $user->branch_id !== $transfer->origin_branch_id) {
            return back()->with('error', 'Anda tidak berhak mengajukan dokumen dari gudang ini.');
        }

        if ($transfer->items->isEmpty()) {
            return back()->with('error', 'Dokumen mutasi harus memiliki minimal satu komoditas barang.');
        }

        DB::beginTransaction();
        try {
            $updateData = [
                'status' => 'pending_approval',
                'reject_notes' => null,
                'approval_notes' => null
            ];

            // SOP Late Numbering: Generate nomor resmi saat diajukan untuk persetujuan
            if (str_starts_with($transfer->transfer_number, 'DRAFT-')) {
                $updateData['transfer_number'] = StockTransfer::generateNumber($transfer->transfer_date, $transfer->origin_branch_id);
            }

            $transfer->update($updateData);

            \App\Models\AuditLog::log(
                action: 'submitted',
                subjectType: StockTransfer::class,
                subjectId: $transfer->transfer_id,
                oldData: null,
                newData: ['status' => 'pending_approval', 'transfer_number' => $transfer->transfer_number],
                description: 'Mengajukan dokumen mutasi untuk persetujuan (Menunggu ACC)'
            );

            DB::commit();
            return back()->with('success', 'Mutasi stok berhasil diajukan untuk persetujuan (Menunggu ACC).');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengajukan persetujuan: ' . $e->getMessage());
        }
    }

    public function approve(Request $request, $id): RedirectResponse
    {
        $transfer = StockTransfer::with('items')->findOrFail($id);
        $this->authorize('approve', $transfer);

        if ($transfer->status !== 'pending_approval') {
            return back()->with('error', 'Hanya dokumen dengan status Menunggu Persetujuan yang dapat disetujui.');
        }

        $user = Auth::user();
        if (!$user->can('approve-stock-transfers') && !$user->can('process-stock-transfers') && !$user->isGlobal()) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk menyetujui mutasi stok ini.');
        }

        $request->validate([
            'approval_notes' => 'nullable|string|max:1000'
        ]);

        DB::beginTransaction();
        try {
            $approvalNotes = $request->input('approval_notes');

            $transfer->update([
                'status' => 'approved',
                'approved_by' => $user->user_id,
                'approved_at' => now(),
                'approval_notes' => $approvalNotes,
            ]);

            \App\Models\AuditLog::log(
                action: 'approved',
                subjectType: StockTransfer::class,
                subjectId: $transfer->transfer_id,
                oldData: null,
                newData: [
                    'status' => 'approved', 
                    'approved_by' => $user->user_id,
                    'approval_notes' => $approvalNotes
                ],
                description: 'Menyetujui (ACC) dokumen mutasi' . ($approvalNotes ? ': "' . $approvalNotes . '"' : '')
            );

            DB::commit();
            return back()->with('success', 'Mutasi stok berhasil disetujui (ACC). Siap untuk diposting & dikirim.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menyetujui mutasi: ' . $e->getMessage());
        }
    }

    public function reject(Request $request, $id): RedirectResponse
    {
        $transfer = StockTransfer::findOrFail($id);
        $this->authorize('reject', $transfer);

        if ($transfer->status !== 'pending_approval') {
            return back()->with('error', 'Hanya dokumen dengan status Menunggu Persetujuan yang dapat ditolak.');
        }

        $user = Auth::user();
        if (!$user->can('approve-stock-transfers') && !$user->can('process-stock-transfers') && !$user->isGlobal()) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk menolak mutasi stok ini.');
        }

        $request->validate([
            'reject_notes' => 'required|string|max:1000'
        ], [
            'reject_notes.required' => 'Mohon sertakan alasan penolakan.'
        ]);

        DB::beginTransaction();
        try {
            $rejectReason = $request->input('reject_notes');

            $transfer->update([
                'status' => 'draft',
                'transfer_number' => StockTransfer::generateDraftNumber(),
                'reject_notes' => $rejectReason
            ]);

            \App\Models\AuditLog::log(
                action: 'rejected',
                subjectType: StockTransfer::class,
                subjectId: $transfer->transfer_id,
                oldData: null,
                newData: [
                    'status' => 'draft',
                    'reject_notes' => $rejectReason
                ],
                description: 'Pengajuan Mutasi Ditolak: ' . $rejectReason
            );

            DB::commit();
            return back()->with('success', 'Pengajuan mutasi ditolak dan dikembalikan ke status Draf.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menolak pengajuan: ' . $e->getMessage());
        }
    }

    public function revertToDraft($id): RedirectResponse
    {
        $transfer = StockTransfer::findOrFail($id);
        $this->authorize('revert', $transfer);

        if (!in_array($transfer->status, ['pending_approval', 'approved'])) {
            return back()->with('error', 'Hanya dokumen yang sedang Menunggu Persetujuan atau telah Disetujui (sebelum dikirim) yang dapat ditarik kembali ke Draf.');
        }

        $user = Auth::user();
        if (!$user->can('revert-stock-transfers') && !$user->can('create-stock-transfers') && !$user->can('approve-stock-transfers') && !$user->isGlobal()) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk menarik dokumen mutasi ini.');
        }

        if (!$user->isGlobal() && $user->branch_id !== $transfer->origin_branch_id && $user->user_id !== $transfer->created_by) {
            return back()->with('error', 'Anda tidak berhak menarik pengajuan ini.');
        }

        DB::beginTransaction();
        try {
            $wasApproved = $transfer->status === 'approved';

            $transfer->update([
                'status' => 'draft',
                'transfer_number' => StockTransfer::generateDraftNumber(),
                'approved_by' => null,
                'approved_at' => null,
                'approval_notes' => null,
            ]);

            \App\Models\AuditLog::log(
                action: 'reverted',
                subjectType: StockTransfer::class,
                subjectId: $transfer->transfer_id,
                oldData: null,
                newData: ['status' => 'draft'],
                description: $wasApproved 
                    ? 'Menarik persetujuan mutasi kembali ke status Draf (Unapproved)'
                    : 'Menarik pengajuan mutasi kembali ke status Draf'
            );

            DB::commit();
            return back()->with('success', $wasApproved 
                ? 'Persetujuan mutasi berhasil ditarik dan nomor resmi dikembalikan ke Draf.' 
                : 'Pengajuan mutasi berhasil ditarik kembali ke Draf.'
            );
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menarik dokumen: ' . $e->getMessage());
        }
    }

    public function send($id): RedirectResponse
    {
        $transfer = StockTransfer::with('items.product')->findOrFail($id);
        $this->authorize('process', $transfer);

        if ($transfer->status !== 'approved') {
            return back()->with('error', 'Mutasi harus disetujui (ACC) terlebih dahulu sebelum dapat diposting dan dikirim.');
        }

        $user = Auth::user();
        
        if (!$user->isGlobal() && $user->branch_id !== $transfer->origin_branch_id) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk memposting pengiriman dari gudang ini.');
        }

        DB::beginTransaction();
        try {
            // [SOP Late Numbering Safety]: Jika masih berawalan DRAFT (edge case), generate nomor resmi
            if (str_starts_with($transfer->transfer_number, 'DRAFT-')) {
                $transfer->transfer_number = StockTransfer::generateNumber($transfer->transfer_date, $transfer->origin_branch_id);
            }

            foreach ($transfer->items as $item) {
                // Potong stok dari Gudang Asal
                $originStock = getStockRecord($item->product_id, false, $transfer->origin_branch_id);

                if (!$originStock || (float)$originStock->stock_quantity < (float)$item->quantity) {
                    $available = $originStock ? (float)$originStock->stock_quantity : 0;
                    throw new \Exception("Stok {$item->product->product_name} di gudang asal tidak mencukupi. Tersedia: {$available}, Dibutuhkan: {$item->quantity}");
                }

                $cost = (float)$originStock->average_cost;

                // Update HPP di item mutasi
                $item->cost_per_unit = $cost;
                $item->save();

                // Kurangi stok gudang asal
                $originStock->stock_quantity = (float)$originStock->stock_quantity - (float)$item->quantity;
                $originStock->save();

                // Record stock movement (Keluar)
                \App\Services\InventoryService::recordMovement(
                    $item->product_id,
                    $transfer->origin_branch_id,
                    'stock_transfer',
                    $transfer->transfer_id,
                    $transfer->transfer_number,
                    'Transfer Keluar',
                    0,
                    $item->quantity,
                    $cost,
                    Auth::id(),
                    now()
                );
            }

            $transfer->status = 'in_transit';
            $transfer->save();

            \App\Models\AuditLog::log(
                action: 'sent',
                subjectType: StockTransfer::class,
                subjectId: $transfer->transfer_id,
                oldData: null,
                newData: ['status' => 'in_transit'],
                description: 'Memposting dan mengirim barang (In Transit)'
            );

            DB::commit();
            return back()->with('success', 'Barang berhasil dikeluarkan dan sedang dalam perjalanan.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses pengiriman: ' . $e->getMessage());
        }
    }

    public function receive(Request $request, $id): RedirectResponse
    {
        $transfer = StockTransfer::with('items.product')->findOrFail($id);
        $this->authorize('process', $transfer);

        if ($transfer->status !== 'in_transit') {
            return back()->with('error', 'Hanya mutasi berstatus Dalam Perjalanan yang dapat diterima.');
        }

        $user = Auth::user();
        
        if (!$user->isGlobal() && $user->branch_id !== $transfer->destination_branch_id) {
            return back()->with('error', 'Hanya Gudang Tujuan atau Admin Global yang berhak menerima mutasi ini.');
        }

        $validated = $request->validate([
            'reject_notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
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
                'reject_notes' => $validated['reject_notes'] ?? $transfer->reject_notes,
                'received_by' => Auth::id(),
                'received_date' => now(),
                'returns_processed' => $hasRejects ? false : true // Jika tidak ada retur, urusan selesai
            ]);

            \App\Models\AuditLog::log(
                action: 'received',
                subjectType: StockTransfer::class,
                subjectId: $transfer->transfer_id,
                oldData: null,
                newData: [
                    'status' => $newStatus,
                    'reject_notes' => $validated['reject_notes'] ?? null
                ],
                description: 'Memproses penerimaan barang' . (!empty($validated['reject_notes']) ? ' (Catatan: ' . $validated['reject_notes'] . ')' : '')
            );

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
        $this->authorize('process', $transfer);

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
                'transfer_number' => StockTransfer::generateDraftNumber(),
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
        $this->authorize('cancel', $transfer);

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
        $this->authorize('delete', $transfer);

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
                'transfer_number' => StockTransfer::generateDraftNumber(),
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

    public function reorganizeNumbers(Request $request): RedirectResponse
    {
        $user = Auth::user();
        if (!$user->can('reorganize-stock-transfers') && !$user->isGlobal()) {
            return back()->with('error', 'Anda tidak memiliki hak akses untuk mereorganisasi nomor mutasi.');
        }

        DB::beginTransaction();
        try {
            $query = StockTransfer::query()
                ->where('status', '!=', 'cancelled')
                ->where('transfer_number', 'NOT LIKE', 'DRAFT-%')
                ->where('transfer_number', 'NOT LIKE', '%-VOID-%')
                ->where('transfer_number', 'NOT LIKE', '%-CANC-%');

            if (!$user->isGlobal() && $user->branch_id) {
                $query->where('origin_branch_id', $user->branch_id);
            }

            $transfers = $query->orderBy('transfer_date', 'asc')->orderBy('transfer_id', 'asc')->get();

            if ($transfers->isEmpty()) {
                return back()->with('info', 'Tidak ada dokumen mutasi resmi yang perlu direorganisasi.');
            }

            // Step 1: Temporarily set numbers to unique temp placeholder to free up sequence
            foreach ($transfers as $tr) {
                DB::table('stock_transfers')->where('transfer_id', $tr->transfer_id)->update([
                    'transfer_number' => 'TEMP-REORG-STF-' . $tr->transfer_id
                ]);
            }

            // Step 2: Group by branch and year_month, then sequentially re-generate gapless numbers
            $grouped = $transfers->groupBy(function ($tr) {
                $ym = \Carbon\Carbon::parse($tr->transfer_date)->format('Y-m');
                $branchId = $tr->origin_branch_id ?: 0;
                return "{$branchId}_{$ym}";
            });

            $prefix = strtoupper(\App\Models\Setting::getValue('prefix_stf', 'STF'));
            $hqCode = strtoupper(\App\Models\Setting::getValue('hq_code_alias', 'HQ'));
            $branches = Branch::all()->keyBy('id');

            $updatedCount = 0;

            foreach ($grouped as $groupKey => $groupTransfers) {
                $seq = 1;
                foreach ($groupTransfers as $tr) {
                    $d = \Carbon\Carbon::parse($tr->transfer_date);
                    $year = $d->format('Y');
                    $month = $d->format('m');
                    
                    $branch = $tr->origin_branch_id ? ($branches->get($tr->origin_branch_id)) : null;
                    $branchCode = $branch ? strtoupper($branch->code) : $hqCode;
                    
                    $seqPadded = str_pad($seq, 4, '0', STR_PAD_LEFT);
                    $newNumber = "{$prefix}/{$branchCode}/{$year}/{$month}/{$seqPadded}";

                    $oldNumber = $tr->transfer_number; // original in memory

                    DB::table('stock_transfers')->where('transfer_id', $tr->transfer_id)->update([
                        'transfer_number' => $newNumber
                    ]);

                    if ($oldNumber !== $newNumber) {
                        \App\Models\AuditLog::log(
                            action: 'reorganized',
                            subjectType: StockTransfer::class,
                            subjectId: $tr->transfer_id,
                            oldData: ['transfer_number' => $oldNumber],
                            newData: ['transfer_number' => $newNumber],
                            description: "Nomor mutasi direorganisasi dari $oldNumber menjadi $newNumber."
                        );
                        $updatedCount++;
                    }

                    $seq++;
                }
            }

            DB::commit();
            return back()->with('success', "Penomoran urut mutasi stok (Gap Reorganizer) berhasil diproses untuk {$transfers->count()} dokumen.");
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Terjadi kesalahan saat mereorganisasi nomor mutasi: ' . $e->getMessage());
        }
    }
}
