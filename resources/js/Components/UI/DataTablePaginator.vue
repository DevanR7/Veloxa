<script setup>
import Paginator from 'primevue/paginator';

defineProps({
    totalRecords: { type: Number, required: true },
    rows: { type: Number, required: true },
    first: { type: Number, required: true },
    rowsPerPageOptions: { type: Array, default: () => [10, 20, 30, 50, 100] }
});

defineEmits(['page']);
</script>

<template>
    <div class="border-t border-gray-100 dark:border-gray-800 bg-white dark:bg-gray-900 rounded-b-2xl py-2 px-4">
        <div class="flex flex-col md:flex-row items-center justify-between gap-4 w-full">
            
            <div class="text-xs text-gray-500 text-center md:text-left order-2 md:order-1 select-none flex-1 w-full">
                Menampilkan <span class="font-bold">{{ first + 1 }}</span> sampai <span class="font-bold">{{ Math.min(first + rows, totalRecords) }}</span> dari total <span class="font-bold">{{ totalRecords }}</span> data.
            </div>

            <div class="flex justify-center order-1 md:order-2 overflow-x-auto w-full md:w-auto max-w-full shrink-0">
                <Paginator 
                    :rows="rows" 
                    :totalRecords="totalRecords" 
                    :first="first"
                    @page="$emit('page', $event)"
                    template="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink"
                    :pt="{ root: { class: 'bg-transparent border-0 p-0 m-0 flex-nowrap' } }"
                />
            </div>

            <div class="flex justify-center md:justify-end order-3 md:order-3 flex-1 w-full">
                <Paginator 
                    :rows="rows" 
                    :totalRecords="totalRecords" 
                    :first="first"
                    :rowsPerPageOptions="rowsPerPageOptions"
                    @page="$emit('page', $event)"
                    template="RowsPerPageDropdown"
                    :pt="{ root: { class: 'bg-transparent border-0 p-0 m-0' } }"
                />
            </div>
            
        </div>
    </div>
</template>
