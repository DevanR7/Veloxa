<script setup>
import { ref, onMounted, computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import GuestLayout from '../../Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import Message from 'primevue/message';
import InputOtp from 'primevue/inputotp'; // IMPORT PRIMEVUE OTP

const props = defineProps({ email: String });
const page = usePage();
const flashStatus = computed(() => page.props.status || page.props.flash?.status);

const form = useForm({
    email: props.email,
    otp: '',
});

const resendForm = useForm({
    email: props.email,
});

const countdown = ref(60);
const canResend = computed(() => countdown.value === 0);

const startTimer = () => {
    countdown.value = 60;
    const timer = setInterval(() => {
        countdown.value--;
        if (countdown.value <= 0) clearInterval(timer);
    }, 1000);
};

onMounted(() => {
    startTimer();
});

const submitVerify = () => {
    form.clearErrors();
    if (form.otp.length < 6) {
        form.setError('otp', 'Harap masukkan 6 digit kode OTP secara lengkap.');
        return;
    }
    form.post(route('admin.verification.otp.verify'));
};

const resendOtp = () => {
    resendForm.post(route('admin.verification.otp.resend'), {
        onSuccess: () => startTimer(),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Verifikasi OTP" />

        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-blue-50 dark:bg-blue-900/30 border border-blue-100 dark:border-blue-800 text-blue-600 dark:text-blue-400 mb-6 shadow-sm">
                <span class="material-symbols-rounded text-[32px] animate-pulse">dialpad</span>
            </div>
            <h2 class="text-2xl lg:text-3xl font-bold text-gray-900 dark:text-white tracking-tight">Verifikasi Email</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-3 leading-relaxed">
                Kami telah mengirimkan 6-digit kode keamanan ke <strong>{{ email }}</strong>.
            </p>
        </div>

        <Message v-if="flashStatus" severity="success" :closable="false" class="mb-6 !text-sm border-l-4 border-green-500">
            {{ flashStatus }}
        </Message>

        <form @submit.prevent="submitVerify" class="space-y-6">
            
            <div class="flex flex-col items-center justify-center w-full">
                <InputOtp 
                    v-model="form.otp" 
                    :length="6" 
                    integerOnly
                    class="gap-2 sm:gap-3"
                    :pt="{
                        input: {
                            class: 'w-10 h-12 sm:w-12 sm:h-14 text-center text-xl sm:text-2xl font-bold rounded-xl border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-800 text-gray-900 dark:text-white focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all shadow-sm'
                        }
                    }"
                />
                
                <small v-if="form.errors.otp" class="text-red-500 flex items-center justify-center gap-1 mt-3 font-medium">
                    <span class="material-symbols-rounded text-[14px]">error</span> {{ form.errors.otp }}
                </small>
            </div>

            <PrimaryButton 
                type="submit" 
                class="w-full justify-center !py-3.5 !text-sm shadow-md mt-4" 
                :isLoading="form.processing"
                label="Verifikasi Akun"
            />
        </form>

        <div class="mt-8 text-center border-t border-gray-100 dark:border-gray-800 pt-6">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-3">Belum menerima email?</p>
            
            <button 
                @click="resendOtp" 
                :disabled="!canResend || resendForm.processing"
                class="text-sm font-bold transition-colors focus:outline-none"
                :class="!canResend ? 'text-gray-400 cursor-not-allowed' : 'text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300'"
            >
                <span v-if="resendForm.processing" class="animate-pulse">Mengirim...</span>
                <span v-else-if="!canResend">Kirim ulang dalam 00:{{ countdown.toString().padStart(2, '0') }}</span>
                <span v-else class="flex items-center justify-center gap-1">
                    <span class="material-symbols-rounded text-[18px]">refresh</span> Kirim Ulang Kode
                </span>
            </button>
            <small v-if="resendForm.errors.otp" class="block text-red-500 mt-2">{{ resendForm.errors.otp }}</small>
        </div>

    </GuestLayout>
</template>