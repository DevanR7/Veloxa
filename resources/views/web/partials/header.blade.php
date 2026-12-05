@php
    $companyName = $settings['company_name'] ?? 'Trois Dinamika Sentosa';
    $companyPhone = $settings['company_phone'] ?? '081-809-550-671';
    $cleanPhone = preg_replace('/[^0-9]/', '', $companyPhone);
    if (str_starts_with($cleanPhone, '0')) {
        $cleanPhone = '62' . substr($cleanPhone, 1);
    }
    $logoUrl = !empty($settings['company_logo_full']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($settings['company_logo_full'])
        ? asset('storage/' . $settings['company_logo_full'])
        : asset('images/TDS-side-text.png');
@endphp

<!-- Top Notification / Info Bar with Relocated CTAs -->
<div class="bg-slate-950 text-slate-400 text-xs border-b border-slate-800/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-2 flex flex-col md:flex-row justify-between items-center gap-2">
        
        <!-- Left: Operating Hours & Official Info -->
        <div class="flex items-center gap-3 flex-wrap justify-center md:justify-start">
            <span class="flex items-center gap-1 text-slate-300">
                <span class="material-symbols-outlined text-sm text-amber-500">verified</span>
                <span>Distributor Resmi Alat Industri &amp; Perkakas Teknik</span>
            </span>
            <span class="hidden lg:inline-block text-slate-700">•</span>
            <span class="hidden lg:flex items-center gap-1 text-slate-500">
                <span class="material-symbols-outlined text-sm">schedule</span>
                <span>Senin - Sabtu: 08:00 - 17:00 WIB</span>
            </span>
        </div>

        <!-- Right: Relocated Quick CTAs & Portal Links -->
        <div class="flex items-center gap-3 flex-wrap justify-center md:justify-end">
            <!-- WhatsApp Hotline -->
            <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Halo ' . $companyName . ', saya ingin konsultasi kebutuhan produk industri.') }}" target="_blank" class="flex items-center gap-1 text-slate-300 hover:text-amber-400 transition-colors font-medium">
                <span class="material-symbols-outlined text-sm text-emerald-400">call</span>
                <span class="font-mono">{{ $companyPhone }}</span>
            </a>

            <span class="text-slate-800">|</span>

            <!-- Top Penawaran (RFQ) Button -->
            <button type="button" class="open-rfq-modal bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-bold px-2.5 py-1 rounded flex items-center gap-1 transition shadow-xs">
                <span class="material-symbols-outlined text-xs">request_quote</span>
                <span>Minta Penawaran (RFQ)</span>
            </button>

            <span class="text-slate-800">|</span>

            <!-- Portal Links -->
            <div class="flex items-center gap-2">
                <a href="{{ url('/client/login') }}" class="hover:text-amber-400 text-xs font-semibold px-2 py-0.5 rounded bg-slate-900 hover:bg-slate-800 text-slate-300 border border-slate-800 transition">
                    Portal Klien B2B
                </a>
                <a href="{{ url('/admin/login') }}" class="hover:text-white text-xs text-slate-400 hover:underline">
                    Admin
                </a>
            </div>
        </div>

    </div>
</div>

<!-- Main Sticky Header (Spacious & Single-Line Menu) -->
<header class="sticky top-0 z-40 bg-slate-900/95 backdrop-blur border-b border-slate-800 text-white shadow-md">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between h-20 gap-6">
            
            <!-- Brand Logo with Smart Fallback -->
            <a href="{{ route('home') }}" class="flex items-center group shrink-0" title="{{ $companyName }}">
                <img 
                    src="{{ $logoUrl }}" 
                    alt="{{ $companyName }}" 
                    class="h-8 sm:h-9 w-auto max-w-[210px] object-contain transition-transform duration-200 group-hover:scale-105"
                    loading="eager"
                >
            </a>

            <!-- Desktop Navigation Links (Clean Single-Line Whitespace-Nowrap) -->
            <nav class="hidden md:flex items-center gap-6 lg:gap-8 text-sm font-semibold whitespace-nowrap shrink-0">
                <a href="{{ route('home') }}" class="nav-link-item {{ request()->routeIs('home') ? 'active text-amber-400 font-bold' : 'text-slate-300 hover:text-amber-400' }}">
                    Beranda
                </a>
                <a href="{{ route('catalog') }}" class="nav-link-item {{ request()->routeIs('catalog*') ? 'active text-amber-400 font-bold' : 'text-slate-300 hover:text-amber-400' }}">
                    Katalog Produk
                </a>
                <a href="{{ route('company.profile') }}" class="nav-link-item {{ request()->routeIs('company.profile') ? 'active text-amber-400 font-bold' : 'text-slate-300 hover:text-amber-400' }}">
                    Profil Perusahaan
                </a>
                <a href="{{ route('about') }}" class="nav-link-item {{ request()->routeIs('about') ? 'active text-amber-400 font-bold' : 'text-slate-300 hover:text-amber-400' }}">
                    Tentang &amp; Kontak
                </a>
            </nav>

            <!-- Right: Symmetrical Search Box -->
            <div class="hidden sm:flex items-center gap-3 shrink-0">
                <form action="{{ route('catalog') }}" method="GET" class="relative flex items-center">
                    @if(request('category')) <input type="hidden" name="category" value="{{ request('category') }}"> @endif
                    @if(request('brand')) <input type="hidden" name="brand" value="{{ request('brand') }}"> @endif
                    
                    <div class="relative flex items-center w-48 lg:w-60 focus-within:w-64 transition-all duration-300">
                        <span class="material-symbols-outlined absolute left-3 text-slate-400 text-base pointer-events-none">
                            search
                        </span>
                        <input 
                            type="text" 
                            name="search" 
                            value="{{ request('search') }}"
                            placeholder="Cari produk / SKU..." 
                            class="w-full bg-slate-800/90 border border-slate-700/80 text-white placeholder-slate-400 text-xs rounded-full pl-9 pr-7 py-2 focus:outline-none focus:ring-1 focus:ring-amber-500 focus:border-amber-500 focus:bg-slate-950 font-sans transition-all"
                        >
                        @if(request('search'))
                            <a href="{{ route('catalog') }}" class="absolute right-2.5 text-slate-400 hover:text-white transition" title="Hapus pencarian">
                                <span class="material-symbols-outlined text-sm">close</span>
                            </a>
                        @endif
                    </div>
                </form>
            </div>

            <!-- Mobile Hamburger Button -->
            <div class="flex md:hidden items-center gap-2">
                <button type="button" id="mobile-menu-btn" class="p-2 rounded text-slate-300 hover:bg-slate-800 focus:outline-none" aria-label="Buka Menu">
                    <span class="material-symbols-outlined text-2xl">menu</span>
                </button>
            </div>

        </div>
    </div>

    <!-- Mobile Navigation Menu (Drawer / Dropdown) -->
    <div id="mobile-menu" class="hidden md:hidden border-t border-slate-800 bg-slate-900 px-4 pt-4 pb-6 space-y-4 shadow-xl">
        <form action="{{ route('catalog') }}" method="GET" class="relative">
            <div class="relative flex items-center w-full">
                <span class="material-symbols-outlined absolute left-3 text-slate-400 text-lg pointer-events-none">
                    search
                </span>
                <input 
                    type="text" 
                    name="search" 
                    value="{{ request('search') }}"
                    placeholder="Cari perkakas atau SKU..." 
                    class="w-full bg-slate-800 border border-slate-700 text-white placeholder-slate-400 text-sm rounded-lg pl-10 pr-4 py-2.5 focus:ring-1 focus:ring-amber-500 focus:border-amber-500 font-sans"
                >
            </div>
        </form>

        <div class="flex flex-col space-y-1.5 text-sm font-semibold">
            <a href="{{ route('home') }}" class="px-3 py-2 rounded-md transition {{ request()->routeIs('home') ? 'bg-amber-500/10 text-amber-400 font-bold border-l-2 border-amber-500' : 'text-slate-300 hover:bg-slate-800' }}">
                Beranda
            </a>
            <a href="{{ route('catalog') }}" class="px-3 py-2 rounded-md transition {{ request()->routeIs('catalog*') ? 'bg-amber-500/10 text-amber-400 font-bold border-l-2 border-amber-500' : 'text-slate-300 hover:bg-slate-800' }}">
                Katalog Produk
            </a>
            <a href="{{ route('company.profile') }}" class="px-3 py-2 rounded-md transition {{ request()->routeIs('company.profile') ? 'bg-amber-500/10 text-amber-400 font-bold border-l-2 border-amber-500' : 'text-slate-300 hover:bg-slate-800' }}">
                Profil Perusahaan
            </a>
            <a href="{{ route('about') }}" class="px-3 py-2 rounded-md transition {{ request()->routeIs('about') ? 'bg-amber-500/10 text-amber-400 font-bold border-l-2 border-amber-500' : 'text-slate-300 hover:bg-slate-800' }}">
                Tentang &amp; Kontak
            </a>
        </div>

        <div class="pt-3 border-t border-slate-800 grid grid-cols-2 gap-2">
            <button type="button" class="open-rfq-modal btn-secondary bg-slate-800 border-slate-700 text-white w-full text-center text-xs justify-center py-2.5">
                Minta Penawaran
            </button>
            <a href="https://wa.me/{{ $cleanPhone }}" target="_blank" class="btn-accent w-full text-center text-xs justify-center py-2.5">
                Hubungi WA
            </a>
        </div>
    </div>
</header>
