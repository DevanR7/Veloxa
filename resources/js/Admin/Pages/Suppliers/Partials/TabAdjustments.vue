<script setup>
import { Link } from '@inertiajs/vue3';
import { Settings2 } from 'lucide-vue-next';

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
    <div v-if="data.length === 0" class="text-center py-10 text-gray-400 italic text-sm">Tidak ada penerbitan Debit/Credit Note.</div>
    <div v-else class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
            <thead class="bg-gray-50 dark:bg-gray-800/50 text-[11px] uppercase tracking-wider text-gray-500">
                <tr><th class="p-4 border-b dark:border-gray-700">Tanggal</th><th class="p-4 border-b dark:border-gray-700">Tipe Dokumen</th><th class="p-4 border-b dark:border-gray-700">Ref PO & Alasan Keterangan</th><th class="p-4 border-b dark:border-gray-700 text-right">Nominal Mutasi PO</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr v-for="adj in data" :key="adj.adjustment_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                    <td class="p-4">{{ formatDate(adj.adjustment_date) }}</td>
                    <td class="p-4">
                        <span class="text-[9px] px-2 py-0.5 rounded font-bold uppercase" :class="adj.type === 'debit_note' ? 'bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-900/30 dark:border-blue-800' : 'bg-red-50 text-red-700 border border-red-200 dark:bg-red-900/30 dark:border-red-800'">
                            {{ adj.type === 'debit_note' ? 'Debit Note (+)' : 'Credit Note (-)' }}
                        </span>
                    </td>
                    <td class="p-4">
                        <div class="font-bold text-gray-900 dark:text-white">{{ adj.reason }}</div>
                        <div class="flex items-center gap-2 mt-1">
                            <span class="text-[10px] text-gray-500">PO: <Link :href="route('admin.purchase-orders.show', adj.purchase_order_id)" class="font-mono hover:text-indigo-600">{{ adj.purchase_order?.po_number }}</Link></span>
                            <span v-if="adj.is_calculation_adjustment" class="text-[9px] text-amber-600 bg-amber-50 px-1.5 py-0.5 rounded font-bold flex items-center gap-1 dark:bg-amber-900/20 dark:text-amber-500"><Settings2 :size="10"/> Sistem Otomatis</span>
                        </div>
                    </td>
                    <td class="p-4 text-right font-black text-base" :class="adj.type === 'debit_note' ? 'text-blue-600 dark:text-blue-400' : 'text-red-600 dark:text-red-400'">
                        {{ adj.type === 'debit_note' ? '+' : '-' }} {{ formatCurrency(adj.amount) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

