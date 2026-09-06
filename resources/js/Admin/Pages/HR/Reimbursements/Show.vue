<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Badge from '@/Components/Badge.vue';
import Modal from '@/Components/UI/Modal.vue';
import { CreditCard, ArrowLeft, Send, CheckCircle, XCircle, HandCoins, AlertCircle, Paperclip } from 'lucide-vue-next';

const props = defineProps({
    reimbursement: Object,
    bankAccounts: Array,
    currentUserId: Number
});

const isProcessing = ref(false);
const showRejectModal = ref(false);
const showPayModal = ref(false);
const rejectReason = ref('');
const selectedBank = ref('');

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(val || 0);
};

const getStatusColor = (status) => {
    const colors = {
        'draft': 'secondary',
        'submitted': 'info',
        'pending_approval': 'warning',
        'approved': 'primary',
        'paid': 'success',
        'void': 'danger',
        'rejected': 'danger',
    };
    return colors[status] || 'secondary';
};

// Check if current user is the pending approver
const currentPendingApproval = computed(() => {
    if (props.reimbursement.status !== 'pending_approval') return null;
    return props.reimbursement.approvals.find(a => a.status === 'pending');
});

const canApprove = computed(() => {
    // In real app, check if currentUserId matches approver_id or if user is superadmin
    return currentPendingApproval.value != null;
});

const submit = () => {
    if (!confirm('Ajukan reimbursement ini untuk persetujuan?')) return;
    
    isProcessing.value = true;
    router.post(route('admin.reimbursements.submit', props.reimbursement.reimbursement_id), {}, {
        onFinish: () => { isProcessing.value = false; }
    });
};

const approve = () => {
    if (!confirm('Setujui reimbursement ini?')) return;
    
    isProcessing.value = true;
    router.post(route('admin.reimbursements.approve', props.reimbursement.reimbursement_id), {}, {
        onFinish: () => { isProcessing.value = false; }
    });
};

const reject = () => {
    if (!rejectReason.value) {
        alert('Alasan penolakan harus diisi!');
        return;
    }
    
    isProcessing.value = true;
    router.post(route('admin.reimbursements.reject', props.reimbursement.reimbursement_id), { reason: rejectReason.value }, {
        onSuccess: () => { showRejectModal.value = false; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const pay = () => {
    if (!selectedBank.value) {
        alert('Pilih rekening pembayaran!');
        return;
    }
    
    isProcessing.value = true;
    router.post(route('admin.reimbursements.pay', props.reimbursement.reimbursement_id), { bank_account_id: selectedBank.value }, {
        onSuccess: () => { showPayModal.value = false; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const voidReimbursement = () => {
    if (!confirm('Yakin ingin membatalkan (Void) reimbursement ini? Jurnal terkait akan direverse.')) return;
    
    isProcessing.value = true;
    router.post(route('admin.reimbursements.void', props.reimbursement.reimbursement_id), {}, {
        onFinish: () => { isProcessing.value = false; }
    });
};

const getAssetUrl = (path) => {
    return `/storage/${path}`;
};
</script>

<template>
    <Head :title="`Detail Reimbursement - ${reimbursement.reimbursement_number}`" />
    <AuthenticatedLayout>
        <PageHeader title="Detail Reimbursement" :subtitle="reimbursement.reimbursement_number">
            <template #icon>
                <CreditCard class="w-6 h-6 text-primary" />
            </template>
            <template #actions>
                <div class="flex items-center space-x-2">
                    <Link :href="route('admin.reimbursements.index')" class="btn btn-light">
                        <ArrowLeft class="w-4 h-4 mr-2" /> Kembali
                    </Link>
                    
                    <button v-if="reimbursement.status === 'draft'" 
                        @click="submit" :disabled="isProcessing" class="btn btn-primary">
                        <Send class="w-4 h-4 mr-2" /> Ajukan (Submit)
                    </button>
                    
                    <button v-if="canApprove" 
                        @click="approve" :disabled="isProcessing" class="btn btn-success">
                        <CheckCircle class="w-4 h-4 mr-2" /> Approve (Level {{ currentPendingApproval.level }})
                    </button>
                    
                    <button v-if="canApprove" 
                        @click="showRejectModal = true" class="btn btn-danger">
                        <XCircle class="w-4 h-4 mr-2" /> Tolak
                    </button>
                    
                    <button v-if="reimbursement.status === 'approved'" 
                        @click="showPayModal = true" class="btn btn-success">
                        <HandCoins class="w-4 h-4 mr-2" /> Bayar (Pay)
                    </button>
                    
                    <button v-if="['approved', 'paid'].includes(reimbursement.status)" 
                        @click="voidReimbursement" :disabled="isProcessing" class="btn btn-outline-danger">
                        Void / Batal
                    </button>
                </div>
            </template>
        </PageHeader>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
            <!-- Kolom Info -->
            <div class="lg:col-span-2 space-y-6">
                <div class="card p-6">
                    <div class="flex justify-between items-start mb-4 pb-4 border-b">
                        <div>
                            <h3 class="text-lg font-bold text-slate-800">Informasi Klaim</h3>
                            <p class="text-slate-500 text-sm">Diajukan oleh: {{ reimbursement.employee?.full_name }}</p>
                        </div>
                        <Badge :variant="getStatusColor(reimbursement.status)" class="uppercase">
                            {{ reimbursement.status.replace('_', ' ') }}
                        </Badge>
                    </div>

                    <div class="grid grid-cols-2 gap-y-4 gap-x-8">
                        <div>
                            <div class="text-sm text-slate-500">Tanggal Pengajuan</div>
                            <div class="font-medium">{{ reimbursement.date }}</div>
                        </div>
                        <div>
                            <div class="text-sm text-slate-500">Jumlah Klaim</div>
                            <div class="font-bold text-lg text-primary">{{ formatCurrency(reimbursement.amount) }}</div>
                        </div>
                        <div class="col-span-2">
                            <div class="text-sm text-slate-500">Keterangan / Tujuan</div>
                            <div class="font-medium bg-slate-50 p-3 rounded-md mt-1">{{ reimbursement.description }}</div>
                        </div>
                        <div class="col-span-2">
                            <div class="text-sm text-slate-500">Akun Beban (Expense COA)</div>
                            <div class="font-medium">
                                <span v-if="reimbursement.expense_account">
                                    {{ reimbursement.expense_account.account_number }} - {{ reimbursement.expense_account.account_name }}
                                </span>
                            </div>
                        </div>
                        <div v-if="reimbursement.status === 'rejected'" class="col-span-2 mt-4 p-4 bg-red-50 text-red-700 rounded-md flex items-start">
                            <AlertCircle class="w-5 h-5 mr-2 flex-shrink-0 mt-0.5" />
                            <div>
                                <div class="font-bold">Ditolak</div>
                                <div>Alasan: {{ reimbursement.rejection_reason }}</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Attachments -->
                <div class="card p-6">
                    <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center border-b pb-2">
                        <Paperclip class="w-5 h-5 mr-2" /> Lampiran Bukti
                    </h3>
                    
                    <div v-if="reimbursement.attachments?.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <a v-for="att in reimbursement.attachments" :key="att.attachment_id" 
                           :href="getAssetUrl(att.file_path)" target="_blank"
                           class="flex items-center p-3 border rounded-lg hover:bg-slate-50 transition">
                            <div class="bg-primary/10 p-2 rounded mr-3">
                                <FileText class="w-6 h-6 text-primary" />
                            </div>
                            <div class="overflow-hidden">
                                <div class="text-sm font-medium truncate" :title="att.file_name">{{ att.file_name }}</div>
                                <div class="text-xs text-slate-500 uppercase">{{ att.mime_type || 'Unknown' }}</div>
                            </div>
                        </a>
                    </div>
                    <div v-else class="text-center py-6 text-slate-500 italic">
                        Tidak ada lampiran disertakan.
                    </div>
                </div>
            </div>

            <!-- Kolom Sidebar (Workflow & Accruals) -->
            <div class="space-y-6">
                <!-- Approval Flow -->
                <div class="card p-6">
                    <h3 class="text-lg font-bold text-slate-800 mb-4 pb-2 border-b">Alur Persetujuan</h3>
                    
                    <div class="space-y-4 relative before:absolute before:inset-0 before:ml-5 before:-translate-x-px md:before:mx-auto md:before:translate-x-0 before:h-full before:w-0.5 before:bg-gradient-to-b before:from-transparent before:via-slate-300 before:to-transparent">
                        
                        <div v-for="appr in reimbursement.approvals" :key="appr.approval_id" class="relative flex items-center justify-between md:justify-normal md:odd:flex-row-reverse group is-active">
                            <div class="flex items-center justify-center w-10 h-10 rounded-full border border-white shrink-0 z-10"
                                 :class="[
                                    appr.status === 'approved' ? 'bg-success text-white' : 
                                    (appr.status === 'rejected' ? 'bg-danger text-white' : 'bg-slate-200 text-slate-500')
                                 ]">
                                <CheckCircle v-if="appr.status === 'approved'" class="w-5 h-5" />
                                <XCircle v-else-if="appr.status === 'rejected'" class="w-5 h-5" />
                                <span v-else class="text-sm font-bold">{{ appr.level }}</span>
                            </div>
                            <div class="w-[calc(100%-4rem)] md:w-[calc(50%-2.5rem)] p-4 rounded border"
                                 :class="[appr.status === 'pending' ? 'bg-amber-50 border-amber-200' : 'bg-white']">
                                <div class="flex items-center justify-between space-x-2 mb-1">
                                    <div class="font-bold text-slate-900">Level {{ appr.level }}</div>
                                    <div v-if="appr.action_at" class="text-xs text-slate-500">{{ new Date(appr.action_at).toLocaleDateString('id-ID') }}</div>
                                </div>
                                <div class="text-sm text-slate-600">
                                    Penyetuju: {{ appr.approver?.first_name }} {{ appr.approver?.last_name }}
                                </div>
                                <div v-if="appr.notes" class="text-xs mt-2 italic text-slate-500 border-t pt-1">
                                    "{{ appr.notes }}"
                                </div>
                            </div>
                        </div>

                        <div v-if="reimbursement.approvals?.length === 0" class="text-slate-500 text-sm italic">
                            Belum ada alur persetujuan yang dikonfigurasi. (Submit untuk generate workflow).
                        </div>
                    </div>
                </div>

                <!-- Jurnal Info -->
                <div class="card p-6" v-if="reimbursement.accrual_journal_group_id || reimbursement.payment_journal_group_id">
                    <h3 class="text-lg font-bold text-slate-800 mb-4 pb-2 border-b">Referensi Akuntansi</h3>
                    <div class="space-y-4">
                        <div v-if="reimbursement.accrual_journal_group_id">
                            <div class="text-sm text-slate-500">Jurnal Pengakuan Hutang (Accrual)</div>
                            <div class="font-mono text-sm text-primary">{{ reimbursement.accrual_journal_group_id }}</div>
                        </div>
                        <div v-if="reimbursement.payment_journal_group_id">
                            <div class="text-sm text-slate-500">Jurnal Pembayaran (Kas Keluar)</div>
                            <div class="font-mono text-sm text-success">{{ reimbursement.payment_journal_group_id }}</div>
                            <div v-if="reimbursement.bank_account" class="text-xs mt-1 text-slate-600">
                                Dibayar dari: {{ reimbursement.bank_account.bank_name }} - {{ reimbursement.bank_account.account_name }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reject Modal -->
        <Modal :show="showRejectModal" @close="showRejectModal = false" maxWidth="md">
            <div class="p-6">
                <h3 class="text-lg font-bold text-slate-900 mb-4">Tolak Reimbursement</h3>
                <div class="mb-4">
                    <label class="form-label">Alasan Penolakan <span class="text-danger">*</span></label>
                    <textarea v-model="rejectReason" class="form-input" rows="3" required></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button @click="showRejectModal = false" class="btn btn-light">Batal</button>
                    <button @click="reject" :disabled="isProcessing" class="btn btn-danger">Konfirmasi Tolak</button>
                </div>
            </div>
        </Modal>

        <!-- Pay Modal -->
        <Modal :show="showPayModal" @close="showPayModal = false" maxWidth="sm">
            <div class="p-6">
                <h3 class="text-lg font-bold text-slate-900 mb-4">Bayar Reimbursement</h3>
                <p class="text-sm text-slate-600 mb-4">
                    Pilih rekening pengeluaran kas untuk membayar klaim sebesar <strong>{{ formatCurrency(reimbursement.amount) }}</strong>.
                </p>
                <div class="mb-6">
                    <label class="form-label">Gunakan Kas / Bank <span class="text-danger">*</span></label>
                    <select v-model="selectedBank" class="form-select">
                        <option value="" disabled>Pilih Rekening Pengeluaran...</option>
                        <option v-for="bank in bankAccounts" :key="bank.company_bank_account_id" :value="bank.company_bank_account_id">
                            {{ bank.bank_name }} - {{ bank.account_name }}
                        </option>
                    </select>
                </div>
                <div class="flex justify-end space-x-3">
                    <button @click="showPayModal = false" class="btn btn-light">Batal</button>
                    <button @click="pay" :disabled="isProcessing || !selectedBank" class="btn btn-success">Proses Pembayaran</button>
                </div>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>
