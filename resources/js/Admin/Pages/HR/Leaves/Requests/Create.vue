<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import { Calendar, ArrowLeft, Info } from 'lucide-vue-next';

const props = defineProps({
    employees: Array,
    leaveTypes: Array
});

const form = useForm({
    employee_id: '',
    leave_type_id: '',
    start_date: '',
    end_date: '',
    total_days: '',
    reason: ''
});

// Watch start_date and end_date to auto calculate total_days (assuming weekdays for MVP)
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

const selectedEmployee = computed(() => {
    return props.employees.find(e => e.id === form.employee_id) || null;
});

const selectedLeaveType = computed(() => {
    return props.leaveTypes.find(l => l.leave_type_id === form.leave_type_id) || null;
});

const availableBalance = computed(() => {
    if (!selectedEmployee.value || !selectedLeaveType.value) return null;
    
    // Only check balance if accrual type is not 'none'
    if (selectedLeaveType.value.accrual_type === 'none') return 'Unlimited';
    
    const balance = selectedEmployee.value.leave_balances?.find(b => b.leave_type_id === form.leave_type_id);
    return balance ? balance.remaining_balance : 0;
});

const submit = () => {
    form.post(route('admin.leaves.requests.store'));
};
</script>

<template>
    <Head title="Buat Pengajuan Cuti" />
    <AuthenticatedLayout>
        <PageHeader title="Buat Pengajuan Cuti" subtitle="Ajukan cuti/izin untuk pegawai">
            <template #icon>
                <Calendar class="w-6 h-6 text-primary" />
            </template>
            <template #actions>
                <Link :href="route('admin.leaves.requests.index')" class="btn btn-light">
                    <ArrowLeft class="w-4 h-4 mr-2" /> Kembali
                </Link>
            </template>
        </PageHeader>

        <div class="card mt-6 max-w-3xl mx-auto">
            <form @submit.prevent="submit" class="p-6 space-y-6">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="form-label">Karyawan <span class="text-danger">*</span></label>
                        <select v-model="form.employee_id" class="form-select" required>
                            <option value="" disabled>Pilih Karyawan...</option>
                            <option v-for="emp in employees" :key="emp.id" :value="emp.id">
                                {{ emp.employee_code }} - {{ emp.first_name }} {{ emp.last_name }}
                            </option>
                        </select>
                        <div v-if="form.errors.employee_id" class="text-sm text-danger mt-1">{{ form.errors.employee_id }}</div>
                    </div>

                    <div>
                        <label class="form-label">Tipe Cuti / Izin <span class="text-danger">*</span></label>
                        <select v-model="form.leave_type_id" class="form-select" required :disabled="!form.employee_id">
                            <option value="" disabled>Pilih Tipe Cuti...</option>
                            <option v-for="type in leaveTypes" :key="type.leave_type_id" :value="type.leave_type_id">
                                {{ type.name }} {{ type.is_paid ? '(Paid)' : '(Unpaid)' }}
                            </option>
                        </select>
                        <div v-if="form.errors.leave_type_id" class="text-sm text-danger mt-1">{{ form.errors.leave_type_id }}</div>
                    </div>
                </div>

                <!-- Info Saldo Cuti -->
                <div v-if="form.employee_id && form.leave_type_id" class="p-4 bg-slate-50 border rounded-lg flex items-start">
                    <Info class="w-5 h-5 text-primary mr-3 flex-shrink-0 mt-0.5" />
                    <div>
                        <h4 class="font-medium text-slate-800">Informasi Saldo</h4>
                        <p class="text-sm text-slate-600 mt-1">
                            Sisa saldo untuk tipe cuti terpilih adalah: 
                            <strong :class="availableBalance === 0 ? 'text-danger' : 'text-success'">
                                {{ availableBalance }} Hari
                            </strong>
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <label class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                        <input type="date" v-model="form.start_date" @change="calculateDays" class="form-input" required />
                        <div v-if="form.errors.start_date" class="text-sm text-danger mt-1">{{ form.errors.start_date }}</div>
                    </div>

                    <div>
                        <label class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                        <input type="date" v-model="form.end_date" @change="calculateDays" class="form-input" required :min="form.start_date" />
                        <div v-if="form.errors.end_date" class="text-sm text-danger mt-1">{{ form.errors.end_date }}</div>
                    </div>

                    <div>
                        <label class="form-label">Total Hari <span class="text-danger">*</span></label>
                        <input type="number" step="0.5" min="0.5" v-model="form.total_days" class="form-input" required />
                        <div class="text-xs text-slate-500 mt-1">Dapat diubah manual jika setengah hari</div>
                        <div v-if="form.errors.total_days" class="text-sm text-danger mt-1">{{ form.errors.total_days }}</div>
                    </div>
                </div>

                <div>
                    <label class="form-label">Alasan / Keterangan <span class="text-danger">*</span></label>
                    <textarea v-model="form.reason" rows="3" class="form-input" required placeholder="Sebutkan alasan atau keterangan cuti..."></textarea>
                    <div v-if="form.errors.reason" class="text-sm text-danger mt-1">{{ form.errors.reason }}</div>
                </div>

                <div class="pt-4 flex justify-end">
                    <button type="submit" class="btn btn-primary" :disabled="form.processing">
                        {{ form.processing ? 'Menyimpan...' : 'Simpan Draft' }}
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
