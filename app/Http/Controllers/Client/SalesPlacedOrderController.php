<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Client;
use App\Models\ClientOrder;
use Illuminate\Http\Request; 
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Facades\DB; 
use Carbon\Carbon;

class SalesPlacedOrderController extends Controller
{
    public function index(Request $request): Response
    {
        $client = Client::findOrFail(session('active_client_id'));
        $query = $client->orders()
            ->where('order_source', 'sales')
            ->whereNotIn('status', ['draft', 'pending', 'pending_review']);

        $uniqueDates = $client->orders()
            ->where('order_source', 'sales')
            ->whereNotIn('status', ['draft', 'pending', 'pending_review'])
            ->select(DB::raw("DATE_FORMAT(order_date, '%Y-%m') as ym"))
            ->distinct()
            ->orderBy('ym', 'desc')
            ->get()
            ->mapWithKeys(fn($item) => [$item->ym => Carbon::createFromFormat('Y-m', $item->ym)->isoFormat('MMMM YYYY')]);

        if ($request->filled('search')) {
            $query->where('order_number', 'like', "%{$request->search}%");
        }
        if ($request->filled('date_filter')) {
            try {
                $date = Carbon::createFromFormat('Y-m', $request->date_filter);
                $query->whereYear('order_date', $date->year)->whereMonth('order_date', $date->month);
            } catch (\Exception $e) {}
        }
        if ($request->filled('status_filter')) {
             $query->where('status', $request->status_filter);
        }

        $sort = $request->get('sort', 'terbaru');
        $query->orderBy('order_date', $sort === 'terlama' ? 'asc' : 'desc');

        $clientOrders = $query->paginate(15)->appends($request->query());

        return Inertia::render('Client/SalesOrders/Index', [
            'clientOrders' => $clientOrders,
            'uniqueDates' => $uniqueDates,
            'filters' => $request->only(['search', 'date_filter', 'status_filter', 'sort'])
        ]);
    }

    public function show(ClientOrder $order): Response|RedirectResponse
    {
        if ($order->client_id !== session('active_client_id') || in_array($order->status, ['draft', 'pending', 'pending_review'])) {
            return redirect()->route('client.sales-orders.index')->with('error', 'Pesanan tidak ditemukan atau sedang dalam proses peninjauan internal.');
        }

        $order->load(['items.product', 'salesperson', 'changeRequests.items.product', 'changeRequests.processor']);
        return Inertia::render('Client/SalesOrders/Show', [
            'order' => $order
        ]);
    }
}
