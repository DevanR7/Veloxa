<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';

import Select from 'primevue/select';
import { Save, Tags, Settings, AlertCircle } from 'lucide-vue-next';
import * as LucideIcons from 'lucide-vue-next';

const props = defineProps({
    category: Object
});

// Ekstrak seluruh ikon Lucide menjadi array opsi untuk dropdown
// Jalankan filter ekstra untuk membuang nama yang berakhiran "Icon"
const iconOptions = Object.keys(LucideIcons)
    .filter(key => {
        return /^[A-Z]/.test(key) && 
               key !== 'LucideIcon' && 
               key !== 'Icon' && 
               !key.endsWith('Icon'); // <-- MEMBUANG KEMBARAN SEPERTI CarIcon, BoxIcon, DLL
    })
    .map(key => ({
        label: key,
        value: key,
        component: LucideIcons[key]
    }));

const form = useForm({
    name: props.category.name,
    description: props.category.description || '',
    icon: props.category.icon || 'Tag',
    is_active: !!props.category.is_active,
});

const submit = () => form.put(route('admin.categories.update', props.category.category_id));
</script>

<template>
    <Head title="Edit Kategori" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Kategori" subtitle="Perbarui nama atau ikon klasifikasi.">
            <BackButton :href="route('admin.categories.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <div class="lg:col-span-2 space-y-6">
                    <CardWrapper>
                        <CardSection title="Informasi Kategori" :icon="Tags">
                            <div class="space-y-4">
                                <TextInput label="Nama Kategori" v-model="form.name" required placeholder="Contoh: Sparepart Mesin, Minuman..." :errorMessage="form.errors.name" />
                                <TextareaInput label="Deskripsi (Opsional)" v-model="form.description" :rows="3" placeholder="Jelaskan kriteria barang yang masuk di kategori ini..." :errorMessage="form.errors.description" />
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <div class="lg:col-span-1 space-y-6">
                    <CardWrapper>
                        <CardSection title="Pengaturan" :icon="Settings">
                            <div class="space-y-6">
                                
                                <div class="flex flex-col gap-1.5 w-full text-left">
                                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Ikon Representasi <span class="text-red-500">*</span>
                                    </label>
                                    
                                    <Select 
                                        v-model="form.icon" 
                                        :options="iconOptions" 
                                        optionLabel="label" 
                                        optionValue="value" 
                                        placeholder="Pilih atau cari ikon..." 
                                        filter 
                                        :virtualScrollerOptions="{ itemSize: 38 }" 
                                        :invalid="!!form.errors.icon"
                                        class="w-full"
                                    >
                                        <template #value="slotProps">
                                            <div v-if="slotProps.value" class="flex items-center gap-3">
                                                <component :is="LucideIcons[slotProps.value] || LucideIcons.HelpCircle" :size="18" class="text-indigo-600 dark:text-indigo-400" />
                                                <span class="font-medium">{{ slotProps.value }}</span>
                                            </div>
                                            <span v-else>{{ slotProps.placeholder }}</span>
                                        </template>
                                        
                                        <template #option="slotProps">
                                            <div class="flex items-center gap-3 py-0.5">
                                                <component :is="slotProps.option.component" :size="18" class="text-gray-500" />
                                                <span>{{ slotProps.option.label }}</span>
                                            </div>
                                        </template>
                                    </Select>
                                    
                                    <small v-if="form.errors.icon" class="text-red-500 flex items-center gap-1 mt-0.5">
                                        <AlertCircle :size="14" class="shrink-0" /> {{ form.errors.icon }}
                                    </small>
                                </div>
                                <div class="pt-2 border-t border-gray-100 dark:border-gray-800">
                                    <CheckboxInput label="Status Kategori Aktif" v-model="form.is_active" />
                                </div>
                            </div>
                        </CardSection>
                        
                        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex flex-col gap-3 rounded-b-2xl border-t border-gray-100 dark:border-gray-800 mt-auto">
                            <PrimaryButton type="submit" label="Simpan Perubahan" :icon="Save" :isLoading="form.processing" class="w-full justify-center" />
                            <BackButton label="Batal" :href="route('admin.categories.index')" class="w-full" />
                        </div>
                    </CardWrapper>
                </div>
                
            </div>
        </form>
    </AuthenticatedLayout>
</template>
