<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
import { 
    ShoppingCart, Users, Trophy, Percent, Receipt, ChevronRight, ArrowUpRight
} from 'lucide-vue-next';

const props = defineProps({
    stats: Object,
    charts: Object,
    topClients: Array,
    recentInvoices: Array,
    recentClientOrders: Array,
    user: Object,
});

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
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
        data: [...props.charts.top_products_labels].reverse(), 
        axisLabel: { width: 150, overflow: 'truncate', fontSize: 11 } 
    },
    series: [{ 
        name: 'Kuantitas Terjual', 
        type: 'bar', 
        data: [...props.charts.top_products_data].reverse(), 
        itemStyle: { color: '#3b82f6', borderRadius: [0, 4, 4, 0] },
        label: { show: true, position: 'right', fontSize: 11, fontWeight: 'bold' }
    }]
}));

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
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-blue-50/60 dark:bg-blue-950/10 border border-blue-200 dark:border-blue-900/30 rounded-2xl p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-blue-500/10 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <ShoppingCart :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">Total Sales Order</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.so_breakdown.total }}</p>
                    <p class="text-[11px] text-blue-600 dark:text-blue-400 font-semibold mt-0.5">{{ formatCurrency(stats.so_breakdown.total_value) }}</p>
                </div>
            </div>

            <div class="bg-indigo-50/60 dark:bg-indigo-950/10 border border-indigo-200 dark:border-indigo-900/30 rounded-2xl p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-indigo-500/10 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <Receipt :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">Total Invoice</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.total_invoices }}</p>
                    <p class="text-[11px] text-indigo-600 dark:text-indigo-400 font-semibold mt-0.5">{{ formatCurrency(stats.total_sales_value) }}</p>
                </div>
            </div>

            <div class="bg-green-50/60 dark:bg-green-950/10 border border-green-200 dark:border-green-900/30 rounded-2xl p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-green-500/10 dark:bg-green-900/30 text-green-600 dark:text-green-400 flex items-center justify-center shrink-0">
                    <Trophy :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">Invoice Lunas</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.invoice_breakdown.paid }}</p>
                    <p class="text-[11px] text-green-600 dark:text-green-400 font-semibold mt-0.5">Berhasil Diterima</p>
                </div>
            </div>

            <div class="bg-orange-50/60 dark:bg-orange-950/10 border border-orange-200 dark:border-orange-900/30 rounded-2xl p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-orange-500/10 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                    <Percent :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">Rasio Pelunasan</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.success_rate }}%</p>
                    <p class="text-[11px] text-orange-600 dark:text-orange-400 font-semibold mt-0.5">Keberhasilan Tagihan</p>
                </div>
            </div>
        </div>

        <!-- ================================================================
             ROW 2: Top Products Chart — FULL WIDTH horizontal bar
        ================================================================ -->
        <ChartCard 
            title="Top 15 Produk Terjual (Kuantitas)" 
            subtitle="Produk terlaris berdasarkan total unit terjual"
            :option="topProductsOption" 
            height="480px"
            :showToolbox="true"
            :showDataZoom="false"
        />

        <!-- ================================================================
             ROW 3: Top Clients + SO Status — 2 kolom disandingkan
        ================================================================ -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
            <!-- Top 5 Clients -->
            <div class="bg-white dark:bg-zinc-900 border border-gray-150 dark:border-zinc-800 p-5 rounded-2xl shadow-sm">
                <div class="flex items-center gap-2 border-b border-gray-100 dark:border-zinc-800 pb-3 mb-4">
                    <Trophy :size="16" class="text-yellow-500 shrink-0" />
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Top 5 Klien (By Value)</h4>
                </div>
                <ul v-if="topClients.length > 0" class="space-y-3">
                    <li v-for="(client, idx) in topClients" :key="client.client_id" class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-[11px] shrink-0 font-mono"
                            :class="idx === 0 ? 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900/30 dark:text-yellow-400' 
                                : idx === 1 ? 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300'
                                : idx === 2 ? 'bg-orange-100 text-orange-700 dark:bg-orange-900/30 dark:text-orange-400'
                                : 'bg-gray-100 text-gray-500 dark:bg-zinc-800 dark:text-zinc-400'">
                            #{{ idx + 1 }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs font-bold text-slate-900 dark:text-white truncate">{{ client.client?.client_name || '-' }}</p>
                            <p class="text-[11px] text-green-600 dark:text-green-400 font-bold font-mono mt-0.5">{{ formatCurrency(client.total_spent) }}</p>
                        </div>
                        <ArrowUpRight :size="14" class="text-slate-300 dark:text-zinc-600 shrink-0" />
                    </li>
                </ul>
                <p v-else class="text-xs text-gray-500 text-center py-6">Belum ada data penjualan.</p>
            </div>

            <!-- SO Status Breakdown -->
            <div class="bg-white dark:bg-zinc-900 border border-gray-150 dark:border-zinc-800 p-5 rounded-2xl shadow-sm">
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
        <div class="bg-white dark:bg-zinc-900 border border-gray-150 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-zinc-800">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-blue-500 rounded-full"></span>
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Pesanan Penjualan Terakhir (Sales Order)</h4>
                </div>
                <Link :href="route('admin.client-orders.index')" class="text-xs font-bold text-blue-600 hover:underline inline-flex items-center gap-0.5">
                    Semua SO <ChevronRight :size="14" />
                </Link>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left text-gray-500 dark:text-zinc-400">
                    <thead class="text-[10px] text-gray-600 uppercase bg-gray-50 dark:bg-zinc-800/60 dark:text-zinc-400">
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
                                <Link :href="route('admin.client-orders.show', so.order_id)" class="font-bold text-slate-900 dark:text-white hover:underline font-mono text-[11px]">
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
                        <tr v-if="recentClientOrders.length === 0">
                            <td colspan="4" class="px-5 py-8 text-center text-gray-400 dark:text-zinc-500">Belum ada pesanan penjualan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- ================================================================
             ROW 5: Recent Invoices Table — FULL WIDTH
        ================================================================ -->
        <div class="bg-white dark:bg-zinc-900 border border-gray-150 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-zinc-800">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-indigo-500 rounded-full"></span>
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Faktur Penjualan Terakhir (Invoice)</h4>
                </div>
                <Link :href="route('admin.invoices.index')" class="text-xs font-bold text-indigo-600 hover:underline inline-flex items-center gap-0.5">
                    Semua Invoice <ChevronRight :size="14" />
                </Link>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left text-gray-500 dark:text-zinc-400">
                    <thead class="text-[10px] text-gray-600 uppercase bg-gray-50 dark:bg-zinc-800/60 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 py-3">No. Invoice & Tanggal</th>
                            <th class="px-5 py-3">Klien & Sales</th>
                            <th class="px-5 py-3 text-right">Nilai Tagihan</th>
                            <th class="px-5 py-3 text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="inv in recentInvoices" :key="inv.invoice_id"
                            class="border-b border-gray-100 dark:border-zinc-800 hover:bg-gray-50/50 dark:hover:bg-zinc-800/30 transition-colors">
                            <td class="px-5 py-3">
                                <Link :href="route('admin.invoices.show', inv.invoice_id)" class="font-bold text-slate-900 dark:text-white hover:underline font-mono text-[11px]">
                                    {{ inv.invoice_number }}
                                </Link>
                                <span class="text-[10px] text-gray-400 font-mono mt-0.5 block">{{ formatDate(inv.order_date) }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="font-semibold text-slate-800 dark:text-zinc-200 block">{{ inv.client?.client_name || '-' }}</span>
                                <span class="text-[10px] text-gray-400 dark:text-zinc-500 block">Sales: {{ inv.salesperson ? `${inv.salesperson.first_name} ${inv.salesperson.last_name || ''}`.trim() : '-' }}</span>
                            </td>
                            <td class="px-5 py-3 text-right font-bold text-slate-900 dark:text-white font-mono">
                                {{ formatCurrency(inv.total_amount) }}
                            </td>
                            <td class="px-5 py-3 text-center">
                                <span class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase" :class="getStatusClass(inv.status)">
                                    {{ getStatusLabel(inv.status) }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="recentInvoices.length === 0">
                            <td colspan="4" class="px-5 py-8 text-center text-gray-400 dark:text-zinc-500">Belum ada faktur penjualan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</template>
