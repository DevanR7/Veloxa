<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowRight, AlertTriangle, RotateCcw } from 'lucide-vue-next';

defineProps({
    data: {
        type: Array,
        required: true,
        default: () => []
    }
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
</script>

<template>
    <div v-if="data.length === 0" class="text-center py-10 text-gray-400 italic text-sm">Tidak ada riwayat Purchase Order.</div>
    <div v-else class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
            <thead class="bg-gray-50 dark:bg-gray-800/50 text-[11px] uppercase tracking-wider text-gray-500">
                <tr><th class="p-4 border-b dark:border-gray-700">Tanggal</th><th class="p-4 border-b dark:border-gray-700">Nomor PO</th><th class="p-4 border-b dark:border-gray-700">Status</th><th class="p-4 border-b dark:border-gray-700 text-right">Nilai Total</th><th class="p-4 border-b dark:border-gray-700"></th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr v-for="po in data" :key="po.po_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                    <td class="p-4">{{ formatDate(po.order_date) }}</td>
                    <td class="p-4">
                        <div class="font-bold font-mono text-gray-900 dark:text-white">{{ po.po_number }}</div>
                        <div class="text-[10px] text-gray-500 mt-0.5">
                            Dibayar: {{ formatCurrency(po.amount_paid) }} / {{ formatCurrency(po.grand_total) }}
                        </div>
                    </td>
                    <td class="p-4">
                        <div class="flex flex-col gap-1 items-start">
                            <span v-if="po.status === 'completed'" class="text-[10px] bg-green-50 text-green-600 border border-green-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-green-900/30 dark:border-green-800 dark:text-green-400">Selesai</span>
                            <span v-else-if="po.status === 'draft'" class="text-[10px] bg-gray-100 text-gray-500 border border-gray-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-gray-800 dark:border-gray-700">Draft</span>
                            <span v-else-if="po.status === 'ordered'" class="text-[10px] bg-blue-50 text-blue-600 border border-blue-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-blue-900/30 dark:border-blue-800 dark:text-blue-400">Dipesan</span>
                            <span v-else class="text-[10px] bg-red-50 text-red-600 border border-red-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-red-900/30 dark:border-red-800 dark:text-red-400">Batal</span>
                            
                            <span v-if="po.payment_status === 'paid'" class="text-[9px] bg-emerald-100 text-emerald-800 px-1.5 py-0.5 rounded font-semibold uppercase tracking-wider dark:bg-emerald-950 dark:text-emerald-400">Lunas</span>
                            <span v-else-if="po.payment_status === 'partially_paid'" class="text-[9px] bg-amber-100 text-amber-800 px-1.5 py-0.5 rounded font-semibold uppercase tracking-wider dark:bg-amber-950 dark:text-amber-400">Dibayar Sebagian</span>
                            <span v-else class="text-[9px] bg-rose-100 text-rose-800 px-1.5 py-0.5 rounded font-semibold uppercase tracking-wider dark:bg-rose-950 dark:text-rose-400">Belum Lunas</span>
                        </div>
                    </td>
                    <td class="p-4 text-right font-black text-gray-900 dark:text-white">
                        <div>{{ formatCurrency(po.grand_total) }}</div>
                        <div v-if="po.available_overpayment > 0" class="text-[10px] text-amber-600 dark:text-amber-400 font-bold mt-1 flex items-center justify-end gap-1">
                            <AlertTriangle :size="12" /> Kelebihan: {{ formatCurrency(po.available_overpayment) }}
                        </div>
                        <div v-if="po.total_refunded > 0" class="text-[10px] text-blue-600 dark:text-blue-400 font-bold mt-0.5 flex items-center justify-end gap-1">
                            <RotateCcw :size="12" /> Dicairkan: {{ formatCurrency(po.total_refunded) }}
                        </div>
                    </td>
                    <td class="p-4 text-right">
                        <Link :href="route('admin.purchase-orders.show', po.po_id)" class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 hover:text-indigo-800 bg-indigo-50 px-2.5 py-1.5 rounded-lg transition-colors dark:bg-indigo-900/30 dark:text-indigo-400">Buka <ArrowRight :size="14"/></Link>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

