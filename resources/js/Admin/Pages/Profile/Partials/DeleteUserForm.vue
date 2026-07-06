<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';
import Dialog from 'primevue/dialog';
import { ShieldAlert, Trash2, Lock } from 'lucide-vue-next';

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
    <div>
        <CardWrapper class="border border-red-200 dark:border-red-900 shadow-sm">
            <div class="p-6 bg-red-50/50 dark:bg-red-900/10 rounded-lg">
                <div class="flex items-start gap-4">
                    <div class="p-3 bg-red-100 text-red-600 rounded-lg dark:bg-red-900/50 dark:text-red-400">
                        <ShieldAlert :size="28" />
                    </div>
                    <div class="flex-1">
                        <h3 class="text-lg font-bold text-red-700 dark:text-red-400 mb-1">Hapus Akun Permanen</h3>
                        <p class="text-sm text-red-600/80 dark:text-red-300/80 mb-4 max-w-3xl leading-relaxed">
                            Setelah akun Anda dihapus, semua data profil, foto, dan kredensial akses akan hilang selamanya. Dokumen transaksi (seperti PO atau Faktur) yang sudah mencatat ID Anda tetap akan tersimpan di sistem, namun nama Anda akan ditandai sebagai pengguna yang dihapus.
                        </p>
                        <DangerButton @click="confirmUserDeletion" label="Hapus Akun Saya" />
                    </div>
                </div>
            </div>
        </CardWrapper>

        <Dialog v-model:visible="confirmingUserDeletion" modal header="Konfirmasi Penghapusan Akun" :style="{ width: '32rem' }" :closable="false">
            <div class="space-y-4 pt-2">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Apakah Anda yakin ingin menghapus akun Anda? Proses ini tidak dapat dibatalkan. Masukkan kata sandi Anda untuk memverifikasi tindakan ini.
                </p>

                <TextInput 
                    type="password" 
                    label="Kata Sandi Anda *" 
                    v-model="deleteForm.password" 
                    :leftIcon="Lock"
                    :errorMessage="deleteForm.errors.password" 
                    placeholder="Ketik sandi Anda di sini..."
                    @keyup.enter="deleteUser"
                />
            </div>

            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="closeDeleteModal" />
                    <DangerButton label="Hapus Permanen" :icon="Trash2" @click="deleteUser" :isLoading="deleteForm.processing" />
                </div>
            </template>
        </Dialog>
    </div>
</template>

