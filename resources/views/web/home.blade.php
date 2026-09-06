@extends('web.layouts.app')

@php
    $companyName = $settings['company_name'] ?? 'Trois Dinamika Sentosa';
    $companyPhone = $settings['company_phone'] ?? '081-809-550-671';
    $cleanPhone = preg_replace('/[^0-9]/', '', $companyPhone);
    if (str_starts_with($cleanPhone, '0')) {
        $cleanPhone = '62' . substr($cleanPhone, 1);
    }
@endphp

@section('title', $companyName . ' - Distributor Alat Industri & Perkakas Profesional')

@section('content')

<!-- Hero Section with Industrial Pattern -->
<section class="relative bg-slate-900 text-white overflow-hidden hero-pattern-dark border-b border-slate-800 py-16 sm:py-24">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-12 items-center">
            
            <!-- Left Hero Content -->
            <div class="lg:col-span-7 space-y-6">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded bg-amber-500/10 border border-amber-500/30 text-amber-400 text-xs font-mono font-semibold uppercase tracking-wider">
                    <span class="w-2 h-2 rounded-full bg-amber-400 animate-pulse"></span>
                    <span>Heavy Duty &amp; Precision Industrial Tools</span>
                </div>

                <h1 class="text-3xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight text-white leading-tight">
                    Industrial Precision. <br>
                    <span class="text-amber-500">Unyielding Power.</span>
                </h1>

                <p class="text-slate-300 text-sm sm:text-base lg:text-lg leading-relaxed max-w-2xl font-light">
                    Solusi pengadaan perkakas teknik, *power tools*, dan perlengkapan industri berstandar internasional. Menghadirkan performa maksimal, durabilitas tinggi, dan kepatuhan pengadaan korporat B2B.
                </p>

                <div class="flex flex-wrap gap-4 pt-2">
                    <a href="{{ route('catalog') }}" class="btn-accent text-sm font-bold px-6 py-3 shadow-lg shadow-amber-500/20">
                        <span class="material-symbols-outlined text-lg mr-2">category</span>
                        Jelajahi Katalog Produk
                    </a>
                    <button type="button" class="open-rfq-modal btn-secondary text-sm font-bold px-6 py-3 border-slate-700 bg-slate-800 text-white hover:bg-slate-700 hover:border-slate-600">
                        <span class="material-symbols-outlined text-lg mr-2 text-amber-500">request_quote</span>
                        Minta Penawaran (RFQ)
                    </button>
                </div>

                <!-- Trust Badges Under Hero -->
                <div class="grid grid-cols-3 gap-4 pt-6 border-t border-slate-800 text-xs text-slate-400 font-mono">
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-amber-500 text-base">verified</span>
                        <span>100% Produk Original</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-amber-500 text-base">receipt_long</span>
                        <span>Faktur Pajak PPN Resmi</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-amber-500 text-base">local_shipping</span>
                        <span>Pengiriman Cepat B2B</span>
                    </div>
                </div>
            </div>

            <!-- Right Hero Card / Visual Container -->
            <div class="lg:col-span-5 relative">
                <div class="relative bg-slate-800/80 border border-slate-700 rounded-xl p-6 shadow-2xl backdrop-blur-xs overflow-hidden">
                    <div class="absolute -right-12 -top-12 w-48 h-48 bg-amber-500/10 rounded-full blur-3xl pointer-events-none"></div>
                    
                    <div class="flex items-center justify-between border-b border-slate-700 pb-4 mb-4">
                        <span class="font-mono text-xs text-slate-400 font-semibold tracking-wider uppercase">FEATURED EQUIPMENT</span>
                        <span class="tag-industrial">HEAVY DUTY</span>
                    </div>

                    <div class="w-full h-64 bg-slate-900 rounded-lg border border-slate-700/60 flex items-center justify-center relative overflow-hidden group">
                        @if(isset($featuredProducts) && $featuredProducts->count() > 0 && $featuredProducts->first()->image_path)
                            <img src="{{ asset('storage/' . $featuredProducts->first()->image_path) }}" alt="Featured Power Tool" class="max-h-56 object-contain p-4 group-hover:scale-105 transition-transform duration-300">
                        @else
                            <div class="text-center p-6 space-y-3">
                                <span class="material-symbols-outlined text-6xl text-amber-500/80">hardware</span>
                                <p class="text-xs font-mono text-slate-400">Rotary Hammer & Cordless Drill Series</p>
                            </div>
                        @endif
                        <div class="absolute bottom-3 left-3 bg-slate-900/90 border border-slate-700 px-3 py-1.5 rounded text-[11px] font-mono text-amber-400">
                            High Torque • Brushless Motor
                        </div>
                    </div>

                    <div class="mt-4 space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="font-bold text-white text-base">Industrial Power Solutions</h3>
                                <p class="text-xs text-slate-400">Solusi perkakas untuk manufaktur, perbengkelan, dan proyek sipil.</p>
                            </div>
                        </div>
                        <a href="{{ route('catalog') }}" class="w-full flex items-center justify-center gap-2 py-2 bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold rounded text-xs transition">
                            <span>Lihat Seluruh Koleksi Perkakas</span>
                            <span class="material-symbols-outlined text-sm">arrow_forward</span>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    </div>
</section>

<!-- Brand Partners Marquee Strip -->
<section class="py-8 bg-white border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <h3 class="text-[11px] font-mono font-bold uppercase tracking-widest text-slate-400 text-center mb-6">
            DISTRIBUTOR RESMI BRAND PERKAKAS TERNAMA
        </h3>
        
        <div class="flex items-center justify-center sm:justify-between gap-8 flex-wrap opacity-70 hover:opacity-100 transition-opacity">
            @if(isset($brands) && $brands->count() > 0)
                @foreach($brands->take(6) as $brand)
                    <div class="flex items-center gap-2 px-4 py-2 bg-slate-50 border border-slate-200 rounded text-slate-800 font-extrabold text-sm tracking-wider uppercase font-mono">
                        {{ $brand->name }}
                    </div>
                @endforeach
            @else
                <span class="font-mono text-sm font-extrabold text-slate-700">BOSCH</span>
                <span class="font-mono text-sm font-extrabold text-slate-700">MAKITA</span>
                <span class="font-mono text-sm font-extrabold text-slate-700">DEWALT</span>
                <span class="font-mono text-sm font-extrabold text-slate-700">MILWAUKEE</span>
                <span class="font-mono text-sm font-extrabold text-slate-700">HILTI</span>
                <span class="font-mono text-sm font-extrabold text-slate-700">STANLEY</span>
            @endif
        </div>
    </div>
</section>

<!-- Featured Categories Grid -->
<section class="py-16 bg-slate-50 border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-10 gap-4">
            <div>
                <span class="text-xs font-mono font-bold uppercase tracking-wider text-amber-600">KATEGORI PRODUK</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">Kategori Alat & Perlengkapan Industri</h2>
                <p class="text-slate-600 text-xs sm:text-sm mt-1">Pilih kategori untuk menemukan spesifikasi perkakas yang Anda butuhkan.</p>
            </div>
            <a href="{{ route('catalog') }}" class="text-xs font-bold text-amber-600 hover:text-amber-700 flex items-center gap-1">
                <span>Semua Kategori</span>
                <span class="material-symbols-outlined text-sm">arrow_forward</span>
            </a>
        </div>

        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
            @if(isset($categories) && $categories->count() > 0)
                @foreach($categories->take(6) as $category)
                    <a href="{{ route('catalog', ['category' => $category->category_id]) }}" class="group bg-white p-5 rounded-lg border border-slate-200 hover:border-amber-500 hover:shadow-md transition-all flex flex-col items-center text-center">
                        <div class="w-14 h-14 rounded-full bg-slate-100 group-hover:bg-amber-500 text-slate-700 group-hover:text-slate-950 flex items-center justify-center mb-3 transition-colors">
                            <span class="material-symbols-outlined text-2xl">
                                {{ $category->icon ?: 'handyman' }}
                            </span>
                        </div>
                        <h4 class="font-bold text-xs sm:text-sm text-slate-900 group-hover:text-amber-600 transition-colors line-clamp-1">
                            {{ $category->name }}
                        </h4>
                        <span class="text-[11px] font-mono text-slate-400 mt-1">
                            {{ $category->products_count ?? $category->products()->count() }} Produk
                        </span>
                    </a>
                @endforeach
            @else
                <!-- Fallback Category Cards -->
                @php
                    $fallbackCats = [
                        ['name' => 'Power Tools', 'icon' => 'electric_bolt'],
                        ['name' => 'Hand Tools', 'icon' => 'handyman'],
                        ['name' => 'Cutting Tools', 'icon' => 'content_cut'],
                        ['name' => 'Alat Ukur / Presisi', 'icon' => 'straighten'],
                        ['name' => 'Safety Gear K3', 'icon' => 'health_and_safety'],
                        ['name' => 'Pneumatik & Kompresor', 'icon' => 'air'],
                    ];
                @endphp
                @foreach($fallbackCats as $cat)
                    <a href="{{ route('catalog') }}" class="group bg-white p-5 rounded-lg border border-slate-200 hover:border-amber-500 hover:shadow-md transition-all flex flex-col items-center text-center">
                        <div class="w-14 h-14 rounded-full bg-slate-100 group-hover:bg-amber-500 text-slate-700 group-hover:text-slate-950 flex items-center justify-center mb-3 transition-colors">
                            <span class="material-symbols-outlined text-2xl">{{ $cat['icon'] }}</span>
                        </div>
                        <h4 class="font-bold text-xs sm:text-sm text-slate-900 group-hover:text-amber-600 transition-colors">
                            {{ $cat['name'] }}
                        </h4>
                        <span class="text-[11px] font-mono text-slate-400 mt-1">Katalog Siap</span>
                    </a>
                @endforeach
            @endif
        </div>

    </div>
</section>

<!-- Featured & New Arrivals Products Grid -->
<section class="py-16 bg-white border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        <div class="flex flex-col md:flex-row md:items-end justify-between mb-10 gap-4">
            <div>
                <span class="text-xs font-mono font-bold uppercase tracking-wider text-amber-600">PRODUK UNGGULAN &amp; TERBARU</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">Peralatan Industri Berkualitas Tinggi</h2>
                <p class="text-slate-600 text-xs sm:text-sm mt-1">Koleksi perkakas teknik siap suplai dengan spesifikasi teruji di lapangan.</p>
            </div>
            <a href="{{ route('catalog') }}" class="btn-secondary text-xs font-bold flex items-center gap-1">
                <span>Buka Katalog Lengkap</span>
                <span class="material-symbols-outlined text-sm">arrow_forward</span>
            </a>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            @if(isset($featuredProducts) && $featuredProducts->count() > 0)
                @foreach($featuredProducts as $product)
                    <div class="product-card flex flex-col justify-between overflow-hidden">
                        <div>
                            <!-- Card Image -->
                            <div class="relative bg-slate-50 aspect-square flex items-center justify-center p-4 border-b border-slate-100 overflow-hidden group">
                                @if($product->image_path)
                                    <img src="{{ asset('storage/' . $product->image_path) }}" alt="{{ $product->product_name }}" class="max-h-40 object-contain group-hover:scale-105 transition-transform duration-200" loading="lazy" decoding="async">
                                @else
                                    <span class="material-symbols-outlined text-5xl text-slate-300">image</span>
                                @endif
                                
                                <span class="absolute top-2.5 left-2.5 tag-industrial text-[10px]">
                                    {{ $product->brand->name ?? 'INDUSTRIAL' }}
                                </span>
                            </div>

                            <!-- Card Body -->
                            <div class="p-4 space-y-2">
                                <div class="flex items-center justify-between text-[11px] font-mono text-slate-400">
                                    <span>SKU: {{ $product->product_code }}</span>
                                    <span class="text-emerald-600 font-semibold">Ready Stock</span>
                                </div>

                                <h3 class="font-bold text-sm text-slate-900 line-clamp-2 hover:text-amber-600 transition">
                                    <a href="{{ route('product.detail', $product->slug ?: $product->product_id) }}">
                                        {{ $product->product_name }}
                                    </a>
                                </h3>

                                <p class="text-xs text-slate-500 line-clamp-2">
                                    {{ $product->description ?: 'Peralatan perkakas teknik bermutu tinggi untuk kebutuhan industri dan bengkel modern.' }}
                                </p>
                            </div>
                        </div>

                        <!-- Card Footer -->
                        <div class="p-4 pt-0">
                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                <div>
                                    <span class="text-[10px] text-slate-400 uppercase font-mono block">Penawaran</span>
                                    <span class="text-xs font-bold text-amber-600">Hubungi Sales / B2B</span>
                                </div>
                                <button 
                                    type="button" 
                                    class="open-rfq-modal btn-primary text-xs py-1.5 px-3 font-medium"
                                    data-product-name="{{ $product->product_name }}"
                                    data-product-code="{{ $product->product_code }}"
                                >
                                    Minta SPH
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            @else
                <!-- Fallback Demo Product Cards -->
                @php
                    $demoProducts = [
                        ['code' => 'DWT-DCD996', 'brand' => 'DEWALT', 'name' => 'Dewalt 20V MAX XR Brushless 3-Speed Hammer Drill', 'desc' => 'High power brushless motor delivering up to 820 UWO for demanding applications.'],
                        ['code' => 'BSH-GWS900', 'brand' => 'BOSCH', 'name' => 'Bosch GWS 900-100 Professional Angle Grinder', 'desc' => 'High grinding and cutting performance with 900W motor and ergonomic grip.'],
                        ['code' => 'MKT-DHR242', 'brand' => 'MAKITA', 'name' => 'Makita DHR242Z 18V Cordless Rotary Hammer SDS-Plus', 'desc' => '3-mode operation with efficient brushless motor and anti-vibration technology.'],
                        ['code' => 'MLW-M18FPD', 'brand' => 'MILWAUKEE', 'name' => 'Milwaukee M18 FUEL Gen 3 Heavy Duty Percussion Drill', 'desc' => 'Extreme torque up to 135 Nm for the toughest heavy-duty industrial fastening.'],
                    ];
                @endphp
                @foreach($demoProducts as $dp)
                    <div class="product-card flex flex-col justify-between overflow-hidden">
                        <div>
                            <div class="relative bg-slate-50 aspect-square flex items-center justify-center p-4 border-b border-slate-100">
                                <span class="material-symbols-outlined text-5xl text-amber-500">construction</span>
                                <span class="absolute top-2.5 left-2.5 tag-industrial text-[10px]">{{ $dp['brand'] }}</span>
                            </div>
                            <div class="p-4 space-y-2">
                                <div class="flex items-center justify-between text-[11px] font-mono text-slate-400">
                                    <span>SKU: {{ $dp['code'] }}</span>
                                    <span class="text-emerald-600 font-semibold">Tersedia</span>
                                </div>
                                <h3 class="font-bold text-sm text-slate-900 line-clamp-2">
                                    <a href="{{ route('catalog') }}">{{ $dp['name'] }}</a>
                                </h3>
                                <p class="text-xs text-slate-500 line-clamp-2">{{ $dp['desc'] }}</p>
                            </div>
                        </div>
                        <div class="p-4 pt-0">
                            <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                                <div>
                                    <span class="text-[10px] text-slate-400 uppercase font-mono block">Status</span>
                                    <span class="text-xs font-bold text-amber-600">Surat Penawaran</span>
                                </div>
                                <button type="button" class="open-rfq-modal btn-primary text-xs py-1.5 px-3 font-medium" data-product-name="{{ $dp['name'] }}" data-product-code="{{ $dp['code'] }}">
                                    Minta SPH
                                </button>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>

    </div>
</section>

<!-- Value Proposition & Why Choose Us -->
<section class="py-16 bg-slate-50 border-b border-slate-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center max-w-3xl mx-auto mb-12">
            <span class="text-xs font-mono font-bold uppercase tracking-wider text-amber-600">KEUNGGULAN LAYANAN KAMI</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">Mengapa Memilih Kami Sebagai Mitra Suplai?</h2>
            <p class="text-slate-600 text-xs sm:text-sm mt-2">
                Kami memahami standar ketat industri manufaktur dan konstruksi: keaslian produk, kepastian stok, dan kecepatan layanan pengadaan.
            </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
            <!-- Card 1 -->
            <div class="bg-white p-6 rounded-lg border border-slate-200 space-y-3">
                <div class="w-12 h-12 rounded bg-amber-50 text-amber-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-2xl">verified</span>
                </div>
                <h3 class="font-bold text-base text-slate-900">Garansi & Keaslian Resmi</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Seluruh unit didukung oleh jaminan keaslian distributor dan garansi pabrikan resmi untuk keamanan investasi Anda.
                </p>
            </div>

            <!-- Card 2 -->
            <div class="bg-white p-6 rounded-lg border border-slate-200 space-y-3">
                <div class="w-12 h-12 rounded bg-amber-50 text-amber-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-2xl">inventory_2</span>
                </div>
                <h3 class="font-bold text-base text-slate-900">Stok Siap & Terpusat</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Manajemen inventaris modern dengan ribuan SKU perkakas siap kirim untuk menjaga kelancaran operasional kerja.
                </p>
            </div>

            <!-- Card 3 -->
            <div class="bg-white p-6 rounded-lg border border-slate-200 space-y-3">
                <div class="w-12 h-12 rounded bg-amber-50 text-amber-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-2xl">receipt_long</span>
                </div>
                <h3 class="font-bold text-base text-slate-900">Faktur Pajak &amp; Legalitas B2B</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Transaksi transparan dengan penerbitan E-Faktur PPN, Purchase Order resmi, dan dokumen kepatuhan administrasi.
                </p>
            </div>

            <!-- Card 4 -->
            <div class="bg-white p-6 rounded-lg border border-slate-200 space-y-3">
                <div class="w-12 h-12 rounded bg-amber-50 text-amber-600 flex items-center justify-center">
                    <span class="material-symbols-outlined text-2xl">engineering</span>
                </div>
                <h3 class="font-bold text-base text-slate-900">Konsultasi Sales Engineering</h3>
                <p class="text-xs text-slate-600 leading-relaxed">
                    Tim teknis berpengalaman yang siap membantu memilih spesifikasi perkakas paling presisi dan efisien untuk proyek Anda.
                </p>
            </div>
        </div>
    </div>
</section>

<!-- Company Stats Bar -->
<section class="py-12 bg-slate-900 text-white border-b border-slate-800">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="grid grid-cols-2 md:grid-cols-4 gap-8 text-center divide-y md:divide-y-0 md:divide-x divide-slate-800">
            <div class="p-4 space-y-1">
                <span class="text-3xl sm:text-4xl font-extrabold font-mono text-amber-500">1,500+</span>
                <p class="text-xs text-slate-400 uppercase tracking-wider font-mono">SKU Produk Aktif</p>
            </div>
            <div class="p-4 space-y-1">
                <span class="text-3xl sm:text-4xl font-extrabold font-mono text-amber-500">500+</span>
                <p class="text-xs text-slate-400 uppercase tracking-wider font-mono">Klien B2B Terlayani</p>
            </div>
            <div class="p-4 space-y-1">
                <span class="text-3xl sm:text-4xl font-extrabold font-mono text-amber-500">99.8%</span>
                <p class="text-xs text-slate-400 uppercase tracking-wider font-mono">Ketepatan Pengiriman</p>
            </div>
            <div class="p-4 space-y-1">
                <span class="text-3xl sm:text-4xl font-extrabold font-mono text-amber-500">10+</span>
                <p class="text-xs text-slate-400 uppercase tracking-wider font-mono">Tahun Pengalaman</p>
            </div>
        </div>
    </div>
</section>

<!-- Call to Action Banner -->
<section class="py-16 bg-amber-500 text-slate-950">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col md:flex-row items-center justify-between gap-8">
        <div class="space-y-2 text-center md:text-left">
            <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight">
                Butuh Surat Penawaran Harga (SPH) Untuk Proyek Anda?
            </h2>
            <p class="text-sm font-medium text-slate-900 max-w-xl">
                Hubungi tim sales kami untuk mendapatkan diskon korporat, jadwal ketersediaan stok, dan termin pembayaran B2B.
            </p>
        </div>
        <div class="flex items-center gap-3 shrink-0 flex-wrap justify-center">
            <button type="button" class="open-rfq-modal btn-primary bg-slate-950 text-white hover:bg-slate-900 text-sm font-bold px-6 py-3">
                Buat Permintaan Penawaran
            </button>
            <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Halo ' . $companyName . ', saya ingin konsultasi kebutuhan perkakas industri.') }}" target="_blank" class="btn-secondary bg-white text-slate-950 border-white hover:bg-slate-100 text-sm font-bold px-6 py-3">
                Chat WhatsApp Sales
            </a>
        </div>
    </div>
</section>

@endsection
