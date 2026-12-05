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
    <div v-if="data.length === 0" class="text-center py-12 text-gray-400 dark:text-gray-500 italic text-sm">
        Tidak ada riwayat retur penjualan.
    </div>
    <div v-else class="overflow-x-auto border border-gray-200/90 dark:border-gray-800 rounded-md">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
            <thead class="bg-gray-50/70 dark:bg-gray-800/50 text-[11px] uppercase tracking-wider text-gray-500 border-b border-gray-200/90 dark:border-gray-800 font-semibold">
                <tr>
                    <th class="p-3.5">Tanggal Retur</th>
                    <th class="p-3.5">No. Dokumen Retur</th>
                    <th class="p-3.5">Faktur Terkait</th>
                    <th class="p-3.5 text-right">Nilai Retur</th>
                    <th class="p-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr v-for="item in data" :key="item.return_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                    <td class="p-3.5 font-mono text-xs">{{ formatDate(item.return_date) }}</td>
                    <td class="p-3.5">
                        <Link :href="route('admin.invoice-returns.show', item.return_id)" class="font-bold font-mono text-blue-600 dark:text-blue-400 hover:underline">
                            {{ item.return_number }}
                        </Link>
                    </td>
                    <td class="p-3.5 font-mono text-xs text-gray-700 dark:text-gray-300">
                        {{ item.invoice?.invoice_number || '-' }}
                    </td>
                    <td class="p-3.5 text-right font-bold font-mono text-rose-600 dark:text-rose-400">
                        {{ formatCurrency(item.total_amount) }}
                    </td>
                    <td class="p-3.5 text-right">
                        <Link 
                            :href="route('admin.invoice-returns.show', item.return_id)" 
                            class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 bg-blue-50 dark:bg-blue-900/30 dark:text-blue-400 px-2.5 py-1 rounded-md transition-colors border border-blue-200/60 dark:border-blue-800/50"
                        >
                            Detail <ArrowRight :size="13"/>
                        </Link>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
