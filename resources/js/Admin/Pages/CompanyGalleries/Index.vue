<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';

import { 
    ImagePlus, 
    Trash2, 
    Eye, 
    EyeOff, 
    CheckCircle2, 
    UploadCloud, 
    X, 
    Plus, 
    AlertTriangle, 
    AlertCircle, 
    Maximize2, 
    Layers, 
    Calendar, 
    Hash,
    Info
} from 'lucide-vue-next';

const props = defineProps({
    galleries: Object,
    filters: {
        type: Object,
        default: () => ({ status: 'all', per_page: 12 })
    },
    counts: {
        type: Object,
        default: () => ({ total: 0, active: 0, inactive: 0 })
    }
});

// Status Filter Tabs
const activeStatus = ref(props.filters?.status || 'all');

const statusTabs = computed(() => [
    {
        label: 'Semua Foto',
        value: 'all',
        count: props.counts?.total ?? props.galleries?.total ?? 0,
        icon: Layers
    },
    {
        label: 'Ditampilkan',
        value: 'active',
        count: props.counts?.active ?? 0,
        icon: Eye,
        badgeColor: 'bg-emerald-600 text-white'
    },
    {
        label: 'Disembunyikan',
        value: 'inactive',
        count: props.counts?.inactive ?? 0,
        icon: EyeOff,
        badgeColor: 'bg-gray-600 text-white dark:bg-gray-700'
    }
]);

const handleStatusChange = (val) => {
    activeStatus.value = val;
    router.get(route('admin.company-gallery.index'), {
        ...props.filters,
        status: val,
        page: 1,
    }, { preserveState: true, preserveScroll: true });
};

const handlePerPageChange = (perPage) => {
    router.get(route('admin.company-gallery.index'), {
        ...props.filters,
        status: activeStatus.value,
        per_page: perPage,
        page: 1,
    }, { preserveState: true, preserveScroll: true });
};

// Form Upload State & Toggle
const isUploadPanelOpen = ref(false);
const croppers = ref([{ id: Date.now(), file: null }]);
const uploadError = ref('');

const form = useForm({
    images: [],
});

const toggleUploadPanel = () => {
    isUploadPanelOpen.value = !isUploadPanelOpen.value;
    uploadError.value = '';
};

const addCropper = () => {
    croppers.value.push({ id: Date.now(), file: null });
};

const removeCropper = (index) => {
    croppers.value.splice(index, 1);
    if (croppers.value.length === 0) {
        addCropper();
    }
};

const submitUpload = () => {
    uploadError.value = '';
    form.images = croppers.value.map(c => c.file).filter(f => f !== null);
    
    if (form.images.length === 0) {
        uploadError.value = 'Silakan pilih dan potong minimal 1 gambar sebelum mengunggah.';
        return;
    }

    form.post(route('admin.company-gallery.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            croppers.value = [{ id: Date.now(), file: null }];
            uploadError.value = '';
            isUploadPanelOpen.value = false;
        }
    });
};

// Toggle Status Modal State (Rule 7: Semantic Confirmation)
const showToggleModal = ref(false);
const galleryToToggle = ref(null);
const isToggling = ref(false);

const requestToggleStatus = (gallery) => {
    galleryToToggle.value = gallery;
    showToggleModal.value = true;
};

const executeToggleStatus = () => {
    if (!galleryToToggle.value) return;
    isToggling.value = true;
    router.patch(route('admin.company-gallery.toggle-status', galleryToToggle.value.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            showToggleModal.value = false;
            galleryToToggle.value = null;
        },
        onFinish: () => {
            isToggling.value = false;
        }
    });
};

// Delete Modal State (Rule 7: Red Danger Dialog)
const showDeleteModal = ref(false);
const galleryToDelete = ref(null);
const isDeleting = ref(false);

const requestDelete = (gallery) => {
    galleryToDelete.value = gallery;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!galleryToDelete.value) return;
    isDeleting.value = true;
    router.delete(route('admin.company-gallery.destroy', galleryToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false;
            galleryToDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        }
    });
};

// Lightbox Preview Modal State
const showLightboxModal = ref(false);
const previewGallery = ref(null);

const openLightbox = (gallery) => {
    previewGallery.value = gallery;
    showLightboxModal.value = true;
};

const closeLightbox = () => {
    showLightboxModal.value = false;
    previewGallery.value = null;
};
</script>

<template>
    <Head title="Galeri Perusahaan" />

    <AuthenticatedLayout>
        <!-- PageHeader tanpa tombol Buka Panduan sesuai preferensi user -->
        <PageHeader 
            title="Galeri Perusahaan" 
            subtitle="Manajemen aset visual, dokumentasi kegiatan operasional, dan portofolio publik perusahaan."
        >
            <div class="flex items-center gap-2.5">
                <div class="hidden sm:flex px-3 py-1.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-md text-xs font-bold text-gray-700 dark:text-gray-300 shadow-xs items-center gap-2">
                    <ImagePlus :size="15" class="text-skybrand-500" />
                    <span>{{ counts?.total ?? galleries.total }} Gambar Tersimpan</span>
                </div>
                
                <PrimaryButton 
                    v-if="!isUploadPanelOpen"
                    @click="toggleUploadPanel"
                    :icon="Plus"
                    label="Unggah Foto Baru"
                />
                <SecondaryButton 
                    v-else
                    @click="toggleUploadPanel"
                    :icon="X"
                    label="Tutup Form Unggah"
                />
            </div>
        </PageHeader>

        <!-- FORM UNGGAH FOTO BARU (Toggleable Panel) -->
        <Transition
            enter-active-class="transition duration-200 ease-out"
            enter-from-class="transform -translate-y-2 opacity-0"
            enter-to-class="transform translate-y-0 opacity-100"
            leave-active-class="transition duration-150 ease-in"
            leave-from-class="transform translate-y-0 opacity-100"
            leave-to-class="transform -translate-y-2 opacity-0"
        >
            <CardWrapper v-if="isUploadPanelOpen" class="mb-6 border-skybrand-200 dark:border-skybrand-900/50 shadow-sm">
                <CardSection title="Unggah Foto ke Galeri" :icon="UploadCloud">
                    <template #title>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-gray-150 dark:border-gray-800">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-md bg-skybrand-50 dark:bg-skybrand-950/40 text-skybrand-600 dark:text-skybrand-400 flex items-center justify-center">
                                    <UploadCloud :size="18" />
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-gray-900 dark:text-white">Form Unggah Foto Galeri</h3>
                                    <p class="text-xs text-gray-500">Pilih dan sesuaikan foto kegiatan atau fasilitas perusahaan</p>
                                </div>
                            </div>
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 bg-slate-100 dark:bg-gray-800 rounded text-[11px] text-gray-600 dark:text-gray-300 font-medium">
                                <Info :size="13" class="text-skybrand-500 shrink-0" />
                                <span>Maks. 5MB • JPG, PNG, WebP • Auto-resize 1200px</span>
                            </div>
                        </div>
                    </template>

                    <form @submit.prevent="submitUpload" class="space-y-4 pt-2">
                        <div v-if="uploadError" class="p-3 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/50 rounded-md text-xs text-red-700 dark:text-red-300 flex items-center gap-2">
                            <AlertCircle :size="16" class="shrink-0" />
                            <span>{{ uploadError }}</span>
                        </div>
                        
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            <div 
                                v-for="(cropper, idx) in croppers" 
                                :key="cropper.id" 
                                class="p-4 border border-dashed border-gray-300 dark:border-gray-700 rounded-md relative bg-gray-50/70 dark:bg-gray-800/40 hover:bg-gray-100/70 dark:hover:bg-gray-800/70 transition-colors"
                            >
                                <ImageCropperInput 
                                    v-model="cropper.file" 
                                    :label="'Foto Slot #' + (idx + 1)" 
                                    shape="square" 
                                />
                                
                                <button 
                                    v-if="croppers.length > 1" 
                                    type="button" 
                                    @click="removeCropper(idx)" 
                                    class="absolute top-3 right-3 text-red-500 hover:text-red-700 bg-white dark:bg-gray-900 rounded-full p-1.5 shadow-xs border border-gray-200 dark:border-gray-700 transition-colors" 
                                    title="Hapus Slot Ini"
                                >
                                    <X :size="14" />
                                </button>
                            </div>
                        </div>

                        <div class="flex flex-col-reverse sm:flex-row items-center gap-3 justify-between pt-4 border-t border-gray-150 dark:border-gray-800">
                            <SecondaryButton 
                                type="button" 
                                @click="addCropper" 
                                :icon="Plus" 
                                label="Tambah Slot Foto Lain" 
                                class="w-full sm:w-auto justify-center"
                            />
                            
                            <div class="flex items-center gap-2 w-full sm:w-auto justify-end">
                                <SecondaryButton 
                                    type="button" 
                                    @click="toggleUploadPanel" 
                                    label="Batal" 
                                    class="w-full sm:w-auto justify-center"
                                />
                                <PrimaryButton 
                                    type="submit" 
                                    :icon="CheckCircle2" 
                                    label="Mulai Unggah Foto" 
                                    :isLoading="form.processing" 
                                    class="w-full sm:w-auto justify-center"
                                />
                            </div>
                        </div>
                    </form>
                </CardSection>
            </CardWrapper>
        </Transition>

        <!-- TOOLBAR FILTER & STATUS (Rule 4 & 5 design.md) -->
        <CardWrapper class="mb-6">
            <div class="p-4 space-y-3">
                <!-- Baris 1: TabSwitcher Status -->
                <div class="w-full">
                    <TabSwitcher 
                        :modelValue="activeStatus" 
                        :options="statusTabs" 
                        @update:modelValue="handleStatusChange" 
                    />
                </div>

                <!-- Divider pemisah tipis -->
                <div class="border-t border-gray-150 dark:border-gray-800 pt-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-gray-500 dark:text-gray-400">
                    <div class="flex items-center gap-2">
                        <span>Menampilkan <strong>{{ galleries.data?.length || 0 }}</strong> dari <strong>{{ galleries.total }}</strong> foto galeri</span>
                        <span v-if="activeStatus !== 'all'" class="px-2 py-0.5 rounded bg-gray-100 dark:bg-gray-800 text-[11px] font-medium text-gray-700 dark:text-gray-300">
                            Status: {{ activeStatus === 'active' ? 'Ditampilkan' : 'Disembunyikan' }}
                        </span>
                    </div>

                    <!-- Pilihan baris per halaman -->
                    <div class="flex items-center gap-2 self-end sm:self-auto">
                        <span class="text-gray-500">Per halaman:</span>
                        <div class="inline-flex rounded-md shadow-2xs border border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-800 p-0.5">
                            <button
                                v-for="size in [12, 24, 48]"
                                :key="size"
                                type="button"
                                @click="handlePerPageChange(size)"
                                class="px-2.5 py-1 text-xs font-semibold rounded transition-colors"
                                :class="(filters?.per_page === size || (!filters?.per_page && size === 12)) ? 'bg-white dark:bg-gray-700 text-gray-900 dark:text-white shadow-xs font-bold' : 'text-gray-600 dark:text-gray-400 hover:text-gray-900'"
                            >
                                {{ size }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </CardWrapper>

        <!-- GALLERY GRID (Modern Classic ERP Grid) -->
        <div v-if="galleries.data && galleries.data.length > 0" class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4 mb-8">
            <div 
                v-for="gallery in galleries.data" 
                :key="gallery.id" 
                class="group relative bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-md overflow-hidden shadow-xs hover:shadow-md transition-all duration-200 flex flex-col"
            >
                <!-- Badge Status di Pojok Kiri Atas -->
                <div class="absolute top-2.5 left-2.5 z-10">
                    <span 
                        v-if="gallery.is_active" 
                        class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-emerald-500/90 backdrop-blur-xs text-white rounded shadow-xs flex items-center gap-1"
                    >
                        <Eye :size="11"/> Ditampilkan
                    </span>
                    <span 
                        v-else 
                        class="px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider bg-gray-600/90 backdrop-blur-xs text-white rounded shadow-xs flex items-center gap-1"
                    >
                        <EyeOff :size="11"/> Disembunyikan
                    </span>
                </div>

                <!-- Bagian Gambar Foto -->
                <div class="aspect-[4/3] w-full bg-gray-100 dark:bg-gray-800 relative overflow-hidden cursor-pointer" @click="openLightbox(gallery)">
                    <img 
                        :src="'/storage/' + gallery.image_path" 
                        :alt="'Galeri #' + gallery.id" 
                        class="w-full h-full object-cover transition-transform duration-300 group-hover:scale-105" 
                        loading="lazy" 
                    />
                    
                    <!-- Desktop Hover Overlay -->
                    <div class="hidden md:flex absolute inset-0 bg-slate-900/60 opacity-0 group-hover:opacity-100 transition-opacity duration-200 items-center justify-center gap-2.5">
                        <button 
                            type="button"
                            @click.stop="openLightbox(gallery)" 
                            class="w-8 h-8 rounded-full flex items-center justify-center bg-white/20 text-white hover:bg-white hover:text-gray-900 transition-colors backdrop-blur-xs" 
                            title="Pratinjau Foto Penuh"
                        >
                            <Maximize2 :size="15" />
                        </button>
                        <button 
                            type="button"
                            @click.stop="requestToggleStatus(gallery)" 
                            class="w-8 h-8 rounded-full flex items-center justify-center bg-white/20 text-white hover:bg-white hover:text-gray-900 transition-colors backdrop-blur-xs" 
                            :title="gallery.is_active ? 'Sembunyikan dari Publik' : 'Tampilkan ke Publik'"
                        >
                            <EyeOff v-if="gallery.is_active" :size="15" />
                            <Eye v-else :size="15" />
                        </button>
                        <button 
                            type="button"
                            @click.stop="requestDelete(gallery)" 
                            class="w-8 h-8 rounded-full flex items-center justify-center bg-red-600/80 text-white hover:bg-red-600 transition-colors backdrop-blur-xs" 
                            title="Hapus Foto Permanen"
                        >
                            <Trash2 :size="15" />
                        </button>
                    </div>
                </div>

                <!-- Touch-friendly Mobile Action Bar & Footer -->
                <div class="p-2.5 border-t border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-2">
                    <div class="flex justify-between items-center text-[11px] text-gray-500 dark:text-gray-400 font-mono">
                        <span class="flex items-center gap-1 font-semibold text-gray-700 dark:text-gray-300">
                            <Hash :size="11" class="text-skybrand-500" /> {{ gallery.id }}
                        </span>
                        <span class="flex items-center gap-1 text-[10px]">
                            <Calendar :size="11" />
                            {{ new Date(gallery.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) }}
                        </span>
                    </div>

                    <!-- Tombol Aksi yang Selalu Dapat Disentuh di Layar Sentuh / Mobile (Rule 2 design.md) -->
                    <div class="flex md:hidden items-center justify-between gap-1 pt-1.5 border-t border-gray-200/60 dark:border-gray-700/60">
                        <button
                            type="button"
                            @click="openLightbox(gallery)"
                            class="flex-1 py-1.5 px-2 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded text-xs font-semibold text-gray-700 dark:text-gray-200 flex items-center justify-center gap-1 hover:bg-gray-100"
                        >
                            <Maximize2 :size="13" /> Zoom
                        </button>
                        <button
                            type="button"
                            @click="requestToggleStatus(gallery)"
                            class="flex-1 py-1.5 px-2 rounded text-xs font-semibold flex items-center justify-center gap-1 border transition-colors"
                            :class="gallery.is_active ? 'bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-400 border-amber-200 dark:border-amber-800/40' : 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-400 border-emerald-200 dark:border-emerald-800/40'"
                        >
                            <EyeOff v-if="gallery.is_active" :size="13" />
                            <Eye v-else :size="13" />
                            <span>{{ gallery.is_active ? 'Hide' : 'Show' }}</span>
                        </button>
                        <button
                            type="button"
                            @click="requestDelete(gallery)"
                            class="py-1.5 px-2.5 bg-red-50 dark:bg-red-950/30 text-red-600 dark:text-red-400 border border-red-200 dark:border-red-800/40 rounded text-xs font-semibold flex items-center justify-center"
                            title="Hapus"
                        >
                            <Trash2 :size="13" />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- EMPTY STATE -->
        <div v-else class="py-16 text-center bg-white dark:bg-gray-900 border border-dashed border-gray-200 dark:border-gray-800 rounded-md mb-8">
            <div class="w-14 h-14 mx-auto mb-3 rounded-full bg-gray-100 dark:bg-gray-800 flex items-center justify-center text-gray-400">
                <ImagePlus :size="28" />
            </div>
            <h4 class="text-sm font-bold text-gray-800 dark:text-gray-200 mb-1">
                {{ activeStatus === 'all' ? 'Belum Ada Foto di Galeri' : (activeStatus === 'active' ? 'Tidak Ada Foto Berstatus Ditampilkan' : 'Tidak Ada Foto yang Disembunyikan') }}
            </h4>
            <p class="text-xs text-gray-500 max-w-sm mx-auto mb-4 leading-relaxed">
                Aset foto galeri digunakan untuk mempercantik profil perusahaan dan katalog publik TDS.
            </p>
            <PrimaryButton 
                @click="isUploadPanelOpen = true" 
                :icon="Plus" 
                label="Mulai Unggah Foto Sekarang" 
            />
        </div>

        <!-- PAGINATOR -->
        <DataTablePaginator 
            :totalRecords="galleries.total" 
            :rows="galleries.per_page" 
            :first="(galleries.current_page - 1) * galleries.per_page" 
            @page="(e) => router.get(route('admin.company-gallery.index', { ...filters, status: activeStatus, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" 
        />

        <!-- MODAL LIGHTBOX FOTO PENUH -->
        <BottomSheet 
            :show="showLightboxModal" 
            header="Pratinjau Foto Galeri" 
            maxWidth="48rem" 
            @close="closeLightbox"
        >
            <div v-if="previewGallery" class="p-4 space-y-4">
                <div class="relative bg-slate-950 rounded-md overflow-hidden flex items-center justify-center max-h-[70vh]">
                    <img 
                        :src="'/storage/' + previewGallery.image_path" 
                        :alt="'Galeri #' + previewGallery.id" 
                        class="max-w-full max-h-[65vh] object-contain" 
                    />
                </div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-2 text-xs text-gray-600 dark:text-gray-400 border-t border-gray-150 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                        <span class="font-mono font-bold text-gray-900 dark:text-white">ID: #{{ previewGallery.id }}</span>
                        <span>•</span>
                        <span>Diupload: {{ new Date(previewGallery.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) }}</span>
                        <span>•</span>
                        <span :class="previewGallery.is_active ? 'text-emerald-600 font-bold' : 'text-gray-500'">
                            {{ previewGallery.is_active ? 'Ditampilkan' : 'Disembunyikan' }}
                        </span>
                    </div>

                    <div class="flex items-center gap-2 self-end sm:self-auto">
                        <SecondaryButton 
                            @click="requestToggleStatus(previewGallery); closeLightbox()" 
                            :icon="previewGallery.is_active ? EyeOff : Eye"
                            :label="previewGallery.is_active ? 'Sembunyikan' : 'Tampilkan'"
                        />
                        <PrimaryButton 
                            label="Tutup" 
                            @click="closeLightbox" 
                        />
                    </div>
                </div>
            </div>
        </BottomSheet>

        <!-- MODAL KONFIRMASI UBAH STATUS (Rule 7: Semantic Confirmation Dialog) -->
        <BottomSheet 
            :show="showToggleModal" 
            :header="galleryToToggle?.is_active ? 'Sembunyikan Gambar' : 'Tampilkan Gambar'" 
            maxWidth="28rem" 
            @close="showToggleModal = false"
        >
            <div class="p-5 space-y-4">
                <div class="flex items-center gap-3" :class="galleryToToggle?.is_active ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400'">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center shrink-0" :class="galleryToToggle?.is_active ? 'bg-amber-100 dark:bg-amber-900/30' : 'bg-emerald-100 dark:bg-emerald-900/30'">
                        <EyeOff v-if="galleryToToggle?.is_active" :size="20" />
                        <Eye v-else :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                            {{ galleryToToggle?.is_active ? 'Sembunyikan dari Publik?' : 'Tampilkan ke Publik?' }}
                        </h4>
                        <p class="text-xs text-gray-500">
                            {{ galleryToToggle?.is_active ? 'Gambar tidak akan terlihat oleh klien atau pengunjung katalog' : 'Gambar akan langsung aktif dan tampil di galeri profil publik' }}
                        </p>
                    </div>
                </div>

                <div class="p-3 bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-md text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Status gambar dengan ID <strong>#{{ galleryToToggle?.id }}</strong> akan diubah. Anda dapat mengubah status ini kembali kapan saja.
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showToggleModal = false" :disabled="isToggling" />
                    <PrimaryButton 
                        :label="galleryToToggle?.is_active ? 'Ya, Sembunyikan' : 'Ya, Tampilkan'" 
                        :icon="galleryToToggle?.is_active ? EyeOff : Eye" 
                        :severity="galleryToToggle?.is_active ? 'warn' : 'success'" 
                        :isLoading="isToggling" 
                        @click="executeToggleStatus" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- MODAL KONFIRMASI HAPUS PERMANEN (Rule 7: Red Danger Dialog) -->
        <BottomSheet 
            :show="showDeleteModal" 
            header="Hapus Foto Permanen" 
            maxWidth="28rem" 
            @close="showDeleteModal = false"
        >
            <div class="p-5 space-y-4">
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Foto Galeri?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini menghapus berkas fisik permanen dari server</p>
                    </div>
                </div>

                <div class="p-3 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/50 rounded-md text-xs text-red-800 dark:text-red-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertTriangle :size="14" class="shrink-0" />
                        Peringatan Berkas Fisik:
                    </p>
                    <p>
                        Foto dengan ID <strong>#{{ galleryToDelete?.id }}</strong> akan dihapus selamanya dari sistem dan penyimpanan publik. Tindakan ini tidak dapat dipulihkan kembali.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" :disabled="isDeleting" />
                    <PrimaryButton 
                        label="Ya, Hapus Permanen" 
                        :icon="Trash2" 
                        severity="danger" 
                        :isLoading="isDeleting" 
                        @click="executeDelete" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

