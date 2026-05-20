<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import GuestLayout from '../../Layouts/GuestLayout.vue'; 

import TextInput from '@/Components/Form/TextInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';

import Password from 'primevue/password';
import Message from 'primevue/message';

const props = defineProps({
    email: { type: String, required: true },
    token: { type: String, required: true },
    username: { type: String, default: '' },
});

const page = usePage();
const flashError = computed(() => page.props.flash?.error || page.props.error);

const showUsername = ref(false);

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

// Deteksi kecocokan password secara real-time
const isPasswordMismatch = computed(() => {
    return form.password_confirmation.length > 0 && form.password !== form.password_confirmation;
});

const submit = () => {
    form.clearErrors();

    let hasError = false;
    if (!form.password) { form.setError('password', 'Password Baru wajib diisi.'); hasError = true; }
    if (!form.password_confirmation) { form.setError('password_confirmation', 'Konfirmasi Password wajib diisi.'); hasError = true; }
    if (isPasswordMismatch.value) {
        form.setError('password_confirmation', 'Konfirmasi password tidak cocok.');
        hasError = true;
    }

    if (hasError) return;

    form.post(route('admin.password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Reset Password" />

        <div class="text-center lg:text-left mb-8">
            <div class="inline-flex items-center justify-center w-12 h-12 rounded-xl bg-blue-50 dark:bg-blue-900/30 border border-blue-100 dark:border-blue-800 text-blue-600 dark:text-blue-400 mb-5 shadow-sm">
                <span class="material-symbols-rounded text-[26px]">vpn_key</span>
            </div>
            <h2 class="text-2xl lg:text-3xl font-bold text-gray-900 dark:text-white tracking-tight">Buat Password Baru</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-2 leading-relaxed">
                Hampir selesai! Silakan buat password baru yang kuat untuk mengamankan kembali akun staf Anda.
            </p>
        </div>

        <Message v-if="form.errors.email || flashError" severity="error" :closable="false" class="mb-6 !text-sm border-l-4 border-red-500">
            <span class="font-bold block mb-1">Permintaan Ditolak</span>
            {{ form.errors.email || flashError }}
        </Message>

        <form @submit.prevent="submit" novalidate class="space-y-6">
            
            <div class="space-y-4">
                
                <div>
                    <TextInput 
                        id="email"
                        type="email"
                        v-model="form.email"
                        label="Email Terdaftar"
                        leftIcon="lock_person"
                        :errorMessage="''" 
                        required
                        readonly
                        class="!text-sm opacity-80 cursor-not-allowed pointer-events-none"
                    />
                </div>

                <div>
                    <label class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-300">
                        Username Terkait
                    </label>
                    <div class="relative flex items-center rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-100 dark:bg-gray-800/50 shadow-sm overflow-hidden opacity-90 transition-colors focus-within:border-blue-500 dark:focus-within:border-blue-500">
                        <div class="flex items-center justify-center pl-3 pr-2.5 text-gray-400 dark:text-gray-500">
                            <span class="material-symbols-rounded text-[20px]">badge</span>
                        </div>
                        <div class="h-5 w-px bg-gray-200 dark:bg-gray-700"></div>
                        
                        <input 
                            type="text" 
                            :value="showUsername ? username : '••••••••'" 
                            readonly 
                            class="block w-full border-0 bg-transparent py-2.5 px-3 text-sm text-gray-700 dark:text-gray-300 focus:ring-0 cursor-default select-none tracking-wide"
                        >
                        
                        <button 
                            type="button" 
                            @click="showUsername = !showUsername" 
                            class="flex items-center justify-center pr-3 pl-2 text-gray-400 hover:text-blue-600 dark:hover:text-blue-400 transition-colors focus:outline-none"
                        >
                            <span class="material-symbols-rounded text-[18px]">{{ showUsername ? 'visibility_off' : 'visibility' }}</span>
                        </button>
                    </div>
                </div>

            </div>

            <div class="flex flex-col gap-1.5 w-full border-t border-gray-100 dark:border-gray-800 pt-5">
                <label for="password" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Password Baru <span class="text-red-500">*</span>
                </label>
                
                <div class="relative w-full">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 z-10 flex items-center pointer-events-none">
                        <div class="flex items-center border-r border-gray-200 dark:border-gray-700 pr-2.5 py-0.5">
                            <i class="material-symbols-rounded text-[20px] leading-none text-gray-400 dark:text-gray-500">lock</i>
                        </div>
                    </span>
                    <Password 
                        v-model="form.password" 
                        inputId="password" 
                        :feedback="true" 
                        toggleMask 
                        :invalid="!!form.errors.password" 
                        placeholder="Minimal 8 karakter" 
                        required 
                        autofocus
                        fluid 
                        class="w-full"
                        inputClass="!pl-12 !text-sm" 
                    />
                </div>
                <small v-if="form.errors.password" class="text-red-500 flex items-center gap-1 mt-1 font-medium">
                    <i class="material-symbols-rounded text-[14px] leading-none">error</i> {{ form.errors.password }}
                </small>
            </div>

            <div class="flex flex-col gap-1.5 w-full">
                <label for="password_confirmation" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Konfirmasi Password Baru <span class="text-red-500">*</span>
                </label>
                
                <div class="relative w-full">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 z-10 flex items-center pointer-events-none">
                        <div class="flex items-center border-r border-gray-200 dark:border-gray-700 pr-2.5 py-0.5">
                            <i class="material-symbols-rounded text-[20px] leading-none text-gray-400 dark:text-gray-500">lock_reset</i>
                        </div>
                    </span>
                    <Password 
                        v-model="form.password_confirmation" 
                        inputId="password_confirmation" 
                        :feedback="false" 
                        toggleMask 
                        :invalid="!!form.errors.password_confirmation || isPasswordMismatch" 
                        placeholder="Ulangi password baru" 
                        required 
                        fluid 
                        class="w-full"
                        inputClass="!pl-12 !text-sm" 
                    />
                </div>

                <small v-if="isPasswordMismatch" class="text-red-500 flex items-center gap-1 mt-1 font-medium transition-all">
                    <span class="material-symbols-rounded text-[15px] leading-none">close</span> Password tidak cocok!
                </small>
                <small v-else-if="form.errors.password_confirmation" class="text-red-500 flex items-center gap-1 mt-1 font-medium">
                    <span class="material-symbols-rounded text-[14px] leading-none">error</span> {{ form.errors.password_confirmation }}
                </small>
            </div>

            <div class="pt-2">
                <PrimaryButton 
                    type="submit" 
                    class="w-full justify-center !py-3 !text-sm shadow-sm" 
                    :isLoading="form.processing"
                    label="Simpan & Lanjutkan"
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