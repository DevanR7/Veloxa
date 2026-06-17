<script setup>
import { computed } from 'vue';

const props = defineProps({
    title: { type: String, required: true },
    option: { type: Object, required: true }, // ECharts HANYA butuh 1 object option
    height: { type: String, default: '400px' }
});

// Deteksi Dark Mode dari class 'dark' di elemen HTML root
const isDark = computed(() => document.documentElement.classList.contains('dark'));
</script>

<template>
    <div class="bg-white dark:bg-zinc-900 p-6 rounded-2xl shadow-sm border border-gray-100 dark:border-zinc-800 flex flex-col h-full w-full">
        <div class="flex items-center justify-between mb-4">
            <h3 class="font-bold text-gray-800 dark:text-gray-100 flex items-center gap-2 text-base">
                <span class="w-1.5 h-5 bg-primary-600 rounded-full"></span>
                {{ title }}
            </h3>
            <slot name="actions" />
        </div>

        <div :style="{ height: height }" class="relative w-full">
            <v-chart 
                class="w-full h-full" 
                :option="option" 
                :theme="isDark ? 'dark' : 'light'" 
                autoresize 
            />
        </div>
    </div>
</template>
