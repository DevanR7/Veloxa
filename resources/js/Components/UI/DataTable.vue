<script setup>
import DataTable from 'primevue/datatable';

// Kita tidak perlu mendefinisikan banyak props.
// Semua atribut yang dilempar dari modul (seperti :value, :loading, v-model:filters)
// akan otomatis ditangkap oleh v-bind="$attrs".
</script>

<template>
    <div class="border border-gray-100 dark:border-gray-800 rounded-xl overflow-hidden">
        <DataTable
            paginator
            :rows="10"
            :rowsPerPageOptions="[5, 10, 25, 50]"
            stripedRows
            removableSort
            v-bind="$attrs"
            class="w-full text-sm"
        >
            <template #header v-if="$slots.header">
                <slot name="header"></slot>
            </template>

            <slot />

            <template #empty>
                <div class="flex flex-col items-center justify-center py-10 text-gray-400">
                    <span class="material-symbols-rounded text-5xl mb-3 opacity-50">inventory_2</span>
                    <p class="font-medium text-gray-500 dark:text-gray-400">Tidak ada data yang ditemukan.</p>
                </div>
            </template>

            <template #loading>
                <div class="flex flex-col items-center justify-center py-10">
                    <span class="material-symbols-rounded animate-spin text-4xl text-blue-500 mb-3">progress_activity</span>
                    <p class="font-medium text-gray-500">Memuat data dari server...</p>
                </div>
            </template>
        </DataTable>
    </div>
</template>

<script>
export default { inheritAttrs: false };
</script>