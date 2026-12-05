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
import PasswordInput from '@/Components/Form/PasswordInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import UserPermissionManager from './Partials/UserPermissionManager.vue';
import { 
    Save, User, UserCheck, ShieldCheck, MapPin, 
    Mail, Lock, KeyRound, AlertCircle, X, Phone, CreditCard 
} from 'lucide-vue-next';

const props = defineProps({
    roles: Array,
    branches: Array,
    permissionDomains: Array,
    rolePermissionsMap: Object,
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
                                    shape="circle"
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
                                    class="w-full"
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
                                <PasswordInput 
                                    id="password" 
                                    v-model="form.password" 
                                    label="Password Sementara" 
                                    placeholder="Minimal 8 karakter" 
                                    required 
                                    :errorMessage="form.errors.password" 
                                />

                                <!-- Konfirmasi Password -->
                                <PasswordInput 
                                    id="password_confirmation" 
                                    v-model="form.password_confirmation" 
                                    label="Konfirmasi Password" 
                                    placeholder="Ketik ulang password" 
                                    required 
                                    :showStrengthMeter="false" 
                                    :errorMessage="isPasswordMismatch ? 'Konfirmasi password tidak cocok.' : form.errors.password_confirmation" 
                                />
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
                saveLabel="Daftarkan Staf"
                :cancelHref="route('admin.users.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>

