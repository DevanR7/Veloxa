<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    mode: {
        type: String,
        default: 'icon' // 'icon' (1:1 square) | 'full' (horizontal)
    }
});

const page = usePage();
const branding = computed(() => page.props.companyBranding || {});

const logoSrc = computed(() => {
    if (props.mode === 'full') {
        return branding.value.logo_full || '/images/TDS-side-text.png';
    }
    return branding.value.logo_icon || '/images/TDS-Logo-White.svg';
});

const companyName = computed(() => branding.value.name || 'Trois Dinamika Sentosa');
</script>

<template>
    <img 
        :src="logoSrc" 
        :alt="companyName" 
        :class="mode === 'full' ? 'object-contain' : 'object-contain aspect-square'"
        v-bind="$attrs" 
    />
</template>

<script>
export default { inheritAttrs: false };
</script>
