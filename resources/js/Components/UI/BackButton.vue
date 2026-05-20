<script setup>
import { Link } from '@inertiajs/vue3';
import Button from 'primevue/button';

defineProps({
    href: {
        type: String,
        default: null, // URL spesifik (opsional)
    },
    label: {
        type: String,
        default: 'Kembali',
    }
});

// Fungsi untuk kembali ke halaman sebelumnya di riwayat browser
const goBack = () => {
    window.history.back();
};
</script>

<template>
    <Link v-if="href" :href="href" class="inline-block">
        <Button 
            severity="secondary"
            :label="label"
            outlined
            class="font-semibold tracking-wide transition-transform hover:scale-[1.02] active:scale-[0.98]"
        >
            <template #icon>
                <span class="material-symbols-rounded text-[18px] mr-2 leading-none">arrow_back</span>
            </template>
        </Button>
    </Link>

    <Button 
        v-else
        severity="secondary"
        :label="label"
        outlined
        @click="goBack"
        class="font-semibold tracking-wide transition-transform hover:scale-[1.02] active:scale-[0.98]"
    >
        <template #icon>
            <span class="material-symbols-rounded text-[18px] mr-2 leading-none">arrow_back</span>
        </template>
    </Button>
</template>