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

const form = useForm({
    code: '',
    name: '',
    description: '',
    is_active: true
});

const submit = () => {
    form.post(route('admin.cost-centers.store'));
};
</script>

<template>
    <Head title="Tambah Cost Center" />

    <AuthenticatedLayout>
        <PageHeader title="Tambah Pusat Biaya Baru" subtitle="Definisikan unit atau divisi baru sebagai entitas akuntansi penyerap anggaran.">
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
                                        placeholder="Cth: MKT, FIN, IT" 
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
                                        placeholder="Cth: Sales & Marketing Division" 
                                        :errorMessage="form.errors.name" 
                                    />
                                </div>
                            </div>

                            <TextareaInput 
                                v-model="form.description" 
                                label="Deskripsi Operasional / Keterangan" 
                                placeholder="Masukkan cakupan alokasi pengeluaran biaya departemen ini..." 
                                :rows="3" 
                                :errorMessage="form.errors.description" 
                            />

                            <div class="pt-2 border-t border-gray-150 dark:border-gray-800">
                                <CheckboxInput 
                                    v-model="form.is_active" 
                                    label="Aktifkan Pusat Biaya" 
                                    :binary="true" 
                                    :errorMessage="form.errors.is_active" 
                                />
                                <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1 pl-6">
                                    Pusat biaya yang aktif akan muncul pada opsi pemilihan departemen di transaksi pengeluaran kas operasional.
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
                                <li><strong>Format Kode:</strong> Gunakan singkatan singkat 2-5 karakter huruf kapital (misal: <em>GA</em>, <em>OPS</em>, <em>HRD</em>).</li>
                                <li><strong>Anggaran & Pelaporan:</strong> Setiap transaksi biaya kas/bank dapat dialokasikan ke Cost Center untuk memantau efisiensi anggaran per divisi.</li>
                                <li><strong>Integritas Audit:</strong> Departemen yang telah memiliki transaksi tidak dapat dihapus untuk menjaga riwayat laporan keuangan.</li>
                            </ul>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Floating Form Actions Membentang Penuh -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Departemen"
                :cancelHref="route('admin.cost-centers.index')"
                class="lg:col-span-3 w-full"
            />
        </form>
    </AuthenticatedLayout>
</template>