<script setup>
import Badge from '@/Components/Badge.vue';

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
        Tidak ada penerbitan Debit/Credit Note.
    </div>
    <div v-else class="overflow-x-auto border border-gray-200/90 dark:border-gray-800 rounded-md">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
            <thead class="bg-gray-50/70 dark:bg-gray-800/50 text-[11px] uppercase tracking-wider text-gray-500 border-b border-gray-200/90 dark:border-gray-800 font-semibold">
                <tr>
                    <th class="p-3.5">Tanggal</th>
                    <th class="p-3.5">Tipe Dokumen</th>
                    <th class="p-3.5">Faktur Terkait & Alasan</th>
                    <th class="p-3.5 text-right">Nominal Mutasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr v-for="item in data" :key="item.adjustment_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                    <td class="p-3.5 font-mono text-xs">{{ formatDate(item.adjustment_date) }}</td>
                    <td class="p-3.5">
                        <Badge v-if="item.type === 'debit_note'" variant="primary">Debit Note (+)</Badge>
                        <Badge v-else variant="danger">Credit Note (-)</Badge>
                    </td>
                    <td class="p-3.5">
                        <div class="font-bold text-gray-900 dark:text-white">{{ item.reason }}</div>
                        <div class="text-[11px] text-gray-500 font-mono mt-0.5">
                            Faktur: {{ item.invoice?.invoice_number || '-' }}
                        </div>
                    </td>
                    <td class="p-3.5 text-right font-bold font-mono text-base" :class="item.type === 'debit_note' ? 'text-blue-600 dark:text-blue-400' : 'text-rose-600 dark:text-rose-400'">
                        {{ item.type === 'debit_note' ? '+' : '-' }} {{ formatCurrency(item.amount) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
