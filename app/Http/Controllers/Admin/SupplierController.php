<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Supplier;
use App\Models\CompanyBankAccount;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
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
    
    public function index(Request $request): Response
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
                  ->orWhere('supplier_code', 'like', "%{$search}%")
                  ->orWhere('person_in_charge', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        $suppliers = $query->latest('supplier_id')->paginate(request('per_page', 10))->withQueryString();
        
        return Inertia::render('Suppliers/Index', [
            'suppliers' => $suppliers,
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    public function create(): Response
    {
        Gate::authorize('create', Supplier::class);
        return Inertia::render('Suppliers/Create');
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
            'phone_numbers' => 'nullable|array',
            'phone_numbers.*' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'npwp' => ['nullable', 'string', 'max:30', Rule::unique('suppliers')],
            'bank_name' => 'nullable|string|max:50',
            'account_number' => 'nullable|string|max:50',
        ]);

        Supplier::create($request->all());

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier baru berhasil ditambahkan.');
    }

    public function show(Supplier $supplier): Response
    {
        Gate::authorize('view', $supplier);
        
        // Memuat Company Banks untuk keperluan form Refund Deposit
        $companyBankAccounts = CompanyBankAccount::getAvailableBanks();

        return Inertia::render('Suppliers/Show', [
            'supplier' => $supplier,
            'companyBankAccounts' => $companyBankAccounts
        ]);
    }

    // FIX: Mengubah render Blade menjadi JSON API untuk Load Tab Super Cepat
    public function getTabContent(Request $request, Supplier $supplier): \Illuminate\Http\JsonResponse
    {
        Gate::authorize('view', $supplier);

        $tab = $request->get('tab', 'purchase_orders');

        switch ($tab) {
            case 'purchase_orders':
                $data = $supplier->purchaseOrders()->latest('order_date')->paginate(request('per_page', 10));
                return response()->json($data);
            
            case 'products':
                $data = $supplier->products()->with(['category', 'unit'])->latest()->paginate(request('per_page', 10));
                return response()->json($data);

            case 'ledger':
                $data = $supplier->ledgers()->with('user')->latest('transaction_date')->latest('ledger_id')->paginate(request('per_page', 10));
                return response()->json($data);

            case 'returns':
                $returns = \App\Models\PurchaseReturn::where('supplier_id', $supplier->supplier_id)
                            ->with('purchaseOrder')
                            ->latest('return_date')
                            ->paginate(request('per_page', 10));
                return response()->json($returns);

            case 'adjustments':
                $data = \App\Models\PurchaseOrderAdjustment::whereHas('purchaseOrder', function($q) use ($supplier) {
                                $q->where('supplier_id', $supplier->supplier_id);
                            })
                            ->with('purchaseOrder')
                            ->latest('adjustment_date')
                            ->paginate(request('per_page', 10));
                return response()->json($data);

            default:
                return response()->json(['error' => 'Tab not found'], 404);
        }
    }

    public function edit(Supplier $supplier): Response
    {
        Gate::authorize('update', $supplier);
        return Inertia::render('Suppliers/Edit', [
            'supplier' => $supplier
        ]);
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
            'phone_numbers' => 'nullable|array',
            'phone_numbers.*' => 'nullable|string|max:100',
            'address' => 'nullable|string',
            'npwp' => ['nullable', 'string', 'max:30', Rule::unique('suppliers')->ignore($supplier->supplier_id, 'supplier_id')],
            'bank_name' => 'nullable|string|max:50',
            'account_number' => 'nullable|string|max:50',
        ]);

        $supplier->update($request->all());

        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier berhasil diupdate.');
    }

    // =========================================================================
    // FITUR PENTING: PENCAIRAN DEPOSIT (OVERPAYMENT) GLOBAL
    // =========================================================================
    public function refundDeposit(Request $request, Supplier $supplier): RedirectResponse
    {
        $request->validate([
            'refund_amount' => 'required|numeric|min:0.01|max:' . $supplier->balance,
            'refund_date' => 'required|date',
            'company_bank_account_id' => 'required|exists:company_bank_accounts,company_bank_account_id',
            'notes' => 'nullable|string'
        ]);

        $accountingSettings = app(\App\Services\AccountingSettingService::class);
        $accountingService = app(\App\Services\AccountingService::class);

        $supplierDepositAccountId = $accountingSettings->getSupplierDepositId();
        $bankAccount = CompanyBankAccount::find($request->company_bank_account_id);

        if (!$supplierDepositAccountId || !$bankAccount->chart_of_account_id) {
            return back()->with('error', 'Konfigurasi Akun COA (Deposit Supplier/Bank) belum lengkap.');
        }

        DB::beginTransaction();
        try {
            \App\Models\SupplierLedger::create([
                'supplier_id' => $supplier->supplier_id,
                'reference_type' => Supplier::class,
                'reference_id' => $supplier->supplier_id,
                'transaction_date' => $request->refund_date,
                'type' => 'debit', 
                'amount' => -$request->refund_amount,
                'status' => 'available',
                'description' => 'Pencairan Tunai Saldo Deposit - ' . ($request->notes ?: 'Refund'),
                'user_id' => Auth::id(),
            ]);

            $journalGroupId = "REFUND-GLOBAL-SUP-" . $supplier->supplier_id . "-" . time();
            $debitEntries = [[$bankAccount->chart_of_account_id, $request->refund_amount, "Penerimaan Refund Tunai dari " . $supplier->supplier_name]];
            $creditEntries = [[$supplierDepositAccountId, $request->refund_amount, "Pencairan Saldo Deposit Supplier"]];

            $accountingService->postJournal(
                $journalGroupId, \Carbon\Carbon::parse($request->refund_date)->format('Y-m-d'), 
                "Pencairan Deposit Supplier: " . $supplier->supplier_name,
                $debitEntries, $creditEntries, $supplier, Auth::id()
            );

            DB::commit();
            return back()->with('success', 'Saldo deposit berhasil dicairkan ke rekening kas/bank Anda.');

        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memproses refund: ' . $e->getMessage());
        }
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        Gate::authorize('delete', $supplier);
        if ($supplier->purchaseOrders()->exists()) return back()->with('error', 'Supplier memiliki data Transaksi PO.');
        $supplier->delete();
        return redirect()->route('admin.suppliers.index')->with('success', 'Supplier diarsipkan.');
    }

    public function restore(Supplier $supplier): RedirectResponse
    {
        Gate::authorize('restore', $supplier);
        if ($supplier->trashed()) {
            $supplier->restore();
            return back()->with('success', 'Supplier dipulihkan.');
        }
        return back()->with('error', 'Gagal memulihkan.');
    }

    private function generateSupplierCode($name)
    {
        if (empty($name)) return 'SUP-' . rand(1000, 9999);
        $cleanName = preg_replace('/[^A-Za-z0-9\s]/', '', strtoupper($name));
        $words = explode(' ', preg_replace('!\s+!', ' ', $cleanName));
        $initials = '';
        foreach ($words as $word) {
            if (!empty($word)) $initials .= substr($word, 0, 1);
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
