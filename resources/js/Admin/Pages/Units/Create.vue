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

const form = useForm({
    name: '',
    is_active: true,
});

const submit = () => {
    form.post(route('admin.units.store'));
};
</script>

<template>
    <Head title="Tambah Satuan Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Tambah Satuan" subtitle="Buat unit pengukuran baru untuk inventaris dan transaksi produk.">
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
                                    Satuan aktif dapat langsung dipilih pada saat input produk baru di katalog inventaris.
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
                            <span class="text-sm">Panduan Pengukuran</span>
                        </div>
                        <div class="space-y-3 text-xs leading-relaxed text-gray-600 dark:text-gray-400">
                            <p>
                                Satuan digunakan sebagai unit dasar kuantitas dalam pembelian (*PO*), penjualan (*Invoice*), maupun *Stock Opname*.
                            </p>
                            <ul class="list-disc pl-4 space-y-2">
                                <li><strong>Singkat & Jelas:</strong> Gunakan penamaan standar industri seperti <em>Pcs</em>, <em>Box</em>, <em>Kg</em>, <em>Meter</em>.</li>
                                <li><strong>Integritas Data:</strong> Satuan yang telah terhubung dengan riwayat transaksi tidak dapat dihapus permanen demi audit trail.</li>
                                <li><strong>Nonaktifkan:</strong> Jika satuan tidak lagi diproduksi/dijual, Anda cukup menonaktifkan statusnya tanpa merusak data historis.</li>
                            </ul>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Floating Form Actions Membentang Penuh -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Satuan"
                :cancelHref="route('admin.units.index')"
                class="lg:col-span-3 w-full"
            />
        </form>
    </AuthenticatedLayout>
</template>
