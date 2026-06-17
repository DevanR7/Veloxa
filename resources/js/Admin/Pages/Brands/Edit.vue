<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';

import { Save, ShieldCheck, Image as ImageIcon } from 'lucide-vue-next';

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

        <form @submit.prevent="submit" class="w-full">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                <div class="space-y-6">
                    <CardWrapper>
                        <CardSection title="Identitas Merek" :icon="ShieldCheck">
                            <div class="space-y-6">
                                <TextInput label="Nama Merek / Brand" v-model="form.name" required placeholder="Contoh: Honda, Samsung, Nike..." :errorMessage="form.errors.name" />
                                
                                <div class="pt-2 border-t border-gray-100 dark:border-gray-800">
                                    <CheckboxInput label="Status Merek Aktif" v-model="form.is_active" />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <div class="space-y-6">
                    <CardWrapper>
                        <CardSection title="Visual Logo" :icon="ImageIcon">
                            <ImageCropperInput 
                                v-model="form.logo" 
                                label="Ganti Logo (Opsional)" 
                                :currentImageUrl="brand.logo_path ? '/storage/' + brand.logo_path : null"
                                :errorMessage="form.errors.logo" 
                            />
                        </CardSection>
                        
                        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex flex-col gap-3 rounded-b-2xl border-t border-gray-100 dark:border-gray-800 mt-auto">
                            <PrimaryButton type="submit" label="Simpan Perubahan" :icon="Save" :isLoading="form.processing" class="w-full justify-center" />
                            <BackButton label="Batal" :href="route('admin.brands.index')" class="w-full" />
                        </div>
                    </CardWrapper>
                </div>
                
            </div>
        </form>
    </AuthenticatedLayout>
</template>
