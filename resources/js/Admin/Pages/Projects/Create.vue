<script setup>
import { computed } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';

import { 
    Briefcase, 
    ArrowLeft, 
    Save, 
    Calendar, 
    Coins, 
    UserCheck, 
    Building2,
    FileText
} from 'lucide-vue-next';

const props = defineProps({
    clients: { type: Array, default: () => [] },
    managers: { type: Array, default: () => [] },
});

const clientOptions = computed(() => [
    { label: '-- Pilih Klien --', value: '' },
    ...props.clients.map(c => ({
        label: c.client_name,
        value: c.client_id
    }))
]);

const managerOptions = computed(() => [
    { label: '-- Tidak Ada PIC --', value: '' },
    ...props.managers.map(m => ({
        label: `${m.first_name} ${m.last_name || ''}`.trim(),
        value: m.id
    }))
]);

const statusOptions = [
    { label: 'Draf (SOP Draft Numbering)', value: 'draft' },
    { label: 'Aktif (Langsung Terbit Nomor Resmi)', value: 'active' },
    { label: 'Ditunda', value: 'on_hold' },
    { label: 'Selesai', value: 'completed' },
];

const form = useForm({
    name: '',
    client_id: '',
    manager_id: '',
    start_date: new Date().toISOString().split('T')[0],
    end_date: '',
    estimated_budget: 0,
    estimated_revenue: 0,
    status: 'draft',
    description: '',
});

const submit = () => {
    if (form.processing) return;
    form.post(route('admin.projects.store'));
};
</script>

<template>
    <Head title="Tambah Proyek Baru" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Tambah Proyek Baru" 
            subtitle="Daftarkan proyek kerja baru, tetapkan anggaran biaya estimasi, target pendapatan, dan PIC pelaksana."
        >
            <Link :href="route('admin.projects.index')">
                <SecondaryButton :icon="ArrowLeft" label="Kembali ke Daftar" />
            </Link>
        </PageHeader>

        <form @submit.prevent="submit" class="max-w-4xl mx-auto space-y-6">
            <!-- KARTU INFORMASI DASAR -->
            <CardWrapper>
                <CardHeader 
                    title="Informasi Dasar Proyek" 
                    description="Identitas proyek, klien pemesan, dan manajer proyek penanggung jawab."
                    :icon="Briefcase"
                />
                
                <div class="p-6 space-y-4">
                    <!-- Nama Proyek -->
                    <TextInput 
                        v-model="form.name" 
                        label="Nama Proyek" 
                        placeholder="Contoh: Instalasi HVAC Gedung Menara Sentosa" 
                        :errorMessage="form.errors.name" 
                        required 
                    />

                    <!-- Klien & PIC Manager -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <SelectInput 
                            v-model="form.client_id" 
                            label="Klien Pemesan" 
                            :options="clientOptions" 
                            :errorMessage="form.errors.client_id" 
                            required 
                        />

                        <SelectInput 
                            v-model="form.manager_id" 
                            label="Manajer Proyek / PIC" 
                            :options="managerOptions" 
                            :errorMessage="form.errors.manager_id" 
                        />
                    </div>

                    <!-- Tanggal Pelaksanaan -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <DateInput 
                            v-model="form.start_date" 
                            label="Tanggal Mulai" 
                            :errorMessage="form.errors.start_date" 
                            required 
                        />

                        <DateInput 
                            v-model="form.end_date" 
                            label="Estimasi Tanggal Selesai" 
                            :errorMessage="form.errors.end_date" 
                        />
                    </div>

                    <!-- Status Awal Proyek -->
                    <div>
                        <SelectInput 
                            v-model="form.status" 
                            label="Status Proyek" 
                            :options="statusOptions" 
                            :errorMessage="form.errors.status" 
                            required 
                        />
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                            *Jika status 'Draf', nomor dokumen akan menggunakan penomoran sementara draf (SOP Late Numbering) dan nomor resmi baru terbit saat proyek diaktifkan.
                        </p>
                    </div>
                </div>
            </CardWrapper>

            <!-- KARTU FINANSIAL & BUDGETING -->
            <CardWrapper>
                <CardHeader 
                    title="Anggaran & Target Finansial" 
                    description="Alokasi pagu anggaran biaya (budget) dan target pendapatan kontrak proyek."
                    :icon="Coins"
                />

                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <CurrencyInput 
                            v-model="form.estimated_budget" 
                            label="Estimasi Anggaran Biaya (Budget)" 
                            placeholder="0" 
                            :errorMessage="form.errors.estimated_budget" 
                        />

                        <CurrencyInput 
                            v-model="form.estimated_revenue" 
                            label="Estimasi Pendapatan (Target Kontrak)" 
                            placeholder="0" 
                            :errorMessage="form.errors.estimated_revenue" 
                        />
                    </div>

                    <TextareaInput 
                        v-model="form.description" 
                        label="Deskripsi & Lingkup Pekerjaan" 
                        placeholder="Rincian scope of work, spesifikasi teknis, atau catatan penting proyek..." 
                        :rows="4" 
                        :errorMessage="form.errors.description" 
                    />
                </div>
            </CardWrapper>

            <!-- ACTION BUTTONS -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <Link :href="route('admin.projects.index')">
                    <SecondaryButton label="Batal" :disabled="form.processing" />
                </Link>
                <PrimaryButton 
                    type="submit" 
                    :icon="Save" 
                    :label="form.processing ? 'Menyimpan...' : 'Simpan Proyek'" 
                    :disabled="form.processing" 
                />
            </div>
        </form>
    </AuthenticatedLayout>
</template>
