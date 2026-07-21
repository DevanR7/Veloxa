<script setup>
import { ref, shallowRef, watch, nextTick, onUnmounted } from 'vue';
import Cropper from 'cropperjs';
import 'cropperjs/dist/cropper.css';

// Komponen UI Bawaan Anda
import Modal from '@/Components/UI/Modal.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';

// Lucide Icons
import { 
    Image as ImageIcon, UploadCloud, Crop, Square, Monitor, 
    Maximize, RotateCcw, RotateCw, CheckCircle2, Trash2, AlertCircle
} from 'lucide-vue-next';

const props = defineProps({
    label: { type: String, default: null },
    errorMessage: { type: String, default: null },
    required: { type: Boolean, default: false },
    // URL gambar saat ini (misal saat Edit User)
    currentImageUrl: { type: String, default: null }, 
    shape: { type: String, default: 'circle' }, // 'circle' | 'square'
    cropperAspectRatio: { type: Number, default: NaN }, // Rasio awal cropper (NaN = Bebas)
    previewContainerClass: { type: String, default: 'w-28 h-28' }, // Class khusus untuk ukuran kotak preview
    previewObjectFit: { type: String, default: 'cover' }, // object-cover | object-contain
});

const model = defineModel(); // Akan menampung objek File (Blob) hasil crop
const emit = defineEmits(['update:modelValue', 'remove']);

// Referensi DOM & State
const fileInput = ref(null);
const imageRef = ref(null);
const cropperInstance = shallowRef(null);

const isCropping = ref(false);
const rawImageUrl = ref(null);    // URL Base64 dari file mentah yang baru dipilih
const previewUrl = ref(props.currentImageUrl); // Gambar yang ditampilkan di UI Form
const activeRatio = ref('free');  // Menyimpan status rasio aktif

// 1. Trigger Pilih File
const triggerFileSelect = () => {
    fileInput.value.click();
};

// 2. Saat File Dipilih (Buka Modal)
const onFileSelect = (event) => {
    const file = event.target.files[0];
    if (!file) return;

    // Baca file sebagai URL agar bisa dimuat ke dalam Cropper
    const reader = new FileReader();
    reader.onload = (e) => {
        rawImageUrl.value = e.target.result;
        isCropping.value = true; // Munculkan Modal
        
        // Inisialisasi Cropper setelah modal dan gambar selesai di-render
        nextTick(() => {
            initCropper();
        });
    };
    reader.readAsDataURL(file);
    
    // Reset input agar file yang sama bisa dipilih lagi jika dibatalkan
    event.target.value = ''; 
};

// 3. Inisialisasi Cropper.js
const initCropper = () => {
    if (cropperInstance.value) {
        cropperInstance.value.destroy();
    }
    
    cropperInstance.value = new Cropper(imageRef.value, {
        viewMode: 1, // Membatasi crop box agar tidak keluar dari kanvas
        dragMode: 'move', // Menggeser gambar
        aspectRatio: props.cropperAspectRatio,
        autoCropArea: 0.8,
        restore: false,
        guides: true,
        center: true,
        highlight: false,
        cropBoxMovable: true,
        cropBoxResizable: true,
        toggleDragModeOnDblclick: false,
    });
    
    // Sesuaikan active ratio di toolbar berdasarkan prop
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

// 4. Fungsi-fungsi Toolbar Cropper
const setAspectRatio = (ratio, name) => {
    if (!cropperInstance.value) return;
    cropperInstance.value.setAspectRatio(ratio);
    activeRatio.value = name;
};

const rotateImage = (degree) => {
    if (!cropperInstance.value) return;
    cropperInstance.value.rotate(degree);
};

// 5. Eksekusi Crop & Simpan
const applyCrop = () => {
    if (!cropperInstance.value) return;

    // Ambil hasil crop dalam bentuk Canvas
    const canvas = cropperInstance.value.getCroppedCanvas({
        maxWidth: 1024,
        maxHeight: 1024,
        fillColor: '#fff', // Latar putih untuk JPG transparan
    });

    // Konversi Canvas ke File (Blob) agar bisa dikirim via Inertia form
    canvas.toBlob((blob) => {
        const file = new File([blob], 'cropped-image.jpg', { type: 'image/jpeg', lastModified: Date.now() });
        
        // Update Model (Untuk dikirim ke backend)
        model.value = file;
        
        // Update Preview (Untuk dilihat user di form)
        previewUrl.value = canvas.toDataURL('image/jpeg');
        
        closeModal();
    }, 'image/jpeg', 0.9); // Kualitas 90%
};

// 6. Tutup & Bersihkan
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

// Expose methods for programmatic access
defineExpose({
    triggerFileSelect,
    removeImage
});

// Bersihkan memori saat komponen dihancurkan
onUnmounted(() => {
    if (cropperInstance.value) cropperInstance.value.destroy();
});
</script>

<template>
    <div class="flex flex-col gap-2 w-full text-left">
        <label v-if="label" 
            :class="[
                'text-sm font-medium transition-colors duration-200',
                errorMessage ? 'text-red-500 dark:text-red-400' : 'text-gray-700 dark:text-gray-300'
            ]"
        >
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>

        <input type="file" ref="fileInput" @change="onFileSelect" accept="image/jpeg, image/png, image/webp" class="hidden" />

        <div class="flex flex-col items-center justify-center w-full">
            <div class="relative shrink-0 overflow-hidden border-2 border-dashed flex items-center justify-center bg-white dark:bg-gray-900 transition-colors cursor-pointer group"
                :class="[
                    previewContainerClass,
                    errorMessage ? '!border-red-500 dark:!border-red-400' : 'border-gray-300 dark:border-gray-600 hover:border-blue-400 dark:hover:border-blue-500',
                    shape === 'circle' ? 'rounded-full' : 'rounded-md'
                ]"
                @click="triggerFileSelect">
                <template v-if="previewUrl">
                    <img :src="previewUrl" class="w-full h-full transition-opacity duration-200" :class="[`object-${previewObjectFit}`]" alt="Preview" />
                    <!-- Hover overlay -->
                    <div class="absolute inset-0 flex flex-col items-center justify-center bg-black/50 opacity-0 group-hover:opacity-100 transition-opacity duration-200 text-white text-[10px] font-semibold">
                        <UploadCloud :size="18" class="mb-1" />
                        <span>Ubah Foto</span>
                    </div>
                </template>
                <div v-else class="flex flex-col items-center text-gray-400 dark:text-gray-500 group-hover:text-blue-500 transition-colors duration-200">
                    <UploadCloud :size="24" class="mb-1" stroke-width="1.5" />
                    <span class="text-[10px] font-medium text-center px-2">Pilih Foto</span>
                </div>
            </div>

            <div class="flex flex-col items-center gap-1.5 mt-3 text-center">
                <div class="flex items-center gap-2">
                    <button v-if="previewUrl" type="button" @click.stop="removeImage" class="inline-flex items-center gap-1.5 px-2.5 py-1 text-[11px] font-medium text-red-600 bg-red-50 hover:bg-red-100 border border-red-100 rounded-md transition-colors dark:text-red-400 dark:bg-red-900/20 dark:border-red-900/30 dark:hover:bg-red-900/40">
                        <Trash2 :size="12" /> Hapus
                    </button>
                    <div v-if="model" class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400 flex items-center gap-1 bg-emerald-50 border border-emerald-100 dark:bg-emerald-900/20 dark:border-emerald-900/30 px-2 py-1 rounded-md">
                        <CheckCircle2 :size="12" /> Siap diunggah
                    </div>
                </div>
            </div>
        </div>

        <small v-if="errorMessage" class="text-red-500 flex items-center gap-1 mt-0.5">
            <AlertCircle :size="14" class="shrink-0" /> {{ errorMessage }}
        </small>

        <Modal :show="isCropping" header="Sesuaikan Gambar" maxWidth="4xl" @close="closeModal" :style="{ zIndex: 99999 }">
            <div class="p-1">
                <div class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-4 bg-gray-50 dark:bg-gray-900/50 p-2 rounded-lg border border-gray-100 dark:border-gray-800">
                    
                    <div class="flex items-center gap-1 bg-white dark:bg-gray-800 p-1 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm">
                        <button type="button" @click="setAspectRatio(1, '1:1')" class="px-3 py-1.5 text-xs font-bold rounded-md flex items-center gap-1.5 transition-colors" :class="activeRatio === '1:1' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700'">
                            <Square :size="14" /> 1:1
                        </button>
                        <button type="button" @click="setAspectRatio(16/9, '16:9')" class="px-3 py-1.5 text-xs font-bold rounded-md flex items-center gap-1.5 transition-colors" :class="activeRatio === '16:9' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700'">
                            <Monitor :size="14" /> 16:9
                        </button>
                        <button type="button" @click="setAspectRatio(NaN, 'free')" class="px-3 py-1.5 text-xs font-bold rounded-md flex items-center gap-1.5 transition-colors" :class="activeRatio === 'free' ? 'bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400' : 'text-gray-600 hover:bg-gray-100 dark:text-gray-400 dark:hover:bg-gray-700'">
                            <Maximize :size="14" /> Custom
                        </button>
                    </div>

                    <div class="flex items-center gap-1 bg-white dark:bg-gray-800 p-1 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm">
                        <button type="button" @click="rotateImage(-90)" v-tooltip.top="'Putar Kiri'" class="p-1.5 text-gray-600 hover:text-blue-600 hover:bg-blue-50 rounded-md transition-colors dark:text-gray-400 dark:hover:bg-gray-700">
                            <RotateCcw :size="16" />
                        </button>
                        <button type="button" @click="rotateImage(90)" v-tooltip.top="'Putar Kanan'" class="p-1.5 text-gray-600 hover:text-blue-600 hover:bg-blue-50 rounded-md transition-colors dark:text-gray-400 dark:hover:bg-gray-700">
                            <RotateCw :size="16" />
                        </button>
                    </div>
                </div>

                <div class="relative w-full h-[50dvh] md:h-[60dvh] bg-black rounded-lg overflow-hidden shadow-inner flex items-center justify-center">
                    <img ref="imageRef" :src="rawImageUrl" class="max-w-full max-h-full block mx-auto object-contain" alt="Gambar Mentah" />
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="closeModal" />
                    <PrimaryButton :icon="Crop" label="Crop & Terapkan" @click="applyCrop" />
                </div>
            </template>
        </Modal>
    </div>
</template>

<style scoped>
/* Opsional: Modifikasi gaya internal cropper agar warnanya senada dengan brand TDS */
:deep(.cropper-view-box),
:deep(.cropper-face) {
    outline-color: #3b82f6; /* Warna biru ekor Tailwind */
}
:deep(.cropper-point) {
    background-color: #3b82f6;
}
</style>

