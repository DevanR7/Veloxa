@php
    $companyName = $settings['company_name'] ?? 'Trois Dinamika Sentosa';
    $companyAddress = $settings['company_address'] ?? 'Permata Batursari Blok K3 No. 15, Plamongan Indah';
    $companyCity = $settings['company_city_province'] ?? 'Semarang, Jawa Tengah';
    $companyPhone = $settings['company_phone'] ?? '081-809-550-671';
    $companyNpwp = $settings['company_npwp'] ?? '07.807.425.9-508.000';
    $cleanPhone = preg_replace('/[^0-9]/', '', $companyPhone);
    if (str_starts_with($cleanPhone, '0')) {
        $cleanPhone = '62' . substr($cleanPhone, 1);
    }
    $logoUrl = !empty($settings['company_logo_full']) && \Illuminate\Support\Facades\Storage::disk('public')->exists($settings['company_logo_full'])
        ? asset('storage/' . $settings['company_logo_full'])
        : asset('images/TDS-side-text.png');
@endphp

<footer class="bg-slate-900 text-slate-400 border-t border-slate-800 text-sm">
    <!-- Main Footer Links Section -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-5 gap-10">
            
            <!-- Column 1: Company Profile (2 spans on desktop) -->
            <div class="lg:col-span-2 space-y-4">
                <div class="flex items-center gap-3">
                    <img src="{{ $logoUrl }}" alt="{{ $companyName }}" class="h-9 w-auto max-w-[210px] object-contain" loading="lazy">
                </div>
                
                <p class="text-slate-400 text-xs sm:text-sm leading-relaxed pr-4">
                    Penyedia dan distributor resmi perkakas industri, power tools, peralatan permesinan, dan perlengkapan safety terpercaya untuk kebutuhan operasional pabrik, bengkel, kontraktor, dan instansi.
                </p>

                <div class="space-y-2 pt-2 text-xs">
                    <div class="flex items-start gap-2">
                        <span class="material-symbols-outlined text-base text-amber-500 shrink-0">location_on</span>
                        <span>{{ $companyAddress }}, {{ $companyCity }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-base text-amber-500 shrink-0">call</span>
                        <a href="https://wa.me/{{ $cleanPhone }}" target="_blank" class="hover:text-amber-400 transition-colors font-mono">
                            {{ $companyPhone }}
                        </a>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="material-symbols-outlined text-base text-amber-500 shrink-0">badge</span>
                        <span class="font-mono text-slate-500">NPWP: {{ $companyNpwp }}</span>
                    </div>
                </div>
            </div>

            <!-- Column 2: Quick Links -->
            <div class="space-y-3">
                <h4 class="text-xs font-mono font-bold uppercase tracking-wider text-white border-b border-slate-800 pb-2">
                    Navigasi Cepat
                </h4>
                <ul class="space-y-2 text-xs">
                    <li><a href="{{ route('home') }}" class="hover:text-amber-400 transition">Beranda</a></li>
                    <li><a href="{{ route('catalog') }}" class="hover:text-amber-400 transition">Katalog Produk</a></li>
                    <li><a href="{{ route('company.profile') }}" class="hover:text-amber-400 transition">Profil Perusahaan</a></li>
                    <li><a href="{{ route('about') }}" class="hover:text-amber-400 transition">Tentang Kami & Kontak</a></li>
                    <li><a href="{{ url('/client/login') }}" class="hover:text-amber-400 transition">Portal Klien B2B</a></li>
                    <li><a href="{{ url('/admin/login') }}" class="hover:text-amber-400 transition">Login Manajemen</a></li>
                </ul>
            </div>

            <!-- Column 3: Layanan & Kategori -->
            <div class="space-y-3">
                <h4 class="text-xs font-mono font-bold uppercase tracking-wider text-white border-b border-slate-800 pb-2">
                    Kategori Pilihan
                </h4>
                <ul class="space-y-2 text-xs">
                    <li><a href="{{ route('catalog', ['category' => 1]) }}" class="hover:text-amber-400 transition">Power Tools & Cordless</a></li>
                    <li><a href="{{ route('catalog') }}" class="hover:text-amber-400 transition">Hand Tools & Kunci Pas</a></li>
                    <li><a href="{{ route('catalog') }}" class="hover:text-amber-400 transition">Cutting & Grinding Tools</a></li>
                    <li><a href="{{ route('catalog') }}" class="hover:text-amber-400 transition">Alat Ukur & Presisi</a></li>
                    <li><a href="{{ route('catalog') }}" class="hover:text-amber-400 transition">Safety Equipment (K3)</a></li>
                    <li><a href="{{ route('catalog') }}" class="hover:text-amber-400 transition">Peralatan Pneumatik & Kompresor</a></li>
                </ul>
            </div>

            <!-- Column 4: Dukungan B2B & Penawaran -->
            <div class="space-y-3">
                <h4 class="text-xs font-mono font-bold uppercase tracking-wider text-white border-b border-slate-800 pb-2">
                    Layanan Pengadaan
                </h4>
                <p class="text-xs leading-relaxed text-slate-400">
                    Membutuhkan Surat Penawaran Harga (SPH), PO corporate, atau faktur pajak resmi?
                </p>
                <div class="pt-2">
                    <button type="button" class="open-rfq-modal btn-accent w-full text-xs font-bold py-2 justify-center">
                        Minta Penawaran Resmi (RFQ)
                    </button>
                </div>
                <div class="pt-1">
                    <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Halo, saya ingin konsultasi pengadaan barang B2B.') }}" target="_blank" class="w-full flex items-center justify-center gap-2 py-2 px-3 bg-slate-800 hover:bg-slate-700 text-white rounded text-xs font-semibold transition">
                        <span class="material-symbols-outlined text-sm text-emerald-400">chat</span>
                        Chat Sales Engineering
                    </a>
                </div>
            </div>

        </div>
    </div>

    <!-- Sub-footer / Copyright & Certifications -->
    <div class="bg-slate-950 border-t border-slate-800/80 py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
            <div class="flex items-center gap-2">
                <span>&copy; {{ date('Y') }} <strong class="text-slate-400">{{ $companyName }}</strong>. Seluruh Hak Cipta Dilindungi.</span>
            </div>
            <div class="flex items-center gap-4 text-slate-500 font-mono text-[11px]">
                <span>PRECISION HARDWARE</span>
                <span>•</span>
                <span>OFFICIAL DISTRIBUTOR</span>
                <span>•</span>
                <span>B2B COMPLIANCE</span>
            </div>
        </div>
    </div>
</footer>
