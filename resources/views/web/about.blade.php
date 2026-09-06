@extends('web.layouts.app')

@php
    $companyName = $settings['company_name'] ?? 'Trois Dinamika Sentosa';
    $companyAddress = $settings['company_address'] ?? 'Permata Batursari Blok K3 No. 15, Plamongan Indah';
    $companyCity = $settings['company_city_province'] ?? 'Semarang, Jawa Tengah';
    $companyPhone = $settings['company_phone'] ?? '081-809-550-671';
    $cleanPhone = preg_replace('/[^0-9]/', '', $companyPhone);
    if (str_starts_with($cleanPhone, '0')) {
        $cleanPhone = '62' . substr($cleanPhone, 1);
    }
@endphp

@section('title', 'Tentang Kami & Hubungi Sales - ' . $companyName)
@section('meta_description', 'Hubungi kantor dan gudang distributor ' . $companyName . ' untuk konsultasi produk industri, pemesanan alat teknik, dan permintaan penawaran harga resmi.')

@section('content')

<!-- Header Banner -->
<div class="bg-slate-900 text-white py-14 border-b border-slate-800 hero-pattern-dark">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="max-w-3xl space-y-3">
            <nav class="flex items-center gap-2 text-xs font-mono text-slate-400 mb-2">
                <a href="{{ route('home') }}" class="hover:text-amber-400 transition">Beranda</a>
                <span>/</span>
                <span class="text-amber-500">Tentang Kami &amp; Kontak</span>
            </nav>
            <span class="tag-industrial">CONTACT &amp; ABOUT</span>
            <h1 class="text-3xl sm:text-5xl font-extrabold tracking-tight text-white leading-tight">
                Hubungi Tim Sales Engineering Kami
            </h1>
            <p class="text-slate-300 text-sm sm:text-base font-light leading-relaxed">
                Kami siap mendengarkan kebutuhan peralatan proyek dan menjawab setiap pertanyaan seputar spesifikasi teknis dan pengadaan barang.
            </p>
        </div>
    </div>
</div>

<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 space-y-16">
    
    <!-- Contact Info & Contact Form Grid -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">
        
        <!-- Left: Contact Cards & Office Details (5 cols on lg) -->
        <div class="lg:col-span-5 space-y-6">
            <div>
                <span class="text-xs font-mono font-bold uppercase tracking-wider text-amber-600">INFORMASI LOKASI &amp; KONTAK</span>
                <h2 class="text-2xl font-extrabold text-slate-900 mt-1">Kantor &amp; Hub Distribusi</h2>
                <p class="text-xs text-slate-600 mt-1">Silakan kunjungi atau hubungi saluran komunikasi resmi kami.</p>
            </div>

            <!-- Card 1: Alamat -->
            <div class="bg-white p-5 rounded-lg border border-slate-200 flex items-start gap-4">
                <div class="w-10 h-10 rounded bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-xl">location_on</span>
                </div>
                <div class="space-y-1 text-xs">
                    <h4 class="font-bold text-sm text-slate-900">Alamat Kantor &amp; Gudang</h4>
                    <p class="text-slate-600 leading-relaxed">{{ $companyAddress }}</p>
                    <p class="font-semibold text-slate-800">{{ $companyCity }}</p>
                </div>
            </div>

            <!-- Card 2: Telepon & WA -->
            <div class="bg-white p-5 rounded-lg border border-slate-200 flex items-start gap-4">
                <div class="w-10 h-10 rounded bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-xl">call</span>
                </div>
                <div class="space-y-1 text-xs">
                    <h4 class="font-bold text-sm text-slate-900">Hotline &amp; WhatsApp B2B</h4>
                    <p class="text-slate-600">Layanan konsultasi cepat dan respon penawaran:</p>
                    <a href="https://wa.me/{{ $cleanPhone }}" target="_blank" class="font-mono font-bold text-amber-600 text-sm hover:underline block">
                        {{ $companyPhone }}
                    </a>
                </div>
            </div>

            <!-- Card 3: Jam Operasional -->
            <div class="bg-white p-5 rounded-lg border border-slate-200 flex items-start gap-4">
                <div class="w-10 h-10 rounded bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                    <span class="material-symbols-outlined text-xl">schedule</span>
                </div>
                <div class="space-y-1 text-xs">
                    <h4 class="font-bold text-sm text-slate-900">Jam Operasional Pelayanan</h4>
                    <div class="text-slate-600 space-y-0.5 font-mono">
                        <div class="flex justify-between">
                            <span>Senin - Jumat:</span>
                            <span class="font-semibold text-slate-800">08:00 - 17:00 WIB</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Sabtu:</span>
                            <span class="font-semibold text-slate-800">08:00 - 14:00 WIB</span>
                        </div>
                        <div class="flex justify-between text-rose-600">
                            <span>Minggu &amp; Libur Nasional:</span>
                            <span>Tutup</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Direct WhatsApp Card -->
            <div class="bg-slate-900 text-white p-6 rounded-lg border border-slate-800 space-y-3">
                <div class="flex items-center gap-2 text-amber-400 font-bold text-xs font-mono uppercase">
                    <span class="material-symbols-outlined text-base">chat</span>
                    <span>Direct Chat Sales Engineering</span>
                </div>
                <p class="text-xs text-slate-300 leading-relaxed font-light">
                    Kirimkan daftar barang atau BOQ proyek Anda dalam format Excel/PDF via WhatsApp untuk diproses langsung.
                </p>
                <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Halo ' . $companyName . ', saya ingin mengirimkan daftar kebutuhan perkakas proyek.') }}" target="_blank" class="btn-accent w-full justify-center text-xs font-bold py-2.5">
                    Kirim BOQ via WhatsApp
                </a>
            </div>

        </div>

        <!-- Right: Contact Form (7 cols on lg) -->
        <div class="lg:col-span-7">
            <div class="bg-white p-8 rounded-xl border border-slate-200 shadow-sm space-y-6">
                <div>
                    <span class="text-xs font-mono font-bold uppercase tracking-wider text-amber-600">FORMULIR PESAN &amp; INQUIRY</span>
                    <h2 class="text-2xl font-extrabold text-slate-900 mt-1">Kirimkan Pesan Anda</h2>
                    <p class="text-xs text-slate-600 mt-1">Silakan lengkapi formulir di bawah ini, tim kami akan merespons dalam waktu 1x24 jam kerja.</p>
                </div>

                <form action="{{ route('inquiry.submit') }}" method="POST" class="space-y-4 text-xs">
                    @csrf
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                            <input type="text" name="name" required placeholder="Nama Anda" class="w-full border border-slate-300 rounded px-3 py-2 text-xs focus:ring-amber-500 focus:border-amber-500 font-sans">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Perusahaan / Organisasi</label>
                            <input type="text" name="company_name" placeholder="PT / CV / Bengkel" class="w-full border border-slate-300 rounded px-3 py-2 text-xs focus:ring-amber-500 focus:border-amber-500 font-sans">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Nomor WhatsApp / Telp <span class="text-rose-500">*</span></label>
                            <input type="tel" name="phone_number" required placeholder="08xxxxxxxxxx" class="w-full border border-slate-300 rounded px-3 py-2 text-xs focus:ring-amber-500 focus:border-amber-500 font-sans">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Alamat Email</label>
                            <input type="email" name="email" placeholder="email@perusahaan.com" class="w-full border border-slate-300 rounded px-3 py-2 text-xs focus:ring-amber-500 focus:border-amber-500 font-sans">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Subjek / Keperluan</label>
                        <select name="subject" class="w-full border border-slate-300 rounded px-3 py-2 text-xs focus:ring-amber-500 focus:border-amber-500 font-sans text-slate-700">
                            <option value="Permintaan Penawaran Harga (SPH)">Permintaan Penawaran Harga (SPH)</option>
                            <option value="Konsultasi Teknis Produk">Konsultasi Teknis Produk</option>
                            <option value="Kerjasama Vendor / Distribusi">Kerjasama Vendor / Distribusi</option>
                            <option value="Pertanyaan Pengiriman & Faktur">Pertanyaan Pengiriman &amp; Faktur</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Pesan / Rincian Kebutuhan <span class="text-rose-500">*</span></label>
                        <textarea name="notes" required rows="5" placeholder="Tuliskan kebutuhan barang, tipe perkakas, spesifikasi daya, atau jadwal pengiriman yang diinginkan..." class="w-full border border-slate-300 rounded px-3 py-2 text-xs focus:ring-amber-500 focus:border-amber-500 font-sans"></textarea>
                    </div>

                    <div class="pt-2">
                        <button type="submit" class="btn-accent w-full py-3 text-xs font-bold flex items-center justify-center gap-2 shadow-md">
                            <span class="material-symbols-outlined text-base">send</span>
                            <span>Kirimkan Pesan Sekarang</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>

    <!-- FAQ Section for B2B Clients -->
    <div class="bg-slate-50 border border-slate-200 rounded-xl p-8 sm:p-12 space-y-6">
        <div class="text-center max-w-2xl mx-auto space-y-2">
            <span class="text-xs font-mono font-bold uppercase tracking-wider text-amber-600">PERTANYAAN UMUM (FAQ)</span>
            <h3 class="text-2xl font-extrabold text-slate-900">Pertanyaan Seputar Pengadaan B2B</h3>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-4 text-xs">
            <div class="bg-white p-5 rounded-lg border border-slate-200 space-y-2">
                <h4 class="font-bold text-sm text-slate-900">Apakah harga sudah termasuk PPN &amp; Faktur Pajak?</h4>
                <p class="text-slate-600 leading-relaxed">
                    Ya, sebagai PKP resmi, setiap transaksi B2B dapat diterbitkan Faktur Pajak elektronik (E-Faktur) sesuai NPWP perusahaan Anda.
                </p>
            </div>

            <div class="bg-white p-5 rounded-lg border border-slate-200 space-y-2">
                <h4 class="font-bold text-sm text-slate-900">Bagaimana prosedur pemesanan via Purchase Order (PO)?</h4>
                <p class="text-slate-600 leading-relaxed">
                    Klien korporat dapat menerbitkan PO resmi setelah menyetujui Surat Penawaran Harga (SPH) yang kami kirimkan.
                </p>
            </div>

            <div class="bg-white p-5 rounded-lg border border-slate-200 space-y-2">
                <h4 class="font-bold text-sm text-slate-900">Apakah melayani pengiriman ke luar kota dan luar pulau?</h4>
                <p class="text-slate-600 leading-relaxed">
                    Kami bekerja sama dengan berbagai ekspedisi kargo darat, laut, dan udara untuk pengiriman aman ke seluruh wilayah Indonesia.
                </p>
            </div>

            <div class="bg-white p-5 rounded-lg border border-slate-200 space-y-2">
                <h4 class="font-bold text-sm text-slate-900">Bagaimana klaim garansi untuk unit perkakas bermasalah?</h4>
                <p class="text-slate-600 leading-relaxed">
                    Klaim garansi dapat diproses langsung melalui kami sebagai distributor atau melalui service center resmi brand terkait di seluruh Indonesia.
                </p>
            </div>
        </div>
    </div>

</div>

@endsection
