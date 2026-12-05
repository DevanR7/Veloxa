<script setup>
import { ref, computed, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import Badge from '@/Components/Badge.vue';
import { 
    Calendar, 
    User, 
    Clock, 
    FileText, 
    AlertTriangle, 
    CheckCircle2, 
    Info
} from 'lucide-vue-next';

const props = defineProps({
    employees: {
        type: Array,
        default: () => []
    },
    leaveTypes: {
        type: Array,
        default: () => []
    },
    leaveRequest: {
        type: Object,
        default: null
    },
    isEditing: {
        type: Boolean,
        default: false
    }
});

const pageTitle = computed(() => props.isEditing ? 'Ubah Pengajuan Cuti' : 'Buat Pengajuan Cuti');
const pageSubtitle = computed(() => {
    if (props.isEditing) {
        const num = props.leaveRequest?.request_number || `#${props.leaveRequest?.leave_request_id}`;
        return `Perbarui data draf pengajuan cuti ${num}`;
    }
    return 'Formulir pengajuan izin dan cuti kerja pegawai perusahaan';
});

const form = useForm({
    employee_id: props.leaveRequest?.employee_id || '',
    leave_type_id: props.leaveRequest?.leave_type_id || '',
    start_date: props.leaveRequest?.start_date ? new Date(props.leaveRequest.start_date) : null,
    end_date: props.leaveRequest?.end_date ? new Date(props.leaveRequest.end_date) : null,
    total_days: props.leaveRequest?.total_days || '',
    reason: props.leaveRequest?.reason || ''
});

// Calculate working days (excluding Saturday and Sunday)
const calculateDays = () => {
    if (form.start_date && form.end_date) {
        const start = new Date(form.start_date);
        const end = new Date(form.end_date);
        
        if (end < start) {
            form.total_days = 0;
            return;
        }

        let count = 0;
        let curDate = new Date(start.getTime());
        while (curDate <= end) {
            const dayOfWeek = curDate.getDay();
            // Skip weekends (0 = Sunday, 6 = Saturday)
            if (dayOfWeek !== 0 && dayOfWeek !== 6) count++;
            curDate.setDate(curDate.getDate() + 1);
        }
        
        form.total_days = count;
    }
};

watch(() => form.start_date, () => {
    if (form.start_date && form.end_date) {
        const s = new Date(form.start_date);
        const e = new Date(form.end_date);
        if (e < s) {
            form.end_date = form.start_date;
        }
    }
    calculateDays();
});

watch(() => form.end_date, () => {
    calculateDays();
});

// Dropdown options formatting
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

const leaveTypeOptions = computed(() => {
    return props.leaveTypes.map(lt => ({
        value: lt.leave_type_id,
        label: `${lt.name} (${lt.is_paid ? 'Paid' : 'Unpaid'})`,
        leaveType: lt
    }));
});

const selectedEmployee = computed(() => {
    return props.employees.find(e => e.id === form.employee_id) || null;
});

const selectedLeaveType = computed(() => {
    return props.leaveTypes.find(l => l.leave_type_id === form.leave_type_id) || null;
});

const selectedBalanceRecord = computed(() => {
    if (!selectedEmployee.value || !form.leave_type_id) return null;
    return selectedEmployee.value.leave_balances?.find(b => b.leave_type_id === form.leave_type_id) || null;
});

const isUnlimited = computed(() => {
    return selectedLeaveType.value?.accrual_type === 'none';
});

const availableBalance = computed(() => {
    if (!selectedEmployee.value || !selectedLeaveType.value) return null;
    if (isUnlimited.value) return 'Unlimited';
    return selectedBalanceRecord.value ? Number(selectedBalanceRecord.value.remaining_balance) : 0;
});

const isBalanceExceeded = computed(() => {
    if (isUnlimited.value || availableBalance.value === null) return false;
    const requested = Number(form.total_days) || 0;
    return requested > availableBalance.value;
});

const toLocalDate = (dateVal) => {
    if (!dateVal) return null;
    if (typeof dateVal === 'string' && dateVal.length === 10) return dateVal;
    const d = new Date(dateVal);
    if (isNaN(d.getTime())) return null;
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const submit = () => {
    form.transform((data) => ({
        ...data,
        start_date: toLocalDate(data.start_date),
        end_date: toLocalDate(data.end_date),
    }));

    if (props.isEditing) {
        form.put(route('admin.leaves.requests.update', props.leaveRequest.leave_request_id));
    } else {
        form.post(route('admin.leaves.requests.store'));
    }
};
</script>

<template>
    <Head :title="pageTitle" />
    <AuthenticatedLayout>
        <PageHeader 
            :title="pageTitle" 
            :subtitle="pageSubtitle"
        >
            <BackButton :href="route('admin.leaves.requests.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Main Form Column (2 Cols Desktop) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Card 1: Data Pegawai & Tipe Cuti -->
                <CardWrapper>
                    <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-2 text-slate-900 dark:text-white font-semibold text-base">
                            <User class="w-5 h-5 text-sky-600 dark:text-sky-400" />
                            <span>Informasi Pegawai & Kategori Cuti</span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Pilih pegawai yang mengajukan serta kategori izin atau cuti kerja yang berlaku.
                        </p>
                    </div>

                    <div class="p-5 sm:p-6 space-y-5">
                        <div>
                            <SelectInput
                                v-model="form.employee_id"
                                :options="employeeOptions"
                                optionLabel="label"
                                optionValue="value"
                                label="Karyawan / Pegawai"
                                placeholder="Pilih Pegawai..."
                                :errorMessage="form.errors.employee_id"
                                :required="true"
                            />
                        </div>

                        <div>
                            <SelectInput
                                v-model="form.leave_type_id"
                                :options="leaveTypeOptions"
                                optionLabel="label"
                                optionValue="value"
                                label="Kategori Cuti / Izin"
                                placeholder="Pilih Jenis Cuti..."
                                :errorMessage="form.errors.leave_type_id"
                                :required="true"
                                :disabled="!form.employee_id"
                            />
                            <p v-if="!form.employee_id" class="text-xs text-slate-400 mt-1">
                                *Pilih pegawai terlebih dahulu untuk memuat daftar tipe cuti yang tersedia.
                            </p>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Card 2: Periode & Alasan Cuti -->
                <CardWrapper>
                    <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-2 text-slate-900 dark:text-white font-semibold text-base">
                            <Calendar class="w-5 h-5 text-sky-600 dark:text-sky-400" />
                            <span>Jadwal & Durasi Cuti</span>
                        </div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            Tentukan rentang tanggal pengambilan cuti. Hari libur akhir pekan diabaikan secara otomatis.
                        </p>
                    </div>

                    <div class="p-5 sm:p-6 space-y-5">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div>
                                <DateInput
                                    v-model="form.start_date"
                                    label="Tanggal Mulai"
                                    placeholder="Pilih tanggal mulai..."
                                    :errorMessage="form.errors.start_date"
                                    :required="true"
                                />
                            </div>

                            <div>
                                <DateInput
                                    v-model="form.end_date"
                                    label="Tanggal Selesai"
                                    placeholder="Pilih tanggal selesai..."
                                    :errorMessage="form.errors.end_date"
                                    :required="true"
                                />
                            </div>

                            <div>
                                <TextInput
                                    v-model="form.total_days"
                                    type="number"
                                    :step="selectedLeaveType?.is_half_day_allowed ? '0.5' : '1'"
                                    :min="selectedLeaveType?.is_half_day_allowed ? '0.5' : '1'"
                                    label="Total Hari"
                                    :helpText="selectedLeaveType?.is_half_day_allowed ? 'Bisa diatur 0.5 untuk setengah hari' : 'Hari kerja penuh'"
                                    :errorMessage="form.errors.total_days"
                                    :required="true"
                                />
                            </div>
                        </div>

                        <!-- Alasan / Keterangan Cuti -->
                        <div class="pt-2">
                            <TextareaInput
                                v-model="form.reason"
                                label="Alasan / Keterangan Pengajuan"
                                placeholder="Jelaskan alasan atau keperluan pengajuan cuti untuk pertimbangan atasan..."
                                :rows="3"
                                :errorMessage="form.errors.reason"
                                :required="true"
                            />
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Sidebar Column (1 Col Desktop) -->
            <div class="space-y-6">
                <!-- Card Saldo Cuti Real-time -->
                <CardWrapper>
                    <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div class="flex items-center gap-2 text-slate-800 dark:text-white font-semibold text-sm">
                            <Clock class="w-4 h-4 text-sky-500" />
                            <span>Status Saldo Cuti Pegawai</span>
                        </div>
                        <Badge v-if="selectedLeaveType" :variant="selectedLeaveType.is_paid ? 'success' : 'danger'" class="text-[11px]">
                            {{ selectedLeaveType.is_paid ? 'Paid' : 'Unpaid' }}
                        </Badge>
                    </div>

                    <div class="p-4 sm:p-5 space-y-4">
                        <div v-if="selectedEmployee && selectedLeaveType" class="space-y-4">
                            <!-- Indikator Kuota Utama -->
                            <div class="p-4 rounded-md bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-center">
                                <span class="text-xs text-slate-500 dark:text-slate-400 font-medium">Sisa Kuota Tersedia</span>
                                <div class="text-3xl font-extrabold mt-1 tracking-tight" :class="[
                                    isUnlimited ? 'text-sky-600 dark:text-sky-400' :
                                    (availableBalance > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400')
                                ]">
                                    {{ isUnlimited ? 'Tanpa Batas' : `${availableBalance} Hari` }}
                                </div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                    {{ selectedLeaveType.name }}
                                </div>
                            </div>

                            <!-- Rincian Statistik -->
                            <div class="text-xs space-y-2.5 divide-y divide-slate-100 dark:divide-slate-800 pt-1">
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500 dark:text-slate-400">Pegawai</span>
                                    <span class="font-medium text-slate-900 dark:text-white text-right truncate max-w-[160px]">
                                        {{ selectedEmployee.first_name }} {{ selectedEmployee.last_name || '' }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500 dark:text-slate-400">Departemen</span>
                                    <span class="font-medium text-slate-900 dark:text-white">
                                        {{ selectedEmployee.department?.name || 'Umum' }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500 dark:text-slate-400">Alokasi Tahunan</span>
                                    <span class="font-medium text-slate-900 dark:text-white">
                                        {{ isUnlimited ? 'Tidak Dibatasi' : `${selectedLeaveType.accrual_rate || 0} Hari` }}
                                    </span>
                                </div>
                                <div v-if="selectedBalanceRecord && !isUnlimited" class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500 dark:text-slate-400">Telah Digunakan</span>
                                    <span class="font-medium text-slate-900 dark:text-white">
                                        {{ selectedBalanceRecord.total_used || 0 }} Hari
                                    </span>
                                </div>
                                <div class="flex justify-between items-center pt-2">
                                    <span class="text-slate-500 dark:text-slate-400">Permohonan Ini</span>
                                    <span class="font-bold text-sky-600 dark:text-sky-400">
                                        {{ form.total_days ? `${form.total_days} Hari` : '-' }}
                                    </span>
                                </div>
                            </div>

                            <!-- Peringatan Kuota Melebihi Batas -->
                            <div v-if="isBalanceExceeded" class="p-3 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-md text-amber-800 dark:text-amber-300 text-xs flex items-start gap-2.5">
                                <AlertTriangle class="w-4 h-4 shrink-0 mt-0.5 text-amber-600 dark:text-amber-400" />
                                <div>
                                    <span class="font-semibold block">Peringatan Kuota Melebihi Batas</span>
                                    Jumlah hari cuti yang diajukan ({{ form.total_days }} hari) melebihi sisa saldo kuota pegawai ({{ availableBalance }} hari).
                                </div>
                            </div>
                        </div>

                        <!-- Placeholder jika belum pilih pegawai -->
                        <div v-else class="py-8 px-4 text-center">
                            <div class="w-10 h-10 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-400 flex items-center justify-center mx-auto mb-3">
                                <Info class="w-5 h-5" />
                            </div>
                            <h4 class="text-xs font-semibold text-slate-700 dark:text-slate-300">Pilih Pegawai & Cuti</h4>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                                Tentukan pegawai dan kategori cuti terlebih dahulu untuk memuat data kuota dan sisa saldo kerja.
                            </p>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Ketentuan & Panduan Singkat -->
                <CardWrapper>
                    <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-2 text-slate-800 dark:text-white font-semibold text-sm">
                            <FileText class="w-4 h-4 text-slate-500" />
                            <span>Ketentuan Pengajuan</span>
                        </div>
                    </div>
                    <div class="p-4 sm:p-5 space-y-3 text-xs text-slate-600 dark:text-slate-400">
                        <div class="flex items-start gap-2">
                            <CheckCircle2 class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5" />
                            <span>Dokumen pertama kali tersimpan sebagai <strong>Draf</strong> dan dapat diedit sebelum disubmit ke atasan.</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <CheckCircle2 class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5" />
                            <span>Hari libur akhir pekan (Sabtu & Minggu) otomatis dikecualikan dari durasi hari kerja cuti.</span>
                        </div>
                        <div class="flex items-start gap-2">
                            <CheckCircle2 class="w-4 h-4 text-emerald-500 shrink-0 mt-0.5" />
                            <span>Saat disubmit, kuota saldo cuti akan direservasi (ditahan) otomatis hingga persetujuan final diberikan.</span>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Floating Form Actions (design.md: Sticky bottom spanning full width) -->
            <div class="lg:col-span-3 w-full">
                <FloatingFormActions 
                    :isProcessing="form.processing"
                    :saveLabel="isEditing ? 'Perbarui Draf' : 'Simpan Draf'"
                    :cancelHref="route('admin.leaves.requests.index')"
                />
            </div>
        </form>
    </AuthenticatedLayout>
</template>
