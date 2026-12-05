<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import ChartCard from '@/Components/Dashboard/ChartCard.vue';
import { 
    Store, Clipboard, FileText, CheckCircle2, ChevronRight, AlertTriangle, Percent, BarChart, Clock, ShieldCheck
} from 'lucide-vue-next';

const props = defineProps({
    stats: Object,
    charts: Object,
    pendingActions: Object,
    recentPurchases: Array,
});

const formatCurrency = (val) => {
    const num = Number(val) || 0;
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(num);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const formatShortAmount = (v) => {
    if (v === 0) return '0';
    const absVal = Math.abs(v);
    if (absVal >= 1e9) {
        return (v / 1e9).toFixed(1).replace(/\.0$/, '') + 'B';
    }
    if (absVal >= 1e6) {
        return (v / 1e6).toFixed(1).replace(/\.0$/, '') + 'M';
    }
    if (absVal >= 1e3) {
        return (v / 1e3).toFixed(1).replace(/\.0$/, '') + 'K';
    }
    return v.toString();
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

// Bar Chart: AP Aging (Hutang)
const apAgingOption = computed(() => ({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: '3%', right: '4%', bottom: '16%', top: '8%', containLabel: true },
    xAxis: { type: 'category', data: ['< 30 Hari', '30 - 60 Hari', '> 60 Hari'] },
    yAxis: { 
        type: 'value', 
        axisLabel: { formatter: formatShortAmount },
        splitLine: { lineStyle: { type: 'dashed' } }
    },
    series: [{ 
        name: 'Nilai Hutang', type: 'bar', barWidth: '45%', 
        data: props.charts?.ap_aging || [0, 0, 0], 
        itemStyle: { color: '#f97316', borderRadius: [4, 4, 0, 0] } 
    }]
}));

const getPaymentStatusClass = (status) => {
    const map = {
        paid: 'bg-green-50 text-green-700 border-green-200 dark:bg-green-950/20 dark:text-green-400 dark:border-green-900/30',
        unpaid: 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-900/30',
        partially_paid: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/20 dark:text-amber-400 dark:border-amber-900/30',
    };
    return map[status] || 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700';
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
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-4">
            <div class="bg-indigo-50/60 dark:bg-indigo-950/10 border border-indigo-200 dark:border-indigo-900/30 rounded-md p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-md bg-indigo-500/10 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <Store :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-widest">Total Pembelian (PO)</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.purchase_breakdown?.total_po || 0 }}</p>
                    <p class="text-[11px] text-indigo-600 dark:text-indigo-400 font-semibold mt-0.5">{{ formatCurrency(stats.purchase_breakdown?.total_po_value || 0) }}</p>
                </div>
            </div>

            <div class="bg-green-50/60 dark:bg-green-950/10 border border-green-200 dark:border-green-900/30 rounded-md p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-md bg-green-500/10 dark:bg-green-900/30 text-green-600 dark:text-green-400 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-widest">PO Lunas</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.purchase_breakdown?.paid || 0 }}</p>
                    <p class="text-[11px] text-green-600 dark:text-green-400 font-semibold mt-0.5">Selesai Dibayar</p>
                </div>
            </div>

            <div class="bg-orange-50/60 dark:bg-orange-950/10 border border-orange-200 dark:border-orange-900/30 rounded-md p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-md bg-orange-500/10 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                    <Percent :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-widest">Rasio Pelunasan PO</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.po_success_rate || 0 }}%</p>
                    <p class="text-[11px] text-orange-600 dark:text-orange-400 font-semibold mt-0.5">Keberhasilan Bayar</p>
                </div>
            </div>

            <div class="bg-red-50/60 dark:bg-red-950/10 border border-red-200 dark:border-red-900/30 rounded-md p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-md bg-red-500/10 dark:bg-red-900/30 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                    <BarChart :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-gray-400 uppercase tracking-widest">Utang (AP)</p>
                    <p class="text-xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ formatCurrency((stats.purchase_breakdown?.unpaid_current_nominal || 0) + (stats.purchase_breakdown?.partial_nominal || 0) + (stats.purchase_breakdown?.overdue_nominal || 0)) }}</p>
                    <p class="text-[11px] text-red-600 dark:text-red-400 font-semibold mt-0.5">Total Kewajiban</p>
                </div>
            </div>
        </div>

        <!-- ================================================================
             ROW 1.5: Status Alokasi & Jatuh Tempo
        ================================================================ -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <!-- Status Alokasi PO -->
            <div class="bg-white dark:bg-gray-900 border border-gray-150 dark:border-gray-800 p-5 rounded-md shadow-sm">
                <div class="flex items-center gap-2 border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <Store :size="16" class="text-indigo-500 shrink-0" />
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Status Alokasi & Nominal PO</h4>
                </div>
                <div class="space-y-3">
                    <div class="flex justify-between items-center text-xs p-3 rounded-md border border-slate-200 bg-slate-50 dark:border-gray-700 dark:bg-gray-800/50">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                            <span class="text-slate-600 dark:text-gray-300 font-semibold">Draft PO</span>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-slate-700 dark:text-gray-300 font-mono">{{ formatCurrency(stats.purchase_breakdown?.draft_nominal || 0) }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ stats.purchase_breakdown?.draft_count || 0 }} Nota</p>
                        </div>
                    </div>
                    <div class="flex justify-between items-center text-xs p-3 rounded-md border border-red-100 bg-red-50/30 dark:border-red-900/20 dark:bg-red-950/10">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-red-500"></span>
                            <span class="text-slate-600 dark:text-gray-300 font-semibold">Belum Lunas</span>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-red-600 dark:text-red-400 font-mono">{{ formatCurrency(stats.purchase_breakdown?.unpaid_current_nominal || 0) }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ stats.purchase_breakdown?.unpaid_current || 0 }} Nota</p>
                        </div>
                    </div>
                    <div class="flex justify-between items-center text-xs p-3 rounded-md border border-amber-100 bg-amber-50/30 dark:border-amber-900/20 dark:bg-amber-950/10">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <span class="text-slate-600 dark:text-gray-300 font-semibold">Dicicil (Sebagian)</span>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-amber-600 dark:text-amber-400 font-mono">{{ formatCurrency(stats.purchase_breakdown?.partial_nominal || 0) }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ stats.purchase_breakdown?.partial || 0 }} Nota</p>
                        </div>
                    </div>
                    <div class="flex justify-between items-center text-xs p-3 rounded-md border border-green-100 bg-green-50/30 dark:border-green-900/20 dark:bg-green-950/10">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-green-500"></span>
                            <span class="text-slate-600 dark:text-gray-300 font-semibold">Lunas</span>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-green-600 dark:text-green-400 font-mono">{{ formatCurrency(stats.purchase_breakdown?.paid_nominal || 0) }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ stats.purchase_breakdown?.paid || 0 }} Nota</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status Jatuh Tempo -->
            <div class="bg-white dark:bg-gray-900 border border-gray-150 dark:border-gray-800 p-5 rounded-md shadow-sm">
                <div class="flex items-center gap-2 border-b border-gray-100 dark:border-gray-800 pb-3 mb-4">
                    <Clock :size="16" class="text-orange-500 shrink-0" />
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Status Kelancaran (Jatuh Tempo)</h4>
                </div>
                <div class="space-y-3">
                    <div class="flex justify-between items-center text-xs p-3 rounded-md border border-emerald-100 bg-emerald-50/30 dark:border-emerald-900/20 dark:bg-emerald-950/10">
                        <div class="flex items-center gap-2">
                            <ShieldCheck :size="16" class="text-emerald-500" />
                            <span class="text-slate-600 dark:text-gray-300 font-semibold">Rentang Aman (> 7 Hari)</span>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-emerald-600 dark:text-emerald-400 font-mono">{{ formatCurrency(stats.purchase_breakdown?.safe_due_nominal || 0) }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ stats.purchase_breakdown?.safe_due || 0 }} Nota</p>
                        </div>
                    </div>
                    <div class="flex justify-between items-center text-xs p-3 rounded-md border border-orange-100 bg-orange-50/30 dark:border-orange-900/20 dark:bg-orange-950/10">
                        <div class="flex items-center gap-2">
                            <Clock :size="16" class="text-orange-500" />
                            <span class="text-slate-600 dark:text-gray-300 font-semibold">Mendekati (1 - 7 Hari)</span>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-orange-600 dark:text-orange-400 font-mono">{{ formatCurrency(stats.purchase_breakdown?.approaching_due_nominal || 0) }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ stats.purchase_breakdown?.approaching_due || 0 }} Nota</p>
                        </div>
                    </div>
                    <div class="flex justify-between items-center text-xs p-3 rounded-md border border-red-100 bg-red-50/30 dark:border-red-900/20 dark:bg-red-950/10 relative overflow-hidden">
                        <div class="absolute right-0 top-0 w-8 h-8 bg-red-500/10 rounded-bl-full pointer-events-none"></div>
                        <div class="flex items-center gap-2">
                            <AlertTriangle :size="16" class="text-red-500" />
                            <span class="text-slate-600 dark:text-gray-300 font-semibold">Overdue (Lewat Waktu)</span>
                        </div>
                        <div class="text-right z-10 relative">
                            <p class="font-bold text-red-600 dark:text-red-400 font-mono">{{ formatCurrency(stats.purchase_breakdown?.overdue_nominal || 0) }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ stats.purchase_breakdown?.overdue || 0 }} Nota</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================================================================
             ROW 2: PO Status Chart & AP Aging
        ================================================================ -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <ChartCard 
                title="Distribusi Status Purchase Order" 
                subtitle="Ringkasan jumlah PO berdasarkan status pembayaran tahun ini"
                :option="poStatusOption" 
                height="340px"

                :showDataZoom="false"
            />
            
            <ChartCard 
                title="Umur Hutang (AP Aging)" 
                subtitle="Distribusi hutang dagang berdasarkan jatuh tempo"
                :option="apAgingOption" 
                height="340px"

                :showDataZoom="false"
            />
        </div>

        <!-- ================================================================
             ROW 3: Recent Purchases Table — FULL WIDTH
        ================================================================ -->
        <div class="bg-white dark:bg-gray-900 border border-gray-150 dark:border-gray-800 rounded-md shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-gray-800">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-orange-500 rounded-full"></span>
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Pesanan Pembelian Terakhir (Purchase Order)</h4>
                </div>
                <Link :href="route('admin.purchase-orders.index')" class="text-xs font-bold text-orange-600 hover:underline inline-flex items-center gap-0.5">
                    Semua PO <ChevronRight :size="14" />
                </Link>
            </div>
            <div class="overflow-auto max-h-[320px]">
                <table class="w-full text-xs text-left text-gray-500 dark:text-gray-400">
                    <thead class="sticky top-0 z-10 text-[10px] text-gray-600 uppercase bg-gray-50/95 dark:bg-gray-800/95 backdrop-blur-sm dark:text-gray-400">
                        <tr>
                            <th class="px-5 py-3">No. PO & Tanggal</th>
                            <th class="px-5 py-3">Supplier & Pemohon</th>
                            <th class="px-5 py-3 text-right">Total Nilai</th>
                            <th class="px-5 py-3 text-center">Status Bayar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="po in recentPurchases" :key="po.po_id" 
                            class="border-b border-gray-100 dark:border-gray-800 hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                            <td class="px-5 py-3">
                                <Link :href="route('admin.purchase-orders.show', po.po_id)" class="font-bold text-slate-900 dark:text-white hover:underline font-mono text-[11px]">
                                    {{ po.po_number }}
                                </Link>
                                <span class="text-[10px] text-gray-400 font-mono mt-0.5 block">{{ formatDate(po.order_date) }}</span>
                            </td>
                            <td class="px-5 py-3">
                                <span class="font-semibold text-slate-800 dark:text-gray-200 block">{{ po.supplier?.supplier_name || '-' }}</span>
                                <span class="text-[10px] text-gray-400 dark:text-gray-500 block">Pemohon: {{ po.requester?.full_name || '-' }}</span>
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
                            <td colspan="4" class="px-5 py-8 text-center text-gray-400 dark:text-gray-500">Belum ada pesanan pembelian.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</template>

