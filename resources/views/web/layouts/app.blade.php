<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    
    <!-- Dynamic SEO Meta Tags -->
    <title>@yield('title', ($settings['company_name'] ?? 'Trois Dinamika Sentosa') . ' - Distributor Alat Industri & Perkakas Profesional')</title>
    <meta name="description" content="@yield('meta_description', 'Distributor resmi terpercaya untuk perkakas industri, power tools, peralatan teknik, dan perlengkapan safety kualitas terbaik untuk kebutuhan B2B dan proyek konstruksi.')">
    <meta name="keywords" content="@yield('meta_keywords', 'alat industri, perkakas teknik, power tools, distributor perkakas, b2b tools, dewalt, makita, bosch, hilti, semarang')">
    <link rel="canonical" href="{{ url()->current() }}">

    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="@yield('title', ($settings['company_name'] ?? 'Trois Dinamika Sentosa') . ' - Distributor Alat Industri & Perkakas')">
    <meta property="og:description" content="@yield('meta_description', 'Distributor resmi perkakas industri & power tools berkualitas tinggi.')">
    <meta property="og:image" content="@yield('og_image', asset('images/og-default.jpg'))">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('title', ($settings['company_name'] ?? 'Trois Dinamika Sentosa'))">
    <meta name="twitter:description" content="@yield('meta_description', 'Distributor resmi perkakas industri & power tools berkualitas tinggi.')">

    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="/favicon.ico">

    <!-- Google Fonts & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:ital,wght@0,300..900;1,300..900&family=JetBrains+Mono:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">

    <!-- Vite Assets -->
    @vite(['resources/css/web/app.css', 'resources/js/web/app.js'])

    @stack('styles')
</head>
<body class="min-h-screen flex flex-col bg-slate-50 text-slate-900 selection:bg-amber-500 selection:text-white">

    <!-- Top Alert / Flash Messages -->
    @if(session('success'))
        <div class="alert-box bg-emerald-600 text-white px-4 py-3 shadow-md relative z-50">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-xl">check_circle</span>
                    <span class="text-sm font-medium">{{ session('success') }}</span>
                </div>
                <button type="button" class="dismiss-alert text-white/80 hover:text-white">
                    <span class="material-symbols-outlined text-lg">close</span>
                </button>
            </div>
        </div>
    @endif

    @if(session('error'))
        <div class="alert-box bg-rose-600 text-white px-4 py-3 shadow-md relative z-50">
            <div class="max-w-7xl mx-auto flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-xl">error</span>
                    <span class="text-sm font-medium">{{ session('error') }}</span>
                </div>
                <button type="button" class="dismiss-alert text-white/80 hover:text-white">
                    <span class="material-symbols-outlined text-lg">close</span>
                </button>
            </div>
        </div>
    @endif

    <!-- Main Header -->
    @include('web.partials.header')

    <!-- Main Content Container with Smooth Entry Animation -->
    <main class="flex-grow animate-page-enter">
        @yield('content')
    </main>

    <!-- RFQ / Minta Penawaran Modal -->
    @include('web.partials.rfq-modal')

    <!-- Main Footer -->
    @include('web.partials.footer')

    @php
        $companyName = $settings['company_name'] ?? 'Trois Dinamika Sentosa';
        $companyPhone = $settings['company_phone'] ?? '081-809-550-671';
        $cleanPhone = preg_replace('/[^0-9]/', '', $companyPhone);
        if (str_starts_with($cleanPhone, '0')) {
            $cleanPhone = '62' . substr($cleanPhone, 1);
        }
    @endphp

    <!-- Floating WhatsApp Quick Button -->
    <aside aria-label="WhatsApp Hotline" class="fixed bottom-6 right-6 z-40 flex items-center gap-2 group">
        <span class="hidden sm:inline-block bg-slate-900 text-white text-xs font-semibold py-1.5 px-3 rounded-full shadow-lg border border-slate-800 opacity-0 group-hover:opacity-100 transition-opacity duration-200 pointer-events-none">
            Chat WhatsApp Sales
        </span>
        <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Halo ' . $companyName . ', saya ingin konsultasi kebutuhan perkakas industri.') }}" target="_blank" class="w-12 h-12 rounded-full bg-emerald-500 hover:bg-emerald-400 text-white flex items-center justify-center shadow-xl shadow-emerald-500/30 transition-transform duration-200 hover:scale-110 relative" title="Chat WhatsApp Sales">
            <span class="material-symbols-outlined text-2xl">chat</span>
            <span class="absolute -top-0.5 -right-0.5 w-3 h-3 rounded-full bg-amber-400 border-2 border-white animate-pulse"></span>
        </a>
    </aside>

    @stack('scripts')
</body>
</html>
