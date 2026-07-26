<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { 
    X, HelpCircle, BookOpen, Search, LayoutDashboard, 
    ShoppingCart, Receipt, CreditCard, User, ChevronRight, 
    MessageSquare, ShieldCheck, CheckCircle2, Info
} from 'lucide-vue-next';

const isOpen = ref(false);
const activeTab = ref('overview');
const searchQuery = ref('');

const openHelp = () => {
    isOpen.value = true;
};

const closeHelp = () => {
    isOpen.value = false;
};

const helpCategories = [
    { id: 'overview', title: 'Ringkasan Portal Klien', icon: LayoutDashboard, desc: 'Panduan navigasi umum dan penggunaan fitur utama Portal Klien.' },
    { id: 'orders', title: 'Pesanan Online (E-Procurement)', icon: ShoppingCart, desc: 'Cara membuat pesanan barang baru, memilih item, dan ajuan revisi.' },
    { id: 'invoices', title: 'Invoice & Tagihan', icon: Receipt, desc: 'Memahami status invoice, pengunduhan dokumen PDF, dan sisa saldo.' },
    { id: 'payments', title: 'Pembayaran & Pelunasan', icon: CreditCard, desc: 'Metode pembayaran online via Midtrans atau konfirmasi transfer bank.' },
    { id: 'profile', title: 'Pengaturan Profil Klien', icon: User, desc: 'Mengubah nama PIC, nomor kontak WhatsApp, alamat pengiriman, & sandi.' },
];

const filteredCategories = computed(() => {
    if (!searchQuery.value.trim()) return helpCategories;
    const query = searchQuery.value.toLowerCase();
    return helpCategories.filter(cat => 
        cat.title.toLowerCase().includes(query) || cat.desc.toLowerCase().includes(query)
    );
});

onMounted(() => {
    window.addEventListener('open-client-help', openHelp);
});

onUnmounted(() => {
    window.removeEventListener('open-client-help', openHelp);
});
</script>

<template>
    <Teleport to="body">
        <!-- Backdrop Overlay -->
        <div 
            v-if="isOpen" 
            @click="closeHelp" 
            class="fixed inset-0 bg-gray-900/60 dark:bg-gray-950/80 z-[120] backdrop-blur-sm transition-opacity"
        ></div>

        <!-- Slide-over Help Center Drawer -->
        <div 
            class="fixed top-0 right-0 z-[121] h-[100dvh] w-full max-w-2xl bg-white dark:bg-zinc-900 border-l border-gray-200 dark:border-zinc-800 shadow-2xl flex flex-col transition-transform duration-300 ease-in-out overflow-hidden"
            :class="isOpen ? 'translate-x-0' : 'translate-x-full'"
        >
            <!-- Drawer Header -->
            <div class="p-5 border-b border-gray-200 dark:border-zinc-800 bg-gray-50/80 dark:bg-zinc-900/80 flex items-center justify-between shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-blue-600/10 dark:bg-blue-500/20 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                        <HelpCircle class="w-5 h-5" />
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-gray-900 dark:text-white flex items-center gap-2">
                            Pusat Bantuan Klien
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300">
                                BANTUAN
                            </span>
                        </h2>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Panduan penggunaan & instruksi operasional portal pelanggan.</p>
                    </div>
                </div>

                <button 
                    @click="closeHelp"
                    type="button" 
                    class="p-2 rounded-lg text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 hover:bg-gray-200/50 dark:hover:bg-zinc-800 transition-colors"
                >
                    <X class="w-5 h-5" />
                </button>
            </div>

            <!-- Search Bar -->
            <div class="px-5 py-3 border-b border-gray-150 dark:border-zinc-800 bg-white dark:bg-zinc-900 shrink-0">
                <div class="relative flex items-center">
                    <Search class="w-4 h-4 absolute left-3 text-gray-400 pointer-events-none" />
                    <input 
                        v-model="searchQuery" 
                        type="text" 
                        placeholder="Cari topik panduan (contoh: invoice, pesanan, pembayaran)..." 
                        class="w-full pl-9 pr-4 py-2 text-xs rounded-lg border border-gray-200 dark:border-zinc-700 bg-gray-50 dark:bg-zinc-800 text-gray-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all"
                    />
                </div>
            </div>

            <!-- Content Body -->
            <div class="flex-1 overflow-y-auto p-5 space-y-6 custom-scrollbar">
                
                <!-- Category Selector / Navigation Grid -->
                <div>
                    <h3 class="text-xs font-bold text-gray-400 dark:text-gray-500 uppercase tracking-wider mb-3">Pilih Topik Panduan</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <button 
                            v-for="cat in filteredCategories" 
                            :key="cat.id"
                            @click="activeTab = cat.id"
                            type="button"
                            class="p-3 rounded-xl border text-left transition-all duration-200 flex items-start gap-3 group"
                            :class="activeTab === cat.id ? 'bg-blue-50/80 dark:bg-blue-950/40 border-blue-200 dark:border-blue-800 ring-1 ring-blue-500/30' : 'bg-white dark:bg-zinc-800/40 border-gray-200 dark:border-zinc-800 hover:border-blue-300 dark:hover:border-zinc-700'"
                        >
                            <component 
                                :is="cat.icon" 
                                class="w-4 h-4 shrink-0 mt-0.5 transition-colors"
                                :class="activeTab === cat.id ? 'text-blue-600 dark:text-blue-400' : 'text-gray-400 group-hover:text-blue-500'"
                            />
                            <div>
                                <h4 class="text-xs font-bold text-gray-900 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">
                                    {{ cat.title }}
                                </h4>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 line-clamp-2 mt-0.5">
                                    {{ cat.desc }}
                                </p>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- Detailed Article Content based on activeTab -->
                <div class="border-t border-gray-200 dark:border-zinc-800 pt-5">
                    
                    <!-- Topik: Overview / Dashboard -->
                    <div v-if="activeTab === 'overview'" class="space-y-4 text-xs text-gray-700 dark:text-gray-300 leading-relaxed">
                        <div class="flex items-center gap-2 text-sm font-bold text-gray-900 dark:text-white">
                            <LayoutDashboard class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                            Panduan Dashboard Portal Klien
                        </div>
                        <p>Selamat datang di Portal Klien Veloxa. Halaman ini dirancang untuk memudahkan Anda mengelola pesanan barang, memantau invoice, serta melakukan pembayaran secara mandiri.</p>
                        
                        <div class="space-y-2.5 bg-gray-50 dark:bg-zinc-800/50 p-4 rounded-xl border border-gray-200 dark:border-zinc-800">
                            <h4 class="font-bold text-gray-900 dark:text-white">Fitur Utama Ringkasan:</h4>
                            <ul class="space-y-2 list-disc pl-4">
                                <li><strong>Statistik Belanja:</strong> Menampilkan total pesanan diproses, invoice belum dibayar, dan saldo tagihan berjalan.</li>
                                <li><strong>Informasi Pengumuman:</strong> Pengumuman resmi dari manajemen mengenai operasional atau jadwal pengiriman barang.</li>
                                <li><strong>Navigasi Cepat:</strong> Akses mudah ke riwayat pemesanan barang dan pelunasan tagihan.</li>
                            </ul>
                        </div>
                    </div>

                    <!-- Topik: Orders -->
                    <div v-else-if="activeTab === 'orders'" class="space-y-4 text-xs text-gray-700 dark:text-gray-300 leading-relaxed">
                        <div class="flex items-center gap-2 text-sm font-bold text-gray-900 dark:text-white">
                            <ShoppingCart class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                            Panduan Pembuatan & Monitoring Pesanan
                        </div>
                        <p>Anda dapat melakukan pemesanan produk secara langsung melalui menu <strong>Pesanan Saya</strong>.</p>
                        
                        <div class="space-y-3">
                            <div class="p-3.5 rounded-xl border border-gray-200 dark:border-zinc-800 bg-white dark:bg-zinc-900">
                                <h4 class="font-bold text-gray-900 dark:text-white flex items-center gap-2 mb-1">
                                    <span class="w-5 h-5 rounded-full bg-blue-600 text-white text-[10px] flex items-center justify-center font-bold">1</span>
                                    Buat Pesanan Baru
                                </h4>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">Pilih katalog produk, tentukan jumlah kuantitas, lalu klik Simpan Pesanan. Pesanan akan masuk dengan status <em>Pending Review</em>.</p>
                            </div>

                            <div class="p-3.5 rounded-xl border border-gray-200 dark:border-zinc-800 bg-white dark:bg-zinc-900">
                                <h4 class="font-bold text-gray-900 dark:text-white flex items-center gap-2 mb-1">
                                    <span class="w-5 h-5 rounded-full bg-blue-600 text-white text-[10px] flex items-center justify-center font-bold">2</span>
                                    Verifikasi oleh Tim Sales
                                </h4>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">Tim admin sales akan meninjau stok barang dan menyetujui pesanan Anda. Status akan berubah menjadi <em>Approved / Diproses</em>.</p>
                            </div>

                            <div class="p-3.5 rounded-xl border border-gray-200 dark:border-zinc-800 bg-white dark:bg-zinc-900">
                                <h4 class="font-bold text-gray-900 dark:text-white flex items-center gap-2 mb-1">
                                    <span class="w-5 h-5 rounded-full bg-blue-600 text-white text-[10px] flex items-center justify-center font-bold">3</span>
                                    Pengajuan Revisi Pesanan
                                </h4>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">Apabila pesanan masih berstatus <em>Pending</em>, Anda dapat menekan tombol <strong>Ajukan Revisi</strong> untuk mengubah kuantitas item atau membatalkan pesanan.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Topik: Invoices -->
                    <div v-else-if="activeTab === 'invoices'" class="space-y-4 text-xs text-gray-700 dark:text-gray-300 leading-relaxed">
                        <div class="flex items-center gap-2 text-sm font-bold text-gray-900 dark:text-white">
                            <Receipt class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                            Panduan Invoice & Tagihan
                        </div>
                        <p>Menu <strong>Invoice & Tagihan</strong> berisi daftar tagihan resmi yang diterbitkan untuk entitas perusahaan Anda.</p>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div class="p-3 rounded-lg border border-amber-200/70 dark:border-amber-900/40 bg-amber-50/50 dark:bg-amber-950/20">
                                <span class="font-bold text-amber-700 dark:text-amber-400 block mb-0.5">Status UNPAID</span>
                                <span class="text-[11px] text-gray-600 dark:text-gray-400">Tagihan diterbitkan dan menunggu pelunasan.</span>
                            </div>
                            <div class="p-3 rounded-lg border border-emerald-200/70 dark:border-emerald-900/40 bg-emerald-50/50 dark:bg-emerald-950/20">
                                <span class="font-bold text-emerald-700 dark:text-emerald-400 block mb-0.5">Status PAID</span>
                                <span class="text-[11px] text-gray-600 dark:text-gray-400">Tagihan telah lunas diverifikasi oleh tim keuangan.</span>
                            </div>
                        </div>

                        <div class="bg-gray-50 dark:bg-zinc-800/50 p-3.5 rounded-xl border border-gray-200 dark:border-zinc-800 space-y-2">
                            <h4 class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                <Info class="w-3.5 h-3.5 text-blue-500" /> Unduh Dokumen PDF
                            </h4>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">Anda dapat menekan tombol <strong>Cetak / PDF</strong> pada halaman detail invoice untuk mendapatkan salinan fisik faktur penagihan resmi.</p>
                        </div>
                    </div>

                    <!-- Topik: Payments -->
                    <div v-else-if="activeTab === 'payments'" class="space-y-4 text-xs text-gray-700 dark:text-gray-300 leading-relaxed">
                        <div class="flex items-center gap-2 text-sm font-bold text-gray-900 dark:text-white">
                            <CreditCard class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                            Panduan Pembayaran Online & Transfer
                        </div>
                        <p>Kami mendukung sistem pembayaran otomatis terintegrasi untuk kenyamanan transaksi Anda.</p>
                        
                        <div class="space-y-3">
                            <div class="p-3.5 rounded-xl border border-gray-200 dark:border-zinc-800 bg-white dark:bg-zinc-900">
                                <h4 class="font-bold text-gray-900 dark:text-white mb-1">1. Pembayaran Online Instant (Midtrans)</h4>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">Pilih opsi <strong>Bayar Sekarang</strong> pada detail Invoice. Pembayaran via Virtual Account (BCA, Mandiri, BRI, BNI), QRIS, atau E-Wallet akan langsung otomatis terverifikasi tanpa perlu kirim bukti transfer.</p>
                            </div>

                            <div class="p-3.5 rounded-xl border border-gray-200 dark:border-zinc-800 bg-white dark:bg-zinc-900">
                                <h4 class="font-bold text-gray-900 dark:text-white mb-1">2. Pelunasan Massal (Bulk Payment)</h4>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">Gunakan menu <strong>Bayar Tagihan Sekaligus</strong> untuk melunasi beberapa invoice sekaligus dalam satu kali pembayaran transaksi.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Topik: Profile -->
                    <div v-else-if="activeTab === 'profile'" class="space-y-4 text-xs text-gray-700 dark:text-gray-300 leading-relaxed">
                        <div class="flex items-center gap-2 text-sm font-bold text-gray-900 dark:text-white">
                            <User class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                            Panduan Profil Klien
                        </div>
                        <p>Pastikan informasi entitas dan kontak Anda selalu valid agar pesanan & pengiriman barang berjalan lancar.</p>
                        
                        <ul class="space-y-2 list-disc pl-4 bg-gray-50 dark:bg-zinc-800/50 p-4 rounded-xl border border-gray-200 dark:border-zinc-800">
                            <li><strong>Nama Perusahaan & PIC:</strong> Digunakan pada kop invoice dan lembar Surat Jalan / Delivery Note.</li>
                            <li><strong>Nomor HP WhatsApp:</strong> Digunakan untuk pemberitahuan status invoice dan koordinasi sopir pengiriman.</li>
                            <li><strong>Keamanan Sandi:</strong> Apabila ingin memperbarui kata sandi, masukkan kata sandi lama lalu isi kata sandi baru minimal 8 karakter.</li>
                        </ul>
                    </div>

                </div>

                <!-- Footer Support Box -->
                <div class="p-4 rounded-xl bg-gradient-to-r from-blue-600 to-indigo-600 text-white space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="font-bold text-xs flex items-center gap-1.5">
                            <MessageSquare class="w-4 h-4" /> Butuh Bantuan Tambahan?
                        </span>
                        <span class="text-[10px] bg-white/20 px-2 py-0.5 rounded-full font-semibold">SUPPORT</span>
                    </div>
                    <p class="text-[11px] text-blue-100 leading-relaxed">
                        Jika Anda mengalami kendala transaksi atau pertanyakan seputar stok barang, silakan hubungi tim Customer Service / Sales Representative kami.
                    </p>
                </div>

            </div>

            <!-- Drawer Footer -->
            <div class="p-4 border-t border-gray-200 dark:border-zinc-800 bg-gray-50/80 dark:bg-zinc-900/80 flex items-center justify-end shrink-0">
                <button 
                    @click="closeHelp"
                    type="button" 
                    class="px-4 py-2 text-xs font-semibold rounded-lg bg-gray-200 hover:bg-gray-300 dark:bg-zinc-800 dark:hover:bg-zinc-700 text-gray-700 dark:text-gray-200 transition-colors"
                >
                    Tutup Panduan
                </button>
            </div>
        </div>
    </Teleport>
</template>
