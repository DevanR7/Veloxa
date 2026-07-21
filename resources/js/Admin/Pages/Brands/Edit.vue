<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

import { Save, ShieldCheck, Image as ImageIcon, Info } from 'lucide-vue-next';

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
    <Head title="Edit Merek" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Merek" subtitle="Perbarui nama atau ganti logo merek dagang.">
            <BackButton :href="route('admin.brands.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-20">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <div class="lg:col-span-2 space-y-6">
                    <CardWrapper>
                        <CardSection title="Identitas Merek" :icon="ShieldCheck">
                            <div class="space-y-6">
                                <TextInput label="Nama Merek / Brand" v-model="form.name" required placeholder="Contoh: Honda, Samsung, Nike..." :errorMessage="form.errors.name" />
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Visual Logo" :icon="ImageIcon">
                            <ImageCropperInput 
                                v-model="form.logo" 
                                :currentImageUrl="brand.logo_path ? '/storage/' + brand.logo_path : null"
                                label="Ubah Logo (Opsional)" 
                                :errorMessage="form.errors.logo" 
                                shape="square"
                                previewContainerClass="w-full max-w-sm h-32 md:h-40"
                                previewObjectFit="contain"
                            />
                        </CardSection>
                    </CardWrapper>
                </div>

                <div class="lg:col-span-1 space-y-6">
                    <CardWrapper>
                        <CardSection title="Status Merek" :icon="ShieldCheck">
                            <div class="p-4 bg-slate-50/50 dark:bg-slate-900/50 rounded-md border border-slate-200 dark:border-slate-800">
                                <CheckboxInput label="Status Merek Aktif" v-model="form.is_active" />
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-2 leading-relaxed">
                                    Merek yang tidak aktif akan disembunyikan dari pilihan saat Anda mendaftarkan produk baru.
                                </p>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <div class="p-5 bg-indigo-50 dark:bg-indigo-900/20 rounded-md border border-indigo-100 dark:border-indigo-800 flex items-start gap-4">
                        <Info class="text-indigo-500 shrink-0" :size="20" />
                        <div>
                            <p class="text-xs font-bold text-indigo-700 dark:text-indigo-400 uppercase tracking-wide">Tips Logo Merek</p>
                            <p class="text-[11px] text-indigo-600 dark:text-indigo-300 mt-1 leading-relaxed">
                                Gunakan logo dengan latar belakang transparan (.png) atau rasio persegi (1:1) agar terlihat proporsional di katalog produk.
                            </p>
                        </div>
                    </div>
                </div>
                
            </div>

            <!-- ACTION BUTTONS BAR -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan"
                :cancelHref="route('admin.brands.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>
