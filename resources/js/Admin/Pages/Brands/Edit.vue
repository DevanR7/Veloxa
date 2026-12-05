<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import Badge from '@/Components/Badge.vue';

import { Award, Settings, HelpCircle } from 'lucide-vue-next';

const props = defineProps({
    brand: Object
});

// PENTING: Untuk upload file saat update, Inertia WAJIB menggunakan POST yang diakali dengan _method: 'PUT'
const form = useForm({
    _method: 'PUT',
    name: props.brand.name,
    is_active: !!props.brand.is_active,
    logo: null,
});

const submit = () => form.post(route('admin.brands.update', props.brand.brand_id));
</script>

<template>
    <Head :title="`Edit Merek: ${brand.name}`" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Edit Merek" 
            subtitle="Perbarui nama atau ganti logo merek dagang."
        >
            <BackButton :href="route('admin.brands.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-20">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- KOLOM UTAMA (LEFT: 2/3 DISPLAY) -->
                <div class="lg:col-span-2 space-y-6">
                    <CardWrapper>
                        <CardSection title="Identitas & Visual Merek" :icon="Award">
                            <div class="space-y-6">
                                <TextInput 
                                    label="Nama Merek / Brand" 
                                    v-model="form.name" 
                                    placeholder="Contoh: Honda, Samsung, Nike, Shell..." 
                                    required 
                                    :errorMessage="form.errors.name" 
                                />

                                <div>
                                    <label class="block mb-2 text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Logo Merek (Opsional)
                                    </label>
                                    <ImageCropperInput 
                                        v-model="form.logo" 
                                        :currentImageUrl="brand.logo_path ? '/storage/' + brand.logo_path : null"
                                        label="Ubah File Logo" 
                                        :errorMessage="form.errors.logo" 
                                        shape="square"
                                        previewContainerClass="w-full max-w-sm h-36 md:h-44"
                                        previewObjectFit="contain"
                                    />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <!-- KOLOM SIDEBAR (RIGHT: 1/3 DISPLAY) -->
                <div class="lg:col-span-1 space-y-6">
                    
                    <!-- CARD STATUS KEAKTIFAN -->
                    <CardWrapper>
                        <CardSection title="Status Keaktifan" :icon="Settings">
                            <div class="p-4 bg-slate-50/80 dark:bg-slate-900/50 rounded-md border border-slate-200/90 dark:border-slate-800 shadow-2xs space-y-3">
                                <div class="flex items-center justify-between">
                                    <h5 class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-widest">Status Merek</h5>
                                    <Badge v-if="form.is_active" variant="success">Merek Aktif</Badge>
                                    <Badge v-else variant="danger">Merek Non-Aktif</Badge>
                                </div>
                                
                                <label 
                                    class="flex items-center justify-between p-3 rounded-md border transition-all cursor-pointer select-none"
                                    :class="form.is_active ? 'bg-emerald-50/60 border-emerald-200 dark:bg-emerald-950/20 dark:border-emerald-800' : 'bg-rose-50/60 border-rose-200 dark:bg-rose-950/20 dark:border-rose-800'"
                                >
                                    <div class="flex items-center gap-2.5">
                                        <input type="checkbox" v-model="form.is_active" class="w-4 h-4 rounded text-emerald-600 focus:ring-emerald-500 cursor-pointer" />
                                        <span class="text-xs font-bold" :class="form.is_active ? 'text-emerald-800 dark:text-emerald-300' : 'text-rose-800 dark:text-rose-300'">
                                            {{ form.is_active ? 'Aktifkan Merek' : 'Non-Aktifkan Merek' }}
                                        </span>
                                    </div>
                                </label>

                                <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-relaxed">
                                    Merek yang nonaktif tidak akan muncul sebagai opsi pilihan ketika admin mendaftarkan produk baru. Data produk historis tetap aman.
                                </p>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- PANDUAN LOGO MEREK (HELP CARD) -->
                    <div class="p-5 bg-sky-50/80 dark:bg-sky-950/30 rounded-md border border-sky-200/80 dark:border-sky-900/40 shadow-2xs space-y-3">
                        <div class="flex items-center gap-2 text-sky-800 dark:text-sky-300">
                            <HelpCircle :size="18" class="shrink-0 text-sky-600 dark:text-sky-400" />
                            <h4 class="text-xs font-bold uppercase tracking-wider">Tips Format Logo</h4>
                        </div>
                        <ul class="text-[11px] text-sky-900/80 dark:text-sky-200/80 space-y-2 leading-relaxed list-disc pl-4">
                            <li>
                                <strong>Format Gambar:</strong> Gunakan file berformat PNG transparan atau SVG untuk hasil tampilan terbaik.
                            </li>
                            <li>
                                <strong>Rasio Visual:</strong> Format rasio 1:1 (persegi) direkomendasikan agar logo tampil seragam di kartu produk & katalog POS.
                            </li>
                        </ul>
                    </div>

                </div>
                
            </div>

            <!-- ACTION BUTTONS BAR -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan Merek"
                :cancelHref="route('admin.brands.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>
