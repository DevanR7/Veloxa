<script setup>
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import PasswordInput from '@/Components/Form/PasswordInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import { Plus, Trash2, KeyRound, User, Mail, Building2, RefreshCw, Copy, Check } from 'lucide-vue-next';

const props = defineProps({
    clientUser: Object,
    clients: Array
});

// Convert existing pivot data into form array
const initialClients = props.clientUser.clients.map(client => ({
    client_id: client.client_id,
    role: client.pivot.role || 'staff'
}));

const form = useForm({
    name: props.clientUser.name,
    email: props.clientUser.email,
    password: '',
    password_confirmation: '',
    clients: initialClients
});

const generatedPasswordNotice = ref('');
const isCopied = ref(false);

const generatePassword = () => {
    const chars = "abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%";
    let generated = "Veloxa@";
    for (let i = 0; i < 6; i++) {
        generated += chars.charAt(Math.floor(Math.random() * chars.length));
    }
    form.password = generated;
    form.password_confirmation = generated;
    generatedPasswordNotice.value = generated;
    isCopied.value = false;
};

const copyGeneratedPassword = () => {
    if (!generatedPasswordNotice.value) return;
    navigator.clipboard.writeText(generatedPasswordNotice.value).then(() => {
        isCopied.value = true;
        setTimeout(() => isCopied.value = false, 2000);
    });
};

const isPasswordMismatch = computed(() => {
    if (form.password || form.password_confirmation) {
        return form.password !== form.password_confirmation;
    }
    return false;
});

const clientOptions = computed(() => 
    props.clients.map(c => ({ label: c.client_name, value: c.client_id }))
);

const roleOptions = [
    { label: 'Admin Perusahaan', value: 'admin' },
    { label: 'Staff Biasa', value: 'staff' }
];

const addClientAccess = () => {
    form.clients.push({ client_id: '', role: 'staff' });
};

const removeClientAccess = (index) => {
    form.clients.splice(index, 1);
};

const submit = () => {
    if (isPasswordMismatch.value) return;
    form.put(route('admin.client-users.update', props.clientUser.client_user_id));
};
</script>

<template>
    <Head :title="`Edit Akun Portal: ${clientUser.name}`" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Akun Portal Klien" :subtitle="`Memperbarui profil, kredensial, dan hak akses untuk ${clientUser.name}`">
            <BackButton :href="route('admin.client-users.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-12 space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Section 1: Kredensial Login -->
                <CardWrapper>
                    <CardSection title="Kredensial Login" :icon="KeyRound">
                        <p class="text-xs text-gray-500 mb-4 leading-relaxed">
                            Informasi login pengguna. Biarkan kolom Kata Sandi kosong jika Anda tidak ingin mengubah password akun ini.
                        </p>
                        <div class="space-y-4">
                            <TextInput 
                                label="Nama Lengkap *" 
                                v-model="form.name" 
                                :leftIcon="User" 
                                required 
                                :errorMessage="form.errors.name" 
                            />
                            
                            <TextInput 
                                label="Email Login *" 
                                type="email" 
                                v-model="form.email" 
                                :leftIcon="Mail" 
                                required 
                                :errorMessage="form.errors.email" 
                            />
                            
                            <!-- Input Password Baru -->
                            <div class="space-y-1">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs text-gray-500 font-medium">Klik input untuk melihat meter kekuatan</span>
                                    <button 
                                        type="button" 
                                        @click="generatePassword" 
                                        class="text-xs text-blue-600 hover:text-blue-700 dark:text-blue-400 font-semibold flex items-center gap-1"
                                    >
                                        <RefreshCw :size="12" /> Generate Sandi Acak
                                    </button>
                                </div>
                                <PasswordInput 
                                    label="Kata Sandi Baru (Opsional)" 
                                    v-model="form.password" 
                                    placeholder="Biarkan kosong jika tidak diubah" 
                                    :errorMessage="form.errors.password" 
                                />
                            </div>

                            <!-- Banner Prediksi Password Dihasilkan -->
                            <div v-if="generatedPasswordNotice" class="bg-blue-50 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-800 p-3 rounded-lg flex items-center justify-between gap-2 transition-all">
                                <div>
                                    <span class="text-[11px] text-gray-500 dark:text-gray-400 block font-medium">Prediksi Kata Sandi Dihasilkan:</span>
                                    <code class="font-mono text-xs font-bold text-blue-700 dark:text-blue-300 bg-white dark:bg-gray-800 px-2 py-0.5 rounded border border-blue-200 dark:border-blue-700 inline-block mt-0.5 select-all">
                                        {{ generatedPasswordNotice }}
                                    </code>
                                </div>
                                <button 
                                    type="button" 
                                    @click="copyGeneratedPassword" 
                                    class="px-2.5 py-1 text-xs bg-blue-600 hover:bg-blue-700 text-white rounded font-medium flex items-center gap-1 shrink-0"
                                >
                                    <Check v-if="isCopied" :size="12" />
                                    <Copy v-else :size="12" />
                                    <span>{{ isCopied ? 'Tersalin!' : 'Salin' }}</span>
                                </button>
                            </div>

                            <!-- Input Konfirmasi Password -->
                            <PasswordInput 
                                v-if="form.password || form.password_confirmation"
                                label="Konfirmasi Kata Sandi Baru" 
                                v-model="form.password_confirmation" 
                                placeholder="Ketik ulang kata sandi baru" 
                                :showStrengthMeter="false" 
                                :errorMessage="isPasswordMismatch ? 'Konfirmasi kata sandi tidak cocok dengan kata sandi utama.' : null" 
                            />
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Section 2: Hak Akses Perusahaan -->
                <CardWrapper>
                    <CardSection title="Hak Akses Perusahaan (Multi-Tenant)" :icon="Building2">
                        <p class="text-xs text-gray-500 mb-4 leading-relaxed">
                            Tentukan perusahaan mana saja yang dapat dikelola oleh akun ini serta peran (*role*) yang dimiliki di tiap perusahaan.
                        </p>

                        <div v-if="form.clients.length === 0" class="text-center py-8 text-gray-400 bg-gray-50/50 dark:bg-gray-800/30 rounded-lg border border-dashed border-gray-200 dark:border-gray-700 text-xs">
                            Belum ada akses perusahaan yang ditambahkan.<br>
                            Akun ini tidak akan bisa melihat data apapun sampai Anda menambahkan hak akses.
                        </div>

                        <div class="space-y-4">
                            <div v-for="(item, index) in form.clients" :key="index" class="flex items-center gap-3 p-4 border border-gray-100 dark:border-gray-800 rounded-lg bg-gray-50/50 dark:bg-gray-800/30">
                                <div class="flex-1 grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <SelectInput 
                                        :label="`Perusahaan ${index === 0 ? '(Utama/Default)' : index + 1} *`" 
                                        v-model="item.client_id"
                                        :options="clientOptions"
                                        placeholder="Pilih Perusahaan..."
                                        required
                                        :errorMessage="form.errors[`clients.${index}.client_id`]"
                                    />

                                    <SelectInput 
                                        label="Role / Peran *" 
                                        v-model="item.role"
                                        :options="roleOptions"
                                        placeholder="Pilih Role..."
                                        required
                                        :errorMessage="form.errors[`clients.${index}.role`]"
                                    />
                                </div>
                                <button type="button" @click="removeClientAccess(index)" class="p-2.5 mt-6 text-red-500 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-950/30 rounded-lg transition-colors" title="Hapus Akses">
                                    <Trash2 :size="18" />
                                </button>
                            </div>
                        </div>

                        <div class="mt-4">
                            <SecondaryButton 
                                type="button" 
                                @click="addClientAccess" 
                                :icon="Plus" 
                                label="Tambah Akses Perusahaan" 
                                class="!text-xs" 
                            />
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- Floating Actions Footer -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan"
                :cancelHref="route('admin.client-users.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>
