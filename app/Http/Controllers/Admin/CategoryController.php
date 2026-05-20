<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class CategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:view-categories', only: ['index']),
            new Middleware('can:create-categories', only: ['create', 'store']),
            new Middleware('can:edit-categories', only: ['edit', 'update']),
            new Middleware('can:delete-categories', only: ['destroy', 'restore', 'forceDelete']),
        ];
    }
    
    public function index(Request $request): View
    {
        $query = Category::query()->withCount('products'); 

        if ($request->get('status') === 'trash') {
            $query->onlyTrashed();
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $categories = $query->latest()->paginate(10)->appends($request->query());
        
        return view('admin.categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'icon' => 'nullable|string|max:50', // Validasi Ikon
            'is_active' => 'nullable',
        ]);

        $data = $request->only(['name', 'description', 'icon']);
        
        $slug = Str::slug($request->name);
        $count = Category::where('slug', 'LIKE', "{$slug}%")->withTrashed()->count();
        $data['slug'] = $count ? "{$slug}-{$count}" : $slug;
        $data['is_active'] = $request->has('is_active'); 

        // Tidak perlu lagi upload image! Langsung save!
        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', compact('category'));
    }
 
    public function update(Request $request, Category $category): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->category_id . ',category_id',
            'icon' => 'nullable|string|max:50', // Validasi Ikon
            'is_active' => 'nullable',
        ]);

        $data = $request->only(['name', 'description', 'icon']);
        
        if ($category->name !== $request->name) {
            $slug = Str::slug($request->name);
            $count = Category::where('slug', 'LIKE', "{$slug}%")->where('category_id', '!=', $category->category_id)->withTrashed()->count();
            $data['slug'] = $count ? "{$slug}-{$count}" : $slug;
        }
        
        $data['is_active'] = $request->has('is_active');
        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        // REVISI: Cek integritas data (termasuk produk yang sudah di-soft delete)
        // Agar tidak ada data yatim piatu di masa depan jika produk di-restore
        if ($category->products()->withTrashed()->count() > 0) {
             return back()->with('error', 'Gagal: Kategori ini digunakan oleh Produk (Aktif/Arsip). Silakan ganti kategori produk terkait terlebih dahulu.');
        }

        $category->delete();
        return redirect()->route('admin.categories.index')->with('success', 'Kategori dipindahkan ke sampah.');
    }

    public function restore($id): RedirectResponse
    {
        $category = Category::onlyTrashed()->findOrFail($id);
        $category->restore();

        return redirect()->route('admin.categories.index', ['status' => 'trash'])
            ->with('success', 'Kategori berhasil dipulihkan.');
    }

    public function forceDelete($id): RedirectResponse
    {
        $category = Category::onlyTrashed()->findOrFail($id);
        
        if ($category->products()->withTrashed()->count() > 0) {
             return back()->with('error', 'Gagal: Masih ada produk yang terhubung dengan kategori ini.');
        }

        // Hapus logika Storage::disk('public')->delete($category->image_path);
        
        $category->forceDelete();

        return redirect()->route('admin.categories.index', ['status' => 'trash'])
            ->with('success', 'Kategori dihapus permanen.');
    }
}