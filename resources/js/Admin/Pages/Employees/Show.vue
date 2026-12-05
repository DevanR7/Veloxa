<script setup>
import { ref } from 'vue';
import { Link, Head, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import Tag from 'primevue/tag';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import { 
    ArrowLeft, Edit, UserSquare, Briefcase, Wallet, 
    Mail, Phone, Building2, UserCog,
    CheckCircle2, FileText, Activity
} from 'lucide-vue-next';
import dayjs from 'dayjs';
import 'dayjs/locale/id';

dayjs.locale('id');

const props = defineProps({
    employee: Object,
    hasActiveContract: Boolean,
});

const getStatusColor = (status) => {
    const colors = {
        'active': 'success',
        'inactive': 'secondary',
        'terminated': 'danger',
        'resigned': 'warning',
    };
    return colors[status] || 'secondary';
};

const getStatusLabel = (status) => {
    const labels = {
        'active': 'Aktif',
        'inactive': 'Non-Aktif',
        'terminated': 'Diberhentikan',
        'resigned': 'Resign',
    };
    return labels[status] || status;
};

const getEmploymentStatusLabel = (status) => {
    const labels = {
        'permanent': 'Karyawan Tetap (PKWTT)',
        'contract': 'Karyawan Kontrak (PKWT)',
        'intern': 'Magang',
        'probation': 'Masa Percobaan',
        'freelance': 'Pekerja Lepas',
        'part_time': 'Paruh Waktu',
        'daily': 'Pekerja Harian',
    };
    return labels[status] || (status ?? 'Belum ada Kontrak');
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return dayjs(dateString).format('DD MMMM YYYY');
};

// Status Modal state
const showStatusModal = ref(false);
const statusOptions = [
    { label: 'Aktif', value: 'active' },
    { label: 'Non-Aktif', value: 'inactive' },
    { label: 'Resign', value: 'resigned' },
    { label: 'Diberhentikan', value: 'terminated' },
];

const statusForm = useForm({
    status: props.employee.status,
    resignation_date: props.employee.resignation_date || '',
});

const openStatusModal = () => {
    statusForm.status = props.employee.status;
    statusForm.resignation_date = props.employee.resignation_date || '';
    showStatusModal.value = true;
};

const submitStatus = () => {
    statusForm.put(route('admin.employees.update-status', props.employee.id), {
        onSuccess: () => {
            showStatusModal.value = false;
        },
        preserveScroll: true,
    });
};

const actionItems = [
    {
        label: 'Ubah Status',
        icon: Activity,
        command: () => openStatusModal(),
        visible: true
    },
    {
        label: 'Edit Data',
        icon: Edit,
        command: () => router.get(route('admin.employees.edit', props.employee.id)),
        visible: true
    }
];
</script>

<template>
    <Head :title="`Detail Karyawan: ${employee.first_name}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="`${employee.first_name} ${employee.last_name || ''}`" 
            :subtitle="`ID Karyawan: ${employee.employee_code}`"
        >
            <div class="flex gap-2">
                <Link :href="route('admin.employees.index')">
                    <SecondaryButton label="Kembali" :icon="ArrowLeft" />
                </Link>
                <ActionMenu :items="actionItems" label="Aksi" />
            </div>
        </PageHeader>

        <!-- Modern Two-Column Layout -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start pb-12">
            
            <!-- Left Side: Profile Card & Quick Bio -->
            <div class="lg:col-span-1 space-y-6">
                <CardWrapper class="p-6 flex flex-col items-center text-center">
                    <!-- Photo Frame with modern border radius matching design.md (semi-rounded) -->
                    <div class="w-24 h-24 rounded-lg bg-gray-50 border border-gray-200 overflow-hidden flex items-center justify-center shadow-inner mb-4">
                        <img v-if="employee.photo_url" :src="employee.photo_url" :alt="employee.first_name" class="w-full h-full object-cover" />
                        <span v-else class="text-3xl font-bold text-gray-400 select-none">{{ employee.first_name.charAt(0) }}</span>
                    </div>

                    <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100 flex items-center justify-center gap-2">
                        {{ employee.first_name }} {{ employee.last_name || '' }}
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400 font-mono mt-1 bg-gray-100 dark:bg-gray-800 px-2 py-0.5 rounded">
                        {{ employee.employee_code }}
                    </p>

                    <div class="mt-4">
                        <Tag :value="getStatusLabel(employee.status)" :severity="getStatusColor(employee.status)" class="text-xs font-semibold px-2.5 py-0.5" />
                    </div>

                    <!-- Quick Info List -->
                    <div class="w-full border-t border-gray-100 dark:border-gray-850 mt-6 pt-6 space-y-3.5 text-left text-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-400 dark:text-gray-500 text-xs">Email</span>
                            <span class="font-medium text-gray-700 dark:text-gray-300 truncate max-w-[170px]" :title="employee.email">{{ employee.email || '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-400 dark:text-gray-500 text-xs">No. Telepon</span>
                            <span class="font-medium text-gray-700 dark:text-gray-300">{{ employee.phone || '-' }}</span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-400 dark:text-gray-500 text-xs">Penempatan</span>
                            <span class="font-medium text-gray-700 dark:text-gray-300 flex items-center gap-1">
                                <Building2 class="w-3.5 h-3.5 text-gray-400" />
                                {{ employee.branch?.name || 'Kantor Pusat' }}
                            </span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="text-gray-400 dark:text-gray-500 text-xs">Tanggal Gabung</span>
                            <span class="font-medium text-gray-700 dark:text-gray-300">{{ formatDate(employee.hire_date) }}</span>
                        </div>
                        <div v-if="employee.resignation_date" class="flex items-center justify-between border-t border-dashed border-red-200 dark:border-red-900/50 pt-3">
                            <span class="text-red-500 text-xs font-semibold">Tanggal Keluar</span>
                            <span class="font-semibold text-red-600 dark:text-red-400">{{ formatDate(employee.resignation_date) }}</span>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Right Side: Details in Dense Cards -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Section: Pekerjaan & Jabatan -->
                <CardWrapper class="p-6">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100 border-b border-gray-100 dark:border-gray-800 pb-3 mb-4 flex items-center gap-2 uppercase tracking-wider">
                        <Briefcase class="w-4 h-4 text-skybrand-500" />
                        Detail Pekerjaan & Jabatan
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                        <div>
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-0.5">Jabatan Utama</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ employee.job_title?.name || '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-0.5">Departemen</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ employee.department?.name || '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-0.5">Status Hubungan Kerja</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ getEmploymentStatusLabel(employee.employment_status) }}</span>
                        </div>
                        <div>
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-0.5">Kode Sales / Agen</span>
                            <span class="font-semibold text-gray-850 dark:text-gray-200 font-mono">{{ employee.agent_code || '-' }}</span>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Section: Informasi Pribadi -->
                <CardWrapper class="p-6">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100 border-b border-gray-100 dark:border-gray-800 pb-3 mb-4 flex items-center gap-2 uppercase tracking-wider">
                        <UserSquare class="w-4 h-4 text-skybrand-500" />
                        Informasi Pribadi & Kependudukan
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                        <div>
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-0.5">NIK KTP</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200 font-mono tracking-wider">{{ employee.nik || '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-0.5">Jenis Kelamin</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">
                                {{ employee.gender === 'L' ? 'Laki-laki' : (employee.gender === 'P' ? 'Perempuan' : '-') }}
                            </span>
                        </div>
                        <div>
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-0.5">Tempat & Tanggal Lahir</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">
                                {{ employee.birth_place || '-' }}{{ employee.birth_date ? `, ${formatDate(employee.birth_date)}` : '' }}
                            </span>
                        </div>
                        <div class="sm:col-span-2">
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-1">Alamat Lengkap</span>
                            <div class="bg-gray-50 dark:bg-gray-800/40 p-3 rounded border border-gray-200/50 dark:border-gray-700/50 text-gray-700 dark:text-gray-300 leading-relaxed font-normal">
                                {{ employee.address || 'Belum ada data alamat lengkap' }}
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Section: Finansial & Sistem Akses -->
                <CardWrapper class="p-6">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-gray-100 border-b border-gray-100 dark:border-gray-800 pb-3 mb-4 flex items-center gap-2 uppercase tracking-wider">
                        <Wallet class="w-4 h-4 text-skybrand-500" />
                        Informasi Finansial & Akun
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                        <div>
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-0.5">Metode / Nama Bank</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200">{{ employee.bank_name || '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-0.5">Nomor Rekening Bank</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200 font-mono">{{ employee.bank_account_number || '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-0.5">NPWP</span>
                            <span class="font-semibold text-gray-800 dark:text-gray-200 font-mono">{{ employee.npwp || '-' }}</span>
                        </div>
                        <div>
                            <span class="block text-gray-400 dark:text-gray-500 text-xs mb-1">Akses Login Sistem</span>
                            <div v-if="employee.user" class="flex items-center gap-2">
                                <CheckCircle2 class="w-4 h-4 text-green-500 shrink-0" />
                                <span class="font-medium text-xs bg-green-50 dark:bg-green-950/20 text-green-700 dark:text-green-400 px-2 py-0.5 rounded border border-green-200 dark:border-green-900/50">
                                    {{ employee.user.username }}
                                </span>
                            </div>
                            <span v-else class="text-gray-400 dark:text-gray-500 italic">Tidak memiliki akun login portal</span>
                        </div>
                    </div>
                </CardWrapper>

            </div>
        </div>

        <!-- Modal Ubah Status (BottomSheet) -->
        <BottomSheet :show="showStatusModal" @update:show="val => showStatusModal = val" title="Ubah Status Karyawan" maxWidth="28rem">
            <form @submit.prevent="submitStatus" class="space-y-4">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Perubahan status kepegawaian. Jika diubah menjadi Resign/Diberhentikan, akun akses login portal akan otomatis diblokir.
                </p>
                <div>
                    <SelectInput 
                        v-model="statusForm.status" 
                        label="Status Baru *" 
                        :options="statusOptions" 
                        optionLabel="label" 
                        optionValue="value" 
                        :showClear="false" 
                        required 
                        :errorMessage="statusForm.errors.status"
                    />
                </div>
                
                <div v-if="['resigned', 'terminated'].includes(statusForm.status)">
                    <DateInput 
                        v-model="statusForm.resignation_date" 
                        label="Tanggal Berhenti *" 
                        required
                        :errorMessage="statusForm.errors.resignation_date"
                    />
                </div>
                
                <div class="flex justify-end gap-2 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showStatusModal = false" type="button" />
                    <PrimaryButton label="Simpan Perubahan" type="submit" :loading="statusForm.processing" />
                </div>
            </form>
        </BottomSheet>

    </AuthenticatedLayout>
</template>
