<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Client;
use App\Models\Invoice;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InternalLookupApiController extends Controller
{
    public function announcements(): JsonResponse
    {
        $announcements = Announcement::where('is_active', true)
            ->where('type', 'internal')
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get()
            ->map(function ($item) {
                return [
                    'id' => $item->id,
                    'title' => $item->title,
                    'content' => $item->content,
                    'date' => $item->created_at->diffForHumans(),
                    'type' => 'internal',
                ];
            });

        return response()->json([
            'count' => $announcements->count(),
            'data' => $announcements,
        ]);
    }

    public function clientDetails(Client $client): JsonResponse
    {
        return response()->json([
            'client_id' => $client->client_id,
            'balance' => $client->balance,
        ]);
    }

    public function invoiceItems(Request $request, Invoice $invoice): JsonResponse
    {
        if ($request->user()->cannot('view', $invoice)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $invoice->load('items.product');

        return response()->json([
            'invoice' => $invoice,
            'items' => $invoice->items,
        ]);
    }

    public function supplierDetails(Supplier $supplier): JsonResponse
    {
        return response()->json([
            'supplier_id' => $supplier->supplier_id,
            'balance' => $supplier->balance,
        ]);
    }

    public function purchaseOrderItems(Request $request, PurchaseOrder $purchaseOrder): JsonResponse
    {
        if ($request->user()->cannot('view', $purchaseOrder)) {
            return response()->json(['message' => 'Unauthorized'], 403);
        }

        $purchaseOrder->load(['items.product.unit', 'items.discounts', 'tax']);

        return response()->json([
            'items' => $purchaseOrder->items,
            'po' => [
                'tax_rate' => $purchaseOrder->tax->rate ?? 0,
                'disc_fee_percent' => $purchaseOrder->disc_fee_percent ?? 0,
                'use_custom_dpp' => $purchaseOrder->use_custom_dpp_factor,
                'custom_dpp_factor' => $purchaseOrder->custom_dpp_factor ?? 1,
            ],
        ]);
    }
}
