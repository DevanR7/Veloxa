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
        if ($order->client_id !== Auth::guard('client')->id()) {
            abort(403, 'Akses Ditolak');
        }
        if (in_array($order->status, ['completed', 'cancelled', 'rejected'])) {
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

        $order->load('items.product');
        $products = Product::where('is_active', true)->orderBy('product_name')->get();

        return Inertia::render('Client/ClientOrders/RequestChange', [
            'order' => $order,
            'products' => $products
        ]);
    }

    public function store(Request $request, ClientOrder $order): RedirectResponse
    {
        if ($order->client_id !== Auth::guard('client')->id()) {
            abort(403);
        }
        if (in_array($order->status, ['completed', 'cancelled', 'rejected'])) {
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
            'items.*.quantity' => 'required_if:request_type,modify|numeric|min:0.01',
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
                    if (empty($itemData['action'])) {
                        continue; 
                    }

                    $product = Product::find($itemData['product_id']);
                    $price = $product->selling_price ?? 0;
                    // Paksa casting ke float
                    $qty = (float) $itemData['quantity'];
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
}
