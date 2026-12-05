<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PasswordInput from '@/Components/Form/PasswordInput.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import { ShieldAlert, Trash2, Lock, AlertTriangle, FileText, Info } from 'lucide-vue-next';

const confirmingUserDeletion = ref(false);
const deleteForm = useForm({
    password: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;
};

const deleteUser = () => {
    deleteForm.delete(route('admin.profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => (confirmingUserDeletion.value = false),
        onError: () => deleteForm.focus(),
        onFinish: () => deleteForm.reset(),
    });
};

const closeDeleteModal = () => {
    confirmingUserDeletion.value = false;
    deleteForm.reset();
};
</script>

<template>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        
        <!-- KOLOM KIRI (lg:col-span-2): Tindakan Hapus Akun -->
        <div class="lg:col-span-2">
            <CardWrapper class="border border-red-200 dark:border-red-900/60 shadow-sm overflow-hidden">
                <div class="p-5 md:p-6 bg-red-50/50 dark:bg-red-950/20">
                    <div class="flex flex-col sm:flex-row items-start gap-4">
                        <div class="w-12 h-12 rounded-lg bg-red-100 dark:bg-red-900/40 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0 shadow-sm">
                            <ShieldAlert :size="24" />
                        </div>
                        <div class="flex-1 space-y-3">
                            <div>
                                <h3 class="text-base font-bold text-red-900 dark:text-red-300">
                                    Hapus Akun Pengguna Secara Permanen
                                </h3>
                                <p class="text-xs text-red-700/90 dark:text-red-300/80 mt-1 leading-relaxed">
                                    Setelah akun dihapus, sesi aktif Anda akan langsung dihentikan dan seluruh kredensial akses akan dicabut. Anda tidak akan dapat masuk kembali ke sistem ERP dengan akun ini.
                                </p>
                            </div>

                            <div class="pt-2">
                                <PrimaryButton 
                                    label="Hapus Akun Saya" 
                                    :icon="Trash2" 
                                    severity="danger" 
                                    @click="confirmUserDeletion" 
                                    class="!bg-red-600 hover:!bg-red-700 !border-red-600 text-white" 
                                />
                            </div>
                        </div>
                    </div>
                </div>
            </CardWrapper>
        </div>

        <!-- KOLOM KANAN (lg:col-span-1): Integritas Audit Transaksi -->
        <div class="lg:col-span-1 space-y-4">
            <CardWrapper>
                <CardSection title="Ketentuan Jejak Audit" :icon="Info">
                    <div class="space-y-2.5 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                        <p>
                            Sesuai standar kepatuhan audit akuntansi ERP:
                        </p>
                        <div class="p-2.5 bg-gray-50 dark:bg-gray-800/40 border border-gray-150 dark:border-gray-800 rounded-md space-y-1">
                            <strong class="text-gray-800 dark:text-gray-200 block text-[11.5px]">Dokumen Transaksi Historis</strong>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">
                                Dokumen faktur, surat jalan, atau jurnal yang pernah diterbitkan oleh akun ini akan tetap tersimpan utuh demi validitas laporan keuangan perusahaan.
                            </p>
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>
        </div>

        <!-- BottomSheet Konfirmasi Semantik (Rule 4 & 7: 🔴 Danger) -->
        <BottomSheet v-model:visible="confirmingUserDeletion" title="Konfirmasi Penghapusan Akun" maxWidth="32rem">
            <div class="flex flex-col items-center text-center p-4">
                
                <!-- Lingkaran Ikon Bahaya -->
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 ring-8 ring-red-50/50 dark:ring-red-950/20">
                    <Trash2 :size="28" />
                </div>

                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Hapus Akun Anda Secara Permanen?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed mb-5">
                    Tindakan ini tidak dapat dibatalkan. Masukkan kata sandi akun Anda untuk memverifikasi penghapusan permanen.
                </p>

                <!-- Input Sandi Konfirmasi -->
                <div class="w-full text-left space-y-4 mb-4">
                    <PasswordInput 
                        label="Kata Sandi Konfirmasi" 
                        v-model="deleteForm.password" 
                        :showStrengthMeter="false"
                        :errorMessage="deleteForm.errors.password" 
                        placeholder="Ketik kata sandi Anda..." 
                        required 
                        @keyup.enter="deleteUser"
                    />
                </div>

                <!-- Tombol Aksi -->
                <div class="flex items-center justify-center gap-3 mt-4 w-full">
                    <SecondaryButton 
                        label="Batal" 
                        @click="closeDeleteModal" 
                        :disabled="deleteForm.processing" 
                        class="w-full sm:w-auto" 
                    />
                    <PrimaryButton 
                        label="Ya, Hapus Akun" 
                        :icon="Trash2" 
                        severity="danger" 
                        @click="deleteUser" 
                        :isLoading="deleteForm.processing" 
                        class="w-full sm:w-auto !bg-red-600 hover:!bg-red-700 !border-red-600 text-white" 
                    />
                </div>

            </div>
        </BottomSheet>

    </div>
</template>
