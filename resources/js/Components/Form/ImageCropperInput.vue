<script setup>
import { ref, shallowRef, watch, nextTick, onUnmounted } from 'vue';
import Cropper from 'cropperjs';
import 'cropperjs/dist/cropper.css';

import Modal from '@/Components/UI/Modal.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';

import { 
    Image as ImageIcon, UploadCloud, Crop, Square, Monitor, 
    Maximize, RotateCcw, RotateCw, CheckCircle2, Trash2, AlertCircle,
    ZoomIn, ZoomOut, RefreshCw, RectangleHorizontal
} from 'lucide-vue-next';

const props = defineProps({
    label: { type: String, default: null },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    currentImageUrl: { type: String, default: null }, 
    shape: { type: String, default: 'square' }, // 'circle' | 'square'
    cropperAspectRatio: { type: Number, default: 1 }, 
    previewContainerClass: { type: String, default: 'w-36 h-36' },
    previewObjectFit: { type: String, default: 'cover' },
    outputFormat: { type: String, default: 'auto' }, // 'auto' | 'jpeg' | 'png' | 'webp'
});

const model = defineModel();
const emit = defineEmits(['update:modelValue', 'remove']);

const fileInput = ref(null);
const imageRef = ref(null);
const cropperInstance = shallowRef(null);

const isCropping = ref(false);
const rawImageUrl = ref(null);
const previewUrl = ref(props.currentImageUrl);
const activeRatio = ref('1:1');
const selectedMimeType = ref('image/jpeg');
const selectedExtension = ref('jpg');

watch(() => props.currentImageUrl, (newUrl) => {
    if (newUrl && !model.value) {
        previewUrl.value = newUrl;
    }
});

const triggerFileSelect = () => {
    if (fileInput.value) fileInput.value.click();
};

const onFileSelect = (event) => {
    const file = event.target.files[0];
    if (!file) return;

    if (file.type === 'image/png') {
        selectedMimeType.value = 'image/png';
        selectedExtension.value = 'png';
    } else if (file.type === 'image/webp') {
        selectedMimeType.value = 'image/webp';
        selectedExtension.value = 'webp';
    } else {
        selectedMimeType.value = 'image/jpeg';
        selectedExtension.value = 'jpg';
    }

    const reader = new FileReader();
    reader.onload = (e) => {
        rawImageUrl.value = e.target.result;
        isCropping.value = true;
        
        nextTick(() => {
            initCropper();
        });
    };
    reader.readAsDataURL(file);
    event.target.value = ''; 
};

const initCropper = () => {
    if (cropperInstance.value) {
        cropperInstance.value.destroy();
    }
    
    cropperInstance.value = new Cropper(imageRef.value, {
        viewMode: 1,
        dragMode: 'move',
        aspectRatio: props.cropperAspectRatio || 1,
        autoCropArea: 0.9,
        restore: false,
        guides: true,
        center: true,
        highlight: false,
        cropBoxMovable: true,
        cropBoxResizable: true,
        toggleDragModeOnDblclick: false,
    });
    
    if (Number.isNaN(props.cropperAspectRatio)) {
        activeRatio.value = 'free';
    } else if (props.cropperAspectRatio === 1) {
        activeRatio.value = '1:1';
    } else if (props.cropperAspectRatio === 16/9) {
        activeRatio.value = '16:9';
    } else {
        activeRatio.value = 'custom';
    }
};

const setAspectRatio = (ratio, name) => {
    if (!cropperInstance.value) return;
    cropperInstance.value.setAspectRatio(ratio);
    activeRatio.value = name;
};

const rotateImage = (degree) => {
    if (!cropperInstance.value) return;
    cropperInstance.value.rotate(degree);
};

const zoomImage = (ratio) => {
    if (!cropperInstance.value) return;
    cropperInstance.value.zoom(ratio);
};

const resetCropper = () => {
    if (!cropperInstance.value) return;
    cropperInstance.value.reset();
};

const applyCrop = () => {
    if (!cropperInstance.value) return;

    let targetMime = selectedMimeType.value;
    let targetExt = selectedExtension.value;

    if (props.outputFormat !== 'auto') {
        if (props.outputFormat === 'png' || props.outputFormat === 'image/png') {
            targetMime = 'image/png';
            targetExt = 'png';
        } else if (props.outputFormat === 'webp' || props.outputFormat === 'image/webp') {
            targetMime = 'image/webp';
            targetExt = 'webp';
        } else {
            targetMime = 'image/jpeg';
            targetExt = 'jpg';
        }
    }

    const canvasOptions = {
        maxWidth: 1200,
        maxHeight: 1200,
    };
    if (targetMime === 'image/jpeg') {
        canvasOptions.fillColor = '#ffffff';
    }

    const canvas = cropperInstance.value.getCroppedCanvas(canvasOptions);
    const quality = targetMime === 'image/png' ? undefined : 0.9;

    canvas.toBlob((blob) => {
        if (!blob) return;
        const file = new File([blob], `cropped-image.${targetExt}`, { type: targetMime, lastModified: Date.now() });
        model.value = file;
        previewUrl.value = canvas.toDataURL(targetMime, quality);
        closeModal();
    }, targetMime, quality);
};

const closeModal = () => {
    isCropping.value = false;
    if (cropperInstance.value) {
        cropperInstance.value.destroy();
        cropperInstance.value = null;
    }
};

const removeImage = () => {
    model.value = null;
    previewUrl.value = null;
    rawImageUrl.value = null;
    emit('remove');
};

defineExpose({
    triggerFileSelect,
    removeImage
});

onUnmounted(() => {
    if (cropperInstance.value) cropperInstance.value.destroy();
});
</script>

<template>
    <div class="flex flex-col gap-2 w-full text-left">
        <label v-if="label" 
            :class="[
                'text-xs font-semibold uppercase tracking-wider transition-colors duration-200 flex items-center justify-between',
                errorMessage ? 'text-rose-600 dark:text-rose-400' : 'text-slate-700 dark:text-slate-300'
            ]"
        >
            <span>{{ label }} <span v-if="required" class="text-rose-500">*</span></span>
        </label>

        <input type="file" ref="fileInput" @change="onFileSelect" accept="image/jpeg, image/png, image/webp" class="hidden" />

        <div class="flex flex-col items-center justify-center w-full">
            <div 
                class="relative shrink-0 overflow-hidden border-2 border-dashed flex items-center justify-center bg-white dark:bg-slate-900/80 transition-all cursor-pointer group shadow-xs hover:shadow-md"
                :class="[
                    previewContainerClass,
                    errorMessage ? '!border-rose-500 dark:!border-rose-500' : 'border-slate-300 dark:border-slate-700 hover:border-sky-500 dark:hover:border-sky-400',
                    shape === 'circle' ? 'rounded-full' : 'rounded-md'
                ]"
                @click="triggerFileSelect"
            >
                <template v-if="previewUrl">
                    <img :src="previewUrl" class="w-full h-full p-1 transition-transform duration-300 group-hover:scale-105" :class="[`object-${previewObjectFit}`, shape === 'circle' ? 'rounded-full' : 'rounded-md']" alt="Preview" />
                    
                    <div class="absolute inset-0 flex flex-col items-center justify-center bg-slate-900/60 opacity-0 group-hover:opacity-100 transition-opacity duration-200 text-white text-[11px] font-bold gap-1 backdrop-blur-xs" :class="shape === 'circle' ? 'rounded-full' : 'rounded-md'">
                        <Crop :size="20" class="text-sky-400" />
                        <span>Ganti Foto</span>
                    </div>
                </template>
                <div v-else class="flex flex-col items-center text-slate-400 dark:text-slate-500 group-hover:text-sky-500 transition-colors duration-200 p-3">
                    <UploadCloud :size="28" class="mb-1" stroke-width="1.8" />
                    <span class="text-xs font-bold text-center">Pilih & Crop Foto</span>
                    <span class="text-[10px] opacity-75 mt-0.5">PNG, JPG, WEBP</span>
                </div>
            </div>

            <!-- Action Controls Row -->
            <div class="flex flex-col items-center gap-1.5 mt-3 w-full">
                <div class="flex flex-wrap items-center justify-center gap-2 w-full">
                    <button 
                        type="button" 
                        @click="triggerFileSelect" 
                        class="h-8 px-3 text-xs font-semibold text-sky-700 bg-sky-50 hover:bg-sky-100 border border-sky-200 rounded-md transition-colors dark:text-sky-300 dark:bg-sky-950/40 dark:border-sky-800 whitespace-nowrap flex items-center gap-1.5 shadow-xs"
                    >
                        <Crop :size="13" />
                        <span>{{ previewUrl ? 'Crop / Ganti' : 'Pilih Foto' }}</span>
                    </button>

                    <button 
                        v-if="previewUrl" 
                        type="button" 
                        @click.stop="removeImage" 
                        class="h-8 px-2.5 text-xs font-semibold text-rose-600 bg-rose-50 hover:bg-rose-100 border border-rose-200 rounded-md transition-colors dark:text-rose-400 dark:bg-rose-950/30 dark:border-rose-900/50 whitespace-nowrap flex items-center gap-1 shadow-xs"
                    >
                        <Trash2 :size="13" />
                        <span>Hapus</span>
                    </button>
                </div>

                <!-- Status Badge Siap Unggah -->
                <div v-if="model" class="inline-flex items-center gap-1 text-[11px] font-medium text-emerald-700 dark:text-emerald-400 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-900 px-2 py-0.5 rounded-md whitespace-nowrap">
                    <CheckCircle2 :size="12" />
                    <span>Siap Diunggah</span>
                </div>
            </div>
        </div>

        <small v-if="errorMessage" class="text-rose-500 flex items-center gap-1 mt-0.5 text-xs font-medium">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>

        <!-- CROPPER MODAL INTERFACES -->
        <Modal :show="isCropping" header="Sesuaikan & Potong Gambar (Crop Presisi)" maxWidth="4xl" @close="closeModal" :style="{ zIndex: 99999 }">
            <div class="p-2 space-y-4">
                
                <!-- TOOLBAR CONTROL BAR -->
                <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-100 dark:bg-slate-900 p-2.5 rounded-md border border-slate-200 dark:border-slate-800">
                    
                    <!-- Aspect Ratio Presets -->
                    <div class="flex items-center gap-1 bg-white dark:bg-slate-800 p-1 rounded-md border border-slate-200 dark:border-slate-700 shadow-xs">
                        <button 
                            type="button" 
                            @click="setAspectRatio(1, '1:1')" 
                            class="px-2.5 py-1 text-xs font-bold rounded-md flex items-center gap-1 transition-all select-none" 
                            :class="activeRatio === '1:1' ? 'bg-sky-500 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700'"
                        >
                            <Square :size="13" /> 1:1
                        </button>
                        <button 
                            type="button" 
                            @click="setAspectRatio(4/3, '4:3')" 
                            class="px-2.5 py-1 text-xs font-bold rounded-md flex items-center gap-1 transition-all select-none" 
                            :class="activeRatio === '4:3' ? 'bg-sky-500 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700'"
                        >
                            <RectangleHorizontal :size="13" /> 4:3
                        </button>
                        <button 
                            type="button" 
                            @click="setAspectRatio(16/9, '16:9')" 
                            class="px-2.5 py-1 text-xs font-bold rounded-md flex items-center gap-1 transition-all select-none" 
                            :class="activeRatio === '16:9' ? 'bg-sky-500 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700'"
                        >
                            <Monitor :size="13" /> 16:9
                        </button>
                        <button 
                            type="button" 
                            @click="setAspectRatio(NaN, 'free')" 
                            class="px-2.5 py-1 text-xs font-bold rounded-md flex items-center gap-1 transition-all select-none" 
                            :class="activeRatio === 'free' ? 'bg-sky-500 text-white shadow-xs' : 'text-slate-600 hover:bg-slate-100 dark:text-slate-300 dark:hover:bg-slate-700'"
                        >
                            <Maximize :size="13" /> Bebas
                        </button>
                    </div>

                    <!-- Rotate & Zoom Controls -->
                    <div class="flex items-center gap-1 bg-white dark:bg-slate-800 p-1 rounded-md border border-slate-200 dark:border-slate-700 shadow-xs">
                        <button type="button" @click="rotateImage(-90)" title="Putar 90° Kiri" class="p-1.5 text-slate-600 hover:text-sky-600 hover:bg-sky-50 rounded-md transition-colors dark:text-slate-300 dark:hover:bg-slate-700">
                            <RotateCcw :size="15" />
                        </button>
                        <button type="button" @click="rotateImage(90)" title="Putar 90° Kanan" class="p-1.5 text-slate-600 hover:text-sky-600 hover:bg-sky-50 rounded-md transition-colors dark:text-slate-300 dark:hover:bg-slate-700">
                            <RotateCw :size="15" />
                        </button>
                        <span class="w-px h-4 bg-slate-200 dark:bg-slate-700 mx-0.5"></span>
                        <button type="button" @click="zoomImage(0.1)" title="Perbesar" class="p-1.5 text-slate-600 hover:text-sky-600 hover:bg-sky-50 rounded-md transition-colors dark:text-slate-300 dark:hover:bg-slate-700">
                            <ZoomIn :size="15" />
                        </button>
                        <button type="button" @click="zoomImage(-0.1)" title="Perkecil" class="p-1.5 text-slate-600 hover:text-sky-600 hover:bg-sky-50 rounded-md transition-colors dark:text-slate-300 dark:hover:bg-slate-700">
                            <ZoomOut :size="15" />
                        </button>
                        <span class="w-px h-4 bg-slate-200 dark:bg-slate-700 mx-0.5"></span>
                        <button type="button" @click="resetCropper" title="Reset Ulang" class="p-1.5 text-slate-600 hover:text-amber-600 hover:bg-amber-50 rounded-md transition-colors dark:text-slate-300 dark:hover:bg-slate-700">
                            <RefreshCw :size="15" />
                        </button>
                    </div>
                </div>

                <!-- CANVAS CONTAINER -->
                <div class="relative w-full h-[55dvh] bg-slate-950 rounded-md overflow-hidden shadow-inner flex items-center justify-center border border-slate-800">
                    <img ref="imageRef" :src="rawImageUrl" class="max-w-full max-h-full block mx-auto object-contain" alt="Gambar Crop" />
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="closeModal" />
                    <PrimaryButton :icon="Crop" label="Potong & Simpan Gambar" @click="applyCrop" />
                </div>
            </template>
        </Modal>
    </div>
</template>

<style scoped>
:deep(.cropper-view-box),
:deep(.cropper-face) {
    outline-color: #0284c7;
}
:deep(.cropper-point) {
    background-color: #0284c7;
    width: 8px;
    height: 8px;
}
</style>
