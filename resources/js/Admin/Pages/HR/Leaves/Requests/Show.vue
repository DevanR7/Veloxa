<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import Badge from '@/Components/Badge.vue';
import Modal from '@/Components/UI/Modal.vue';
import { Calendar, ArrowLeft, Send, CheckCircle, XCircle, AlertCircle } from 'lucide-vue-next';

const props = defineProps({
    leaveRequest: Object,
    currentUserId: Number
});

const isProcessing = ref(false);
const showRejectModal = ref(false);
const rejectReason = ref('');

const getStatusColor = (status) => {
    const colors = {
        'draft': 'secondary',
        'submitted': 'info',
        'pending_approval': 'warning',
        'approved': 'success',
        'rejected': 'danger',
    };
    return colors[status] || 'secondary';
};

// Check if current user is the pending approver
const currentPendingApproval = computed(() => {
    if (props.leaveRequest.status !== 'pending_approval') return null;
    return props.leaveRequest.approvals.find(a => a.status === 'pending');
});

const canApprove = computed(() => {
    // In real app, check if currentUserId matches approver_id or if user is superadmin
    return currentPendingApproval.value != null;
});

const submit = () => {
    if (!confirm('Ajukan cuti ini untuk persetujuan? Saldo (jika ada) akan direservasi (ditahan sementara).')) return;
    
    isProcessing.value = true;
    router.post(route('admin.leaves.requests.submit', props.leaveRequest.leave_request_id), {}, {
        onFinish: () => { isProcessing.value = false; }
    });
};

const approve = () => {
    if (!confirm('Setujui pengajuan cuti ini?')) return;
    
    isProcessing.value = true;
    router.post(route('admin.leaves.requests.approve', props.leaveRequest.leave_request_id), {}, {
        onFinish: () => { isProcessing.value = false; }
    });
};

const reject = () => {
    if (!rejectReason.value) {
        alert('Alasan penolakan harus diisi!');
        return;
    }
    
    isProcessing.value = true;
    router.post(route('admin.leaves.requests.reject', props.leaveRequest.leave_request_id), { reason: rejectReason.value }, {
        onSuccess: () => { showRejectModal.value = false; },
        onFinish: () => { isProcessing.value = false; }
    });
};
</script>

<template>
    <Head title="Detail Pengajuan Cuti" />
    <AuthenticatedLayout>
        <PageHeader title="Detail Pengajuan Cuti" :subtitle="`Pegawai: ${leaveRequest.employee?.full_name}`">
            <template #icon>
                <Calendar class="w-6 h-6 text-primary" />
            </template>
            <template #actions>
                <div class="flex items-center space-x-2">
                    <Link :href="route('admin.leaves.requests.index')" class="btn btn-light">
                        <ArrowLeft class="w-4 h-4 mr-2" /> Kembali
                    </Link>
                    
                    <button v-if="leaveRequest.status === 'draft'" 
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
                </div>
            </template>
        </PageHeader>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
            <!-- Kolom Info -->
            <div class="lg:col-span-2 space-y-6">
                <div class="card p-6">
                    <div class="flex justify-between items-start mb-4 pb-4 border-b">
                        <div>
                            <h3 class="text-lg font-bold text-slate-800">Informasi Cuti</h3>
                            <p class="text-slate-500 text-sm">Tipe: {{ leaveRequest.leave_type?.name }}</p>
                        </div>
                        <div class="flex flex-col items-end space-y-2">
                            <Badge :variant="getStatusColor(leaveRequest.status)" class="uppercase">
                                {{ leaveRequest.status.replace('_', ' ') }}
                            </Badge>
                            <Badge v-if="leaveRequest.leave_type?.is_paid" variant="success" class="text-xs">Paid Leave</Badge>
                            <Badge v-else variant="danger" class="text-xs">Unpaid Leave</Badge>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-y-4 gap-x-8">
                        <div>
                            <div class="text-sm text-slate-500">Tanggal Mulai</div>
                            <div class="font-medium">{{ leaveRequest.start_date }}</div>
                        </div>
                        <div>
                            <div class="text-sm text-slate-500">Tanggal Selesai</div>
                            <div class="font-medium">{{ leaveRequest.end_date }}</div>
                        </div>
                        <div>
                            <div class="text-sm text-slate-500">Total Hari</div>
                            <div class="font-bold text-lg text-primary">{{ leaveRequest.total_days }} Hari</div>
                        </div>
                        <div class="col-span-2">
                            <div class="text-sm text-slate-500">Alasan / Keterangan</div>
                            <div class="font-medium bg-slate-50 p-3 rounded-md mt-1">{{ leaveRequest.reason }}</div>
                        </div>
                        <div v-if="leaveRequest.status === 'rejected'" class="col-span-2 mt-4 p-4 bg-red-50 text-red-700 rounded-md flex items-start">
                            <AlertCircle class="w-5 h-5 mr-2 flex-shrink-0 mt-0.5" />
                            <div>
                                <div class="font-bold">Ditolak</div>
                                <div>Alasan: {{ leaveRequest.rejection_reason }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Kolom Sidebar (Workflow) -->
            <div class="space-y-6">
                <!-- Approval Flow -->
                <div class="card p-6">
                    <h3 class="text-lg font-bold text-slate-800 mb-4 pb-2 border-b">Alur Persetujuan</h3>
                    
                    <div class="space-y-4 relative before:absolute before:inset-0 before:ml-5 before:-translate-x-px md:before:mx-auto md:before:translate-x-0 before:h-full before:w-0.5 before:bg-gradient-to-b before:from-transparent before:via-slate-300 before:to-transparent">
                        
                        <div v-for="appr in leaveRequest.approvals" :key="appr.approval_id" class="relative flex items-center justify-between md:justify-normal md:odd:flex-row-reverse group is-active">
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

                        <div v-if="leaveRequest.approvals?.length === 0" class="text-slate-500 text-sm italic">
                            Belum ada alur persetujuan yang dikonfigurasi. (Submit untuk generate workflow).
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Reject Modal -->
        <Modal :show="showRejectModal" @close="showRejectModal = false" maxWidth="md">
            <div class="p-6">
                <h3 class="text-lg font-bold text-slate-900 mb-4">Tolak Pengajuan Cuti</h3>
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
    </AuthenticatedLayout>
</template>
