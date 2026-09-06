<script setup>
import { ref, watch, computed } from 'vue';
import Paginator from 'primevue/paginator';

const props = defineProps({
    totalRecords: { type: Number, required: true },
    rows: { type: Number, required: true },
    first: { type: Number, required: true },
    rowsPerPageOptions: { type: Array, default: () => [10, 20, 30, 50, 100] }
});

const emit = defineEmits(['page']);

// Local reactive state synced from props to keep both display areas consistent
const currentFirst = ref(props.first);
const currentRows = ref(props.rows);

watch(() => props.first, (val) => { currentFirst.value = val; });
watch(() => props.rows, (val) => { currentRows.value = val; });

const onPageEvent = (event) => {
    currentFirst.value = event.first;
    currentRows.value = event.rows;
    emit('page', event);
};

const displayFrom = computed(() => currentFirst.value + 1);
const displayTo = computed(() => Math.min(currentFirst.value + currentRows.value, props.totalRecords));
</script>

<template>
    <div class="border-t border-gray-100 dark:border-gray-800 bg-white dark:bg-gray-900 rounded-b-2xl py-2 px-4">
        <div class="flex flex-col md:flex-row items-center justify-between gap-4 w-full">
            
            <div class="text-xs text-gray-500 text-center md:text-left order-2 md:order-1 select-none flex-1 w-full">
                Menampilkan <span class="font-bold">{{ displayFrom }}</span> sampai <span class="font-bold">{{ displayTo }}</span> dari total <span class="font-bold">{{ totalRecords }}</span> data.
            </div>

            <!-- Single unified Paginator with both page links and rows-per-page dropdown -->
            <div class="flex justify-center order-1 md:order-2 overflow-x-auto w-full md:w-auto max-w-full shrink-0">
                <Paginator 
                    :rows="currentRows" 
                    :totalRecords="totalRecords" 
                    :first="currentFirst"
                    @page="onPageEvent"
                    template="FirstPageLink PrevPageLink PageLinks NextPageLink LastPageLink"
                    :pt="{ root: { class: 'bg-transparent border-0 p-0 m-0 flex-nowrap' } }"
                />
            </div>

            <div class="flex justify-center md:justify-end order-3 md:order-3 flex-1 w-full">
                <Paginator 
                    :rows="currentRows" 
                    :totalRecords="totalRecords" 
                    :first="currentFirst"
                    :rowsPerPageOptions="rowsPerPageOptions"
                    @page="onPageEvent"
                    template="RowsPerPageDropdown"
                    :pt="{ root: { class: 'bg-transparent border-0 p-0 m-0' } }"
                />
            </div>
            
        </div>
    </div>
</template>
