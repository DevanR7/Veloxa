<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import GuestLayout from '../../Layouts/GuestLayout.vue'; 

import TextInput from '@/Components/Form/TextInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';

import Password from 'primevue/password';
import Message from 'primevue/message';
import Button from 'primevue/button';
import { useToast } from 'primevue/usetoast';
import { Lock, AlertCircle, Building2 } from 'lucide-vue-next';

const page = usePage();
const toast = useToast();
const flashError = computed(() => page.props.flash?.error || page.props.error);
const flashSuccess = computed(() => page.props.flash?.success || page.props.status);

const form = useForm({
    username: '',
    password: '',
    remember: false,
});

const submit = () => {
    // 1. Bersihkan error sebelumnya
    form.clearErrors();

    // 2. Validasi Client-Side (Agar instan seperti standar PrimeVue)
    let hasError = false;
    if (!form.username) {
        form.setError('username', 'Username wajib diisi.');
        hasError = true;
    }
    if (!form.password) {
        form.setError('password', 'Password wajib diisi.');
        hasError = true;
    }

    // Jika ada yang kosong, hentikan proses (jangan kirim ke backend)
    if (hasError) {
        toast.add({ severity: 'warn', summary: 'Peringatan Form', detail: 'Silakan lengkapi data formulir yang bertanda merah.', life: 5000 });
        return;
    }

    // 3. Jika aman, kirim ke backend Laravel
    form.post(route('admin.login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Log in Admin" />

        <div class="text-center lg:text-left mb-10">
            <h2 class="text-3xl lg:text-4xl font-bold text-gray-900 dark:text-white tracking-tight mb-2">Selamat Datang</h2>
            <p class="text-base text-gray-500 dark:text-gray-400">Silakan login menggunakan akun staf Anda.</p>
        </div>

        <Message v-if="flashError" severity="error" :closable="false" class="mb-6 !text-sm border-l-4 border-red-500">
            {{ flashError }}
        </Message>
        <Message v-if="flashSuccess" severity="success" :closable="false" class="mb-6 !text-sm border-l-4 border-green-500">
            {{ flashSuccess }}
        </Message>

        <form @submit.prevent="submit" novalidate class="space-y-6">
            
            <TextInput 
                id="username"
                v-model="form.username"
                label="Username"
                leftIcon="person"
                placeholder="Masukkan username Anda"
                :errorMessage="form.errors.username"
                required
                autofocus
                class="!text-base"
            />

            <div class="flex flex-col gap-1.5 w-full">
                <div class="flex justify-between items-center">
                    <label for="password" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                        Password <span class="text-red-500">*</span>
                    </label>
                    <Link :href="route('admin.password.request')" class="text-xs font-semibold text-blue-600 hover:text-blue-500 transition-colors">
                        Lupa password?
                    </Link>
                </div>
                
                <div class="relative w-full">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 z-10 flex items-center pointer-events-none">
                        <div class="flex items-center border-r border-gray-200 dark:border-gray-700 pr-2.5 py-0.5">
                            <Lock :size="20" class="text-gray-400 dark:text-gray-500" />
                        </div>
                    </span>
                    
                    <Password 
                        v-model="form.password" 
                        inputId="password" 
                        :feedback="false" 
                        toggleMask 
                        :invalid="!!form.errors.password" 
                        placeholder="••••••••" 
                        required 
                        fluid 
                        class="w-full"
                        inputClass="!pl-12 !text-base" 
                    />
                </div>
                
                <small v-if="form.errors.password" class="text-red-500 flex items-center gap-1 mt-1">
                    <AlertCircle :size="14" class="shrink-0" /> {{ form.errors.password }}
                </small>
            </div>

            <div class="pt-1">
                <CheckboxInput 
                    v-model="form.remember" 
                    label="Ingat perangkat ini" 
                />
            </div>

            <div class="flex items-center gap-3 pt-3">
                
                <PrimaryButton 
                    type="submit" 
                    label="Masuk ke Portal" 
                    :isLoading="form.processing" 
                    class="flex-1 justify-center !py-3 !text-sm shadow-sm" 
                />

                <div class="h-10 w-px bg-gray-200 dark:bg-gray-700"></div>

                <a 
                    :href="route('admin.auth.google')" 
                    v-tooltip.top="'Gunakan Akun Google Perusahaan'"
                    class="w-12 h-[46px] flex-shrink-0 flex items-center justify-center rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-transparent hover:bg-gray-50 dark:hover:bg-gray-900 transition-colors shadow-sm focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2"
                    aria-label="Masuk dengan Google"
                >
                    <img src="https://www.svgrepo.com/show/475656/google-color.svg" alt="G" class="w-5 h-5 pointer-events-none">
                </a>

            </div>

            <div class="text-center mt-8 pt-6 border-t border-gray-100 dark:border-gray-800 space-y-4">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Belum memiliki akun staf? 
                    <Link :href="route('admin.register')" class="font-bold text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 hover:underline transition-colors">
                        Daftar Akses
                    </Link>
                </p>

                <div class="pt-2">
                    <a 
                        :href="route('client.login')" 
                        class="inline-flex items-center justify-center gap-2 w-full px-4 py-2.5 text-sm font-semibold text-gray-700 dark:text-gray-200 bg-gray-50 dark:bg-gray-800/80 hover:bg-gray-100 dark:hover:bg-gray-700/80 rounded-lg border border-gray-200 dark:border-gray-700 transition-all shadow-sm group"
                    >
                        <Building2 :size="18" class="text-blue-600 dark:text-blue-400 group-hover:scale-110 transition-transform" />
                        <span>Ke Portal Klien / Customer B2B</span>
                    </a>
                </div>
            </div>

        </form>
    </GuestLayout>
</template>
