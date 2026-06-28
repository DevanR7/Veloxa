<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Currency;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CurrencyController extends Controller implements HasMiddleware
{
    /**
     * Get the middleware that should be assigned to the controller.
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view-currencies', only: ['index']),
            new Middleware('permission:manage-currencies', only: ['create', 'store', 'edit', 'update', 'destroy', 'toggleStatus']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = Currency::query();

        if ($request->filled('search')) {
            $search = strtolower($request->search);
            $query->where(function ($q) use ($search) {
                $q->whereRaw('LOWER(code) LIKE ?', ["%{$search}%"])
                  ->orWhereRaw('LOWER(name) LIKE ?', ["%{$search}%"]);
            });
        }

        if ($request->filled('status')) {
            if ($request->status === 'active') {
                $query->where('is_active', true);
            } elseif ($request->status === 'inactive') {
                $query->where('is_active', false);
            }
        }

        $sort = $request->input('sort', 'code_asc');
        switch ($sort) {
            case 'code_asc':
                $query->orderBy('code', 'asc');
                break;
            case 'code_desc':
                $query->orderBy('code', 'desc');
                break;
            case 'name_asc':
                $query->orderBy('name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('name', 'desc');
                break;
            case 'rate_asc':
                $query->orderBy('exchange_rate', 'asc');
                break;
            case 'rate_desc':
                $query->orderBy('exchange_rate', 'desc');
                break;
            default:
                $query->orderBy('code', 'asc');
                break;
        }

        $currencies = $query->paginate(15)->withQueryString();

        return Inertia::render('Currencies/Index', [
            'currencies' => $currencies,
            'filters' => $request->only(['search', 'status', 'sort']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Currencies/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'code' => 'required|string|size:3|unique:currencies,code',
            'name' => 'required|string|max:100',
            'symbol' => 'required|string|max:10',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'is_base' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $validated['code'] = strtoupper($validated['code']);

        DB::beginTransaction();
        try {
            // Only one base currency allowed
            if (isset($validated['is_base']) && $validated['is_base']) {
                Currency::where('is_base', true)->update(['is_base' => false]);
            }

            $currency = Currency::create($validated);

            AuditLog::log('created', 'currencies', $currency->code, null, $currency->toArray(), 'Membuat data mata uang: ' . $currency->code);

            DB::commit();
            return redirect()->route('admin.currencies.index')->with('success', 'Mata uang berhasil ditambahkan.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menambahkan mata uang: ' . $e->getMessage())->withInput();
        }
    }

    public function edit(Currency $currency): Response
    {
        return Inertia::render('Currencies/Edit', [
            'currency' => $currency
        ]);
    }

    public function update(Request $request, Currency $currency): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'symbol' => 'required|string|max:10',
            'exchange_rate' => 'required|numeric|min:0.000001',
            'is_base' => 'boolean',
            'is_active' => 'boolean',
        ]);

        $oldData = $currency->toArray();

        DB::beginTransaction();
        try {
            // Only one base currency allowed
            if (isset($validated['is_base']) && $validated['is_base'] && !$currency->is_base) {
                Currency::where('is_base', true)->update(['is_base' => false]);
            }

            // Cannot disable base currency
            if ($currency->is_base && isset($validated['is_active']) && !$validated['is_active']) {
                return back()->with('error', 'Mata uang dasar tidak dapat dinonaktifkan.');
            }

            $currency->update($validated);

            AuditLog::log('updated', 'currencies', $currency->code, $oldData, $currency->toArray(), 'Memperbarui data mata uang: ' . $currency->code);

            DB::commit();
            return redirect()->route('admin.currencies.index')->with('success', 'Mata uang berhasil diperbarui.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal memperbarui mata uang: ' . $e->getMessage())->withInput();
        }
    }

    public function destroy(Currency $currency): RedirectResponse
    {
        if ($currency->is_base) {
            return back()->with('error', 'Mata uang dasar tidak dapat dihapus.');
        }

        // Check if used in transactions (Invoices or Purchase Orders)
        $usedInInvoices = DB::table('invoices')->where('currency_code', $currency->code)->exists();
        $usedInPurchaseOrders = DB::table('purchase_orders')->where('currency_code', $currency->code)->exists();

        DB::beginTransaction();
        try {
            if ($usedInInvoices || $usedInPurchaseOrders) {
                // If used, just deactivate it instead of deleting
                $currency->update(['is_active' => false]);
                AuditLog::log('updated', 'currencies', $currency->code, ['is_active' => true], ['is_active' => false], 'Menonaktifkan mata uang karena sudah digunakan dalam transaksi.');
                DB::commit();
                return redirect()->route('admin.currencies.index')->with('warning', 'Mata uang tidak dapat dihapus karena sudah digunakan dalam transaksi, sehingga statusnya dinonaktifkan.');
            }

            $oldData = $currency->toArray();
            $currency->delete();
            AuditLog::log('deleted', 'currencies', $currency->code, $oldData, null, 'Menghapus data mata uang: ' . $currency->code);

            DB::commit();
            return redirect()->route('admin.currencies.index')->with('success', 'Mata uang berhasil dihapus.');
        } catch (\Exception $e) {
            DB::rollBack();
            return back()->with('error', 'Gagal menghapus mata uang: ' . $e->getMessage());
        }
    }
}
