<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';

// Mengimpor ikon dari Lucide
import { Package, Users, Download, UploadCloud } from 'lucide-vue-next';

// Mengimpor Komponen Standar
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import FileInput from '@/Components/Form/FileInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';

const productForm = useForm({
    file: null,
});

const clientForm = useForm({
    file: null,
});

const submitProduct = () => {
    productForm.post(route('admin.migration.import-products'), {
        preserveScroll: true,
        onSuccess: () => productForm.reset('file'), 
    });
};

const submitClient = () => {
    clientForm.post(route('admin.migration.import-clients'), {
        preserveScroll: true,
        onSuccess: () => clientForm.reset('file'),
    });
};
</script>

<template>
    <Head title="Data Migration" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Migrasi Data (Excel)" 
            subtitle="Fasilitas import data massal untuk Produk dan Klien menggunakan format Microsoft Excel."
        />

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
            
            <CardWrapper class="flex flex-col h-full">
                <CardHeader title="Master Produk" description="Import data inventaris & produk.">
                    <template #icon>
                        <div class="bg-blue-50 dark:bg-blue-900/30 p-1.5 rounded-lg mr-1 flex items-center justify-center">
                            <Package :size="20" :stroke-width="2.5" class="text-blue-600 dark:text-blue-400" />
                        </div>
                    </template>
                </CardHeader>

                <CardSection class="flex-1 space-y-5">
                    <div class="bg-gray-50 dark:bg-gray-800/50 p-4 rounded-lg border border-gray-100 dark:border-gray-800">
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">1. Unduh template Excel yang telah disediakan agar format kolom sesuai dengan sistem.</p>
                        <a :href="route('admin.migration.template', 'products')" class="block">
                            <SecondaryButton label="Download Template Produk" :icon="Download" class="w-full" />
                        </a>
                    </div>

                    <div class="bg-gray-50 dark:bg-gray-800/50 p-4 rounded-lg border border-gray-100 dark:border-gray-800">
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">2. Unggah file Excel (.xlsx / .xls) yang telah diisi data.</p>
                        <form @submit.prevent="submitProduct" class="flex flex-col gap-3">
                            <FileInput 
                                v-model="productForm.file" 
                                accept=".xlsx, .xls"
                                helpText="Lepaskan file Excel (.xlsx) di sini atau klik Pilih File."
                                :errorMessage="productForm.errors.file"
                            />
                            
                            <PrimaryButton 
                                type="submit" 
                                label="Proses Import Produk" 
                                :icon="UploadCloud" 
                                :isLoading="productForm.processing"
                                :disabled="!productForm.file"
                                class="w-full" 
                            />
                        </form>
                    </div>
                </CardSection>
            </CardWrapper>

            <CardWrapper class="flex flex-col h-full">
                <CardHeader title="Master Klien" description="Import data pelanggan & klien.">
                    <template #icon>
                        <div class="bg-emerald-50 dark:bg-emerald-900/30 p-1.5 rounded-lg mr-1 flex items-center justify-center">
                            <Users :size="20" :stroke-width="2.5" class="text-emerald-600 dark:text-emerald-400" />
                        </div>
                    </template>
                </CardHeader>

                <CardSection class="flex-1 space-y-5">
                    <div class="bg-gray-50 dark:bg-gray-800/50 p-4 rounded-lg border border-gray-100 dark:border-gray-800">
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">1. Unduh template Excel yang telah disediakan agar format kolom sesuai dengan sistem.</p>
                        <a :href="route('admin.migration.template', 'clients')" class="block">
                            <SecondaryButton label="Download Template Klien" :icon="Download" class="w-full" />
                        </a>
                    </div>

                    <div class="bg-gray-50 dark:bg-gray-800/50 p-4 rounded-lg border border-gray-100 dark:border-gray-800">
                        <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">2. Unggah file Excel (.xlsx / .xls) yang telah diisi data.</p>
                        <form @submit.prevent="submitClient" class="flex flex-col gap-3">
                            <FileInput 
                                v-model="clientForm.file" 
                                accept=".xlsx, .xls"
                                helpText="Lepaskan file Excel (.xlsx) di sini atau klik Pilih File."
                                :errorMessage="clientForm.errors.file"
                            />
                            
                            <PrimaryButton 
                                type="submit" 
                                label="Proses Import Klien" 
                                :icon="UploadCloud" 
                                severity="success"
                                :isLoading="clientForm.processing"
                                :disabled="!clientForm.file"
                                class="w-full" 
                            />
                        </form>
                    </div>
                </CardSection>
            </CardWrapper>

        </div>
    </AuthenticatedLayout>
</template>

