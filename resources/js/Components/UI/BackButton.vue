<script setup>
import { Link } from '@inertiajs/vue3';
import Button from 'primevue/button';
import { ArrowLeft } from 'lucide-vue-next'; // Import ikon Lucide

defineProps({
    href: { type: String, default: null },
    label: { type: String, default: 'Kembali' }
});

const goBack = () => window.history.back();
</script>

<template>
    <Link v-if="href" :href="href" class="inline-block">
        <Button 
            severity="secondary" :label="label" outlined
            class="font-semibold tracking-wide transition-transform hover:scale-[1.02] active:scale-[0.98]"
        >
            <template #icon>
                <ArrowLeft :size="18" :stroke-width="2.5" class="mr-2 shrink-0" />
            </template>
        </Button>
    </Link>

    <Button 
        v-else severity="secondary" :label="label" outlined @click="goBack"
        class="font-semibold tracking-wide transition-transform hover:scale-[1.02] active:scale-[0.98]"
    >
        <template #icon>
            <ArrowLeft :size="18" :stroke-width="2.5" class="mr-2 shrink-0" />
        </template>
    </Button>
</template>
