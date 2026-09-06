@extends('web.layouts.app')

@php
    $companyName = $settings['company_name'] ?? 'Trois Dinamika Sentosa';
    $companyOwner = $settings['company_owner'] ?? 'Tjen, Djan Sen';
    $companyAddress = $settings['company_address'] ?? 'Permata Batursari Blok K3 No. 15, Plamongan Indah';
    $companyCity = $settings['company_city_province'] ?? 'Semarang, Jawa Tengah';
    $companyNpwp = $settings['company_npwp'] ?? '07.807.425.9-508.000';
    $companyPhone = $settings['company_phone'] ?? '081-809-550-671';
    $cleanPhone = preg_replace('/[^0-9]/', '', $companyPhone);
    if (str_starts_with($cleanPhone, '0')) {
        $cleanPhone = '62' . substr($cleanPhone, 1);
    }
@endphp

@section('title', 'Profil Perusahaan - ' . $companyName)
@section('meta_description', 'Profil lengkap ' . $companyName . ', distributor resmi perkakas industri, peralatan teknik mesin, dan perlengkapan keselamatan kerja B2B.')

@section('content')

<!-- Header Banner -->
<div class="bg-slate-900 text-white py-14 border-b border-slate-800 hero-pattern-dark">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl space-y-3">
            <nav class="flex items-center gap-2 text-xs font-mono text-slate-400 mb-2">
                <a href="{{ route('home') }}" class="hover:text-amber-400 transition">Beranda</a>
                <span>/</span>
                <span class="text-amber-500">Profil Perusahaan</span>
            </nav>
            <span class="tag-industrial">CORPORATE PROFILE</span>
            <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-white leading-tight">
                Membangun Kepercayaan Melalui Presisi &amp; Kualitas
            </h1>
            <p class="text-slate-300 text-sm sm:text-base font-light leading-relaxed">
                Menjadi mitra strategis pengadaan perlengkapan industri dan perkakas teknik bagi sektor manufaktur, perbengkelan, dan konstruksi di seluruh Indonesia.
            </p>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 space-y-16">
    
    <!-- Section 1: Overview & History -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
        <div class="lg:col-span-6 space-y-4">
            <span class="text-xs font-mono font-bold uppercase tracking-wider text-amber-600">TENTANG ENTITAS KAMI</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900">
                Penyedia Peralatan Industri Handal Sejak Lebih Dari Satu Dekade
            </h2>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                <strong>{{ $companyName }}</strong> berakar dari komitmen untuk menyediakan akses perkakas industri berkualitas tinggi dengan standar keaslian mutlak dan jaminan garansi terpercaya.
            </p>
            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                Dengan dukungan prinsipal merek global dan infrastruktur logistik yang terintegrasi secara digital, kami mampu melayani pengadaan reguler hingga kontrak pasokan berskala besar untuk berbagai industri manufaktur, bengkel bubut, pabrikasi logam, dan kontraktor infrastruktur.
            </p>
            <div class="grid grid-cols-2 gap-4 pt-2">
                <div class="border-l-2 border-amber-500 pl-3">
                    <span class="text-xl font-bold font-mono text-slate-900 block">100% Legal</span>
                    <span class="text-[11px] text-slate-500">Kepatuhan Pajak &amp; Faktur PPN</span>
                </div>
                <div class="border-l-2 border-amber-500 pl-3">
                    <span class="text-xl font-bold font-mono text-slate-900 block">Warehouse</span>
                    <span class="text-[11px] text-slate-500">Manajemen Stok Terpusat</span>
                </div>
            </div>
        </div>

        <div class="lg:col-span-6">
            <div class="bg-slate-900 text-white rounded-xl p-8 space-y-6 border border-slate-800 shadow-xl">
                <div class="flex items-center gap-3 border-b border-slate-800 pb-4">
                    <span class="material-symbols-outlined text-3xl text-amber-500">verified_user</span>
                    <div>
                        <h3 class="font-bold text-base">Identitas Legalitas Perusahaan</h3>
                        <p class="text-[11px] text-slate-400 font-mono">Dokumen Administrasi Resmi</p>
                    </div>
                </div>

                <div class="space-y-3 text-xs font-mono">
                    <div class="flex justify-between py-1.5 border-b border-slate-800">
                        <span class="text-slate-400">Nama Perusahaan:</span>
                        <span class="text-white font-bold">{{ $companyName }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-800">
                        <span class="text-slate-400">Pimpinan / Direksi:</span>
                        <span class="text-white">{{ $companyOwner }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-800">
                        <span class="text-slate-400">NPWP Perusahaan:</span>
                        <span class="text-amber-400 font-bold">{{ $companyNpwp }}</span>
                    </div>
                    <div class="flex justify-between py-1.5 border-b border-slate-800">
                        <span class="text-slate-400">Domisili Kantor:</span>
                        <span class="text-white text-right max-w-xs">{{ $companyCity }}</span>
                    </div>
                    <div class="flex justify-between py-1.5">
                        <span class="text-slate-400">Bidang Usaha:</span>
                        <span class="text-white text-right">Perdagangan Besar Mesin &amp; Peralatan Teknik</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Section 2: Vision & Mission -->
    <div class="bg-slate-50 border border-slate-200 rounded-xl p-8 sm:p-12">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            <div class="space-y-4">
                <div class="w-12 h-12 rounded bg-amber-500 text-slate-950 flex items-center justify-center font-bold">
                    <span class="material-symbols-outlined text-2xl">visibility</span>
                </div>
                <h3 class="text-xl font-extrabold text-slate-900">Visi Kami</h3>
                <p class="text-xs sm:text-sm text-slate-600 leading-relaxed">
                    Menjadi distributor perkakas teknik dan peralatan industri nomor satu yang paling terpercaya di Indonesia, dikenal atas keaslian produk, kepatuhan legalitas, dan kecepatan pelayanan logistik B2B.
                </p>
            </div>

            <div class="space-y-4">
                <div class="w-12 h-12 rounded bg-slate-900 text-amber-500 flex items-center justify-center font-bold">
                    <span class="material-symbols-outlined text-2xl">rocket_launch</span>
                </div>
                <h3 class="text-xl font-extrabold text-slate-900">Misi Kami</h3>
                <ul class="text-xs sm:text-sm text-slate-600 space-y-2 list-disc list-inside leading-relaxed">
                    <li>Menyediakan perkakas bermutu tinggi dengan harga kompetitif dan transparan.</li>
                    <li>Memberikan rasa aman bagi pembeli melalui jaminan garansi resmi dan faktur pajak lengkap.</li>
                    <li>Membangun kemitraan jangka panjang berbasis kepercayaan dan keandalan suplai.</li>
                    <li>Mengembangkan layanan digital modern untuk kemudahan pemesanan korporat.</li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Section 3: Core Values -->
    <div class="space-y-8">
        <div class="text-center max-w-2xl mx-auto">
            <span class="text-xs font-mono font-bold uppercase tracking-wider text-amber-600">NILAI UTAMA (CORE VALUES)</span>
            <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1">Prinsip Kerja Kami</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <div class="bg-white p-6 rounded-lg border border-slate-200 space-y-2">
                <span class="text-xs font-mono font-bold text-amber-600">01. INTEGRITY</span>
                <h4 class="font-bold text-base text-slate-900">Kejujuran &amp; Keaslian</h4>
                <p class="text-xs text-slate-600 leading-relaxed">Hanya mendistribusikan produk original dengan sertifikasi pabrikan resmi.</p>
            </div>
            <div class="bg-white p-6 rounded-lg border border-slate-200 space-y-2">
                <span class="text-xs font-mono font-bold text-amber-600">02. PRECISION</span>
                <h4 class="font-bold text-base text-slate-900">Ketepatan Spesifikasi</h4>
                <p class="text-xs text-slate-600 leading-relaxed">Membantu mencocokkan kode part perkakas paling presisi sesuai kebutuhan teknis.</p>
            </div>
            <div class="bg-white p-6 rounded-lg border border-slate-200 space-y-2">
                <span class="text-xs font-mono font-bold text-amber-600">03. RELIABILITY</span>
                <h4 class="font-bold text-base text-slate-900">Kepastian Suplai</h4>
                <p class="text-xs text-slate-600 leading-relaxed">Menjaga kontinuitas ketersediaan stok barang untuk operasional rutin industri.</p>
            </div>
            <div class="bg-white p-6 rounded-lg border border-slate-200 space-y-2">
                <span class="text-xs font-mono font-bold text-amber-600">04. SPEED</span>
                <h4 class="font-bold text-base text-slate-900">Respon &amp; Logistik Cepat</h4>
                <p class="text-xs text-slate-600 leading-relaxed">Proses penawaran harga instan dan dispatch pengiriman terjadwal.</p>
            </div>
        </div>
    </div>

    <!-- Section 4: Facility & Gallery -->
    @if(isset($galleries) && $galleries->count() > 0)
        <div class="space-y-6 pt-6 border-t border-slate-200">
            <div class="flex items-center justify-between">
                <div>
                    <span class="text-xs font-mono font-bold uppercase tracking-wider text-amber-600">FASILITAS &amp; OPERASIONAL</span>
                    <h2 class="text-2xl font-extrabold text-slate-900 mt-1">Galeri Fasilitas &amp; Logistik</h2>
                </div>
            </div>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                @foreach($galleries as $gal)
                    <div class="rounded-lg overflow-hidden border border-slate-200 bg-slate-100 aspect-video group">
                        <img src="{{ asset('storage/' . $gal->image_path) }}" alt="Fasilitas Perusahaan" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300" loading="lazy" decoding="async">
                    </div>
                @endforeach
            </div>
        </div>
    @endif

</div>

@endsection
