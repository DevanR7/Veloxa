<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Intervention\Image\Laravel\Facades\Image; // Pastikan library Intervention Image ter-import
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class BrandController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-brands', only: ['index']),
            new Middleware('can:create-brands', only: ['create', 'store']),
            new Middleware('can:edit-brands', only: ['edit', 'update']),
            new Middleware('can:delete-brands', only: ['destroy', 'restore', 'forceDelete']),
        ];
    }

    public function index(Request $request): View
    {
        $query = Brand::query();

        // Tampilkan data yang diarsipkan (Soft Deletes)
        if ($request->get('status') === 'trash') {
            $query->onlyTrashed();
        }
        
        // Fitur Pencarian
        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $brands = $query->latest('brand_id')->paginate(10)->appends($request->query());

        return view('admin.brands.index', compact('brands'));
    }

    public function create(): View
    {
        return view('admin.brands.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100|unique:brands,name',
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,svg|max:5120', 
            'is_active' => 'nullable|boolean',
        ]);

        $data = [
            'name' => $validated['name'],
            'is_active' => $request->has('is_active'),
        ];

        if ($request->hasFile('logo')) {
            $image = $request->file('logo');
            $filename = 'brands/' . uniqid() . '.' . $image->getClientOriginalExtension();
            
            $img = Image::read($image);
            $img->scaleDown(800, 800); 
            
            Storage::disk('public')->put($filename, (string) $img->encode());
            $data['logo_path'] = $filename;
        }

        Brand::create($data);

        return redirect()->route('admin.brands.index')->with('success', 'Merk/Brand berhasil ditambahkan.');
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.edit', compact('brand'));
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('brands')->ignore($brand->brand_id, 'brand_id')],
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,svg|max:5120', // Ini sudah benar nullable
            'is_active' => 'nullable|boolean',
        ]);

        $data = [
            'name' => $validated['name'],
            'is_active' => $request->has('is_active'),
        ];

        // PROSES GAMBAR DENGAN INTERVENTION IMAGE (JIKA ADA GAMBAR BARU)
        if ($request->hasFile('logo')) {
            
            // Hapus logo lama secara fisik dari server agar tidak memakan ruang (storage)
            if ($brand->logo_path && Storage::disk('public')->exists($brand->logo_path)) {
                Storage::disk('public')->delete($brand->logo_path);
            }
            
            $image = $request->file('logo');
            $filename = 'brands/' . uniqid() . '.' . $image->getClientOriginalExtension();
            
            // Menggunakan scaleDown agar rasio asli tetap dipertahankan
            $img = Image::read($image);
            $img->scaleDown(800, 800); 
            
            Storage::disk('public')->put($filename, (string) $img->encode());
            $data['logo_path'] = $filename;
        }

        $brand->update($data);

        return redirect()->route('admin.brands.index')->with('success', 'Merk/Brand berhasil diperbarui.');
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        // Opsional: Sabuk pengaman jika merk sudah dipakai di tabel Products
        if (\App\Models\Product::where('brand_id', $brand->brand_id)->withTrashed()->exists()) {
             return back()->with('error', 'Gagal: Merk ini sedang digunakan oleh Produk aktif atau arsip. Silakan non-aktifkan saja.');
        }

        $brand->delete(); // Soft Delete
        return redirect()->route('admin.brands.index')->with('success', 'Merk dipindahkan ke sampah.');
    }

    public function restore($id): RedirectResponse
    {
        $brand = Brand::onlyTrashed()->findOrFail($id);
        $brand->restore();
        
        return redirect()->route('admin.brands.index', ['status' => 'trash'])->with('success', 'Merk berhasil dipulihkan.');
    }

    public function forceDelete($id): RedirectResponse
    {
        $brand = Brand::onlyTrashed()->findOrFail($id);
        
        // Opsional: Pastikan benar-benar tidak ada relasi tersisa sebelum hapus permanen
        /*
        if (\App\Models\Product::where('brand_id', $id)->withTrashed()->exists()) {
             return back()->with('error', 'Gagal: Merk terikat dengan data produk historis. Tidak bisa dihapus permanen.');
        }
        */

        // Hapus file fisik gambar (Logo)
        if ($brand->logo_path && Storage::disk('public')->exists($brand->logo_path)) {
            Storage::disk('public')->delete($brand->logo_path);
        }
        
        $brand->forceDelete();
        return redirect()->route('admin.brands.index', ['status' => 'trash'])->with('success', 'Merk dihapus permanen.');
    }
}