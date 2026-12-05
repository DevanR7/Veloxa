<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Brand\StoreBrandRequest;
use App\Http\Requests\Admin\Brand\UpdateBrandRequest;
use App\Models\Brand;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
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
            new Middleware('can:delete,brand', only: ['destroy', 'restore', 'forceDelete']),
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

        $brandStats = Brand::withTrashed()
            ->selectRaw("
                COUNT(CASE WHEN deleted_at IS NULL THEN 1 END) as all_count,
                COUNT(CASE WHEN is_active = 1 AND deleted_at IS NULL THEN 1 END) as active_count,
                COUNT(CASE WHEN is_active = 0 AND deleted_at IS NULL THEN 1 END) as inactive_count,
                COUNT(CASE WHEN deleted_at IS NOT NULL THEN 1 END) as trash_count
            ")
            ->first();

        $counts = [
            'all' => (int) ($brandStats->all_count ?? 0),
            'active' => (int) ($brandStats->active_count ?? 0),
            'inactive' => (int) ($brandStats->inactive_count ?? 0),
            'trash' => (int) ($brandStats->trash_count ?? 0),
            'total_products' => Product::whereNotNull('brand_id')->count(),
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

    public function store(StoreBrandRequest $request): RedirectResponse
    {
        $validated = $request->validated();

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

    public function update(UpdateBrandRequest $request, Brand $brand): RedirectResponse
    {
        $validated = $request->validated();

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
        if ($brand->products()->withTrashed()->exists()) {
             return back()->with('error', 'Gagal: Merek ini sedang digunakan oleh Produk aktif atau arsip. Silakan non-aktifkan saja.');
        }

        $brand->delete(); 
        return redirect()->route('admin.brands.index')->with('success', 'Merek dipindahkan ke sampah.');
    }

    public function restore(Brand $brand): RedirectResponse
    {
        $brand->restore();
        
        return redirect()->route('admin.brands.index', ['status' => 'trash'])->with('success', 'Merek berhasil dipulihkan.');
    }

    public function forceDelete(Brand $brand): RedirectResponse
    {
        if ($brand->products()->withTrashed()->exists()) {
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

