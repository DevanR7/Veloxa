<script setup>
import { computed } from 'vue';
import { useForm } from '@inertiajs/vue3';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PasswordInput from '@/Components/Form/PasswordInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import { Lock, KeyRound, ShieldCheck, CheckCircle2, Info, ShieldAlert } from 'lucide-vue-next';

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

// Deteksi ketidakcocokan password secara real-time
const isPasswordMismatch = computed(() => {
    return form.password_confirmation.length > 0 && form.password !== form.password_confirmation;
});

const updatePassword = () => {
    form.clearErrors();
    
    let hasError = false;
    if (isPasswordMismatch.value) {
        form.setError('password_confirmation', 'Konfirmasi kata sandi tidak cocok.');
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
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        
        <!-- KOLOM KIRI (lg:col-span-2): Formulir Kata Sandi -->
        <div class="lg:col-span-2">
            <CardWrapper>
                <CardSection title="Keamanan Kata Sandi" :icon="Lock">
                    <form @submit.prevent="updatePassword" class="space-y-5">
                        
                        <!-- Kata Sandi Saat Ini -->
                        <PasswordInput 
                            label="Kata Sandi Saat Ini" 
                            v-model="form.current_password" 
                            :showStrengthMeter="false"
                            :errorMessage="form.errors.current_password" 
                            placeholder="Masukkan kata sandi lama Anda..." 
                            required 
                        />

                        <!-- Kata Sandi Baru -->
                        <PasswordInput 
                            label="Kata Sandi Baru" 
                            v-model="form.password" 
                            :showStrengthMeter="true"
                            :errorMessage="form.errors.password" 
                            placeholder="Minimal 8 karakter kombinasi..." 
                            required 
                        />

                        <!-- Konfirmasi Kata Sandi Baru -->
                        <PasswordInput 
                            label="Konfirmasi Kata Sandi Baru" 
                            v-model="form.password_confirmation" 
                            :showStrengthMeter="false"
                            :errorMessage="isPasswordMismatch ? 'Konfirmasi kata sandi tidak cocok.' : form.errors.password_confirmation" 
                            placeholder="Ulangi kata sandi baru Anda..." 
                            required 
                        />

                        <div class="flex items-center justify-between gap-4 border-t border-gray-150 dark:border-gray-800 pt-5 mt-6">
                            <p v-if="form.recentlySuccessful" class="text-xs text-emerald-600 dark:text-emerald-400 font-bold inline-flex items-center gap-1.5">
                                <CheckCircle2 :size="16" /> Kata sandi berhasil diperbarui.
                            </p>
                            <span v-else class="text-xs text-gray-500 dark:text-gray-400">
                                Jangan pernah membagikan kata sandi akun Anda kepada siapapun.
                            </span>

                            <PrimaryButton 
                                type="submit" 
                                :icon="KeyRound" 
                                label="Perbarui Sandi" 
                                :isLoading="form.processing" 
                            />
                        </div>
                    </form>
                </CardSection>
            </CardWrapper>
        </div>

        <!-- KOLOM KANAN (lg:col-span-1): Panduan Keamanan Kredensial -->
        <div class="lg:col-span-1 space-y-5">
            
            <!-- Card 1: Rekomendasi Kata Sandi Kuat -->
            <CardWrapper>
                <CardSection title="Kriteria Sandi Kuat" :icon="ShieldCheck">
                    <div class="space-y-2.5 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                        <p class="text-gray-500 dark:text-gray-400">
                            Untuk melindungi akun Anda dari potensi akses ilegal, pastikan kata sandi memenuhi kriteria:
                        </p>
                        <ul class="space-y-1.5 text-[11.5px] pl-1">
                            <li class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                <span>Panjang minimal 8 karakter (disarankan 12+)</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                <span>Kombinasi huruf besar (A-Z) & kecil (a-z)</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                <span>Memuat angka (0-9) dan simbol (@, #, $, dll)</span>
                            </li>
                            <li class="flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 shrink-0"></span>
                                <span>Bukan tanggal lahir atau nama anggota keluarga</span>
                            </li>
                        </ul>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Card 2: Kebijakan Keamanan Akun ERP -->
            <CardWrapper>
                <CardSection title="Kebijakan Keamanan" :icon="Info">
                    <div class="space-y-2.5 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                        <div class="p-2.5 bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/60 rounded-md">
                            <strong class="text-amber-800 dark:text-amber-300 block mb-1 text-[11.5px]">Rotasi Berkala</strong>
                            <p class="text-[11px]">
                                Pengguna dengan hak akses Administrator dan Finansial disarankan melakukan rotasi kata sandi minimal setiap 90 hari sekali demi menjaga keamanan audit perusahaan.
                            </p>
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>

        </div>

    </div>
</template>
