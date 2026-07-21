<script setup>
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { computed, watch, ref } from 'vue';
import axios from 'axios';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import FileInput from '@/Components/Form/FileInput.vue';
import { ArrowLeft, Briefcase, Calendar, FileText, Hash, Link as LinkIcon, User } from 'lucide-vue-next';
import Tag from 'primevue/tag';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import { useDraft } from '@/Composables/useDraft.js';

const props = defineProps({
    employees: Array,
    departments: Array,
    jobTitles: Array,
});

const employeeOptions = computed(() =>
    (props.employees ?? []).map(e => ({ label: `${e.first_name} ${e.last_name || ''}`.trim(), value: e.id }))
);

const departmentOptions = computed(() =>
    (props.departments ?? []).map(d => ({ label: d.name, value: d.id }))
);

const jobTitleOptions = computed(() =>
    (props.jobTitles ?? []).map(j => ({ label: j.name, value: j.id }))
);

const typeOptions = [
    { label: 'PKWT (Kontrak)', value: 'pkwt' },
    { label: 'PKWTT (Tetap)', value: 'pkwtt' },
    { label: 'Magang (Internship)', value: 'internship' },
    { label: 'Harian (Daily)', value: 'daily' },
    { label: 'Freelance', value: 'freelance' }
];

const form = useForm({
    employee_id: null,
    department_id: null,
    job_title_id: null,
    basic_salary: null,
    contract_type: 'pkwt',
    contract_category: 'new',
    start_date: null,
    effective_date: null,
    end_date: null,
    probation_end_date: null,
    status: 'draft',
    notes: '',
    document_files: [],
});

// Auto-adjust end_date requirement based on contract type
watch(() => form.contract_type, (newVal) => {
    if (newVal === 'pkwtt') {
        form.end_date = null;
    } else {
        form.probation_end_date = null;
    }
});

const formatLocal = (date, includeTime = false) => {
    if (!date) return null;
    const d = new Date(date);
    if (isNaN(d.getTime())) return null;
    const pad = (n) => (n < 10 ? '0' + n : n);
    const datePart = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    if (!includeTime) return datePart;
    return `${datePart} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
};

const { lastSaved, hasDraftLoaded, clearDraftAndReload, clearDraft } = useDraft('draft_contract_create', form);

const submit = () => {
    form.transform((data) => {
        let transformed = { ...data };
        if (data.start_date) transformed.start_date = formatLocal(data.start_date, true);
        if (data.end_date) transformed.end_date = formatLocal(data.end_date, true);
        if (data.effective_date) transformed.effective_date = formatLocal(data.effective_date, true);
        if (data.probation_end_date) transformed.probation_end_date = formatLocal(data.probation_end_date, true);
        return transformed;
    }).post(route('admin.employee-contracts.store'), {
        preserveScroll: true,
        onSuccess: () => {
            clearDraft();
        }
    });
};
</script>

<template>
    <Head title="Tambah Kontrak Kerja" />
    
    <AuthenticatedLayout>
        <PageHeader title="Buat Kontrak Karyawan" subtitle="Buat kontrak baru, magang, atau harian untuk karyawan yang sudah terdaftar.">
            <Link :href="route('admin.employee-contracts.index')">
                <SecondaryButton label="Kembali" :icon="ArrowLeft" />
            </Link>
        </PageHeader>

        <form @submit.prevent="submit" class="pb-12 space-y-6 max-w-6xl mx-auto">
            <!-- Section 1: Data Karyawan & Kontrak -->
            <CardWrapper>
                <CardSection title="Data Karyawan & Jabatan" :icon="User">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <SelectInput
                            label="Karyawan *"
                            v-model="form.employee_id"
                            :options="employeeOptions"
                            :errorMessage="form.errors.employee_id"
                            placeholder="Pilih Karyawan..."
                            required
                            class="md:col-span-2"
                        />
                        <SelectInput
                            label="Departemen"
                            v-model="form.department_id"
                            :options="departmentOptions"
                            :errorMessage="form.errors.department_id"
                            placeholder="Pilih Departemen (Opsional)"
                        />
                        <SelectInput
                            label="Jabatan"
                            v-model="form.job_title_id"
                            :options="jobTitleOptions"
                            :errorMessage="form.errors.job_title_id"
                            placeholder="Pilih Jabatan (Opsional)"
                        />
                        <TextInput
                            label="Gaji Pokok (Opsional)"
                            type="number"
                            v-model="form.basic_salary"
                            :errorMessage="form.errors.basic_salary"
                            placeholder="Contoh: 5000000"
                        />
                        <SelectInput
                            v-model="form.contract_type"
                            label="Tipe Kontrak *"
                            :options="typeOptions"
                            optionLabel="label"
                            optionValue="value"
                            :filter="false"
                            :showClear="false"
                            :errorMessage="form.errors.contract_type"
                            required
                            class="md:col-span-2"
                        />
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Section 2: Masa Berlaku -->
            <CardWrapper>
                <CardSection title="Masa Berlaku" :icon="Calendar">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <DateInput
                            v-model="form.start_date"
                            label="Periode Mulai *"
                            :showTime="true"
                            dateFormat="yy-mm-dd"
                            :errorMessage="form.errors.start_date"
                            required
                        />
                        <DateInput
                            label="Periode Selesai"
                            v-model="form.end_date"
                            :errorMessage="form.errors.end_date"
                            :minDate="form.start_date"
                            :disabled="form.contract_type === 'pkwtt'"
                            :required="['pkwt', 'internship', 'freelance', 'daily'].includes(form.contract_type)"
                            :showTime="true"
                            dateFormat="yy-mm-dd"
                        />
                        <DateInput
                            v-model="form.effective_date"
                            label="Tanggal Efektif Berlaku"
                            :showTime="true"
                            dateFormat="yy-mm-dd"
                            :errorMessage="form.errors.effective_date"
                        />
                        <DateInput
                            v-if="form.contract_type === 'pkwtt'"
                            label="Batas Masa Percobaan"
                            v-model="form.probation_end_date"
                            :errorMessage="form.errors.probation_end_date"
                            :minDate="form.start_date"
                            :showTime="true"
                            dateFormat="yy-mm-dd"
                        />
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Section 3: Lampiran & Catatan -->
            <CardWrapper>
                <CardSection title="Lampiran & Catatan Tambahan" :icon="FileText">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <FileInput
                                v-model="form.document_files"
                                label="Lampiran Dokumen Kontrak"
                                accept=".pdf,.jpg,.jpeg,.png"
                                :multiple="true"
                                :errorMessage="form.errors.document_files"
                            />
                            <p class="text-[11px] text-gray-500 mt-1">
                                Mendukung: PDF, JPG, PNG. Maks 5MB per file.
                            </p>
                        </div>
                        <TextareaInput
                            v-model="form.notes"
                            label="Catatan Tambahan"
                            placeholder="Cth: Kontrak perpanjangan ke-2"
                            :errorMessage="form.errors.notes"
                            rows="4"
                        />
                    </div>
                </CardSection>
            </CardWrapper>

            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan sebagai Draft"
                :cancelHref="route('admin.employee-contracts.index')"
                :lastSaved="lastSaved"
                :hasDraftLoaded="hasDraftLoaded"
                @clearDraft="clearDraftAndReload"
            />
        </form>
    </AuthenticatedLayout>
</template>
