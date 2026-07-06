<script setup>
import { Link } from '@inertiajs/vue3';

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
    <div v-if="data.length === 0" class="text-center py-10 text-gray-400 italic text-sm">Tidak ada riwayat pengembalian barang cacat.</div>
    <div v-else class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
            <thead class="bg-gray-50 dark:bg-gray-800/50 text-[11px] uppercase tracking-wider text-gray-500">
                <tr><th class="p-4 border-b dark:border-gray-700">Tanggal Retur</th><th class="p-4 border-b dark:border-gray-700">No. Dokumen Retur</th><th class="p-4 border-b dark:border-gray-700">Penanganan Pengembalian Dana</th><th class="p-4 border-b dark:border-gray-700 text-right">Nilai Barang</th></tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr v-for="ret in data" :key="ret.return_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                    <td class="p-4">{{ formatDate(ret.return_date) }}</td>
                    <td class="p-4">
                        <div class="font-bold font-mono text-blue-600 dark:text-blue-400">{{ ret.return_number }}</div>
                        <div class="text-[10px] text-gray-500 mt-0.5">Ref PO: <Link :href="route('admin.purchase-orders.show', ret.purchase_order_id)" class="hover:underline">{{ ret.purchase_order?.po_number }}</Link></div>
                    </td>
                    <td class="p-4">
                        <span class="text-[9px] px-2.5 py-1 rounded font-bold uppercase" :class="ret.return_handling_type === 'deduct_invoice' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-900/30 dark:border-indigo-800' : 'bg-green-50 text-green-700 border border-green-200 dark:bg-green-900/30 dark:border-green-800'">
                            {{ ret.return_handling_type === 'deduct_invoice' ? 'Potong Sisa Tagihan PO' : 'Titip ke Saldo Deposit' }}
                        </span>
                    </td>
                    <td class="p-4 text-right font-black text-gray-900 dark:text-white">{{ formatCurrency(ret.total_amount) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
</template>

