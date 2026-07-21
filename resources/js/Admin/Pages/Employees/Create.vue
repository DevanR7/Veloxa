<script setup>
import { useForm, Link, Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import { 
    ArrowLeft, UserSquare, User, Mail, Phone, MapPin, 
    Calendar, Building2, Briefcase, Wallet, Hash, 
    FileText, ShieldCheck
} from 'lucide-vue-next';
import dayjs from 'dayjs';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import { useDraft } from '@/Composables/useDraft.js';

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
    branch_id: '',
    bank_name: '',
    bank_account_number: '',
    npwp: '',
    photo: null,
    create_user_account: 'none',
});

const portalAccessOptions = [
    { label: 'Tidak Ada Akses (Abaikan)', value: 'none' },
    { label: 'Otomatis Buat Akun Default', value: 'auto' },
    { label: 'Buat Akun Manual', value: 'manual' }
];

const genderOptions = [
    { label: 'Laki-laki', value: 'L' },
    { label: 'Perempuan', value: 'P' }
];

const { lastSaved, hasDraftLoaded, clearDraftAndReload, clearDraft } = useDraft('draft_employee_create', form);

const submit = () => {
    form.transform((data) => ({
        ...data,
        birth_date: data.birth_date ? dayjs(data.birth_date).format('YYYY-MM-DD') : null,
        hire_date: data.hire_date ? dayjs(data.hire_date).format('YYYY-MM-DD') : null,
    })).post(route('admin.employees.store'), {
        onSuccess: () => {
            clearDraft();
        }
    });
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

        <div class="w-full mx-auto">
            <form @submit.prevent="submit" class="pb-12 space-y-6">
                <!-- Section 1: Profil Utama (Foto, Identitas, Kontak) -->
                <CardWrapper>
                    <CardSection title="Profil Utama" :icon="UserSquare">
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                            <!-- Foto -->
                            <div class="lg:col-span-3 flex flex-col items-center justify-start border-b lg:border-b-0 lg:border-r border-gray-100 dark:border-gray-800 pb-6 lg:pb-0 lg:pr-6">
                                <ImageCropperInput 
                                    v-model="form.photo" 
                                    :errorMessage="form.errors.photo" 
                                />
                                <p class="text-[10px] text-gray-400 mt-2 text-center">Rekomendasi rasio 1:1, maks 2MB</p>
                            </div>
                            
                            <!-- Identitas & Kontak -->
                            <div class="lg:col-span-9 grid grid-cols-1 md:grid-cols-3 gap-4">
                                <TextInput id="employee_code" v-model="form.employee_code" label="ID Karyawan *" :leftIcon="Hash" type="text" required placeholder="Cth: EMP20260701" :errorMessage="form.errors.employee_code" />
                                <TextInput id="first_name" v-model="form.first_name" label="Nama Depan *" :leftIcon="User" type="text" required placeholder="Cth: Ahmad" :errorMessage="form.errors.first_name" />
                                <TextInput id="last_name" v-model="form.last_name" label="Nama Belakang" :leftIcon="User" type="text" placeholder="Opsional" :errorMessage="form.errors.last_name" />
                                
                                <TextInput id="email" v-model="form.email" label="Alamat Email" :leftIcon="Mail" type="email" placeholder="Cth: ahmad@company.com" :errorMessage="form.errors.email" />
                                <TextInput id="phone" v-model="form.phone" label="No. Telepon / WA" :leftIcon="Phone" type="text" placeholder="Cth: 081234567890" :errorMessage="form.errors.phone" />
                                <SelectInput v-model="form.gender" label="Jenis Kelamin *" :leftIcon="User" :options="genderOptions" optionLabel="label" optionValue="value" :showClear="false" :filter="false" required :errorMessage="form.errors.gender" />
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Section 2: Informasi Tambahan -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    <CardWrapper>
                        <CardSection title="Data Kependudukan" :icon="MapPin">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <TextInput id="nik" v-model="form.nik" label="NIK KTP (Opsional)" :leftIcon="Hash" type="text" placeholder="16 digit NIK" :errorMessage="form.errors.nik" class="md:col-span-2" />
                                <TextInput id="birth_place" v-model="form.birth_place" label="Tempat Lahir" :leftIcon="MapPin" type="text" placeholder="Cth: Jakarta" :errorMessage="form.errors.birth_place" />
                                <DateInput id="birth_date" v-model="form.birth_date" label="Tanggal Lahir" :errorMessage="form.errors.birth_date" />
                                <TextInput id="address" v-model="form.address" label="Alamat Lengkap" :leftIcon="MapPin" type="text" placeholder="Alamat tinggal saat ini" :errorMessage="form.errors.address" class="md:col-span-2" />
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Pekerjaan & Penempatan" :icon="Briefcase">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <SelectInput v-model="form.branch_id" label="Cabang" :leftIcon="MapPin" :options="branches" optionLabel="name" optionValue="id" placeholder="Pilih Cabang (Pusat)..." :errorMessage="form.errors.branch_id" class="md:col-span-2" />
                                <TextInput id="agent_code" v-model="form.agent_code" label="Kode Sales (Opsional)" :leftIcon="Hash" type="text" placeholder="Cth: SLS-001" :errorMessage="form.errors.agent_code" />
                                <DateInput id="hire_date" v-model="form.hire_date" label="Tgl Mulai Berkerja *" required :errorMessage="form.errors.hire_date" />
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <!-- Section 3: Finansial & Login -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <CardWrapper class="lg:col-span-2">
                        <CardSection title="Finansial & Pajak" :icon="Wallet">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <TextInput id="bank_name" v-model="form.bank_name" label="Nama Bank" :leftIcon="Building2" type="text" placeholder="Cth: BCA" :errorMessage="form.errors.bank_name" />
                                <TextInput id="bank_account_number" v-model="form.bank_account_number" label="Nomor Rekening" :leftIcon="FileText" type="text" placeholder="No Rekening" :errorMessage="form.errors.bank_account_number" />
                                <TextInput id="npwp" v-model="form.npwp" label="NPWP" :leftIcon="FileText" type="text" placeholder="15 Digit NPWP" :errorMessage="form.errors.npwp" />
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Akses Portal" :icon="ShieldCheck">
                            <div class="flex flex-col h-full justify-center space-y-3 pb-2">
                                <SelectInput 
                                    label="Konfigurasi Akun Sistem"
                                    v-model="form.create_user_account"
                                    :options="portalAccessOptions"
                                    :errorMessage="form.errors.create_user_account"
                                    :filter="false"
                                    :showClear="false"
                                />
                                <p v-if="form.create_user_account === 'auto'" class="text-[11px] text-gray-500 leading-relaxed bg-blue-50/50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-900/30 p-2.5 rounded-md">
                                    Akun akan dibuat dalam status <span class="font-semibold text-blue-600 dark:text-blue-400">Pending Approval</span> dengan password: <code class="font-mono bg-white dark:bg-gray-800 px-1 py-0.5 rounded text-gray-700 dark:text-gray-300">password123</code>.
                                </p>
                                <p v-else-if="form.create_user_account === 'manual'" class="text-[11px] text-gray-500 leading-relaxed bg-orange-50/50 dark:bg-orange-900/20 border border-orange-100 dark:border-orange-900/30 p-2.5 rounded-md">
                                    Setelah menyimpan, Anda akan otomatis dialihkan ke halaman form pembuatan User untuk karyawan ini.
                                </p>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>
                
                <FloatingFormActions 
                    :isProcessing="form.processing"
                    saveLabel="Simpan Data Karyawan"
                    :cancelHref="route('admin.employees.index')"
                    :lastSaved="lastSaved"
                    :hasDraftLoaded="hasDraftLoaded"
                    @clearDraft="clearDraftAndReload"
                />
            </form>
        </div>
    </AuthenticatedLayout>
</template>
