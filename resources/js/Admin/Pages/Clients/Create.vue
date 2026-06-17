<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import { Save, Store, Lock, Building, User, Phone, Mail } from 'lucide-vue-next';

const form = useForm({
    client_name: '',
    email: '',
    password: '',
    password_confirmation: '',
    person_in_charge: '',
    phone_numbers: [''],
    address: '',
    has_credit_limit: false,
    credit_limit: 0,
});

const addPhone = () => form.phone_numbers.push('');
const removePhone = (index) => form.phone_numbers.splice(index, 1);

const submit = () => form.post(route('admin.clients.store'));
</script>

<template>
    <Head title="Pendaftaran Klien" />
    <AuthenticatedLayout>
        <PageHeader title="Pendaftaran Klien Baru" subtitle="Daftarkan pelanggan agar dapat melakukan pemesanan via Portal Klien.">
            <BackButton :href="route('admin.clients.index')" />
        </PageHeader>
        <form @submit.prevent="submit" class="pb-28">
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                
                <CardWrapper>
                    <CardSection title="Profil Bisnis & Kontak" :icon="Store">
                        <div class="space-y-4">
                            <TextInput label="Nama Entitas / Perusahaan *" v-model="form.client_name" :leftIcon="Store" :errorMessage="form.errors.client_name" placeholder="Contoh: PT. Maju Jaya" required />
                            <div class="grid grid-cols-2 gap-4">
                                <TextInput label="Penanggung Jawab (PIC)" v-model="form.person_in_charge" :leftIcon="User" :errorMessage="form.errors.person_in_charge" placeholder="Contoh: Budi Santoso" />
                                
                                <div class="space-y-2">
                                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Nomor Handphone (WA)</label>
                                    <div v-for="(phone, index) in form.phone_numbers" :key="index" class="flex gap-2">
                                        <TextInput v-model="form.phone_numbers[index]" :leftIcon="Phone" :errorMessage="form.errors['phone_numbers.' + index]" placeholder="Contoh: 08123456789" class="flex-1" />
                                        <button v-if="form.phone_numbers.length > 1" @click.prevent="removePhone(index)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors border border-transparent shrink-0 h-[42px]">
                                            <Lucide.Trash2 :size="18" />
                                        </button>
                                    </div>
                                    <button @click.prevent="addPhone" class="text-xs text-primary-600 hover:text-primary-700 font-medium flex items-center gap-1 mt-1">
                                        <Lucide.Plus :size="14" /> Tambah Nomor Lainnya
                                    </button>
                                </div>
                            </div>
                            <TextareaInput label="Alamat Fisik / Penagihan" v-model="form.address" :rows="3" :errorMessage="form.errors.address" placeholder="Contoh: Jl. Sudirman No. 123, Jakarta" />
                        </div>
                    </CardSection>
                </CardWrapper>

                <div class="space-y-6">
                    <CardWrapper>
                        <CardSection title="Kredensial Akses Portal Klien" :icon="Lock">
                            <div class="space-y-4">
                                <TextInput type="email" label="Alamat Email (Username)" v-model="form.email" :leftIcon="Mail" :errorMessage="form.errors.email" placeholder="contoh@perusahaan.com (Opsional)" />
                                <div class="grid grid-cols-2 gap-4">
                                    <TextInput type="password" label="Kata Sandi Awal" v-model="form.password" :leftIcon="Lock" :errorMessage="form.errors.password" placeholder="Minimal 8 karakter (Opsional)" />
                                    <TextInput type="password" label="Ulangi Kata Sandi" v-model="form.password_confirmation" :leftIcon="Lock" placeholder="Ketik ulang kata sandi" />
                                </div>
                                <p class="text-[10px] text-gray-500">Akun baru tidak akan bisa langsung login. Anda wajib menekan tombol "Approve" dari halaman utama setelah menyimpan.</p>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Pengaturan Limit Piutang (Kredit)" :icon="Building">
                            <div class="space-y-4">
                                <CheckboxInput v-model="form.has_credit_limit" label="Batasi Maksimal Hutang/Piutang Klien Ini" />
                                <div v-if="form.has_credit_limit" class="pt-3 border-t border-gray-100 dark:border-gray-800">
                                    <CurrencyInput label="Maksimal Plafon Kredit (Rp)" v-model="form.credit_limit" :errorMessage="form.errors.credit_limit" />
                                    <p class="text-[10px] text-red-500 mt-1 font-medium">Jika klien menunggak melebihi angka ini, pesanan baru akan otomatis tertolak oleh sistem.</p>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>
            </div>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 bg-white/80 dark:bg-gray-900/80 backdrop-blur-md border-t border-gray-200 dark:border-gray-700 p-4 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)]">
                <div class="max-w-7xl mx-auto flex items-center justify-end gap-3">
                    <BackButton :href="route('admin.clients.index')" label="Batal" />
                    <PrimaryButton type="submit" :icon="Save" label="Simpan Klien Baru" :isLoading="form.processing" />
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
