<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Intervention\Image\Laravel\Facades\Image;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class BrandController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:viewAny,App\Models\Brand', only: ['index']),
            new Middleware('can:create,App\Models\Brand', only: ['create', 'store']),
            new Middleware('can:update,brand', only: ['edit', 'update', 'toggleStatus']),
            new Middleware('can:delete,brand', only: ['destroy']),
        ];
    }

    public function index(Request $request): Response
    {
        $query = Brand::query()->withCount('products');

        $status = $request->get('status', 'active');
        if ($status === 'trash') {
            $query->onlyTrashed();
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        } elseif ($status === 'active') {
            $query->where('is_active', true);
        }
        
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $brands = $query->latest('brand_id')->paginate(request('per_page', 10))->withQueryString();

        $counts = [
            'all' => Brand::count(),
            'active' => Brand::where('is_active', true)->count(),
            'inactive' => Brand::where('is_active', false)->count(),
            'trash' => Brand::onlyTrashed()->count(),
            'total_products' => \App\Models\Product::whereNotNull('brand_id')->count(),
        ];

        return Inertia::render('Brands/Index', [
            'brands' => $brands,
            'counts' => $counts,
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Brands/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:brands,name',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,svg,webp|max:5120', 
            'is_active' => 'nullable|boolean',
        ]);

        $data = [
            'name' => $validated['name'],
            'is_active' => $request->boolean('is_active', true),
        ];

        $disk = config('filesystems.default', 'public');
        if ($disk === 'local') $disk = 'public';

        if ($request->hasFile('logo')) {
            $image = $request->file('logo');
            $filename = 'brands/' . uniqid() . '.webp';
            
            $img = Image::decode($image);
            $img->scaleDown(600, 600); 
            
            Storage::disk($disk)->put($filename, (string) $img->encodeUsingFileExtension('webp', quality: 80));
            $data['logo_path'] = $filename;
        }

        Brand::create($data);

        return redirect()->route('admin.brands.index')->with('success', 'Merek/Brand berhasil ditambahkan.');
    }

    public function edit(Brand $brand): Response
    {
        return Inertia::render('Brands/Edit', compact('brand'));
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('brands')->ignore($brand->brand_id, 'brand_id')],
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,svg,webp|max:5120',
            'is_active' => 'nullable|boolean',
        ]);

        $data = [
            'name' => $validated['name'],
            'is_active' => $request->boolean('is_active', true),
        ];

        $disk = config('filesystems.default', 'public');
        if ($disk === 'local') $disk = 'public';

        if ($request->hasFile('logo')) {
            if ($brand->logo_path && Storage::disk($disk)->exists($brand->logo_path)) {
                Storage::disk($disk)->delete($brand->logo_path);
            }
            
            $image = $request->file('logo');
            $filename = 'brands/' . uniqid() . '.webp';
            
            $img = Image::decode($image);
            $img->scaleDown(600, 600); 
            
            Storage::disk($disk)->put($filename, (string) $img->encodeUsingFileExtension('webp', quality: 80));
            $data['logo_path'] = $filename;
        }

        $brand->update($data);

        return redirect()->route('admin.brands.index')->with('success', 'Merek/Brand berhasil diperbarui.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        if (\App\Models\Product::where('brand_id', $brand->brand_id)->withTrashed()->exists()) {
             return back()->with('error', 'Gagal: Merek ini sedang digunakan oleh Produk aktif atau arsip. Silakan non-aktifkan saja.');
        }

        $brand->delete(); 
        return redirect()->route('admin.brands.index')->with('success', 'Merek dipindahkan ke sampah.');
    }

    public function restore($id): RedirectResponse
    {
        $brand = Brand::onlyTrashed()->findOrFail($id);
        $this->authorize('delete', $brand);
        $brand->restore();
        
        return redirect()->route('admin.brands.index', ['status' => 'trash'])->with('success', 'Merek berhasil dipulihkan.');
    }

    public function forceDelete($id): RedirectResponse
    {
        $brand = Brand::onlyTrashed()->findOrFail($id);
        $this->authorize('delete', $brand);
        
        if (\App\Models\Product::where('brand_id', $id)->withTrashed()->exists()) {
             return back()->with('error', 'Gagal: Merek terikat dengan data produk historis. Tidak bisa dihapus permanen.');
        }

        if ($brand->logo_path && Storage::disk('public')->exists($brand->logo_path)) {
            Storage::disk('public')->delete($brand->logo_path);
        }
        
        $brand->forceDelete();
        return redirect()->route('admin.brands.index', ['status' => 'trash'])->with('success', 'Merek dihapus permanen.');
    }

    public function toggleStatus(Brand $brand): RedirectResponse
    {
        $brand->is_active = !$brand->is_active;
        $brand->save();

        $statusText = $brand->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Merek \"{$brand->name}\" berhasil {$statusText}.");
    }
}
