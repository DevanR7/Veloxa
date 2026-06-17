<script setup>
import { ref, computed, onMounted } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';

// Import Komponen (Pastikan nama file sudah Anda perbaiki/tukar sesuai instruksi di atas)
import StatCard from '@/Components/Dashboard/StatCard.vue'; 
import ChartCard from '@/Components/Dashboard/ChartCard.vue';

const props = defineProps({
    user: Object,
    availableYears: Array,
    allUsers: Array,
    selectedYear: [String, Number],
    selectedUserId: [String, Number],
    isAdmin: Boolean,
    stats: Object,
    charts: Object,
    pendingActions: Object,
    recentInvoices: Array,
    recentPurchases: Array,
    lowStockProducts: Array,
    canViewFinancials: Boolean,
    canViewInventory: Boolean,
    topClients: Array,
    forecast: Object,
    branches: Array,
    selectedBranchId: [String, Number],
    systemAlerts: Object
});

// ==========================================
// 1. FILTER & STATE MANAGEMENT
// ==========================================
const filters = ref({
    year: props.selectedYear,
    filter_branch_id: props.selectedBranchId || '',
    filter_user_id: props.selectedUserId || ''
});

const applyFilters = () => {
    router.get(route('admin.dashboard'), filters.value, { preserveState: true, preserveScroll: true });
};

const activeTab = ref('sales');
const isLoaded = ref(false);

onMounted(() => {
    setTimeout(() => { isLoaded.value = true; }, 600); // Simulasi Skeleton Loader
});

// Helper Format Rupiah
const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

// ==========================================
// 2. APACHE ECHARTS CONFIGURATIONS
// ==========================================

// A. Area Chart: Arus Kas Operasional
const cashflowOption = computed(() => ({
    tooltip: { trigger: 'axis' },
    legend: { data: ['Pemasukan', 'Pengeluaran'], bottom: 0 },
    grid: { left: '3%', right: '4%', bottom: '15%', containLabel: true },
    xAxis: { type: 'category', boundaryGap: false, data: props.charts.months },
    yAxis: { type: 'value', axisLabel: { formatter: (value) => value / 1000000 + 'M' } },
    series: [
        { 
            name: 'Pemasukan', type: 'line', smooth: true, 
            areaStyle: { opacity: 0.2 }, 
            itemStyle: { color: '#10b981' }, 
            data: props.charts.trend_data_income 
        },
        { 
            name: 'Pengeluaran', type: 'line', smooth: true, 
            areaStyle: { opacity: 0.2 }, 
            itemStyle: { color: '#ef4444' }, 
            data: props.charts.trend_data_expense 
        }
    ]
}));

// B. Pie Chart: Komposisi Beban
const expensePieOption = computed(() => ({
    tooltip: { trigger: 'item', formatter: '{b}: Rp {c} ({d}%)' },
    legend: { bottom: 0, icon: 'circle', itemWidth: 10, itemHeight: 10, textStyle: { fontSize: 10 } },
    series: [{
        type: 'pie',
        radius: ['40%', '70%'],
        avoidLabelOverlap: false,
        itemStyle: { borderRadius: 10, borderColor: '#fff', borderWidth: 2 },
        label: { show: false, position: 'center' },
        emphasis: { label: { show: true, fontSize: 14, fontWeight: 'bold' } },
        labelLine: { show: false },
        data: [
            { value: props.charts.expense_composition[0], name: 'Beban Ops', itemStyle: { color: '#f59e0b' } },
            { value: props.charts.expense_composition[1], name: 'Beli Barang (PO)', itemStyle: { color: '#3b82f6' } },
            { value: props.charts.expense_composition[2], name: 'Beli Aset', itemStyle: { color: '#8b5cf6' } },
            { value: props.charts.expense_composition[3], name: 'Cicilan Pinjaman', itemStyle: { color: '#ef4444' } },
            { value: props.charts.expense_composition[4], name: 'Prive/Modal', itemStyle: { color: '#14b8a6' } }
        ]
    }]
}));

// C. Line Chart: Pergerakan Pinjaman
const loanOption = computed(() => ({
    tooltip: { trigger: 'axis' },
    legend: { data: ['Pencairan Baru', 'Cicilan Dibayar'], bottom: 0 },
    grid: { left: '3%', right: '4%', bottom: '15%', containLabel: true },
    xAxis: { type: 'category', data: props.charts.months },
    yAxis: { type: 'value', axisLabel: { formatter: (value) => value / 1000000 + 'M' } },
    series: [
        { name: 'Pencairan Baru', type: 'line', data: props.charts.loan_data_in, itemStyle: { color: '#6366f1' }, symbolSize: 8 },
        { name: 'Cicilan Dibayar', type: 'line', data: props.charts.loan_data_out, itemStyle: { color: '#f43f5e' }, symbolSize: 8 }
    ]
}));

// D. Bar Chart: AR Aging (Piutang)
const arAgingOption = computed(() => ({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: '3%', right: '4%', bottom: '10%', containLabel: true },
    xAxis: { type: 'category', data: ['< 30 Hari', '30 - 60 Hari', '> 60 Hari'] },
    yAxis: { type: 'value', axisLabel: { formatter: (value) => value / 1000000 + 'M' } },
    series: [{ name: 'Nilai Piutang', type: 'bar', barWidth: '40%', data: props.charts.ar_aging, itemStyle: { color: '#0ea5e9', borderRadius: [4, 4, 0, 0] } }]
}));

// E. Bar Chart: AP Aging (Hutang)
const apAgingOption = computed(() => ({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: '3%', right: '4%', bottom: '10%', containLabel: true },
    xAxis: { type: 'category', data: ['< 30 Hari', '30 - 60 Hari', '> 60 Hari'] },
    yAxis: { type: 'value', axisLabel: { formatter: (value) => value / 1000000 + 'M' } },
    series: [{ name: 'Nilai Hutang', type: 'bar', barWidth: '40%', data: props.charts.ap_aging, itemStyle: { color: '#f97316', borderRadius: [4, 4, 0, 0] } }]
}));

// F. Horizontal Bar Chart: Top Products
const topProductsOption = computed(() => ({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: '3%', right: '4%', bottom: '5%', containLabel: true },
    xAxis: { type: 'value' },
    // ECharts merender dari bawah ke atas, jadi kita reverse arraynya
    yAxis: { type: 'category', data: [...props.charts.top_products_labels].reverse(), axisLabel: { width: 120, overflow: 'truncate' } },
    series: [{ 
        name: 'Kuantitas Terjual', 
        type: 'bar', 
        data: [...props.charts.top_products_data].reverse(), 
        itemStyle: { color: '#3b82f6', borderRadius: [0, 4, 4, 0] },
        label: { show: true, position: 'right' }
    }]
}));

</script>

<template>
    <Head title="Dashboard" />

    <AuthenticatedLayout>
        <div class="space-y-6">

            <template v-if="canViewFinancials">
                <div v-if="systemAlerts.needs_recon" class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-r-xl shadow-sm" role="alert">
                    <div class="flex items-start">
                        <div class="flex-shrink-0"><span class="material-symbols-rounded text-yellow-500 text-xl">warning</span></div>
                        <div class="ml-3">
                            <h3 class="text-sm font-bold text-yellow-800">Peringatan Rekonsiliasi Bank</h3>
                            <div class="mt-1 text-xs text-yellow-700">
                                Terdapat <b>{{ systemAlerts.unreconciled_count }} transaksi bank</b> hingga periode <b>{{ systemAlerts.prev_month_name }}</b> yang belum dicocokkan.
                            </div>
                            <Link :href="route('admin.bank-reconciliations.index')" class="text-xs font-bold text-yellow-800 mt-2 inline-block hover:underline">Selesaikan Sekarang &rarr;</Link>
                        </div>
                    </div>
                </div>

                <div v-if="systemAlerts.needs_closing" class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-xl shadow-sm mt-4" role="alert">
                    <div class="flex items-start">
                        <div class="flex-shrink-0"><span class="material-symbols-rounded text-red-600 text-xl">lock_open</span></div>
                        <div class="ml-3">
                            <h3 class="text-sm font-bold text-red-800">Tutup Buku Tahunan Belum Dilakukan!</h3>
                            <div class="mt-1 text-xs text-red-700">
                                Tahun buku <b>{{ systemAlerts.prev_year }}</b> belum dikunci. Segera lakukan proses Tutup Buku.
                            </div>
                            <Link :href="route('admin.closing-book.index')" class="text-xs font-bold text-red-800 mt-2 inline-block hover:underline">Lakukan Tutup Buku &rarr;</Link>
                        </div>
                    </div>
                </div>
            </template>

            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 p-6 md:p-8">

                <div class="bg-gray-50/50 dark:bg-gray-800/50 p-4 rounded-xl border border-gray-200 dark:border-gray-700 shadow-sm flex flex-col md:flex-row items-center justify-between gap-6 pb-6 border-b mb-6 relative z-30">
                    
                    <div class="flex items-center gap-3.5 w-full md:w-auto shrink-0">
                        <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-blue-600 to-indigo-700 text-white flex items-center justify-center shrink-0 shadow-sm">
                            <span class="material-symbols-rounded text-[26px]">dashboard</span>
                        </div>
                        <div class="flex flex-col justify-center">
                            <h2 class="text-xl font-black text-gray-900 dark:text-white leading-none tracking-tight mb-1.5">Command Center</h2>
                            <p class="text-[13px] font-bold text-blue-600 dark:text-blue-400 leading-none">Periode: Tahun {{ selectedYear }}</p>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-start md:justify-end w-full md:w-auto gap-3 flex-1">
                        
                        <div v-if="user.isGlobal && branches.length > 0" class="w-full sm:w-56">
                            <select v-model="filters.filter_branch_id" @change="applyFilters" class="bg-white border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500 shadow-sm">
                                <option value="">🌍 Semua Cabang (HQ)</option>
                                <option v-for="branch in branches" :key="branch.id" :value="branch.id">
                                    {{ branch.is_hq ? '[HQ] ' : '' }}{{ branch.name }}
                                </option>
                            </select>
                        </div>

                        <div v-if="isAdmin" class="w-full sm:w-56">
                            <select v-model="filters.filter_user_id" @change="applyFilters" class="bg-white border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500 shadow-sm">
                                <option value="">👥 Semua Karyawan</option>
                                <option v-for="u in allUsers" :key="u.user_id" :value="u.user_id">
                                    {{ u.full_name }}
                                </option>
                            </select>
                        </div>

                        <div class="w-full sm:w-32">
                            <select v-model="filters.year" @change="applyFilters" class="bg-white border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500 shadow-sm font-bold text-blue-600 dark:text-blue-400">
                                <option v-for="year in availableYears" :key="year" :value="year">Tahun {{ year }}</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-8">
                    
                    <div class="p-5 h-full flex flex-col relative overflow-hidden border-t-4 border-t-red-500 bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
                        <div class="absolute top-0 right-0 -mt-10 -mr-10 w-32 h-32 bg-gradient-to-br from-red-100 to-orange-50 dark:from-red-900/20 dark:to-orange-900/10 rounded-full blur-3xl pointer-events-none"></div>

                        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700 pb-3 mb-4 shrink-0 relative z-10">
                            <div class="flex items-center gap-2.5">
                                <span class="relative flex h-3 w-3">
                                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                  <span class="relative inline-flex rounded-full h-3 w-3 bg-red-600 border border-white dark:border-gray-800"></span>
                                </span>
                                <h4 class="font-bold text-gray-900 dark:text-white text-sm uppercase tracking-wide">Menunggu Tindakan</h4>
                            </div>
                            <span class="text-[9px] font-black uppercase tracking-widest bg-gray-100 dark:bg-gray-700 text-gray-500 px-2 py-1 rounded-md">Action Required</span>
                        </div>
                        
                        <div class="overflow-y-auto custom-scrollbar flex-1 pr-2 space-y-3 max-h-[240px] relative z-10 pb-2">
                            <div v-if="canViewInventory && lowStockProducts.length > 0" class="flex items-center justify-between p-3 bg-red-50 dark:bg-red-900/20 border border-red-100 dark:border-red-800/50 rounded-xl group hover:shadow-md transition-all">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-red-100 dark:bg-red-900/50 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                                        <span class="material-symbols-rounded text-[20px]">inventory_2</span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-red-900 dark:text-red-300 leading-tight">Stok Menipis (&lt;15)</p>
                                        <p class="text-[10px] text-red-700 dark:text-red-400 mt-0.5"><b>{{ lowStockProducts.length }} Produk</b> butuh re-stock.</p>
                                    </div>
                                </div>
                                <Link :href="route('admin.products.index')" class="shrink-0 bg-red-600 text-white hover:bg-red-700 px-3 py-1.5 rounded-lg text-[11px] font-bold transition-colors shadow-sm">Cek Stok</Link>
                            </div>

                            <div v-if="pendingActions.pending_clearance_count > 0" class="flex items-center justify-between p-3 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800/50 rounded-xl group hover:shadow-md transition-all">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-yellow-200 dark:bg-yellow-900/50 text-yellow-700 dark:text-yellow-500 flex items-center justify-center shrink-0">
                                        <span class="material-symbols-rounded text-[20px]">price_check</span>
                                    </div>
                                    <div>
                                        <p class="text-sm font-bold text-yellow-900 dark:text-yellow-500 leading-tight">Kliring Tertahan</p>
                                        <p class="text-[10px] text-yellow-700 dark:text-yellow-600 mt-0.5"><b>{{ pendingActions.pending_clearance_count }} Transaksi</b></p>
                                    </div>
                                </div>
                                <Link :href="route('admin.payment-clearance.index')" class="shrink-0 bg-yellow-500 text-yellow-950 hover:bg-yellow-600 px-3 py-1.5 rounded-lg text-[11px] font-bold transition-colors shadow-sm">Validasi</Link>
                            </div>

                            <div v-if="lowStockProducts.length === 0 && pendingActions.pending_clearance_count === 0 && pendingActions.invoice_draft === 0" class="flex flex-col items-center justify-center py-10 opacity-60">
                                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center mb-3 border-2 border-dashed border-gray-300 dark:border-gray-600">
                                    <span class="material-symbols-rounded text-3xl text-gray-400">task_alt</span>
                                </div>
                                <p class="text-sm font-bold text-gray-700 dark:text-gray-300">Semua tugas beres!</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-5 xl:col-span-2 h-full flex flex-col bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-100 dark:border-gray-700">
                        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700 pb-3 mb-4 shrink-0">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-rounded text-blue-600">bolt</span>
                                <h4 class="font-bold text-gray-900 dark:text-white text-sm">Pintasan Menu Utama</h4>
                            </div>
                            <span class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest">Akses Disesuaikan</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 pb-2 overflow-y-auto max-h-[240px]">
                            <Link v-if="$can('create-client-orders')" :href="route('admin.client-orders.create')" class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 rounded-xl hover:border-blue-500 hover:shadow-md transition-all group">
                                <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform"><span class="material-symbols-rounded text-[20px]">add_shopping_cart</span></div>
                                <div class="min-w-0"><p class="text-xs font-bold text-gray-900 dark:text-white leading-tight truncate">Buat Pesanan</p><p class="text-[10px] text-gray-500 truncate">Client Order Baru</p></div>
                            </Link>

                            <Link v-if="$can('create-invoices')" :href="route('admin.invoices.create')" class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 rounded-xl hover:border-blue-500 hover:shadow-md transition-all group">
                                <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform"><span class="material-symbols-rounded text-[20px]">receipt_long</span></div>
                                <div class="min-w-0"><p class="text-xs font-bold text-gray-900 dark:text-white leading-tight truncate">Buat Tagihan</p><p class="text-[10px] text-gray-500 truncate">Kirim Invoice</p></div>
                            </Link>

                            <Link v-if="$can('create-purchase-orders')" :href="route('admin.purchase-orders.create')" class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 rounded-xl hover:border-orange-500 hover:shadow-md transition-all group">
                                <div class="w-10 h-10 rounded-lg bg-orange-100 dark:bg-orange-900/40 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform"><span class="material-symbols-rounded text-[20px]">storefront</span></div>
                                <div class="min-w-0"><p class="text-xs font-bold text-gray-900 dark:text-white leading-tight truncate">Beli Barang</p><p class="text-[10px] text-gray-500 truncate">Purchase Order</p></div>
                            </Link>

                            <Link v-if="$can('view-bank-reconciliations')" :href="route('admin.bank-reconciliations.index')" class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 rounded-xl hover:border-indigo-500 hover:shadow-md transition-all group">
                                <div class="w-10 h-10 rounded-lg bg-indigo-100 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform"><span class="material-symbols-rounded text-[20px]">account_balance</span></div>
                                <div class="min-w-0"><p class="text-xs font-bold text-gray-900 dark:text-white leading-tight truncate">Recon Bank</p><p class="text-[10px] text-gray-500 truncate">Mutasi Rekening</p></div>
                            </Link>
                            
                            <Link v-if="$can('view-reports')" :href="route('admin.reports.index')" class="flex items-center gap-3 p-3 bg-gray-50 dark:bg-gray-800/80 border border-gray-200 dark:border-gray-700 rounded-xl hover:border-pink-500 hover:shadow-md transition-all group">
                                <div class="w-10 h-10 rounded-lg bg-pink-100 dark:bg-pink-900/40 text-pink-600 dark:text-pink-400 flex items-center justify-center shrink-0 group-hover:scale-110 transition-transform"><span class="material-symbols-rounded text-[20px]">analytics</span></div>
                                <div class="min-w-0"><p class="text-xs font-bold text-gray-900 dark:text-white leading-tight truncate">Pusat Laporan</p><p class="text-[10px] text-gray-500 truncate">Neraca & Laba Rugi</p></div>
                            </Link>
                        </div>
                    </div>
                </div>

                <template v-if="canViewFinancials">
                    
                    <div v-show="!isLoaded" class="space-y-6 animate-pulse">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div class="h-28 bg-gray-200 dark:bg-gray-700 rounded-2xl"></div>
                            <div class="h-28 bg-gray-200 dark:bg-gray-700 rounded-2xl"></div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
                            <div v-for="i in 8" :key="i" class="h-28 bg-gray-200 dark:bg-gray-700 rounded-2xl"></div>
                        </div>
                        <div class="h-[400px] bg-gray-200 dark:bg-gray-700 rounded-2xl"></div>
                    </div>

                    <div v-show="isLoaded" class="transition-opacity duration-500">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                            <div class="bg-gradient-to-br from-blue-700 to-indigo-900 rounded-2xl p-6 shadow-lg text-white flex items-center justify-between border border-blue-600/50">
                                <div>
                                    <p class="text-blue-100 text-xs font-bold uppercase tracking-widest mb-1">Saldo Kas & Bank Aktif</p>
                                    <h3 class="text-3xl font-black tracking-tight">{{ formatCurrency(stats.liquidity_balance) }}</h3>
                                </div>
                                <div class="w-16 h-16 bg-white/10 backdrop-blur-md rounded-full flex items-center justify-center shrink-0 border border-white/20">
                                    <span class="material-symbols-rounded text-3xl text-white">account_balance</span>
                                </div>
                            </div>

                            <div class="bg-white border border-yellow-300 dark:bg-gray-800 dark:border-yellow-700/50 rounded-2xl p-6 shadow-sm flex items-center justify-between">
                                <div>
                                    <p class="text-yellow-600 dark:text-yellow-500 text-xs font-bold uppercase tracking-widest mb-1 flex items-center gap-1">
                                        <span class="material-symbols-rounded text-[14px]">schedule</span> Menunggu Kliring
                                    </p>
                                    <h3 class="text-2xl font-black text-gray-900 dark:text-white">{{ formatCurrency(pendingActions.pending_clearance_amount) }}</h3>
                                </div>
                                <Link :href="route('admin.payment-clearance.index')" class="shrink-0 bg-yellow-50 border border-yellow-200 text-yellow-700 hover:bg-yellow-100 dark:bg-yellow-900/30 px-4 py-2.5 rounded-lg text-xs font-bold transition-colors shadow-sm">
                                    Tinjau &rarr;
                                </Link>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
                            <StatCard title="Total Pemasukan" :value="stats.revenue" :isCurrency="true" icon="trending_up" color="blue" :trendValue="`${stats.growth_revenue}%`" :trendUp="stats.growth_revenue >= 0" />
                            <StatCard title="Laba Bersih (Net Profit)" :value="stats.net_profit" :isCurrency="true" icon="savings" color="green" :trendValue="`${stats.growth_profit}%`" :trendUp="stats.growth_profit >= 0" />
                            <StatCard title="Piutang Usaha (AR)" :value="stats.receivables_global" :isCurrency="true" icon="request_quote" color="teal" />
                            <StatCard title="Hutang Dagang (AP)" :value="stats.payables" :isCurrency="true" icon="money_off" color="orange" />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-10 border-b border-gray-100 dark:border-gray-700 pb-10">
                            <StatCard title="Nilai Aset Tetap" :value="stats.assets" :isCurrency="true" icon="domain" color="purple" />
                            <StatCard title="Hutang Pinjaman" :value="stats.loans" :isCurrency="true" icon="real_estate_agent" color="red" />
                            <StatCard title="Retur & Koreksi Batal" :value="stats.leakage_this_month" :isCurrency="true" icon="healing" color="yellow" />
                            <StatCard title="Proyeksi Kas (30 Hari)" :value="forecast.net_forecast" :isCurrency="true" icon="insights" :color="forecast.net_forecast >= 0 ? 'blue' : 'red'" />
                        </div>

                        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-10 border-b border-gray-100 dark:border-gray-700 pb-10">
                            <div class="xl:col-span-2">
                                <ChartCard title="Arus Kas Operasional" :option="cashflowOption" height="350px" />
                            </div>
                            <div class="xl:col-span-1">
                                <ChartCard title="Komposisi Beban" :option="expensePieOption" height="350px" />
                            </div>
                            <div class="xl:col-span-3 mt-4">
                                <ChartCard title="Pergerakan Pinjaman" :option="loanOption" height="350px" />
                            </div>
                            <div class="xl:col-span-3 grid grid-cols-1 md:grid-cols-2 gap-6 mt-4">
                                <ChartCard title="Umur Piutang (AR Aging)" :option="arAgingOption" height="300px" />
                                <ChartCard title="Umur Hutang (AP Aging)" :option="apAgingOption" height="300px" />
                            </div>
                        </div>
                    </div>
                </template>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-10 border-t border-gray-100 dark:border-gray-700 pt-8">
                    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 shadow-sm">
                        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700 pb-3 mb-4">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-rounded text-blue-500">shopping_bag</span>
                                <h4 class="font-bold text-gray-900 dark:text-white">Performa Penjualan</h4>
                            </div>
                            <Link :href="route('admin.invoices.index')" class="text-xs font-bold text-blue-600 hover:underline">Lihat Semua</Link>
                        </div>
                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-lg text-center border border-gray-100 dark:border-gray-600">
                                <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest">Total Invoice</p>
                                <p class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ stats.total_invoices }}</p>
                            </div>
                            <div class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg text-center border border-green-100 dark:border-green-800/50">
                                <p class="text-[10px] font-bold text-green-600 dark:text-green-500 uppercase tracking-widest">Lunas (Paid)</p>
                                <p class="text-2xl font-black text-green-700 dark:text-green-400 mt-1">{{ stats.invoice_breakdown.paid || 0 }}</p>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center text-sm border-b border-gray-100 dark:border-gray-700 pb-2">
                                <span class="text-gray-600 dark:text-gray-400">Belum Lunas (Aktif)</span>
                                <span class="font-bold text-yellow-600 dark:text-yellow-500">{{ stats.invoice_breakdown.unpaid_current || 0 }} Dokumen</span>
                            </div>
                            <div class="flex justify-between items-center text-sm border-b border-gray-100 dark:border-gray-700 pb-2">
                                <span class="text-gray-600 dark:text-gray-400">Melebihi Jatuh Tempo</span>
                                <span class="font-bold text-red-600 dark:text-red-400">{{ stats.invoice_breakdown.overdue || 0 }} Dokumen</span>
                            </div>
                        </div>
                    </div>

                    <div v-if="canViewFinancials || $can('view-purchase-orders')" class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 shadow-sm">
                        <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700 pb-3 mb-4">
                            <div class="flex items-center gap-2">
                                <span class="material-symbols-rounded text-orange-500">storefront</span>
                                <h4 class="font-bold text-gray-900 dark:text-white">Status Pembelian (PO)</h4>
                            </div>
                            <Link :href="route('admin.purchase-orders.index')" class="text-xs font-bold text-orange-600 hover:underline">Lihat Semua</Link>
                        </div>
                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div class="bg-gray-50 dark:bg-gray-700/50 p-4 rounded-lg text-center border border-gray-100 dark:border-gray-600">
                                <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest">Total Draft</p>
                                <p class="text-2xl font-black text-gray-900 dark:text-white mt-1">{{ pendingActions.po_draft }}</p>
                            </div>
                            <div class="bg-green-50 dark:bg-green-900/20 p-4 rounded-lg text-center border border-green-100 dark:border-green-800/50">
                                <p class="text-[10px] font-bold text-green-600 dark:text-green-500 uppercase tracking-widest">PO Lunas</p>
                                <p class="text-2xl font-black text-green-700 dark:text-green-400 mt-1">{{ stats.purchase_breakdown?.paid || 0 }}</p>
                            </div>
                        </div>
                        <div class="space-y-3">
                            <div class="flex justify-between items-center text-sm border-b border-gray-100 dark:border-gray-700 pb-2">
                                <span class="text-gray-600 dark:text-gray-400">Belum Lunas (Aktif)</span>
                                <span class="font-bold text-yellow-600 dark:text-yellow-500">{{ stats.purchase_breakdown?.unpaid_current || 0 }} Dokumen</span>
                            </div>
                            <div class="flex justify-between items-center text-sm border-b border-gray-100 dark:border-gray-700 pb-2">
                                <span class="text-gray-600 dark:text-gray-400">Melebihi Jatuh Tempo</span>
                                <span class="font-bold text-red-600 dark:text-red-400">{{ stats.purchase_breakdown?.overdue || 0 }} Dokumen</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 xl:grid-cols-3 gap-8 mb-10 border-b border-gray-100 dark:border-gray-700 pb-10">
                    <div class="xl:col-span-2" v-show="isLoaded">
                        <ChartCard title="Top 15 Produk Terjual (Qty)" :option="topProductsOption" height="400px" />
                    </div>

                    <div v-if="canViewFinancials" class="xl:col-span-1 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 p-5 rounded-xl shadow-sm">
                        <div class="flex items-center gap-2 border-b border-gray-100 dark:border-gray-700 pb-3 mb-4">
                            <span class="material-symbols-rounded text-yellow-500">emoji_events</span>
                            <h4 class="font-bold text-gray-900 dark:text-white">Top 5 Klien (By Value)</h4>
                        </div>
                        <ul v-if="topClients.length > 0" class="space-y-4">
                            <li v-for="(client, idx) in topClients" :key="client.client_id" class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-gray-100 dark:bg-gray-700 flex items-center justify-center font-bold text-gray-500 text-xs shrink-0">
                                    #{{ idx + 1 }}
                                </div>
                                <div class="flex-1 min-w-0">
                                    <p class="text-sm font-bold text-gray-900 dark:text-white truncate">{{ client.client?.client_name || '-' }}</p>
                                    <p class="text-xs text-green-600 dark:text-green-400 font-semibold">{{ formatCurrency(client.total_spent) }}</p>
                                </div>
                            </li>
                        </ul>
                        <p v-else class="text-sm text-gray-500 text-center py-4">Belum ada data penjualan.</p>
                    </div>
                </div>

                <div>
                    <h4 class="font-bold text-gray-900 dark:text-white mb-4">Log Transaksi Terakhir</h4>
                    
                    <div class="bg-gray-50 dark:bg-gray-800 p-1.5 rounded-lg border border-gray-200 dark:border-gray-700 inline-flex gap-1.5 mb-4 shadow-inner">
                        <button @click="activeTab = 'sales'" :class="activeTab === 'sales' ? 'bg-white dark:bg-gray-700 text-blue-600 shadow-sm' : 'text-gray-500'" class="px-4 py-2 text-sm font-medium rounded-md transition-all flex items-center gap-1.5">
                            <span class="material-symbols-rounded text-[16px]">receipt_long</span> Penjualan
                        </button>
                        <button v-if="canViewFinancials || $can('view-purchase-orders')" @click="activeTab = 'purchases'" :class="activeTab === 'purchases' ? 'bg-white dark:bg-gray-700 text-orange-600 shadow-sm' : 'text-gray-500'" class="px-4 py-2 text-sm font-medium rounded-md transition-all flex items-center gap-1.5">
                            <span class="material-symbols-rounded text-[16px]">storefront</span> Pembelian (PO)
                        </button>
                    </div>

                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-xl">
                        <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-800 dark:text-gray-300">
                                <tr>
                                    <th scope="col" class="px-6 py-3">No. Dokumen</th>
                                    <th scope="col" class="px-6 py-3 text-right">Nilai Tagihan</th>
                                    <th scope="col" class="px-6 py-3 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <template v-if="activeTab === 'sales'">
                                    <tr v-for="inv in recentInvoices" :key="inv.invoice_id" class="bg-white border-b dark:bg-gray-900 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                                        <td class="px-6 py-4 font-medium text-gray-900 dark:text-white">
                                            {{ inv.invoice_number }} <br>
                                            <span class="text-xs text-gray-500">{{ inv.client?.client_name }}</span>
                                        </td>
                                        <td class="px-6 py-4 text-right font-bold text-gray-900 dark:text-white">
                                            {{ formatCurrency(inv.total_amount) }}
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="px-2 py-1 text-xs font-bold rounded-md bg-blue-100 text-blue-800">{{ inv.status }}</span>
                                        </td>
                                    </tr>
                                    <tr v-if="recentInvoices.length === 0">
                                        <td colspan="3" class="px-6 py-8 text-center text-gray-500">Belum ada transaksi penjualan.</td>
                                    </tr>
                                </template>

                                <template v-if="activeTab === 'purchases'">
                                    <tr v-for="po in recentPurchases" :key="po.po_id" class="bg-white border-b dark:bg-gray-900 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800">
                                        <td class="px-6 py-4 font-medium text-gray-900 dark:text-white">
                                            {{ po.po_number }} <br>
                                            <span class="text-xs text-gray-500">{{ po.supplier?.supplier_name }}</span>
                                        </td>
                                        <td class="px-6 py-4 text-right font-bold text-gray-900 dark:text-white">
                                            {{ formatCurrency(po.grand_total) }}
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <span class="px-2 py-1 text-xs font-bold rounded-md bg-orange-100 text-orange-800">{{ po.payment_status }}</span>
                                        </td>
                                    </tr>
                                    <tr v-if="recentPurchases.length === 0">
                                        <td colspan="3" class="px-6 py-8 text-center text-gray-500">Belum ada transaksi pembelian.</td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
