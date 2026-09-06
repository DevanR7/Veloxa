<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
import { 
    ShoppingCart, Users, ChevronRight, CheckCircle, Clock, Check
} from 'lucide-vue-next';

const props = defineProps({
    stats: Object,
    charts: Object,
    recentClientOrders: Array,
    user: Object,
});

const formatCurrency = (val) => {
    const num = Number(val) || 0;
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(num);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

// Horizontal Bar Chart: Top Products — FULL WIDTH
const topProductsOption = computed(() => ({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: '3%', right: '8%', bottom: '10%', top: '4%', containLabel: true },
    xAxis: { type: 'value', splitLine: { lineStyle: { type: 'dashed' } } },
    yAxis: { 
        type: 'category', 
        data: [...(props.charts?.top_products_labels || [])].reverse(), 
        axisLabel: { width: 150, overflow: 'truncate', fontSize: 11 } 
    },
    series: [{ 
        name: 'Kuantitas Terjual', 
        type: 'bar', 
        data: [...(props.charts?.top_products_data || [])].reverse(), 
        itemStyle: { color: '#3b82f6', borderRadius: [0, 4, 4, 0] },
        label: { show: true, position: 'right', fontSize: 11, fontWeight: 'bold' }
    }]
}));

// Pareto Chart (80/20 Clients)
const paretoOption = computed(() => {
    return {
        tooltip: {
            trigger: 'axis',
            axisPointer: { type: 'cross' },
            formatter: function (params) {
                let s = `<b>${params[0].name}</b><br/>`;
                params.forEach(p => {
                    if (p.seriesName === 'Total Revenue') {
                        s += `${p.marker} ${p.seriesName}: Rp ${p.value.toLocaleString('id-ID')}<br/>`;
                    } else {
                        s += `${p.marker} ${p.seriesName}: ${p.value}%<br/>`;
                    }
                });
                return s;
            }
        },
        legend: { data: ['Total Revenue', 'Kumulatif %'], bottom: 0 },
        grid: { left: '3%', right: '3%', bottom: '15%', top: '10%', containLabel: true },
        xAxis: {
            type: 'category',
            data: props.charts?.pareto_labels || [],
            axisLabel: { width: 80, overflow: 'truncate', interval: 0, rotate: 30, fontSize: 10 }
        },
        yAxis: [
            { type: 'value', name: 'Pendapatan', splitLine: { lineStyle: { type: 'dashed' } }, axisLabel: { formatter: (v) => (v/1000000 >= 1 ? (v/1000000)+'Jt' : v) } },
            { type: 'value', name: '%', min: 0, max: 100, axisLabel: { formatter: '{value} %' }, splitLine: { show: false } }
        ],
        series: [
            {
                name: 'Total Revenue',
                type: 'bar',
                data: props.charts?.pareto_data || [],
                itemStyle: { color: '#8b5cf6', borderRadius: [4, 4, 0, 0] }
            },
            {
                name: 'Kumulatif %',
                type: 'line',
                yAxisIndex: 1,
                data: props.charts?.pareto_cumulative || [],
                itemStyle: { color: '#ec4899' },
                lineStyle: { width: 3 },
                symbol: 'circle',
                symbolSize: 8
            }
        ]
    };
});

// Status badge helper
const getStatusClass = (status) => {
    const map = {
        completed: 'bg-green-50 text-green-700 border-green-200 dark:bg-green-950/20 dark:text-green-400 dark:border-green-900/30',
        paid: 'bg-green-50 text-green-700 border-green-200 dark:bg-green-950/20 dark:text-green-400 dark:border-green-900/30',
        pending: 'bg-yellow-50 text-yellow-700 border-yellow-200 dark:bg-yellow-950/20 dark:text-yellow-400 dark:border-yellow-900/30',
        processing: 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/20 dark:text-blue-400 dark:border-blue-900/30',
        approved: 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/20 dark:text-indigo-400 dark:border-indigo-900/30',
        partially_paid: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/20 dark:text-amber-400 dark:border-amber-900/30',
        unpaid: 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-900/30',
        rejected: 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-900/30',
    };
    return map[status] || 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-zinc-800 dark:text-zinc-400 dark:border-zinc-700';
};

const getStatusLabel = (status) => {
    const map = {
        completed: 'Selesai', paid: 'Lunas', pending: 'Pending',
        processing: 'Diproses', approved: 'Disetujui',
        partially_paid: 'Sebagian', unpaid: 'Belum Lunas', rejected: 'Dibatalkan',
    };
    return map[status] || status;
};
</script>

<template>
    <div class="space-y-6 text-left">

        <!-- ================================================================
             ROW 1: Sales Summary Stat Cards
        ================================================================ -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-4">
            <div class="bg-blue-50/60 dark:bg-blue-950/10 border border-blue-200 dark:border-blue-900/30 rounded-lg p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-blue-500/10 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <ShoppingCart :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">Total Sales Order</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.so_breakdown.total }}</p>
                    <p class="text-[11px] text-blue-600 dark:text-blue-400 font-semibold mt-0.5" title="Nilai dihitung berdasarkan proporsi persentase komisi Sales Utama dan Sales Melayani">Omset (Disesuaikan Split Komisi): {{ formatCurrency(stats.so_breakdown.total_value) }}</p>
                </div>
            </div>

            <div class="bg-indigo-50/60 dark:bg-indigo-950/10 border border-indigo-200 dark:border-indigo-900/30 rounded-lg p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-indigo-500/10 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <Clock :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">SO Diproses</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.so_breakdown.processing }}</p>
                    <p class="text-[11px] text-indigo-600 dark:text-indigo-400 font-semibold mt-0.5">Sedang Berjalan</p>
                </div>
            </div>

            <div class="bg-yellow-50/60 dark:bg-yellow-950/10 border border-yellow-200 dark:border-yellow-900/30 rounded-lg p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-yellow-500/10 dark:bg-yellow-900/30 text-yellow-600 dark:text-yellow-400 flex items-center justify-center shrink-0">
                    <Check :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">SO Disetujui</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.so_breakdown.approved }}</p>
                    <p class="text-[11px] text-yellow-600 dark:text-yellow-400 font-semibold mt-0.5">Siap Proses</p>
                </div>
            </div>

            <div class="bg-green-50/60 dark:bg-green-950/10 border border-green-200 dark:border-green-900/30 rounded-lg p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-green-500/10 dark:bg-green-900/30 text-green-600 dark:text-green-400 flex items-center justify-center shrink-0">
                    <CheckCircle :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">SO Selesai</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.so_breakdown.completed }}</p>
                    <p class="text-[11px] text-green-600 dark:text-green-400 font-semibold mt-0.5">Dikirim & Diterima</p>
                </div>
            </div>
        </div>

        <!-- ================================================================
             ROW 2: Top Products Chart & Breakdown
        ================================================================ -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
            
            <div class="xl:col-span-2">
                <ChartCard 
                    title="Top 15 Produk Terjual (Kuantitas)" 
                    subtitle="Produk terlaris berdasarkan total unit terjual"
                    :option="topProductsOption" 
                    height="480px"

                    :showDataZoom="false"
                />
            </div>

            <!-- SO Status Breakdown -->
            <div class="bg-white dark:bg-zinc-900 border border-gray-150 dark:border-zinc-800 p-5 rounded-lg shadow-sm">
                <div class="flex items-center gap-2 border-b border-gray-100 dark:border-zinc-800 pb-3 mb-4">
                    <Users :size="16" class="text-blue-500 shrink-0" />
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Status Alokasi Sales Order</h4>
                </div>
                <div class="space-y-2.5">
                    <div v-for="item in [
                        { label: 'SO Pending (Baru)', value: stats.so_breakdown.pending, cls: 'bg-yellow-50 text-yellow-700 border-yellow-200 dark:bg-yellow-950/20 dark:text-yellow-400 dark:border-yellow-900/30' },
                        { label: 'SO Disetujui', value: stats.so_breakdown.approved, cls: 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/20 dark:text-blue-400 dark:border-blue-900/30' },
                        { label: 'SO Diproses', value: stats.so_breakdown.processing, cls: 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/20 dark:text-indigo-400 dark:border-indigo-900/30' },
                        { label: 'SO Selesai', value: stats.so_breakdown.completed, cls: 'bg-green-50 text-green-700 border-green-200 dark:bg-green-950/20 dark:text-green-400 dark:border-green-900/30' },
                        { label: 'SO Dibatalkan', value: stats.so_breakdown.rejected, cls: 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-900/30' },
                    ]" :key="item.label"
                    class="flex justify-between items-center text-xs py-2 border-b border-gray-100 dark:border-zinc-800 last:border-0">
                        <span class="text-slate-500 dark:text-zinc-400">{{ item.label }}</span>
                        <span class="font-bold font-mono px-2 py-0.5 rounded border text-[11px]" :class="item.cls">
                            {{ item.value }} Dokumen
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================================================================
             ROW 4: Recent Sales Orders Table — FULL WIDTH
        ================================================================ -->
        <div class="bg-white dark:bg-zinc-900 border border-gray-150 dark:border-zinc-800 rounded-lg shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-zinc-800">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-blue-500 rounded-full"></span>
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Pesanan Penjualan Terakhir (Sales Order)</h4>
                </div>
                <Link :href="route('admin.sales-orders.index')" class="text-xs font-bold text-blue-600 hover:underline inline-flex items-center gap-0.5">
                    Semua SO <ChevronRight :size="14" />
                </Link>
            </div>
            <div class="overflow-auto max-h-[320px]">
                <table class="w-full text-xs text-left text-gray-500 dark:text-zinc-400">
                    <thead class="sticky top-0 z-10 text-[10px] text-gray-600 uppercase bg-gray-50/95 dark:bg-zinc-800/95 backdrop-blur-sm dark:text-zinc-400">
                        <tr>
                            <th class="px-5 py-3">No. SO & Tanggal</th>
                            <th class="px-5 py-3">Klien & Sales</th>
                            <th class="px-5 py-3 text-right">Total Nilai</th>
                            <th class="px-5 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="so in recentClientOrders" :key="so.order_id" 
                            class="border-b border-gray-100 dark:border-zinc-800 hover:bg-gray-50/50 dark:hover:bg-zinc-800/30 transition-colors">
                            <td class="px-5 py-3">
                                <Link :href="route('admin.sales-orders.show', so.order_id)" class="font-bold text-slate-900 dark:text-white hover:underline font-mono text-[11px]">
                                    {{ so.order_number }}
                                </Link>
                                <span class="text-[10px] text-gray-400 font-mono mt-0.5 block">{{ formatDate(so.order_date) }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="font-semibold text-slate-800 dark:text-zinc-200 block">{{ so.client?.client_name || '-' }}</span>
                                <span class="text-[10px] text-gray-400 dark:text-zinc-500 block">Sales: {{ so.salesperson ? `${so.salesperson.first_name} ${so.salesperson.last_name || ''}`.trim() : '-' }}</span>
                            </td>
                            <td class="px-5 py-3 text-right font-bold text-slate-900 dark:text-white font-mono">
                                {{ formatCurrency(so.total_amount) }}
                            </td>
                            <td class="px-5 py-3 text-center">
                                <span class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase" :class="getStatusClass(so.status)">
                                    {{ getStatusLabel(so.status) }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="!recentClientOrders || recentClientOrders.length === 0">
                            <td colspan="4" class="px-5 py-8 text-center text-gray-400 dark:text-zinc-500">Belum ada pesanan penjualan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</template>

