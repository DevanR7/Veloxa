<script setup>
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import MultiImageUploader from '@/Components/Form/MultiImageUploader.vue';
import Badge from '@/Components/Badge.vue';
import { 
    Globe, 
    Star, 
    Image as ImageIcon,
    FileText 
} from 'lucide-vue-next';

const props = defineProps({
    form: { type: Object, required: true },
    existingImages: { type: Array, default: () => [] }
});

const emit = defineEmits(['delete-existing', 'set-primary-existing']);
</script>

<template>
    <div class="space-y-6">
        
        <!-- CARD 1: UNIFIED GALERI FOTO & MULTI-CROP UPLOADER -->
        <CardWrapper>
            <CardSection title="Galeri Foto & Sampul Produk" :icon="ImageIcon">
                <div class="space-y-6">
                    <MultiImageUploader 
                        v-model="form.gallery" 
                        :existingImages="existingImages"
                        label="Unggah Foto Produk & Galeri (Mendukung Multi-Upload & Individual Crop)" 
                        :errorMessage="form.errors.gallery" 
                        @delete-existing="(img) => emit('delete-existing', img)"
                        @set-primary-existing="(img) => emit('set-primary-existing', img)"
                    />
                </div>
            </CardSection>
        </CardWrapper>

        <!-- CARD 2: PENGATURAN ETALASE MARKETPLACE & HERO BANNER -->
        <CardWrapper>
            <CardSection title="Pengaturan Marketplace & Rating" :icon="Globe">
                <div class="space-y-6">
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        
                        <!-- Status Visibilitas Web Marketplace -->
                        <div class="p-3.5 bg-slate-50/80 dark:bg-slate-900/50 rounded-lg border border-slate-200 dark:border-slate-800 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-gray-700 dark:text-gray-300">Marketplace Display</span>
                                <Badge v-if="form.is_published_web" variant="success">Tampil di Web</Badge>
                                <Badge v-else variant="warning">ERP Only</Badge>
                            </div>

                            <label class="flex items-center justify-between p-2.5 rounded-md border transition-all cursor-pointer select-none bg-white dark:bg-gray-900 border-gray-200 dark:border-gray-800">
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" v-model="form.is_published_web" class="w-4 h-4 rounded text-sky-600 focus:ring-sky-500 cursor-pointer" />
                                    <span class="text-xs font-bold text-gray-800 dark:text-gray-200">
                                        Publikasikan di Web
                                    </span>
                                </div>
                            </label>
                            <p class="text-[10px] text-gray-400">
                                Ditampilkan di katalog publik atau portal pemesanan online klien.
                            </p>
                        </div>

                        <!-- Highlight Produk Unggulan -->
                        <div class="p-3.5 bg-slate-50/80 dark:bg-slate-900/50 rounded-lg border border-slate-200 dark:border-slate-800 space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-gray-700 dark:text-gray-300">Produk Unggulan</span>
                                <Badge v-if="form.is_featured" variant="info" class="flex items-center gap-1">
                                    <Star :size="11" class="fill-amber-400 text-amber-400" /> Featured
                                </Badge>
                                <Badge v-else variant="neutral">Reguler</Badge>
                            </div>

                            <label class="flex items-center justify-between p-2.5 rounded-md border transition-all cursor-pointer select-none bg-white dark:bg-gray-900 border-gray-200 dark:border-gray-800">
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" v-model="form.is_featured" class="w-4 h-4 rounded text-amber-500 focus:ring-amber-400 cursor-pointer" />
                                    <span class="text-xs font-bold text-gray-800 dark:text-gray-200">
                                        Hero Banner Utama
                                    </span>
                                </div>
                            </label>
                            <p class="text-[10px] text-gray-400">
                                Muncul pada slider rekomendasi terdepan di homepage.
                            </p>
                        </div>

                        <!-- Rating & Review Counter -->
                        <div class="p-3.5 bg-slate-50/80 dark:bg-slate-900/50 rounded-lg border border-slate-200 dark:border-slate-800 space-y-2">
                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300 flex items-center gap-1">
                                <Star :size="14" class="text-amber-400 fill-current" /> Rating & Ulasan Awal
                            </span>
                            <div class="grid grid-cols-2 gap-2 pt-0.5">
                                <div>
                                    <label class="text-[10px] font-medium text-gray-500">Skor (0-5)</label>
                                    <input 
                                        type="number" 
                                        step="0.1" 
                                        min="0" 
                                        max="5" 
                                        v-model="form.rating_avg" 
                                        class="w-full px-2 py-1.5 border border-gray-250 dark:border-gray-800 rounded dark:bg-gray-900 font-mono text-xs font-bold" 
                                    />
                                </div>
                                <div>
                                    <label class="text-[10px] font-medium text-gray-500">Total Ulasan</label>
                                    <input 
                                        type="number" 
                                        min="0" 
                                        v-model="form.rating_count" 
                                        class="w-full px-2 py-1.5 border border-gray-250 dark:border-gray-800 rounded dark:bg-gray-900 font-mono text-xs font-bold" 
                                    />
                                </div>
                            </div>
                            <p class="text-[10px] text-gray-400">
                                Nilai ini otomatis disinkronkan oleh modul Product Review.
                            </p>
                        </div>

                    </div>

                </div>
            </CardSection>
        </CardWrapper>

        <!-- CARD 3: DESKRIPSI & SPESIFIKASI TAMBAHAN -->
        <CardWrapper>
            <CardSection title="Deskripsi & Catatan Teknis" :icon="FileText">
                <div>
                    <TextareaInput 
                        label="Deskripsi Lengkap & Spesifikasi Barang" 
                        v-model="form.description" 
                        :rows="4" 
                        placeholder="Tuliskan spesifikasi detail, material, dimensi fungsional, atau panduan penggunaan produk..." 
                        :errorMessage="form.errors.description"
                    />
                </div>
            </CardSection>
        </CardWrapper>

    </div>
</template>
