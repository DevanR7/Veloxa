<script setup>
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';
import AuthenticatedLayout from '../Layouts/AuthenticatedLayout.vue';
import { 
    LayoutDashboard, 
    WalletCards, 
    Banknote, 
    AlertCircle, 
    Package, 
    ArrowRight, 
    Clock,
    ShoppingCart,
    CreditCard,
    FileText,
    PlusCircle,
    Megaphone,
    CheckCircle2,
    TrendingUp,
    Sparkles,
    ChevronRight,
    AlertTriangle,
    Calendar,
    X
} from 'lucide-vue-next';
import StatCard from '@/Components/Dashboard/StatCard.vue';
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import * as echarts from 'echarts';

const props = defineProps({
    client: Object,
    selectedYear: [String, Number],
    availableYears: Array,
    totalPiutang: Number,
    overdueCount: Number,
    overdueAmount: Number,
    totalPaidYear: Number,
    availableBalance: Number,
    pendingBalance: Number,
    draftOrdersCount: { type: Number, default: 0 },
    pendingClientOrdersCount: { type: Number, default: 0 },
    activeClientOrdersCount: { type: Number, default: 0 },
    approvedOrdersCount: { type: Number, default: 0 },
    pendingChangeRequestsCount: { type: Number, default: 0 },
    pendingActivities: Array,
    invoicesForCard: Array,
    announcements: { type: Array, default: () => [] },
    charts: Object
});

const page = usePage();
const isDark = computed(() => document.documentElement.classList.contains('dark'));
const textColor = computed(() => isDark.value ? '#e2e8f0' : '#1e293b');
const splitLineColor = computed(() => isDark.value ? '#334155' : '#f1f5f9');

const showAnnouncement = ref(true);

const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 11) return 'Selamat Pagi';
    if (hour < 15) return 'Selamat Siang';
    if (hour < 18) return 'Selamat Sore';
    return 'Selamat Malam';
});

// Year options for SelectInput component
const yearOptions = computed(() => {
    return (props.availableYears || []).map(year => ({
        label: `Tahun ${year}`,
        value: Number(year)
    }));
});

const onYearChange = (year) => {
    router.get(route('client.dashboard'), { year: Number(year) }, { preserveState: false, preserveScroll: true });
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const getDaysDueBadge = (inv) => {
    if (!inv.due_date) return null;
    const due = new Date(inv.due_date);
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    due.setHours(0, 0, 0, 0);
    
    const diffTime = due - today;
    const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
    
    if (diffDays < 0) {
        return { text: `Terlewat ${Math.abs(diffDays)} hari`, color: 'bg-red-100 text-red-700 dark:bg-red-950/60 dark:text-red-400 border-red-200 dark:border-red-800/40' };
    } else if (diffDays === 0) {
        return { text: 'Jatuh Tempo Hari Ini', color: 'bg-orange-100 text-orange-700 dark:bg-orange-950/60 dark:text-orange-400 border-orange-200 dark:border-orange-800/40' };
    } else if (diffDays <= 3) {
        return { text: `H-${diffDays} Jatuh Tempo`, color: 'bg-amber-100 text-amber-700 dark:bg-amber-950/60 dark:text-amber-400 border-amber-200 dark:border-amber-800/40' };
    } else {
        return { text: `H-${diffDays}`, color: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/40' };
    }
};

// --- ECharts Options ---
const trendChartOption = computed(() => ({
    tooltip: { trigger: 'axis' },
    grid: { left: '3%', right: '4%', bottom: '5%', containLabel: true },
    xAxis: {
        type: 'category',
        data: props.charts?.months || [],
        axisLabel: { color: textColor.value },
        axisLine: { lineStyle: { color: splitLineColor.value } }
    },
    yAxis: {
        type: 'value',
        axisLabel: { 
            color: textColor.value,
            formatter: (val) => {
                if(val >= 1000000) return 'Rp ' + (val / 1000000) + 'Jt';
                if(val >= 1000) return 'Rp ' + (val / 1000) + 'K';
                return 'Rp ' + val;
            }
        },
        splitLine: { lineStyle: { color: splitLineColor.value } }
    },
    series: [
        {
            name: 'Total Pembelian',
            type: 'line',
            smooth: true,
            data: props.charts?.trend_purchases || [],
            itemStyle: { color: '#0284c7' },
            areaStyle: {
                color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                    { offset: 0, color: 'rgba(2, 132, 199, 0.45)' },
                    { offset: 1, color: 'rgba(2, 132, 199, 0.0)' }
                ])
            }
        }
    ]
}));

const agingChartOption = computed(() => ({
    tooltip: { trigger: 'item', formatter: '{a} <br/>{b}: Rp {c} ({d}%)' },
    legend: { bottom: '0', textStyle: { color: textColor.value } },
    series: [
        {
            name: 'Aging Piutang',
            type: 'pie',
            radius: ['40%', '70%'],
            avoidLabelOverlap: false,
            itemStyle: {
                borderRadius: 6,
                borderColor: isDark.value ? '#18181b' : '#fff',
                borderWidth: 2
            },
            label: { show: false, position: 'center' },
            emphasis: {
                label: { show: true, fontSize: 14, fontWeight: 'bold' }
            },
            labelLine: { show: false },
            data: [
                { value: props.charts?.aging_data?.[0] || 0, name: props.charts?.aging_labels?.[0] || 'Belum JT', itemStyle: { color: '#22c55e' } }, 
                { value: props.charts?.aging_data?.[1] || 0, name: props.charts?.aging_labels?.[1] || '1-30 Hari', itemStyle: { color: '#f59e0b' } }, 
                { value: props.charts?.aging_data?.[2] || 0, name: props.charts?.aging_labels?.[2] || '31-60 Hari', itemStyle: { color: '#f97316' } }, 
                { value: props.charts?.aging_data?.[3] || 0, name: props.charts?.aging_labels?.[3] || '>60 Hari', itemStyle: { color: '#ef4444' } }  
            ]
        }
    ]
}));

const topProductsOption = computed(() => ({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: '3%', right: '4%', bottom: '5%', containLabel: true },
    xAxis: {
        type: 'value',
        axisLabel: { color: textColor.value },
        splitLine: { lineStyle: { color: splitLineColor.value } }
    },
    yAxis: {
        type: 'category',
        data: props.charts?.top_products_labels || [],
        axisLabel: { color: textColor.value, width: 100, overflow: 'truncate' },
        axisLine: { lineStyle: { color: splitLineColor.value } },
        inverse: true
    },
    series: [
        {
            name: 'Kuantitas',
            type: 'bar',
            data: props.charts?.top_products_data || [],
            itemStyle: { color: '#0284c7', borderRadius: [0, 4, 4, 0] }
        }
    ]
}));
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Dashboard Portal Klien TDS" />

        <!-- 1. HERO WELCOME & QUICK ACTIONS BANNER (CLIENT BLUE THEME, CRISP ROUNDED-LG) -->
        <div class="relative overflow-hidden rounded-lg bg-gradient-to-r from-blue-900 via-slate-900 to-blue-950 text-white p-6 md:p-7 mb-6 shadow-lg border border-blue-800/40">
            <!-- Background Ambient Glow Effects -->
            <div class="absolute -top-24 -right-24 w-96 h-96 bg-blue-500/15 rounded-full blur-3xl pointer-events-none"></div>
            <div class="absolute -bottom-24 -left-24 w-96 h-96 bg-sky-500/10 rounded-full blur-3xl pointer-events-none"></div>

            <div class="relative z-10 flex flex-col lg:flex-row justify-between items-start lg:items-center gap-6">
                <!-- Left: Greeting & Client Details -->
                <div class="space-y-2 max-w-2xl">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-white/10 backdrop-blur-md border border-white/15 text-xs font-medium text-sky-200">
                        <Sparkles class="w-3.5 h-3.5 text-amber-300" />
                        <span>{{ greeting }}, <strong>{{ client?.company_name || client?.name || 'Mitra TDS' }}</strong></span>
                    </div>
                    
                    <h1 class="text-2xl md:text-3xl font-extrabold tracking-tight text-white flex items-center gap-2">
                        Portal Klien TDS
                    </h1>
                    
                    <p class="text-sky-100/80 text-sm md:text-base leading-relaxed">
                        Kelola pesanan barang, pantau status tagihan, dan ajukan transaksi dalam satu panel terpadu TDS.
                    </p>

                    <!-- Alert pill inside hero if overdue -->
                    <div class="pt-2 flex flex-wrap items-center gap-2">
                        <div v-if="client?.branch" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-white/10 border border-white/15 text-xs font-medium text-sky-100">
                            <span>🏢 Cabang: <strong>{{ client.branch.name }}</strong></span>
                        </div>
                        <div v-else class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-amber-500/20 border border-amber-400/40 text-xs font-semibold text-amber-200">
                            <AlertTriangle class="w-3.5 h-3.5 text-amber-300" />
                            <span>Cabang Belum Di-set (Hubungi Admin)</span>
                        </div>

                        <div v-if="client?.salesperson" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md bg-white/10 border border-white/15 text-xs font-medium text-sky-100">
                            <span>👤 PIC Sales: <strong>{{ client.salesperson.first_name }} {{ client.salesperson.last_name }}</strong></span>
                        </div>

                        <div v-if="overdueCount > 0" class="inline-flex items-center gap-2 px-3 py-1.5 rounded-md bg-red-500/20 border border-red-400/30 text-xs font-semibold text-red-200 backdrop-blur-sm">
                            <AlertCircle class="w-4 h-4 text-red-400" />
                            <span>{{ overdueCount }} Tagihan Overdue ({{ formatCurrency(overdueAmount) }})</span>
                            <Link v-if="route().has('client.invoices.index')" :href="route('client.invoices.index')" class="ml-1 underline hover:text-white font-bold">Bayar Sekarang &rarr;</Link>
                        </div>
                    </div>
                </div>

                <!-- Right: Year Dropdown Select (Menggunakan Komponen SelectInput.vue System) -->
                <div class="flex flex-col items-start lg:items-end gap-1.5 w-full lg:w-auto">
                    <div class="w-44 sm:w-48">
                        <SelectInput
                            :modelValue="Number(selectedYear)"
                            @update:modelValue="onYearChange"
                            :options="yearOptions"
                            optionLabel="label"
                            optionValue="value"
                            :filter="false"
                            :showClear="false"
                            placeholder="Pilih Tahun"
                        />
                    </div>
                </div>
            </div>

            <!-- QUICK SHORTCUT BUTTONS -->
            <div class="relative z-10 mt-6 pt-6 border-t border-white/10 grid grid-cols-2 sm:grid-cols-4 gap-3">
                <Link 
                    v-if="route().has('client.client-orders.create')" 
                    :href="route('client.client-orders.create')"
                    class="flex items-center gap-3 p-3 rounded-md bg-gradient-to-r from-blue-600 to-sky-600 hover:from-blue-500 hover:to-sky-500 text-white font-semibold text-sm transition-all shadow-md shadow-blue-950/40 group"
                >
                    <div class="p-2 rounded-md bg-white/20 group-hover:scale-105 transition-transform">
                        <PlusCircle class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <div class="font-bold">Buat Pesanan</div>
                        <div class="text-xs text-sky-100 font-normal">Order Online Baru</div>
                    </div>
                </Link>

                <Link 
                    v-if="route().has('client.invoices.index')" 
                    :href="route('client.invoices.index')"
                    class="flex items-center gap-3 p-3 rounded-md bg-gradient-to-r from-emerald-600 to-teal-600 hover:from-emerald-500 hover:to-teal-500 text-white font-semibold text-sm transition-all shadow-md shadow-emerald-950/40 group"
                >
                    <div class="p-2 rounded-md bg-white/20 group-hover:scale-105 transition-transform">
                        <CreditCard class="w-5 h-5 text-white" />
                    </div>
                    <div>
                        <div class="font-bold">Bayar Tagihan</div>
                        <div class="text-xs text-emerald-100 font-normal">Bayar Sekaligus</div>
                    </div>
                </Link>

                <Link 
                    v-if="route().has('client.client-orders.index')" 
                    :href="route('client.client-orders.index')"
                    class="flex items-center gap-3 p-3 rounded-md bg-white/10 hover:bg-white/20 text-white font-semibold text-sm backdrop-blur-md border border-white/15 transition-all group"
                >
                    <div class="p-2 rounded-md bg-white/15 group-hover:scale-105 transition-transform">
                        <ShoppingCart class="w-5 h-5 text-sky-200" />
                    </div>
                    <div>
                        <div class="font-bold">Pesanan Saya</div>
                        <div class="text-xs text-sky-200 font-normal">Daftar & Tracking</div>
                    </div>
                </Link>

                <Link 
                    v-if="route().has('client.invoices.index')" 
                    :href="route('client.invoices.index')"
                    class="flex items-center gap-3 p-3 rounded-md bg-white/10 hover:bg-white/20 text-white font-semibold text-sm backdrop-blur-md border border-white/15 transition-all group"
                >
                    <div class="p-2 rounded-md bg-white/15 group-hover:scale-105 transition-transform">
                        <FileText class="w-5 h-5 text-sky-200" />
                    </div>
                    <div>
                        <div class="font-bold">Riwayat Tagihan</div>
                        <div class="text-xs text-sky-200 font-normal">Faktur & Status</div>
                    </div>
                </Link>
            </div>
        </div>

        <!-- 2. ANNOUNCEMENT BROADCAST WIDGET -->
        <div v-if="showAnnouncement && Array.isArray(announcements) && announcements.length > 0" class="mb-6 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/50 p-4 shadow-sm relative transition-all">
            <div class="flex items-start justify-between gap-4">
                <div class="flex items-start gap-3">
                    <div class="p-2 bg-amber-500 text-white rounded-md shrink-0 mt-0.5 shadow-sm">
                        <Megaphone class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="font-bold text-amber-900 dark:text-amber-200 text-sm">Informasi Terkini</span>
                            <span v-if="announcements[0]?.date" class="text-xs px-2 py-0.5 rounded bg-amber-200 dark:bg-amber-900/60 text-amber-800 dark:text-amber-300 font-medium">{{ announcements[0].date }}</span>
                        </div>
                        <h4 class="font-semibold text-gray-800 dark:text-gray-100 text-sm mt-0.5">{{ announcements[0]?.title }}</h4>
                        <p class="text-xs text-gray-600 dark:text-gray-300 mt-1 line-clamp-2 leading-relaxed">{{ announcements[0]?.content }}</p>
                    </div>
                </div>
                <button @click="showAnnouncement = false" class="text-amber-700 dark:text-amber-400 hover:text-amber-900 p-1 rounded hover:bg-amber-200/50">
                    <X class="w-4 h-4" />
                </button>
            </div>
        </div>

        <!-- 3. AKTIVITAS TERTUNDA / MENUNGGU (DI ATAS AGAR LANGSUNG KELIHATAN) -->
        <div v-if="Array.isArray(pendingActivities) && pendingActivities.length > 0" class="mb-6 bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-orange-200 dark:border-orange-950/60 overflow-hidden">
            <div class="px-5 py-3.5 bg-orange-50/70 dark:bg-orange-950/30 border-b border-orange-100 dark:border-orange-900/40 flex items-center justify-between">
                <h3 class="font-bold text-orange-900 dark:text-orange-200 flex items-center gap-2 text-sm">
                    <Clock class="w-4 h-4 text-orange-500 animate-pulse" />
                    Aktivitas Menunggu Peninjauan Anda ({{ pendingActivities.length }})
                </h3>
                <span class="text-xs text-orange-700 dark:text-orange-400 font-medium">Tindakan Diperlukan</span>
            </div>
            <div class="divide-y divide-gray-100 dark:divide-zinc-800/60">
                <div v-for="act in pendingActivities" :key="act.id || act.order_id" class="px-5 py-3 flex items-center justify-between gap-4 hover:bg-gray-50 dark:hover:bg-zinc-800/40 transition-colors">
                    <div class="flex items-center gap-3">
                        <div class="p-2 rounded-md bg-orange-100 dark:bg-orange-950/60 text-orange-600 dark:text-orange-400 shrink-0">
                            <Package v-if="act.order_number" class="w-4 h-4" />
                            <Clock v-else class="w-4 h-4" />
                        </div>
                        <div>
                            <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">
                                <template v-if="act.order_number">
                                    Pesanan {{ act.order_number }}
                                </template>
                                <template v-else>
                                    Perubahan Pesanan {{ act.order?.order_number }}
                                </template>
                            </p>
                            <p class="text-xs text-gray-500 mt-0.5">{{ new Date(act.created_at).toLocaleDateString('id-ID') }} &bull; Menunggu ulasan atau konfirmasi admin</p>
                        </div>
                    </div>
                    <Link 
                        v-if="act.order_number && route().has('client.client-orders.show')" 
                        :href="route('client.client-orders.show', act.order_id)" 
                        class="px-3 py-1.5 rounded bg-orange-50 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300 hover:bg-orange-500 hover:text-white font-semibold text-xs transition-colors flex items-center gap-1 shrink-0"
                    >
                        Tinjau <ArrowRight class="w-3.5 h-3.5" />
                    </Link>
                </div>
            </div>
        </div>

        <!-- 4. ORDER STATUS BADGES / METRICS -->
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <Link 
                v-if="route().has('client.client-orders.index')" 
                :href="route('client.client-orders.index', { status: 'draft' })"
                class="bg-white dark:bg-zinc-900 p-4 rounded-lg border border-gray-100 dark:border-zinc-800 shadow-sm hover:border-slate-300 dark:hover:border-zinc-700 transition-all flex items-center justify-between group"
            >
                <div>
                    <span class="text-xs text-gray-500 dark:text-gray-400 font-medium">Draft Pesanan</span>
                    <div class="text-xl font-extrabold text-gray-800 dark:text-white mt-1">{{ draftOrdersCount }}</div>
                </div>
                <div class="p-2.5 rounded-md bg-gray-50 dark:bg-zinc-800 text-gray-600 dark:text-gray-400 group-hover:bg-slate-100 dark:group-hover:bg-zinc-700 transition-colors">
                    <FileText class="w-5 h-5" />
                </div>
            </Link>

            <Link 
                v-if="route().has('client.client-orders.index')" 
                :href="route('client.client-orders.index', { status: 'pending_review' })"
                class="bg-white dark:bg-zinc-900 p-4 rounded-lg border border-gray-100 dark:border-zinc-800 shadow-sm hover:border-amber-300 dark:hover:border-amber-800 transition-all flex items-center justify-between group"
            >
                <div>
                    <span class="text-xs text-amber-600 dark:text-amber-400 font-semibold">Menunggu Peninjauan</span>
                    <div class="text-xl font-extrabold text-amber-600 dark:text-amber-400 mt-1">{{ pendingClientOrdersCount }}</div>
                </div>
                <div class="p-2.5 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 group-hover:bg-amber-100 dark:group-hover:bg-amber-900/60 transition-colors">
                    <Clock class="w-5 h-5" />
                </div>
            </Link>

            <Link 
                v-if="route().has('client.client-orders.index')" 
                :href="route('client.client-orders.index', { status: 'approved' })"
                class="bg-white dark:bg-zinc-900 p-4 rounded-lg border border-gray-100 dark:border-zinc-800 shadow-sm hover:border-emerald-300 dark:hover:border-emerald-800 transition-all flex items-center justify-between group"
            >
                <div>
                    <span class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold">Disetujui / Diproses</span>
                    <div class="text-xl font-extrabold text-emerald-600 dark:text-emerald-400 mt-1">{{ approvedOrdersCount }}</div>
                </div>
                <div class="p-2.5 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 group-hover:bg-emerald-100 dark:group-hover:bg-emerald-900/60 transition-colors">
                    <CheckCircle2 class="w-5 h-5" />
                </div>
            </Link>

            <Link 
                v-if="route().has('client.client-orders.index')" 
                :href="route('client.client-orders.index')"
                class="bg-white dark:bg-zinc-900 p-4 rounded-lg border border-gray-100 dark:border-zinc-800 shadow-sm hover:border-purple-300 dark:hover:border-purple-800 transition-all flex items-center justify-between group"
            >
                <div>
                    <span class="text-xs text-purple-600 dark:text-purple-400 font-semibold">Revisi Menunggu</span>
                    <div class="text-xl font-extrabold text-purple-600 dark:text-purple-400 mt-1">{{ pendingChangeRequestsCount }}</div>
                </div>
                <div class="p-2.5 rounded-md bg-purple-50 dark:bg-purple-950/40 text-purple-600 dark:text-purple-400 group-hover:bg-purple-100 dark:group-hover:bg-purple-900/60 transition-colors">
                    <AlertTriangle class="w-5 h-5" />
                </div>
            </Link>
        </div>

        <!-- 5. KEY FINANCIAL METRICS -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <StatCard
                title="Total Piutang Aktif"
                :value="totalPiutang"
                :isCurrency="true"
                :icon="WalletCards"
                color="blue"
            />
            
            <StatCard
                title="Tagihan Overdue"
                :value="overdueAmount"
                :isCurrency="true"
                :icon="AlertCircle"
                color="red"
                :trendValue="`${overdueCount} Tagihan`"
                :trendUp="false"
            />
            
            <StatCard
                title="Sisa Saldo Deposit"
                :value="availableBalance"
                :isCurrency="true"
                :icon="Banknote"
                color="green"
            />

            <StatCard
                title="Total Pembayaran YTD"
                :value="totalPaidYear"
                :isCurrency="true"
                :icon="TrendingUp"
                color="primary"
            />
        </div>

        <!-- 6. CHARTS ROW 1: TREN PEMBELIAN BULANAN (FULL WIDTH) -->
        <div class="mb-6">
            <ChartCard 
                title="Tren Pembelian Bulanan" 
                :subtitle="`Tahun ${selectedYear}`"
                :option="trendChartOption"
                height="340px"
            />
        </div>

        <!-- 7. CHARTS ROW 2: BAGI DUA (TOP 10 PRODUK TERLARIS & KOMPOSISI AGING PIUTANG) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">
            <ChartCard 
                title="Top 10 Produk Terlaris" 
                :subtitle="`Tahun ${selectedYear}`"
                :option="topProductsOption"
                height="360px"
            >
                <template #header-actions>
                    <Link 
                        v-if="route().has('client.client-orders.create')" 
                        :href="route('client.client-orders.create')"
                        class="text-xs text-primary-600 hover:text-primary-700 font-medium flex items-center gap-1"
                    >
                        Pesan Lagi <ChevronRight class="w-3.5 h-3.5" />
                    </Link>
                </template>
            </ChartCard>

            <ChartCard 
                title="Komposisi Aging Piutang" 
                :option="agingChartOption"
                height="360px"
            />
        </div>
        
        <!-- 8. BOTTOM ROW: DAFTAR TAGIHAN-TAGIHAN -->
        <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 flex flex-col mb-6">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-zinc-800 flex justify-between items-center">
                <h3 class="font-bold text-gray-800 dark:text-white flex items-center gap-2 text-sm">
                    <span class="w-1.5 h-4 bg-red-500 rounded-sm shrink-0"></span>
                    Daftar Tagihan & Status Jatuh Tempo
                </h3>
                <Link v-if="route().has('client.invoices.index')" :href="route('client.invoices.index')" class="text-xs text-primary-600 hover:text-primary-700 font-medium">Lihat Semua Tagihan &rarr;</Link>
            </div>
            <div class="p-0 overflow-x-auto">
                <div v-if="!Array.isArray(invoicesForCard) || invoicesForCard.length === 0" class="p-8 text-center text-gray-500 text-sm">
                    <CheckCircle2 class="w-8 h-8 text-emerald-500 mx-auto mb-2 opacity-80" />
                    Tidak ada tagihan aktif. Akun Anda dalam kondisi aman!
                </div>
                <template v-else>
                    <div class="divide-y divide-gray-50 dark:divide-zinc-800/60">
                        <div v-for="inv in invoicesForCard" :key="inv.invoice_id" class="px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 hover:bg-gray-50 dark:hover:bg-zinc-800/50 transition-colors">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <Link v-if="route().has('client.invoices.show')" :href="route('client.invoices.show', inv.invoice_id)" class="text-sm font-bold text-gray-800 dark:text-gray-100 hover:text-primary-600 dark:hover:text-primary-400">
                                        {{ inv.invoice_number }}
                                    </Link>
                                    <span v-else class="text-sm font-bold text-gray-800 dark:text-gray-100">{{ inv.invoice_number }}</span>
                                    <span v-if="getDaysDueBadge(inv)" :class="['px-2 py-0.5 rounded text-[11px] font-medium border', getDaysDueBadge(inv).color]">
                                        {{ getDaysDueBadge(inv).text }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-500">Jatuh Tempo: <strong>{{ new Date(inv.due_date).toLocaleDateString('id-ID') }}</strong></p>
                            </div>
                            <div class="flex items-center gap-4 justify-between sm:justify-end">
                                <div class="text-right">
                                    <span class="text-xs text-gray-400 block">Sisa Tagihan</span>
                                    <span class="text-sm font-extrabold text-red-600 dark:text-red-400">{{ formatCurrency(inv.sisa_tagihan_cepat) }}</span>
                                </div>
                                <Link 
                                    v-if="route().has('client.invoices.show')" 
                                    :href="route('client.invoices.show', inv.invoice_id)" 
                                    class="px-3 py-1.5 rounded bg-primary-600 hover:bg-primary-700 text-white font-semibold text-xs transition-colors shrink-0 shadow-sm"
                                >
                                    Bayar Sekarang &rarr;
                                </Link>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
