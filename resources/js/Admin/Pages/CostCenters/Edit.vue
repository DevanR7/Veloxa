<script setup>
import { Head, useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';

import { Building2, Info, Tag } from 'lucide-vue-next';

const props = defineProps({ costCenter: Object });

const form = useForm({
    code: props.costCenter.code,
    name: props.costCenter.name,
    description: props.costCenter.description || '',
    is_active: props.costCenter.is_active === 1 || props.costCenter.is_active === true
});

const submit = () => {
    form.put(route('admin.cost-centers.update', props.costCenter.id));
};
</script>

<template>
    <Head title="Ubah Cost Center" />

    <AuthenticatedLayout>
        <PageHeader title="Ubah Data Pusat Biaya" subtitle="Perbarui rincian informasi struktural pusat biaya organisasi.">
            <BackButton :href="route('admin.cost-centers.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start pb-20">
            <!-- Left Column: Form Utama (2 Cols) -->
            <div class="lg:col-span-2 space-y-6">
                <CardWrapper>
                    <CardSection title="Informasi Unit & Departemen" :icon="Building2">
                        <div class="space-y-4">
                            <div class="grid grid-cols-1 md:grid-cols-12 gap-5">
                                <div class="md:col-span-4">
                                    <TextInput 
                                        v-model="form.code" 
                                        label="Kode Pusat Biaya" 
                                        :leftIcon="Tag"
                                        required 
                                        :errorMessage="form.errors.code" 
                                        class="uppercase" 
                                    />
                                </div>
                                <div class="md:col-span-8">
                                    <TextInput 
                                        v-model="form.name" 
                                        label="Nama Departemen / Unit" 
                                        :leftIcon="Building2"
                                        required 
                                        :errorMessage="form.errors.name" 
                                    />
                                </div>
                            </div>

                            <TextareaInput 
                                v-model="form.description" 
                                label="Deskripsi Operasional / Keterangan" 
                                :rows="3" 
                                :errorMessage="form.errors.description" 
                            />

                            <div class="pt-2 border-t border-gray-150 dark:border-gray-800">
                                <CheckboxInput 
                                    v-model="form.is_active" 
                                    label="Pusat Biaya Tetap Aktif" 
                                    :binary="true" 
                                    :errorMessage="form.errors.is_active" 
                                />
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 pl-6">
                                    Jika dinonaktifkan, departemen tidak akan muncul pada form pengeluaran baru namun catatan historis tetap aman.
                                </p>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- Right Column: Kartu Panduan & Bantuan (1 Col) -->
            <div class="lg:col-span-1 space-y-6">
                <CardWrapper>
                    <div class="p-5 space-y-3.5">
                        <div class="flex items-center gap-2 text-skybrand-600 dark:text-skybrand-400 font-bold border-b border-gray-150 dark:border-gray-800 pb-3">
                            <Info :size="18" />
                            <span class="text-sm">Panduan Pusat Biaya</span>
                        </div>
                        <div class="space-y-3 text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                            <p>
                                <strong>Pusat Biaya (Cost Center)</strong> berfungsi mengelompokkan pengeluaran operasional per divisi atau departemen perusahaan.
                            </p>
                            <ul class="list-disc pl-4 space-y-2">
                                <li><strong>Perubahan Kode:</strong> Pastikan kode tetap mudah dipahami oleh staf akuntansi dan operasional.</li>
                                <li><strong>Nonaktifkan Departemen:</strong> Jika sebuah divisi dilebur atau dinonaktifkan, cukup matikan centang status aktif.</li>
                                <li><strong>Integritas Audit:</strong> Data historis pengeluaran biaya tetap dapat difilter berdasarkan nama departemen ini di laporan keuangan.</li>
                            </ul>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Floating Form Actions Membentang Penuh -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Perbarui Departemen"
                :cancelHref="route('admin.cost-centers.index')"
                class="lg:col-span-3 w-full"
            />
        </form>
    </AuthenticatedLayout>
</template>