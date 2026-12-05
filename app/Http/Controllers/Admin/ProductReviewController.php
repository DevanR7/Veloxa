<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductReview\StoreProductReviewRequest;
use App\Http\Requests\Admin\ProductReview\UpdateProductReviewRequest;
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
            new Middleware('can:update,productReview', only: ['edit', 'update', 'toggleVisibility']),
            new Middleware('can:delete,productReview', only: ['destroy']),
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

        // 5. Agregasi Statistik / Metrik Ringkasan ERP (1 Kueri Efisien)
        $stats = ProductReview::selectRaw("
            COUNT(*) as total_count,
            COUNT(CASE WHEN is_visible = 1 THEN 1 END) as visible_count,
            COUNT(CASE WHEN is_visible = 0 THEN 1 END) as hidden_count,
            AVG(CASE WHEN is_visible = 1 THEN rating END) as avg_rating,
            COUNT(CASE WHEN rating = 5 THEN 1 END) as star_5,
            COUNT(CASE WHEN rating = 4 THEN 1 END) as star_4,
            COUNT(CASE WHEN rating = 3 THEN 1 END) as star_3,
            COUNT(CASE WHEN rating = 2 THEN 1 END) as star_2,
            COUNT(CASE WHEN rating = 1 THEN 1 END) as star_1
        ")->first();

        $counts = [
            'all'        => (int) ($stats->total_count ?? 0),
            'visible'    => (int) ($stats->visible_count ?? 0),
            'hidden'     => (int) ($stats->hidden_count ?? 0),
            'avg_rating' => round((float) ($stats->avg_rating ?? 0), 1),
            'star_5'     => (int) ($stats->star_5 ?? 0),
            'star_4'     => (int) ($stats->star_4 ?? 0),
            'star_3'     => (int) ($stats->star_3 ?? 0),
            'star_2'     => (int) ($stats->star_2 ?? 0),
            'star_1'     => (int) ($stats->star_1 ?? 0),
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

        // 1. Tangani opsi hapus gambar tanpa mengunggah berkas baru
        if ($request->boolean('delete_image')) {
            if ($productReview->image_path) {
                $oldPath = str_replace('/storage/', '', $productReview->image_path);
                if (Storage::disk('public')->exists($oldPath)) {
                    Storage::disk('public')->delete($oldPath);
                }
                $validated['image_path'] = null;
            }
        }

        // 2. Tangani unggah gambar baru (menggantikan gambar lama jika ada)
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
