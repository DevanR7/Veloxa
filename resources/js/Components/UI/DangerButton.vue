<script setup>
import { computed } from 'vue';
import Button from 'primevue/button';
import { Loader2 } from 'lucide-vue-next';

const props = defineProps({
    label: { type: String, required: true },
    // Ditingkatkan agar menerima Object Lucide
    icon: { type: [String, Object, Function], default: null },
    isLoading: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    outlined: { type: Boolean, default: false },
});

const isBtnLoading = computed(() => Boolean(props.isLoading || props.loading));
</script>

<template>
    <Button 
        severity="danger"
        :label="label || undefined"
        :loading="isBtnLoading" 
        :outlined="outlined" 
        v-bind="$attrs" 
        class="font-semibold tracking-wide transition-transform hover:scale-[1.02] active:scale-[0.98]"
    >
        <template #loadingicon>
            <Loader2 class="w-4 h-4 mr-2 animate-spin shrink-0" />
        </template>
        <template #icon v-if="icon && !isBtnLoading">
            <component 
                :is="icon" 
                :size="18" 
                :stroke-width="2" 
                class="mr-2 shrink-0" 
            />
        </template>
        <slot />
    </Button>
</template>
