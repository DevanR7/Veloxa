<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use Carbon\Carbon;

class ProductHistoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-products', only: ['index']),
        ];
    }

    public function index(Request $request): Response
    {
        Gate::authorize('view-reports');

        $products = Product::withTrashed()->orderBy('product_name')->get();
        $selectedProduct = null;
        $history = collect();

        $user = \Illuminate\Support\Facades\Auth::user();
        
        $filterAction = $request->input('action', 'all'); // 'all', 'created', 'updated', 'deleted'

        if ($request->filled('product_id')) {
            $selectedProduct = Product::withTrashed()->find($request->product_id);
            
            if ($selectedProduct) {
                // Get all audit activities for this product
                $query = $selectedProduct->activities()->with('user');
                
                if ($filterAction !== 'all') {
                    $query->where('action', $filterAction);
                }

                $history = $query->latest()->get()->map(function ($log) {
                    return [
                        'id' => $log->id,
                        'date' => $log->created_at->toDateTimeString(),
                        'user_name' => $log->user ? ($log->user->full_name ?? $log->user->name ?? 'User') : 'System/Auto',
                        'action' => $log->action,
                        'description' => $log->description,
                        'properties' => $log->properties, // Array of changes
                        'ip_address' => $log->ip_address,
                    ];
                });
            }
        }

        // Calculate Stats
        $totalCreated = $history->where('action', 'created')->count();
        $totalUpdated = $history->where('action', 'updated')->count();
        $totalDeleted = $history->where('action', 'deleted')->count();
        $totalActivities = $history->count();
        $latestActivity = $history->first() ? $history->first()['date'] : null;

        return Inertia::render('Reports/ProductHistory/Index', [
            'products' => $products,
            'selectedProduct' => $selectedProduct,
            'history' => $history,
            'stats' => [
                'totalCreated' => $totalCreated,
                'totalUpdated' => $totalUpdated,
                'totalDeleted' => $totalDeleted,
                'totalActivities' => $totalActivities,
                'latestActivity' => $latestActivity ? Carbon::parse($latestActivity)->translatedFormat('d M Y, H:i') : '-',
            ],
            'filters' => [
                'product_id' => $request->product_id,
                'action' => $filterAction,
            ],
            'isGlobalUser' => $user->isGlobal()
        ]);
    }
}
