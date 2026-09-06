@extends('web.layouts.app')

@php
    $companyName = $settings['company_name'] ?? 'Trois Dinamika Sentosa';
    $companyPhone = $settings['company_phone'] ?? '081-809-550-671';
    $cleanPhone = preg_replace('/[^0-9]/', '', $companyPhone);
    if (str_starts_with($cleanPhone, '0')) {
        $cleanPhone = '62' . substr($cleanPhone, 1);
    }
@endphp

@section('title', 'Katalog Produk Perkakas & Peralatan Industri - ' . $companyName)
@section('meta_description', 'Jelajahi katalog lengkap perkakas teknik, power tools, cutting tools, dan perlengkapan industri berstandar kualitas internasional.')

@section('content')

<!-- Header Banner -->
<div class="bg-slate-900 text-white py-10 border-b border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <!-- Breadcrumbs -->
                <nav class="flex items-center gap-2 text-xs font-mono text-slate-400 mb-2">
                    <a href="{{ route('home') }}" class="hover:text-amber-400 transition">Beranda</a>
                    <span>/</span>
                    <span class="text-amber-500">Katalog Produk</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight">Katalog Perkakas &amp; Alat Industri</h1>
                <p class="text-xs sm:text-sm text-slate-400 mt-1">Menampilkan perlengkapan teknik dan perkakas resmi siap suplai untuk industri Anda.</p>
            </div>
            
            <div class="flex items-center gap-3">
                <button type="button" class="open-rfq-modal btn-accent text-xs font-bold py-2.5">
                    <span class="material-symbols-outlined text-sm mr-1.5">request_quote</span>
                    Minta Penawaran Massal
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Main Catalog Content -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="grid grid-cols-1 lg:grid-cols-4 gap-8">
        
        <!-- Filter Sidebar -->
        <aside class="space-y-6">
            
            <!-- Filter Box -->
            <div class="bg-white p-5 rounded-lg border border-slate-200 shadow-xs space-y-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-xs font-mono font-bold uppercase tracking-wider text-slate-900 flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-base text-amber-600">tune</span>
                        <span>Filter Produk</span>
                    </h3>
                    @if(request()->hasAny(['category', 'brand', 'search', 'sort']))
                        <a href="{{ route('catalog') }}" class="text-[11px] font-mono text-rose-600 hover:underline">
                            Reset Filter
                        </a>
                    @endif
                </div>

                <!-- Search Input in Sidebar -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Pencarian Kata Kunci</label>
                    <form action="{{ route('catalog') }}" method="GET" class="relative">
                        @if(request('category')) <input type="hidden" name="category" value="{{ request('category') }}"> @endif
                        @if(request('brand')) <input type="hidden" name="brand" value="{{ request('brand') }}"> @endif
                        <input 
                            type="text" 
                            name="search" 
                            value="{{ request('search') }}" 
                            placeholder="Cari nama / SKU..."
                            class="w-full bg-slate-50 border border-slate-300 text-slate-900 text-xs rounded pl-8 pr-3 py-2 focus:ring-amber-500 focus:border-amber-500 font-sans"
                        >
                        <span class="material-symbols-outlined absolute left-2.5 top-2 text-slate-400 text-base">search</span>
                    </form>
                </div>

                <!-- Category Filter -->
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-2">Kategori Produk</label>
                    <div class="space-y-1.5 max-h-56 overflow-y-auto pr-1">
                        <a 
                            href="{{ route('catalog', array_merge(request()->except('category', 'page'), [])) }}" 
                            class="flex items-center justify-between text-xs px-2.5 py-1.5 rounded transition {{ !request('category') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:bg-slate-100' }}"
                        >
                            <span>Semua Kategori</span>
                        </a>
                        @if(isset($categories) && $categories->count() > 0)
                            @foreach($categories as $cat)
                                <a 
                                    href="{{ route('catalog', array_merge(request()->except('category', 'page'), ['category' => $cat->category_id])) }}" 
                                    class="flex items-center justify-between text-xs px-2.5 py-1.5 rounded transition {{ request('category') == $cat->category_id ? 'bg-amber-500 text-slate-950 font-bold' : 'text-slate-600 hover:bg-slate-100' }}"
                                >
                                    <span class="line-clamp-1">{{ $cat->name }}</span>
                                    <span class="text-[10px] font-mono opacity-70">{{ $cat->products_count ?? $cat->products()->count() }}</span>
                                </a>
                            @endforeach
                        @endif
                    </div>
                </div>

                <!-- Brand Filter -->
                @if(isset($brands) && $brands->count() > 0)
                    <div class="border-t border-slate-100 pt-4">
                        <label class="block text-xs font-semibold text-slate-700 mb-2">Merek / Brand</label>
                        <div class="space-y-1.5 max-h-48 overflow-y-auto pr-1">
                            <a 
                                href="{{ route('catalog', array_merge(request()->except('brand', 'page'), [])) }}" 
                                class="flex items-center justify-between text-xs px-2.5 py-1.5 rounded transition {{ !request('brand') ? 'bg-slate-900 text-white font-bold' : 'text-slate-600 hover:bg-slate-100' }}"
                            >
                                <span>Semua Brand</span>
                            </a>
                            @foreach($brands as $brand)
                                <a 
                                    href="{{ route('catalog', array_merge(request()->except('brand', 'page'), ['brand' => $brand->brand_id])) }}" 
                                    class="flex items-center justify-between text-xs px-2.5 py-1.5 rounded transition {{ request('brand') == $brand->brand_id ? 'bg-amber-500 text-slate-950 font-bold' : 'text-slate-600 hover:bg-slate-100' }}"
                                >
                                    <span>{{ $brand->name }}</span>
                                    <span class="text-[10px] font-mono opacity-70">{{ $brand->products()->count() }}</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- B2B Assistance Help Box in Sidebar -->
                <div class="border-t border-slate-100 pt-4 bg-slate-50 -mx-5 -mb-5 p-5 rounded-b-lg text-xs space-y-2">
                    <span class="font-bold text-slate-900 block">Tidak menemukan tipe perkakas?</span>
                    <p class="text-slate-500 text-[11px] leading-relaxed">
                        Kami dapat membantu sourcing khusus untuk kode part dan brand spesifik.
                    </p>
                    <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Halo, saya mencari produk industri khusus yang tidak ada di katalog.') }}" target="_blank" class="text-xs font-bold text-amber-600 hover:underline flex items-center gap-1">
                        <span>Hubungi Procurement Support</span>
                        <span class="material-symbols-outlined text-sm">arrow_forward</span>
                    </a>
                </div>

            </div>

        </aside>

        <!-- Product Grid Area (3 columns on lg) -->
        <main class="lg:col-span-3 space-y-6">
            
            <!-- Controls Bar: Item count & Sort -->
            <div class="bg-white p-4 rounded-lg border border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs">
                <div class="text-slate-600 font-mono">
                    Menampilkan <strong class="text-slate-900">{{ $products->total() }}</strong> produk industri
                    @if(request('search'))
                        untuk kata kunci <span class="bg-amber-100 text-amber-800 px-2 py-0.5 rounded font-bold">"{{ request('search') }}"</span>
                    @endif
                </div>

                <div class="flex items-center gap-2">
                    <label class="text-slate-500 font-medium">Urutkan:</label>
                    <form action="{{ route('catalog') }}" method="GET" id="sort-form">
                        @if(request('category')) <input type="hidden" name="category" value="{{ request('category') }}"> @endif
                        @if(request('brand')) <input type="hidden" name="brand" value="{{ request('brand') }}"> @endif
                        @if(request('search')) <input type="hidden" name="search" value="{{ request('search') }}"> @endif
                        <select 
                            name="sort" 
                            onchange="document.getElementById('sort-form').submit()" 
                            class="bg-slate-50 border border-slate-300 rounded text-xs px-2.5 py-1.5 text-slate-700 focus:ring-amber-500 focus:border-amber-500"
                        >
                            <option value="latest" {{ request('sort', 'latest') == 'latest' ? 'selected' : '' }}>Terbaru</option>
                            <option value="name_asc" {{ request('sort') == 'name_asc' ? 'selected' : '' }}>Nama Produk (A-Z)</option>
                            <option value="name_desc" {{ request('sort') == 'name_desc' ? 'selected' : '' }}>Nama Produk (Z-A)</option>
                        </select>
                    </form>
                </div>
            </div>

            <!-- Product Grid -->
            @if($products->count() > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                    @foreach($products as $product)
                        <div class="product-card flex flex-col justify-between overflow-hidden">
                            <div>
                                <!-- Image & Tags -->
                                <div class="relative bg-slate-50 aspect-square flex items-center justify-center p-4 border-b border-slate-100 group">
                                    @if($product->image_path)
                                        <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->product_name }}" class="max-h-44 object-contain group-hover:scale-105 transition-transform duration-200" loading="lazy" decoding="async">
                                    @else
                                        <span class="material-symbols-outlined text-5xl text-slate-300">hardware</span>
                                    @endif
                                    
                                    <span class="absolute top-2.5 left-2.5 tag-industrial text-[10px]">
                                        {{ $product->brand->name ?? 'INDUSTRIAL' }}
                                    </span>
                                </div>

                                <!-- Information -->
                                <div class="p-4 space-y-2">
                                    <div class="flex items-center justify-between text-[11px] font-mono text-slate-400">
                                        <span>SKU: {{ $product->product_code }}</span>
                                        <span class="text-emerald-600 font-semibold">{{ $product->category->name ?? 'Teknik' }}</span>
                                    </div>

                                    <h3 class="font-bold text-sm text-slate-900 line-clamp-2 hover:text-amber-600 transition">
                                        <a href="{{ route('product.detail', $product->slug ?: $product->product_id) }}">
                                            {{ $product->product_name }}
                                        </a>
                                    </h3>

                                    <p class="text-xs text-slate-500 line-clamp-2 leading-relaxed">
                                        {{ $product->description ?: 'Spesifikasi industri dengan durabilitas dan standar performa tinggi.' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Footer Card -->
                            <div class="p-4 pt-0">
                                <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                    <a href="{{ route('product.detail', $product->slug ?: $product->product_id) }}" class="text-xs font-semibold text-slate-600 hover:text-amber-600 transition">
                                        Lihat Spesifikasi &rarr;
                                    </a>
                                    <button 
                                        type="button" 
                                        class="open-rfq-modal btn-accent text-xs py-1.5 px-3 font-bold"
                                        data-product-name="{{ $product->product_name }}"
                                        data-product-code="{{ $product->product_code }}"
                                    >
                                        Minta SPH
                                    </button>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="pt-6">
                    {{ $products->links() }}
                </div>
            @else
                <!-- Empty State -->
                <div class="bg-white p-12 rounded-lg border border-slate-200 text-center space-y-4">
                    <div class="w-16 h-16 rounded-full bg-amber-50 text-amber-600 flex items-center justify-center mx-auto">
                        <span class="material-symbols-outlined text-3xl">search_off</span>
                    </div>
                    <h3 class="text-lg font-bold text-slate-900">Produk Tidak Ditemukan</h3>
                    <p class="text-xs text-slate-500 max-w-md mx-auto">
                        Tidak ada produk yang cocok dengan kriteria pencarian atau filter yang dipilih. Silakan coba kata kunci lain atau hubungi sales kami.
                    </p>
                    <div class="pt-2">
                        <a href="{{ route('catalog') }}" class="btn-primary text-xs">
                            Lihat Semua Produk
                        </a>
                    </div>
                </div>
            @endif

        </main>

    </div>
</div>

@endsection
