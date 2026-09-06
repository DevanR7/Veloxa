<script setup>
import { computed } from 'vue';
import { router } from '@inertiajs/vue3';
import Button from 'primevue/button';
import { Loader2 } from 'lucide-vue-next';

const props = defineProps({
    label: { type: String, default: '' },
    href: { type: String, default: null },
    // Mendukung String (teks biasa) atau Object/Function (Lucide Component)
    icon: { type: [String, Object, Function], default: null },
    isLoading: { type: Boolean, default: false },
    loading: { type: Boolean, default: false },
    outlined: { type: Boolean, default: false },
});

const isBtnLoading = computed(() => Boolean(props.isLoading || props.loading));

const handleClick = (e) => {
    if (props.href && !isBtnLoading.value) {
        router.visit(props.href);
    }
};
</script>

<template>
    <Button 
        :label="label || undefined"
        :loading="isBtnLoading" 
        :outlined="outlined" 
        v-bind="$attrs" 
        @click="handleClick"
        class="font-semibold tracking-wide"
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
