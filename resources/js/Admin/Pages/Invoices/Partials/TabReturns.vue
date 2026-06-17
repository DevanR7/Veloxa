<script setup>
import { ArrowRightLeft, Activity } from 'lucide-vue-next';

const props = defineProps({
    tabData: Array,
    isLoading: Boolean,
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
</script>

<template>
    <div class="space-y-4">
        <div class="flex justify-between items-center mb-4">
            <div>
                <h4 class="font-bold text-gray-900 dark:text-white">Daftar Retur Penjualan</h4>
                <p class="text-xs text-gray-500 mt-0.5">Barang yang dikembalikan oleh klien karena rusak, cacat, atau tidak sesuai.</p>
            </div>
        </div>

        <div v-if="tabData.length === 0 && !isLoading" class="text-center py-8 text-gray-500 text-sm italic border border-dashed rounded-xl dark:border-gray-700">
            <ArrowRightLeft :size="48" class="mx-auto mb-3 opacity-20" />
            <p>Tidak ada rekaman retur penjualan.</p>
        </div>
        <div v-else class="space-y-3">
            <div v-for="item in tabData" :key="item.return_id" class="flex flex-col sm:flex-row sm:items-center justify-between p-4 bg-gray-50 dark:bg-gray-800/30 rounded-xl border border-gray-200 dark:border-gray-700 gap-4 shadow-sm transition-colors hover:border-red-300 dark:hover:border-red-800">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400 flex items-center justify-center shrink-0">
                        <ArrowRightLeft :size="20" />
                    </div>
                    <div class="flex flex-col gap-1 w-full">
                        <div class="flex items-center gap-3">
                            <span class="font-bold text-lg text-gray-900 dark:text-white">{{ formatCurrency(item.total_amount) }}</span>
                            <span class="text-[9px] bg-red-100 text-red-700 border border-red-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-red-900/30 dark:border-red-800 dark:text-red-400">{{ item.return_handling_type.replace('_', ' ') }}</span>
                        </div>
                        <span class="text-xs text-gray-600 dark:text-gray-400">
                            Tanggal: <strong>{{ formatDate(item.return_date) }}</strong> &bull; No: <span class="font-mono text-gray-500">{{ item.return_number }}</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
