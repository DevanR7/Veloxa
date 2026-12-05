<script setup>
import { Lock } from 'lucide-vue-next';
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
        Buku besar klien masih kosong.
    </div>
    <div v-else class="overflow-x-auto border border-gray-200/90 dark:border-gray-800 rounded-md">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
            <thead class="bg-gray-50/70 dark:bg-gray-800/50 text-[11px] uppercase tracking-wider text-gray-500 border-b border-gray-200/90 dark:border-gray-800 font-semibold">
                <tr>
                    <th class="p-3.5">Tanggal Transaksi</th>
                    <th class="p-3.5">Arus Kas</th>
                    <th class="p-3.5">Deskripsi / Referensi</th>
                    <th class="p-3.5 text-right">Nominal Mutasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr v-for="item in data" :key="item.ledger_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                    <td class="p-3.5 font-mono text-xs">{{ formatDate(item.transaction_date) }}</td>
                    <td class="p-3.5">
                        <Badge v-if="item.type === 'credit'" variant="success">Masuk (Deposit)</Badge>
                        <Badge v-else variant="danger">Keluar (Terpakai)</Badge>
                    </td>
                    <td class="p-3.5">
                        <div class="font-medium text-gray-900 dark:text-gray-200 max-w-sm truncate" :title="item.description">
                            {{ item.description }}
                        </div>
                        <div v-if="item.status === 'pending'" class="mt-1">
                            <Badge variant="warning">
                                <Lock :size="10" class="inline mr-1" /> Menunggu Kliring
                            </Badge>
                        </div>
                    </td>
                    <td class="p-3.5 text-right font-bold font-mono text-base" :class="item.type === 'credit' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">
                        {{ item.type === 'credit' ? '+' : '-' }} {{ formatCurrency(Math.abs(item.amount)) }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
