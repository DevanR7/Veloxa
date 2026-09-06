<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductReviewRequest;
use App\Http\Requests\Admin\UpdateProductReviewRequest;
use App\Models\ProductReview;
use App\Models\Product;
use App\Models\Client;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;

class ProductReviewController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware('can:viewAny,App\Models\ProductReview', only: ['index']),
            new Middleware('can:create,App\Models\ProductReview', only: ['create', 'store']),
            new Middleware('can:update,product_review', only: ['edit', 'update', 'toggleVisibility']),
            new Middleware('can:delete,product_review', only: ['destroy']),
        ];
    }

    public function index(Request $request)
    {
        $status = $request->get('status', 'all');
        $rating = $request->get('rating');
        $search = $request->get('search');
        $productId = $request->get('product_id');

        $query = ProductReview::with([
            'product:product_id,product_name',
            'client:client_id,client_name'
        ]);

        // 1. Filter Tab Visibilitas / Status
        if ($status === 'visible') {
            $query->where('is_visible', true);
        } elseif ($status === 'hidden') {
            $query->where('is_visible', false);
        }

        // 2. Filter Rating (1-5)
        if ($request->filled('rating')) {
            $query->where('rating', (int) $rating);
        }

        // 3. Filter Produk Spesifik
        if ($request->filled('product_id')) {
            $query->where('product_id', $productId);
        }

        // 4. Pencarian Teks Terkumpul (Grouped OR Condition)
        if ($request->filled('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('reviewer_name', 'like', "%{$search}%")
                  ->orWhere('comment', 'like', "%{$search}%")
                  ->orWhereHas('product', function ($sq) use ($search) {
                      $sq->where('product_name', 'like', "%{$search}%");
                  })
                  ->orWhereHas('client', function ($cq) use ($search) {
                      $cq->where('client_name', 'like', "%{$search}%");
                  });
            });
        }

        $perPage = $request->get('per_page', 10);
        $reviews = $query->latest()->paginate($perPage)->withQueryString();

        // 5. Agregasi Statistik / Metrik Ringkasan ERP
        $totalCount = ProductReview::count();
        $visibleCount = ProductReview::where('is_visible', true)->count();
        $hiddenCount = ProductReview::where('is_visible', false)->count();
        $avgRating = round((float) (ProductReview::where('is_visible', true)->avg('rating') ?: 0), 1);

        $counts = [
            'all'        => $totalCount,
            'visible'    => $visibleCount,
            'hidden'     => $hiddenCount,
            'avg_rating' => $avgRating,
            'star_5'     => ProductReview::where('rating', 5)->count(),
            'star_4'     => ProductReview::where('rating', 4)->count(),
            'star_3'     => ProductReview::where('rating', 3)->count(),
            'star_2'     => ProductReview::where('rating', 2)->count(),
            'star_1'     => ProductReview::where('rating', 1)->count(),
        ];

        return Inertia::render('ProductReviews/Index', [
            'reviews'  => $reviews,
            'counts'   => $counts,
            'products' => Product::select('product_id', 'product_name')->orderBy('product_name')->get(),
            'filters'  => [
                'status'     => $status,
                'rating'     => $rating,
                'search'     => $search,
                'product_id' => $productId,
            ],
        ]);
    }

    public function create()
    {
        return Inertia::render('ProductReviews/Create', [
            'products' => Product::select('product_id', 'product_name')->orderBy('product_name')->get(),
            'clients'  => Client::select('client_id', 'client_name')->orderBy('client_name')->get(),
        ]);
    }

    public function store(StoreProductReviewRequest $request)
    {
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('product-reviews', 'public');
            $validated['image_path'] = '/storage/' . $path;
        }

        $validated['is_visible'] = $request->boolean('is_visible', true);

        ProductReview::create($validated);

        return redirect()->route('admin.product-reviews.index')
            ->with('success', 'Ulasan produk baru berhasil ditambahkan.');
    }

    public function edit(ProductReview $productReview)
    {
        return Inertia::render('ProductReviews/Edit', [
            'review'   => $productReview->load(['product:product_id,product_name', 'client:client_id,client_name']),
            'products' => Product::select('product_id', 'product_name')->orderBy('product_name')->get(),
            'clients'  => Client::select('client_id', 'client_name')->orderBy('client_name')->get(),
        ]);
    }

    public function update(UpdateProductReviewRequest $request, ProductReview $productReview)
    {
        $validated = $request->validated();

        if ($request->hasFile('image')) {
            if ($productReview->image_path) {
                $oldPath = str_replace('/storage/', '', $productReview->image_path);
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
            }
            $path = $request->file('image')->store('product-reviews', 'public');
            $validated['image_path'] = '/storage/' . $path;
        }

        if (isset($validated['is_visible'])) {
            $validated['is_visible'] = $request->boolean('is_visible');
        }

        $productReview->update($validated);

        return redirect()->route('admin.product-reviews.index')
            ->with('success', 'Ulasan produk berhasil diperbarui.');
    }

    public function toggleVisibility(ProductReview $productReview)
    {
        $newStatus = !$productReview->is_visible;
        $productReview->update([
            'is_visible' => $newStatus,
        ]);

        $msg = $newStatus 
            ? 'Ulasan produk berhasil dipublikasikan.' 
            : 'Ulasan produk berhasil disembunyikan dari publik.';

        return back()->with('success', $msg);
    }

    public function destroy(ProductReview $productReview)
    {
        if ($productReview->image_path) {
            $oldPath = str_replace('/storage/', '', $productReview->image_path);
            if (Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
        }

        $productReview->delete();

        return back()->with('success', 'Ulasan produk berhasil dihapus secara permanen.');
    }
}
