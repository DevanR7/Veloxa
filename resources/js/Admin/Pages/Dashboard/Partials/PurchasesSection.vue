<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
import { 
    Store, Clipboard, FileText, CheckCircle2, ChevronRight, AlertTriangle
} from 'lucide-vue-next';

const props = defineProps({
    stats: Object,
    pendingActions: Object,
    recentPurchases: Array,
});

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

// Bar chart: PO Status breakdown
const poStatusOption = computed(() => {
    const bd = props.stats.purchase_breakdown || {};
    return {
        tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
        grid: { left: '3%', right: '4%', bottom: '5%', top: '8%', containLabel: true },
        xAxis: { 
            type: 'category', 
            data: ['Draft', 'Belum Lunas (Aktif)', 'Jatuh Tempo', 'Lunas'],
        },
        yAxis: { 
            type: 'value', 
            splitLine: { lineStyle: { type: 'dashed' } },
            axisLabel: { formatter: (v) => v + ' PO' }
        },
        series: [{ 
            name: 'Jumlah PO', 
            type: 'bar', 
            barWidth: '40%',
            data: [
                { value: props.pendingActions.po_draft, itemStyle: { color: '#94a3b8', borderRadius: [4, 4, 0, 0] } },
                { value: bd.unpaid_current || 0, itemStyle: { color: '#3b82f6', borderRadius: [4, 4, 0, 0] } },
                { value: bd.overdue || 0, itemStyle: { color: '#ef4444', borderRadius: [4, 4, 0, 0] } },
                { value: bd.paid || 0, itemStyle: { color: '#10b981', borderRadius: [4, 4, 0, 0] } },
            ],
            label: { show: true, position: 'top', fontSize: 12, fontWeight: 'bold' }
        }]
    };
});

const getPaymentStatusClass = (status) => {
    const map = {
        paid: 'bg-green-50 text-green-700 border-green-200 dark:bg-green-950/20 dark:text-green-400 dark:border-green-900/30',
        unpaid: 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-900/30',
        partially_paid: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/20 dark:text-amber-400 dark:border-amber-900/30',
    };
    return map[status] || 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-zinc-800 dark:text-zinc-400 dark:border-zinc-700';
};

const getPaymentStatusLabel = (status) => {
    const map = { paid: 'Lunas', unpaid: 'Belum Lunas', partially_paid: 'Sebagian' };
    return map[status] || status;
};
</script>

<template>
    <div class="space-y-6 text-left">

        <!-- ================================================================
             ROW 1: PO Stat Cards
        ================================================================ -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-slate-50 dark:bg-zinc-800/40 border border-slate-200 dark:border-zinc-700 rounded-2xl p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-slate-200/60 dark:bg-zinc-700/50 text-slate-500 dark:text-zinc-400 flex items-center justify-center shrink-0">
                    <Clipboard :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">Draft PO</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ pendingActions.po_draft }}</p>
                    <p class="text-[11px] text-slate-400 dark:text-zinc-500 mt-0.5">Belum Terposting</p>
                </div>
            </div>

            <div class="bg-blue-50/60 dark:bg-blue-950/10 border border-blue-200 dark:border-blue-900/30 rounded-2xl p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-blue-500/10 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                    <FileText :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">PO Aktif (Belum Lunas)</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.purchase_breakdown?.unpaid_current || 0 }}</p>
                    <p class="text-[11px] text-blue-600 dark:text-blue-400 font-semibold mt-0.5">Hutang Berjalan</p>
                </div>
            </div>

            <div class="bg-red-50/60 dark:bg-red-950/10 border border-red-200 dark:border-red-900/30 rounded-2xl p-5 flex items-center gap-4 relative overflow-hidden">
                <div class="absolute right-0 top-0 w-10 h-10 bg-red-500/10 rounded-bl-full pointer-events-none"></div>
                <div class="w-11 h-11 rounded-xl bg-red-500/10 dark:bg-red-900/30 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                    <AlertTriangle :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-red-500 uppercase tracking-widest">PO Jatuh Tempo</p>
                    <p class="text-2xl font-black text-red-600 dark:text-red-400 font-mono mt-0.5">{{ stats.purchase_breakdown?.overdue || 0 }}</p>
                    <p class="text-[11px] text-red-500 font-semibold mt-0.5">Melebihi Tenggat</p>
                </div>
            </div>

            <div class="bg-green-50/60 dark:bg-green-950/10 border border-green-200 dark:border-green-900/30 rounded-2xl p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-xl bg-green-500/10 dark:bg-green-900/30 text-green-600 dark:text-green-400 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">PO Lunas</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.purchase_breakdown?.paid || 0 }}</p>
                    <p class="text-[11px] text-green-600 dark:text-green-400 font-semibold mt-0.5">Selesai Dibayar</p>
                </div>
            </div>
        </div>

        <!-- ================================================================
             ROW 2: PO Status Chart — FULL WIDTH bar chart
        ================================================================ -->
        <ChartCard 
            title="Distribusi Status Purchase Order" 
            subtitle="Ringkasan jumlah PO berdasarkan status pembayaran tahun ini"
            :option="poStatusOption" 
            height="340px"
            :showToolbox="true"
        />

        <!-- ================================================================
             ROW 3: Recent Purchases Table — FULL WIDTH
        ================================================================ -->
        <div class="bg-white dark:bg-zinc-900 border border-gray-150 dark:border-zinc-800 rounded-2xl shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-zinc-800">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-orange-500 rounded-full"></span>
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Pesanan Pembelian Terakhir (Purchase Order)</h4>
                </div>
                <Link :href="route('admin.purchase-orders.index')" class="text-xs font-bold text-orange-600 hover:underline inline-flex items-center gap-0.5">
                    Semua PO <ChevronRight :size="14" />
                </Link>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left text-gray-500 dark:text-zinc-400">
                    <thead class="text-[10px] text-gray-600 uppercase bg-gray-50 dark:bg-zinc-800/60 dark:text-zinc-400">
                        <tr>
                            <th class="px-5 py-3">No. PO & Tanggal</th>
                            <th class="px-5 py-3">Supplier & Pemohon</th>
                            <th class="px-5 py-3 text-right">Total Nilai</th>
                            <th class="px-5 py-3 text-center">Status Bayar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="po in recentPurchases" :key="po.po_id" 
                            class="border-b border-gray-100 dark:border-zinc-800 hover:bg-gray-50/50 dark:hover:bg-zinc-800/30 transition-colors">
                            <td class="px-5 py-3">
                                <Link :href="route('admin.purchase-orders.show', po.po_id)" class="font-bold text-slate-900 dark:text-white hover:underline font-mono text-[11px]">
                                    {{ po.po_number }}
                                </Link>
                                <span class="text-[10px] text-gray-400 font-mono mt-0.5 block">{{ formatDate(po.order_date) }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="font-semibold text-slate-800 dark:text-zinc-200 block">{{ po.supplier?.supplier_name || '-' }}</span>
                                <span class="text-[10px] text-gray-400 dark:text-zinc-500 block">Pemohon: {{ po.requester?.full_name || '-' }}</span>
                            </td>
                            <td class="px-5 py-3 text-right font-bold text-slate-900 dark:text-white font-mono">
                                {{ formatCurrency(po.grand_total) }}
                            </td>
                            <td class="px-5 py-3 text-center">
                                <span class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase" :class="getPaymentStatusClass(po.payment_status)">
                                    {{ getPaymentStatusLabel(po.payment_status) }}
                                </span>
                            </td>
                        </tr>
                        <tr v-if="recentPurchases.length === 0">
                            <td colspan="4" class="px-5 py-8 text-center text-gray-400 dark:text-zinc-500">Belum ada pesanan pembelian.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</template>
