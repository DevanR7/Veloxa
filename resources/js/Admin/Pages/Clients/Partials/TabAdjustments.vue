<script setup>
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
                <tr>
                    <th class="p-4 border-b dark:border-gray-700">Tanggal</th>
                    <th class="p-4 border-b dark:border-gray-700">Tipe Dokumen</th>
                    <th class="p-4 border-b dark:border-gray-700">Faktur Terkait & Alasan</th>
                    <th class="p-4 border-b dark:border-gray-700 text-right">Nominal Mutasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr v-for="item in data" :key="item.adjustment_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                    <td class="p-4">{{ formatDate(item.adjustment_date) }}</td>
                    <td class="p-4">
                        <span class="text-[9px] px-2 py-0.5 rounded font-bold uppercase"
                            :class="item.type === 'debit_note'
                                ? 'bg-blue-50 text-blue-700 border border-blue-200 dark:bg-blue-900/30 dark:border-blue-800 dark:text-blue-400'
                                : 'bg-red-50 text-red-700 border border-red-200 dark:bg-red-900/30 dark:border-red-800 dark:text-red-400'"
                        >
                            {{ item.type === 'debit_note' ? 'Debit Note (+)' : 'Credit Note (-)' }}
                        </span>
                    </td>
                    <td class="p-4">
                        <div class="font-bold text-gray-900 dark:text-white">{{ item.reason }}</div>
                        <div class="text-[10px] text-gray-500 mt-0.5">
                            Faktur: <span class="font-mono">{{ item.invoice?.invoice_number || '-' }}</span>
                        </div>
                    </td>
                    <td class="p-4 text-right font-black text-base" :class="item.type === 'debit_note' ? 'text-blue-600 dark:text-blue-400' : 'text-red-600 dark:text-red-400'">
                        {{ item.type === 'debit_note' ? '+' : '-' }} {{ formatCurrency(item.amount) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

