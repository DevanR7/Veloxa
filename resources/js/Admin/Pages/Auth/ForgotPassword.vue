<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import GuestLayout from '../../Layouts/GuestLayout.vue'; 

import TextInput from '@/Components/Form/TextInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import Message from 'primevue/message';

const page = usePage();

// Status sukses dari backend
const status = computed(() => page.props.status || page.props.flash?.status);

const form = useForm({
    email: '',
});

const submit = () => {
    form.clearErrors();

    if (!form.email) {
        form.setError('email', 'Email Address wajib diisi.');
        return;
    }

    form.post(route('admin.password.email'), {
        onSuccess: () => form.reset('email'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Lupa Password" />

        <div class="text-center lg:text-left mb-8">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-900/30 border border-blue-100 dark:border-blue-800 text-blue-600 dark:text-blue-400 mb-5 shadow-sm">
                <span class="material-symbols-rounded text-[26px]">lock_reset</span>
            </div>
            <h2 class="text-2xl lg:text-3xl font-bold text-gray-900 dark:text-white tracking-tight">Lupa Password?</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-2 leading-relaxed">
                Tidak masalah. Masukkan alamat email yang terhubung dengan akun staf Anda, dan kami akan mengirimkan tautan untuk mengatur ulang password.
            </p>
        </div>

        <Message v-if="status" severity="success" :closable="false" class="mb-6 !text-sm border-l-4 border-green-500">
            <span class="font-medium block mb-1">Berhasil Terkirim!</span>
            {{ status }}
        </Message>

        <Message v-if="form.errors.email" severity="error" :closable="false" class="mb-6 !text-sm border-l-4 border-red-500">
            <span class="font-medium block mb-1">Pengiriman Gagal</span>
            {{ form.errors.email }}
        </Message>

        <form @submit.prevent="submit" novalidate class="space-y-6">
            
            <TextInput 
                id="email"
                type="email"
                v-model="form.email"
                label="Email Address"
                leftIcon="mail"
                placeholder="nama@perusahaan.com"
                :errorMessage="form.errors.email ? '' : ''" 
                required
                autofocus
                class="!text-sm"
            />
            <div class="pt-2">
                <PrimaryButton 
                    type="submit" 
                    class="w-full justify-center !py-3 !text-sm shadow-sm" 
                    :isLoading="form.processing"
                    label="Kirim Tautan Reset"
                />
            </div>

            <div class="text-center mt-6">
                <Link :href="route('admin.login')" class="inline-flex items-center text-sm font-bold text-gray-500 hover:text-blue-600 dark:text-gray-400 dark:hover:text-white transition-colors focus:outline-none">
                    <span class="material-symbols-rounded text-[18px] mr-1.5">arrow_back</span>
                    Kembali ke halaman Login
                </Link>
            </div>

        </form>
    </GuestLayout>
</template>