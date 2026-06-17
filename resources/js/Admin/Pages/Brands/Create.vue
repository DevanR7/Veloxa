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

const form = useForm({
    name: '',
    is_active: true,
    logo: null,
});

const submit = () => form.post(route('admin.brands.store'));
</script>

<template>
    <Head title="Tambah Merek" />

    <AuthenticatedLayout>
        <PageHeader title="Tambah Merek Baru" subtitle="Daftarkan merek dagang baru beserta logonya.">
            <BackButton :href="route('admin.brands.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                <div class="space-y-6">
                    <CardWrapper>
                        <CardSection title="Identitas Merek" :icon="ShieldCheck">
                            <div class="space-y-6">
                                <TextInput label="Nama Merek / Brand" v-model="form.name" placeholder="Contoh: Honda, Samsung, Nike..." required :errorMessage="form.errors.name" />
                                
                                <div class="pt-2 border-t border-gray-100 dark:border-gray-800">
                                    <CheckboxInput label="Status Merek Aktif" v-model="form.is_active" />
                                    <p class="text-[11px] text-gray-500 mt-1.5 leading-relaxed">
                                        Merek yang tidak aktif akan disembunyikan dari pilihan saat Anda mendaftarkan produk baru.
                                    </p>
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
                                label="Unggah Logo (Opsional)" 
                                :errorMessage="form.errors.logo" 
                            />
                        </CardSection>
                        
                        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex flex-col gap-3 rounded-b-2xl border-t border-gray-100 dark:border-gray-800 mt-auto">
                            <PrimaryButton type="submit" label="Simpan Merek" :icon="Save" :isLoading="form.processing" class="w-full justify-center" />
                            <BackButton label="Batal" :href="route('admin.brands.index')" class="w-full" />
                        </div>
                    </CardWrapper>
                </div>
                
            </div>
        </form>
    </AuthenticatedLayout>
</template>
