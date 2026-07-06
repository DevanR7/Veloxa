<script setup>
import { useForm, Link, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import { 
    ArrowLeft, UserSquare, User, Mail, Phone, MapPin, 
    Calendar, Building2, Briefcase, FileSignature, 
    Wallet, Hash, FileText, Save 
} from 'lucide-vue-next';
import dayjs from 'dayjs';

const props = defineProps({
    departments: Array,
    jobTitles: Array,
    branches: Array,
});

const form = useForm({
    employee_code: '',
    agent_code: '',
    nik: '',
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    gender: 'L',
    birth_place: '',
    birth_date: null,
    address: '',
    hire_date: null,
    department_id: '',
    job_title_id: '',
    branch_id: '',
    employment_status: 'permanent',
    bank_name: '',
    bank_account_number: '',
    npwp: '',
    create_user_account: false,
});

const genderOptions = [
    { label: 'Laki-laki', value: 'L' },
    { label: 'Perempuan', value: 'P' }
];

const contractOptions = [
    { label: 'Karyawan Tetap (PKWTT)', value: 'permanent' },
    { label: 'Karyawan Kontrak (PKWT)', value: 'contract' },
    { label: 'Masa Percobaan (Probation)', value: 'probation' },
    { label: 'Magang (Intern)', value: 'intern' },
    { label: 'Pekerja Lepas (Freelance)', value: 'freelance' },
    { label: 'Paruh Waktu (Part-time)', value: 'part_time' },
];

const submit = () => {
    form.transform((data) => ({
        ...data,
        birth_date: data.birth_date ? dayjs(data.birth_date).format('YYYY-MM-DD') : null,
        hire_date: data.hire_date ? dayjs(data.hire_date).format('YYYY-MM-DD') : null,
    })).post(route('admin.employees.store'));
};
</script>

<template>
    <Head title="Tambah Karyawan Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Tambah Karyawan Baru" subtitle="Lengkapi formulir di bawah ini untuk menambahkan data karyawan baru ke dalam sistem.">
            <Link :href="route('admin.employees.index')">
                <SecondaryButton label="Kembali" :icon="ArrowLeft" />
            </Link>
        </PageHeader>

        <div class="max-w-4xl mx-auto">
            <form @submit.prevent="submit" class="pb-12">
                <CardWrapper class="mb-6 p-6">
                    <div class="border-b border-gray-200 dark:border-gray-700 pb-4 mb-6">
                        <h3 class="text-lg font-semibold leading-6 text-gray-900 dark:text-gray-100 flex items-center gap-2">
                            <UserSquare class="w-5 h-5 text-indigo-500" />
                            Informasi Pribadi & Kontak
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">Biodata dasar karyawan dan informasi kontak darurat.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="md:col-span-2 grid grid-cols-1 md:grid-cols-3 gap-6">
                            <TextInput id="employee_code" v-model="form.employee_code" label="ID Karyawan *" :leftIcon="Hash" type="text" required placeholder="Cth: EMP20260701" :errorMessage="form.errors.employee_code" />
                            <TextInput id="agent_code" v-model="form.agent_code" label="Kode Sales/Agen (Opsional)" :leftIcon="Hash" type="text" placeholder="Cth: SLS-001" :errorMessage="form.errors.agent_code" />
                            <TextInput id="nik" v-model="form.nik" label="NIK KTP (Opsional)" :leftIcon="Hash" type="text" placeholder="16 digit NIK" :errorMessage="form.errors.nik" />
                        </div>

                        <div>
                            <TextInput id="first_name" v-model="form.first_name" label="Nama Depan *" :leftIcon="User" type="text" required placeholder="Cth: Ahmad" :errorMessage="form.errors.first_name" />
                        </div>
                        <div>
                            <TextInput id="last_name" v-model="form.last_name" label="Nama Belakang" :leftIcon="User" type="text" placeholder="Cth: Fauzi (opsional)" :errorMessage="form.errors.last_name" />
                        </div>

                        <div>
                            <TextInput id="email" v-model="form.email" label="Alamat Email" :leftIcon="Mail" type="email" placeholder="Cth: ahmad.fauzi@company.com" :errorMessage="form.errors.email" />
                        </div>
                        <div>
                            <TextInput id="phone" v-model="form.phone" label="No. Telepon / WA" :leftIcon="Phone" type="text" placeholder="Cth: 081234567890" :errorMessage="form.errors.phone" />
                        </div>

                        <div>
                            <SelectInput v-model="form.gender" label="Jenis Kelamin *" :leftIcon="User" :options="genderOptions" optionLabel="label" optionValue="value" :showClear="false" :filter="false" required :errorMessage="form.errors.gender" />
                        </div>

                        <div>
                            <TextInput id="birth_place" v-model="form.birth_place" label="Tempat Lahir" :leftIcon="MapPin" type="text" placeholder="Cth: Jakarta" :errorMessage="form.errors.birth_place" />
                        </div>
                        <div>
                            <DateInput id="birth_date" v-model="form.birth_date" label="Tanggal Lahir" :errorMessage="form.errors.birth_date" />
                        </div>

                        <div class="md:col-span-2">
                            <TextInput id="address" v-model="form.address" label="Alamat Lengkap" :leftIcon="MapPin" type="text" placeholder="Masukkan alamat lengkap tinggal saat ini" :errorMessage="form.errors.address" />
                        </div>
                    </div>
                </CardWrapper>

                <CardWrapper class="mb-6 p-6">
                    <div class="border-b border-gray-200 dark:border-gray-700 pb-4 mb-6">
                        <h3 class="text-lg font-semibold leading-6 text-gray-900 dark:text-gray-100 flex items-center gap-2">
                            <Briefcase class="w-5 h-5 text-indigo-500" />
                            Informasi Pekerjaan
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">Posisi, departemen, cabang penempatan, dan status kontrak.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <SelectInput v-model="form.department_id" label="Departemen *" :leftIcon="Building2" :options="departments" optionLabel="name" optionValue="id" placeholder="Pilih Departemen..." required :errorMessage="form.errors.department_id" />
                        </div>
                        <div>
                            <SelectInput v-model="form.job_title_id" label="Jabatan *" :leftIcon="Briefcase" :options="jobTitles" optionLabel="name" optionValue="id" placeholder="Pilih Jabatan..." required :errorMessage="form.errors.job_title_id" />
                        </div>

                        <div>
                            <SelectInput v-model="form.branch_id" label="Penempatan Cabang (Opsional)" :leftIcon="MapPin" :options="branches" optionLabel="name" optionValue="id" placeholder="Pilih Cabang (Pusat)..." :errorMessage="form.errors.branch_id" />
                        </div>
                        <div>
                            <SelectInput v-model="form.employment_status" label="Status Kontrak *" :leftIcon="FileSignature" :options="contractOptions" optionLabel="label" optionValue="value" :showClear="false" :filter="false" required :errorMessage="form.errors.employment_status" />
                        </div>

                        <div class="md:col-span-2">
                            <DateInput id="hire_date" v-model="form.hire_date" label="Tanggal Mulai Bekerja *" required :errorMessage="form.errors.hire_date" />
                        </div>
                    </div>
                </CardWrapper>

                <CardWrapper class="mb-6 p-6">
                    <div class="border-b border-gray-200 dark:border-gray-700 pb-4 mb-6">
                        <h3 class="text-lg font-semibold leading-6 text-gray-900 dark:text-gray-100 flex items-center gap-2">
                            <Wallet class="w-5 h-5 text-indigo-500" />
                            Informasi Finansial & Pajak
                        </h3>
                        <p class="mt-1 text-sm text-gray-500">Nomor rekening pembayaran gaji dan profil perpajakan.</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <TextInput id="bank_name" v-model="form.bank_name" label="Nama Bank" :leftIcon="Building2" type="text" placeholder="Cth: BCA, Mandiri" :errorMessage="form.errors.bank_name" />
                        </div>
                        <div>
                            <TextInput id="bank_account_number" v-model="form.bank_account_number" label="Nomor Rekening" :leftIcon="FileText" type="text" placeholder="Masukkan nomor rekening bank" :errorMessage="form.errors.bank_account_number" />
                        </div>
                        <div class="md:col-span-2">
                            <TextInput id="npwp" v-model="form.npwp" label="NPWP" :leftIcon="FileText" type="text" placeholder="Masukkan nomor NPWP (15 digit)" :errorMessage="form.errors.npwp" />
                        </div>
                    </div>
                    
                    <div class="mt-8 p-4 bg-indigo-50/50 dark:bg-indigo-900/20 border border-indigo-100 dark:border-indigo-800 rounded-lg">
                        <label class="flex items-start">
                            <input type="checkbox" v-model="form.create_user_account" class="rounded border-indigo-300 text-indigo-600 shadow-sm focus:ring-indigo-500 mt-1" />
                            <div class="ml-3">
                                <span class="text-sm font-medium text-indigo-900 dark:text-indigo-300 block">Otomatis buatkan Akun Login (User) untuk karyawan ini</span>
                                <span class="text-xs text-indigo-700 dark:text-indigo-400 mt-1 block">Jika dicentang, pastikan Alamat Email terisi. Akun akan dibuat dengan password default <strong>'password123'</strong>.</span>
                            </div>
                        </label>
                    </div>

                    <div class="flex justify-end mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
                        <PrimaryButton type="submit" :class="{ 'opacity-50 cursor-not-allowed': form.processing }" :disabled="form.processing" :isLoading="form.processing" label="Simpan Data Karyawan" :icon="Save" />
                    </div>
                </CardWrapper>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
