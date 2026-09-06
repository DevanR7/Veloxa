<script setup>
import { ref, computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import Badge from '@/Components/Badge.vue';
import { 
    Package, 
    Star, 
    Globe, 
    DownloadCloud, 
    Store, 
    Truck, 
    DollarSign, 
    TrendingUp, 
    TrendingDown, 
    Activity as ActivityIcon,
    ZoomIn,
    CheckCircle,
    Ban
} from 'lucide-vue-next';

const props = defineProps({
    product: { type: Object, required: true },
    barcodeSVG: { type: String, default: null },
    barcodePNG: { type: String, default: null },
    totalSold: { type: Number, default: 0 },
    totalRevenue: { type: Number, default: 0 },
    marginPerUnit: { type: Number, default: 0 },
    marginPercentage: { type: Number, default: 0 },
    markupPercentage: { type: Number, default: 0 },
    potentialProfit: { type: Number, default: 0 }
});

const emit = defineEmits(['open-lightbox']);

const activeImageIndex = ref(0);

const selectedImageUrl = computed(() => {
    if (props.product.images && props.product.images.length > 0) {
        return props.product.images[activeImageIndex.value]?.image_url || props.product.images[0]?.image_url;
    }
    return props.product.image_url || (props.product.image_path ? `/storage/${props.product.image_path}` : null);
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { 
    style: 'currency', 
    currency: 'IDR', 
    minimumFractionDigits: 0 
}).format(val || 0);
</script>

<template>
    <div class="space-y-6">
        
        <!-- STATUS OPERASIONAL BANNER -->
        <CardWrapper class="p-4 bg-slate-50/50 dark:bg-slate-900/40">
            <div class="flex items-center gap-3.5">
                <div 
                    class="w-10 h-10 rounded-full flex items-center justify-center shrink-0" 
                    :class="product.is_active ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-950/60 dark:text-emerald-400' : 'bg-rose-100 text-rose-600 dark:bg-rose-950/60 dark:text-rose-400'"
                >
                    <component :is="product.is_active ? CheckCircle : Ban" :size="20" />
                </div>
                <div class="flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                            Status Master Produk: {{ product.is_active ? 'Aktif Operasional ERP' : 'Non-Aktif' }}
                        </h4>
                        <Badge v-if="product.is_published_web" variant="info" class="flex items-center gap-1">
                            <Globe :size="11" /> Marketplace Ready
                        </Badge>
                        <Badge v-else variant="warning">Internal Only</Badge>
                    </div>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                        {{ product.is_active 
                            ? 'Produk aktif dan siap dipilih untuk transaksi POS, PO, SO, serta penyesuaian stok gudang.' 
                            : 'Produk disembunyikan dari transaksi baru ERP dan katalog POS.' 
                        }}
                    </p>
                </div>
            </div>
        </CardWrapper>

        <!-- PRODUCT PROFILE HERO CARD -->
        <CardWrapper class="p-6">
            <div class="flex flex-col lg:flex-row gap-8">
                
                <!-- FOTO UTAMA & THUMBNAIL GALERI -->
                <div class="shrink-0 mx-auto lg:mx-0 w-full sm:w-64 space-y-3">
                    <div 
                        @click="selectedImageUrl && emit('open-lightbox', activeImageIndex)" 
                        class="w-full aspect-square rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-800 flex items-center justify-center overflow-hidden shadow-xs relative group cursor-pointer"
                        :title="selectedImageUrl ? 'Klik untuk memperbesar gambar' : ''"
                    >
                        <img v-if="selectedImageUrl" :src="selectedImageUrl" class="w-full h-full object-contain p-2 transition-transform duration-300 group-hover:scale-105" />
                        <div v-if="selectedImageUrl" class="absolute inset-0 bg-slate-900/50 opacity-0 group-hover:opacity-100 transition-opacity flex flex-col items-center justify-center text-white text-xs font-bold gap-1 backdrop-blur-xs">
                            <ZoomIn :size="22" class="text-sky-400" />
                            <span>Klik untuk Perbesar</span>
                        </div>
                        <div v-else class="text-center text-gray-400 dark:text-gray-600 flex flex-col items-center">
                            <Package :size="48" class="mb-2 opacity-40" />
                            <span class="text-xs font-medium uppercase tracking-wider">Tanpa Foto</span>
                        </div>
                    </div>

                    <!-- THUMBNAIL CAROUSEL -->
                    <div v-if="product.images && product.images.length > 1" class="flex items-center gap-2 overflow-x-auto pb-1">
                        <button 
                            v-for="(img, idx) in product.images" 
                            :key="img.id || idx"
                            type="button"
                            @click="activeImageIndex = idx"
                            class="w-12 h-12 rounded-md border overflow-hidden p-0.5 bg-white dark:bg-gray-800 shrink-0 transition-all"
                            :class="activeImageIndex === idx ? 'border-sky-500 ring-2 ring-sky-500/30 scale-105' : 'border-gray-200 dark:border-gray-700 opacity-60 hover:opacity-100'"
                        >
                            <img :src="img.image_url" class="w-full h-full object-contain" />
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-2 pt-1">
                        <Badge v-if="product.is_active" variant="success">ERP Aktif</Badge>
                        <Badge v-else variant="danger">ERP Nonaktif</Badge>

                        <Badge v-if="product.is_published_web" variant="info" class="flex items-center gap-1">
                            <Globe :size="11" /> Marketplace Ready
                        </Badge>
                        <Badge v-else variant="warning">Internal Only</Badge>
                    </div>
                </div>

                <!-- KONTEN UTAMA PRODUK -->
                <div class="flex-1 flex flex-col justify-between space-y-6">
                    
                    <div class="flex flex-col xl:flex-row justify-between gap-6 border-b border-gray-150 dark:border-gray-800 pb-6">
                        <div class="space-y-3 flex-1">
                            <div class="flex flex-wrap gap-2 text-xs">
                                <span class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 px-3 py-1.5 rounded-md border border-gray-200 dark:border-gray-700 font-semibold">
                                    Kategori: {{ product.category?.name || 'Tanpa Kategori' }}
                                </span>
                                <span class="bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 px-3 py-1.5 rounded-md border border-sky-200 dark:border-sky-800 font-semibold">
                                    Merek: {{ product.brand?.name || 'Tanpa Merek' }}
                                </span>
                                <Link :href="route('admin.suppliers.show', product.supplier_id)" class="bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 px-3 py-1.5 rounded-md border border-blue-200 dark:border-blue-800 font-semibold hover:bg-blue-100 transition-colors">
                                    Supplier: {{ product.supplier?.supplier_name || 'Tidak Diketahui' }}
                                </Link>
                            </div>
                            
                            <div class="pt-1">
                                <div class="flex flex-wrap items-center gap-3">
                                    <h2 class="text-2xl font-black text-gray-900 dark:text-white leading-tight">{{ product.product_name }}</h2>
                                    
                                    <!-- RATING BADGE -->
                                    <span v-if="product.rating_count > 0 || (product.rating_avg && Number(product.rating_avg) > 0)" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs font-bold bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                        <Star :size="13" class="fill-current text-amber-400" /> {{ Number(product.rating_avg).toFixed(1) }} <span class="text-gray-400 font-normal">({{ product.rating_count }} ulasan)</span>
                                    </span>
                                    <span v-else class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md text-xs text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-800/60 border border-gray-200 dark:border-gray-700 font-medium">
                                        <Star :size="13" class="text-gray-400" /> Belum ada ulasan
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1.5">
                                    Kode Master Produk: <span class="font-mono font-bold text-gray-900 dark:text-white">{{ product.product_code }}</span> | 
                                    Slug URL: <span class="font-mono text-sky-600 dark:text-sky-400 font-bold">/{{ product.slug }}</span>
                                </p>
                            </div>
                        </div>

                        <!-- BARCODE POS BOX -->
                        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-xs flex flex-col items-center justify-between shrink-0 w-full sm:w-[240px]">
                            <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1.5">Barcode POS / SKU</span>
                            
                            <div v-if="barcodeSVG" class="bg-white p-2 rounded-md w-full flex justify-center overflow-hidden max-w-[220px] barcode-svg-container" v-html="barcodeSVG"></div>
                            <div v-else class="text-xs text-gray-400 py-3 font-mono">Barcode Tidak Tersedia</div>
                            
                            <span class="text-xs font-mono tracking-widest font-bold mt-1 text-gray-900 dark:text-gray-200 truncate max-w-full" :title="product.product_code">
                                {{ product.product_code }}
                            </span>
                            
                            <div class="flex gap-2 mt-3 w-full">
                                <a :href="route('admin.products.print-barcode', product.product_id)" target="_blank" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300 text-[10px] font-bold py-1.5 rounded text-center transition-colors">PDF Cetak</a>
                                <a v-if="barcodePNG" :href="'data:image/png;base64,' + barcodePNG" download="barcode.png" class="flex-1 bg-sky-50 hover:bg-sky-100 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300 text-[10px] font-bold py-1.5 rounded text-center flex items-center justify-center gap-1 transition-colors"><DownloadCloud :size="12"/> PNG</a>
                            </div>
                        </div>
                    </div>

                    <!-- DATA STOK & FINANSIAL 4-CARD GRID -->
                    <div>
                        <div class="flex items-center gap-1.5 mb-3 text-gray-500 dark:text-gray-400">
                            <Store :size="16" />
                            <span class="text-[11px] font-bold uppercase tracking-widest">Informasi Stok & Harga Saat Ini</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                            <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Harga Beli Master</p>
                                <p class="text-base font-bold text-gray-700 dark:text-gray-300 font-mono">{{ formatCurrency(product.purchase_price) }}</p>
                            </div>
                            <div class="p-4 bg-emerald-50/70 dark:bg-emerald-950/20 rounded-lg border border-emerald-200/70 dark:border-emerald-900/40">
                                <p class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-widest mb-1">Harga Jual POS</p>
                                <p class="text-base font-black text-emerald-800 dark:text-emerald-300 font-mono">{{ formatCurrency(product.selling_price) }}</p>
                            </div>
                            <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">HPP Rata-Rata</p>
                                <p class="text-base font-bold text-sky-600 dark:text-sky-400 font-mono">{{ formatCurrency(product.average_cost) }}</p>
                            </div>
                            <div class="p-4 rounded-lg border shadow-xs" :class="product.stock_quantity <= (product.reorder_point ?? 5) ? 'bg-rose-50 border-rose-200 dark:bg-rose-950/30 dark:border-rose-900/60' : 'bg-gray-50 border-gray-200 dark:bg-gray-800/50 dark:border-gray-700'">
                                <p class="text-[10px] font-bold uppercase tracking-widest mb-1 flex items-center gap-1" :class="product.stock_quantity <= (product.reorder_point ?? 5) ? 'text-rose-600 dark:text-rose-400' : 'text-gray-400'">
                                    Stok Fisik
                                    <span v-if="product.stock_quantity <= (product.reorder_point ?? 5)" class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                                </p>
                                <p class="text-base font-black font-mono" :class="product.stock_quantity <= (product.reorder_point ?? 5) ? 'text-rose-700 dark:text-rose-400' : 'text-gray-900 dark:text-white'">
                                    {{ product.stock_quantity }} <span class="text-xs font-medium opacity-70">{{ product.unit?.name || 'unit' }}</span>
                                </p>
                                <p v-if="product.stock_quantity <= (product.reorder_point ?? 5)" class="text-[10px] text-rose-600 dark:text-rose-400 mt-1 font-semibold">⚠ Di bawah Reorder Point</p>
                            </div>
                        </div>
                    </div>

                    <!-- SPESIFIKASI EKSPEDISI & PENGIRIMAN -->
                    <div class="p-4 bg-sky-50/60 dark:bg-sky-950/20 rounded-lg border border-sky-200/60 dark:border-sky-900/40 space-y-2">
                        <div class="flex items-center gap-1.5 text-sky-800 dark:text-sky-300">
                            <Truck :size="16" />
                            <span class="text-xs font-bold uppercase tracking-wider">Spesifikasi Pengiriman & Ekspedisi</span>
                        </div>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                            <div>
                                <span class="text-gray-500">Berat Produk:</span>
                                <p class="font-mono font-bold text-gray-900 dark:text-white">{{ product.weight_gram || 0 }} gram</p>
                            </div>
                            <div>
                                <span class="text-gray-500">Panjang (P):</span>
                                <p class="font-mono font-bold text-gray-900 dark:text-white">{{ product.length_cm ? product.length_cm + ' cm' : '—' }}</p>
                            </div>
                            <div>
                                <span class="text-gray-500">Lebar (L):</span>
                                <p class="font-mono font-bold text-gray-900 dark:text-white">{{ product.width_cm ? product.width_cm + ' cm' : '—' }}</p>
                            </div>
                            <div>
                                <span class="text-gray-500">Tinggi (T):</span>
                                <p class="font-mono font-bold text-gray-900 dark:text-white">{{ product.height_cm ? product.height_cm + ' cm' : '—' }}</p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </CardWrapper>

        <!-- ANALISIS KINERJA GLOBAL PRODUK -->
        <CardWrapper class="p-6">
            <div class="flex items-center gap-2 mb-5">
                <ActivityIcon class="text-sky-500" :size="20"/>
                <h3 class="text-base font-bold text-gray-800 dark:text-gray-200">Analisis Kinerja Global Produk</h3>
            </div>
            
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 flex items-start gap-4 shadow-xs">
                    <div class="w-10 h-10 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center shrink-0 dark:bg-teal-950/40 dark:text-teal-400"><Package :size="20"/></div>
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Total Terjual</p>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white mt-1 font-mono">{{ totalSold }} <span class="text-xs font-medium">{{ product.unit?.name }}</span></h3>
                    </div>
                </div>
                
                <div class="p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 flex items-start gap-4 shadow-xs">
                    <div class="w-10 h-10 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center shrink-0 dark:bg-sky-950/40 dark:text-sky-400"><DollarSign :size="20"/></div>
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Pendapatan Kotor</p>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white mt-1 font-mono">{{ formatCurrency(totalRevenue) }}</h3>
                    </div>
                </div>

                <div class="p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 flex items-start gap-4 shadow-xs">
                    <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0" :class="marginPerUnit > 0 ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400' : 'bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400'">
                        <component :is="marginPerUnit > 0 ? TrendingUp : TrendingDown" :size="20" />
                    </div>
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Margin per Unit</p>
                        <h3 class="text-lg font-bold mt-1 font-mono" :class="marginPerUnit > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">{{ formatCurrency(marginPerUnit) }}</h3>
                        <span class="text-[10px] font-bold text-gray-400 font-mono">Margin: {{ marginPercentage.toFixed(1) }}%</span>
                    </div>
                </div>

                <div class="p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 flex items-start gap-4 shadow-xs">
                    <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 dark:bg-indigo-950/40 dark:text-indigo-400"><ActivityIcon :size="20"/></div>
                    <div>
                        <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest">Potensi Laba (Sisa Stok)</p>
                        <h3 class="text-lg font-bold text-indigo-600 dark:text-indigo-400 mt-1 font-mono">{{ formatCurrency(potentialProfit) }}</h3>
                    </div>
                </div>
            </div>
        </CardWrapper>

    </div>
</template>
