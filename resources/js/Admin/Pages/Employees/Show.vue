<script setup>
import { Link, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import Tag from 'primevue/tag';
import { 
    ArrowLeft, Edit, UserSquare, Briefcase, Wallet, 
    Mail, Phone, MapPin, Calendar, Building2, 
    CreditCard, Fingerprint, ShieldCheck, CheckCircle2, UserCog
} from 'lucide-vue-next';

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
        'permanent': 'Tetap (PKWTT)',
        'contract': 'Kontrak (PKWT)',
        'intern': 'Magang',
    };
    return labels[status] || status;
};
</script>

<template>
    <Head :title="`Detail Karyawan: ${employee.first_name}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="`Detail Karyawan: ${employee.first_name} ${employee.last_name || ''}`" 
            :subtitle="`NIK: ${employee.employee_code}`"
        >
            <div class="flex gap-2">
                <Link :href="route('admin.employees.index')">
                    <SecondaryButton label="Kembali" :icon="ArrowLeft" />
                </Link>
                <Link :href="route('admin.employees.edit', employee.id)" v-if="$page.props.auth.user?.permissions.includes('edit-employees')">
                    <SecondaryButton label="Edit Karyawan" :icon="Edit" />
                </Link>
            </div>
        </PageHeader>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 pb-12">
            <!-- Left Column: Profile Card -->
            <div class="lg:col-span-1 space-y-6">
                <CardWrapper class="p-6 text-center">
                    <div class="w-24 h-24 mx-auto rounded-full bg-indigo-100 dark:bg-indigo-900/50 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-bold text-3xl mb-4">
                        {{ employee.first_name.charAt(0) }}
                    </div>
                    <h3 class="text-xl font-bold text-gray-900 dark:text-gray-100">{{ employee.first_name }} {{ employee.last_name }}</h3>
                    <p class="text-gray-500 dark:text-gray-400 mb-4">{{ employee.job_title?.name || '-' }}</p>
                    
                    <div class="flex flex-col gap-2 justify-center items-center">
                        <Tag :value="getStatusLabel(employee.status)" :severity="getStatusColor(employee.status)" class="w-full justify-center text-sm py-1" />
                        <Tag :value="getEmploymentStatusLabel(employee.employment_status)" severity="info" class="w-full justify-center text-sm py-1" />
                    </div>
                </CardWrapper>

                <CardWrapper class="p-6">
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 uppercase tracking-wider mb-4 border-b border-gray-100 dark:border-gray-800 pb-2">Kontak Cepat</h4>
                    <div class="space-y-4">
                        <div class="flex items-center gap-3 text-sm">
                            <div class="w-8 h-8 rounded-full bg-gray-50 dark:bg-gray-800 flex items-center justify-center shrink-0">
                                <Mail class="w-4 h-4 text-gray-500" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-gray-500 text-xs">Email</p>
                                <p class="text-gray-900 dark:text-gray-100 font-medium truncate">{{ employee.email || '-' }}</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 text-sm">
                            <div class="w-8 h-8 rounded-full bg-gray-50 dark:bg-gray-800 flex items-center justify-center shrink-0">
                                <Phone class="w-4 h-4 text-gray-500" />
                            </div>
                            <div class="min-w-0">
                                <p class="text-gray-500 text-xs">Telepon / WhatsApp</p>
                                <p class="text-gray-900 dark:text-gray-100 font-medium truncate">{{ employee.phone || '-' }}</p>
                            </div>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Right Column: Details -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Personal Info -->
                <CardWrapper class="p-0 overflow-hidden">
                    <div class="p-6 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex items-center gap-2">
                        <UserSquare class="w-5 h-5 text-indigo-500" />
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Informasi Pribadi</h3>
                    </div>
                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <p class="text-sm text-gray-500 mb-1 flex items-center gap-1.5"><Fingerprint class="w-4 h-4" /> NIK Karyawan</p>
                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ employee.employee_code }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 mb-1 flex items-center gap-1.5"><UserCog class="w-4 h-4" /> Jenis Kelamin</p>
                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ employee.gender === 'L' ? 'Laki-laki' : (employee.gender === 'P' ? 'Perempuan' : '-') }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-sm text-gray-500 mb-1 flex items-center gap-1.5"><Calendar class="w-4 h-4" /> Tempat, Tanggal Lahir</p>
                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ employee.birth_place || '-' }}, {{ employee.birth_date || '-' }}</p>
                        </div>
                        <div class="md:col-span-2">
                            <p class="text-sm text-gray-500 mb-1 flex items-center gap-1.5"><MapPin class="w-4 h-4" /> Alamat Lengkap</p>
                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ employee.address || '-' }}</p>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Employment Info -->
                <CardWrapper class="p-0 overflow-hidden">
                    <div class="p-6 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex items-center gap-2">
                        <Briefcase class="w-5 h-5 text-indigo-500" />
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Informasi Pekerjaan</h3>
                    </div>
                    <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <p class="text-sm text-gray-500 mb-1 flex items-center gap-1.5"><Building2 class="w-4 h-4" /> Departemen</p>
                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ employee.department?.name || '-' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 mb-1 flex items-center gap-1.5"><MapPin class="w-4 h-4" /> Cabang Penempatan</p>
                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ employee.branch?.name || 'Kantor Pusat' }}</p>
                        </div>
                        <div>
                            <p class="text-sm text-gray-500 mb-1 flex items-center gap-1.5"><Calendar class="w-4 h-4" /> Tanggal Bergabung (Hire Date)</p>
                            <p class="font-medium text-gray-900 dark:text-gray-100">{{ employee.hire_date || '-' }}</p>
                        </div>
                        <div v-if="employee.resignation_date">
                            <p class="text-sm text-gray-500 mb-1 flex items-center gap-1.5"><Calendar class="w-4 h-4 text-red-500" /> Tanggal Keluar</p>
                            <p class="font-medium text-red-600">{{ employee.resignation_date }}</p>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Financial Info -->
                <CardWrapper class="p-0 overflow-hidden">
                    <div class="p-6 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex items-center gap-2">
                        <Wallet class="w-5 h-5 text-indigo-500" />
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Informasi Finansial & Pajak</h3>
                    </div>
                    <div class="p-6">
                        <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-4 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 pb-4 border-b border-gray-200 dark:border-gray-700">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-900/40 flex items-center justify-center">
                                        <Building2 class="w-5 h-5 text-blue-600 dark:text-blue-400" />
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Nama Bank</p>
                                        <p class="font-semibold text-gray-900 dark:text-gray-100">{{ employee.bank_name || 'Belum diatur' }}</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2 pb-4 border-b border-gray-200 dark:border-gray-700">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/40 flex items-center justify-center">
                                        <CreditCard class="w-5 h-5 text-emerald-600 dark:text-emerald-400" />
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">Nomor Rekening</p>
                                        <p class="font-mono font-medium text-gray-900 dark:text-gray-100">{{ employee.bank_account_number || 'Belum diatur' }}</p>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-2">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-orange-100 dark:bg-orange-900/40 flex items-center justify-center">
                                        <FileText class="w-5 h-5 text-orange-600 dark:text-orange-400" />
                                    </div>
                                    <div>
                                        <p class="text-sm text-gray-500">NPWP</p>
                                        <p class="font-mono font-medium text-gray-900 dark:text-gray-100">{{ employee.npwp || 'Belum diatur' }}</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <!-- System Account -->
                <CardWrapper class="p-0 overflow-hidden">
                    <div class="p-6 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex items-center gap-2">
                        <ShieldCheck class="w-5 h-5 text-indigo-500" />
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Akun Sistem Terkait</h3>
                    </div>
                    <div class="p-6">
                        <div v-if="employee.user" class="flex items-center gap-4 bg-green-50 dark:bg-green-900/20 p-4 rounded-xl border border-green-100 dark:border-green-800">
                            <CheckCircle2 class="w-8 h-8 text-green-500" />
                            <div>
                                <p class="text-sm font-medium text-green-800 dark:text-green-300">Terkoneksi dengan akun pengguna</p>
                                <p class="text-xs text-green-600 dark:text-green-400 mt-1">
                                    <strong>{{ employee.user.name }}</strong> ({{ employee.user.email }})
                                </p>
                            </div>
                        </div>
                        <div v-else class="flex items-center gap-4 bg-gray-50 dark:bg-gray-800/50 p-4 rounded-xl border border-gray-200 dark:border-gray-700">
                            <div class="w-8 h-8 rounded-full bg-gray-200 dark:bg-gray-700 flex items-center justify-center shrink-0">
                                <User class="w-4 h-4 text-gray-400" />
                            </div>
                            <div>
                                <p class="text-sm font-medium text-gray-700 dark:text-gray-300">Belum ada akun pengguna</p>
                                <p class="text-xs text-gray-500 mt-1">Karyawan ini tidak terhubung dengan akun sistem manapun.</p>
                            </div>
                        </div>
                    </div>
                </CardWrapper>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
