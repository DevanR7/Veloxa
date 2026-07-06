<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { 
    Receipt, Trophy, Percent, ChevronRight, ArrowUpRight, BarChart, CheckCircle2, Clock, AlertTriangle, ShieldCheck
} from 'lucide-vue-next';

const props = defineProps({
    stats: Object,
    charts: Object,
    topClients: Array,
    recentInvoices: Array,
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

// Status badge helper
const getStatusClass = (status) => {
    const map = {
        paid: 'bg-green-50 text-green-700 border-green-200 dark:bg-green-950/20 dark:text-green-400 dark:border-green-900/30',
        partially_paid: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/20 dark:text-amber-400 dark:border-amber-900/30',
        unpaid: 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-900/30',
        cancelled: 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-zinc-800 dark:text-zinc-400 dark:border-zinc-700',
    };
    return map[status] || 'bg-slate-100 text-slate-600 border-slate-200 dark:bg-zinc-800 dark:text-zinc-400 dark:border-zinc-700';
};

const getStatusLabel = (status) => {
    const map = {
        paid: 'Lunas', partially_paid: 'Sebagian', unpaid: 'Belum Lunas', cancelled: 'Dibatalkan',
    };
    return map[status] || status;
};
</script>

<template>
    <div class="space-y-6 text-left">

        <!-- ================================================================
             ROW 1: Invoice Summary Stat Cards
        ================================================================ -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-2 gap-4">
            <div class="bg-indigo-50/60 dark:bg-indigo-950/10 border border-indigo-200 dark:border-indigo-900/30 rounded-lg p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-indigo-500/10 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <Receipt :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">Total Invoice</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.total_invoices }}</p>
                    <p class="text-[11px] text-indigo-600 dark:text-indigo-400 font-semibold mt-0.5">{{ formatCurrency(stats.total_sales_value) }}</p>
                </div>
            </div>

            <div class="bg-green-50/60 dark:bg-green-950/10 border border-green-200 dark:border-green-900/30 rounded-lg p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-green-500/10 dark:bg-green-900/30 text-green-600 dark:text-green-400 flex items-center justify-center shrink-0">
                    <CheckCircle2 :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">Invoice Lunas</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.invoice_breakdown.paid }}</p>
                    <p class="text-[11px] text-green-600 dark:text-green-400 font-semibold mt-0.5">Berhasil Diterima</p>
                </div>
            </div>

            <div class="bg-orange-50/60 dark:bg-orange-950/10 border border-orange-200 dark:border-orange-900/30 rounded-lg p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-orange-500/10 dark:bg-orange-900/30 text-orange-600 dark:text-orange-400 flex items-center justify-center shrink-0">
                    <Percent :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">Rasio Pelunasan</p>
                    <p class="text-2xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ stats.success_rate }}%</p>
                    <p class="text-[11px] text-orange-600 dark:text-orange-400 font-semibold mt-0.5">Keberhasilan Tagihan</p>
                </div>
            </div>

            <div class="bg-red-50/60 dark:bg-red-950/10 border border-red-200 dark:border-red-900/30 rounded-lg p-5 flex items-center gap-4">
                <div class="w-11 h-11 rounded-lg bg-red-500/10 dark:bg-red-900/30 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                    <BarChart :size="22" />
                </div>
                <div>
                    <p class="text-[10px] font-bold text-slate-500 dark:text-zinc-400 uppercase tracking-widest">Piutang (AR)</p>
                    <p class="text-xl font-black text-slate-900 dark:text-white font-mono mt-0.5">{{ formatCurrency(stats.receivables_filtered) }}</p>
                    <p class="text-[11px] text-red-600 dark:text-red-400 font-semibold mt-0.5">Sisa Belum Dibayar</p>
                </div>
            </div>
        </div>

        <!-- ================================================================
             ROW 1.5: Status Alokasi & Jatuh Tempo
        ================================================================ -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <!-- Status Alokasi Invois -->
            <div class="bg-white dark:bg-zinc-900 border border-gray-150 dark:border-zinc-800 p-5 rounded-lg shadow-sm">
                <div class="flex items-center gap-2 border-b border-gray-100 dark:border-zinc-800 pb-3 mb-4">
                    <Receipt :size="16" class="text-indigo-500 shrink-0" />
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Status Alokasi & Nominal Invois</h4>
                </div>
                <div class="space-y-3">
                    <div class="flex justify-between items-center text-xs p-3 rounded-lg border border-red-100 bg-red-50/30 dark:border-red-900/20 dark:bg-red-950/10">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-red-500"></span>
                            <span class="text-slate-600 dark:text-zinc-300 font-semibold">Belum Lunas</span>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-red-600 dark:text-red-400 font-mono">{{ formatCurrency(stats.invoice_breakdown.unpaid_current_nominal) }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ stats.invoice_breakdown.unpaid_current }} Nota</p>
                        </div>
                    </div>
                    <div class="flex justify-between items-center text-xs p-3 rounded-lg border border-amber-100 bg-amber-50/30 dark:border-amber-900/20 dark:bg-amber-950/10">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                            <span class="text-slate-600 dark:text-zinc-300 font-semibold">Dicicil (Sebagian)</span>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-amber-600 dark:text-amber-400 font-mono">{{ formatCurrency(stats.invoice_breakdown.partial_nominal) }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ stats.invoice_breakdown.partial }} Nota</p>
                        </div>
                    </div>
                    <div class="flex justify-between items-center text-xs p-3 rounded-lg border border-green-100 bg-green-50/30 dark:border-green-900/20 dark:bg-green-950/10">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-green-500"></span>
                            <span class="text-slate-600 dark:text-zinc-300 font-semibold">Lunas</span>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-green-600 dark:text-green-400 font-mono">{{ formatCurrency(stats.invoice_breakdown.paid_nominal) }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ stats.invoice_breakdown.paid }} Nota</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Status Jatuh Tempo -->
            <div class="bg-white dark:bg-zinc-900 border border-gray-150 dark:border-zinc-800 p-5 rounded-lg shadow-sm">
                <div class="flex items-center gap-2 border-b border-gray-100 dark:border-zinc-800 pb-3 mb-4">
                    <Clock :size="16" class="text-orange-500 shrink-0" />
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Status Kelancaran (Jatuh Tempo)</h4>
                </div>
                <div class="space-y-3">
                    <div class="flex justify-between items-center text-xs p-3 rounded-lg border border-emerald-100 bg-emerald-50/30 dark:border-emerald-900/20 dark:bg-emerald-950/10">
                        <div class="flex items-center gap-2">
                            <ShieldCheck :size="16" class="text-emerald-500" />
                            <span class="text-slate-600 dark:text-zinc-300 font-semibold">Rentang Aman (> 7 Hari)</span>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-emerald-600 dark:text-emerald-400 font-mono">{{ formatCurrency(stats.invoice_breakdown.safe_due_nominal) }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ stats.invoice_breakdown.safe_due }} Nota</p>
                        </div>
                    </div>
                    <div class="flex justify-between items-center text-xs p-3 rounded-lg border border-orange-100 bg-orange-50/30 dark:border-orange-900/20 dark:bg-orange-950/10">
                        <div class="flex items-center gap-2">
                            <Clock :size="16" class="text-orange-500" />
                            <span class="text-slate-600 dark:text-zinc-300 font-semibold">Mendekati (1 - 7 Hari)</span>
                        </div>
                        <div class="text-right">
                            <p class="font-bold text-orange-600 dark:text-orange-400 font-mono">{{ formatCurrency(stats.invoice_breakdown.approaching_due_nominal) }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ stats.invoice_breakdown.approaching_due }} Nota</p>
                        </div>
                    </div>
                    <div class="flex justify-between items-center text-xs p-3 rounded-lg border border-red-100 bg-red-50/30 dark:border-red-900/20 dark:bg-red-950/10 relative overflow-hidden">
                        <div class="absolute right-0 top-0 w-8 h-8 bg-red-500/10 rounded-bl-full pointer-events-none"></div>
                        <div class="flex items-center gap-2">
                            <AlertTriangle :size="16" class="text-red-500" />
                            <span class="text-slate-600 dark:text-zinc-300 font-semibold">Overdue (Lewat Waktu)</span>
                        </div>
                        <div class="text-right z-10 relative">
                            <p class="font-bold text-red-600 dark:text-red-400 font-mono">{{ formatCurrency(stats.invoice_breakdown.overdue_nominal) }}</p>
                            <p class="text-[10px] text-slate-500 mt-0.5">{{ stats.invoice_breakdown.overdue }} Nota</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================================================================
             ROW 2: Top Clients & AR Aging
        ================================================================ -->
        <div class="grid grid-cols-1 xl:grid-cols-2 gap-4">
            <!-- Top 5 Clients -->
            <div class="bg-white dark:bg-zinc-900 border border-gray-150 dark:border-zinc-800 p-5 rounded-lg shadow-sm">
                <div class="flex items-center gap-2 border-b border-gray-100 dark:border-zinc-800 pb-3 mb-4">
                    <Trophy :size="16" class="text-yellow-500 shrink-0" />
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Top 5 Klien (By Value)</h4>
                </div>
                <ul v-if="topClients && topClients.length > 0" class="space-y-3">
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

            <!-- AR Aging -->
            <div class="bg-white dark:bg-zinc-900 border border-gray-150 dark:border-zinc-800 p-5 rounded-lg shadow-sm">
                <div class="flex items-center gap-2 border-b border-gray-100 dark:border-zinc-800 pb-3 mb-4">
                    <BarChart :size="16" class="text-blue-500 shrink-0" />
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Umur Piutang (AR Aging)</h4>
                </div>
                <div class="space-y-2.5">
                    <div v-for="(val, idx) in charts?.ar_aging || [0,0,0]" :key="idx"
                    class="flex justify-between items-center text-xs py-2 border-b border-gray-100 dark:border-zinc-800 last:border-0">
                        <span class="text-slate-500 dark:text-zinc-400">
                            {{ idx === 0 ? '0 - 30 Hari' : idx === 1 ? '31 - 60 Hari' : '> 60 Hari' }}
                        </span>
                        <span class="font-bold font-mono text-[11px] text-slate-800 dark:text-zinc-200">
                            {{ formatCurrency(val) }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================================================================
             ROW 3: Recent Invoices Table — FULL WIDTH
        ================================================================ -->
        <div class="bg-white dark:bg-zinc-900 border border-gray-150 dark:border-zinc-800 rounded-lg shadow-sm overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 border-b border-gray-100 dark:border-zinc-800">
                <div class="flex items-center gap-2">
                    <span class="w-1.5 h-4 bg-indigo-500 rounded-full"></span>
                    <h4 class="font-bold text-gray-900 dark:text-white text-sm">Faktur Penjualan Terakhir (Invoice)</h4>
                </div>
                <Link :href="route('admin.invoices.index')" class="text-xs font-bold text-indigo-600 hover:underline inline-flex items-center gap-0.5">
                    Semua Invoice <ChevronRight :size="14" />
                </Link>
            </div>
            <div class="overflow-auto max-h-[320px]">
                <table class="w-full text-xs text-left text-gray-500 dark:text-zinc-400">
                    <thead class="sticky top-0 z-10 text-[10px] text-gray-600 uppercase bg-gray-50/95 dark:bg-zinc-800/95 backdrop-blur-sm dark:text-zinc-400">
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
                        <tr v-if="!recentInvoices || recentInvoices.length === 0">
                            <td colspan="4" class="px-5 py-8 text-center text-gray-400 dark:text-zinc-500">Belum ada faktur penjualan.</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</template>

