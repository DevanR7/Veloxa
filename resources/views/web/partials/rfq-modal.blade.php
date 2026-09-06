<!-- Modal Request For Quotation (RFQ) -->
<div id="rfq-modal" class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="relative bg-white rounded-lg shadow-2xl max-w-lg w-full overflow-hidden border border-slate-200 transition-all transform animate-in fade-in zoom-in-95 duration-200">
        
        <!-- Header Modal -->
        <div class="bg-slate-900 text-white px-6 py-4 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-amber-500">request_quote</span>
                <h3 class="font-bold text-base tracking-tight">Formulir Permintaan Penawaran (RFQ)</h3>
            </div>
            <button type="button" class="close-rfq-modal text-slate-400 hover:text-white transition">
                <span class="material-symbols-outlined text-xl">close</span>
            </button>
        </div>

        <!-- Form Modal -->
        <form action="{{ route('inquiry.submit') }}" method="POST" class="p-6 space-y-4 text-sm">
            @csrf
            <p class="text-xs text-slate-500 leading-relaxed">
                Silakan isi data kebutuhan pengadaan perusahaan Anda. Tim Sales Engineering kami akan segera merespons dengan penawaran harga resmi (SPH).
            </p>

            <!-- Pre-filled Product Information (Optional) -->
            <div class="bg-slate-50 border border-slate-200 rounded p-3 text-xs space-y-1">
                <label class="block font-mono font-semibold text-slate-700 uppercase tracking-wider text-[11px]">Produk yang Diminta:</label>
                <input type="text" id="rfq-product-name" name="product_name" readonly placeholder="Pengadaan Umum / Pilih Produk dari Katalog" class="w-full bg-white border border-slate-200 rounded px-2.5 py-1.5 text-xs text-slate-800 font-medium">
                <input type="hidden" id="rfq-product-code" name="product_code">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Lengkap <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" required placeholder="Contoh: Budi Santoso" class="w-full border border-slate-300 rounded px-3 py-2 text-xs focus:ring-amber-500 focus:border-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nama Perusahaan / PT / CV</label>
                    <input type="text" name="company_name" placeholder="Contoh: PT Maju Jaya Teknik" class="w-full border border-slate-300 rounded px-3 py-2 text-xs focus:ring-amber-500 focus:border-amber-500">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Nomor WhatsApp / Telp <span class="text-rose-500">*</span></label>
                    <input type="tel" name="phone_number" required placeholder="Contoh: 08123456789" class="w-full border border-slate-300 rounded px-3 py-2 text-xs focus:ring-amber-500 focus:border-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Email Perusahaan</label>
                    <input type="email" name="email" placeholder="Contoh: procurement@perusahaan.com" class="w-full border border-slate-300 rounded px-3 py-2 text-xs focus:ring-amber-500 focus:border-amber-500">
                </div>
            </div>

            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">Estimasi Kebutuhan / Catatan Spesifikasi</label>
                <textarea name="notes" rows="3" placeholder="Sebutkan jumlah unit (qty), spesifikasi khusus, atau jadwal pengiriman yang diharapkan..." class="w-full border border-slate-300 rounded px-3 py-2 text-xs focus:ring-amber-500 focus:border-amber-500"></textarea>
            </div>

            <div class="pt-2 flex items-center justify-end gap-2 border-t border-slate-100">
                <button type="button" class="close-rfq-modal btn-secondary text-xs">
                    Batal
                </button>
                <button type="submit" class="btn-accent text-xs font-bold flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm">send</span>
                    <span>Kirim Permintaan Penawaran</span>
                </button>
            </div>
        </form>

    </div>
</div>
