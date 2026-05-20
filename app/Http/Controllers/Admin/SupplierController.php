<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class SupplierController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-suppliers', only: ['index', 'show', 'getTabContent']),
            new Middleware('can:create-suppliers', only: ['create', 'store']),
            new Middleware('can:edit-suppliers', only: ['edit', 'update']),
            new Middleware('can:delete-suppliers', only: ['destroy', 'restore']),
        ];
    }
    
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Supplier::class);

        $query = Supplier::withCount('products'); 

        if ($request->get('status') === 'deleted') {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('supplier_name', 'like', "%{$search}%")
                  ->orWhere('supplier_code', 'like', "%{$search}%") // Tambahan: Bisa cari via kode juga
                  ->orWhere('person_in_charge', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        $suppliers = $query->latest('supplier_id')->paginate(10)->appends($request->query());
        return view('admin.suppliers.index', compact('suppliers'));
    }

    public function create(): View
    {
        Gate::authorize('create', Supplier::class);
        return view('admin.suppliers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Supplier::class);

        if ($request->filled('supplier_code')) {
            $request->merge(['supplier_code' => strtoupper($request->supplier_code)]);
        } else {
            $request->merge(['supplier_code' => $this->generateSupplierCode($request->supplier_name)]);
        }

        $request->validate([
            'supplier_name' => 'required|string|max:150|unique:suppliers,supplier_name',
            'supplier_code' => 'required|string|max:15|unique:suppliers,supplier_code', 
            'person_in_charge' => 'nullable|string|max:100',
            'phone_number' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'npwp' => ['nullable', 'string', 'max:30', Rule::unique('suppliers')],
            'bank_name' => 'nullable|string|max:50',
            'account_number' => 'nullable|string|max:50',
        ]);

        Supplier::create($request->all());

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier baru berhasil ditambahkan.');
    }

    public function show(Supplier $supplier): View
    {
        Gate::authorize('view', $supplier);
        return view('admin.suppliers.show', compact('supplier'));
    }

    public function getTabContent(Request $request, Supplier $supplier)
    {
        Gate::authorize('view', $supplier);

        $tab = $request->get('tab', 'purchase_orders');

        switch ($tab) {
            case 'purchase_orders':
                $purchaseOrders = $supplier->purchaseOrders()->latest('order_date')->paginate(10, ['*'], 'po_page');
                return view('admin.suppliers.tabs.purchase_orders', compact('purchaseOrders'))->render();
            
            case 'products':
                $products = $supplier->products()->with(['category', 'unit'])->latest()->paginate(10, ['*'], 'products_page');
                return view('admin.suppliers.tabs.products', compact('products'))->render();

            case 'ledger':
                $ledgers = $supplier->ledgers()->latest('transaction_date')->latest('ledger_id')->paginate(10, ['*'], 'ledger_page');
                return view('admin.suppliers.tabs.ledger', compact('ledgers'))->render();

            case 'returns':
                $returns = \App\Models\PurchaseReturn::where('supplier_id', $supplier->supplier_id)
                            ->with('purchaseOrder')
                            ->latest('return_date')
                            ->paginate(10, ['*'], 'returns_page');
                
                $adjustments = \App\Models\PurchaseOrderAdjustment::whereHas('purchaseOrder', function($q) use ($supplier) {
                                $q->where('supplier_id', $supplier->supplier_id);
                            })
                            ->with('purchaseOrder')
                            ->latest('adjustment_date')
                            ->paginate(10, ['*'], 'adj_page');

                return view('admin.suppliers.tabs.returns', compact('returns', 'adjustments'))->render();

            default:
                return response()->json(['error' => 'Tab not found'], 404);
        }
    }

    public function edit(Supplier $supplier): View
    {
        Gate::authorize('update', $supplier);
        return view('admin.suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        Gate::authorize('update', $supplier);

        if ($request->filled('supplier_code')) {
            $request->merge(['supplier_code' => strtoupper($request->supplier_code)]);
        } else {
            $request->merge(['supplier_code' => $this->generateSupplierCode($request->supplier_name)]);
        }

        $request->validate([
            'supplier_name' => ['required', 'string', 'max:150', Rule::unique('suppliers')->ignore($supplier->supplier_id, 'supplier_id')],
            'supplier_code' => ['required', 'string', 'max:15', Rule::unique('suppliers')->ignore($supplier->supplier_id, 'supplier_id')],
            'person_in_charge' => 'nullable|string|max:100',
            'phone_number' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'npwp' => ['nullable', 'string', 'max:30', Rule::unique('suppliers')->ignore($supplier->supplier_id, 'supplier_id')],
            'bank_name' => 'nullable|string|max:50',
            'account_number' => 'nullable|string|max:50',
        ]);

        $supplier->update($request->all());

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier berhasil diupdate.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        Gate::authorize('delete', $supplier);

        if ($supplier->purchaseOrders()->exists()) {
            return back()->with('error', 'Supplier ini tidak bisa dihapus karena sudah memiliki data Pesanan Pembelian.');
        }

        $supplier->delete();

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier berhasil diarsipkan.');
    }

    public function restore(Supplier $supplier): RedirectResponse
    {
        Gate::authorize('restore', $supplier);

        if ($supplier->trashed()) {
            $supplier->restore();
            return back()->with('success', 'Supplier ' . $supplier->supplier_name . ' telah dipulihkan.');
        }

        return back()->with('error', 'Supplier tidak terhapus.');
    }

    private function generateSupplierCode($name)
    {
        if (empty($name)) return 'SUP-' . rand(1000, 9999);

        $cleanName = preg_replace('/[^A-Za-z0-9\s]/', '', strtoupper($name));
        $words = explode(' ', preg_replace('!\s+!', ' ', $cleanName));
        
        $initials = '';
        foreach ($words as $word) {
            if (!empty($word)) {
                $initials .= substr($word, 0, 1);
            }
            if (strlen($initials) >= 3) break;
        }

        if (empty($initials)) $initials = 'SUP';

        $baseCode = $initials . rand(100, 999);
        $finalCode = $baseCode;
        $counter = 1;

        while (Supplier::where('supplier_code', $finalCode)->withTrashed()->exists()) {
            $finalCode = substr($baseCode, 0, 10) . '-' . $counter;
            $counter++;
        }

        return $finalCode;
    }
}