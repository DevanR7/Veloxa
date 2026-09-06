<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:viewAny,App\Models\Category', only: ['index']),
            new Middleware('can:create,App\Models\Category', only: ['create', 'store']),
            new Middleware('can:update,category', only: ['edit', 'update', 'toggleStatus']),
            new Middleware('can:delete,category', only: ['destroy']),
        ];
    }
    
    public function index(Request $request): Response
    {
        $query = Category::query()->withCount('products'); 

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

        $categories = $query->latest()->paginate(request('per_page', 10))->withQueryString();
        
        $counts = [
            'all' => Category::count(),
            'active' => Category::where('is_active', true)->count(),
            'inactive' => Category::where('is_active', false)->count(),
            'trash' => Category::onlyTrashed()->count(),
            'total_products' => \App\Models\Product::whereNotNull('category_id')->count(),
        ];

        return Inertia::render('Categories/Index', [
            'categories' => $categories,
            'counts' => $counts,
            'filters' => $request->only(['search', 'status'])
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Categories/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name',
            'icon' => 'nullable|string|max:50',
            'is_active' => 'nullable|boolean',
        ]);

        $data = $request->only(['name', 'description', 'icon']);
        
        $slug = Str::slug($request->name);
        $count = Category::where('slug', 'LIKE', "{$slug}%")->withTrashed()->count();
        $data['slug'] = $count ? "{$slug}-{$count}" : $slug;
        $data['is_active'] = $request->boolean('is_active', true); 

        Category::create($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function edit(Category $category): Response
    {
        return Inertia::render('Categories/Edit', compact('category'));
    }
 
    public function update(Request $request, Category $category): RedirectResponse
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:categories,name,' . $category->category_id . ',category_id',
            'icon' => 'nullable|string|max:50',
            'is_active' => 'nullable|boolean',
        ]);

        $data = $request->only(['name', 'description', 'icon']);
        
        if ($category->name !== $request->name) {
            $slug = Str::slug($request->name);
            $count = Category::where('slug', 'LIKE', "{$slug}%")->where('category_id', '!=', $category->category_id)->withTrashed()->count();
            $data['slug'] = $count ? "{$slug}-{$count}" : $slug;
        }
        
        $data['is_active'] = $request->boolean('is_active', true);
        $category->update($data);

        return redirect()->route('admin.categories.index')->with('success', 'Kategori berhasil diperbarui.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->withTrashed()->count() > 0) {
             return back()->with('error', 'Gagal: Kategori ini digunakan oleh Produk (Aktif/Arsip). Silakan ganti kategori produk terkait terlebih dahulu.');
        }

        $category->delete();
        return redirect()->route('admin.categories.index')->with('success', 'Kategori dipindahkan ke sampah.');
    }

    public function restore($id): RedirectResponse
    {
        $category = Category::onlyTrashed()->findOrFail($id);
        $this->authorize('delete', $category);
        $category->restore();

        return redirect()->route('admin.categories.index', ['status' => 'trash'])->with('success', 'Kategori berhasil dipulihkan.');
    }

    public function forceDelete($id): RedirectResponse
    {
        $category = Category::onlyTrashed()->findOrFail($id);
        $this->authorize('delete', $category);
        
        if ($category->products()->withTrashed()->count() > 0) {
             return back()->with('error', 'Gagal: Masih ada produk yang terhubung dengan kategori ini.');
        }
        
        $category->forceDelete();

        return redirect()->route('admin.categories.index', ['status' => 'trash'])->with('success', 'Kategori dihapus permanen.');
    }

    public function toggleStatus(Category $category): RedirectResponse
    {
        $category->is_active = !$category->is_active;
        $category->save();

        $statusText = $category->is_active ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Kategori \"{$category->name}\" berhasil {$statusText}.");
    }
}
