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
        aspectRatio: NaN, // Default: Bebas
        autoCropArea: 0.8,
        restore: false,
        guides: true,
        center: true,
        highlight: false,
        cropBoxMovable: true,
        cropBoxResizable: true,
        toggleDragModeOnDblclick: false,
    });
    activeRatio.value = 'free';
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
        <label v-if="label" class="text-sm font-medium text-gray-700 dark:text-gray-300">
            {{ label }} <span v-if="required" class="text-red-500">*</span>
        </label>

        <input type="file" ref="fileInput" @change="onFileSelect" accept="image/jpeg, image/png, image/webp" class="hidden" />

        <div class="flex items-start gap-4">
            <div class="w-24 h-24 shrink-0 rounded-lg overflow-hidden border-2 border-dashed flex items-center justify-center bg-gray-50 dark:bg-gray-800/50 transition-colors"
                :class="errorMessage ? 'border-red-300' : 'border-gray-200 dark:border-gray-700'">
                <img v-if="previewUrl" :src="previewUrl" class="w-full h-full object-cover" alt="Preview" />
                <ImageIcon v-else :size="32" class="text-gray-300 dark:text-gray-600" />
            </div>

            <div class="flex flex-col gap-2 justify-center py-1">
                <div class="flex flex-wrap gap-2">
                    <SecondaryButton :icon="UploadCloud" label="Pilih Gambar" @click="triggerFileSelect" />
                    <DangerButton v-if="previewUrl" :icon="Trash2" label="Hapus" outlined @click="removeImage" class="!px-3" />
                </div>
                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                    Format didukung: JPG, PNG. Gambar akan dipotong secara otomatis.
                </p>
                <div v-if="model" class="text-xs font-bold text-green-600 dark:text-green-400 flex items-center gap-1 mt-1">
                    <CheckCircle2 :size="14" /> Siap diunggah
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

