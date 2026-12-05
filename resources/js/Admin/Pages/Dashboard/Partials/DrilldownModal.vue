<script setup>
import { computed } from 'vue';
import Modal from '@/Components/UI/Modal.vue';

const props = defineProps({
    show: { type: Boolean, default: false },
    title: { type: String, default: 'Rincian Data' },
    loading: { type: Boolean, default: false },
    data: { type: Array, default: () => [] },
});

const emit = defineEmits(['close']);

const totalAmount = computed(() => {
    return props.data.reduce((sum, item) => sum + Number(item.amount || 0), 0);
});

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(value);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    const date = new Date(dateString);
    return new Intl.DateTimeFormat('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).format(date);
};
</script>

<template>
    <Modal :show="show" @close="$emit('close')" maxWidth="3xl">
        <div class="p-6">
            <div class="flex items-center justify-between mb-5">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">{{ title }}</h2>
                <button @click="$emit('close')" class="text-gray-400 hover:text-gray-500">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div v-if="loading" class="flex justify-center items-center py-12">
                <div class="animate-spin rounded-full h-8 w-8 border-b-2 border-primary-600"></div>
                <span class="ml-3 text-gray-500 dark:text-gray-400">Memuat rincian data...</span>
            </div>
            
            <div v-else>
                <div v-if="data.length === 0" class="text-center py-8 text-gray-500 dark:text-gray-400">
                    Tidak ada transaksi ditemukan pada periode ini.
                </div>
                <div v-else class="overflow-x-auto max-h-[60vh]">
                    <table class="w-full text-sm text-left text-gray-500 dark:text-gray-400 relative">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-800 dark:text-gray-300 sticky top-0 shadow-sm z-10">
                            <tr>
                                <th scope="col" class="px-4 py-3">Tanggal</th>
                                <th scope="col" class="px-4 py-3">Referensi</th>
                                <th scope="col" class="px-4 py-3">Keterangan</th>
                                <th scope="col" class="px-4 py-3">Entitas</th>
                                <th scope="col" class="px-4 py-3 text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item, index) in data" :key="index" class="border-b dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3">{{ formatDate(item.date) }}</td>
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ item.reference }}</td>
                                <td class="px-4 py-3">{{ item.description }}</td>
                                <td class="px-4 py-3">{{ item.entity }}</td>
                                <td class="px-4 py-3 text-right font-medium text-gray-900 dark:text-white font-mono">{{ formatCurrency(item.amount) }}</td>
                            </tr>
                        </tbody>
                        <tfoot class="sticky bottom-0">
                            <tr class="font-bold text-gray-900 dark:text-white bg-gray-100 dark:bg-gray-900 border-t dark:border-gray-700 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.1)]">
                                <td colspan="4" class="px-4 py-3 text-right">Total:</td>
                                <td class="px-4 py-3 text-right text-primary-600 dark:text-primary-400 font-mono">{{ formatCurrency(totalAmount) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            
            <div class="mt-6 flex justify-end">
                <button @click="$emit('close')" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 dark:bg-gray-700 dark:hover:bg-gray-600 text-gray-800 dark:text-white rounded-md transition-colors text-sm font-medium">
                    Tutup
                </button>
            </div>
        </div>
    </Modal>
</template>
