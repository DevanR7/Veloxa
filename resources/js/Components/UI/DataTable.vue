<script setup>
import DataTable from 'primevue/datatable';
import { Inbox, Loader2 } from 'lucide-vue-next'; // Ikon kosong dan loading
</script>

<template>
    <div class="border border-gray-100 dark:border-gray-800 rounded-lg overflow-hidden">
        <DataTable paginator :rows="10" :rowsPerPageOptions="[5, 10, 25, 50]" stripedRows removableSort v-bind="$attrs" class="w-full text-sm">
            <template #header v-if="$slots.header"><slot name="header"></slot></template>
            <slot />

            <template #empty>
                <div class="flex flex-col items-center justify-center py-10 text-gray-400">
                    <Inbox :size="48" :stroke-width="1.5" class="mb-3 opacity-50 text-gray-400" />
                    <p class="font-medium text-gray-500 dark:text-gray-400">Tidak ada data yang ditemukan.</p>
                </div>
            </template>

            <template #loading>
                <div class="flex flex-col items-center justify-center py-10">
                    <Loader2 :size="40" class="animate-spin text-blue-500 mb-3" />
                    <p class="font-medium text-gray-500">Memuat data dari server...</p>
                </div>
            </template>
        </DataTable>
    </div>
</template>
<script> export default { inheritAttrs: false }; </script>

