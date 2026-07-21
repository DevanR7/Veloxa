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
import Password from 'primevue/password';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import { 
    Save, User, UserCheck, ShieldCheck, MapPin, 
    Mail, Phone, CreditCard, Lock, KeyRound, AlertCircle, X, ExternalLink, UserPlus
} from 'lucide-vue-next';

const props = defineProps({
    user: Object,
    roles: Array,
    branches: Array,
    userRole: String,
    permissions: Object,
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

const formatModuleName = (name) => {
    if (!name) return '';
    return name.split('-').map(word => word.charAt(0).toUpperCase() + word.slice(1)).join(' ');
};

// SELECT ALL LOGIC FOR DIRECT PERMISSIONS
const allPermissionNames = computed(() => {
    if (!props.permissions) return [];
    return Object.values(props.permissions).flatMap(perms => perms.map(p => p.name));
});

const isAllSelected = computed({
    get() {
        return allPermissionNames.value.length > 0 && 
               allPermissionNames.value.every(name => form.permissions.includes(name));
    },
    set(val) {
        if (val) {
            form.permissions = [...new Set([...form.permissions, ...allPermissionNames.value])];
        } else {
            form.permissions = form.permissions.filter(name => !allPermissionNames.value.includes(name));
        }
    }
});

const isModuleSelected = (perms) => {
    if (!perms || perms.length === 0) return false;
    return perms.every(p => form.permissions.includes(p.name));
};

const toggleModule = (perms, checked) => {
    const names = perms.map(p => p.name);
    if (checked) {
        form.permissions = [...new Set([...form.permissions, ...names])];
    } else {
        form.permissions = form.permissions.filter(name => !names.includes(name));
    }
};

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
                                    :currentImageUrl="user.avatar_path ? user.avatar_url : null"
                                    :errorMessage="form.errors.avatar"
                                />
                                <p class="text-[10px] text-gray-400 mt-2 text-center">Rekomendasi rasio 1:1, maks 2MB</p>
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
                                
                                <div class="p-3 bg-yellow-50 dark:bg-yellow-900/10 border border-yellow-200 dark:border-yellow-800 rounded-lg md:col-span-2 space-y-4">
                                    <p class="text-xs text-yellow-700 dark:text-yellow-500 font-medium leading-relaxed">
                                        Kosongkan kolom password di bawah jika tidak ingin mengubah password staf ini.
                                    </p>
                                    
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <!-- Input Password Baru -->
                                        <div class="flex flex-col gap-1.5 w-full">
                                            <label for="password" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                                Password Baru
                                            </label>
                                            <div class="relative w-full">
                                                <span class="absolute left-3 top-1/2 -translate-y-1/2 z-10 flex items-center pointer-events-none">
                                                    <div class="flex items-center border-r border-gray-200 dark:border-gray-700 pr-2.5 py-0.5">
                                                        <Lock :size="20" class="text-gray-400 dark:text-gray-500" />
                                                    </div>
                                                </span>
                                                <Password 
                                                    v-model="form.password" 
                                                    inputId="password" 
                                                    :feedback="true" 
                                                    toggleMask 
                                                    :invalid="!!form.errors.password" 
                                                    placeholder="Minimal 8 karakter" 
                                                    fluid 
                                                    class="w-full"
                                                    inputClass="!pl-12 !text-sm" 
                                                />
                                            </div>
                                            <small v-if="form.errors.password" class="text-red-500 flex items-center gap-1 mt-1 font-medium">
                                                <AlertCircle :size="14" class="shrink-0" /> {{ form.errors.password }}
                                            </small>
                                        </div>

                                        <!-- Konfirmasi Password -->
                                        <div class="flex flex-col gap-1.5 w-full">
                                            <label for="password_confirmation" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                                Konfirmasi Password Baru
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
                                                    placeholder="Ketik ulang password" 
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
                                    <div class="p-3 bg-red-50 dark:bg-red-950/20 border border-red-200 dark:border-red-800 rounded-lg">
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
                                
                                <div v-if="!user.employee" class="p-4 bg-yellow-50 dark:bg-yellow-900/10 border border-yellow-200 dark:border-yellow-800 rounded-lg space-y-4">
                                    <p class="text-xs text-yellow-700 dark:text-yellow-500 font-medium leading-relaxed">
                                        Akun User ini belum memiliki profil Karyawan (Employee) yang terhubung. Profil Karyawan diperlukan agar user ini dapat dipilih sebagai penanggung jawab transaksi (seperti Sales di Invoice atau PO).
                                    </p>
                                    <div class="flex items-center gap-3">
                                        <Link :href="route('admin.employees.create')" class="inline-flex items-center gap-1.5 px-4 py-2 bg-yellow-600 hover:bg-yellow-700 text-white text-sm font-medium rounded-lg transition-colors">
                                            <UserPlus :size="16" />
                                            Buat Profil Karyawan
                                        </Link>
                                    </div>
                                </div>
                                <div v-else class="p-4 bg-green-50 dark:bg-green-900/10 border border-green-200 dark:border-green-800 rounded-lg space-y-4">
                                    <p class="text-xs text-green-700 dark:text-green-500 font-medium leading-relaxed">
                                        Akun User ini sudah terhubung dengan profil Karyawan.
                                    </p>
                                    <div class="flex flex-col gap-1.5 text-xs text-gray-700 dark:text-gray-300">
                                        <p><strong>Kode Karyawan:</strong> {{ user.employee.employee_code }}</p>
                                        <p v-if="user.employee.agent_code"><strong>Kode Sales/Agen:</strong> {{ user.employee.agent_code }}</p>
                                    </div>
                                    <div class="flex items-center gap-3">
                                        <Link :href="route('admin.employees.edit', user.employee.id)" class="inline-flex items-center gap-1.5 px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-medium rounded-lg transition-colors">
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
                <CardWrapper>
                    <CardSection title="Hak Akses Khusus Tambahan (Direct Permissions)" :icon="KeyRound">
                        <p class="text-xs text-gray-500 mb-6 leading-relaxed">
                            Gunakan kolom di bawah untuk memberikan hak akses individu tambahan kepada staf ini secara spesifik, di luar hak akses yang didapatkan secara otomatis dari Role Utamanya. Hak akses yang dicentang di sini akan melekat langsung secara eksklusif untuk staf ini.
                        </p>

                        <!-- Checkbox Select All Global -->
                        <div class="mb-6 p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-100 dark:border-gray-800">
                            <CheckboxInput 
                                label="Pilih Semua Hak Akses (Semua Modul)" 
                                v-model="isAllSelected" 
                            />
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div v-for="(perms, module) in permissions" :key="module" class="bg-gray-50 dark:bg-gray-800/50 p-4 rounded-lg border border-gray-100 dark:border-gray-800/80">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between border-b border-gray-200 dark:border-gray-700 pb-2 mb-3 gap-2">
                                    <h4 class="font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider text-xs flex items-center gap-1.5">
                                        <ShieldCheck :size="14" class="text-gray-400" /> Modul: {{ formatModuleName(module) }}
                                    </h4>
                                    <div class="shrink-0">
                                        <CheckboxInput
                                            label="Pilih Semua di Modul Ini"
                                            :modelValue="isModuleSelected(perms)"
                                            @update:modelValue="(val) => toggleModule(perms, val)"
                                        />
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div v-for="permission in perms" :key="permission.id" class="flex items-center">
                                        <CheckboxInput 
                                            :label="permission.name" 
                                            v-model="form.permissions" 
                                            :value="permission.name"
                                            :binary="false" 
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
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

