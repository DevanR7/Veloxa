<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
import Dialog from 'primevue/dialog';
import Drawer from 'primevue/drawer';

import { watch, computed } from 'vue';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    visible: {
        type: Boolean,
        default: false,
    },
    header: {
        type: String,
        default: ''
    },
    title: {
        type: String,
        default: ''
    },
    maxWidth: {
        type: String,
        default: '32rem',
    }
});

const emit = defineEmits(['close', 'update:show', 'update:visible']);

const isVisible = computed(() => Boolean(props.show || props.visible));
const modalTitle = computed(() => props.header || props.title || '');

const handleClose = () => {
    emit('update:show', false);
    emit('update:visible', false);
    emit('close');
};

const isMobile = ref(false);

const checkViewport = () => {
    isMobile.value = window.innerWidth < 640; // breakpoint Tailwind 'sm'
};

onMounted(() => {
    checkViewport();
    window.addEventListener('resize', checkViewport);
});

onUnmounted(() => {
    window.removeEventListener('resize', checkViewport);
});

// Watch visibility to reset style properties when opening
watch(isVisible, (newVal) => {
    if (newVal) {
        currentTranslateY.value = 0;
        // Gunakan timeout kecil agar DOM terbuat terlebih dahulu sebelum di-reset
        setTimeout(() => {
            const drawerEl = document.querySelector('.p-drawer');
            if (drawerEl) {
                drawerEl.style.transform = '';
                drawerEl.style.transition = '';
                drawerEl.style.opacity = '';
            }
        }, 30);
    }
});

// Logika Drag/Swipe to Dismiss
const touchStartY = ref(0);
const currentTranslateY = ref(0);
const isDragging = ref(false);

const getDrawerElement = (target) => {
    return target.closest('.p-drawer');
};

// Handlers untuk Touch Screen (Mobile)
const onTouchStart = (event) => {
    const touch = event.touches[0];
    touchStartY.value = touch.clientY;
    isDragging.value = true;
    
    const drawerEl = getDrawerElement(event.target);
    if (drawerEl) {
        drawerEl.style.transition = 'none';
        drawerEl.style.opacity = ''; // Pastikan opacity reset saat mulai diseret
    }
};

const onTouchMove = (event) => {
    if (!isDragging.value) return;
    const touch = event.touches[0];
    const deltaY = touch.clientY - touchStartY.value;
    
    if (deltaY > 0) {
        currentTranslateY.value = deltaY;
        const drawerEl = getDrawerElement(event.target);
        if (drawerEl) {
            drawerEl.style.transform = `translateY(${deltaY}px)`;
        }
    }
};

const onTouchEnd = (event) => {
    if (!isDragging.value) return;
    isDragging.value = false;
    
    const drawerEl = getDrawerElement(event.target);
    if (drawerEl) {
        drawerEl.style.transition = 'transform 0.25s cubic-bezier(0.16, 1, 0.3, 1)';
        
        if (currentTranslateY.value > 120) {
            drawerEl.style.transform = 'translateY(100%)';
            setTimeout(() => {
                drawerEl.style.opacity = '0'; // Sembunyikan instan agar tidak pop-up/membal saat keluar
                handleClose();
            }, 250);
        } else {
            drawerEl.style.transform = 'translateY(0)';
            setTimeout(() => {
                if (drawerEl) {
                    drawerEl.style.transform = '';
                    drawerEl.style.transition = '';
                }
                currentTranslateY.value = 0;
            }, 250);
        }
    }
};

// Handlers untuk Mouse (Desktop - Emulasi Mobile)
const onMouseDown = (event) => {
    if (event.button !== 0) return; // Hanya klik kiri
    touchStartY.value = event.clientY;
    isDragging.value = true;
    
    const drawerEl = getDrawerElement(event.target);
    if (drawerEl) {
        drawerEl.style.transition = 'none';
        drawerEl.style.opacity = '';
    }
    
    window.addEventListener('mousemove', onMouseMove);
    window.addEventListener('mouseup', onMouseUp);
};

const onMouseMove = (event) => {
    if (!isDragging.value) return;
    const deltaY = event.clientY - touchStartY.value;
    
    if (deltaY > 0) {
        currentTranslateY.value = deltaY;
        const drawerEl = document.querySelector('.p-drawer');
        if (drawerEl) {
            drawerEl.style.transform = `translateY(${deltaY}px)`;
        }
    }
};

const onMouseUp = (event) => {
    if (!isDragging.value) return;
    isDragging.value = false;
    
    const drawerEl = document.querySelector('.p-drawer');
    if (drawerEl) {
        drawerEl.style.transition = 'transform 0.25s cubic-bezier(0.16, 1, 0.3, 1)';
        
        if (currentTranslateY.value > 120) {
            drawerEl.style.transform = 'translateY(100%)';
            setTimeout(() => {
                drawerEl.style.opacity = '0'; // Sembunyikan instan
                handleClose();
            }, 250);
        } else {
            drawerEl.style.transform = 'translateY(0)';
            setTimeout(() => {
                if (drawerEl) {
                    drawerEl.style.transform = '';
                    drawerEl.style.transition = '';
                }
                currentTranslateY.value = 0;
            }, 250);
        }
    }
    
    window.removeEventListener('mousemove', onMouseMove);
    window.removeEventListener('mouseup', onMouseUp);
};
</script>

<template>
    <!-- Tampilan Mobile (Handphone): Bottom Sheet menggunakan PrimeVue Drawer -->
    <Drawer 
        v-if="isMobile"
        :visible="isVisible" 
        position="bottom" 
        @update:visible="(val) => { if (!val) handleClose(); }"
        :pt="{
            root: {
                class: '!h-auto max-h-[85vh] rounded-t-2xl border-none shadow-2xl bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-100 pb-4'
            },
            header: {
                class: 'flex items-center justify-between px-5 pt-5 pb-3 border-b border-slate-100 dark:border-slate-850/50'
            },
            content: {
                class: 'px-5 py-4 overflow-y-auto'
            }
        }"
    >
        <template #header>
            <!-- Header sebagai Drag Handle -->
            <div 
                class="flex flex-col w-full relative touch-none cursor-grab active:cursor-grabbing select-none"
                @touchstart="onTouchStart"
                @touchmove="onTouchMove"
                @touchend="onTouchEnd"
                @mousedown="onMouseDown"
            >
                <!-- Visual pull handle bar khas Mobile Bottom Sheet -->
                <div class="w-12 h-1.5 bg-slate-200 dark:bg-slate-700 rounded-full mx-auto mb-2 absolute -top-2 left-1/2 -translate-x-1/2"></div>
                <h3 class="font-bold text-lg text-slate-900 dark:text-slate-100 pt-2">{{ modalTitle }}</h3>
            </div>
        </template>
        
        <slot />
        
        <!-- Render footer di dalam bottom sheet mobile jika ada slot footer -->
        <div v-if="$slots.footer" class="mt-5 pt-3 border-t border-slate-100 dark:border-slate-850/50 flex justify-end gap-3">
            <slot name="footer" />
        </div>
    </Drawer>

    <!-- Tampilan Desktop & Tablet: Classic Popup Modal menggunakan PrimeVue Dialog -->
    <Dialog 
        v-else
        :visible="isVisible" 
        modal 
        :header="modalTitle" 
        :style="{ width: maxWidth }" 
        @update:visible="(val) => { if (!val) handleClose(); }"
        :draggable="true"
    >
        <slot />
        
        <template #footer v-if="$slots.footer">
            <slot name="footer" />
        </template>
    </Dialog>
</template>

<style scoped>
/* Menjamin transisi PrimeVue Drawer berjalan mulus dan rounded-t tersemat */
:deep(.p-drawer) {
    border-top-left-radius: 1rem !important;
    border-top-right-radius: 1rem !important;
}
</style>
