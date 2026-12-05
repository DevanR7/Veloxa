<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\Category\StoreCategoryRequest;
use App\Http\Requests\Admin\Category\UpdateCategoryRequest;
use App\Models\Category;
use App\Models\Product;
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
            new Middleware('can:delete,category', only: ['destroy', 'restore', 'forceDelete']),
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
        
        $categoryStats = Category::withTrashed()
            ->selectRaw("
                COUNT(CASE WHEN deleted_at IS NULL THEN 1 END) as all_count,
                COUNT(CASE WHEN is_active = 1 AND deleted_at IS NULL THEN 1 END) as active_count,
                COUNT(CASE WHEN is_active = 0 AND deleted_at IS NULL THEN 1 END) as inactive_count,
                COUNT(CASE WHEN deleted_at IS NOT NULL THEN 1 END) as trash_count
            ")
            ->first();

        $counts = [
            'all' => (int) ($categoryStats->all_count ?? 0),
            'active' => (int) ($categoryStats->active_count ?? 0),
            'inactive' => (int) ($categoryStats->inactive_count ?? 0),
            'trash' => (int) ($categoryStats->trash_count ?? 0),
            'total_products' => Product::whereNotNull('category_id')->count(),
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

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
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
 
    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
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
        if ($category->products()->withTrashed()->exists()) {
             return back()->with('error', 'Gagal: Kategori ini digunakan oleh Produk (Aktif/Arsip). Silakan ganti kategori produk terkait terlebih dahulu.');
        }

        $category->delete();
        return redirect()->route('admin.categories.index')->with('success', 'Kategori dipindahkan ke sampah.');
    }

    public function restore(Category $category): RedirectResponse
    {
        $category->restore();

        return redirect()->route('admin.categories.index', ['status' => 'trash'])->with('success', 'Kategori berhasil dipulihkan.');
    }

    public function forceDelete(Category $category): RedirectResponse
    {
        if ($category->products()->withTrashed()->exists()) {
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

