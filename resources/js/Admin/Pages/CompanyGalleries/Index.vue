<script setup>
import { ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';

import { ImagePlus, Trash2, Eye, EyeOff, CheckCircle2, UploadCloud, X, Plus } from 'lucide-vue-next';

const props = defineProps({
    galleries: Object,
});

const confirm = useConfirm();

const croppers = ref([{ id: Date.now(), file: null }]);

const form = useForm({
    images: [],
});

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
    form.images = croppers.value.map(c => c.file).filter(f => f !== null);
    
    if (form.images.length === 0) return alert("Pilih minimal 1 gambar untuk diunggah.");

    form.post(route('admin.company-gallery.store'), {
        preserveScroll: true,
        onSuccess: () => {
            form.reset();
            croppers.value = [{ id: Date.now(), file: null }];
        }
    });
};

const toggleStatus = (galleryId) => {
    router.patch(route('admin.company-gallery.toggle-status', galleryId), {}, { preserveScroll: true });
};

const deleteImage = (galleryId) => {
    confirm.require({
        message: 'Apakah Anda yakin ingin menghapus gambar ini secara permanen dari server?',
        header: 'Hapus Gambar',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.company-gallery.destroy', galleryId), { preserveScroll: true })
    });
};
</script>

<template>
    <Head title="Galeri Perusahaan" />

    <AuthenticatedLayout>
        <PageHeader title="Galeri Profil Perusahaan" subtitle="Manajemen aset visual, foto kegiatan, dan banner perusahaan.">
            <div class="px-4 py-2 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg text-sm font-bold text-gray-700 dark:text-gray-300 shadow-sm flex items-center gap-2">
                <ImagePlus :size="18" class="text-indigo-500" /> {{ galleries.total }} Gambar Tersimpan
            </div>
        </PageHeader>

        <CardWrapper class="mb-8">
            <CardSection title="Unggah Gambar Baru" :icon="UploadCloud">
                <form @submit.prevent="submitUpload" class="space-y-4">
                    
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        <div v-for="(cropper, idx) in croppers" :key="cropper.id" class="p-4 border border-dashed border-gray-300 dark:border-gray-700 rounded-lg relative bg-gray-50 dark:bg-gray-800/50 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors">
                            <ImageCropperInput v-model="cropper.file" :label="'Gambar ' + (idx + 1)" shape="square" />
                            
                            <button v-if="croppers.length > 1" type="button" @click="removeCropper(idx)" class="absolute top-3 right-3 text-red-500 hover:text-red-700 bg-white dark:bg-gray-900 rounded-full p-1 shadow-sm border border-gray-200 dark:border-gray-800" title="Hapus Input Gambar">
                                <X :size="16" />
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 justify-end pt-4 border-t border-gray-100 dark:border-gray-800">
                        <SecondaryButton type="button" @click="addCropper" :icon="Plus" label="Tambah Input Gambar" />
                        <PrimaryButton type="submit" :icon="CheckCircle2" label="Proses Unggah Gambar" :isLoading="form.processing" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md" />
                    </div>
                </form>
            </CardSection>
        </CardWrapper>

        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 mb-8">
            <div v-for="gallery in galleries.data" :key="gallery.id" class="group relative bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg overflow-hidden shadow-sm hover:shadow-lg transition-all duration-300 flex flex-col">
                
                <div class="absolute top-3 left-3 z-10">
                    <span v-if="gallery.is_active" class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider bg-green-500 text-white rounded shadow-sm flex items-center gap-1">
                        <Eye :size="12"/> Ditampilkan
                    </span>
                    <span v-else class="px-2 py-1 text-[10px] font-bold uppercase tracking-wider bg-gray-500 text-white rounded shadow-sm flex items-center gap-1">
                        <EyeOff :size="12"/> Disembunyikan
                    </span>
                </div>

                <div class="aspect-[4/3] w-full bg-gray-100 dark:bg-gray-800 relative overflow-hidden">
                    <img :src="'/storage/' + gallery.image_path" class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-110" loading="lazy" />
                    
                    <div class="absolute inset-0 bg-black/60 opacity-0 group-hover:opacity-100 transition-opacity duration-300 flex items-center justify-center gap-3">
                        <button @click="toggleStatus(gallery.id)" class="w-10 h-10 rounded-full flex items-center justify-center bg-white/20 text-white hover:bg-white hover:text-gray-900 transition-colors backdrop-blur-sm" :title="gallery.is_active ? 'Sembunyikan' : 'Tampilkan'">
                            <EyeOff v-if="gallery.is_active" :size="18" />
                            <Eye v-else :size="18" />
                        </button>
                        <button @click="deleteImage(gallery.id)" class="w-10 h-10 rounded-full flex items-center justify-center bg-red-500/80 text-white hover:bg-red-600 transition-colors backdrop-blur-sm" title="Hapus Permanen">
                            <Trash2 :size="18" />
                        </button>
                    </div>
                </div>

                <div class="p-3 border-t border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex justify-between items-center text-[10px] text-gray-500 font-mono">
                    <span>ID: #{{ gallery.id }}</span>
                    <span>{{ new Date(gallery.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) }}</span>
                </div>
            </div>
        </div>

        <div v-if="galleries.data.length === 0" class="py-20 text-center text-gray-400 bg-white dark:bg-gray-900 border border-dashed border-gray-300 dark:border-gray-700 rounded-lg mb-8">
            <ImagePlus :size="48" class="mx-auto mb-3 opacity-20" />
            <p class="text-sm">Belum ada gambar yang diunggah ke galeri.</p>
        </div>

        <DataTablePaginator 
            :totalRecords="galleries.total" 
            :rows="galleries.per_page" 
            :first="(galleries.current_page - 1) * galleries.per_page" 
            @page="(e) => router.get(route('admin.company-gallery.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" 
        />

    </AuthenticatedLayout>
</template>
