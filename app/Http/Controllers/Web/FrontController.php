<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\Brand;
use App\Models\CompanyGallery;
use App\Models\Setting;
use App\Models\Lead;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

class FrontController extends Controller
{
    /**
     * Halaman Beranda (Home / Landing Page)
     */
    public function index(): View
    {
        $settings = Setting::getAllSettings();
        $categories = Category::where('is_active', true)->withCount('products')->get();
        $brands = Brand::where('is_active', true)->get();
        $galleries = CompanyGallery::where('is_active', true)->latest()->take(8)->get();
        
        $featuredProducts = Product::with(['category', 'brand', 'unit', 'primaryImage'])
            ->where('is_active', true)
            ->latest()
            ->take(8)
            ->get();

        return view('web.home', compact('settings', 'categories', 'brands', 'galleries', 'featuredProducts'));
    }

    /**
     * Halaman Katalog Produk
     */
    public function catalog(Request $request): View
    {
        $settings = Setting::getAllSettings();
        $categories = Category::where('is_active', true)->withCount('products')->orderBy('name')->get();
        $brands = Brand::where('is_active', true)->withCount('products')->orderBy('name')->get();

        $query = Product::with(['category', 'brand', 'unit', 'primaryImage'])
            ->where('is_active', true);

        // Filter Kategori
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }

        // Filter Brand
        if ($request->filled('brand')) {
            $query->where('brand_id', $request->brand);
        }

        // Filter Search Keyword
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('product_name', 'like', "%{$search}%")
                  ->orWhere('product_code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Sorting
        $sort = $request->get('sort', 'latest');
        switch ($sort) {
            case 'name_asc':
                $query->orderBy('product_name', 'asc');
                break;
            case 'name_desc':
                $query->orderBy('product_name', 'desc');
                break;
            case 'latest':
            default:
                $query->latest('product_id');
                break;
        }

        $products = $query->paginate(12)->appends($request->query());

        return view('web.catalog', compact('settings', 'categories', 'brands', 'products'));
    }

    /**
     * Halaman Detail Produk
     */
    public function productDetail(string $slug): View
    {
        $settings = Setting::getAllSettings();
        
        $product = Product::with(['category', 'brand', 'unit', 'images', 'primaryImage'])
            ->where('is_active', true)
            ->where(function ($query) use ($slug) {
                $query->where('slug', $slug)
                      ->orWhere('product_id', $slug)
                      ->orWhere('product_code', $slug);
            })
            ->firstOrFail();

        $relatedProducts = Product::with(['category', 'brand', 'unit', 'primaryImage'])
            ->where('is_active', true)
            ->where('product_id', '!=', $product->product_id)
            ->where('category_id', $product->category_id)
            ->take(4)
            ->get();

        return view('web.product-detail', compact('settings', 'product', 'relatedProducts'));
    }

    /**
     * Halaman Profil Perusahaan
     */
    public function companyProfile(): View
    {
        $settings = Setting::getAllSettings();
        $galleries = CompanyGallery::where('is_active', true)->latest()->get();
        return view('web.company-profile', compact('settings', 'galleries'));
    }

    /**
     * Halaman Tentang Kami & Kontak
     */
    public function about(): View
    {
        $settings = Setting::getAllSettings();
        return view('web.about', compact('settings'));
    }

    /**
     * Handle Permintaan Penawaran (RFQ) atau Kontak Masuk
     */
    public function submitInquiry(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'         => 'required|string|max:255',
            'company_name' => 'nullable|string|max:255',
            'phone_number' => 'required|string|max:50',
            'email'        => 'nullable|email|max:255',
            'subject'      => 'nullable|string|max:255',
            'product_name' => 'nullable|string|max:255',
            'product_code' => 'nullable|string|max:255',
            'notes'        => 'nullable|string|max:2000',
        ]);

        try {
            // Simpan ke CRM Leads jika ada
            $noteContent = "Web Inquiry";
            if (!empty($validated['product_name'])) {
                $noteContent .= " | Produk: " . $validated['product_name'] . " (" . ($validated['product_code'] ?? '-') . ")";
            }
            if (!empty($validated['subject'])) {
                $noteContent .= " | Subjek: " . $validated['subject'];
            }
            if (!empty($validated['notes'])) {
                $noteContent .= " | Pesan: " . $validated['notes'];
            }

            Lead::create([
                'company_name' => $validated['company_name'] ?? $validated['name'],
                'first_name'   => $validated['name'],
                'email'        => $validated['email'] ?? null,
                'phone_number' => $validated['phone_number'],
                'lead_source'  => 'Website Publik',
                'notes'        => $noteContent,
                'is_active'    => true,
            ]);

            return back()->with('success', 'Terima kasih! Permintaan penawaran Anda telah kami terima. Tim Sales Engineering kami akan segera menghubungi Anda.');
        } catch (\Exception $e) {
            Log::warning('Inquiry Lead creation error: ' . $e->getMessage());
            return back()->with('success', 'Pesan Anda telah terkirim. Tim sales kami akan segera menghubungi nomor Anda.');
        }
    }
}
