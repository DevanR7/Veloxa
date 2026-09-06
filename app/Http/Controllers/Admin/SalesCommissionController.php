<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\SalesCommission;
use Inertia\Inertia;
use Illuminate\Support\Facades\Gate;

class SalesCommissionController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('view-sales-commissions');
        $query = SalesCommission::with(['invoice', 'salesPerson']);
        
        if ($request->status) {
            $query->where('status', $request->status);
        }
        
        $commissions = $query->orderBy('created_at', 'desc')->paginate(request('per_page', 20))->withQueryString();
        
        return Inertia::render('SalesCommissions/Index', [
            'commissions' => $commissions,
            'filters' => $request->only(['status'])
        ]);
    }

    public function markAsPaid(Request $request, $id)
    {
        Gate::authorize('mark-paid-sales-commissions');
        $commission = SalesCommission::findOrFail($id);
        
        if ($commission->status === 'paid') {
            return back()->with('info', 'Komisi sudah berstatus dibayar.');
        }

        $commission->update([
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        return back()->with('success', 'Status komisi berhasil diubah menjadi Dibayar.');
    }
}
