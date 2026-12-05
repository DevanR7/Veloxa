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
    Save
} from 'lucide-vue-next';

const props = defineProps({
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
    employee_id: '',
    date: new Date(),
    description: '',
    amount: '',
    expense_account_id: '',
    attachments: []
});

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

const toLocalDate = (dateVal) => {
    if (!dateVal) return null;
    const d = new Date(dateVal);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const submit = () => {
    form.transform((data) => ({
        ...data,
        date: toLocalDate(data.date),
    })).post(route('admin.reimbursements.store'));
};
</script>

<template>
    <Head title="Buat Reimbursement Baru" />

    <AuthenticatedLayout>
        <!-- PageHeader Modern Classic ERP: BackButton in default slot, no #actions template -->
        <PageHeader 
            title="Buat Reimbursement Baru" 
            subtitle="Ajukan klaim penggantian biaya operasional dinas pegawai"
        >
            <BackButton :href="route('admin.reimbursements.index')" />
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
                                Masukkan identitas pegawai, tanggal transaksi riil, pos akun beban, dan jumlah biaya.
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
                                        placeholder="Jelaskan secara spesifik tujuan pengeluaran operasional (contoh: Pembelian BBM mobil dinas untuk kunjungan proyek di Cabang Semarang, konsumsi rapat kerja mingguan vendor)..."
                                        :errorMessage="form.errors.description"
                                        :required="true"
                                        :rows="3"
                                    />
                                </div>
                            </div>
                        </div>
                    </CardWrapper>

                    <!-- Card 2: Lampiran Bukti Nota / Kuitansi (PrimeVue Dropzone) -->
                    <CardWrapper>
                        <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-800">
                            <div class="flex items-center gap-2 text-slate-900 dark:text-white font-semibold text-base">
                                <Paperclip class="w-5 h-5 text-sky-600 dark:text-sky-400" />
                                <span>Bukti Nota / Kuitansi Fisik</span>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                Unggah foto nota, struk kasir, atau berkas PDF invoice asli sebagai pertanggungjawaban audit.
                            </p>
                        </div>

                        <div class="p-5 sm:p-6">
                            <FileDropzone 
                                v-model="form.attachments"
                                label="Unggah Berkas Pendukung"
                                accept="image/*,application/pdf"
                                :multiple="true"
                                :maxFileSize="10485760"
                                dropzoneTitle="Tarik & letakkan foto struk / kuitansi di sini"
                                hint="atau klik untuk memilih berkas gambar (JPG, PNG, WEBP) atau dokumen PDF (maks. 10MB per berkas)"
                                :errorMessage="form.errors.attachments"
                            />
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
                :cancelHref="route('admin.reimbursements.index')"
                cancelLabel="Batal"
                saveLabel="Simpan Draf Reimbursement"
                :saveIcon="Save"
            />
        </form>
    </AuthenticatedLayout>
</template>
