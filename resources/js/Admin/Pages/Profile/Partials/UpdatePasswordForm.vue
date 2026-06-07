<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import Password from 'primevue/password';
import { Lock, Save, KeyRound, AlertCircle, X } from 'lucide-vue-next';

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

// Deteksi kecocokan password secara real-time
const isPasswordMismatch = computed(() => {
    return form.password_confirmation.length > 0 && form.password !== form.password_confirmation;
});

const updatePassword = () => {
    form.clearErrors();
    
    let hasError = false;
    if (isPasswordMismatch.value) {
        form.setError('password_confirmation', 'Konfirmasi password tidak cocok.');
        hasError = true;
    }
    if (hasError) return;

    form.put(route('admin.profile.password.update'), {
        preserveScroll: true,
        onSuccess: () => form.reset(),
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
            }
            if (form.errors.current_password) {
                form.reset('current_password');
            }
        },
    });
};
</script>

<template>
    <CardWrapper>
        <CardSection title="Keamanan Kata Sandi" :icon="Lock">
            <form @submit.prevent="updatePassword" class="space-y-6">
                <div class="max-w-xl space-y-5">
                    
                    <!-- Password Lama -->
                    <div class="flex flex-col gap-1.5 w-full">
                        <label for="current_password" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Kata Sandi Saat Ini <span class="text-red-500">*</span>
                        </label>
                        <div class="relative w-full">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 z-10 flex items-center pointer-events-none">
                                <div class="flex items-center border-r border-gray-200 dark:border-gray-700 pr-2.5 py-0.5">
                                    <Lock :size="20" class="text-gray-400 dark:text-gray-500" />
                                </div>
                            </span>
                            <Password 
                                v-model="form.current_password" 
                                inputId="current_password" 
                                :feedback="false" 
                                toggleMask 
                                :invalid="!!form.errors.current_password" 
                                placeholder="Masukkan kata sandi lama Anda" 
                                required 
                                fluid 
                                class="w-full"
                                inputClass="!pl-12 !text-sm" 
                            />
                        </div>
                        <small v-if="form.errors.current_password" class="text-red-500 flex items-center gap-1 mt-1 font-medium">
                            <AlertCircle :size="14" class="shrink-0" /> {{ form.errors.current_password }}
                        </small>
                    </div>

                    <!-- Password Baru -->
                    <div class="flex flex-col gap-1.5 w-full">
                        <label for="password" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Kata Sandi Baru <span class="text-red-500">*</span>
                        </label>
                        <div class="relative w-full">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 z-10 flex items-center pointer-events-none">
                                <div class="flex items-center border-r border-gray-200 dark:border-gray-700 pr-2.5 py-0.5">
                                    <KeyRound :size="20" class="text-gray-400 dark:text-gray-500" />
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
                                fluid 
                                class="w-full"
                                inputClass="!pl-12 !text-sm" 
                            />
                        </div>
                        <small v-if="form.errors.password" class="text-red-500 flex items-center gap-1 mt-1 font-medium">
                            <AlertCircle :size="14" class="shrink-0" /> {{ form.errors.password }}
                        </small>
                    </div>

                    <!-- Konfirmasi Password Baru -->
                    <div class="flex flex-col gap-1.5 w-full">
                        <label for="password_confirmation" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                            Konfirmasi Kata Sandi Baru <span class="text-red-500">*</span>
                        </label>
                        <div class="relative w-full">
                            <span class="absolute left-3 top-1/2 -translate-y-1/2 z-10 flex items-center pointer-events-none">
                                <div class="flex items-center border-r border-gray-200 dark:border-gray-700 pr-2.5 py-0.5">
                                    <KeyRound :size="20" class="text-gray-400 dark:text-gray-500" />
                                </div>
                            </span>
                            <Password 
                                v-model="form.password_confirmation" 
                                inputId="password_confirmation" 
                                :feedback="false" 
                                toggleMask 
                                :invalid="!!form.errors.password_confirmation || isPasswordMismatch" 
                                placeholder="Ulangi kata sandi baru" 
                                required 
                                fluid 
                                class="w-full"
                                inputClass="!pl-12 !text-sm" 
                            />
                        </div>
                        <small v-if="isPasswordMismatch" class="text-red-500 flex items-center gap-1 mt-1 font-medium transition-all">
                            <X :size="15" class="shrink-0" /> Password tidak cocok!
                        </small>
                        <small v-else-if="form.errors.password_confirmation" class="text-red-500 flex items-center gap-1 mt-1 font-medium">
                            <AlertCircle :size="14" class="shrink-0" /> {{ form.errors.password_confirmation }}
                        </small>
                    </div>

                </div>

                <div class="flex items-center gap-4 border-t border-gray-100 dark:border-gray-800 pt-4 max-w-xl">
                    <PrimaryButton type="submit" :icon="Save" label="Perbarui Sandi" :isLoading="form.processing" />
                    <p v-if="form.recentlySuccessful" class="text-sm text-green-600 dark:text-green-400 font-bold transition ease-in-out">Sandi Berhasil Diubah.</p>
                </div>
            </form>
        </CardSection>
    </CardWrapper>
</template>
