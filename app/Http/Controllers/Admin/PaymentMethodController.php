<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PaymentMethodController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-payment-methods', only: ['index']),
            new Middleware('can:create-payment-methods', only: ['create', 'store']),
            new Middleware('can:edit-payment-methods', only: ['edit', 'update']),
            new Middleware('can:delete-payment-methods', only: ['destroy', 'restore', 'forceDelete']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = PaymentMethod::query();

        $isTrashMode = $request->get('status') === 'trash';
        if ($isTrashMode) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        if ($isTrashMode) {
            $query->latest('deleted_at');
        } else {
            $query->orderBy('name', 'asc');
        }

        $paymentMethods = $query->paginate(request('per_page', 15))->withQueryString();

        return Inertia::render('PaymentMethods/Index', [
            'paymentMethods' => $paymentMethods,
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('PaymentMethods/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255|unique:payment_methods,name',
            'type' => 'required|in:direct,pending,gateway',
            'gateway_provider' => 'nullable|string|in:midtrans',
            'client_input_config' => 'nullable|in:none,proof_only,reference_only,proof_and_reference',
            'client_status_default' => 'nullable|in:completed,pending_verification',
            'internal_input_config' => 'nullable|in:none,proof_only,reference_only,proof_and_reference',
            'internal_status_default' => 'nullable|in:completed,pending_verification',
            'web_input_config' => 'nullable|in:none,proof_only,reference_only,proof_and_reference',
            'web_status_default' => 'nullable|in:completed,pending_verification',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_available_for_client'] = $request->boolean('is_available_for_client');
        $validated['is_available_for_admin'] = $request->boolean('is_available_for_admin');
        $validated['is_available_for_web'] = $request->boolean('is_available_for_web');

        if ($validated['type'] !== 'gateway') {
            $validated['gateway_provider'] = null;
        }

        if ($validated['type'] === 'gateway') {
            $validated['client_input_config'] = 'none';
            $validated['client_status_default'] = 'pending_verification'; 
            $validated['internal_input_config'] = 'none';
            $validated['internal_status_default'] = 'pending_verification';
            $validated['web_input_config'] = 'none';
            $validated['web_status_default'] = 'pending_verification';
        }

        PaymentMethod::create($validated);

        return redirect()->route('admin.payment-methods.index')->with('success', 'Metode pembayaran baru berhasil dibuat.');
    }

    public function edit(PaymentMethod $paymentMethod): Response
    {
        return Inertia::render('PaymentMethods/Edit', [
            'paymentMethod' => $paymentMethod
        ]);
    }

    public function update(Request $request, $id): RedirectResponse
    {
        $paymentMethod = PaymentMethod::where('payment_method_id', $id)->firstOrFail();

        $validated = $request->validate([
            'name' => [
                'required', 
                'string', 
                'max:255', 
                Rule::unique('payment_methods', 'name')->ignore($paymentMethod->payment_method_id, 'payment_method_id')
            ],
            'type' => 'required|in:direct,pending,gateway',
            'gateway_provider' => 'nullable|string|in:midtrans',
            'client_input_config' => 'nullable|in:none,proof_only,reference_only,proof_and_reference',
            'client_status_default' => 'nullable|in:completed,pending_verification',
            'internal_input_config' => 'nullable|in:none,proof_only,reference_only,proof_and_reference',
            'internal_status_default' => 'nullable|in:completed,pending_verification',
            'web_input_config' => 'nullable|in:none,proof_only,reference_only,proof_and_reference',
            'web_status_default' => 'nullable|in:completed,pending_verification',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_available_for_client'] = $request->boolean('is_available_for_client');
        $validated['is_available_for_admin'] = $request->boolean('is_available_for_admin');
        $validated['is_available_for_web'] = $request->boolean('is_available_for_web');

        if ($validated['type'] !== 'gateway') {
            $validated['gateway_provider'] = null;
        }

        if ($validated['type'] === 'gateway') {
            $validated['client_input_config'] = 'none';
            $validated['client_status_default'] = 'pending_verification'; 
            $validated['internal_input_config'] = 'none';
            $validated['internal_status_default'] = 'pending_verification';
            $validated['web_input_config'] = 'none';
            $validated['web_status_default'] = 'pending_verification';
        }

        $paymentMethod->update($validated);

        return redirect()->route('admin.payment-methods.index')->with('success', 'Metode pembayaran berhasil diperbarui.');
    }
    
    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        try {
            $paymentMethod->delete(); 
            return redirect()->route('admin.payment-methods.index')->with('success', 'Metode pembayaran berhasil diarsip.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal mengarsip metode: ' . $e->getMessage());
        }
    }

    public function restore($id): RedirectResponse
    {
        try {
            $method = PaymentMethod::onlyTrashed()->findOrFail($id);
            $method->restore();
            return redirect()->route('admin.payment-methods.index', ['status' => 'trash'])->with('success', 'Metode pembayaran berhasil dipulihkan.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memulihkan: ' . $e->getMessage());
        }
    }

    public function forceDelete($id): RedirectResponse
    {
        try {
            $method = PaymentMethod::onlyTrashed()->findOrFail($id);
            $method->forceDelete();
            return redirect()->route('admin.payment-methods.index', ['status' => 'trash'])->with('success', 'Metode pembayaran berhasil dihapus permanen.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus permanen: ' . $e->getMessage());
        }
    }
}
