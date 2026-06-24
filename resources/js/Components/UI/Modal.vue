<script setup>
import { computed } from 'vue';
import Dialog from 'primevue/dialog';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    header: {
        type: String,
        default: ''
    },
    maxWidth: {
        type: String,
        default: '50rem', // Ukuran default PrimeVue
    },
    // PERBAIKAN: Tambahkan props draggable dengan default true
    draggable: {
        type: Boolean,
        default: true,
    }
});

const emit = defineEmits(['close']);

// Menangkap event ketika dialog ditutup (tombol silang atau klik luar)
const handleClose = () => {
    emit('close');
};

const widthValue = computed(() => {
    const maps = {
        'sm': '28rem', // ~448px
        'md': '32rem', // ~512px
        'lg': '40rem', // ~640px
        'xl': '48rem', // ~768px
        '2xl': '56rem', // ~896px
        '3xl': '64rem', // ~1024px
        '4xl': '80rem', // ~1280px
    };
    return maps[props.maxWidth] || props.maxWidth;
});
</script>

<template>
    <Dialog 
        :visible="show" 
        modal 
        :header="header" 
        :style="{ width: widthValue }" 
        :breakpoints="{ '1199px': '75vw', '575px': '90vw' }"
        @update:visible="handleClose"
        :draggable="draggable" 
    >
        <slot />
        
        <template #footer v-if="$slots.footer">
            <slot name="footer" />
        </template>
    </Dialog>
</template>
