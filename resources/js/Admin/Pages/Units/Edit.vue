<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

import { Ruler, Info } from 'lucide-vue-next';

const props = defineProps({
    unit: Object,
});

const form = useForm({
    name: props.unit.name,
    is_active: props.unit.is_active,
});

const submit = () => {
    form.put(route('admin.units.update', props.unit.unit_id));
};
</script>

<template>
    <Head title="Edit Satuan" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Satuan" subtitle="Perbarui nama unit ukuran atau ubah status aktifnya.">
            <BackButton :href="route('admin.units.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start pb-20">
            <!-- Left Column: Form Utama (2 Cols) -->
            <div class="lg:col-span-2 space-y-6">
                <CardWrapper>
                    <CardSection title="Informasi Satuan" :icon="Ruler">
                        <div class="space-y-4">
                            <TextInput 
                                label="Nama Satuan" 
                                v-model="form.name" 
                                :leftIcon="Ruler"
                                placeholder="Contoh: Pcs, Box, Kg, Liter, Lusin..." 
                                required
                                :errorMessage="form.errors.name"
                            />

                            <div class="pt-2">
                                <CheckboxInput 
                                    label="Status Satuan Aktif" 
                                    v-model="form.is_active" 
                                    :errorMessage="form.errors.is_active" 
                                />
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 pl-6">
                                    Jika dinonaktifkan, satuan ini tidak akan muncul dalam opsi dropdown saat membuat produk baru.
                                </p>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- Right Column: Kartu Panduan (1 Col) -->
            <div class="lg:col-span-1 space-y-6">
                <CardWrapper>
                    <div class="p-5 space-y-3.5">
                        <div class="flex items-center gap-2 text-skybrand-600 dark:text-skybrand-400 font-bold border-b border-gray-150 dark:border-gray-800 pb-3">
                            <Info :size="18" />
                            <span class="text-sm">Informasi Satuan</span>
                        </div>
                        <div class="space-y-3 text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                            <p>
                                Mengubah nama satuan akan berdampak pada tampilan seluruh produk yang menggunakan satuan <strong>{{ unit.name }}</strong>.
                            </p>
                            <div class="p-2.5 bg-gray-50 dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-md font-mono text-[11px]">
                                ID Satuan: #{{ unit.unit_id }}
                            </div>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Floating Form Actions Membentang Penuh -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan"
                :cancelHref="route('admin.units.index')"
                class="lg:col-span-3 w-full"
            />
        </form>
    </AuthenticatedLayout>
</template>
