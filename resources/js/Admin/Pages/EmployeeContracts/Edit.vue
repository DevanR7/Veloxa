<script setup>
import { Head, useForm, router, Link } from '@inertiajs/vue3';
import { computed, watch, ref } from 'vue';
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
import Modal from '@/Components/UI/Modal.vue';
import { Download, Save, ArrowLeft, Eye, Trash2, AlertTriangle, Lock, User, Calendar, FileText } from 'lucide-vue-next';
import Tag from 'primevue/tag';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import { usePermissions } from '@/Admin/Composables/usePermissions';

const props = defineProps({
    contract: Object,
    employees: Array,
    departments: Array,
    jobTitles: Array,
});

const { hasPermission } = usePermissions();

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

const getStatusSeverity = (status) => {
    switch (status) {
        case 'active': return 'success';
        case 'pending': return 'warning';
        case 'draft': return 'secondary';
        case 'rejected': return 'danger';
        case 'expired': return 'danger';
        case 'terminated': return 'secondary';
        default: return 'info';
    }
};

const getStatusLabel = (status) => {
    switch (status) {
        case 'active': return 'Aktif';
        case 'pending': return 'Pending Approval';
        case 'draft': return 'Draft';
        case 'rejected': return 'Ditolak';
        case 'expired': return 'Kedaluwarsa';
        case 'terminated': return 'Dihentikan';
        default: return status;
    }
};

const form = useForm({
    _method: 'PUT',
    employee_id: props.contract.employee_id,
    department_id: props.contract.department_id,
    job_title_id: props.contract.job_title_id,
    basic_salary: props.contract.basic_salary,
    contract_type: props.contract.contract_type,
    contract_category: props.contract.contract_category,
    parent_contract_id: props.contract.parent_contract_id,
    start_date: props.contract.start_date ? new Date(props.contract.start_date) : null,
    effective_date: props.contract.effective_date ? new Date(props.contract.effective_date) : null,
    end_date: props.contract.end_date ? new Date(props.contract.end_date) : null,
    probation_end_date: props.contract.probation_end_date ? new Date(props.contract.probation_end_date) : null,
    status: props.contract.status,
    notes: props.contract.notes || '',
    existing_documents: Array.isArray(props.contract.document_path) ? [...props.contract.document_path] : (props.contract.document_path ? [props.contract.document_path] : []),
    document_files: [],
});

watch(() => form.contract_type, (newVal) => {
    if (newVal === 'pkwtt') {
        form.end_date = null;
    } else {
        form.probation_end_date = null;
    }
});

const isLocked = computed(() => {
    return !['draft', 'rejected'].includes(props.contract.status);
});

const canEdit = computed(() => !isLocked.value);

const formatLocal = (date, includeTime = false) => {
    if (!date) return null;
    const d = new Date(date);
    if (isNaN(d.getTime())) return null;
    const pad = (n) => (n < 10 ? '0' + n : n);
    const datePart = `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`;
    if (!includeTime) return datePart;
    return `${datePart} ${pad(d.getHours())}:${pad(d.getMinutes())}:${pad(d.getSeconds())}`;
};

const submit = () => {
    if (isLocked.value) return;
    form.transform((data) => {
        const payload = { ...data };
        if (payload.start_date) payload.start_date = formatLocal(payload.start_date, true);
        if (payload.effective_date) payload.effective_date = formatLocal(payload.effective_date, true);
        if (payload.end_date) payload.end_date = formatLocal(payload.end_date, true);
        if (payload.probation_end_date) payload.probation_end_date = formatLocal(payload.probation_end_date, true);
        return payload;
    }).post(route('admin.employee-contracts.update', props.contract.contract_id), {
        preserveScroll: true
    });
};

const showDocumentModal = ref(false);
const activeDocumentPreview = ref(null);

const openPreview = (path) => {
    activeDocumentPreview.value = path;
    showDocumentModal.value = true;
};

const removeExistingDocument = (index) => {
    form.existing_documents.splice(index, 1);
};
</script>

<template>
    <Head title="Edit Kontrak Kerja" />
    <AuthenticatedLayout>
        <PageHeader title="Edit Kontrak Kerja" subtitle="Perbarui data perjanjian kerja karyawan.">
            <Link :href="route('admin.employee-contracts.index')">
                <SecondaryButton label="Kembali" :icon="ArrowLeft" />
            </Link>
        </PageHeader>

        <div v-if="isLocked" class="max-w-6xl mx-auto mb-6 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800/50 rounded-xl p-4 flex items-start gap-3">
            <div class="p-2 bg-amber-100 dark:bg-amber-800/50 rounded-lg shrink-0">
                <Lock class="w-5 h-5 text-amber-600 dark:text-amber-400" />
            </div>
            <div>
                <h3 class="text-sm font-semibold text-amber-800 dark:text-amber-400 mb-1">Formulir Dikunci</h3>
                <p class="text-xs text-amber-700 dark:text-amber-500/80">
                    Kontrak ini tidak dapat diedit secara bebas karena statusnya sudah <strong>{{ props.contract.status }}</strong>.
                </p>
            </div>
        </div>

        <form @submit.prevent="submit" class="pb-12 space-y-6 max-w-6xl mx-auto" :class="{'opacity-75 pointer-events-none': isLocked}">
            
            <!-- Section 1: Data Karyawan & Kontrak -->
            <CardWrapper>
                <CardSection title="Data Karyawan & Jabatan" :icon="User">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                        <SelectInput
                            v-model="form.employee_id"
                            label="Karyawan *"
                            :options="employeeOptions"
                            placeholder="Pilih Karyawan..."
                            :errorMessage="form.errors.employee_id"
                            required
                            :disabled="!canEdit"
                            class="md:col-span-2"
                        />
                        <SelectInput
                            v-model="form.department_id"
                            label="Departemen"
                            :options="departmentOptions"
                            placeholder="Pilih Departemen (Opsional)"
                            :errorMessage="form.errors.department_id"
                            :disabled="!canEdit"
                        />
                        <SelectInput
                            v-model="form.job_title_id"
                            label="Jabatan"
                            :options="jobTitleOptions"
                            placeholder="Pilih Jabatan (Opsional)"
                            :errorMessage="form.errors.job_title_id"
                            :disabled="!canEdit"
                        />
                        <TextInput
                            v-model="form.basic_salary"
                            label="Gaji Pokok (Opsional)"
                            type="number"
                            placeholder="Contoh: 5000000"
                            :errorMessage="form.errors.basic_salary"
                            :disabled="!canEdit"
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
                            v-model="form.end_date"
                            label="Periode Selesai"
                            :showTime="true"
                            dateFormat="yy-mm-dd"
                            :disabled="form.contract_type === 'pkwtt' || !canEdit"
                            :errorMessage="form.errors.end_date"
                            :required="form.contract_type !== 'pkwtt'"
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
                            v-model="form.probation_end_date"
                            label="Batas Masa Percobaan"
                            :showTime="true"
                            dateFormat="yy-mm-dd"
                            :errorMessage="form.errors.probation_end_date"
                            :disabled="!canEdit"
                        />
                        <div>
                            <span class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-1.5">Status Kontrak</span>
                            <Tag :value="getStatusLabel(form.status)" :severity="getStatusSeverity(form.status)" class="!text-sm px-3 py-1.5" />
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Section 3: Lampiran & Catatan -->
            <CardWrapper>
                <CardSection title="Lampiran & Catatan Tambahan" :icon="FileText">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="space-y-4">
                            <div>
                                <FileInput
                                    v-model="form.document_files"
                                    label="Tambahkan Lampiran Dokumen Baru"
                                    accept=".pdf,.jpg,.jpeg,.png"
                                    :multiple="true"
                                    :errorMessage="form.errors.document_files"
                                />
                                <p class="text-[11px] text-gray-500 mt-1">
                                    Mendukung: PDF, JPG, PNG. Maks 5MB per file.
                                </p>
                            </div>

                            <div v-if="form.existing_documents.length > 0">
                                <span class="text-xs text-gray-700 dark:text-gray-300 font-medium mb-2 block">Dokumen Saat Ini:</span>
                                <div class="space-y-2">
                                    <div v-for="(path, index) in form.existing_documents" :key="index" class="flex items-center justify-between bg-skybrand-50/50 dark:bg-skybrand-950/20 border border-skybrand-100 dark:border-skybrand-900/30 p-2 rounded text-sm">
                                        <span class="text-gray-600 dark:text-gray-400 font-medium truncate">Dokumen {{ index + 1 }}</span>
                                        <div class="flex items-center gap-1">
                                            <button type="button" @click="openPreview(path)" class="p-1.5 text-skybrand-600 hover:bg-skybrand-100 rounded" title="Lihat">
                                                <Eye class="w-4 h-4" />
                                            </button>
                                            <button type="button" @click="removeExistingDocument(index)" class="p-1.5 text-red-600 hover:bg-red-100 rounded" title="Hapus">
                                                <Trash2 class="w-4 h-4" />
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <TextareaInput
                            v-model="form.notes"
                            label="Catatan Tambahan"
                            :errorMessage="form.errors.notes"
                            rows="4"
                        />
                    </div>
                </CardSection>
            </CardWrapper>

            <FloatingFormActions 
                v-if="!isLocked"
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan"
                :cancelHref="route('admin.employee-contracts.index')"
            />
        </form>

        <!-- Document Preview Modal -->
        <Modal :show="showDocumentModal" header="Pratinjau Dokumen Kontrak" maxWidth="3xl" @close="showDocumentModal = false">
            <div class="w-full flex justify-center bg-gray-100 dark:bg-gray-900 rounded-lg overflow-hidden border border-gray-200 dark:border-gray-800" style="min-height: 60vh;">
                <iframe 
                    v-if="activeDocumentPreview?.endsWith('.pdf')" 
                    :src="`/storage/${activeDocumentPreview}`" 
                    class="w-full h-[70vh] border-0"
                ></iframe>
                <img 
                    v-else-if="activeDocumentPreview"
                    :src="`/storage/${activeDocumentPreview}`" 
                    class="max-w-full max-h-[70vh] object-contain"
                />
                <div v-else class="flex items-center justify-center h-[60vh] text-gray-400">
                    Dokumen tidak ditemukan.
                </div>
            </div>
            
            <template #footer>
                <div class="flex justify-end gap-3 w-full mt-4">
                    <SecondaryButton label="Tutup" @click="showDocumentModal = false" />
                    <a v-if="activeDocumentPreview" :href="`/storage/${activeDocumentPreview}`" download class="inline-flex items-center gap-2 px-4 py-2 bg-skybrand-600 border border-transparent rounded-md font-semibold text-xs text-white tracking-widest hover:bg-skybrand-700">
                        <Download class="w-4 h-4" /> Unduh File
                    </a>
                </div>
            </template>
        </Modal>
    </AuthenticatedLayout>
</template>
