<script setup>
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { ArrowRightLeft, Activity, Plus, Eye } from 'lucide-vue-next';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';

const props = defineProps({
    invoice: Object,
    tabData: Array,
    isLoading: Boolean,
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const canCreateReturn = computed(() => {
    return props.invoice?.status !== 'draft' && props.invoice?.status !== 'cancelled';
});

const createReturn = () => {
    router.get(route('admin.invoice-returns.create', { invoice_id: props.invoice.invoice_id }));
};

const viewDetail = (item) => {
    router.get(route('admin.invoice-returns.show', item.return_id));
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 mb-4">
            <div>
                <h4 class="font-bold text-gray-900 dark:text-white">Daftar Retur Penjualan</h4>
                <p class="text-xs text-gray-500 mt-0.5">Barang yang dikembalikan oleh klien karena rusak, cacat, atau tidak sesuai.</p>
            </div>
            
            <div v-if="canCreateReturn" class="shrink-0">
                <PrimaryButton 
                    :icon="Plus" 
                    label="Catat Retur Baru" 
                    class="!text-xs !py-1.5 !bg-red-600 hover:!bg-red-700 !border-red-600 justify-center shadow-sm" 
                    @click="createReturn"
                />
            </div>
        </div>

        <div v-if="tabData.length === 0 && !isLoading" class="text-center py-8 text-gray-500 text-sm italic border border-dashed rounded-lg dark:border-gray-700">
            <ArrowRightLeft :size="48" class="mx-auto mb-3 opacity-20" />
            <p>Tidak ada rekaman retur penjualan.</p>
        </div>
        <div v-else class="space-y-3">
            <div v-for="item in tabData" :key="item.return_id" class="flex flex-col sm:flex-row sm:items-center justify-between p-4 bg-gray-50 dark:bg-gray-800/30 rounded-lg border border-gray-200 dark:border-gray-700 gap-4 shadow-sm transition-colors hover:border-red-300 dark:hover:border-red-800">
                <div class="flex items-center gap-4 flex-1">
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

                <div class="flex items-center sm:shrink-0 w-full sm:w-auto pt-3 sm:pt-0 border-t sm:border-t-0 border-gray-150 dark:border-gray-800 justify-end">
                    <SecondaryButton 
                        :icon="Eye" 
                        label="Lihat Detail" 
                        class="!text-xs !py-1.5 w-full sm:w-auto justify-center" 
                        @click="viewDetail(item)"
                    />
                </div>
            </div>
        </div>
    </div>
</template>

