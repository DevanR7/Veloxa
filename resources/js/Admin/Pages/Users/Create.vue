<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import Password from 'primevue/password';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import { 
    Save, User, UserCheck, ShieldCheck, MapPin, 
    Mail, Lock, KeyRound, AlertCircle, X, Phone, CreditCard 
} from 'lucide-vue-next';

const props = defineProps({
    roles: Array,
    branches: Array,
    permissions: Object,
    availableEmployees: Array
});

const branchOptions = [
    { label: '-- Akses Global / Pusat (HQ) --', value: null },
    ...props.branches
];

// Tab Switcher Setup
const activeTab = ref('account');
const tabOptions = [
    { label: 'Informasi Karyawan & Akun', value: 'account', icon: User },
    { label: 'Hak Akses Khusus (Direct Permissions)', value: 'permissions', icon: KeyRound }
];

const form = useForm({
    full_name: '',
    username: '',
    email: '',
    password: '',
    password_confirmation: '',
    role: null,
    branch_id: null,
    avatar: null,
    permissions: [], // Direct permissions!
    employee_id: null,
});

onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);
    const employeeId = urlParams.get('employee_id');
    if (employeeId) {
        // Find if this employee is in the availableEmployees array
        const emp = props.availableEmployees.find(e => e.value == employeeId);
        if (emp) {
            form.employee_id = emp.value;
        }
    }
});

watch(() => form.employee_id, (newVal) => {
    if (newVal) {
        const emp = props.availableEmployees.find(e => e.value == newVal);
        if (emp) {
            if (!form.full_name) form.full_name = emp.full_name;
            if (!form.email) form.email = emp.email;
            if (!form.username) form.username = emp.username_suggestion;
        }
    }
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

    form.post(route('admin.users.store'));
};
</script>

<template>
    <Head title="Registrasi Staf Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Daftarkan Staf" subtitle="Buat akun baru dan tentukan hak akses serta wilayah kerjanya.">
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
                                    label="Unggah Avatar (Opsional)"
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

                                <!-- Input Password Baru Standard Login/Register -->
                                <div class="flex flex-col gap-1.5 w-full">
                                    <label for="password" class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Password Sementara <span class="text-red-500">*</span>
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

                                <!-- Konfirmasi Password -->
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
                                        <Password 
                                            v-model="form.password_confirmation" 
                                            inputId="password_confirmation" 
                                            :feedback="false" 
                                            toggleMask 
                                            :invalid="!!form.errors.password_confirmation || isPasswordMismatch" 
                                            placeholder="Ketik ulang password" 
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
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Section 2: Otorisasi & Penempatan -->
                <CardWrapper>
                    <CardSection title="Otorisasi & Penempatan" :icon="ShieldCheck">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <SelectInput label="Hubungkan ke Profil Karyawan (Opsional)" v-model="form.employee_id" :options="availableEmployees" placeholder="Pilih profil karyawan..." :errorMessage="form.errors.employee_id" :showClear="true" :filter="true" />
                            <SelectInput label="Role Utama *" v-model="form.role" :options="roles" placeholder="Pilih jabatan staf" required :errorMessage="form.errors.role" />
                            <SelectInput label="Penempatan Cabang" v-model="form.branch_id" :options="branchOptions" placeholder="Pilih cabang kerja" :errorMessage="form.errors.branch_id" />
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- Tab 2: Hak Akses Khusus Tambahan -->
            <div v-show="activeTab === 'permissions'" class="space-y-6">
                <CardWrapper>
                    <CardSection title="Hak Akses Khusus Tambahan (Direct Permissions)" :icon="KeyRound">
                        <p class="text-xs text-gray-500 mb-6 leading-relaxed">
                            Gunakan kolom di bawah untuk memberikan hak akses individu tambahan kepada staf ini secara spesifik sejak awal pendaftaran, di luar hak akses yang didapatkan secara otomatis dari Role Utamanya. Hak akses yang dicentang di sini akan melekat langsung secara eksklusif untuk staf ini.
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
                saveLabel="Simpan Akun Staf"
                :cancelHref="route('admin.users.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>

