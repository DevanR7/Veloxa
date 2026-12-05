<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, usePage, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';
import PasswordInput from '@/Components/Form/PasswordInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import UserPermissionManager from './Partials/UserPermissionManager.vue';
import { 
    Save, User, UserCheck, ShieldCheck, MapPin, 
    Mail, Phone, CreditCard, Lock, KeyRound, AlertCircle, X, ExternalLink, UserPlus
} from 'lucide-vue-next';

const props = defineProps({
    user: Object,
    roles: Array,
    branches: Array,
    userRole: String,
    permissionDomains: Array,
    rolePermissionsMap: Object,
    userHasPermissions: Array,
    availableEmployees: Array
});

const page = usePage();

// Tab Switcher Setup
const activeTab = ref('account');
const tabOptions = [
    { label: 'Informasi Karyawan & Akun', value: 'account', icon: User },
    { label: 'Hak Akses Khusus (Direct Permissions)', value: 'permissions', icon: KeyRound }
];

// Deteksi apakah admin sedang mengedit akunnya sendiri (biar tidak mengunci diri sendiri)
const isSelf = computed(() => props.user.user_id === page.props.auth.user.user_id);

import { usePermissions } from '@/Admin/Composables/usePermissions';
const { hasRole: currentHasRole } = usePermissions();

// Deteksi apakah target bisa dikunci
const isLockable = computed(() => {
    if (isSelf.value) return false;
    
    // Administrator tidak bisa dikunci oleh siapa pun
    if (props.userRole === 'administrator') return false;
    
    // Executive Admin hanya bisa dikunci oleh Administrator
    if (props.userRole === 'executive_admin') {
        return currentHasRole('administrator');
    }
    
    return true;
});

const lockDisabledReason = computed(() => {
    if (isSelf.value) {
        return 'Sistem mendeteksi ini adalah akun Anda sendiri. Anda tidak diperkenankan mengunci diri sendiri.';
    }
    if (props.userRole === 'administrator') {
        return 'Akun dengan wewenang tertinggi (Administrator) tidak dapat dikunci demi keamanan sistem.';
    }
    if (props.userRole === 'executive_admin' && !currentHasRole('administrator')) {
        return 'Hanya Administrator yang memiliki wewenang untuk mengunci/menangguhkan akun Executive Admin.';
    }
    return 'Akun yang dikunci tidak akan bisa login ke dalam sistem portal admin selagi statusnya ditinjau/ditangguhkan.';
});

const branchOptions = [
    { label: '-- Akses Global / Pusat (HQ) --', value: null },
    ...props.branches
];

const form = useForm({
    _method: 'PUT', // Wajib karena ada file upload multipart/form-data via POST
    full_name: props.user.full_name,
    username: props.user.username,
    email: props.user.email,
    password: '',
    password_confirmation: '',
    role: props.userRole,
    branch_id: props.user.branch_id,
    avatar: null,
    is_locked: props.user.is_locked,
    permissions: props.userHasPermissions || [], // Direct permissions!
    employee_id: props.user.employee?.id || null,
});

// Deteksi kecocokan password secara real-time
const isPasswordMismatch = computed(() => {
    return form.password_confirmation.length > 0 && form.password !== form.password_confirmation;
});

const submit = () => {
    form.clearErrors();
    
    let hasError = false;
    if (isPasswordMismatch.value) {
        form.setError('password_confirmation', 'Konfirmasi password tidak cocok.');
        hasError = true;
    }
    if (hasError) return;

    // Karena ada file, kita harus tembak route update menggunakan method POST dari Vue
    form.post(route('admin.users.update', props.user.user_id));
};
</script>

<template>
    <Head title="Edit Data Staf" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Data Staf" subtitle="Perbarui informasi personal, kredensial, atau penempatan cabang staf.">
            <BackButton :href="route('admin.users.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-12 space-y-6">
            <!-- Tab Switcher Navigation -->
            <div class="flex justify-center md:justify-start mb-6">
                <TabSwitcher v-model="activeTab" :options="tabOptions" />
            </div>

            <div v-show="activeTab === 'account'" class="space-y-6">
                <!-- Section 1: Profil & Akun Staf -->
                <CardWrapper>
                    <CardSection title="Profil & Kredensial Akun" :icon="User">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                            <!-- Avatar Uploader (Left, lg:col-span-3) -->
                            <div class="lg:col-span-3 flex flex-col items-center justify-start border-b lg:border-b-0 lg:border-r border-gray-100 dark:border-gray-800 pb-6 lg:pb-0 lg:pr-6">
                                <ImageCropperInput 
                                    v-model="form.avatar"
                                    label="Ubah Avatar (Opsional)"
                                    shape="circle"
                                    :currentImageUrl="user.avatar_path ? user.avatar_url : null"
                                    :errorMessage="form.errors.avatar"
                                />
                            </div>

                            <!-- Fields (Right, lg:col-span-9) -->
                            <div class="lg:col-span-9 grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2">
                                    <TextInput 
                                        label="Nama Lengkap *" 
                                        v-model="form.full_name" 
                                        :leftIcon="User" 
                                        placeholder="Nama Lengkap" 
                                        required 
                                        :errorMessage="form.errors.full_name" 
                                    />
                                </div>
                                <TextInput 
                                    label="Username *" 
                                    v-model="form.username" 
                                    :leftIcon="UserCheck" 
                                    placeholder="hurufkeciltanpaspasi" 
                                    required 
                                    :errorMessage="form.errors.username" 
                                />
                                <TextInput 
                                    label="Alamat Email *" 
                                    type="email" 
                                    v-model="form.email" 
                                    :leftIcon="Mail" 
                                    placeholder="email@perusahaan.com" 
                                    required 
                                    :errorMessage="form.errors.email" 
                                />
                                
                                <div class="p-3.5 bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/60 rounded-md md:col-span-2 space-y-3">
                                    <p class="text-xs text-amber-700 dark:text-amber-400 font-medium leading-relaxed">
                                        Kosongkan kolom password di bawah jika tidak ingin mengubah password staf ini.
                                    </p>
                                    
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <!-- Input Password Baru -->
                                        <PasswordInput 
                                            id="password" 
                                            v-model="form.password" 
                                            label="Password Baru" 
                                            placeholder="Minimal 8 karakter" 
                                            :errorMessage="form.errors.password" 
                                        />

                                        <!-- Konfirmasi Password -->
                                        <PasswordInput 
                                            id="password_confirmation" 
                                            v-model="form.password_confirmation" 
                                            label="Konfirmasi Password Baru" 
                                            placeholder="Ketik ulang password" 
                                            :showStrengthMeter="false" 
                                            :errorMessage="isPasswordMismatch ? 'Konfirmasi password tidak cocok.' : form.errors.password_confirmation" 
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Section 2: Penempatan & Otorisasi -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <CardWrapper>
                        <CardSection title="Otorisasi & Penempatan" :icon="ShieldCheck">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <SelectInput label="Role Utama" v-model="form.role" :options="roles" required :errorMessage="form.errors.role" class="md:col-span-2" />
                                <SelectInput label="Penempatan Cabang" v-model="form.branch_id" :options="branchOptions" :errorMessage="form.errors.branch_id" class="md:col-span-2" />
                                
                                <!-- Fitur Penguncian Akun Target -->
                                <div class="md:col-span-2 pt-2">
                                    <div class="p-3 bg-red-50 dark:bg-red-950/20 border border-red-200 dark:border-red-800 rounded-md">
                                        <CheckboxInput 
                                            label="Kunci / Tangguhkan Akun Ini" 
                                            v-model="form.is_locked" 
                                            :errorMessage="form.errors.is_locked" 
                                            :disabled="!isLockable"
                                        />
                                        <p class="text-[11px] text-red-600 dark:text-red-400 mt-1.5 font-medium leading-relaxed">
                                            <span>{{ lockDisabledReason }}</span>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Status Profil Karyawan" :icon="MapPin">
                            <div class="space-y-4">
                                <div>
                                    <SelectInput label="Hubungkan ke Profil Karyawan (Opsional)" v-model="form.employee_id" :options="availableEmployees" placeholder="Pilih profil karyawan..." :errorMessage="form.errors.employee_id" :showClear="true" :filter="true" />
                                    <p class="text-[11px] text-gray-500 mt-2">Jika Anda mengubah profil yang terhubung, data sebelumnya akan dilepas tautannya dari user ini.</p>
                                </div>
                                
                                <div v-if="!user.employee" class="p-4 bg-amber-50/80 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800 rounded-md space-y-4">
                                    <p class="text-xs text-amber-700 dark:text-amber-400 font-medium leading-relaxed">
                                        Akun User ini belum memiliki profil Karyawan (Employee) yang terhubung. Profil Karyawan diperlukan agar user ini dapat dipilih sebagai penanggung jawab transaksi (seperti Sales di Invoice atau PO).
                                    </p>
                                    <div class="flex items-center gap-3">
                                        <Link :href="route('admin.employees.create')" class="inline-flex items-center gap-1.5 px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-medium rounded-md transition-colors">
                                            <UserPlus :size="16" />
                                            Buat Profil Karyawan
                                        </Link>
                                    </div>
                                </div>
                                <div v-else class="p-4 bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800 rounded-md space-y-4">
                                    <p class="text-xs text-emerald-700 dark:text-emerald-400 font-medium leading-relaxed">
                                        Akun User ini sudah terhubung dengan profil Karyawan.
                                    </p>
                                    <div class="flex flex-col gap-1.5 text-xs text-gray-700 dark:text-gray-300">
                                        <p><strong>Kode Karyawan:</strong> {{ user.employee.employee_code }}</p>
                                        <p v-if="user.employee.agent_code"><strong>Kode Sales/Agen:</strong> {{ user.employee.agent_code }}</p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <Link :href="route('admin.employees.edit', user.employee.id)" class="inline-flex items-center gap-1.5 px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-medium rounded-md transition-colors">
                                            <ExternalLink :size="16" />
                                            Lihat/Edit Profil Karyawan
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>
            </div>

            <!-- Tab 2: Hak Akses Khusus Tambahan -->
            <div v-show="activeTab === 'permissions'" class="space-y-6">
                <UserPermissionManager 
                    v-model="form.permissions"
                    :permissionDomains="permissionDomains"
                    :rolePermissionsMap="rolePermissionsMap"
                    :selectedRole="form.role"
                    :errors="form.errors.permissions"
                />
            </div>

            <!-- Floating Actions Footer -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan"
                :cancelHref="route('admin.users.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>

