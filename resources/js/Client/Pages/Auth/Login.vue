<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import GuestLayout from '../../Layouts/GuestLayout.vue'; 

import TextInput from '@/Components/Form/TextInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';

import Password from 'primevue/password';
import Message from 'primevue/message';
import { useToast } from 'primevue/usetoast';
import { Lock, AlertCircle } from 'lucide-vue-next';

const props = defineProps({
    allow_registration: {
        type: Boolean,
        default: true
    }
});

const page = usePage();
const toast = useToast();
const flashError = computed(() => page.props.flash?.error || page.props.error);
const flashSuccess = computed(() => page.props.flash?.success || page.props.status);
const flashWarning = computed(() => page.props.flash?.warning);

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.clearErrors();

    let hasError = false;
    if (!form.email) {
        form.setError('email', 'Email wajib diisi.');
        hasError = true;
    }
    if (!form.password) {
        form.setError('password', 'Password wajib diisi.');
        hasError = true;
    }

    if (hasError) {
        toast.add({ severity: 'warn', summary: 'Peringatan Form', detail: 'Silakan lengkapi data formulir yang bertanda merah.', life: 5000 });
        return;
    }

    form.post(route('client.login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Log in Klien B2B" />

        <div class="text-center lg:text-left mb-10">
            <h2 class="text-3xl lg:text-4xl font-bold text-gray-900 dark:text-white tracking-tight mb-2">Portal Klien</h2>
            <p class="text-base text-gray-500 dark:text-gray-400">Silakan login menggunakan email terdaftar perusahaan Anda.</p>
        </div>

        <Message v-if="!props.allow_registration" severity="warn" :closable="false" class="mb-6 !text-sm border-l-4 border-yellow-500">
            Pendaftaran klien baru sedang ditutup oleh Admin. Silakan hubungi Customer Service kami jika Anda membutuhkan bantuan pendaftaran.
        </Message>

        <Message v-if="flashError" severity="error" :closable="false" class="mb-6 !text-sm border-l-4 border-red-500">
            {{ flashError }}
        </Message>
        <Message v-if="flashWarning" severity="warn" :closable="false" class="mb-6 !text-sm border-l-4 border-yellow-500">
            {{ flashWarning }}
        </Message>
        <Message v-if="flashSuccess" severity="success" :closable="false" class="mb-6 !text-sm border-l-4 border-green-500">
            {{ flashSuccess }}
        </Message>

        <form @submit.prevent="submit" novalidate class="space-y-6">
            
            <TextInput 
                id="email"
                type="email"
                v-model="form.email"
                label="Alamat Email"
                leftIcon="mail"
                placeholder="email@perusahaananda.com"
                :errorMessage="form.errors.email"
                required
                autofocus
                class="!text-base"
            />

            <div class="flex flex-col gap-1.5 w-full">
                <div class="flex justify-between items-center">
                    <label for="password" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                        Password <span class="text-red-500">*</span>
                    </label>
                    <Link :href="route('client.password.request')" class="text-xs font-semibold text-blue-600 hover:text-blue-500 transition-colors">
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
                    :href="route('client.auth.google')" 
                    v-tooltip.top="'Masuk dengan Akun Google'"
                    class="w-12 h-[46px] flex-shrink-0 flex items-center justify-center rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-transparent hover:bg-gray-50 dark:hover:bg-gray-900 transition-colors shadow-sm focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2"
                    aria-label="Masuk dengan Google"
                >
                    <img src="https://www.svgrepo.com/show/475656/google-color.svg" alt="G" class="w-5 h-5 pointer-events-none">
                </a>

            </div>

            <div v-if="props.allow_registration" class="text-center mt-10 pt-6 border-t border-gray-100 dark:border-gray-800">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Belum menjadi mitra/klien resmi? 
                    <Link :href="route('client.register')" class="font-bold text-blue-600 hover:text-blue-800 hover:underline transition-colors">
                        Daftar Sebagai Klien
                    </Link>
                </p>
            </div>

        </form>
    </GuestLayout>
</template>
