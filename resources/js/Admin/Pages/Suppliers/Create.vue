<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';

import * as Lucide from 'lucide-vue-next';
import { 
    Store, CreditCard, Save, MapPin, 
    Phone, User, Landmark, Receipt, Building2, ShieldCheck, Tag
} from 'lucide-vue-next';

const form = useForm({
    supplier_name: '',
    supplier_code: '',
    person_in_charge: '',
    phone_numbers: [''],
    address: '',
    npwp: '',
    bank_name: '',
    account_number: '',
});

const submit = () => {
    form.post(route('admin.suppliers.store'));
};

const addPhone = () => form.phone_numbers.push('');
const removePhone = (index) => form.phone_numbers.splice(index, 1);
</script>

<template>
    <Head title="Tambah Supplier Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Pendaftaran Supplier" subtitle="Buka relasi baru dengan vendor atau pemasok perusahaan.">
            <BackButton :href="route('admin.suppliers.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-28">
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                
                <div class="xl:col-span-2 space-y-6">
                    <CardWrapper>
                        <CardSection title="Profil Perusahaan" :icon="Building2">
                            <div class="p-4 bg-blue-50/50 dark:bg-blue-900/10 border border-blue-100 dark:border-blue-800/50 rounded-xl mb-6 flex items-start gap-3">
                                <div class="p-2 bg-blue-100 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 rounded-lg shrink-0">
                                    <ShieldCheck :size="20" />
                                </div>
                                <div>
                                    <h5 class="text-sm font-bold text-blue-900 dark:text-blue-300">Data Identitas Utama</h5>
                                    <p class="text-xs text-blue-700 dark:text-blue-400 mt-0.5">Nama supplier akan digunakan pada semua cetakan Purchase Order dan Ledger. Pastikan nama sesuai dengan identitas resmi/badan hukum.</p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div class="md:col-span-2">
                                    <TextInput 
                                        label="Nama Perusahaan / Supplier *" 
                                        :leftIcon="Building2"
                                        v-model="form.supplier_name" 
                                        :errorMessage="form.errors.supplier_name" 
                                        placeholder="Contoh: PT. Sumber Makmur Abadi"
                                        required 
                                    />
                                </div>

                                <div>
                                    <TextInput 
                                        label="Kode Supplier" 
                                        :leftIcon="Tag"
                                        v-model="form.supplier_code" 
                                        :errorMessage="form.errors.supplier_code" 
                                        placeholder="Contoh: SUP-001 (Otomatis jika kosong)"
                                    />
                                </div>

                                <div>
                                    <TextInput 
                                        label="Person In Charge (PIC)" 
                                        :leftIcon="User"
                                        v-model="form.person_in_charge" 
                                        :errorMessage="form.errors.person_in_charge" 
                                        placeholder="Nama Manager / Sales"
                                    />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Informasi Kontak & Lokasi" :icon="MapPin">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div class="md:col-span-2">
                                    <TextInput 
                                        label="Alamat Lengkap" 
                                        :leftIcon="MapPin"
                                        v-model="form.address" 
                                        :errorMessage="form.errors.address" 
                                        placeholder="Nama jalan, gedung, blok, kota, kode pos..."
                                    />
                                </div>
                                <div class="md:col-span-2 sm:w-1/2 space-y-2">
                                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Nomor Telepon / WhatsApp</label>
                                    <div v-for="(phone, index) in form.phone_numbers" :key="index" class="flex gap-2">
                                        <TextInput 
                                            v-model="form.phone_numbers[index]" 
                                            :leftIcon="Phone"
                                            :errorMessage="form.errors['phone_numbers.' + index]" 
                                            placeholder="Contoh: 08123456789"
                                            class="flex-1"
                                        />
                                        <button v-if="form.phone_numbers.length > 1" @click.prevent="removePhone(index)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors border border-transparent shrink-0 h-[42px]">
                                            <Lucide.Trash2 :size="18" />
                                        </button>
                                    </div>
                                    <button @click.prevent="addPhone" class="text-xs text-primary-600 hover:text-primary-700 font-medium flex items-center gap-1 mt-1">
                                        <Lucide.Plus :size="14" /> Tambah Nomor Lainnya
                                    </button>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <div class="space-y-6">
                    <CardWrapper class="h-fit border-t-4 border-t-indigo-500">
                        <CardSection title="Kredensial Pajak" :icon="Receipt">
                            <TextInput 
                                label="Nomor NPWP Badan/Pribadi" 
                                :leftIcon="Receipt"
                                v-model="form.npwp" 
                                :errorMessage="form.errors.npwp" 
                                placeholder="12.345.678.9-012.000"
                            />
                            <p class="text-[10px] text-gray-500 mt-2 leading-relaxed">
                                Nomor NPWP dibutuhkan jika Anda menerapkan PPN atau PPh pada tagihan yang diterbitkan oleh vendor ini.
                            </p>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper class="h-fit">
                        <CardSection title="Rekening Pembayaran" :icon="Landmark">
                            <div class="space-y-5">
                                <TextInput 
                                    label="Bank Tujuan" 
                                    :leftIcon="Landmark"
                                    v-model="form.bank_name" 
                                    :errorMessage="form.errors.bank_name" 
                                    placeholder="BCA, Mandiri, BNI, dll"
                                />
                                <TextInput 
                                    label="Nomor Rekening" 
                                    :leftIcon="CreditCard"
                                    v-model="form.account_number" 
                                    :errorMessage="form.errors.account_number" 
                                    placeholder="Contoh: 8821938921"
                                />
                            </div>
                            <div class="mt-4 p-3 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-100 dark:border-gray-700">
                                <p class="text-[10px] text-gray-500 font-medium italic">
                                    Catatan: Informasi rekening ini akan diintegrasikan dengan modul Bulk Payment agar Anda tidak perlu mengetik ulang saat membayar faktur.
                                </p>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>
            </div>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 bg-white/80 dark:bg-gray-900/80 backdrop-blur-md border-t border-gray-200 dark:border-gray-700 p-4 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] transition-all duration-300">
                <div class="max-w-7xl mx-auto flex items-center justify-between">
                    <div class="hidden sm:block">
                        <p class="text-sm font-bold text-gray-800 dark:text-gray-200">Simpan Data Supplier</p>
                        <p class="text-xs text-gray-500">Pastikan semua kolom bertanda bintang (*) telah diisi.</p>
                    </div>
                    <div class="flex items-center gap-3 w-full sm:w-auto">
                        <BackButton :href="route('admin.suppliers.index')" label="Batal" class="flex-1 sm:flex-none justify-center" />
                        <PrimaryButton type="submit" :icon="Save" label="Simpan Supplier" :isLoading="form.processing" class="flex-1 sm:flex-none justify-center" />
                    </div>
                </div>
            </div>
        </form>

    </AuthenticatedLayout>
</template>
