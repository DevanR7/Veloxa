<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AdminLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Badge from '@/Components/Badge.vue';
import Modal from '@/Components/UI/Modal.vue';
import { FileText, ArrowLeft, CheckCircle, HandCoins, Printer, XCircle } from 'lucide-vue-next';

const props = defineProps({
    payroll: Object,
    bankAccounts: Array
});

const isProcessing = ref(false);
const showPayModal = ref(false);
const selectedBank = ref('');

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(val || 0);
};

const getStatusColor = (status) => {
    const colors = {
        'draft': 'secondary',
        'calculated': 'info',
        'pending_approval': 'warning',
        'approved': 'primary',
        'paid': 'success',
        'void': 'danger',
        'rejected': 'danger',
        'closed': 'secondary'
    };
    return colors[status] || 'secondary';
};

const approve = () => {
    if (!confirm('Setujui Payroll ini? Jurnal beban dan hutang gaji akan diposting secara otomatis.')) return;
    
    isProcessing.value = true;
    router.post(route('admin.payroll.approve', props.payroll.payroll_id), {}, {
        onFinish: () => { isProcessing.value = false; }
    });
};

const pay = () => {
    if (!selectedBank.value) {
        alert('Pilih rekening pembayaran terlebih dahulu!');
        return;
    }
    
    isProcessing.value = true;
    router.post(route('admin.payroll.pay', props.payroll.payroll_id), { bank_account_id: selectedBank.value }, {
        onSuccess: () => { showPayModal.value = false; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const voidPayroll = () => {
    if (!confirm('Yakin ingin Void Payroll ini? Jurnal accrual akan dibalikkan jika sudah disetujui.')) return;
    
    isProcessing.value = true;
    router.post(route('admin.payroll.void', props.payroll.payroll_id), {}, {
        onFinish: () => { isProcessing.value = false; }
    });
};

const earnings = computed(() => {
    return props.payroll.details.filter(d => d.type === 'earning');
});

const deductions = computed(() => {
    return props.payroll.details.filter(d => d.type === 'deduction');
});
</script>

<template>
    <Head title="Detail Payslip" />
    <AuthenticatedLayout>
        <PageHeader title="Detail Payslip (Slip Gaji)" :subtitle="`Periode ${payroll.period}`">
            <template #icon>
                <FileText class="w-6 h-6 text-primary" />
            </template>
            <template #actions>
                <div class="flex items-center space-x-2">
                    <Link :href="route('admin.payroll.index', { period: payroll.period })" class="btn btn-light">
                        <ArrowLeft class="w-4 h-4 mr-2" /> Kembali
                    </Link>
                    
                    <button class="btn btn-light" @click="window.print()">
                        <Printer class="w-4 h-4 mr-2" /> Cetak
                    </button>
                    
                    <button v-if="payroll.status === 'calculated' || payroll.status === 'pending_approval'" 
                        @click="approve" :disabled="isProcessing" class="btn btn-primary">
                        <CheckCircle class="w-4 h-4 mr-2" /> Approve & Accrual
                    </button>
                    
                    <button v-if="payroll.status === 'approved'" 
                        @click="showPayModal = true" class="btn btn-success">
                        <HandCoins class="w-4 h-4 mr-2" /> Bayar (Pay)
                    </button>
                    
                    <button v-if="['calculated', 'pending_approval', 'approved'].includes(payroll.status)" 
                        @click="voidPayroll" :disabled="isProcessing" class="btn btn-danger">
                        <XCircle class="w-4 h-4 mr-2" /> Void
                    </button>
                </div>
            </template>
        </PageHeader>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
            <!-- Info Karyawan -->
            <div class="card p-6 col-span-1">
                <h3 class="font-bold text-lg border-b pb-2 mb-4">Informasi Karyawan</h3>
                <div class="space-y-3">
                    <div>
                        <div class="text-sm text-slate-500">Nama</div>
                        <div class="font-medium">{{ payroll.employee?.full_name }}</div>
                    </div>
                    <div>
                        <div class="text-sm text-slate-500">NIK / ID</div>
                        <div class="font-medium">{{ payroll.employee?.nik || '-' }} / {{ payroll.employee?.employee_code }}</div>
                    </div>
                    <div>
                        <div class="text-sm text-slate-500">Departemen & Jabatan</div>
                        <div class="font-medium">{{ payroll.employee?.department?.name || '-' }} - {{ payroll.employee?.job_title?.name || '-' }}</div>
                    </div>
                    <div class="pt-3 border-t">
                        <div class="text-sm text-slate-500">Status Payroll</div>
                        <Badge :variant="getStatusColor(payroll.status)" class="uppercase mt-1">
                            {{ payroll.status.replace('_', ' ') }}
                        </Badge>
                    </div>
                    <div v-if="payroll.journal_group_id">
                        <div class="text-sm text-slate-500">Ref Jurnal Accrual</div>
                        <div class="text-xs font-mono text-primary">{{ payroll.journal_group_id }}</div>
                    </div>
                    <div v-if="payroll.payment_journal_group_id">
                        <div class="text-sm text-slate-500">Ref Jurnal Pembayaran</div>
                        <div class="text-xs font-mono text-success">{{ payroll.payment_journal_group_id }}</div>
                    </div>
                </div>
            </div>
            
            <!-- Rincian -->
            <div class="card p-6 col-span-1 md:col-span-2">
                <h3 class="font-bold text-lg border-b pb-2 mb-4 text-center">Rincian Penghasilan (Payslip)</h3>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Pendapatan -->
                    <div>
                        <h4 class="font-semibold text-slate-700 mb-3 text-success">Pendapatan</h4>
                        <div class="space-y-2">
                            <div class="flex justify-between text-sm pb-1 border-b border-dashed">
                                <span>Gaji Pokok (Basic Salary)</span>
                                <span class="font-medium">{{ formatCurrency(payroll.basic_salary) }}</span>
                            </div>
                            <div v-for="earn in earnings" :key="earn.detail_id" class="flex justify-between text-sm pb-1 border-b border-dashed">
                                <span>{{ earn.name }}</span>
                                <span class="font-medium">{{ formatCurrency(earn.amount) }}</span>
                            </div>
                        </div>
                        <div class="flex justify-between font-bold mt-4 pt-2 border-t">
                            <span>Total Pendapatan</span>
                            <span class="text-success">{{ formatCurrency(payroll.total_earnings) }}</span>
                        </div>
                    </div>

                    <!-- Potongan -->
                    <div>
                        <h4 class="font-semibold text-slate-700 mb-3 text-danger">Potongan</h4>
                        <div class="space-y-2">
                            <div v-for="deduct in deductions" :key="deduct.detail_id" class="flex justify-between text-sm pb-1 border-b border-dashed">
                                <span>{{ deduct.name }}</span>
                                <span class="font-medium">{{ formatCurrency(deduct.amount) }}</span>
                            </div>
                            <div v-if="deductions.length === 0" class="text-sm text-slate-400 italic">
                                Tidak ada potongan.
                            </div>
                        </div>
                        <div class="flex justify-between font-bold mt-4 pt-2 border-t">
                            <span>Total Potongan</span>
                            <span class="text-danger">{{ formatCurrency(payroll.total_deductions) }}</span>
                        </div>
                    </div>
                </div>
                
                <!-- THP -->
                <div class="mt-8 bg-slate-50 border p-4 rounded-lg flex justify-between items-center">
                    <div class="text-lg font-bold text-slate-700">TAKE HOME PAY (THP)</div>
                    <div class="text-2xl font-black text-primary">{{ formatCurrency(payroll.take_home_pay) }}</div>
                </div>
            </div>
        </div>
        
        <!-- Modal Pay -->
        <Modal :show="showPayModal" @close="showPayModal = false" maxWidth="sm">
            <div class="p-6">
                <h3 class="text-lg font-bold text-slate-900 mb-4">Proses Pembayaran</h3>
                <p class="text-sm text-slate-600 mb-4">
                    Anda akan membayar THP sebesar <strong>{{ formatCurrency(payroll.take_home_pay) }}</strong> kepada {{ payroll.employee?.full_name }}.
                </p>
                
                <div class="mb-6">
                    <label class="form-label">Gunakan Kas / Bank <span class="text-danger">*</span></label>
                    <select v-model="selectedBank" class="form-select">
                        <option value="" disabled>Pilih Rekening Pengeluar...</option>
                        <option v-for="bank in bankAccounts" :key="bank.company_bank_account_id" :value="bank.company_bank_account_id">
                            {{ bank.bank_name }} - {{ bank.account_name }} ({{ bank.account_number }})
                        </option>
                    </select>
                </div>
                
                <div class="flex justify-end space-x-3">
                    <button @click="showPayModal = false" class="btn btn-light">Batal</button>
                    <button @click="pay" :disabled="isProcessing || !selectedBank" class="btn btn-success">Bayar Sekarang</button>
                </div>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>

<style scoped>
@media print {
    .btn, .sidebar, .header-navbar { display: none !important; }
    .card { box-shadow: none; border: none; }
    main { padding: 0 !important; margin: 0 !important; }
}
</style>
