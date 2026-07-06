<script setup>
import { Link, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import Tag from 'primevue/tag';
import { 
    ArrowLeft, Edit, UserSquare, Briefcase, Wallet, 
    Mail, Phone, Building2, UserCog, Fingerprint, 
    ShieldCheck, CheckCircle2, User, FileText
} from 'lucide-vue-next';
import dayjs from 'dayjs';
import 'dayjs/locale/id';

dayjs.locale('id');

const props = defineProps({
    employee: Object,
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
        'part_time': 'Paruh Waktu'
    };
    return labels[status] || status;
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    // Menghapus bagian waktu dan milidetik kotor jika ada, lalu memformat
    return dayjs(dateString).format('DD MMMM YYYY');
};
</script>

<template>
    <Head :title="`Detail Karyawan: ${employee.first_name}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="`Detail Karyawan: ${employee.first_name} ${employee.last_name || ''}`" 
            :subtitle="`ID: ${employee.employee_code}`"
        >
            <div class="flex gap-2">
                <Link :href="route('admin.employees.index')">
                    <SecondaryButton label="Kembali" :icon="ArrowLeft" />
                </Link>
                <Link :href="route('admin.employees.edit', employee.id)" v-if="$page.props.auth.user?.permissions.includes('edit-employees')">
                    <SecondaryButton label="Edit Data" :icon="Edit" />
                </Link>
            </div>
        </PageHeader>

        <div class="space-y-4 pb-12">
            <!-- Header Summary Card -->
            <CardWrapper class="p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-6 border-l-4 border-indigo-500">
                <div class="flex items-center gap-5">
                    <div class="w-16 h-16 rounded-lg bg-indigo-100 dark:bg-indigo-900/50 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-bold text-2xl shrink-0 shadow-sm border border-indigo-200 dark:border-indigo-800">
                        {{ employee.first_name.charAt(0) }}
                    </div>
                    <div>
                        <h3 class="text-xl font-bold text-gray-900 dark:text-gray-100 mb-1 flex items-center gap-2">
                            {{ employee.first_name }} {{ employee.last_name }}
                            <Tag :value="getStatusLabel(employee.status)" :severity="getStatusColor(employee.status)" class="text-xs" />
                        </h3>
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-400 flex items-center gap-2">
                            <Briefcase class="w-4 h-4" /> 
                            <span :class="employee.job_title ? '' : 'italic text-gray-400 font-normal'">{{ employee.job_title?.name || 'Tidak ada jabatan' }}</span> 
                            &bull; 
                            <span :class="employee.department ? '' : 'italic text-gray-400 font-normal'">{{ employee.department?.name || 'Tidak ada departemen' }}</span>
                        </p>
                    </div>
                </div>
                
                <div class="flex flex-col md:items-end gap-2 text-sm text-gray-600 dark:text-gray-400 w-full md:w-auto bg-gray-50 dark:bg-gray-800/50 p-3 rounded-lg border border-gray-100 dark:border-gray-700">
                    <div class="flex items-center gap-2">
                        <Mail class="w-4 h-4 text-gray-400" /> 
                        <span :class="employee.email ? 'font-medium text-gray-900 dark:text-gray-100' : 'italic text-gray-400 font-normal'">{{ employee.email || 'Tidak ada email' }}</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <Phone class="w-4 h-4 text-gray-400" /> 
                        <span :class="employee.phone ? 'font-medium text-gray-900 dark:text-gray-100' : 'italic text-gray-400 font-normal'">{{ employee.phone || 'Tidak ada no telp' }}</span>
                    </div>
                </div>
            </CardWrapper>

            <!-- Detailed Info Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                
                <!-- Employment Info -->
                <CardWrapper class="p-0 overflow-hidden h-full">
                    <div class="px-4 py-3 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <Briefcase class="w-4 h-4 text-indigo-500" />
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Informasi Pekerjaan</h3>
                        </div>
                        <Tag :value="getEmploymentStatusLabel(employee.employment_status)" severity="info" class="text-xs" />
                    </div>
                    <div class="p-5 grid grid-cols-2 gap-y-5 gap-x-4 text-sm">
                        <div class="col-span-1">
                            <span class="block text-xs text-gray-500 mb-1">ID Karyawan</span>
                            <span class="font-medium text-gray-900 dark:text-gray-100">{{ employee.employee_code }}</span>
                        </div>
                        <div class="col-span-1">
                            <span class="block text-xs text-gray-500 mb-1">Kode Sales/Agen</span>
                            <span :class="employee.agent_code ? 'font-medium text-gray-900 dark:text-gray-100' : 'italic text-gray-400 font-normal'">{{ employee.agent_code || 'Tidak ada kode' }}</span>
                        </div>
                        <div class="col-span-2">
                            <span class="block text-xs text-gray-500 mb-1">Penempatan Cabang</span>
                            <span class="font-medium text-gray-900 dark:text-gray-100 flex items-center gap-1.5"><Building2 class="w-4 h-4 text-gray-400"/> {{ employee.branch?.name || 'Kantor Pusat' }}</span>
                        </div>
                        <div class="col-span-1">
                            <span class="block text-xs text-gray-500 mb-1">Tanggal Gabung</span>
                            <span :class="employee.hire_date ? 'font-medium text-gray-900 dark:text-gray-100' : 'italic text-gray-400 font-normal'">{{ employee.hire_date ? formatDate(employee.hire_date) : 'Tidak ada data' }}</span>
                        </div>
                        <div class="col-span-1" v-if="employee.resignation_date">
                            <span class="block text-xs text-red-500 mb-1">Tanggal Keluar</span>
                            <span class="font-medium text-red-600">{{ formatDate(employee.resignation_date) }}</span>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Personal Info -->
                <CardWrapper class="p-0 overflow-hidden h-full">
                    <div class="px-4 py-3 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex items-center gap-2">
                        <UserSquare class="w-4 h-4 text-indigo-500" />
                        <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Informasi Pribadi</h3>
                    </div>
                    <div class="p-5 grid grid-cols-2 gap-y-5 gap-x-4 text-sm">
                        <div class="col-span-2">
                            <span class="block text-xs text-gray-500 mb-1">NIK KTP</span>
                            <span :class="employee.nik ? 'font-medium font-mono text-gray-900 dark:text-gray-100' : 'italic text-gray-400 font-normal'">{{ employee.nik || 'Tidak ada NIK' }}</span>
                        </div>
                        <div class="col-span-1">
                            <span class="block text-xs text-gray-500 mb-1">Jenis Kelamin</span>
                            <span :class="employee.gender ? 'font-medium text-gray-900 dark:text-gray-100 flex items-center gap-1.5' : 'italic text-gray-400 font-normal'">
                                <UserCog class="w-4 h-4 text-gray-400" v-if="employee.gender"/> 
                                {{ employee.gender === 'L' ? 'Laki-laki' : (employee.gender === 'P' ? 'Perempuan' : 'Tidak ada data') }}
                            </span>
                        </div>
                        <div class="col-span-1">
                            <span class="block text-xs text-gray-500 mb-1">Tempat Lahir</span>
                            <span :class="employee.birth_place ? 'font-medium text-gray-900 dark:text-gray-100' : 'italic text-gray-400 font-normal'">{{ employee.birth_place || 'Tidak ada data' }}</span>
                        </div>
                        <div class="col-span-2">
                            <span class="block text-xs text-gray-500 mb-1">Tanggal Lahir</span>
                            <span :class="employee.birth_date ? 'font-medium text-gray-900 dark:text-gray-100' : 'italic text-gray-400 font-normal'">{{ employee.birth_date ? formatDate(employee.birth_date) : 'Tidak ada data' }}</span>
                        </div>
                        <div class="col-span-2">
                            <span class="block text-xs text-gray-500 mb-1">Alamat Lengkap</span>
                            <span :class="employee.address ? 'font-medium text-gray-900 dark:text-gray-100 leading-relaxed block bg-gray-50 dark:bg-gray-800/50 p-2.5 rounded-lg border border-gray-100 dark:border-gray-700' : 'italic text-gray-400 font-normal block'">{{ employee.address || 'Tidak ada data alamat' }}</span>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Financial & System Info -->
                <div class="flex flex-col gap-4 h-full xl:col-span-1 md:col-span-2">
                    <CardWrapper class="p-0 overflow-hidden">
                        <div class="px-4 py-3 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex items-center gap-2">
                            <Wallet class="w-4 h-4 text-indigo-500" />
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Finansial & Pajak</h3>
                        </div>
                        <div class="p-5 grid grid-cols-2 gap-y-5 gap-x-4 text-sm">
                            <div class="col-span-1">
                                <span class="block text-xs text-gray-500 mb-1">Nama Bank</span>
                                <span :class="employee.bank_name ? 'font-medium text-gray-900 dark:text-gray-100' : 'italic text-gray-400 font-normal'">{{ employee.bank_name || 'Tidak ada bank' }}</span>
                            </div>
                            <div class="col-span-1">
                                <span class="block text-xs text-gray-500 mb-1">Nomor Rekening</span>
                                <span :class="employee.bank_account_number ? 'font-medium font-mono text-gray-900 dark:text-gray-100' : 'italic text-gray-400 font-normal'">{{ employee.bank_account_number || 'Tidak ada rekening' }}</span>
                            </div>
                            <div class="col-span-2">
                                <span class="block text-xs text-gray-500 mb-1">NPWP</span>
                                <span :class="employee.npwp ? 'font-medium font-mono text-gray-900 dark:text-gray-100 flex items-center gap-1.5' : 'italic text-gray-400 font-normal'">
                                    <FileText class="w-4 h-4 text-gray-400" v-if="employee.npwp"/> 
                                    {{ employee.npwp || 'Tidak ada data NPWP' }}
                                </span>
                            </div>
                        </div>
                    </CardWrapper>

                    <CardWrapper class="p-0 overflow-hidden flex-1 flex flex-col">
                        <div class="px-4 py-3 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex items-center gap-2 shrink-0">
                            <ShieldCheck class="w-4 h-4 text-indigo-500" />
                            <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Akun Sistem</h3>
                        </div>
                        <div class="p-4 flex-1 flex flex-col justify-center">
                            <div v-if="employee.user" class="flex items-start gap-3 bg-green-50 dark:bg-green-900/10 p-3.5 rounded-lg border border-green-100 dark:border-green-800/40">
                                <CheckCircle2 class="w-5 h-5 text-green-500 shrink-0 mt-0.5" />
                                <div>
                                    <p class="text-sm font-semibold text-green-900 dark:text-green-300">{{ employee.user.full_name }}</p>
                                    <p class="text-xs text-green-700 dark:text-green-400 mt-1 font-mono bg-green-100/50 dark:bg-green-900/30 inline-block px-1.5 py-0.5 rounded">{{ employee.user.email }}</p>
                                    <p class="text-[10px] text-green-600 dark:text-green-500 mt-2 uppercase tracking-wider font-bold">Terhubung & Aktif</p>
                                </div>
                            </div>
                            <div v-else class="flex items-center gap-3 bg-gray-50 dark:bg-gray-800/50 p-4 rounded-lg border border-gray-200 dark:border-gray-700">
                                <User class="w-5 h-5 text-gray-400 shrink-0" />
                                <div>
                                    <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Belum memiliki akun login</p>
                                    <p class="text-xs text-gray-500 mt-1">Karyawan ini tidak bisa login ke sistem.</p>
                                </div>
                            </div>
                        </div>
                    </CardWrapper>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

