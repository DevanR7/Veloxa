<script setup>
import Button from 'primevue/button';

defineProps({
    label: { type: String, required: true },
    icon: { type: String, default: null },
    isLoading: { type: Boolean, default: false },
    outlined: { type: Boolean, default: false }, // 1. Kembalikan ke false agar terisi penuh
});
</script>

<template>
    <Button 
        :label="label"
        :loading="isLoading" 
        :outlined="outlined" 
        v-bind="$attrs" 
        class="font-semibold tracking-wide"
    > <!-- 2. Hapus severity="secondary" agar menggunakan default (primary) -->
        <template #icon v-if="icon && !isLoading">
            <span class="material-symbols-rounded text-[18px] mr-2 leading-none">{{ icon }}</span>
        </template>
    </Button>
</template>