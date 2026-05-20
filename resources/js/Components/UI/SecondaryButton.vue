<script setup>
import Button from 'primevue/button';

defineProps({
    label: { type: String, required: true },
    icon: { type: String, default: null },
    isLoading: { type: Boolean, default: false },
    outlined: { type: Boolean, default: true }, 
});
</script>

<template>
    <Button 
        severity="secondary"
        :label="label"
        :loading="isLoading" 
        :outlined="outlined" 
        v-bind="$attrs" 
        class="font-semibold tracking-wide transition-transform hover:scale-[1.02] active:scale-[0.98]"
    >
        <template #icon v-if="icon && !isLoading">
            <span class="material-symbols-rounded text-[18px] mr-2 leading-none">{{ icon }}</span>
        </template>
    </Button>
</template>