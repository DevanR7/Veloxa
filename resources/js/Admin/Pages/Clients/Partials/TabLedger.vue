<script setup>
import { Lock } from 'lucide-vue-next';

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
    <div v-if="data.length === 0" class="text-center py-10 text-gray-400 italic text-sm">Buku besar klien masih kosong.</div>
    <div v-else class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
            <thead class="bg-gray-50 dark:bg-gray-800/50 text-[11px] uppercase tracking-wider text-gray-500">
                <tr>
                    <th class="p-4 border-b dark:border-gray-700">Tanggal Transaksi</th>
                    <th class="p-4 border-b dark:border-gray-700">Arus Kas</th>
                    <th class="p-4 border-b dark:border-gray-700">Deskripsi / Referensi</th>
                    <th class="p-4 border-b dark:border-gray-700 text-right">Nominal Mutasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr v-for="item in data" :key="item.ledger_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                    <td class="p-4">{{ formatDate(item.transaction_date) }}</td>
                    <td class="p-4">
                        <span v-if="item.type === 'credit'" class="text-[9px] bg-green-50 text-green-600 border border-green-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-green-900/30 dark:border-green-800 dark:text-green-400">Masuk (Deposit)</span>
                        <span v-else class="text-[9px] bg-red-50 text-red-600 border border-red-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-red-900/30 dark:border-red-800 dark:text-red-400">Keluar (Terpakai)</span>
                    </td>
                    <td class="p-4">
                        <div class="font-medium text-gray-900 dark:text-gray-200 max-w-xs truncate" :title="item.description">{{ item.description }}</div>
                        <div v-if="item.status === 'pending'" class="text-[9px] text-amber-600 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded font-bold mt-1.5 w-fit flex items-center gap-1 dark:bg-amber-900/30 dark:border-amber-800 dark:text-amber-400">
                            <Lock :size="10" /> Menunggu Kliring
                        </div>
                    </td>
                    <td class="p-4 text-right font-black text-base" :class="item.type === 'credit' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'">
                        {{ item.type === 'credit' ? '+' : '-' }} {{ formatCurrency(Math.abs(item.amount)) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

