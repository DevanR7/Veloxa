<script setup>
import { ref, shallowRef, nextTick, onUnmounted } from 'vue';
import Cropper from 'cropperjs';
import 'cropperjs/dist/cropper.css';

import Modal from '@/Components/UI/Modal.vue';
import ImageLightboxModal from '@/Components/UI/ImageLightboxModal.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';

import { 
    UploadCloud, X, Star, Image as ImageIcon, AlertCircle, 
    Crop, Square, Monitor, Maximize, RotateCcw, RotateCw, 
    CheckCircle2, ZoomIn, ZoomOut, RefreshCw, RectangleHorizontal, Eye
} from 'lucide-vue-next';

const props = defineProps({
    modelValue: {
        type: Array,
        default: () => []
    },
    existingImages: {
        type: Array,
        default: () => []
    },
    label: {
        type: String,
        default: 'Galeri Foto Produk'
    },
    errorMessage: {
        type: String,
        default: null
    },
    maxFiles: {
        type: Number,
        default: 8
    }
});

const emit = defineEmits(['update:modelValue', 'delete-existing', 'set-primary-existing']);

const fileInputRef = ref(null);
const previews = ref([]);

// CROPPER STATE UNTUK MULTI-GALLERY
const cropperImageRef = ref(null);
const cropperInstance = shallowRef(null);
const isCropperModalOpen = ref(false);
const activeCroppingIndex = ref(null);
const croppingRawUrl = ref(null);
const activeRatio = ref('1:1');

// LIGHTBOX PREVIEW STATE
const isLightboxOpen = ref(false);
const lightboxImages = ref([]);
const lightboxIndex = ref(0);

const openLightboxForImage = (urlList, index = 0) => {
    lightboxImages.value = urlList;
    lightboxIndex.value = index;
    isLightboxOpen.value = true;
};

const handleFileSelect = (event) => {
    const files = Array.from(event.target.files || []);
    if (!files.length) return;

    const availableSlots = props.maxFiles - (props.existingImages.length + props.modelValue.length);
    const selectedFiles = files.slice(0, availableSlots);

    const newFilesList = [...props.modelValue, ...selectedFiles];
    emit('update:modelValue', newFilesList);

    selectedFiles.forEach((file) => {
        const reader = new FileReader();
        reader.onload = (e) => {
            previews.value.push({
                file,
                url: e.target.result,
                isCropped: false
            });
        };
        reader.readAsDataURL(file);
    });

    if (fileInputRef.value) fileInputRef.value.value = '';
};

const handleDrop = (event) => {
    event.preventDefault();
    const files = Array.from(event.dataTransfer.files || []).filter(f => f.type.startsWith('image/'));
    if (!files.length) return;

    const availableSlots = props.maxFiles - (props.existingImages.length + props.modelValue.length);
    const selectedFiles = files.slice(0, availableSlots);

    const newFilesList = [...props.modelValue, ...selectedFiles];
    emit('update:modelValue', newFilesList);

    selectedFiles.forEach((file) => {
        const reader = new FileReader();
        reader.onload = (e) => {
            previews.value.push({
                file,
                url: e.target.result,
                isCropped: false
            });
        };
        reader.readAsDataURL(file);
    });
};

const removeNewFile = (index) => {
    const updatedFiles = [...props.modelValue];
    updatedFiles.splice(index, 1);
    previews.value.splice(index, 1);
    emit('update:modelValue', updatedFiles);
};

const triggerFileInput = () => {
    if (fileInputRef.value) fileInputRef.value.click();
};

// ============================================================================
// CROPPER LOGIC UNTUK SETIAP FOTO GALERI (1, 2, 3, 4, DSN)
// ============================================================================
const openCropperForIndex = (index) => {
    activeCroppingIndex.value = index;
    croppingRawUrl.value = previews.value[index].url;
    isCropperModalOpen.value = true;
    
    nextTick(() => {
        initGalleryCropper();
    });
};

const initGalleryCropper = () => {
    if (cropperInstance.value) {
        cropperInstance.value.destroy();
    }
    
    cropperInstance.value = new Cropper(cropperImageRef.value, {
        viewMode: 1,
        dragMode: 'move',
        aspectRatio: 1,
        autoCropArea: 0.9,
        restore: false,
        guides: true,
        center: true,
        highlight: false,
        cropBoxMovable: true,
        cropBoxResizable: true,
        toggleDragModeOnDblclick: false,
    });
    activeRatio.value = '1:1';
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

const applyGalleryCrop = () => {
    if (!cropperInstance.value || activeCroppingIndex.value === null) return;

    const canvas = cropperInstance.value.getCroppedCanvas({
        maxWidth: 1200,
        maxHeight: 1200,
        fillColor: '#ffffff',
    });

    canvas.toBlob((blob) => {
        const croppedFile = new File([blob], `cropped-gallery-${activeCroppingIndex.value + 1}.webp`, { type: 'image/webp', lastModified: Date.now() });

        const updatedFiles = [...props.modelValue];
        updatedFiles[activeCroppingIndex.value] = croppedFile;
        emit('update:modelValue', updatedFiles);

        previews.value[activeCroppingIndex.value].file = croppedFile;
        previews.value[activeCroppingIndex.value].url = canvas.toDataURL('image/webp', 0.9);
        previews.value[activeCroppingIndex.value].isCropped = true;

        closeGalleryCropperModal();
    }, 'image/webp', 0.9);
};

const closeGalleryCropperModal = () => {
    isCropperModalOpen.value = false;
    activeCroppingIndex.value = null;
    croppingRawUrl.value = null;
    if (cropperInstance.value) {
        cropperInstance.value.destroy();
        cropperInstance.value = null;
    }
};

onUnmounted(() => {
    if (cropperInstance.value) cropperInstance.value.destroy();
});
</script>

<template>
    <div class="space-y-3">
        <label v-if="label" class="block text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider">
            {{ label }} <span class="text-xs text-gray-400 font-normal lowercase italic">(Maks. {{ maxFiles }} Foto, Klik Crop pada Foto Mana Pun)</span>
        </label>

        <!-- EXISTING IMAGES GALLERY (UNTUK EDIT MODE) -->
        <div v-if="existingImages && existingImages.length > 0" class="space-y-2">
            <h5 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">Foto Terdaftar di Database</h5>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                <div 
                    v-for="img in existingImages" 
                    :key="img.id" 
                    class="relative group rounded-xl border overflow-hidden bg-white dark:bg-gray-800 shadow-xs transition-all"
                    :class="img.is_primary ? 'border-amber-400 ring-2 ring-amber-400/30' : 'border-slate-200 dark:border-slate-700'"
                >
                    <div class="w-full h-28 md:h-32 p-1.5 flex items-center justify-center bg-slate-50 dark:bg-slate-900/60 overflow-hidden">
                        <img :src="img.image_url" :alt="'Galeri Foto ' + img.id" class="w-full h-full object-contain transition-transform group-hover:scale-105" />
                    </div>

                    <!-- BADGE PRIMARY FOTO UTAMA -->
                    <div v-if="img.is_primary" class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500 text-white shadow-xs flex items-center gap-1">
                        <Star :size="11" class="fill-current" /> Utama
                    </div>

                    <!-- ACTION BUTTONS OVERLAY -->
                    <div class="absolute inset-0 bg-slate-900/70 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-1.5 p-2 backdrop-blur-xs">
                        <button 
                            type="button" 
                            @click="openLightboxForImage(existingImages, existingImages.indexOf(img))"
                            class="p-1.5 rounded-md bg-slate-800 text-white hover:bg-slate-700 transition-colors shadow-xs"
                            title="Perbesar Gambar"
                        >
                            <Eye :size="14" />
                        </button>
                        <button 
                            type="button" 
                            v-if="!img.is_primary" 
                            @click="$emit('set-primary-existing', img.id)"
                            class="p-1.5 rounded-md bg-amber-500 text-white hover:bg-amber-600 transition-colors shadow-xs"
                            title="Jadikan Foto Utama"
                        >
                            <Star :size="14" />
                        </button>
                        <button 
                            type="button" 
                            @click="$emit('delete-existing', img.id)"
                            class="p-1.5 rounded-md bg-rose-600 text-white hover:bg-rose-700 transition-colors shadow-xs"
                            title="Hapus Foto Ini"
                        >
                            <X :size="14" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- NEWLY UPLOADED PREVIEWS DENGAN TOMBOL CROP INDIVIDUAL -->
        <div v-if="previews.length > 0" class="space-y-2">
            <h5 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider">
                Foto Baru Siap Diunggah (Klik Tombol Crop untuk Potong Foto)
            </h5>
            <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                <div 
                    v-for="(item, idx) in previews" 
                    :key="idx" 
                    class="relative group rounded-xl border border-sky-300 dark:border-sky-800 overflow-hidden bg-white dark:bg-gray-800 shadow-xs"
                >
                    <div class="w-full h-28 md:h-32 p-1.5 flex items-center justify-center bg-sky-50/50 dark:bg-sky-950/20 overflow-hidden">
                        <img :src="item.url" class="w-full h-full object-contain" />
                    </div>

                    <div v-if="idx === 0 && (!existingImages || existingImages.length === 0)" class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded text-[10px] font-bold bg-amber-500 text-white shadow-xs flex items-center gap-1">
                        <Star :size="11" class="fill-current" /> Utama
                    </div>
                    <div v-else class="absolute top-1.5 left-1.5 px-2 py-0.5 rounded text-[10px] font-bold bg-sky-600 text-white shadow-xs">
                        Foto #{{ idx + 1 }}
                    </div>

                    <div v-if="item.isCropped" class="absolute bottom-1.5 left-1.5 px-1.5 py-0.5 rounded text-[9px] font-mono font-bold bg-emerald-600 text-white shadow-xs flex items-center gap-0.5">
                        <CheckCircle2 :size="10" /> Cropped
                    </div>

                    <!-- OVERLAY ACTIONS FOR INDIVIDUAL PHOTO CROP -->
                    <div class="absolute inset-0 bg-slate-900/60 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-1.5 p-2 backdrop-blur-xs">
                        <button 
                            type="button" 
                            @click="openLightboxForImage(previews.map(p => p.url), idx)"
                            class="p-1.5 rounded-md bg-slate-800 text-white hover:bg-slate-700 transition-colors shadow-xs"
                            title="Perbesar Gambar"
                        >
                            <Eye :size="14" />
                        </button>
                        <button 
                            type="button" 
                            @click="openCropperForIndex(idx)"
                            class="p-1.5 rounded-md bg-sky-500 text-white hover:bg-sky-600 transition-colors shadow-xs flex items-center gap-1 text-[10px] font-bold"
                            title="Potong/Crop Foto Ini"
                        >
                            <Crop :size="14" /> Crop
                        </button>
                        <button 
                            type="button" 
                            @click="removeNewFile(idx)"
                            class="p-2 rounded-md bg-rose-600 text-white hover:bg-rose-700 transition-colors shadow-xs"
                            title="Batal Unggah Foto Ini"
                        >
                            <X :size="14" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- DRAG AND DROP ZONE -->
        <div 
            v-if="(existingImages.length + modelValue.length) < maxFiles"
            @click="triggerFileInput"
            @dragover.prevent
            @drop="handleDrop"
            class="border-2 border-dashed border-slate-300 dark:border-slate-700 hover:border-sky-500 dark:hover:border-sky-400 rounded-xl p-6 text-center cursor-pointer transition-all bg-slate-50/60 dark:bg-slate-900/40 hover:bg-sky-50/40 dark:hover:bg-sky-950/20 flex flex-col items-center justify-center gap-2 group shadow-xs"
        >
            <div class="w-12 h-12 rounded-full bg-sky-100 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 flex items-center justify-center group-hover:scale-110 transition-transform">
                <UploadCloud :size="24" />
            </div>
            <div class="text-xs font-bold text-slate-800 dark:text-slate-200">
                Klik atau Drag & Drop foto galeri ke sini
            </div>
            <p class="text-[11px] text-slate-400 dark:text-slate-500">
                Mendukung PNG, JPG, JPEG, WEBP. Maksimal file 10MB/foto. Setiap foto dapat di-crop secara presisi!
            </p>
            <input 
                ref="fileInputRef" 
                type="file" 
                multiple 
                accept="image/png,image/jpeg,image/jpg,image/webp" 
                class="hidden" 
                @change="handleFileSelect"
            />
        </div>

        <div v-if="errorMessage" class="flex items-center gap-1.5 text-xs text-rose-600 dark:text-rose-400 font-medium">
            <AlertCircle :size="14" /> {{ errorMessage }}
        </div>

        <!-- CROPPER MODAL FOR GALLERY PHOTO (IMAGE 1, 2, 3, 4, DSN) -->
        <Modal :show="isCropperModalOpen" :header="`Potong Foto Galeri #${(activeCroppingIndex || 0) + 1}`" maxWidth="4xl" @close="closeGalleryCropperModal" :style="{ zIndex: 99999 }">
            <div class="p-2 space-y-4">
                
                <!-- TOOLBAR CONTROL BAR -->
                <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-100 dark:bg-slate-900 p-2.5 rounded-xl border border-slate-200 dark:border-slate-800">
                    
                    <!-- Aspect Ratio Presets -->
                    <div class="flex items-center gap-1 bg-white dark:bg-slate-800 p-1 rounded-lg border border-slate-200 dark:border-slate-700 shadow-xs">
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
                    <div class="flex items-center gap-1 bg-white dark:bg-slate-800 p-1 rounded-lg border border-slate-200 dark:border-slate-700 shadow-xs">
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
                <div class="relative w-full h-[55dvh] bg-slate-950 rounded-xl overflow-hidden shadow-inner flex items-center justify-center border border-slate-800">
                    <img ref="cropperImageRef" :src="croppingRawUrl" class="max-w-full max-h-full block mx-auto object-contain" alt="Gambar Crop Galeri" />
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="closeGalleryCropperModal" />
                    <PrimaryButton :icon="Crop" label="Potong & Simpan Foto" @click="applyGalleryCrop" />
                </div>
            </template>
        </Modal>

        <!-- LIGHTBOX POPUP PREVIEW -->
        <ImageLightboxModal 
            :show="isLightboxOpen" 
            :images="lightboxImages" 
            :initialIndex="lightboxIndex" 
            title="Preview Galeri Gambar Produk" 
            @close="isLightboxOpen = false" 
        />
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
