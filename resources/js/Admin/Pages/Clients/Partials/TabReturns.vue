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
    <div v-if="data.length === 0" class="text-center py-10 text-gray-400 italic text-sm">Tidak ada riwayat retur penjualan.</div>
    <div v-else class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
            <thead class="bg-gray-50 dark:bg-gray-800/50 text-[11px] uppercase tracking-wider text-gray-500">
                <tr>
                    <th class="p-4 border-b dark:border-gray-700">Tanggal Retur</th>
                    <th class="p-4 border-b dark:border-gray-700">No. Dokumen Retur</th>
                    <th class="p-4 border-b dark:border-gray-700">Faktur Terkait</th>
                    <th class="p-4 border-b dark:border-gray-700 text-right">Nilai Retur</th>
                    <th class="p-4 border-b dark:border-gray-700"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr v-for="item in data" :key="item.return_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                    <td class="p-4">{{ formatDate(item.return_date) }}</td>
                    <td class="p-4">
                        <div class="font-bold font-mono text-blue-600 dark:text-blue-400">{{ item.return_number }}</div>
                    </td>
                    <td class="p-4">
                        <span class="font-mono text-xs text-indigo-600 dark:text-indigo-400">{{ item.invoice?.invoice_number || '-' }}</span>
                    </td>
                    <td class="p-4 text-right font-black text-red-600 dark:text-red-400">{{ formatCurrency(item.total_amount) }}</td>
                    <td class="p-4 text-right">
                        <Link :href="route('admin.invoice-returns.show', item.return_id)" class="inline-flex items-center gap-1 text-xs font-bold text-indigo-600 hover:text-indigo-800 bg-indigo-50 px-2.5 py-1.5 rounded-lg transition-colors dark:bg-indigo-900/30 dark:text-indigo-400">Detail <ArrowRight :size="14"/></Link>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

