@extends('web.layouts.app')

@php
    $companyName = $settings['company_name'] ?? 'Trois Dinamika Sentosa';
    $companyPhone = $settings['company_phone'] ?? '081-809-550-671';
    $cleanPhone = preg_replace('/[^0-9]/', '', $companyPhone);
    if (str_starts_with($cleanPhone, '0')) {
        $cleanPhone = '62' . substr($cleanPhone, 1);
    }
    $primaryImg = $product->image_path ? asset('storage/' . $product->image_path) : null;
@endphp

@section('title', $product->product_name . ' (' . $product->product_code . ') - ' . $companyName)
@section('meta_description', 'Spesifikasi teknis, ketersediaan stok, dan penawaran resmi untuk ' . $product->product_name . '. Hubungi kami untuk penawaran harga pengadaan korporat.')

@section('content')

<!-- Breadcrumb bar -->
<div class="bg-white border-b border-slate-200 py-3 text-xs">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <nav class="flex items-center gap-2 text-slate-500 font-mono flex-wrap">
            <a href="{{ route('home') }}" class="hover:text-amber-600 transition">Beranda</a>
            <span>/</span>
            <a href="{{ route('catalog') }}" class="hover:text-amber-600 transition">Katalog</a>
            @if($product->category)
                <span>/</span>
                <a href="{{ route('catalog', ['category' => $product->category_id]) }}" class="hover:text-amber-600 transition">
                    {{ $product->category->name }}
                </a>
            @endif
            <span>/</span>
            <span class="text-slate-900 font-bold truncate max-w-xs">{{ $product->product_name }}</span>
        </nav>
    </div>
</div>

<!-- Main Detail Content -->
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
        
        <!-- Left: Image Gallery (5 cols on lg) -->
        <div class="lg:col-span-5 space-y-4">
            <!-- Main Preview Box -->
            <div class="bg-white rounded-lg border border-slate-200 p-6 flex items-center justify-center relative aspect-square overflow-hidden shadow-xs">
                @if($primaryImg)
                    <img id="main-product-image" src="{{ $primaryImg }}" alt="{{ $product->product_name }}" class="max-h-80 object-contain transition-all duration-300">
                @else
                    <div class="text-center text-slate-300 space-y-2">
                        <span class="material-symbols-outlined text-7xl">construction</span>
                        <p class="text-xs font-mono text-slate-400">Foto Produk Perkakas</p>
                    </div>
                @endif

                <span class="absolute top-3 left-3 tag-industrial text-[10px]">
                    {{ $product->brand->name ?? 'INDUSTRIAL' }}
                </span>
            </div>

            <!-- Thumbnail Selector (If multi images exist) -->
            @if($product->images && $product->images->count() > 0)
                <div class="flex items-center gap-3 overflow-x-auto pb-2">
                    @if($primaryImg)
                        <button type="button" data-img-src="{{ $primaryImg }}" class="product-thumb-btn w-16 h-16 rounded border-2 border-amber-500 ring-2 ring-amber-500 bg-white p-1 shrink-0 overflow-hidden">
                            <img src="{{ $primaryImg }}" alt="Thumbnail Utama" class="w-full h-full object-contain" loading="lazy" decoding="async">
                        </button>
                    @endif
                    @foreach($product->images as $img)
                        <button type="button" data-img-src="{{ asset('storage/' . $img->image_path) }}" class="product-thumb-btn w-16 h-16 rounded border border-slate-200 hover:border-amber-500 bg-white p-1 shrink-0 overflow-hidden transition">
                            <img src="{{ asset('storage/' . $img->image_path) }}" alt="Thumbnail {{ $loop->iteration }}" class="w-full h-full object-contain" loading="lazy" decoding="async">
                        </button>
                    @endforeach
                </div>
            @endif

            <!-- Assurance Box -->
            <div class="bg-slate-50 border border-slate-200 rounded-lg p-4 space-y-2.5 text-xs text-slate-600">
                <div class="flex items-center gap-2 text-slate-900 font-semibold">
                    <span class="material-symbols-outlined text-amber-500 text-base">verified</span>
                    <span>Jaminan Keaslian Distributor 100%</span>
                </div>
                <div class="flex items-center gap-2 text-slate-900 font-semibold">
                    <span class="material-symbols-outlined text-amber-500 text-base">local_shipping</span>
                    <span>Pengiriman Ekspedisi B2B Seluruh Indonesia</span>
                </div>
                <div class="flex items-center gap-2 text-slate-900 font-semibold">
                    <span class="material-symbols-outlined text-amber-500 text-base">receipt_long</span>
                    <span>Dokumen Faktur Pajak PPN Resmi</span>
                </div>
            </div>
        </div>

        <!-- Right: Details & RFQ Actions (7 cols on lg) -->
        <div class="lg:col-span-7 space-y-6">
            
            <!-- Product Header -->
            <div class="space-y-2 border-b border-slate-200 pb-5">
                <div class="flex items-center gap-2 flex-wrap text-xs font-mono">
                    <span class="bg-slate-900 text-white px-2 py-0.5 rounded font-bold uppercase">
                        {{ $product->brand->name ?? 'INDUSTRIAL BRAND' }}
                    </span>
                    <span class="text-slate-400">•</span>
                    <span class="text-slate-600">Kategori: {{ $product->category->name ?? 'General Tools' }}</span>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-snug">
                    {{ $product->product_name }}
                </h1>

                <div class="flex items-center gap-4 text-xs font-mono text-slate-500 pt-1">
                    <span>Kode Part / SKU: <strong class="text-slate-900">{{ $product->product_code }}</strong></span>
                    <span>•</span>
                    <span class="text-emerald-600 font-bold flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Status: Siap Suplai (Ready)
                    </span>
                </div>
            </div>

            <!-- Pricing & Inquiry Action Banner -->
            <div class="bg-slate-900 text-white rounded-lg p-6 space-y-4 shadow-sm">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-mono text-slate-400 uppercase tracking-wider block">STATUS HARGA B2B / PENGADAAN</span>
                        <div class="text-xl sm:text-2xl font-bold text-amber-400 font-mono mt-0.5">
                            Surat Penawaran Harga (SPH)
                        </div>
                    </div>
                    <span class="text-[11px] font-mono text-slate-400 bg-slate-800 px-2.5 py-1 rounded self-start sm:self-auto">
                        Harga Khusus Volume Proyek
                    </span>
                </div>

                <p class="text-xs text-slate-300 leading-relaxed font-light">
                    Untuk menjamin harga terbaik sesuai volume pembelian korporat Anda, silakan ajukan formulir RFQ atau langsung hubungi tim sales engineering kami.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <button 
                        type="button" 
                        class="open-rfq-modal btn-accent font-bold text-xs py-3 justify-center shadow-lg shadow-amber-500/20"
                        data-product-name="{{ $product->product_name }}"
                        data-product-code="{{ $product->product_code }}"
                    >
                        <span class="material-symbols-outlined text-base mr-1.5">request_quote</span>
                        Minta Penawaran Resmi
                    </button>
                    
                    <a 
                        href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Halo ' . $companyName . ', saya tertarik dengan produk: ' . $product->product_name . ' (SKU: ' . $product->product_code . '). Mohon informasi penawaran harganya.') }}" 
                        target="_blank" 
                        class="btn-secondary bg-white text-slate-900 border-white hover:bg-slate-100 font-bold text-xs py-3 justify-center"
                    >
                        <span class="material-symbols-outlined text-base mr-1.5 text-emerald-600">chat</span>
                        Chat Sales Engineering
                    </a>
                </div>
            </div>

            <!-- Technical Specifications Table -->
            <div class="space-y-3">
                <h3 class="text-sm font-mono font-bold uppercase tracking-wider text-slate-900 border-b border-slate-200 pb-2 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base text-amber-600">tune</span>
                    <span>Spesifikasi Teknis</span>
                </h3>

                <div class="border border-slate-200 rounded-lg overflow-hidden text-xs">
                    <table class="w-full text-left">
                        <tbody class="divide-y divide-slate-200 font-mono">
                            <tr class="bg-slate-50">
                                <td class="py-2.5 px-4 font-semibold text-slate-600 w-1/3">Kode SKU / Part No.</td>
                                <td class="py-2.5 px-4 font-bold text-slate-900">{{ $product->product_code }}</td>
                            </tr>
                            <tr class="bg-white">
                                <td class="py-2.5 px-4 font-semibold text-slate-600">Merek / Manufaktur</td>
                                <td class="py-2.5 px-4 font-bold text-slate-900">{{ $product->brand->name ?? '-' }}</td>
                            </tr>
                            <tr class="bg-slate-50">
                                <td class="py-2.5 px-4 font-semibold text-slate-600">Kategori Alat</td>
                                <td class="py-2.5 px-4 text-slate-900">{{ $product->category->name ?? '-' }}</td>
                            </tr>
                            <tr class="bg-white">
                                <td class="py-2.5 px-4 font-semibold text-slate-600">Satuan Satuan (Unit)</td>
                                <td class="py-2.5 px-4 text-slate-900">{{ $product->unit->name ?? 'Pcs / Unit' }}</td>
                            </tr>
                            @if($product->weight_gram)
                                <tr class="bg-slate-50">
                                    <td class="py-2.5 px-4 font-semibold text-slate-600">Berat Bersih (Net Weight)</td>
                                    <td class="py-2.5 px-4 text-slate-900">{{ number_format($product->weight_gram / 1000, 2) }} kg ({{ $product->weight_gram }} gram)</td>
                                </tr>
                            @endif
                            @if($product->length_cm || $product->width_cm || $product->height_cm)
                                <tr class="bg-white">
                                    <td class="py-2.5 px-4 font-semibold text-slate-600">Dimensi Paket (P x L x T)</td>
                                    <td class="py-2.5 px-4 text-slate-900">{{ $product->length_cm ?? '-' }} x {{ $product->width_cm ?? '-' }} x {{ $product->height_cm ?? '-' }} cm</td>
                                </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Full Description -->
            <div class="space-y-3 pt-2">
                <h3 class="text-sm font-mono font-bold uppercase tracking-wider text-slate-900 border-b border-slate-200 pb-2 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-base text-amber-600">description</span>
                    <span>Deskripsi & Fitur Produk</span>
                </h3>

                <div class="text-xs sm:text-sm text-slate-700 leading-relaxed space-y-3 font-sans">
                    @if($product->description)
                        {!! nl2br(e($product->description)) !!}
                    @else
                        <p>Peralatan berkualitas industri dengan konstruksi kokoh yang dirancang untuk performa tinggi, efisiensi kerja maksimal, dan ketahanan dalam lingkungan kerja yang berat.</p>
                    @endif
                </div>
            </div>

        </div>

    </div>

    <!-- Related Products in Category -->
    @if(isset($relatedProducts) && $relatedProducts->count() > 0)
        <div class="mt-16 pt-10 border-t border-slate-200 space-y-6">
            <div class="flex items-center justify-between">
                <h2 class="text-lg sm:text-xl font-bold text-slate-900">Produk Terkait Dalam Kategori Ini</h2>
                <a href="{{ route('catalog', ['category' => $product->category_id]) }}" class="text-xs font-bold text-amber-600 hover:underline">
                    Lihat Kategori Lengkap &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
                @foreach($relatedProducts as $rel)
                    <div class="product-card flex flex-col justify-between overflow-hidden">
                        <div>
                            <div class="relative bg-slate-50 aspect-square flex items-center justify-center p-4 border-b border-slate-100 group">
                                @if($rel->image_path)
                                    <img src="{{ asset('storage/' . $rel->image_path) }}" alt="{{ $rel->product_name }}" class="max-h-36 object-contain group-hover:scale-105 transition-transform duration-200" loading="lazy" decoding="async">
                                @else
                                    <span class="material-symbols-outlined text-4xl text-slate-300">hardware</span>
                                @endif
                                <span class="absolute top-2 left-2 tag-industrial text-[9px]">{{ $rel->brand->name ?? 'INDUSTRIAL' }}</span>
                            </div>
                            <div class="p-3 space-y-1.5">
                                <span class="text-[10px] font-mono text-slate-400">SKU: {{ $rel->product_code }}</span>
                                <h4 class="font-bold text-xs text-slate-900 line-clamp-2 hover:text-amber-600">
                                    <a href="{{ route('product.detail', $rel->slug ?: $rel->product_id) }}">
                                        {{ $rel->product_name }}
                                    </a>
                                </h4>
                            </div>
                        </div>
                        <div class="p-3 pt-0">
                            <a href="{{ route('product.detail', $rel->slug ?: $rel->product_id) }}" class="btn-secondary w-full text-center text-xs py-1.5">
                                Detail Spesifikasi
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>

@endsection
