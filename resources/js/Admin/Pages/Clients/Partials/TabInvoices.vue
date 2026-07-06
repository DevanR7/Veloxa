<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';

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
    <div v-if="data.length === 0" class="text-center py-10 text-gray-400 italic text-sm">Belum ada faktur penjualan untuk klien ini.</div>
    <div v-else class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
            <thead class="bg-gray-50 dark:bg-gray-800/50 text-[11px] uppercase tracking-wider text-gray-500">
                <tr>
                    <th class="p-4 border-b dark:border-gray-700">Tanggal</th>
                    <th class="p-4 border-b dark:border-gray-700">No. Faktur</th>
                    <th class="p-4 border-b dark:border-gray-700 text-right">Total Tagihan</th>
                    <th class="p-4 border-b dark:border-gray-700 text-right">Telah Dibayar</th>
                    <th class="p-4 border-b dark:border-gray-700 text-center">Status</th>
                    <th class="p-4 border-b dark:border-gray-700"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr v-for="item in data" :key="item.invoice_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                    <td class="p-4">{{ formatDate(item.order_date) }}</td>
                    <td class="p-4">
                        <div class="font-bold font-mono text-gray-900 dark:text-white">{{ item.invoice_number }}</div>
                    </td>
                    <td class="p-4 text-right font-black text-gray-900 dark:text-white">{{ formatCurrency(item.total_amount) }}</td>
                    <td class="p-4 text-right font-bold text-green-600 dark:text-green-400">{{ formatCurrency(item.total_paid) }}</td>
                    <td class="p-4 text-center">
                        <span class="text-[9px] px-2 py-0.5 rounded font-bold uppercase"
                            :class="item.status === 'paid'
                                ? 'bg-green-50 text-green-700 border border-green-200 dark:bg-green-900/30 dark:border-green-800 dark:text-green-400'
                                : (item.status === 'partially_paid'
                                    ? 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-900/30 dark:border-amber-800 dark:text-amber-400'
                                    : 'bg-red-50 text-red-700 border border-red-200 dark:bg-red-900/30 dark:border-red-800 dark:text-red-400')"
                        >
                            {{ item.status === 'paid' ? 'Lunas' : (item.status === 'partially_paid' ? 'Dibayar Sebagian' : 'Belum Lunas') }}
                        </span>
                    </td>
                    <td class="p-4 text-right">
                        <Link :href="route('admin.invoices.show', item.invoice_id)" class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 hover:text-indigo-800 bg-indigo-50 px-2.5 py-1.5 rounded-lg transition-colors dark:bg-indigo-900/30 dark:text-indigo-400">Buka <ArrowRight :size="14"/></Link>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

