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
import * as Lucide from 'lucide-vue-next';
import { Save, Store, Lock, Building, Activity, ShieldCheck, User, Phone, Mail } from 'lucide-vue-next';

const props = defineProps({
    client: {
        type: Object,
        required: true,
    }
});

const form = useForm({
    client_name: props.client.client_name || '',
    email: props.client.email || '',
    password: '',
    password_confirmation: '',
    person_in_charge: props.client.person_in_charge || '',
    phone_numbers: (props.client.phone_numbers && props.client.phone_numbers.length > 0) ? props.client.phone_numbers : [''],
    address: props.client.address || '',
    has_credit_limit: props.client.has_credit_limit || false,
    credit_limit: props.client.credit_limit || 0,
});

const submit = () => form.put(route('admin.clients.update', props.client.client_id));

const addPhone = () => form.phone_numbers.push('');
const removePhone = (index) => form.phone_numbers.splice(index, 1);

const getInitials = (name) => {
    if (!name) return '?';
    const words = name.trim().split(/\s+/);
    if (words.length >= 2) {
        return (words[0][0] + words[1][0]).toUpperCase();
    }
    return name.charAt(0).toUpperCase();
};
</script>

<template>
    <Head :title="`Edit Klien: ${client.client_name}`" />

    <AuthenticatedLayout>
        <PageHeader title="Pembaruan Profil Klien" subtitle="Sesuaikan informasi profil, kredensial portal, atau limit piutang klien.">
            <BackButton :href="route('admin.clients.index')" />
        </PageHeader>

        <!-- Banner Info Klien -->
        <div class="bg-gradient-to-r from-gray-800 to-gray-900 rounded-2xl p-5 mb-6 text-white shadow-md flex flex-col sm:flex-row justify-between items-center gap-4">
            <div class="flex items-center gap-4 w-full">
                <div v-if="!client.avatar_url" class="w-14 h-14 rounded-xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center font-black text-lg select-none border border-white/10 shrink-0">
                    {{ getInitials(client.client_name) }}
                </div>
                <img v-else :src="client.avatar_url" class="w-14 h-14 rounded-xl border border-white/20 object-cover shrink-0" @error="client.avatar_url = null" />
                <div>
                    <h3 class="text-xl font-black tracking-tight">{{ client.client_name }}</h3>
                    <p class="text-sm text-gray-300 mt-0.5">{{ client.email || 'Email tidak diatur' }}</p>
                </div>
            </div>
            <div class="shrink-0 flex items-center gap-2 px-3 py-1.5 rounded-lg border text-xs font-bold uppercase tracking-wider" :class="client.is_approved ? (client.is_locked ? 'bg-red-500/20 border-red-500/30 text-red-300' : 'bg-green-500/20 border-green-500/30 text-green-300') : 'bg-amber-500/20 border-amber-500/30 text-amber-300'">
                <ShieldCheck v-if="client.is_approved && !client.is_locked" :size="14" />
                <Activity v-else :size="14" />
                Status: {{ !client.is_approved ? 'Unapproved' : (client.is_locked ? 'Dibekukan' : 'Aktif') }}
            </div>
        </div>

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
                                    <TextInput type="password" label="Kata Sandi Baru" v-model="form.password" :leftIcon="Lock" :errorMessage="form.errors.password" placeholder="Kosongkan jika tidak diubah" />
                                    <TextInput type="password" label="Ulangi Kata Sandi" v-model="form.password_confirmation" :leftIcon="Lock" placeholder="Kosongkan jika tidak diubah" />
                                </div>
                                <p class="text-[10px] text-gray-500">Biarkan kolom kata sandi kosong jika tidak ingin mengubah password lama.</p>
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

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 bg-white/80 dark:bg-gray-900/80 backdrop-blur-md border-t border-gray-200 dark:border-gray-700 p-4 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] transition-all duration-300">
                <div class="max-w-7xl mx-auto flex items-center justify-between">
                    <div class="hidden sm:block">
                        <p class="text-sm font-bold text-gray-800 dark:text-gray-200">Perbarui Data Klien</p>
                        <p class="text-xs text-gray-500">Perubahan profil akan berlaku langsung setelah disimpan.</p>
                    </div>
                    <div class="flex items-center gap-3 w-full sm:w-auto">
                        <BackButton :href="route('admin.clients.index')" label="Batal" class="flex-1 sm:flex-none justify-center" />
                        <PrimaryButton type="submit" :icon="Save" label="Simpan Perubahan" :isLoading="form.processing" class="flex-1 sm:flex-none justify-center" />
                    </div>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
