<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FrontController extends Controller
{
    public function index(): \Illuminate\View\View
    {
        $settings = \App\Models\Setting::getAllSettings();
        $categories = \App\Models\Category::where('is_active', true)->get();
        $brands = \App\Models\Brand::where('is_active', true)->get();
        $galleries = \App\Models\CompanyGallery::where('is_active', true)->get();
        return view('web.home', compact('settings', 'categories', 'brands', 'galleries'));
    }

    public function about(): View
    {
        $settings = Setting::getAllSettings();
        return view('web.about', compact('settings'));
    }

    public function catalog(Request $request): View
    {
        $settings = Setting::getAllSettings();
        $categories = Category::where('is_active', true)->orderBy('name')->get();
        $query = Product::with(['category', 'unit'])->where('is_active', true);
        if ($request->filled('category')) {
            $query->where('category_id', $request->category);
        }
        if ($request->filled('search')) {
            $query->where('product_name', 'like', '%' . $request->search . '%');
        }
        $products = $query->latest()->paginate(12)->appends($request->query());
        return view('web.catalog', compact('settings', 'categories', 'products'));
    }
}
