<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';
import { 
    X, ChevronLeft, ChevronRight, Download, Maximize2, 
    Minimize2, ZoomIn, ZoomOut, RotateCw
} from 'lucide-vue-next';

const props = defineProps({
    show: {
        type: Boolean,
        default: false
    },
    images: {
        type: Array,
        default: () => [] // Array of string URLs or objects { image_url, ... }
    },
    initialIndex: {
        type: Number,
        default: 0
    },
    title: {
        type: String,
        default: 'Preview Gambar'
    }
});

const emit = defineEmits(['close']);

const activeIndex = ref(props.initialIndex);
const isZoomed = ref(false);
const rotation = ref(0);

watch(() => props.show, (newVal) => {
    if (newVal) {
        activeIndex.value = props.initialIndex;
        isZoomed.value = false;
        rotation.value = 0;
        document.body.style.overflow = 'hidden';
    } else {
        document.body.style.overflow = '';
    }
});

watch(() => props.initialIndex, (newIdx) => {
    activeIndex.value = newIdx;
});

const normalizedImages = computed(() => {
    if (!props.images || props.images.length === 0) return [];
    return props.images.map(img => {
        if (typeof img === 'string') return img;
        return img.image_url || img.url || (img.image_path ? '/storage/' + img.image_path : '');
    }).filter(Boolean);
});

const currentImageUrl = computed(() => {
    if (normalizedImages.value.length === 0) return null;
    return normalizedImages.value[activeIndex.value] || normalizedImages.value[0];
});

const prevImage = () => {
    if (normalizedImages.value.length <= 1) return;
    activeIndex.value = (activeIndex.value - 1 + normalizedImages.value.length) % normalizedImages.value.length;
    isZoomed.value = false;
    rotation.value = 0;
};

const nextImage = () => {
    if (normalizedImages.value.length <= 1) return;
    activeIndex.value = (activeIndex.value + 1) % normalizedImages.value.length;
    isZoomed.value = false;
    rotation.value = 0;
};

const toggleZoom = () => {
    isZoomed.value = !isZoomed.value;
};

const rotateImage = () => {
    rotation.value = (rotation.value + 90) % 360;
};

const handleKeyDown = (e) => {
    if (!props.show) return;
    if (e.key === 'Escape') {
        emit('close');
    } else if (e.key === 'ArrowLeft') {
        prevImage();
    } else if (e.key === 'ArrowRight') {
        nextImage();
    }
};

onMounted(() => {
    window.addEventListener('keydown', handleKeyDown);
});

onUnmounted(() => {
    window.removeEventListener('keydown', handleKeyDown);
    document.body.style.overflow = '';
});
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="opacity-0 scale-95"
            enter-to-class="opacity-100 scale-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="opacity-100 scale-100"
            leave-to-class="opacity-0 scale-95"
        >
            <div 
                v-if="show" 
                class="fixed inset-0 z-[99999] flex flex-col bg-slate-950/90 backdrop-blur-md select-none overflow-hidden"
                @click.self="emit('close')"
            >
                <!-- LIGHTBOX HEADER TOOLBAR -->
                <div class="h-16 px-4 md:px-6 flex items-center justify-between border-b border-slate-800 bg-slate-950/60 shrink-0 z-10">
                    <div class="flex items-center gap-3">
                        <div class="w-2.5 h-2.5 rounded-full bg-sky-500 animate-pulse"></div>
                        <div>
                            <h3 class="text-sm font-bold text-white truncate max-w-xs sm:max-w-md md:max-w-lg">
                                {{ title }}
                            </h3>
                            <p v-if="normalizedImages.length > 1" class="text-[11px] font-mono text-slate-400">
                                Gambar {{ activeIndex + 1 }} dari {{ normalizedImages.length }}
                            </p>
                        </div>
                    </div>

                    <!-- ACTION BUTTONS -->
                    <div class="flex items-center gap-1 sm:gap-2">
                        <button 
                            type="button" 
                            @click="rotateImage" 
                            class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors"
                            title="Putar 90°"
                        >
                            <RotateCw :size="18" />
                        </button>

                        <button 
                            type="button" 
                            @click="toggleZoom" 
                            class="p-2 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 transition-colors"
                            :title="isZoomed ? 'Perkecil' : 'Perbesar'"
                        >
                            <component :is="isZoomed ? ZoomOut : ZoomIn" :size="18" />
                        </button>

                        <a 
                            v-if="currentImageUrl" 
                            :href="currentImageUrl" 
                            download="product-image.webp" 
                            target="_blank"
                            class="p-2 rounded-lg text-slate-400 hover:text-sky-400 hover:bg-slate-800 transition-colors"
                            title="Unduh Gambar"
                        >
                            <Download :size="18" />
                        </a>

                        <button 
                            type="button" 
                            @click="emit('close')" 
                            class="p-2 rounded-lg text-rose-400 hover:text-rose-300 hover:bg-rose-950/50 transition-colors ml-2"
                            title="Tutup (Esc)"
                        >
                            <X :size="20" />
                        </button>
                    </div>
                </div>

                <!-- MAIN DISPLAY AREA -->
                <div class="flex-1 relative flex items-center justify-center p-4 overflow-hidden" @click.self="emit('close')">
                    
                    <!-- NAVIGATION PREVIOUS -->
                    <button 
                        v-if="normalizedImages.length > 1" 
                        type="button" 
                        @click.stop="prevImage" 
                        class="absolute left-4 z-20 w-12 h-12 rounded-full bg-slate-900/80 hover:bg-sky-600 text-white flex items-center justify-center transition-all shadow-lg border border-slate-700/60 hover:scale-110 active:scale-95"
                        title="Gambar Sebelumnya (Panah Kanan)"
                    >
                        <ChevronLeft :size="24" />
                    </button>

                    <!-- IMAGE VIEW CONTAINER -->
                    <div class="relative max-w-full max-h-full flex items-center justify-center transition-all duration-300">
                        <img 
                            v-if="currentImageUrl" 
                            :src="currentImageUrl" 
                            :alt="title"
                            class="max-w-full max-h-[80dvh] object-contain rounded-lg shadow-2xl transition-transform duration-300 cursor-zoom-in"
                            :style="{
                                transform: `rotate(${rotation}deg) ${isZoomed ? 'scale(1.8)' : 'scale(1)'}`,
                                cursor: isZoomed ? 'zoom-out' : 'zoom-in'
                            }"
                            @click.stop="toggleZoom"
                        />
                    </div>

                    <!-- NAVIGATION NEXT -->
                    <button 
                        v-if="normalizedImages.length > 1" 
                        type="button" 
                        @click.stop="nextImage" 
                        class="absolute right-4 z-20 w-12 h-12 rounded-full bg-slate-900/80 hover:bg-sky-600 text-white flex items-center justify-center transition-all shadow-lg border border-slate-700/60 hover:scale-110 active:scale-95"
                        title="Gambar Selanjutnya (Panah Kanan)"
                    >
                        <ChevronRight :size="24" />
                    </button>
                </div>

                <!-- THUMBNAILS BOTTOM BAR (IF MULTIPLE IMAGES EXIST) -->
                <div v-if="normalizedImages.length > 1" class="h-20 px-4 flex items-center justify-center gap-2 border-t border-slate-800/80 bg-slate-950/80 shrink-0 overflow-x-auto">
                    <button 
                        v-for="(img, idx) in normalizedImages" 
                        :key="idx" 
                        type="button"
                        @click="activeIndex = idx; isZoomed = false; rotation = 0;"
                        class="w-12 h-12 rounded-lg border overflow-hidden p-0.5 shrink-0 transition-all bg-slate-900"
                        :class="activeIndex === idx ? 'border-sky-500 ring-2 ring-sky-500/50 scale-105 opacity-100' : 'border-slate-800 opacity-50 hover:opacity-100'"
                    >
                        <img :src="img" class="w-full h-full object-contain" />
                    </button>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
