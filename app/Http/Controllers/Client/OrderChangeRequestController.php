<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ClientOrder;
use App\Models\OrderChangeRequestItem;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class OrderChangeRequestController extends Controller
{
    public function create(ClientOrder $order): Response|RedirectResponse
    {
        if ($order->client_id !== session('active_client_id')) {
            abort(403, 'Akses Ditolak');
        }
        if (in_array($order->status, ['draft', 'processing', 'completed', 'invoiced', 'cancelled', 'rejected']) || $order->invoice_id) {
            $redirectRoute = $order->order_source === 'sales' ? 'client.sales-orders.show' : 'client.client-orders.show';
            return redirect()
                ->route($redirectRoute, $order->order_id)
                ->with('error', 'Pesanan dengan status ' . $order->status . ' tidak dapat diajukan perubahan.');
        }
        if ($order->changeRequests()->where('status', 'pending')->exists()) {
            $redirectRoute = $order->order_source === 'sales' ? 'client.sales-orders.show' : 'client.client-orders.show';
            return redirect()
                ->route($redirectRoute, $order->order_id)
                ->with('warning', 'Sudah ada permintaan perubahan yang sedang diproses.');
        }

        $order->load(['items.product.unit', 'salesperson', 'client']);
        $products = Product::where('is_active', true)
            ->with('unit')
            ->orderBy('product_name')
            ->get()
            ->map(function ($p) {
                return [
                    'product_id' => $p->product_id,
                    'product_code' => $p->product_code,
                    'product_name' => $p->product_name,
                    'unit_name' => $p->unit ? $p->unit->name : 'Unit',
                    'selling_price' => (float) $p->selling_price,
                    'unit' => $p->unit,
                ];
            });

        return Inertia::render('Client/ClientOrders/RequestChange', [
            'order' => $order,
            'products' => $products
        ]);
    }

    public function store(Request $request, ClientOrder $order): RedirectResponse
    {
        if ($order->client_id !== session('active_client_id')) {
            abort(403);
        }
        if (in_array($order->status, ['draft', 'processing', 'completed', 'invoiced', 'cancelled', 'rejected']) || $order->invoice_id) {
            return back()->with('error', 'Pesanan ini sudah tidak dapat diubah.');
        }
        if ($order->changeRequests()->where('status', 'pending')->exists()) {
            return back()->with('error', 'Sudah ada permintaan perubahan yang sedang diproses.');
        }

        // PRE-PROCESSING: Ubah koma (,) menjadi titik (.) pada input kuantitas dari Klien
        $inputData = $request->all();
        if (isset($inputData['items']) && is_array($inputData['items'])) {
            foreach ($inputData['items'] as $key => $item) {
                if (isset($item['quantity'])) {
                    // Ganti koma dengan titik agar validasi 'numeric' berhasil
                    $inputData['items'][$key]['quantity'] = str_replace(',', '.', $item['quantity']);
                }
            }
            $request->replace($inputData);
        }

        if ($request->request_type === 'cancel') {
            $inputData = $request->all();
            $inputData['items'] = [];
            $request->replace($inputData);
        }

        $validated = $request->validate([
            'request_type' => ['required', Rule::in(['cancel', 'modify'])],
            'client_notes' => 'nullable|string|max:1000',
            'items' => 'required_if:request_type,modify|array',
            'items.*.product_id' => 'required_if:request_type,modify|exists:products,product_id',
            'items.*.quantity' => 'required_if:request_type,modify|numeric|min:0',
            'items.*.action' => ['nullable', Rule::in(['add', 'remove', 'update_qty', 'none'])], 
            'items.*.original_quantity' => 'nullable|numeric',
        ]);

        try {
            DB::beginTransaction();

            $changeRequest = $order->changeRequests()->create([
                'client_id'     => $order->client_id,
                'request_type'  => $validated['request_type'],
                'client_notes'  => $validated['client_notes'],
                'status'        => 'pending',
            ]);

            if ($validated['request_type'] === 'modify' && isset($validated['items'])) {
                $itemsToSave = [];

                foreach ($validated['items'] as $itemData) {
                    if (empty($itemData['action']) || $itemData['action'] === 'none') {
                        continue; 
                    }

                    $product = Product::find($itemData['product_id']);
                    $price = $product->selling_price ?? 0;
                    $qty = (float) $itemData['quantity'];

                    if ($itemData['action'] === 'update_qty' && $qty <= 0) {
                        $pname = $product ? $product->product_name : 'Produk';
                        throw new \Exception("Kuantitas baru untuk produk '{$pname}' harus lebih besar dari 0.");
                    }

                    $subtotal = $qty * $price;

                    $itemsToSave[] = [
                        'order_change_request_id' => $changeRequest->request_id,
                        'product_id'              => $itemData['product_id'],
                        'original_quantity'       => $itemData['original_quantity'] ?? null,
                        'requested_quantity'      => $qty,
                        'action'                  => $itemData['action'],
                        'price_per_unit'          => $price,
                        'subtotal'                => $subtotal,
                        'created_at'              => now(),
                        'updated_at'              => now(),
                    ];
                }

                if (empty($itemsToSave) && $validated['request_type'] === 'modify') {
                    throw new \Exception("Tidak ada perubahan yang mendeteksi pada item pesanan.");
                }

                OrderChangeRequestItem::insert($itemsToSave);
            }

            DB::commit();

            $redirectRoute = $order->order_source === 'sales' ? 'client.sales-orders.show' : 'client.client-orders.show';
            return redirect()
                ->route($redirectRoute, $order->order_id)
                ->with('success', 'Permintaan perubahan berhasil diajukan. Menunggu konfirmasi admin.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal mengajukan permintaan: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(ClientOrder $order, \App\Models\OrderChangeRequest $changeRequest): RedirectResponse
    {
        if ($order->client_id !== session('active_client_id') || $changeRequest->status !== 'pending' || $changeRequest->order_id !== $order->order_id) {
            return back()->with('error', 'Pengajuan perubahan tidak valid untuk dibatalkan.');
        }

        try {
            DB::beginTransaction();
            $changeRequest->items()->delete();
            $changeRequest->delete();
            DB::commit();

            return back()->with('success', 'Pengajuan perubahan berhasil ditarik/dibatalkan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membatalkan pengajuan: ' . $e->getMessage());
        }
    }

    public function reviewReconciliation(ClientOrder $order, \App\Models\OrderChangeRequest $changeRequest): Response|RedirectResponse
    {
        if ($order->client_id !== session('active_client_id') || $changeRequest->order_id !== $order->order_id) {
            abort(403);
        }

        if ($changeRequest->status !== 'negotiation') {
            $redirectRoute = $order->order_source === 'sales' ? 'client.sales-orders.show' : 'client.client-orders.show';
            return redirect()
                ->route($redirectRoute, $order->order_id)
                ->with('error', 'Permintaan ini tidak dalam status negosiasi / rekonsiliasi.');
        }

        $changeRequest->load(['items.product.unit', 'processor']);
        $order->load(['items.product.unit']);

        return Inertia::render('Client/ClientOrders/ReviewReconciliation', [
            'order' => $order,
            'changeRequest' => $changeRequest
        ]);
    }

    public function respondReconciliation(Request $request, ClientOrder $order, \App\Models\OrderChangeRequest $changeRequest): RedirectResponse
    {
        if ($order->client_id !== session('active_client_id') || $changeRequest->order_id !== $order->order_id) {
            abort(403);
        }

        if ($changeRequest->status !== 'negotiation') {
            return back()->with('error', 'Permintaan ini tidak dalam status negosiasi / rekonsiliasi.');
        }

        $validated = $request->validate([
            'action' => 'required|in:accept,reject',
            'client_notes' => 'nullable|string|max:1000'
        ]);

        try {
            DB::beginTransaction();

            $action = $validated['action'];

            if ($action === 'accept') {
                $reconciledItems = $changeRequest->admin_reconciled_data;
                
                // Clear existing order items
                $order->items()->delete();
                
                // Insert new reconciled items
                foreach ($reconciledItems as $itemData) {
                    $order->items()->create([
                        'product_id' => $itemData['product_id'],
                        'quantity' => $itemData['quantity'],
                        'price_per_unit' => $itemData['price_per_unit'],
                        'discounts' => $itemData['discounts'] ?? null,
                        'subtotal' => $itemData['subtotal'],
                    ]);
                }

                // Update order totals
                $order->update([
                    'subtotal' => $changeRequest->reconciled_subtotal,
                    'discount_percentage' => $changeRequest->reconciled_discount_percentage ?? 0,
                    'discount_amount' => $changeRequest->reconciled_discount_amount ?? 0,
                    'total_amount' => $changeRequest->reconciled_total,
                ]);

                // Order is basically modified by admin's terms
                $changeRequest->update([
                    'status' => 'approved', // Closed successfully
                    'client_notes' => $validated['client_notes'] ? ($changeRequest->client_notes . "\n\n[Respons Klien pada Rekonsiliasi]: " . $validated['client_notes']) : $changeRequest->client_notes,
                ]);

                $order->appendSystemLog("Klien MENYETUJUI usulan rekonsiliasi admin atas pengajuan perubahan. Pesanan telah diperbarui.");
                $msg = 'Counter-proposal dari Admin berhasil disetujui. Pesanan Anda telah diperbarui.';
            } else {
                // Reject - User wants to cancel the negotiation. 
                // Based on "memulai negosiasi baru, namun sediakan opsi untuk langsung selesai juga"
                // If they reject, we mark this change request as rejected (closed). 
                // They can create a new one later since there's no pending request anymore.
                
                $changeRequest->update([
                    'status' => 'rejected',
                    'client_notes' => $validated['client_notes'] ? ($changeRequest->client_notes . "\n\n[Respons Klien pada Rekonsiliasi]: " . $validated['client_notes']) : $changeRequest->client_notes,
                ]);

                $order->appendSystemLog("Klien MENOLAK usulan rekonsiliasi admin atas pengajuan perubahan. Pengajuan dibatalkan.");
                $msg = 'Counter-proposal ditolak. Pengajuan perubahan telah ditutup/dibatalkan.';
            }

            DB::commit();

            $redirectRoute = $order->order_source === 'sales' ? 'client.sales-orders.show' : 'client.client-orders.show';
            return redirect()->route($redirectRoute, $order->order_id)->with('success', $msg);

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses respons: ' . $e->getMessage());
        }
    }
}
