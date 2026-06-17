<script setup>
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
</script>

<template>
    <Dialog 
        :visible="show" 
        modal 
        :header="header" 
        :style="{ width: maxWidth }" 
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
