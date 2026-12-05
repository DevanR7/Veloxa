<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShippingProvider;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ShippingProviderController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-shipping-providers', only: ['index']),
            new Middleware('can:create-shipping-providers', only: ['create', 'store']),
            new Middleware('can:edit-shipping-providers', only: ['edit', 'update', 'toggleStatus']),
            new Middleware('can:delete-shipping-providers', only: ['destroy', 'restore', 'forceDelete']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = ShippingProvider::query();

        $isTrashMode = $request->get('status') === 'trash';
        if ($isTrashMode) {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('code', 'like', "%{$s}%")
                  ->orWhere('gateway_provider', 'like', "%{$s}%");
            });
        }

        if ($isTrashMode) {
            $query->latest('deleted_at');
        } else {
            $query->orderBy('name', 'asc');
        }

        $shippingProviders = $query->paginate(request('per_page', 15))->withQueryString();

        return Inertia::render('ShippingProviders/Index', [
            'shippingProviders' => $shippingProviders,
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('ShippingProviders/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150|unique:shipping_providers,name',
            'code' => 'required|string|max:50|unique:shipping_providers,code',
            'type' => 'required|in:manual,gateway',
            'gateway_provider' => 'nullable|string|in:kiriminaja',
            'pricing_type' => 'required|in:free,flat,calculated_api,manual_input',
            'flat_rate' => 'nullable|numeric|min:0',
            'config' => 'nullable|array',
            'config.active_couriers' => 'nullable|array',
            'config.allow_cod' => 'nullable|boolean',
            'config.description' => 'nullable|string',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['is_available_for_admin'] = $request->boolean('is_available_for_admin', true);
        $validated['is_available_for_client'] = $request->boolean('is_available_for_client', true);
        $validated['flat_rate'] = (float) ($validated['flat_rate'] ?? 0);

        if ($validated['type'] !== 'gateway') {
            $validated['gateway_provider'] = null;
        } else {
            $validated['gateway_provider'] = 'kiriminaja';
            $validated['pricing_type'] = 'calculated_api';
        }

        ShippingProvider::create($validated);

        return redirect()->route('admin.shipping-providers.index')
            ->with('success', 'Metode pengiriman berhasil ditambahkan.');
    }

    public function edit(int $id): Response
    {
        $shippingProvider = ShippingProvider::withTrashed()->findOrFail($id);

        return Inertia::render('ShippingProviders/Edit', [
            'shippingProvider' => $shippingProvider
        ]);
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $shippingProvider = ShippingProvider::withTrashed()->findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150', Rule::unique('shipping_providers', 'name')->ignore($shippingProvider->shipping_provider_id, 'shipping_provider_id')],
            'code' => ['required', 'string', 'max:50', Rule::unique('shipping_providers', 'code')->ignore($shippingProvider->shipping_provider_id, 'shipping_provider_id')],
            'type' => 'required|in:manual,gateway',
            'gateway_provider' => 'nullable|string|in:kiriminaja',
            'pricing_type' => 'required|in:free,flat,calculated_api,manual_input',
            'flat_rate' => 'nullable|numeric|min:0',
            'config' => 'nullable|array',
            'config.active_couriers' => 'nullable|array',
            'config.allow_cod' => 'nullable|boolean',
            'config.description' => 'nullable|string',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['is_available_for_admin'] = $request->boolean('is_available_for_admin');
        $validated['is_available_for_client'] = $request->boolean('is_available_for_client');
        $validated['flat_rate'] = (float) ($validated['flat_rate'] ?? 0);

        if ($validated['type'] !== 'gateway') {
            $validated['gateway_provider'] = null;
        } else {
            $validated['gateway_provider'] = 'kiriminaja';
            $validated['pricing_type'] = 'calculated_api';
        }

        $shippingProvider->update($validated);

        return redirect()->route('admin.shipping-providers.index')
            ->with('success', 'Metode pengiriman berhasil diperbarui.');
    }

    public function toggleStatus(int $id): RedirectResponse
    {
        $shippingProvider = ShippingProvider::findOrFail($id);
        $shippingProvider->update(['is_active' => !$shippingProvider->is_active]);

        return back()->with('success', 'Status metode pengiriman berhasil diubah.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $shippingProvider = ShippingProvider::findOrFail($id);
        $shippingProvider->delete();

        return redirect()->route('admin.shipping-providers.index')
            ->with('success', 'Metode pengiriman berhasil diarsipkan.');
    }

    public function restore(int $id): RedirectResponse
    {
        $shippingProvider = ShippingProvider::onlyTrashed()->findOrFail($id);
        $shippingProvider->restore();

        return redirect()->route('admin.shipping-providers.index', ['status' => 'trash'])
            ->with('success', 'Metode pengiriman berhasil dipulihkan.');
    }

    public function forceDelete(int $id): RedirectResponse
    {
        $shippingProvider = ShippingProvider::onlyTrashed()->findOrFail($id);
        $shippingProvider->forceDelete();

        return redirect()->route('admin.shipping-providers.index', ['status' => 'trash'])
            ->with('success', 'Metode pengiriman berhasil dihapus permanen.');
    }
}
