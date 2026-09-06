<script setup>
import { computed } from 'vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import { History, FileText, PackageSearch, X, Calculator } from 'lucide-vue-next';

const props = defineProps({
    show: Boolean,
    adjustment: Object,
});

const emit = defineEmits(['close']);

const diffSummary = computed(() => {
    return props.adjustment?.details?.diff_summary || null;
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const hasHeaderDiffs = computed(() => diffSummary.value?.header?.length > 0);
const hasItemDiffs = computed(() => diffSummary.value?.items?.length > 0);
</script>

<template>
    <BottomSheet :show="show" maxWidth="50rem" :header="'Detail Perubahan (Audit)'" @close="emit('close')">
        <div v-if="adjustment" class="p-2 space-y-6">
            
            <!-- Info General -->
            <div class="flex items-center gap-3 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700">
                <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900/50 flex items-center justify-center text-blue-600 dark:text-blue-400 shrink-0">
                    <History :size="20" />
                </div>
                <div>
                    <h5 class="font-bold text-gray-900 dark:text-white">Log Perubahan Sistem Otomatis</h5>
                    <p class="text-sm text-gray-600 dark:text-gray-400">Direkam pada: {{ new Date(adjustment.adjustment_date).toLocaleString('id-ID') }}</p>
                </div>
            </div>

            <!-- Catatan Revisi -->
            <div v-if="diffSummary?.reason" class="space-y-2">
                <div class="flex items-center gap-2 text-gray-800 dark:text-gray-200 font-bold border-b border-gray-200 dark:border-gray-700 pb-2">
                    <FileText :size="16" class="text-gray-500" />
                    Catatan Revisi / Alasan Perubahan
                </div>
                <div class="p-3 bg-amber-50 dark:bg-amber-900/20 text-amber-900 dark:text-amber-200 rounded-lg italic text-sm border border-amber-200 dark:border-amber-800/50">
                    "{{ diffSummary.reason }}"
                </div>
            </div>

            <!-- Tabel Perubahan Header (Pajak, Total, dll) -->
            <div v-if="hasHeaderDiffs" class="space-y-3">
                <div class="flex items-center gap-2 text-gray-800 dark:text-gray-200 font-bold border-b border-gray-200 dark:border-gray-700 pb-2">
                    <Calculator :size="16" class="text-gray-500" />
                    Ringkasan Kalkulasi & Pajak
                </div>
                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-800 dark:text-gray-300">
                            <tr>
                                <th scope="col" class="px-4 py-3">Atribut</th>
                                <th scope="col" class="px-4 py-3 bg-red-50/50 dark:bg-red-900/10 text-red-700 dark:text-red-400">Sebelum</th>
                                <th scope="col" class="px-4 py-3 bg-green-50/50 dark:bg-green-900/10 text-green-700 dark:text-green-400">Sesudah</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(row, idx) in diffSummary.header" :key="idx" class="border-b dark:border-gray-700 last:border-0 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ row.label }}</td>
                                <td class="px-4 py-3 line-through decoration-red-400 text-red-600 dark:text-red-400">
                                    {{ row.type === 'currency' ? formatCurrency(row.old) : row.old }}
                                </td>
                                <td class="px-4 py-3 font-bold text-green-600 dark:text-green-400">
                                    {{ row.type === 'currency' ? formatCurrency(row.new) : row.new }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Perubahan Item Barang -->
            <div v-if="hasItemDiffs" class="space-y-3">
                <div class="flex items-center gap-2 text-gray-800 dark:text-gray-200 font-bold border-b border-gray-200 dark:border-gray-700 pb-2">
                    <PackageSearch :size="16" class="text-gray-500" />
                    Rincian Perubahan Item Barang
                </div>
                <ul class="list-disc pl-5 space-y-1 text-sm text-gray-700 dark:text-gray-300">
                    <li v-for="(itemLog, idx) in diffSummary.items" :key="idx">
                        {{ itemLog }}
                    </li>
                </ul>
            </div>

            <!-- Fallback Jika Tidak Ada Data Diff (Adjustment Lama) -->
            <div v-if="!diffSummary" class="text-center p-6 bg-gray-50 dark:bg-gray-800 rounded-lg text-gray-500 dark:text-gray-400 text-sm italic">
                Detail audit perubahan tidak tersedia untuk data adjustment historis ini.
            </div>

        </div>

        <template #footer>
            <div class="flex justify-end pt-2">
                <SecondaryButton @click="emit('close')" :icon="X" label="Tutup Detail" />
            </div>
        </template>
    </BottomSheet>
</template>

