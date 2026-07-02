<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    
    <title>@yield('title', config('app.name')) - Client Portal</title>

    <link rel="icon" href="{{ asset('images/TDS-favicon.png') }}" type="image/png">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">

    <script>
        if (localStorage.getItem('color-theme') === 'dark' || (!('color-theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark')
        }
    </script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const sidebarWrapper = document.querySelector('.sidebar-scroll-wrapper');
            if (sidebarWrapper) {
                const scrollPos = localStorage.getItem('client-sidebar-scroll-pos');
                if (scrollPos) sidebarWrapper.scrollTop = parseInt(scrollPos, 10);
                sidebarWrapper.addEventListener('scroll', function() {
                    localStorage.setItem('client-sidebar-scroll-pos', sidebarWrapper.scrollTop);
                });
            }
        });
    </script>

    <!-- Midtrans Snap.js -->
    <script src="{{ config('midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}" data-client-key="{{ config('midtrans.client_key') }}"></script>

    @vite(["resources/css/client/app.css", "resources/js/client/app.js"])
</head>

<body x-data class="bg-gray-50 dark:bg-gray-900 font-sans antialiased text-gray-800 dark:text-gray-200 transition-colors duration-300">

    {{-- 1. SIDEBAR (FIXED LEFT) --}}
    {{-- PERBAIKAN: Gunakan h-[100dvh] agar tidak tertutup bar Chrome --}}
    <aside id="logo-sidebar" 
           class="fixed top-0 left-0 z-40 w-64 h-[100dvh] transition-transform -translate-x-full sm:translate-x-0 bg-white border-r border-gray-200 dark:bg-gray-800 dark:border-gray-700 flex flex-col shadow-sm" 
           aria-label="Sidebar">
        
        <div class="h-16 flex items-center px-6 border-b border-gray-100 dark:border-gray-700 flex-shrink-0">
            <a href="{{ route('client.dashboard') }}" class="flex items-center gap-3 w-full group">
                <div class="flex items-center justify-center w-10 h-10 flex-shrink-0 bg-skybrand-800 dark:bg-skybrand-600 rounded-xl shadow-sm transition-opacity duration-300 group-hover:opacity-80">
                    <x-application-logo class="w-6 h-6 object-contain text-white" />
                </div>
                <div class="flex flex-col min-w-0">
                    <span class="text-base font-bold text-gray-900 dark:text-white leading-none truncate">Trois Dinamika</span>
                    <span class="text-[10px] uppercase tracking-widest text-skybrand-600 dark:text-skybrand-400 mt-1 transition-colors truncate">Portal Klien</span>
                </div>
            </a>
        </div>

        <div class="flex-1 overflow-y-auto px-3 py-4 no-scrollbar sidebar-scroll-wrapper">
            @include('client.layouts.partials.sidebar-links')
        </div>

        {{-- PERBAIKAN: Tambah Padding Bawah (pb-6) di HP agar profile tidak tenggelam di bar Navigasi OS --}}
        <div class="p-4 pb-6 sm:pb-4 border-t border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800/50 flex-shrink-0">
            <div x-data="{ open: false }" class="relative">
                <button @click="open = !open" type="button" class="flex items-center gap-3 w-full hover:bg-gray-200 dark:hover:bg-gray-700 p-2 rounded-lg transition-colors text-left group">
                    <div class="relative w-9 h-9 overflow-hidden bg-skybrand-100 rounded-full dark:bg-skybrand-900/50 ring-2 ring-skybrand-200 dark:ring-skybrand-800 group-hover:ring-skybrand-400 transition-all">
                        <span class="absolute w-auto h-auto text-skybrand-700 dark:text-skybrand-300 font-bold top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 text-sm">
                             {{ substr(auth()->guard('client')->user()->client_name ?? 'C', 0, 1) }}
                        </span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-sm font-bold text-gray-900 truncate dark:text-white group-hover:text-skybrand-600 transition-colors">
                            {{ auth()->guard('client')->user()->client_name ?? 'Client' }}
                        </p>
                        <div class="text-[9px] font-bold tracking-widest uppercase mt-0.5 flex items-center gap-1 text-green-600 dark:text-green-400">
                            <span class="material-icons-round text-[10px]">verified</span> Verified Client
                        </div>
                    </div>
                    <span class="material-icons-round text-gray-400 text-lg group-hover:text-gray-600 dark:group-hover:text-gray-200 transition-colors">unfold_more</span>
                </button>

                <div x-show="open" @click.away="open = false" x-transition class="absolute bottom-full left-0 w-full mb-2 bg-white divide-y divide-gray-100 rounded-lg shadow-xl dark:bg-gray-700 dark:divide-gray-600 border border-gray-200 dark:border-gray-600 z-50 overflow-hidden" style="display: none;">
                    <ul class="py-1 text-sm text-gray-700 dark:text-gray-200">
                        <li>
                            <a href="{{ route('client.profile.edit') }}" class="flex items-center gap-2 px-4 py-2.5 hover:bg-gray-100 dark:hover:bg-gray-600 dark:hover:text-white">
                                <span class="material-icons-round text-lg text-gray-400">person</span> Pengaturan Akun
                            </a>
                        </li>
                    </ul>
                    <div class="py-1">
                        <form action="{{ route('client.logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="flex w-full items-center gap-2 px-4 py-2.5 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30 dark:text-red-400 transition-colors text-left">
                                <span class="material-icons-round text-lg">logout</span> Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </aside>

    {{-- 2. CONTENT AREA --}}
    <div class="sm:ml-64 transition-all duration-300">
        
        {{-- Navbar --}}
        <nav class="sticky top-0 z-40 h-16 bg-white/80 backdrop-blur-md border-b border-gray-200 dark:bg-gray-800/80 dark:border-gray-700 transition-all duration-300">
            <div class="h-full px-4 md:px-6 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button data-drawer-target="logo-sidebar" data-drawer-toggle="logo-sidebar" aria-controls="logo-sidebar" type="button" class="inline-flex items-center p-2 text-sm text-gray-500 rounded-lg sm:hidden hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-200 dark:text-gray-400 dark:hover:bg-gray-700 dark:focus:ring-gray-600">
                        <span class="sr-only">Open sidebar</span>
                        <span class="material-icons-round text-2xl">menu</span>
                    </button>
                    <div class="font-bold text-lg text-gray-800 dark:text-gray-100 truncate max-w-[200px] sm:max-w-md md:ml-2">
                        @yield('title')
                    </div>
                </div>

                <div class="flex items-center gap-2 sm:gap-4">
                    {{-- Clock Component --}}
                    <div x-data="realtimeClock" class="hidden md:flex flex-col items-end leading-tight text-right select-none">
                        <span class="text-sm font-bold text-gray-800 dark:text-gray-100 tabular-nums tracking-tight" x-text="time">--:--</span>
                        <span class="text-[10px] font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wide" x-text="date">...</span>
                    </div>
                    <div class="hidden md:block h-8 w-px bg-gray-200 dark:bg-gray-700"></div>

                    {{-- ============================================================== --}}
                    {{-- WIDGET PENGUMUMAN (ANNOUNCEMENTS) DENGAN ALPINEJS --}}
                    {{-- ============================================================== --}}
                    <div x-data="{ 
                            isOpen: false, 
                            loading: false, 
                            items: [], 
                            count: 0,
                            init() { this.fetchAnnouncements(); },
                            fetchAnnouncements() {
                                this.loading = true;
                                fetch('{{ route('client.api.announcements') }}')
                                     .then(res => res.json())
                                     .then(data => {
                                         this.items = data.data;
                                         this.count = data.count;
                                         this.loading = false;
                                     })
                                     .catch(err => { console.error(err); this.loading = false; });
                            }
                        }" 
                         class="relative">
                        
                        {{-- Tombol Lonceng --}}
                        <button @click="isOpen = !isOpen" type="button" class="relative group flex items-center justify-center w-10 h-10 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-skybrand-600 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-white transition-colors focus:outline-none">
                            <span class="material-icons-round text-[22px] group-hover:animate-wiggle">notifications</span>
                            {{-- Notifikasi Merah berkedip jika ada pengumuman --}}
                            <span x-show="count > 0" style="display: none;" class="absolute top-2 right-2 flex h-2.5 w-2.5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-red-500 border-2 border-white dark:border-gray-800"></span>
                            </span>
                        </button>

                        {{-- Dropdown Modal Pengumuman --}}
                        {{-- FIX PERBAIKAN: Gunakan fixed sm:absolute inset-x-4 top-16 agar Card center & responsive di HP --}}
                        <div x-show="isOpen" @click.away="isOpen = false" 
                             x-transition:enter="transition ease-out duration-200" 
                             x-transition:enter-start="opacity-0 scale-95" 
                             x-transition:enter-end="opacity-100 scale-100" 
                             x-transition:leave="transition ease-in duration-75" 
                             x-transition:leave-start="opacity-100 scale-100" 
                             x-transition:leave-end="opacity-0 scale-95" 
                             class="fixed sm:absolute inset-x-4 top-16 sm:inset-x-auto sm:top-auto sm:right-0 sm:mt-2 w-auto sm:w-96 bg-white rounded-xl shadow-2xl dark:bg-gray-800 border border-gray-200 dark:border-gray-700 z-[60] overflow-hidden" style="display: none;">
                            
                            {{-- Header --}}
                            <div class="px-4 py-3 bg-gray-50 dark:bg-gray-700/50 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center">
                                <h3 class="font-bold text-sm text-gray-900 dark:text-white flex items-center gap-2">
                                    <span class="material-icons-round text-skybrand-600 dark:text-skybrand-400 text-lg">campaign</span> Pengumuman
                                </h3>
                                <span x-show="count > 0" class="bg-skybrand-100 text-skybrand-800 text-[10px] font-bold px-2 py-0.5 rounded-full dark:bg-skybrand-900/50 dark:text-skybrand-300" x-text="count + ' Baru'"></span>
                            </div>

                            {{-- Body (Scrollable) --}}
                            <div class="max-h-[350px] overflow-y-auto custom-scrollbar p-2">
                                {{-- Loading Skeleton --}}
                                <div x-show="loading" class="space-y-3 p-2">
                                    <div class="animate-pulse flex space-x-4">
                                        <div class="rounded-full bg-gray-200 dark:bg-gray-700 h-8 w-8"></div>
                                        <div class="flex-1 space-y-2 py-1"><div class="h-2 bg-gray-200 dark:bg-gray-700 rounded w-3/4"></div><div class="h-2 bg-gray-200 dark:bg-gray-700 rounded w-5/6"></div></div>
                                    </div>
                                </div>

                                {{-- Data List --}}
                                <template x-if="!loading && items.length > 0">
                                    <ul class="space-y-1">
                                        <template x-for="item in items" :key="item.id">
                                            <li>
                                                <div class="block px-3 py-3 hover:bg-gray-50 dark:hover:bg-gray-700/50 rounded-lg transition-colors border border-transparent hover:border-gray-200 dark:hover:border-gray-600">
                                                    <div class="flex justify-between items-start mb-1">
                                                        <h4 class="text-sm font-bold text-gray-900 dark:text-white" x-text="item.title"></h4>
                                                        <span class="text-[10px] font-medium text-gray-500 whitespace-nowrap ml-2" x-text="item.date"></span>
                                                    </div>
                                                    <p class="text-xs text-gray-600 dark:text-gray-400 line-clamp-3 leading-relaxed" x-text="item.content"></p>
                                                    <div class="mt-2">
                                                        <span x-show="item.type === 'targeted'" class="inline-block px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-widest bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300">Pesan Khusus</span>
                                                        <span x-show="item.type === 'broadcast'" class="inline-block px-1.5 py-0.5 rounded text-[9px] font-bold uppercase tracking-widest bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">Info Umum</span>
                                                    </div>
                                                </div>
                                            </li>
                                        </template>
                                    </ul>
                                </template>

                                {{-- Empty State --}}
                                <div x-show="!loading && items.length === 0" class="px-4 py-8 text-center opacity-60">
                                    <span class="material-icons-round text-4xl text-gray-400 mb-2">check_circle_outline</span>
                                    <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Belum ada pengumuman.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    {{-- TOMBOL BANTUAN GLOBAL KLIEN --}}
                    <button @click="$dispatch('open-client-help')" type="button" class="group flex items-center justify-center p-2 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-skybrand-600 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-skybrand-400 focus:outline-none transition-colors w-10 h-10" title="Bantuan Halaman Ini">
                        <span class="material-icons-round text-xl transform transition-transform duration-300 group-hover:scale-110">help_outline</span>
                    </button>

                    {{-- Theme Switcher --}}
                    <button @click="$store.theme.toggle()" type="button" class="group flex items-center justify-center p-2 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-skybrand-600 dark:text-gray-400 dark:hover:bg-gray-700 focus:outline-none transition-colors w-10 h-10">
                        <span x-show="!$store.theme.dark" class="material-icons-round text-xl transform transition-transform duration-300 group-hover:rotate-12">dark_mode</span>
                        <span x-show="$store.theme.dark" style="display: none;" class="material-icons-round text-xl text-yellow-400 transform transition-transform duration-300 group-hover:rotate-90">light_mode</span>
                    </button>
                </div>
            </div>
        </nav>
        
        {{-- Main Content Canvas --}}
        <main class="p-4 md:p-6 app-canvas min-h-[calc(100vh-4rem)] flex flex-col">
            
            <div class="hidden md:flex justify-end items-center mb-6 w-full">
                <div class="flex gap-2">@yield('actions')</div>
            </div>
            
            {{-- Tombol Mobile akan tampil di bawah, sementara tombol desktop di atas akan sembunyi --}}
            <div class="md:hidden mb-4 flex justify-end">@yield('actions')</div>

            <div class="flex-1">
                @yield('content')
            </div>
            
            <footer class="mt-10 text-center text-xs text-gray-400 dark:text-gray-500 pb-4">
                 Copyright © {{ date('Y') }} - {{ config('app.name') }}. All rights reserved.
            </footer>
        </main>

    </div>
</div> 
<x-ui.client-help />

    <script>
        window.laravelFlash = [];
        @if(session('success')) window.laravelFlash.push({ type: 'success', message: @json(session('success')) }); @endif
        @if(session('error'))   window.laravelFlash.push({ type: 'error',   message: @json(session('error')) });   @endif
        @if(session('warning')) window.laravelFlash.push({ type: 'warning', message: @json(session('warning')) }); @endif
    </script>

      {{-- GLOBAL AJAX ERROR STATE TEMPLATE --}}
    <script>
        window.getAjaxErrorHtml = function(retryAction = 'fetchData(activeTab)') {
            return `
            <div class="flex flex-col items-center justify-center py-16 px-4 text-center animate-pulse-fast">
                <div class="w-16 h-16 bg-red-50 dark:bg-red-900/20 text-red-500 rounded-full flex items-center justify-center mb-5 shadow-inner border border-red-100 dark:border-red-800/50">
                    <span class="material-icons-round text-3xl">cloud_off</span>
                </div>
                <h5 class="text-base font-bold text-gray-900 dark:text-white mb-2">Gagal Memuat Data</h5>
                <p class="text-sm text-gray-500 dark:text-gray-400 max-w-sm mb-6 leading-relaxed">Terjadi gangguan saat mengambil data dari server. Silakan periksa koneksi internet Anda atau coba muat ulang kembali.</p>
                <button type="button" @click="${retryAction}" class="inline-flex items-center px-5 py-2.5 bg-white border border-gray-300 rounded-lg shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-100 dark:bg-gray-800 dark:border-gray-600 dark:hover:bg-gray-700 dark:focus:ring-gray-700 text-sm font-medium text-gray-700 dark:text-gray-300 transition-all group">
                    <span class="material-icons-round text-[18px] mr-2 text-gray-500 group-hover:text-blue-600 transition-colors">refresh</span> Muat Ulang Tab
                </button>
            </div>`;
        };
    </script>

    @stack('scripts')
</body>
</html>