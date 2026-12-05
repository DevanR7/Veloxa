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
import Badge from '@/Components/Badge.vue';

import { 
    Briefcase, 
    ArrowLeft, 
    Save, 
    Calendar, 
    Coins, 
    UserCheck, 
    Building2,
    FileText,
    AlertCircle
} from 'lucide-vue-next';

const props = defineProps({
    project: Object,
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
    { label: 'Draf', value: 'draft' },
    { label: 'Aktif', value: 'active' },
    { label: 'Ditunda', value: 'on_hold' },
    { label: 'Selesai', value: 'completed' },
];

const form = useForm({
    name: props.project.name || '',
    client_id: props.project.client_id || '',
    manager_id: props.project.manager_id || '',
    start_date: props.project.start_date ? props.project.start_date.split('T')[0] : '',
    end_date: props.project.end_date ? props.project.end_date.split('T')[0] : '',
    estimated_budget: Number(props.project.estimated_budget) || 0,
    estimated_revenue: Number(props.project.estimated_revenue) || 0,
    status: props.project.status || 'draft',
    description: props.project.description || '',
});

const submit = () => {
    if (form.processing) return;
    form.put(route('admin.projects.update', props.project.project_id));
};
</script>

<template>
    <Head :title="`Edit Proyek: ${project.name}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="`Edit Proyek: ${project.project_number}`" 
            :subtitle="`Perbarui rincian, timeline, dan anggaran untuk proyek '${project.name}'.`"
        >
            <div class="flex items-center gap-2">
                <Link :href="route('admin.projects.show', project.project_id)">
                    <SecondaryButton :icon="ArrowLeft" label="Kembali ke Detail" />
                </Link>
            </div>
        </PageHeader>

        <form @submit.prevent="submit" class="max-w-4xl mx-auto space-y-6">
            <!-- NOTIFIKASI INFORMASI NOMOR DOKUMEN -->
            <div 
                v-if="project.project_number?.startsWith('DRAFT-')" 
                class="p-4 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 rounded-lg flex items-start gap-3 text-amber-800 dark:text-amber-300 text-xs"
            >
                <AlertCircle :size="18" class="shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" />
                <div>
                    <p class="font-bold">Dokumen Berstatus Draf (SOP Late Numbering)</p>
                    <p class="mt-0.5">
                        Proyek ini saat ini menggunakan nomor draf sementara (<strong>{{ project.project_number }}</strong>). Jika status diubah menjadi <strong>Aktif</strong>, sistem akan secara otomatis menerbitkan Nomor Dokumen Resmi ERP.
                    </p>
                </div>
            </div>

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

                    <!-- Status Proyek -->
                    <div>
                        <SelectInput 
                            v-model="form.status" 
                            label="Status Proyek" 
                            :options="statusOptions" 
                            :errorMessage="form.errors.status" 
                            required 
                        />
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
                <Link :href="route('admin.projects.show', project.project_id)">
                    <SecondaryButton label="Batal" :disabled="form.processing" />
                </Link>
                <PrimaryButton 
                    type="submit" 
                    :icon="Save" 
                    :label="form.processing ? 'Menyimpan Perubahan...' : 'Simpan Perubahan'" 
                    :disabled="form.processing" 
                />
            </div>
        </form>
    </AuthenticatedLayout>
</template>
