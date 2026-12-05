<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
import { 
    Layers, ClipboardList, AlertTriangle, ArrowRightLeft, ChevronRight, CircleCheckBig
} from 'lucide-vue-next';

const props = defineProps({
    pendingActions: Object,
    lowStockProducts: Array,
    lowStockCount: Number,
    recentStockTransfers: Array,
    deadStockProducts: Array,
});

const effectiveLowStockCount = computed(() => {
    if (props.lowStockCount !== undefined && props.lowStockCount !== null) {
        return props.lowStockCount;
    }
    return props.lowStockProducts ? props.lowStockProducts.length : 0;
});

const formattedLowStockCount = computed(() => {
    return effectiveLowStockCount.value > 99 ? '99+' : effectiveLowStockCount.value;
});

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(value);
};

// Bar chart: Low Stock level visualization
const lowStockChartOption = computed(() => {
    const labels = props.lowStockProducts.slice(0, 10).map(p => 
        p.product_name.length > 20 ? p.product_name.substring(0, 20) + '…' : p.product_name
    );
    const values = props.lowStockProducts.slice(0, 10).map(p => 
        p.stocks?.reduce((sum, s) => sum + s.stock_quantity, 0) || 0
    );
    return {
        tooltip: { 
            trigger: 'axis', 
            axisPointer: { type: 'shadow' },
            formatter: (params) => {
                const fullName = props.lowStockProducts[params[0]?.dataIndex]?.product_name || params[0]?.name;
                return `${fullName}<br/><b>Stok: ${params[0]?.value} unit</b>`;
            }
        },
        grid: { left: '3%', right: '6%', bottom: '5%', top: '5%', containLabel: true },
        xAxis: { type: 'value', max: 15, splitLine: { lineStyle: { type: 'dashed' } } },
        yAxis: { 
            type: 'category', 
            data: [...labels].reverse(), 
            axisLabel: { fontSize: 10, width: 130, overflow: 'truncate' } 
        },
        series: [{
            name: 'Stok Tersisa',
            type: 'bar',
            data: [...values].reverse(),
            itemStyle: { 
                borderRadius: [0, 4, 4, 0],
                color: (params) => {
                    const v = params.value;
                    return v <= 5 ? '#ef4444' : v <= 10 ? '#f97316' : '#f59e0b';
                }
            },
            label: { show: true, position: 'right', fontSize: 11, fontWeight: 'bold' },
            markLine: {
                silent: true,
                data: [{ xAxis: 15, name: 'Batas Kritis' }],
                lineStyle: { type: 'dashed', color: '#ef4444', width: 1.5 },
                label: { formatter: 'Batas 15', color: '#ef4444', fontSize: 10 }
            }
        }]
    };
});

const getTransferStatusClass = (status) => {
    const map = {
        completed: 'bg-green-50 text-green-700 border-green-200 dark:bg-green-950/20 dark:text-green-400 dark:border-green-900/30',
        pending: 'bg-yellow-50 text-yellow-700 border-yellow-200 dark:bg-yellow-950/20 dark:text-yellow-400 dark:border-yellow-900/30',
    };
    return map[status] || 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700';
};

const getTransferStatusLabel = (status) => {
    const map = { completed: 'Diterima', pending: 'Dalam Jalan' };
    return map[status] || status;
};
</script>

<template>
    <div class="space-y-6 text-left">

        <!-- ================================================================
             ROW 1: Inventory Stat Cards
        ================================================================ -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-purple-50/60 dark:bg-purple-950/10 border border-purple-200 dark:border-purple-900/30 rounded-md p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-md bg-purple-500/10 dark:bg-purple-900/30 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0">
                    <Layers :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-widest">Mutasi Pending</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ pendingActions.stock_transfers_pending > 99 ? '99+' : pendingActions.stock_transfers_pending }}</p>
                    <p class="text-[11px] text-purple-600 dark:text-purple-400 font-semibold mt-0.5">Perlu Konfirmasi Terima</p>
                </div>
            </div>

            <div class="bg-slate-50 dark:bg-gray-800/40 border border-slate-200 dark:border-gray-700 rounded-md p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-md bg-slate-200/60 dark:bg-gray-700/50 text-slate-500 dark:text-gray-400 flex items-center justify-center shrink-0">
                    <ClipboardList :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-widest">Draft Opname</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ pendingActions.stock_opnames_draft > 99 ? '99+' : pendingActions.stock_opnames_draft }}</p>
                    <p class="text-[11px] text-slate-400 dark:text-gray-500 mt-0.5">Belum Terposting</p>
                </div>
            </div>

            <div class="bg-red-50/60 dark:bg-red-950/10 border border-red-200 dark:border-red-900/30 rounded-md p-5 flex items-center gap-4 relative overflow-hidden">
                <div class="absolute right-0 top-0 w-10 h-10 bg-red-500/10 rounded-bl-full pointer-events-none"></div>
                <div class="w-11 h-11 rounded-md bg-red-500/10 dark:bg-red-900/30 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                    <AlertTriangle :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-red-500 uppercase tracking-widest">Stok Kritis</p>
                    <p class="text-2xl font-black text-red-600 dark:text-red-400 font-mono mt-0.5">{{ formattedLowStockCount }}</p>
                    <p class="text-[11px] text-red-500 font-semibold mt-0.5">Perlu Re-stock Segera</p>
                </div>
            </div>
        </div>

        <!-- ================================================================
             ROW 2: Low Stock Chart — FULL WIDTH horizontal bar
        ================================================================ -->
        <ChartCard 
            v-if="lowStockProducts.length > 0"
            title="Produk dengan Stok Menipis (< 15 unit)" 
            subtitle="Visualisasi level stok kritis — merah ≤5, oranye ≤10, kuning ≤14"
            :option="lowStockChartOption" 
            height="360px"
            :showDataZoom="false"
        />

        <!-- ================================================================
             ROW 3: Low Stock Table + Transfer Table — 2 kolom
        ================================================================ -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
            <!-- Low Stock Products Table -->
            <div class="bg-white dark:bg-gray-900 border border-gray-150 dark:border-gray-800 rounded-md shadow-sm overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center gap-2">
                        <span class="w-1.5 h-4 bg-red-500 rounded-full"></span>
                        <h4 class="font-bold text-gray-900 dark:text-white text-sm">Produk Stok Rendah</h4>
                        <span v-if="effectiveLowStockCount > lowStockProducts.length" class="text-[10px] text-gray-400 font-medium">
                            (Menampilkan {{ lowStockProducts.length }} dari {{ formattedLowStockCount }})
                        </span>
                    </div>
                    <Link :href="route('admin.products.index')" class="text-xs font-bold text-red-600 hover:underline inline-flex items-center gap-0.5">
                        Lihat Produk <ChevronRight :size="14" />
                    </Link>
                </div>
                <div class="overflow-auto max-h-[320px]">
                    <table class="w-full text-xs text-left text-gray-500 dark:text-gray-400">
                        <thead class="sticky top-0 z-10 text-[10px] text-gray-600 uppercase bg-gray-50/95 dark:bg-gray-800/95 backdrop-blur-sm dark:text-gray-400">
                            <tr>
                                <th class="px-5 py-3">Nama Produk</th>
                                <th class="px-5 py-3 text-center">Unit</th>
                                <th class="px-5 py-3 text-right">Stok Tersedia</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="product in lowStockProducts" :key="product.product_id"
                                class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                <td class="px-5 py-3">
                                    <Link :href="route('admin.products.edit', product.product_id)" class="font-semibold text-slate-900 dark:text-white hover:underline block">
                                        {{ product.product_name }}
                                    </Link>
                                    <span class="text-[10px] text-gray-400 font-mono mt-0.5 block">SKU: {{ product.sku || '-' }}</span>
                                </td>
                                <td class="px-5 py-3 text-center text-slate-600 dark:text-gray-300">
                                    {{ product.unit?.unit_name || '-' }}
                                </td>
                                <td class="px-5 py-3 text-right">
                                    <span class="font-bold font-mono text-red-600 dark:text-red-400">
                                        {{ product.stocks?.reduce((sum, s) => sum + s.stock_quantity, 0) || 0 }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="lowStockProducts.length === 0">
                                <td colspan="3" class="px-5 py-8 text-center text-gray-400 dark:text-gray-500">Semua stok produk mencukupi.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Recent Stock Transfers Table -->
            <div class="bg-white dark:bg-gray-900 border border-gray-150 dark:border-gray-800 rounded-md shadow-sm overflow-hidden">
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center gap-2">
                        <span class="w-1.5 h-4 bg-purple-500 rounded-full"></span>
                        <h4 class="font-bold text-gray-900 dark:text-white text-sm">Mutasi / Transfer Stok Terakhir</h4>
                    </div>
                    <Link :href="route('admin.stock-transfers.index')" class="text-xs font-bold text-purple-600 hover:underline inline-flex items-center gap-0.5">
                        Lihat Mutasi <ChevronRight :size="14" />
                    </Link>
                </div>
                <div class="overflow-auto max-h-[320px]">
                    <table class="w-full text-xs text-left text-gray-500 dark:text-gray-400">
                        <thead class="sticky top-0 z-10 text-[10px] text-gray-600 uppercase bg-gray-50/95 dark:bg-gray-800/95 backdrop-blur-sm dark:text-gray-400">
                            <tr>
                                <th class="px-5 py-3">No. Mutasi & Tanggal</th>
                                <th class="px-5 py-3">Asal → Tujuan</th>
                                <th class="px-5 py-3 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="trf in recentStockTransfers" :key="trf.transfer_id"
                                class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                <td class="px-5 py-3">
                                    <span class="font-bold text-slate-900 dark:text-white font-mono text-[11px] block">{{ trf.transfer_number }}</span>
                                    <span class="text-[10px] text-gray-400 font-mono mt-0.5 block">{{ formatDate(trf.transfer_date) }}</span>
                                </td>
                                <td class="px-5 py-3">
                                    <span class="font-semibold text-slate-800 dark:text-gray-200 block">{{ trf.origin_branch?.name || '-' }}</span>
                                    <div class="flex items-center gap-1 mt-0.5">
                                        <ArrowRightLeft :size="10" class="text-slate-400 shrink-0" />
                                        <span class="text-[10px] text-gray-400 dark:text-gray-500">{{ trf.destination_branch?.name || '-' }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-3 text-center">
                                    <span class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase" :class="getTransferStatusClass(trf.status)">
                                        {{ getTransferStatusLabel(trf.status) }}
                                    </span>
                                </td>
                            </tr>
                            <tr v-if="recentStockTransfers.length === 0">
                                <td colspan="3" class="px-5 py-8 text-center text-gray-400 dark:text-gray-500">Belum ada catatan mutasi stok.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ================================================================
             ROW 3: Dead Stock Alert
        ================================================================ -->
        <div class="bg-white dark:bg-gray-900 border border-gray-150 dark:border-gray-800 rounded-md shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-gray-800 bg-red-50/50 dark:bg-red-900/10">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-red-600 rounded-full animate-pulse"></span>
                    <h4 class="font-bold text-red-900 dark:text-red-400 text-sm">Peringatan Dead Stock (> 90 Hari Tanpa Penjualan)</h4>
                </div>
            </div>
            <div class="overflow-auto max-h-[320px]">
                <table class="w-full text-xs text-left text-gray-500 dark:text-gray-400">
                    <thead class="sticky top-0 z-10 text-[10px] text-gray-600 uppercase bg-gray-50/95 dark:bg-gray-800/95 backdrop-blur-sm dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3">Kode / Nama Produk</th>
                            <th class="px-5 py-3 text-right">Stok Tertahan</th>
                            <th class="px-5 py-3 text-right">Nilai Modal Tertahan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="product in deadStockProducts" :key="product.product_code"
                            class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                            <td class="px-5 py-3">
                                <span class="font-bold text-slate-900 dark:text-white block">{{ product.product_name }}</span>
                                <span class="text-[10px] text-gray-400 font-mono mt-0.5 block">SKU: {{ product.product_code || '-' }}</span>
                            </td>
                            <td class="px-5 py-3 text-right font-mono font-bold text-slate-700 dark:text-gray-300">
                                {{ product.stock }}
                            </td>
                            <td class="px-5 py-3 text-right">
                                <span class="font-bold font-mono text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/20 px-2 py-1 rounded">
                                    {{ formatCurrency(product.held_value) }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="!deadStockProducts || deadStockProducts.length === 0">
                            <td colspan="3" class="px-5 py-8 text-center text-gray-400 dark:text-gray-500">
                                <div class="flex flex-col items-center justify-center">
                                    <CircleCheckBig :size="32" class="text-green-500 dark:text-green-400 mb-2" />
                                    <span>Luar biasa! Tidak ada indikasi dead stock.</span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</template>

