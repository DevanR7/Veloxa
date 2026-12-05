<script setup>
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Badge from '@/Components/Badge.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import { usePermissions } from '@/Admin/Composables/usePermissions';
import { 
    Calendar, 
    User, 
    Clock, 
    FileText, 
    CheckCircle2, 
    XCircle, 
    AlertCircle, 
    AlertTriangle,
    Ban, 
    Send, 
    Edit3, 
    Trash2, 
    ShieldCheck, 
    Info,
    ChevronDown
} from 'lucide-vue-next';

const props = defineProps({
    leaveRequest: {
        type: Object,
        required: true
    },
    currentUserId: {
        type: Number,
        default: null
    }
});

const { hasPermission } = usePermissions();

// Processing states
const isProcessing = ref(false);

// Modal states (Rule 7)
const showSubmitModal = ref(false);
const showApproveModal = ref(false);
const showRejectModal = ref(false);
const showCancelModal = ref(false);
const showDeleteModal = ref(false);

const approveNotes = ref('');
const rejectReason = ref('');
const cancelReason = ref('');

// Status helpers
const statusMap = {
    'draft': { label: 'Draf', variant: 'slate', badge: 'secondary' },
    'submitted': { label: 'Diajukan', variant: 'pending', badge: 'warning' },
    'pending_approval': { label: 'Menunggu Persetujuan', variant: 'pending', badge: 'warning' },
    'approved': { label: 'Disetujui', variant: 'emerald', badge: 'success' },
    'rejected': { label: 'Ditolak', variant: 'rose', badge: 'danger' },
    'cancelled': { label: 'Dibatalkan', variant: 'slate', badge: 'danger' },
};

const currentStatus = computed(() => {
    return statusMap[props.leaveRequest.status] || { label: props.leaveRequest.status, variant: 'slate', badge: 'secondary' };
});

// Approver matching
const currentPendingApproval = computed(() => {
    if (props.leaveRequest.status !== 'pending_approval' && props.leaveRequest.status !== 'submitted') return null;
    return props.leaveRequest.approvals?.find(a => a.status === 'pending') || null;
});

const canApprove = computed(() => {
    if (!currentPendingApproval.value) return false;
    return hasPermission('approve-leaves');
});

const canReject = computed(() => {
    if (!currentPendingApproval.value) return false;
    return hasPermission('reject-leaves');
});

const canSubmit = computed(() => {
    return props.leaveRequest.status === 'draft' && hasPermission('create-leaves');
});

const canEdit = computed(() => {
    return props.leaveRequest.status === 'draft' && hasPermission('edit-leaves');
});

const canCancel = computed(() => {
    return ['draft', 'submitted', 'pending_approval', 'approved'].includes(props.leaveRequest.status) && hasPermission('cancel-leaves');
});

const canDelete = computed(() => {
    return ['draft', 'cancelled'].includes(props.leaveRequest.status) && hasPermission('delete-leaves');
});

// Rule 6: Centralized ActionMenu for secondary, utility, and destructive actions
const actionMenuItems = computed(() => {
    const items = [];

    // 1. Edit Dokumen (Hanya saat status Draf)
    if (canEdit.value) {
        items.push({
            label: 'Edit Draf',
            icon: Edit3,
            command: () => router.get(route('admin.leaves.requests.edit', props.leaveRequest.leave_request_id))
        });
    }

    // 2. Pembatalan Dokumen
    if (canCancel.value) {
        items.push({
            label: 'Batalkan Pengajuan',
            icon: Ban,
            class: 'text-amber-600 dark:text-amber-400',
            command: () => {
                cancelReason.value = '';
                showCancelModal.value = true;
            }
        });
    }

    // 3. Hapus Dokumen Permanen (Saat Draf atau Batal)
    if (canDelete.value) {
        items.push({
            label: 'Hapus Dokumen',
            icon: Trash2,
            class: 'text-rose-600 dark:text-rose-400 font-bold',
            command: () => {
                showDeleteModal.value = true;
            }
        });
    }

    return items;
});

// Employee balance record for this leave type
const employeeBalance = computed(() => {
    const balances = props.leaveRequest.employee?.leave_balances;
    if (!balances || !Array.isArray(balances)) return null;
    return balances.find(b => b.leave_type_id === props.leaveRequest.leave_type_id) || null;
});

// Format date helper
const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        return d.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric'
        });
    } catch {
        return dateStr;
    }
};

const formatDateTime = (dateStr) => {
    if (!dateStr) return '-';
    try {
        const d = new Date(dateStr);
        return d.toLocaleDateString('id-ID', {
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    } catch {
        return dateStr;
    }
};

// Actions execution
const executeSubmit = () => {
    isProcessing.value = true;
    router.post(route('admin.leaves.requests.submit', props.leaveRequest.leave_request_id), {}, {
        onSuccess: () => { showSubmitModal.value = false; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const executeApprove = () => {
    isProcessing.value = true;
    router.post(route('admin.leaves.requests.approve', props.leaveRequest.leave_request_id), {
        notes: approveNotes.value
    }, {
        onSuccess: () => { showApproveModal.value = false; approveNotes.value = ''; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const executeReject = () => {
    if (!rejectReason.value.trim()) {
        alert('Mohon isi alasan penolakan.');
        return;
    }
    isProcessing.value = true;
    router.post(route('admin.leaves.requests.reject', props.leaveRequest.leave_request_id), {
        reason: rejectReason.value
    }, {
        onSuccess: () => { showRejectModal.value = false; rejectReason.value = ''; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const executeCancel = () => {
    isProcessing.value = true;
    router.post(route('admin.leaves.requests.cancel', props.leaveRequest.leave_request_id), {
        reason: cancelReason.value
    }, {
        onSuccess: () => { showCancelModal.value = false; cancelReason.value = ''; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const executeDelete = () => {
    isProcessing.value = true;
    router.delete(route('admin.leaves.requests.destroy', props.leaveRequest.leave_request_id), {
        onSuccess: () => { showDeleteModal.value = false; },
        onFinish: () => { isProcessing.value = false; }
    });
};
</script>

<template>
    <Head :title="`Detail Pengajuan Cuti: ${leaveRequest.request_number || '#' + leaveRequest.leave_request_id}`" />
    <AuthenticatedLayout>
        <!-- PageHeader with ActionMenu (Rule 6) -->
        <PageHeader 
            :title="leaveRequest.request_number || `Pengajuan Cuti #${leaveRequest.leave_request_id}`" 
            :subtitle="`Pegawai: ${leaveRequest.employee?.first_name} ${leaveRequest.employee?.last_name || ''} (${leaveRequest.employee?.employee_code || '-'})`"
        >
            <div class="flex items-center gap-2">
                <BackButton :href="route('admin.leaves.requests.index')" />
                <!-- ActionMenu dropdown for secondary, document utilities & destructive actions -->
                <ActionMenu 
                    v-if="actionMenuItems.length > 0" 
                    :items="actionMenuItems" 
                    label="Opsi" 
                    :icon="ChevronDown"
                />
            </div>
        </PageHeader>

        <!-- Top Workflow Action Card (Rule 6: Sequential Linear Progression ONLY) -->
        <WorkflowActionCard 
            v-if="leaveRequest.status === 'draft'"
            title="Pengajuan Cuti Berstatus Draf"
            description="Dokumen cuti ini masih berstatus draf. Ajukan dokumen untuk memulai proses verifikasi dan persetujuan atasan bertingkat."
            variant="slate"
        >
            <template #actions>
                <PrimaryButton 
                    v-if="canSubmit" 
                    @click="showSubmitModal = true"
                    :disabled="isProcessing"
                    :icon="Send"
                    label="Ajukan Pengajuan Cuti (Submit)"
                />
            </template>
        </WorkflowActionCard>

        <WorkflowActionCard 
            v-else-if="leaveRequest.status === 'pending_approval' || leaveRequest.status === 'submitted'"
            :title="canApprove ? `Persetujuan Dibutuhkan (Level ${currentPendingApproval?.level || 1})` : `Menunggu Persetujuan Atasan (Level ${currentPendingApproval?.level || 1})`"
            :description="canApprove ? 'Pengajuan cuti ini membutuhkan tinjauan dan keputusan persetujuan dari Anda.' : `Pengajuan sedang dalam proses persetujuan oleh ${currentPendingApproval?.approver?.first_name || 'atasan yang berwenang'}.`"
            variant="pending"
        >
            <template #actions>
                <div v-if="canApprove" class="flex items-center gap-2">
                    <DangerButton 
                        v-if="canReject" 
                        @click="showRejectModal = true"
                        :disabled="isProcessing"
                        class="gap-1.5"
                    >
                        <XCircle class="w-4 h-4" />
                        <span>Tolak</span>
                    </DangerButton>

                    <PrimaryButton 
                        @click="showApproveModal = true"
                        :disabled="isProcessing"
                        class="gap-1.5 !bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 text-white"
                    >
                        <CheckCircle2 class="w-4 h-4" />
                        <span>Setujui Cuti (Approve)</span>
                    </PrimaryButton>
                </div>
            </template>
        </WorkflowActionCard>

        <WorkflowActionCard 
            v-else-if="leaveRequest.status === 'approved'"
            title="Pengajuan Cuti Disetujui"
            description="Permohonan cuti ini telah disetujui secara resmi dan jadwal kerja pegawai telah disesuaikan pada kalender operasional."
            variant="approved"
        />

        <WorkflowActionCard 
            v-else-if="leaveRequest.status === 'rejected'"
            title="Pengajuan Cuti Ditolak"
            :description="leaveRequest.rejection_reason ? `Alasan Penolakan: ${leaveRequest.rejection_reason}` : 'Permohonan cuti ini telah ditolak oleh atasan berwenang.'"
            variant="danger"
        />

        <WorkflowActionCard 
            v-else-if="leaveRequest.status === 'cancelled'"
            title="Pengajuan Cuti Dibatalkan"
            description="Pengajuan cuti ini telah dibatalkan dan kuota saldo cuti pegawai terkait telah dipulihkan secara utuh."
            variant="slate"
        />

        <!-- Main Layout (2 Cols Desktop) -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left Column: Details (2 Cols) -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Card 1: Data Pengajuan Cuti -->
                <CardWrapper>
                    <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-md bg-sky-50 dark:bg-sky-950/60 text-sky-600 dark:text-sky-400 flex items-center justify-center">
                                <Calendar class="w-5 h-5" />
                            </div>
                            <div>
                                <h3 class="text-base font-semibold text-slate-900 dark:text-white">Rincian Pengajuan Cuti</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Nomor: {{ leaveRequest.request_number || '-' }}</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <Badge :variant="leaveRequest.leave_type?.is_paid ? 'success' : 'danger'" class="text-xs">
                                {{ leaveRequest.leave_type?.is_paid ? 'Paid Leave' : 'Unpaid Leave' }}
                            </Badge>
                            <Badge :variant="currentStatus.badge" class="text-xs font-semibold">
                                {{ currentStatus.label }}
                            </Badge>
                        </div>
                    </div>

                    <div class="p-5 sm:p-6 space-y-6">
                        <!-- Employee Banner Section -->
                        <div class="p-4 rounded-md bg-slate-50 dark:bg-slate-800/50 border border-slate-200/70 dark:border-slate-700/60 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                            <div class="flex items-center gap-3">
                                <div class="w-12 h-12 rounded-full bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 flex items-center justify-center font-bold text-base shrink-0">
                                    {{ (leaveRequest.employee?.first_name || 'E')[0] }}
                                </div>
                                <div>
                                    <h4 class="font-bold text-slate-900 dark:text-white text-sm">
                                        {{ leaveRequest.employee?.first_name }} {{ leaveRequest.employee?.last_name || '' }}
                                    </h4>
                                    <div class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                        <span class="font-mono bg-white dark:bg-slate-800 px-1.5 py-0.5 rounded border border-slate-200 dark:border-slate-700">
                                            {{ leaveRequest.employee?.employee_code || '-' }}
                                        </span>
                                        <span>•</span>
                                        <span>{{ leaveRequest.employee?.department?.name || 'Umum' }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="text-left sm:text-right">
                                <span class="text-xs text-slate-500 dark:text-slate-400 block">Jabatan / Posisi</span>
                                <span class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                                    {{ leaveRequest.employee?.job_title?.name || leaveRequest.employee?.job_title?.title || '-' }}
                                </span>
                            </div>
                        </div>

                        <!-- 3 Column Metrics -->
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="p-3.5 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
                                <span class="text-xs text-slate-500 dark:text-slate-400 block">Tanggal Mulai</span>
                                <span class="text-sm font-semibold text-slate-900 dark:text-white mt-1 block">
                                    {{ formatDate(leaveRequest.start_date) }}
                                </span>
                            </div>

                            <div class="p-3.5 rounded-md border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900">
                                <span class="text-xs text-slate-500 dark:text-slate-400 block">Tanggal Selesai</span>
                                <span class="text-sm font-semibold text-slate-900 dark:text-white mt-1 block">
                                    {{ formatDate(leaveRequest.end_date) }}
                                </span>
                            </div>

                            <div class="p-3.5 rounded-md border border-sky-200 dark:border-sky-900/50 bg-sky-50/50 dark:bg-sky-950/20">
                                <span class="text-xs text-sky-600 dark:text-sky-400 font-medium block">Total Durasi Hari Kerja</span>
                                <span class="text-lg font-bold text-sky-700 dark:text-sky-300 mt-0.5 block">
                                    {{ leaveRequest.total_days }} Hari
                                </span>
                            </div>
                        </div>

                        <!-- Reason Block -->
                        <div>
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-300 uppercase tracking-wider block mb-2">
                                Keperluan / Alasan Cuti
                            </span>
                            <div class="p-4 rounded-md bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/80 text-sm text-slate-800 dark:text-slate-200 leading-relaxed whitespace-pre-line">
                                {{ leaveRequest.reason || '-' }}
                            </div>
                        </div>

                        <!-- Rejection Callout -->
                        <div v-if="leaveRequest.status === 'rejected' && leaveRequest.rejection_reason" class="p-4 rounded-md bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900/60 flex items-start gap-3">
                            <AlertCircle class="w-5 h-5 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" />
                            <div>
                                <h4 class="text-sm font-bold text-rose-900 dark:text-rose-200">Catatan Penolakan:</h4>
                                <p class="text-xs text-rose-700 dark:text-rose-300 mt-1">{{ leaveRequest.rejection_reason }}</p>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Card 2: Saldo & Hak Cuti Pegawai -->
                <CardWrapper>
                    <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                        <div class="flex items-center gap-2 text-slate-900 dark:text-white font-semibold text-sm">
                            <Clock class="w-4 h-4 text-sky-500" />
                            <span>Snapshot Saldo Cuti Pegawai ({{ leaveRequest.leave_type?.name }})</span>
                        </div>
                    </div>

                    <div class="p-5 sm:p-6">
                        <div v-if="employeeBalance" class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-center">
                            <div class="p-4 rounded-md bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                                <span class="text-xs text-slate-500 dark:text-slate-400">Total Hak Kuota</span>
                                <div class="text-xl font-bold text-slate-800 dark:text-slate-100 mt-1">
                                    {{ employeeBalance.total_accrued || leaveRequest.leave_type?.accrual_rate || '-' }} Hari
                                </div>
                            </div>
                            <div class="p-4 rounded-md bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                                <span class="text-xs text-slate-500 dark:text-slate-400">Telah Digunakan</span>
                                <div class="text-xl font-bold text-slate-800 dark:text-slate-100 mt-1">
                                    {{ employeeBalance.total_used || 0 }} Hari
                                </div>
                            </div>
                            <div class="p-4 rounded-md bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/50">
                                <span class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold">Sisa Saldo Tersedia</span>
                                <div class="text-xl font-extrabold text-emerald-700 dark:text-emerald-300 mt-1">
                                    {{ employeeBalance.remaining_balance || 0 }} Hari
                                </div>
                            </div>
                        </div>
                        <div v-else-if="leaveRequest.leave_type?.accrual_type === 'none'" class="p-4 rounded-md bg-sky-50/50 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/40 text-xs text-sky-700 dark:text-sky-300">
                            Tipe cuti ini tidak membatasi kuota tahunan (Accrual: None / Unlimited).
                        </div>
                        <div v-else class="text-xs text-slate-400 italic">
                            Data saldo cuti untuk pegawai ini tidak tercatat atau belum digenerate.
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Right Column: Approval Stepper & Document Log (1 Col) -->
            <div class="space-y-6">
                <!-- Workflow Approval Stepper -->
                <CardWrapper>
                    <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-2 text-slate-900 dark:text-white font-semibold text-sm">
                            <ShieldCheck class="w-4 h-4 text-sky-600 dark:text-sky-400" />
                            <span>Alur Persetujuan Bertingkat</span>
                        </div>
                    </div>

                    <div class="p-4 sm:p-5">
                        <div v-if="leaveRequest.approvals && leaveRequest.approvals.length > 0" class="space-y-4">
                            <div 
                                v-for="(appr, idx) in leaveRequest.approvals" 
                                :key="appr.approval_id"
                                class="relative pl-7 pb-4 border-l-2 last:border-l-0 last:pb-0"
                                :class="[
                                    appr.status === 'approved' ? 'border-emerald-500' :
                                    (appr.status === 'rejected' ? 'border-rose-500' : 'border-slate-200 dark:border-slate-700')
                                ]"
                            >
                                <!-- Stepper Circle -->
                                <div 
                                    class="absolute -left-[11px] top-0 w-5 h-5 rounded-full flex items-center justify-center text-white"
                                    :class="[
                                        appr.status === 'approved' ? 'bg-emerald-500' :
                                        (appr.status === 'rejected' ? 'bg-rose-500' : 'bg-slate-300 dark:bg-slate-700 text-slate-600 dark:text-slate-300')
                                    ]"
                                >
                                    <CheckCircle2 v-if="appr.status === 'approved'" class="w-3.5 h-3.5" />
                                    <XCircle v-else-if="appr.status === 'rejected'" class="w-3.5 h-3.5" />
                                    <span v-else class="text-[10px] font-bold">{{ appr.level }}</span>
                                </div>

                                <div class="bg-slate-50 dark:bg-slate-800/60 p-3 rounded-md border border-slate-200/70 dark:border-slate-700/60">
                                    <div class="flex items-center justify-between text-xs">
                                        <span class="font-bold text-slate-900 dark:text-white">Level {{ appr.level }}</span>
                                        <Badge 
                                            :variant="appr.status === 'approved' ? 'success' : (appr.status === 'rejected' ? 'danger' : 'warning')" 
                                            class="text-[10px]"
                                        >
                                            {{ appr.status === 'approved' ? 'Disetujui' : (appr.status === 'rejected' ? 'Ditolak' : 'Menunggu') }}
                                        </Badge>
                                    </div>

                                    <div class="text-xs text-slate-600 dark:text-slate-300 mt-1.5 font-medium">
                                        {{ appr.approver?.first_name }} {{ appr.approver?.last_name || '' }}
                                    </div>

                                    <div v-if="appr.action_at" class="text-[10px] text-slate-400 mt-1">
                                        {{ formatDateTime(appr.action_at) }}
                                    </div>

                                    <div v-if="appr.notes" class="mt-2 text-xs italic text-slate-600 dark:text-slate-400 bg-white dark:bg-slate-900 p-2 rounded border border-slate-200 dark:border-slate-800">
                                        "{{ appr.notes }}"
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div v-else class="text-center py-6">
                            <Info class="w-7 h-7 text-slate-300 dark:text-slate-600 mx-auto mb-2" />
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Workflow persetujuan dibuat otomatis saat dokumen disubmit.
                            </p>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Document Metadata Card -->
                <CardWrapper>
                    <div class="p-4 sm:p-5 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-2 text-slate-900 dark:text-white font-semibold text-sm">
                            <FileText class="w-4 h-4 text-slate-500" />
                            <span>Informasi Dokumen</span>
                        </div>
                    </div>

                    <div class="p-4 sm:p-5 space-y-2.5 text-xs">
                        <div class="flex justify-between items-center py-1 border-b border-slate-100 dark:border-slate-800">
                            <span class="text-slate-500 dark:text-slate-400">Nomor Dokumen</span>
                            <span class="font-mono font-medium text-slate-900 dark:text-white">
                                {{ leaveRequest.request_number || `#${leaveRequest.leave_request_id}` }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-1 border-b border-slate-100 dark:border-slate-800">
                            <span class="text-slate-500 dark:text-slate-400">Tanggal Dibuat</span>
                            <span class="font-medium text-slate-900 dark:text-white">
                                {{ formatDateTime(leaveRequest.created_at) }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-1 border-b border-slate-100 dark:border-slate-800">
                            <span class="text-slate-500 dark:text-slate-400">Terakhir Diperbarui</span>
                            <span class="font-medium text-slate-900 dark:text-white">
                                {{ formatDateTime(leaveRequest.updated_at) }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center py-1">
                            <span class="text-slate-500 dark:text-slate-400">Status Sistem</span>
                            <span class="font-semibold text-sky-600 dark:text-sky-400">
                                {{ currentStatus.label }}
                            </span>
                        </div>
                    </div>
                </CardWrapper>
            </div>
        </div>

        <!-- =========================================================
             SEMANTIC CONFIRMATION DIALOGS (Rule 7 via BottomSheet)
        ========================================================== -->

        <!-- 1. Submit Modal (🟢 Confirmation Success) -->
        <BottomSheet 
            v-model:visible="showSubmitModal" 
            title="Ajukan Pengajuan Cuti"
            maxWidth="32rem"
        >
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-4 ring-8 ring-emerald-50/50 dark:ring-emerald-950/20">
                    <Send :size="28" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">
                    Ajukan Cuti ke Atasan?
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed mb-4">
                    Dokumen <span class="font-semibold text-slate-800 dark:text-slate-200">"{{ leaveRequest.request_number || `#LRQ-${leaveRequest.leave_request_id}` }}"</span> akan diajukan ke atasan untuk persetujuan. Kuota saldo cuti akan otomatis direservasi.
                </p>
                <div class="p-3 bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/50 rounded-md text-xs text-sky-800 dark:text-sky-300 w-full mb-6">
                    Durasi: <strong>{{ leaveRequest.total_days }} Hari Kerja</strong> ({{ formatDate(leaveRequest.start_date) }} - {{ formatDate(leaveRequest.end_date) }})
                </div>
                <div class="flex items-center justify-center gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showSubmitModal = false" :disabled="isProcessing" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Ya, Ajukan Sekarang" 
                        :icon="Send" 
                        @click="executeSubmit" 
                        :isLoading="isProcessing" 
                        class="w-full sm:w-auto" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- 2. Approve Modal (🟢 Confirmation Success) -->
        <BottomSheet 
            v-model:visible="showApproveModal" 
            title="Setujui Pengajuan Cuti"
            maxWidth="32rem"
        >
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-4 ring-8 ring-emerald-50/50 dark:ring-emerald-950/20">
                    <CheckCircle2 :size="28" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">
                    Setujui Pengajuan Cuti Pegawai?
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed mb-4">
                    Konfirmasi persetujuan cuti untuk <span class="font-semibold text-slate-800 dark:text-slate-200">{{ leaveRequest.employee?.first_name }} {{ leaveRequest.employee?.last_name || '' }}</span> sebanyak <span class="font-semibold text-slate-800 dark:text-slate-200">{{ leaveRequest.total_days }} hari</span>.
                </p>
                <div class="w-full text-left mb-6">
                    <TextareaInput 
                        v-model="approveNotes" 
                        label="Catatan Persetujuan (Opsional)" 
                        placeholder="Cth: Disetujui, pekerjaan telah didelegasikan dengan baik..." 
                        :rows="2" 
                    />
                </div>
                <div class="flex items-center justify-center gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showApproveModal = false" :disabled="isProcessing" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Konfirmasi Setuju" 
                        :icon="CheckCircle2" 
                        severity="success" 
                        @click="executeApprove" 
                        :isLoading="isProcessing" 
                        class="w-full sm:w-auto !bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- 3. Reject Modal (🔴 Destructive / Danger) -->
        <BottomSheet 
            v-model:visible="showRejectModal" 
            title="Tolak Pengajuan Cuti"
            maxWidth="32rem"
        >
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 ring-8 ring-red-50/50 dark:ring-red-950/20">
                    <XCircle :size="28" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">
                    Tolak Pengajuan Cuti?
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed mb-4">
                    Pengajuan cuti milik <span class="font-semibold text-slate-800 dark:text-slate-200">{{ leaveRequest.employee?.first_name }} {{ leaveRequest.employee?.last_name || '' }}</span> akan ditolak dan kuota saldo cuti akan dikembalikan.
                </p>
                <div class="w-full text-left mb-6">
                    <TextareaInput 
                        v-model="rejectReason" 
                        label="Alasan Penolakan" 
                        placeholder="Sebutkan alasan penolakan permohonan cuti secara jelas..." 
                        :rows="3" 
                        :required="true"
                    />
                </div>
                <div class="flex items-center justify-center gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showRejectModal = false" :disabled="isProcessing" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Konfirmasi Tolak" 
                        :icon="XCircle" 
                        severity="danger" 
                        @click="executeReject" 
                        :isLoading="isProcessing" 
                        class="w-full sm:w-auto !bg-red-600 hover:!bg-red-700 !border-red-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- 4. Cancel Modal (🟠 Warning) -->
        <BottomSheet 
            v-model:visible="showCancelModal" 
            title="Batalkan Pengajuan Cuti"
            maxWidth="32rem"
        >
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4 ring-8 ring-amber-50/50 dark:ring-amber-950/20">
                    <Ban :size="28" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">
                    Batalkan Pengajuan Cuti?
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed mb-4">
                    Pengajuan <span class="font-semibold text-slate-800 dark:text-slate-200">"{{ leaveRequest.request_number || `#LRQ-${leaveRequest.leave_request_id}` }}"</span> akan dibatalkan permanen dan kuota saldo cuti pegawai akan otomatis dikembalikan utuh.
                </p>
                <div class="w-full text-left mb-6">
                    <TextareaInput 
                        v-model="cancelReason" 
                        label="Alasan Pembatalan (Opsional)" 
                        placeholder="Cth: Perubahan jadwal dinas / permohonan dibatalkan pemohon..." 
                        :rows="2" 
                    />
                </div>
                <div class="flex items-center justify-center gap-3 w-full">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" :disabled="isProcessing" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Konfirmasi Batal" 
                        :icon="Ban" 
                        severity="warn" 
                        @click="executeCancel" 
                        :isLoading="isProcessing" 
                        class="w-full sm:w-auto !bg-amber-600 hover:!bg-amber-700 !border-amber-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- 5. Delete Draft Modal (🔴 Destructive / Danger) -->
        <BottomSheet 
            v-model:visible="showDeleteModal" 
            title="Hapus Pengajuan Cuti"
            maxWidth="28rem"
        >
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 ring-8 ring-red-50/50 dark:ring-red-950/20">
                    <Trash2 :size="28" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">
                    Hapus Dokumen Pengajuan?
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed mb-6">
                    Dokumen pengajuan <span class="font-semibold text-slate-800 dark:text-slate-200">"{{ leaveRequest.request_number || `#LRQ-${leaveRequest.leave_request_id}` }}"</span> akan dihapus dari sistem. Tindakan ini permanen dan tidak dapat dibatalkan.
                </p>
                <div class="flex items-center justify-center gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" :disabled="isProcessing" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Ya, Hapus Permanen" 
                        :icon="Trash2" 
                        severity="danger" 
                        @click="executeDelete" 
                        :isLoading="isProcessing" 
                        class="w-full sm:w-auto !bg-red-600 hover:!bg-red-700 !border-red-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
