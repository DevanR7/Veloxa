<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    icon: { type: String, required: true },
    href: { type: String, default: null }, 
    severity: { type: String, default: 'secondary' }, 
    title: { type: String, default: null }, 
});

defineEmits(['click']);
</script>

<template>
    <component 
        :is="href ? Link : 'button'"
        :href="href"
        v-tooltip.left="title" 
        @click="!href ? $emit('click') : null"
        class="w-8 h-8 flex items-center justify-center rounded-md border transition-all shadow-sm focus:outline-none shrink-0 hover:scale-110 active:scale-95"
        :class="[
            /* TOMBOL PUTIH (SECONDARY) - Ikon Abu-abu Gelap */
            severity === 'secondary' ? '!bg-white !text-slate-700 !border-slate-300 hover:!bg-slate-100 dark:!bg-slate-800 dark:!text-slate-300 dark:!border-slate-600 dark:hover:!bg-slate-700' : '',
            
            /* TOMBOL BIRU PASTEL (INFO) */
            severity === 'info' ? '!bg-blue-50 !text-blue-600 !border-blue-200 hover:!bg-blue-100 dark:!bg-blue-900/30 dark:!text-blue-400 dark:!border-blue-800' : '',
            
            /* TOMBOL MERAH PASTEL (DANGER) */
            severity === 'danger' ? '!bg-red-50 !text-red-600 !border-red-200 hover:!bg-red-100 dark:!bg-red-900/30 dark:!text-red-400 dark:!border-red-800' : '',
            
            /* TOMBOL HIJAU PASTEL (SUCCESS) */
            severity === 'success' ? '!bg-green-50 !text-green-600 !border-green-200 hover:!bg-green-100 dark:!bg-green-900/30 dark:!text-green-400 dark:!border-green-800' : '',
            
            /* TOMBOL ORANGE PASTEL (WARN) */
            severity === 'warn' ? '!bg-orange-50 !text-orange-600 !border-orange-200 hover:!bg-orange-100 dark:!bg-orange-900/30 dark:!text-orange-400 dark:!border-orange-800' : '',
        ]"
    >
        <span class="material-symbols-rounded text-[18px] leading-none">{{ icon }}</span>
    </component>
</template>