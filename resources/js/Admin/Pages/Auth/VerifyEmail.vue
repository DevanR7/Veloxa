<script setup>
import { computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import GuestLayout from '../../Layouts/GuestLayout.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import Message from 'primevue/message';

const props = defineProps({
    status: {
        type: String,
    },
});

const form = useForm({});

const submit = () => {
    form.post(route('admin.verification.send'));
};

const verificationLinkSent = computed(() => props.status === 'verification-link-sent');
</script>

<template>
    <GuestLayout>
        <Head title="Verifikasi Email" />

        <div class="text-center lg:text-left mb-8">
            <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-blue-50 dark:bg-blue-900/30 border border-blue-100 dark:border-blue-800 text-blue-600 dark:text-blue-400 mb-6 shadow-sm">
                <span class="material-symbols-rounded text-[32px] animate-pulse">mark_email_unread</span>
            </div>
            <h2 class="text-2xl lg:text-3xl font-bold text-gray-900 dark:text-white tracking-tight">Verifikasi Email Anda</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400 mt-3 leading-relaxed text-justify">
                Terima kasih telah mendaftar di <strong>Trois Dinamika Sentosa</strong>. Sebagai langkah pengamanan data ERP, silakan verifikasi alamat email Anda melalui tautan yang baru saja kami kirimkan.
            </p>
        </div>

        <Message v-if="verificationLinkSent" severity="success" :closable="false" class="mb-6 !text-sm border-l-4 border-green-500">
            Tautan verifikasi baru telah dikirimkan ke alamat email yang Anda berikan saat pendaftaran.
        </Message>

        <form @submit.prevent="submit">
            <div class="flex flex-col gap-4">
                <PrimaryButton 
                    type="submit" 
                    class="w-full justify-center !py-3.5 !text-sm shadow-md" 
                    :isLoading="form.processing"
                    label="Kirim Ulang Email Verifikasi"
                >
                    <template #icon>
                        <span class="material-symbols-rounded text-lg mr-2">forward_to_inbox</span>
                    </template>
                </PrimaryButton>

                <div class="flex items-center justify-between mt-4">
                    <Link
                        :href="route('admin.profile.edit')"
                        class="text-xs font-bold text-gray-500 hover:text-blue-600 dark:text-gray-400 dark:hover:text-white transition-colors"
                    >
                        Edit Profil / Email
                    </Link>

                    <Link
                        :href="route('admin.logout')"
                        method="post"
                        as="button"
                        class="text-xs font-bold text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300 transition-colors"
                    >
                        Keluar (Logout)
                    </Link>
                </div>
            </div>
        </form>
    </GuestLayout>
</template>
