<script setup>
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import FileInput from '@/Components/Form/FileInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import Badge from '@/Components/Badge.vue';

import { 
    MessageSquareQuote, 
    Star, 
    Settings, 
    HelpCircle, 
    Image as ImageIcon,
    X,
    Clock,
    History
} from 'lucide-vue-next';

const props = defineProps({
    review: Object,
    products: Array,
    clients: Array,
});

const form = useForm({
    _method: 'PUT',
    product_id: props.review.product_id,
    client_id: props.review.client_id || '',
    reviewer_name: props.review.reviewer_name,
    rating: props.review.rating,
    comment: props.review.comment || '',
    image: null,
    delete_image: false,
    is_visible: Boolean(props.review.is_visible),
});

const imagePreview = ref(props.review.image_path || null);
const isNewImageSelected = ref(false);

const onImageSelect = (file) => {
    if (file) {
        form.image = file;
        form.delete_image = false;
        isNewImageSelected.value = true;
        const reader = new FileReader();
        reader.onload = (e) => {
            imagePreview.value = e.target.result;
        };
        reader.readAsDataURL(file);
    } else {
        removeImage();
    }
};

const removeImage = () => {
    form.image = null;
    imagePreview.value = null;
    isNewImageSelected.value = false;
    form.delete_image = true;
};

const submit = () => {
    form.post(route('admin.product-reviews.update', props.review.id), {
        forceFormData: true,
    });
};

const ratingOptions = [
    { label: '⭐⭐⭐⭐⭐ (5 Bintang - Sangat Puas)', value: 5 },
    { label: '⭐⭐⭐⭐ (4 Bintang - Puas)', value: 4 },
    { label: '⭐⭐⭐ (3 Bintang - Cukup)', value: 3 },
    { label: '⭐⭐ (2 Bintang - Kurang)', value: 2 },
    { label: '⭐ (1 Bintang - Sangat Kecewa)', value: 1 }
];

const productOptions = computed(() => (props.products || []).map(p => ({
    label: p.product_name,
    value: p.product_id
})));

const clientOptions = computed(() => [
    { label: '-- Tanpa Akun (Tamu / Pengulas Umum) --', value: '' },
    ...(props.clients || []).map(c => ({
        label: c.client_name,
        value: c.client_id
    }))
]);

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};
</script>

<template>
    <Head title="Edit Ulasan Produk" />

    <AuthenticatedLayout>
        <PageHeader
            title="Edit Ulasan Produk"
            subtitle="Perbarui detail penilaian pelanggan, moderasi teks ulasan, atau sesuaikan foto produk."
        >
            <BackButton :href="route('admin.product-reviews.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-20">
                <!-- 2-COLUMN SPLIT LAYOUT (RULE 80 DESIGN.MD) -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                    
                    <!-- KOLOM UTAMA (LEFT: 2/3 DISPLAY) -->
                    <div class="lg:col-span-2 space-y-6">
                        <CardWrapper>
                            <CardSection title="Informasi & Penilaian Ulasan" :icon="MessageSquareQuote">
                                <div class="space-y-6">
                                    
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                        <!-- Pilih Produk -->
                                        <div>
                                            <SelectInput 
                                                v-model="form.product_id" 
                                                label="Pilih Produk Master"
                                                placeholder="Pilih produk yang diulas..."
                                                :options="productOptions" 
                                                :errorMessage="form.errors.product_id"
                                                required
                                            />
                                        </div>

                                        <!-- Klien Terdaftar -->
                                        <div>
                                            <SelectInput 
                                                v-model="form.client_id" 
                                                label="Klien Terdaftar (Opsional)"
                                                placeholder="Pilih klien terdaftar..."
                                                :options="clientOptions" 
                                                :errorMessage="form.errors.client_id"
                                            />
                                        </div>

                                        <!-- Nama Pengulas -->
                                        <div>
                                            <TextInput 
                                                v-model="form.reviewer_name" 
                                                label="Nama Pengulas"
                                                placeholder="Contoh: Budi Santoso"
                                                :errorMessage="form.errors.reviewer_name"
                                                required
                                            />
                                        </div>

                                        <!-- Skor Rating Bintang -->
                                        <div>
                                            <SelectInput 
                                                v-model="form.rating" 
                                                label="Penilaian Rating"
                                                :options="ratingOptions" 
                                                :errorMessage="form.errors.rating"
                                                :filter="false"
                                                required
                                            />
                                        </div>
                                    </div>

                                    <!-- Isi Komentar Ulasan -->
                                    <div>
                                        <TextareaInput 
                                            v-model="form.comment"
                                            label="Isi Ulasan & Pengalaman Pelanggan"
                                            :rows="4"
                                            placeholder="Tuliskan testimoni, keunggulan produk, atau umpan balik pelanggan di sini..."
                                            :errorMessage="form.errors.comment"
                                        />
                                    </div>

                                    <!-- Foto Lampiran Ulasan -->
                                    <div class="space-y-3 pt-4 border-t border-gray-200/90 dark:border-gray-800">
                                         <div class="flex items-center justify-between">
                                             <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                                                 Foto Lampiran Produk
                                             </label>
                                             <span class="text-xs text-gray-400">Maks. 5MB (JPG, PNG, WEBP)</span>
                                         </div>

                                         <div class="flex flex-col sm:flex-row items-start gap-4">
                                             <!-- Pratinjau Thumbnail -->
                                             <div 
                                                 v-if="imagePreview" 
                                                 class="relative w-28 h-28 rounded-md border border-gray-200 dark:border-gray-700 overflow-hidden shrink-0 group shadow-sm"
                                             >
                                                 <img :src="imagePreview" alt="Pratinjau" class="w-full h-full object-cover" />
                                                 <div class="absolute inset-0 bg-slate-900/60 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                                     <button 
                                                         type="button" 
                                                         @click="removeImage" 
                                                         class="p-1.5 bg-red-600 hover:bg-red-700 text-white rounded-full transition-colors"
                                                         title="Hapus foto"
                                                     >
                                                         <X :size="14" />
                                                     </button>
                                                 </div>
                                             </div>
                                             
                                             <!-- File Input Component -->
                                             <div class="flex-1 w-full">
                                                 <FileInput 
                                                     v-model="form.image"
                                                     accept="image/jpeg,image/png,image/webp"
                                                     :errorMessage="form.errors.image"
                                                     chooseLabel="Ganti Foto Ulasan"
                                                     placeholder="Pilih file gambar baru jika ingin mengganti..."
                                                     @update:modelValue="onImageSelect"
                                                 />
                                                 <p v-if="review.image_path && !isNewImageSelected" class="text-[11px] text-gray-400 mt-1">
                                                     *Foto saat ini tersimpan di server. Pilih berkas baru hanya jika ingin menggantinya.
                                                 </p>
                                             </div>
                                         </div>
                                     </div>

                                 </div>
                            </CardSection>
                        </CardWrapper>
                    </div>

                    <!-- KOLOM SIDEBAR (RIGHT: 1/3 DISPLAY) -->
                    <div class="lg:col-span-1 space-y-6">
                        
                        <!-- CARD STATUS VISIBILITAS -->
                        <CardWrapper>
                            <CardSection title="Pengaturan Publikasi" :icon="Settings">
                                <div class="p-4 bg-slate-50/80 dark:bg-slate-900/50 rounded-md border border-slate-200 dark:border-slate-800 space-y-4">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-gray-500 uppercase tracking-wider">Status Visibilitas</span>
                                        <Badge v-if="form.is_visible" variant="success">Ditampilkan</Badge>
                                        <Badge v-else variant="warning">Disembunyikan</Badge>
                                    </div>

                                    <div class="pt-1">
                                        <CheckboxInput 
                                            v-model="form.is_visible" 
                                            label="Publikasikan di Katalog Produk" 
                                        />
                                    </div>

                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                                        Ulasan yang dipublikasikan akan tampil pada etalase katalog publik dan skor bintangnya otomatis dihitung ke rata-rata produk.
                                    </p>
                                </div>
                            </CardSection>
                        </CardWrapper>

                        <!-- RIWAYAT DOKUMEN (METADATA CARD) -->
                        <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs space-y-2.5">
                            <div class="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-gray-500">
                                <History :size="14" />
                                <span>Informasi Catatan</span>
                            </div>
                            <div class="text-xs space-y-1.5 text-gray-600 dark:text-gray-400">
                                <div class="flex justify-between py-1 border-b border-gray-200/90 dark:border-gray-800">
                                    <span>Dibuat pada:</span>
                                    <span class="font-mono font-medium text-gray-800 dark:text-gray-200">{{ formatDate(review.created_at) }}</span>
                                </div>
                                <div class="flex justify-between py-1">
                                    <span>Terakhir diperbarui:</span>
                                    <span class="font-mono font-medium text-gray-800 dark:text-gray-200">{{ formatDate(review.updated_at) }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- PANDUAN MODERASI ULASAN (HELP CARD) -->
                        <div class="p-5 bg-sky-50/80 dark:bg-sky-950/30 rounded-md border border-sky-200/70 dark:border-sky-900/40 space-y-3">
                            <div class="flex items-center gap-2 text-sky-800 dark:text-sky-300">
                                <HelpCircle :size="18" class="shrink-0 text-sky-600 dark:text-sky-400" />
                                <h4 class="text-xs font-bold uppercase tracking-wider">Panduan Moderasi ERP</h4>
                            </div>
                            <ul class="text-[11px] text-sky-900/80 dark:text-sky-200/80 space-y-2.5 leading-relaxed list-disc pl-4">
                                <li>
                                    <strong>Perubahan Rating:</strong> Menyimpan perubahan skor bintang akan langsung memicu penghitungan ulang rata-rata rating master produk.
                                </li>
                                <li>
                                    <strong>Audit Log Terintegrasi:</strong> Riwayat perubahan ulasan ini tercatat secara aman untuk kebutuhan audit internal.
                                </li>
                            </ul>
                        </div>

                    </div>

                </div>

                <!-- FLOATING FORM ACTIONS (RULE 80 DESIGN.MD) -->
                <FloatingFormActions 
                    :isProcessing="form.processing"
                    saveLabel="Simpan Perubahan Ulasan"
                    :cancelHref="route('admin.product-reviews.index')"
                />
            </form>
    </AuthenticatedLayout>
</template>
