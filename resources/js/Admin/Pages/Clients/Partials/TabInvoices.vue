<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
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
        Belum ada faktur penjualan untuk klien ini.
    </div>
    <div v-else class="overflow-x-auto border border-gray-200/90 dark:border-gray-800 rounded-md">
        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
            <thead class="bg-gray-50/70 dark:bg-gray-800/50 text-[11px] uppercase tracking-wider text-gray-500 border-b border-gray-200/90 dark:border-gray-800 font-semibold">
                <tr>
                    <th class="p-3.5">Tanggal</th>
                    <th class="p-3.5">No. Faktur</th>
                    <th class="p-3.5 text-right">Total Tagihan</th>
                    <th class="p-3.5 text-right">Telah Dibayar</th>
                    <th class="p-3.5 text-center">Status</th>
                    <th class="p-3.5 text-right">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                <tr v-for="item in data" :key="item.invoice_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                    <td class="p-3.5 font-mono text-xs">{{ formatDate(item.order_date) }}</td>
                    <td class="p-3.5">
                        <Link :href="route('admin.invoices.show', item.invoice_id)" class="font-bold font-mono text-gray-900 dark:text-white hover:text-blue-600 dark:hover:text-blue-400 transition-colors">
                            {{ item.invoice_number }}
                        </Link>
                    </td>
                    <td class="p-3.5 text-right font-bold font-mono text-gray-900 dark:text-white">{{ formatCurrency(item.total_amount) }}</td>
                    <td class="p-3.5 text-right font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ formatCurrency(item.total_paid) }}</td>
                    <td class="p-3.5 text-center">
                        <Badge v-if="item.status === 'paid'" variant="success">Lunas</Badge>
                        <Badge v-else-if="item.status === 'partially_paid'" variant="warning">Dibayar Sebagian</Badge>
                        <Badge v-else variant="danger">Belum Lunas</Badge>
                    </td>
                    <td class="p-3.5 text-right">
                        <Link 
                            :href="route('admin.invoices.show', item.invoice_id)" 
                            class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:text-blue-700 bg-blue-50 dark:bg-blue-900/30 dark:text-blue-400 px-2.5 py-1 rounded-md transition-colors border border-blue-200/60 dark:border-blue-800/50"
                        >
                            Buka <ArrowRight :size="13"/>
                        </Link>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</template>
