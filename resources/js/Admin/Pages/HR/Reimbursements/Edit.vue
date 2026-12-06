<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import FileDropzone from '@/Components/Form/FileDropzone.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import EmployeeReimbursementSidebar from './Partials/EmployeeReimbursementSidebar.vue';

import { 
    Receipt, 
    Paperclip, 
    CalendarDays, 
    Save,
    FileText,
    ExternalLink,
    Trash2
} from 'lucide-vue-next';

const props = defineProps({
    reimbursement: {
        type: Object,
        required: true
    },
    employees: {
        type: Array,
        default: () => []
    },
    expenseAccounts: {
        type: Array,
        default: () => []
    }
});

const form = useForm({
    _method: 'PUT',
    employee_id: props.reimbursement.employee_id,
    date: props.reimbursement.date ? new Date(props.reimbursement.date) : new Date(),
    description: props.reimbursement.description,
    amount: props.reimbursement.amount,
    expense_account_id: props.reimbursement.expense_account_id,
    attachments: [],
    deleted_attachment_ids: []
});

const existingAttachments = ref([...(props.reimbursement.attachments || [])]);

const employeeOptions = computed(() => {
    return props.employees.map(emp => {
        const dept = emp.department?.name ? ` • ${emp.department.name}` : '';
        const code = emp.employee_code ? ` [${emp.employee_code}]` : '';
        return {
            value: emp.id,
            label: `${emp.first_name} ${emp.last_name || ''}${code}${dept}`,
            employee: emp
        };
    });
});

const expenseAccountOptions = computed(() => {
    return props.expenseAccounts.map(acc => ({
        value: acc.account_id,
        label: `${acc.account_number} - ${acc.account_name}`
    }));
});

const selectedEmployee = computed(() => {
    return props.employees.find(e => e.id === form.employee_id) || null;
});

const removeExistingAttachment = (attId) => {
    form.deleted_attachment_ids.push(attId);
    existingAttachments.value = existingAttachments.value.filter(a => a.attachment_id !== attId);
};

const getAssetUrl = (path) => `/private-files/${path}`;

const toLocalDate = (dateVal) => {
    if (!dateVal) return null;
    const d = new Date(dateVal);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const submit = () => {
    form.transform((data) => ({
        ...data,
        date: toLocalDate(data.date),
    })).post(route('admin.reimbursements.update', props.reimbursement.reimbursement_id));
};
</script>

<template>
    <Head :title="`Edit: ${reimbursement.reimbursement_number}`" />

    <AuthenticatedLayout>
        <!-- PageHeader Modern Classic ERP -->
        <PageHeader 
            :title="`Edit: ${reimbursement.reimbursement_number}`" 
            subtitle="Perbarui data pengajuan klaim penggantian biaya operasional pegawai"
        >
            <BackButton :href="route('admin.reimbursements.show', reimbursement.reimbursement_id)" />
        </PageHeader>

        <form @submit.prevent="submit" class="mt-6">
            <!-- 2-Column Split ERP Layout (Rule 2: Optimal Space) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main Form Column (2 Cols Desktop) -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Card 1: Data Pengajuan Biaya -->
                    <CardWrapper>
                        <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-800">
                            <div class="flex items-center gap-2 text-slate-900 dark:text-white font-semibold text-base">
                                <Receipt class="w-5 h-5 text-sky-600 dark:text-sky-400" />
                                <span>Rincian Pengajuan Biaya</span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                Perbarui data pengajuan biaya dan pastikan akun beban serta jumlah telah tepat.
                            </p>
                        </div>

                        <div class="p-5 sm:p-6 space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                <!-- Pegawai Pengaju -->
                                <div>
                                    <SelectInput 
                                        v-model="form.employee_id" 
                                        :options="employeeOptions"
                                        label="Pegawai Pengaju"
                                        placeholder="Pilih Pegawai..."
                                        :errorMessage="form.errors.employee_id"
                                        :required="true"
                                        :filter="true"
                                    />
                                </div>

                                <!-- Tanggal Nota / Bukti -->
                                <div>
                                    <DateInput 
                                        v-model="form.date" 
                                        label="Tanggal Nota / Bukti"
                                        placeholder="Pilih tanggal nota..."
                                        :errorMessage="form.errors.date"
                                        :required="true" 
                                    />
                                </div>

                                <!-- Nominal Klaim -->
                                <div>
                                    <CurrencyInput 
                                        v-model="form.amount" 
                                        label="Jumlah Klaim"
                                        placeholder="0"
                                        :errorMessage="form.errors.amount"
                                        :required="true" 
                                    />
                                </div>

                                <!-- Akun Beban (Expense COA) -->
                                <div>
                                    <SelectInput 
                                        v-model="form.expense_account_id" 
                                        :options="expenseAccountOptions"
                                        label="Pos Akun Beban Akuntansi (COA)"
                                        placeholder="Pilih Akun Beban..."
                                        :errorMessage="form.errors.expense_account_id"
                                        :required="true"
                                        :filter="true"
                                    />
                                </div>

                                <!-- Keterangan / Keperluan -->
                                <div class="sm:col-span-2">
                                    <TextareaInput 
                                        v-model="form.description" 
                                        label="Keterangan / Keperluan Pengeluaran"
                                        placeholder="Jelaskan secara spesifik tujuan pengeluaran operasional..."
                                        :errorMessage="form.errors.description"
                                        :required="true"
                                        :rows="3"
                                    />
                                </div>
                            </div>
                        </div>
                    </CardWrapper>

                    <!-- Card 2: Lampiran Bukti Nota / Kuitansi -->
                    <CardWrapper>
                        <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-800">
                            <div class="flex items-center gap-2 text-slate-900 dark:text-white font-semibold text-base">
                                <Paperclip class="w-5 h-5 text-sky-600 dark:text-sky-400" />
                                <span>Bukti Nota & Lampiran Berkas</span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                Kelola lampiran bukti transaksi lama atau tambahkan kuitansi baru.
                            </p>
                        </div>

                        <div class="p-5 sm:p-6 space-y-5">
                            <!-- Existing Attachments -->
                            <div v-if="existingAttachments.length > 0" class="space-y-2">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300 block mb-2">
                                    Berkas yang Sudah Terlampir:
                                </span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div 
                                        v-for="att in existingAttachments" 
                                        :key="att.attachment_id"
                                        class="p-3 rounded-md border border-gray-200 dark:border-gray-700 bg-slate-50/70 dark:bg-gray-800/50 flex items-center justify-between gap-2"
                                    >
                                        <div class="flex items-center gap-2.5 overflow-hidden">
                                            <div class="w-8 h-8 rounded bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                                <FileText :size="16" />
                                            </div>
                                            <div class="overflow-hidden">
                                                <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 truncate" :title="att.file_name">
                                                    {{ att.file_name }}
                                                </p>
                                                <p class="text-[10px] text-slate-400 font-mono uppercase">
                                                    {{ att.mime_type?.split('/')[1] || 'File' }}
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1 shrink-0">
                                            <a 
                                                :href="getAssetUrl(att.file_path)" 
                                                target="_blank" 
                                                class="p-1.5 text-slate-400 hover:text-primary rounded transition"
                                                title="Buka Berkas"
                                            >
                                                <ExternalLink :size="14" />
                                            </a>
                                            <button 
                                                type="button" 
                                                @click="removeExistingAttachment(att.attachment_id)"
                                                class="p-1.5 text-slate-400 hover:text-red-600 rounded transition"
                                                title="Hapus Berkas Ini"
                                            >
                                                <Trash2 :size="14" />
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Add New Attachments -->
                            <div>
                                <FileDropzone 
                                    v-model="form.attachments"
                                    label="Tambah Lampiran Berkas Baru (Opsional)"
                                    accept="image/*,application/pdf"
                                    :multiple="true"
                                    :maxFileSize="10485760"
                                    dropzoneTitle="Tarik & letakkan struk / berkas baru di sini"
                                    hint="atau klik untuk menambah berkas (JPG, PNG, WEBP, PDF maks. 10MB)"
                                    :errorMessage="form.errors.attachments"
                                />
                            </div>
                        </div>
                    </CardWrapper>
                </div>

                <!-- Right Column (Sidebar Information & SOP Guidelines) -->
                <div class="lg:col-span-1">
                    <EmployeeReimbursementSidebar :selectedEmployee="selectedEmployee" />
                </div>
            </div>

            <!-- Full-width Sticky Bottom Actions (Rule 8) -->
            <FloatingFormActions 
                :isProcessing="form.processing" 
                :disabled="form.processing"
                :cancelHref="route('admin.reimbursements.show', reimbursement.reimbursement_id)"
                cancelLabel="Batal"
                saveLabel="Simpan Perubahan"
                :saveIcon="Save"
            />
        </form>
    </AuthenticatedLayout>
</template>
