<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import GuestLayout from '../../Layouts/GuestLayout.vue'; 

import TextInput from '@/Components/Form/TextInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import AdminTermsContent from '@/Admin/Components/Auth/AdminTermsContent.vue';
import { Lock, AlertCircle, KeyRound, Info, ChevronsDown, ShieldCheck } from 'lucide-vue-next';

import Password from 'primevue/password';
import Message from 'primevue/message';
import Dialog from 'primevue/dialog';
import Checkbox from 'primevue/checkbox';

const props = defineProps({
    recaptchaSiteKey: {
        type: String,
        required: true
    }
});

const page = usePage();
const flashError = computed(() => page.props.flash?.error || page.props.error);

const form = useForm({
    full_name: '',
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
    'g-recaptcha-response': '', 
    terms: false, // Menambahkan field persetujuan terms
});

// ==========================================
// LOGIKA RECAPTCHA
// ==========================================
const recaptchaContainer = ref(null);

const renderReCaptcha = () => {
    if (!recaptchaContainer.value) return;
    window.grecaptcha.render(recaptchaContainer.value, {
        sitekey: props.recaptchaSiteKey,
        theme: document.documentElement.classList.contains('dark') ? 'dark' : 'light',
        callback: (response) => {
            form['g-recaptcha-response'] = response;
            form.clearErrors('g-recaptcha-response');
        },
        'expired-callback': () => {
            form['g-recaptcha-response'] = '';
        }
    });
};

onMounted(() => {
    window.onRecaptchaLoadCallback = () => { renderReCaptcha(); };
    if (window.grecaptcha && window.grecaptcha.render) {
        renderReCaptcha();
    } else {
        const script = document.createElement('script');
        script.src = 'https://www.google.com/recaptcha/api.js?onload=onRecaptchaLoadCallback&render=explicit';
        script.async = true;
        script.defer = true;
        document.head.appendChild(script);
    }
});

onUnmounted(() => {
    delete window.onRecaptchaLoadCallback;
});

// =========================================================
// LOGIKA STRICT TERMS & CONDITIONS
// =========================================================
const isTermsVisible = ref(false);
const hasScrolledToBottom = ref(false);
const isTermsUnlocked = ref(false); // Kunci utama interaksi

const checkScroll = (e) => {
    const { scrollTop, scrollHeight, clientHeight } = e.target;
    // Deteksi jika user sudah scroll sampai 95% ke bawah
    if (scrollTop + clientHeight >= scrollHeight - 10) {
        hasScrolledToBottom.value = true;
    }
};

const acceptTerms = () => {
    isTermsUnlocked.value = true; // Buka kunci checkbox di form utama
    form.terms = true;            // Otomatis centang
    isTermsVisible.value = false; // Tutup modal
    form.clearErrors('terms');
};

// ==========================================
// LOGIKA SUBMIT FORM
// ==========================================
const submit = () => {
    form.clearErrors();

    let hasError = false;
    if (!form.full_name) { form.setError('full_name', 'Nama lengkap wajib diisi.'); hasError = true; }
    if (!form.username) { form.setError('username', 'Username wajib diisi.'); hasError = true; }
    if (!form.email) { form.setError('email', 'Email wajib diisi.'); hasError = true; }
    if (!form.password) { form.setError('password', 'Password wajib diisi.'); hasError = true; }
    if (!form.password_confirmation) { form.setError('password_confirmation', 'Konfirmasi password wajib diisi.'); hasError = true; }
    if (form.password && form.password_confirmation && form.password !== form.password_confirmation) {
        form.setError('password_confirmation', 'Konfirmasi password tidak cocok.');
        hasError = true;
    }
    if (!form['g-recaptcha-response']) {
        form.setError('g-recaptcha-response', 'Silakan selesaikan validasi keamanan CAPTCHA.');
        hasError = true;
    }
    if (!form.terms) {
        form.setError('terms', 'Anda wajib membaca dan menyetujui kebijakan sistem.');
        hasError = true;
    }

    if (hasError) return;

    form.post(route('admin.register'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
        onError: () => {
            if (window.grecaptcha) window.grecaptcha.reset();
            form['g-recaptcha-response'] = '';
        }
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Pendaftaran Akun" />

        <div class="text-center lg:text-left mb-8">
            <h2 class="text-2xl lg:text-3xl font-bold text-gray-900 dark:text-white tracking-tight mb-2">Pendaftaran Akun</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">Daftar sebagai Sales. Akun Anda membutuhkan persetujuan Admin sebelum dapat digunakan.</p>
        </div>

        <Message v-if="flashError" severity="error" :closable="false" class="mb-6 !text-sm border-l-4 border-red-500">
            {{ flashError }}
        </Message>

        <form @submit.prevent="submit" novalidate class="space-y-5">
            
            <TextInput id="full_name" v-model="form.full_name" label="Nama Lengkap" leftIcon="badge" placeholder="Contoh: Budi Santoso" :errorMessage="form.errors.full_name" required autofocus class="!text-sm" />
            <TextInput id="username" v-model="form.username" label="Username" leftIcon="person" placeholder="Masukkan username" :errorMessage="form.errors.username" required class="!text-sm" />
            <TextInput id="email" type="email" v-model="form.email" label="Email Address" leftIcon="mail" placeholder="nama@email.com" :errorMessage="form.errors.email" required class="!text-sm" />

            <div class="flex flex-col gap-1.5 w-full">
                <label for="password" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Password <span class="text-red-500">*</span>
                </label>
                <div class="relative w-full">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 z-10 flex items-center pointer-events-none">
                        <div class="flex items-center border-r border-gray-200 dark:border-gray-700 pr-2.5 py-0.5">
                            <Lock :size="20" class="text-gray-400 dark:text-gray-500" />
                        </div>
                    </span>
                    <Password v-model="form.password" inputId="password" :feedback="true" toggleMask :invalid="!!form.errors.password" placeholder="••••••••" required fluid class="w-full" inputClass="!pl-12 !text-sm" />
                </div>
                <small v-if="form.errors.password" class="text-red-500 flex items-center gap-1 mt-1">
                    <AlertCircle :size="14" class="shrink-0" /> {{ form.errors.password }}
                </small>
            </div>

            <div class="flex flex-col gap-1.5 w-full">
                <label for="password_confirmation" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                    Konfirmasi Password <span class="text-red-500">*</span>
                </label>
                <div class="relative w-full">
                    <span class="absolute left-3 top-1/2 -translate-y-1/2 z-10 flex items-center pointer-events-none">
                        <div class="flex items-center border-r border-gray-200 dark:border-gray-700 pr-2.5 py-0.5">
                            <KeyRound :size="20" class="text-gray-400 dark:text-gray-500" />
                        </div>
                    </span>
                    <Password v-model="form.password_confirmation" inputId="password_confirmation" :feedback="false" toggleMask :invalid="!!form.errors.password_confirmation" placeholder="••••••••" required fluid class="w-full" inputClass="!pl-12 !text-sm" />
                </div>
                <small v-if="form.errors.password_confirmation" class="text-red-500 flex items-center gap-1 mt-1">
                    <AlertCircle :size="14" class="shrink-0" /> {{ form.errors.password_confirmation }}
                </small>
            </div>

            <div class="pt-2">
                <div ref="recaptchaContainer" class="min-h-[78px]"></div>
                <small v-if="form.errors['g-recaptcha-response']" class="text-red-500 flex items-center gap-1 mt-1 font-medium">
                    <AlertCircle :size="14" class="shrink-0" /> {{ form.errors['g-recaptcha-response'] }}
                </small>
            </div>

            <div class="pt-3">
                <div class="flex items-start gap-3 p-3 rounded-lg transition-colors" :class="!isTermsUnlocked ? 'bg-gray-50 dark:bg-gray-900/50 opacity-60' : 'bg-blue-50/30 dark:bg-blue-900/10'">
                    <Checkbox 
                        v-model="form.terms" 
                        inputId="terms" 
                        :binary="true" 
                        :disabled="!isTermsUnlocked"
                        :invalid="!!form.errors.terms" 
                        class="mt-0.5" 
                    />
                    <label for="terms" class="text-xs sm:text-sm text-gray-600 dark:text-gray-400 leading-relaxed select-none" :class="!isTermsUnlocked ? 'cursor-not-allowed' : 'cursor-pointer'">
                        Saya telah membaca dan menyetujui seluruh 
                        <button type="button" @click.prevent="isTermsVisible = true" class="font-bold text-blue-600 hover:underline dark:text-blue-400 focus:outline-none">
                            Kebijakan Penggunaan Sistem ERP
                        </button>.
                    </label>
                </div>
                <small v-if="form.errors.terms" class="text-red-500 flex items-center gap-1 mt-1.5 font-medium px-1">
                    <AlertCircle :size="14" class="shrink-0" /> {{ form.errors.terms }}
                </small>
            </div>

            <div class="flex items-center gap-3 pt-4">
                <PrimaryButton type="submit" class="flex-1 justify-center !py-3 !text-sm shadow-sm" :isLoading="form.processing" label="Daftar" />

                <div class="h-10 w-px bg-gray-200 dark:bg-gray-700"></div>

                <a 
                    :href="route('admin.auth.google')" 
                    v-tooltip.top="'Daftar dengan Akun Google Perusahaan'"
                    class="w-12 h-[46px] flex-shrink-0 flex items-center justify-center rounded-lg border border-gray-200 dark:border-gray-700 bg-white dark:bg-transparent hover:bg-gray-50 dark:hover:bg-gray-900 transition-colors shadow-sm focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2"
                    aria-label="Daftar dengan Google"
                >
                    <img src="https://www.svgrepo.com/show/475656/google-color.svg" alt="G" class="w-5 h-5 pointer-events-none">
                </a>
            </div>

            <div class="text-center mt-6 border-t border-gray-100 dark:border-gray-800 pt-6">
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Sudah memiliki akun? 
                    <Link :href="route('admin.login')" class="font-bold text-blue-600 hover:text-blue-800 hover:underline transition-colors">Masuk di sini</Link>
                </p>
            </div>
        </form>

        <Dialog v-model:visible="isTermsVisible" modal header="Kebijakan Penggunaan Sistem ERP Internal" :style="{ width: '50rem' }" :breakpoints="{ '1199px': '75vw', '575px': '95vw' }">
            <div class="bg-blue-50 dark:bg-blue-900/20 text-blue-800 dark:text-blue-300 p-4 rounded-lg mb-4 text-xs sm:text-sm border border-blue-200 dark:border-blue-800 flex items-start gap-3">
                <Info :size="20" class="text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" />
                <p>Akses tombol persetujuan akan terbuka secara otomatis setelah Anda membaca dokumen ini hingga bagian akhir.</p>
            </div>

            <div class="max-h-[45vh] overflow-y-auto custom-scrollbar p-5 bg-white dark:bg-gray-950 border border-gray-200 dark:border-gray-700 rounded-lg shadow-inner text-sm leading-relaxed" @scroll="checkScroll">
                <AdminTermsContent />
            </div>

            <template #footer>
                <div class="flex justify-end gap-3 mt-4">
                    <PrimaryButton type="button" label="Tutup" severity="secondary" outlined @click="isTermsVisible = false" class="!text-gray-500" />
                    
                    <PrimaryButton 
                        type="button" 
                        @click="acceptTerms"
                        :disabled="!hasScrolledToBottom"
                        :class="!hasScrolledToBottom ? 'opacity-40 grayscale cursor-not-allowed' : 'shadow-lg'"
                        :label="!hasScrolledToBottom ? 'Harap baca hingga selesai' : 'Saya Setuju & Mengerti'"
                    >
                        <template #icon>
                            <ChevronsDown v-if="!hasScrolledToBottom" :size="18" class="mr-2 animate-bounce" />
                            <ShieldCheck v-else :size="18" class="mr-2" />
                        </template>
                    </PrimaryButton>
                </div>
            </template>
        </Dialog>

    </GuestLayout>
</template>

