<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

import SelectInput from '@/Components/Form/SelectInput.vue';
import { Save, Tags, Settings, Info } from 'lucide-vue-next';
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

        <form @submit.prevent="submit" class="w-full pb-20">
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
                                
                                <SelectInput 
                                    label="Ikon Representasi"
                                    v-model="form.icon" 
                                    :options="iconOptions" 
                                    optionLabel="label" 
                                    optionValue="value" 
                                    placeholder="Pilih atau cari ikon..." 
                                    filter 
                                    :virtualScrollerOptions="{ itemSize: 38 }" 
                                    required
                                    :errorMessage="form.errors.icon"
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
                                </SelectInput>

                                <div class="p-4 bg-slate-50/50 dark:bg-slate-900/50 rounded-md border border-slate-200 dark:border-slate-800">
                                    <CheckboxInput label="Status Kategori Aktif" v-model="form.is_active" />
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-2 leading-relaxed">
                                        Kategori nonaktif tidak akan muncul sebagai opsi pilihan ketika admin mendaftarkan produk baru.
                                    </p>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <div class="p-5 bg-indigo-50 dark:bg-indigo-900/20 rounded-md border border-indigo-100 dark:border-indigo-800 flex items-start gap-4">
                        <Info class="text-indigo-500 shrink-0" :size="20" />
                        <div>
                            <p class="text-xs font-bold text-indigo-700 dark:text-indigo-400 uppercase tracking-wide">Tips Kategori</p>
                            <p class="text-[11px] text-indigo-600 dark:text-indigo-300 mt-1 leading-relaxed">
                                Kelompokkan kategori secara general agar POS Kasir dan katalog teratur dengan baik. Pilih ikon representatif untuk mempermudah pencarian visual.
                            </p>
                        </div>
                    </div>
                </div>
                
            </div>

            <!-- ACTION BUTTONS BAR -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan"
                :cancelHref="route('admin.categories.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>
