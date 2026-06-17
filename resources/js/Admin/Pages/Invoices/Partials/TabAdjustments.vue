<script setup>
import { Calculator, Activity } from 'lucide-vue-next';

const props = defineProps({
    tabData: Array,
    isLoading: Boolean,
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 mb-4">
            <div>
                <h4 class="font-bold text-gray-900 dark:text-white">Penyesuaian Nilai Faktur (Adjustment)</h4>
                <p class="text-xs text-gray-500 mt-0.5">Nota Debit/Kredit untuk koreksi nilai piutang secara akuntansi.</p>
            </div>
        </div>

        <div v-if="tabData.length === 0 && !isLoading" class="text-center py-8 text-gray-500 text-sm italic border border-dashed rounded-xl dark:border-gray-700">
            <Calculator :size="48" class="mx-auto mb-3 opacity-20" />
            <p>Tidak ada rekaman penyesuaian/koreksi.</p>
        </div>
        <div v-else class="space-y-3">
            <div v-for="item in tabData" :key="item.adjustment_id" class="flex flex-col sm:flex-row sm:items-center justify-between p-4 bg-gray-50 dark:bg-gray-800/30 rounded-xl border border-gray-200 dark:border-gray-700 gap-4 shadow-sm transition-colors hover:border-blue-300 dark:hover:border-blue-800">
                <div class="flex items-center gap-4">
                    <div class="w-12 h-12 rounded-full flex items-center justify-center shrink-0" :class="item.type === 'debit_note' ? 'bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400' : 'bg-orange-100 text-orange-600 dark:bg-orange-900/30 dark:text-orange-400'">
                        <Calculator :size="20" />
                    </div>
                    <div class="flex flex-col gap-1 w-full">
                        <div class="flex items-center gap-3">
                            <span class="font-bold text-lg text-gray-900 dark:text-white" :class="item.type === 'debit_note' ? 'text-blue-600 dark:text-blue-400' : 'text-orange-600 dark:text-orange-400'">
                                {{ item.type === 'debit_note' ? '+' : '-' }} {{ formatCurrency(item.amount) }}
                            </span>
                            <span class="text-[9px] px-2 py-0.5 rounded font-bold uppercase" :class="item.type === 'debit_note' ? 'bg-blue-100 text-blue-700 border border-blue-200' : 'bg-orange-100 text-orange-700 border border-orange-200'">
                                {{ item.type.replace('_', ' ') }}
                            </span>
                        </div>
                        <span class="text-xs text-gray-600 dark:text-gray-400">
                            Tanggal: <strong>{{ formatDate(item.adjustment_date) }}</strong>
                        </span>
                        <span class="text-[10px] text-gray-500 italic mt-0.5 leading-tight">{{ item.reason }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
