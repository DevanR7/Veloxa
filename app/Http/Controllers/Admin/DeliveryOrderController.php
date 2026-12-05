<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;

use App\Http\Requests\Admin\DeliveryOrder\StoreDeliveryOrderRequest;
use App\Http\Requests\Admin\DeliveryOrder\UpdateDeliveryOrderRequest;
use App\Models\DeliveryOrder;
use App\Models\DeliveryOrderItem;
use App\Models\Invoice;
use App\Models\Client;
use App\Models\Product;
use App\Models\ShippingProvider;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;

class DeliveryOrderController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-delivery-orders', only: ['index', 'show', 'print']),
            new Middleware('can:create-delivery-orders', only: ['create', 'store']),
            new Middleware('can:edit-delivery-orders', only: ['edit', 'update']),
            new Middleware('can:delete-delivery-orders', only: ['destroy']),
        ];
    }
    public function index(Request $request)
    {
        $query = DeliveryOrder::with(['client', 'invoice']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('delivery_order_number', 'like', "%{$s}%")
                  ->orWhereHas('client', function($qc) use ($s) {
                      $qc->where('client_name', 'like', "%{$s}%");
                  });
            });
        }

        if ($request->filled('tab') && $request->tab !== 'all') {
            $query->where('status', $request->tab);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $sort = $request->get('sort', 'terbaru');
        switch ($sort) {
            case 'terlama':
                $query->orderBy('delivery_date', 'asc')->orderBy('delivery_order_id', 'asc');
                break;
            case 'klien_az':
                $query->join('clients', 'delivery_orders.client_id', '=', 'clients.client_id')
                      ->orderBy('clients.client_name', 'asc')
                      ->select('delivery_orders.*');
                break;
            case 'klien_za':
                $query->join('clients', 'delivery_orders.client_id', '=', 'clients.client_id')
                      ->orderBy('clients.client_name', 'desc')
                      ->select('delivery_orders.*');
                break;
            case 'number_az':
                $query->orderBy('delivery_order_number', 'asc');
                break;
            case 'number_za':
                $query->orderBy('delivery_order_number', 'desc');
                break;
            default:
                $query->orderBy('delivery_date', 'desc')->orderBy('delivery_order_id', 'desc');
                break;
        }

        $deliveryOrders = $query->paginate(request('per_page', 15))->appends($request->query());

        return Inertia::render('DeliveryOrders/Index', [
            'deliveryOrders' => $deliveryOrders,
            'filters' => $request->only(['search', 'status', 'tab', 'sort']),
        ]);
    }

    public function create(Request $request)
    {
        $invoiceId = $request->query('invoice_id');
        $isDirect = $request->boolean('direct', false);
        $invoice = null;
        if ($invoiceId) {
            $invoice = Invoice::with(['items.product.unit', 'client'])->find($invoiceId);
        }

        $clients = Client::where('is_active', true)->orderBy('client_name')->get(['client_id', 'client_name']);
        $products = Product::where('is_active', true)->with('unit')->get(['product_id', 'product_name', 'product_code', 'unit_id']);

        $availableInvoices = Invoice::with(['client', 'items.product.unit'])
            ->where('status', '!=', 'cancelled')
            ->orderBy('invoice_id', 'desc')
            ->get();

        $shippingProviders = ShippingProvider::where('is_active', true)->get();

        return Inertia::render('DeliveryOrders/Create', [
            'invoice' => $invoice,
            'isDirect' => $isDirect,
            'clients' => $clients,
            'products' => $products,
            'availableInvoices' => $availableInvoices,
            'shippingProviders' => $shippingProviders,
        ]);
    }

    public function store(StoreDeliveryOrderRequest $request)
    {
        $validated = $request->validated();

        if (!empty($validated['invoice_id'])) {
            $linkedInvoice = Invoice::with('items.product.unit')->find($validated['invoice_id']);
            if ($linkedInvoice) {
                $validated['client_id'] = $linkedInvoice->client_id;
                $validated['items'] = $linkedInvoice->items->map(function($i) {
                    return [
                        'product_id' => $i->product_id,
                        'quantity' => $i->quantity,
                        'unit_name' => $i->product->unit->name ?? 'Pcs',
                        'remarks' => ''
                    ];
                })->toArray();
            }
        }

        try {
            DB::beginTransaction();

            $status = $validated['action'] === 'draft' ? 'draft' : 'pending_approval';
            
            if ($status === 'draft') {
                $doNumber = 'DRAFT-DO-' . time() . '-' . rand(100, 999);
            } else {
                $doNumber = DeliveryOrder::generateDeliveryOrderNumber(
                    $validated['delivery_date'],
                    null, // branch will be auto-determined
                    $validated['client_id'],
                    $validated['invoice_id'] ?? null
                );
            }

            $deliveryOrder = DeliveryOrder::create([
                'client_id' => $validated['client_id'],
                'invoice_id' => $validated['invoice_id'] ?? null,
                'delivery_order_number' => $doNumber,
                'delivery_date' => $validated['delivery_date'],
                'driver_name' => $validated['driver_name'] ?? null,
                'license_plate' => $validated['license_plate'] ?? null,
                'shipping_provider_id' => $validated['shipping_provider_id'] ?? null,
                'courier_code' => $validated['courier_code'] ?? null,
                'courier_service' => $validated['courier_service'] ?? null,
                'tracking_number' => $validated['tracking_number'] ?? null,
                'shipping_cost' => $validated['shipping_cost'] ?? 0,
                'status' => $status,
                'cuts_stock' => $validated['cuts_stock'] ?? true,
                'notes' => $validated['notes'] ?? null,
                'created_by' => auth()->id(),
            ]);

            foreach ($validated['items'] as $item) {
                DeliveryOrderItem::create([
                    'delivery_order_id' => $deliveryOrder->delivery_order_id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_name' => $item['unit_name'] ?? 'Pcs',
                    'remarks' => $item['remarks'] ?? null,
                ]);
            }

            DB::commit();
            return redirect()->route('admin.delivery-orders.show', $deliveryOrder->delivery_order_id)->with('success', 'Surat Jalan berhasil dibuat.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal membuat Surat Jalan: ' . $e->getMessage());
        }
    }

    public function print(Request $request, $id)
    {
        $deliveryOrder = DeliveryOrder::with(['client', 'invoice', 'items.product'])->findOrFail($id);
        $paperSize = $request->query('paper_size', 'A4');
        return \App\Services\ReportPdfService::generateDeliveryOrderPdf($deliveryOrder, $paperSize);
    }

    public function show($id)
    {
        $deliveryOrder = DeliveryOrder::with(['client', 'invoice', 'items.product', 'creator', 'shippingProvider', 'branch'])->findOrFail($id);
        $shippingProviders = ShippingProvider::where('is_active', true)->get();

        return Inertia::render('DeliveryOrders/Show', [
            'deliveryOrder' => $deliveryOrder,
            'shippingProviders' => $shippingProviders,
        ]);
    }

    public function edit(Request $request, $id)
    {
        $deliveryOrder = DeliveryOrder::with(['items.product', 'client', 'invoice'])->findOrFail($id);
        
        if ($deliveryOrder->status !== 'draft') {
            return redirect()->route('admin.delivery-orders.show', $id)->with('error', 'Hanya Surat Jalan berstatus Draft yang dapat diedit.');
        }

        $requestedInvoiceId = $request->query('invoice_id');
        if ($requestedInvoiceId) {
            $invoice = Invoice::with(['items.product.unit', 'client'])->find($requestedInvoiceId);
            if ($invoice) {
                $deliveryOrder->invoice_id = $invoice->invoice_id;
                $deliveryOrder->client_id = $invoice->client_id;
                $deliveryOrder->invoice = $invoice;
                // Temporarily replace items with invoice items for the view
                $deliveryOrder->items = $invoice->items->map(function($item) {
                    return (object) [
                        'product_id' => $item->product_id,
                        'quantity' => $item->quantity,
                        'unit_name' => $item->product->unit->name ?? 'Pcs',
                        'remarks' => ''
                    ];
                });
            }
        }

        $clients = Client::where('is_active', true)->orderBy('client_name')->get(['client_id', 'client_name']);
        $products = Product::where('is_active', true)->with('unit')->get(['product_id', 'product_name', 'product_code', 'unit_id']);

        $availableInvoices = Invoice::with('client')
            ->where('status', '!=', 'cancelled')
            ->orderBy('invoice_id', 'desc')
            ->get();

        $shippingProviders = ShippingProvider::where('is_active', true)->get();

        return Inertia::render('DeliveryOrders/Edit', [
            'deliveryOrder' => $deliveryOrder,
            'clients' => $clients,
            'products' => $products,
            'availableInvoices' => $availableInvoices,
            'shippingProviders' => $shippingProviders,
        ]);
    }

    public function update(UpdateDeliveryOrderRequest $request, $id)
    {
        $deliveryOrder = DeliveryOrder::findOrFail($id);

        if ($deliveryOrder->status !== 'draft') {
            return back()->with('error', 'Hanya Surat Jalan berstatus Draft yang dapat diedit.');
        }

        $validated = $request->validated();

        $targetInvoiceId = $deliveryOrder->invoice_id;
        if ($targetInvoiceId) {
            $linkedInvoice = Invoice::with('items.product.unit')->find($targetInvoiceId);
            if ($linkedInvoice) {
                $validated['client_id'] = $linkedInvoice->client_id;
                $validated['items'] = $linkedInvoice->items->map(function($i) {
                    return [
                        'product_id' => $i->product_id,
                        'quantity' => $i->quantity,
                        'unit_name' => $i->product->unit->name ?? 'Pcs',
                        'remarks' => ''
                    ];
                })->toArray();
            }
        }

        try {
            DB::beginTransaction();

            $status = $validated['action'] === 'draft' ? 'draft' : 'pending_approval';
            
            // IMPLEMENTASI LATE NUMBERING: Generate nomor DO resmi saat diajukan dari draft
            $newDoNumber = $deliveryOrder->delivery_order_number;
            if ($status !== 'draft' && str_starts_with($newDoNumber, 'DRAFT-')) {
                $newDoNumber = DeliveryOrder::generateDeliveryOrderNumber(
                    $validated['delivery_date'],
                    null, // branch will be auto-determined
                    $validated['client_id'],
                    $deliveryOrder->invoice_id
                );
            }

            $deliveryOrder->update([
                'delivery_order_number' => $newDoNumber,
                'client_id' => $validated['client_id'],
                'delivery_date' => $validated['delivery_date'],
                'driver_name' => $validated['driver_name'] ?? null,
                'license_plate' => $validated['license_plate'] ?? null,
                'shipping_provider_id' => $validated['shipping_provider_id'] ?? null,
                'courier_code' => $validated['courier_code'] ?? null,
                'courier_service' => $validated['courier_service'] ?? null,
                'tracking_number' => $validated['tracking_number'] ?? null,
                'shipping_cost' => $validated['shipping_cost'] ?? 0,
                'status' => $status,
                'cuts_stock' => $validated['cuts_stock'] ?? true,
                'notes' => $validated['notes'] ?? null,
            ]);

            $deliveryOrder->items()->delete();

            foreach ($validated['items'] as $item) {
                DeliveryOrderItem::create([
                    'delivery_order_id' => $deliveryOrder->delivery_order_id,
                    'product_id' => $item['product_id'],
                    'quantity' => $item['quantity'],
                    'unit_name' => $item['unit_name'] ?? 'Pcs',
                    'remarks' => $item['remarks'] ?? null,
                ]);
            }

            DB::commit();
            return redirect()->route('admin.delivery-orders.show', $deliveryOrder->delivery_order_id)->with('success', 'Surat Jalan berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui Surat Jalan: ' . $e->getMessage());
        }
    }

    public function updateStatus(Request $request, $id)
    {
        $deliveryOrder = DeliveryOrder::with('items.product')->findOrFail($id);
        
        $validated = $request->validate([
            'status' => 'required|in:draft,pending_approval,pending,shipped,delivered,cancelled',
            'cancel_reason' => 'required_if:status,cancelled|string'
        ]);

        if ($validated['status'] === 'cancelled') {
            Gate::authorize('cancel-delivery-orders');
        } elseif (in_array($validated['status'], ['pending_approval', 'pending'])) {
            Gate::authorize('request-approval-delivery-orders');
        } elseif ($validated['status'] === 'draft') {
            Gate::authorize('cancel-approval-delivery-orders');
        } elseif ($validated['status'] === 'shipped') {
            Gate::authorize('approve-delivery-orders');
        } else {
            Gate::authorize('process-delivery-orders');
        }

        try {
            DB::beginTransaction();

            $oldStatus = $deliveryOrder->status;
            $newStatus = $validated['status'];

            // IMPLEMENTASI LATE NUMBERING: Generate nomor DO resmi saat diajukan/diupdate statusnya dari draft
            if ($newStatus !== 'draft' && str_starts_with($deliveryOrder->delivery_order_number, 'DRAFT-')) {
                $deliveryOrder->delivery_order_number = DeliveryOrder::generateDeliveryOrderNumber(
                    $deliveryOrder->delivery_date,
                    null, // branch will be auto-determined
                    $deliveryOrder->client_id,
                    $deliveryOrder->invoice_id
                );
            }

            // Handle Stock Deduction when transitioning to 'shipped' (Posting & Dikirim)
            if ($newStatus === 'shipped' && in_array($oldStatus, ['draft', 'pending_approval', 'pending'])) {
                if ($deliveryOrder->cuts_stock && empty($deliveryOrder->invoice_id)) {
                    foreach ($deliveryOrder->items as $item) {
                        $product = Product::find($item->product_id);
                        if (!$product) throw new \Exception("Produk ID '{$item->product_id}' tidak ditemukan.");
                        if (!$product->is_active) throw new \Exception("Gagal: Produk '{$product->product_name}' sedang dinonaktifkan.");

                        $stockRecord = getStockRecord($item->product_id, true, $deliveryOrder->branch_id);

                        if ($stockRecord->stock_quantity < $item->quantity) {
                            throw new \Exception("Stok produk '{$product->product_name}' di gudang tidak mencukupi. Sisa stok: {$stockRecord->stock_quantity}, Dibutuhkan: {$item->quantity}.");
                        }

                        $stockRecord->decrement('stock_quantity', $item->quantity);

                        \App\Services\InventoryService::recordMovement(
                            $item->product_id,
                            $deliveryOrder->branch_id,
                            'delivery_order',
                            $deliveryOrder->delivery_order_id,
                            $deliveryOrder->delivery_order_number,
                            'Pengeluaran Barang (Posting Surat Jalan)',
                            0,
                            $item->quantity,
                            $stockRecord->average_cost,
                            auth()->id(),
                            $deliveryOrder->delivery_date
                        );
                    }
                }
            }

            // Handle Stock Reversal when cancelling a posted document ('shipped' or 'delivered')
            if ($newStatus === 'cancelled' && in_array($oldStatus, ['shipped', 'delivered'])) {
                if ($deliveryOrder->cuts_stock && empty($deliveryOrder->invoice_id)) {
                    foreach ($deliveryOrder->items as $item) {
                        $stockRecord = getStockRecord($item->product_id, true, $deliveryOrder->branch_id);
                        $stockRecord->increment('stock_quantity', $item->quantity);

                        \App\Services\InventoryService::recordMovement(
                            $item->product_id,
                            $deliveryOrder->branch_id,
                            'delivery_order_cancellation',
                            $deliveryOrder->delivery_order_id,
                            $deliveryOrder->delivery_order_number,
                            'Reversal Pembatalan Surat Jalan',
                            $item->quantity,
                            0,
                            $stockRecord->average_cost,
                            auth()->id(),
                            now()
                        );
                    }
                }
            }

            if ($newStatus === 'cancelled') {
                DeliveryOrder::cancelDocument($deliveryOrder, 'delivery_order_number', $validated['cancel_reason']);
                $deliveryOrder->status = 'cancelled';
                $deliveryOrder->save();
            } else {
                $deliveryOrder->status = $newStatus;
                $deliveryOrder->save();
            }

            DB::commit();
            return back()->with('success', 'Status Surat Jalan berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui status: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $deliveryOrder = DeliveryOrder::findOrFail($id);
        
        if (!in_array($deliveryOrder->status, ['draft', 'cancelled'])) {
            return back()->with('error', 'Hanya dokumen Draft atau Cancelled yang bisa dihapus.');
        }

        try {
            DB::beginTransaction();
            DeliveryOrder::forceDestroyDocument($deliveryOrder, 'delivery_order_number');
            $deliveryOrder->forceDelete();
            DB::commit();
            return redirect()->route('admin.delivery-orders.index')->with('success', 'Surat Jalan dihapus permanen.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus dokumen.');
        }
    }
}