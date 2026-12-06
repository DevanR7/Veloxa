<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import Badge from '@/Components/Badge.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import { 
    CreditCard, 
    Calendar, 
    User, 
    FileText, 
    Send, 
    CheckCircle2, 
    XCircle, 
    HandCoins, 
    AlertCircle, 
    Paperclip, 
    Printer, 
    Edit, 
    Trash2, 
    Clock, 
    Building2, 
    ShieldCheck, 
    BookOpen, 
    ArrowRight,
    ExternalLink,
    RotateCcw,
    DollarSign,
    Briefcase
} from 'lucide-vue-next';

const props = defineProps({
    reimbursement: {
        type: Object,
        required: true
    },
    bankAccounts: {
        type: Array,
        default: () => []
    },
    currentUserId: {
        type: Number,
        default: null
    }
});

const { hasPermission } = usePermissions();

// Modals State
const isProcessing = ref(false);
const showSubmitModal = ref(false);
const showRevertModal = ref(false);
const showApproveModal = ref(false);
const showRejectModal = ref(false);
const showPayModal = ref(false);
const showVoidModal = ref(false);
const showDeleteModal = ref(false);

const approveNotes = ref('');
const rejectReason = ref('');
const voidReason = ref('');
const selectedBank = ref('');
const bankError = ref('');

// Formatters
const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric'
    });
};

const formatDateTime = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const getStatusBadge = (status) => {
    const badges = {
        'draft': { variant: 'secondary', label: 'Draf' },
        'submitted': { variant: 'warning', label: 'Diajukan' },
        'pending_approval': { variant: 'warning', label: 'Menunggu Approval' },
        'approved': { variant: 'primary', label: 'Disetujui' },
        'paid': { variant: 'success', label: 'Terbayar' },
        'rejected': { variant: 'danger', label: 'Ditolak' },
        'void': { variant: 'danger', label: 'Dibatalkan (Void)' },
    };
    return badges[status] || { variant: 'secondary', label: status };
};

// Approval logic
const currentPendingApproval = computed(() => {
    if (props.reimbursement.status !== 'pending_approval') return null;
    return props.reimbursement.approvals?.find(a => a.status === 'pending');
});

const canApprove = computed(() => {
    if (props.reimbursement.status !== 'pending_approval') return false;
    return hasPermission('approve-reimbursements');
});

const canRevert = computed(() => {
    return ['submitted', 'pending_approval', 'rejected'].includes(props.reimbursement.status) && hasPermission('edit-reimbursements');
});

const canPay = computed(() => {
    return props.reimbursement.status === 'approved' && hasPermission('pay-reimbursements');
});

// Bank Options for Pay Modal
const bankOptions = computed(() => {
    return props.bankAccounts.map(b => ({
        value: b.company_bank_account_id,
        label: `${b.bank_name} - ${b.account_name} (${b.account_number})`
    }));
});

// Action Menu Items (Rule 6: Secondary, Document Management, and Destructive Actions ONLY)
const actionMenuItems = computed(() => {
    const items = [];

    // Edit Draft (if draft or rejected)
    if (['draft', 'rejected'].includes(props.reimbursement.status) && hasPermission('edit-reimbursements')) {
        items.push({
            label: 'Edit Draf',
            icon: Edit,
            action: () => router.visit(route('admin.reimbursements.edit', props.reimbursement.reimbursement_id))
        });
    }

    // Print Voucher
    items.push({
        label: 'Cetak Bukti Klaim (Voucher)',
        icon: Printer,
        action: () => window.print()
    });

    // Void (if approved, paid, rejected, or pending_approval)
    if (['approved', 'paid', 'rejected', 'pending_approval'].includes(props.reimbursement.status) && hasPermission('void-reimbursements')) {
        items.push({
            label: 'Batalkan Dokumen (Void)',
            icon: XCircle,
            danger: true,
            action: () => {
                voidReason.value = '';
                showVoidModal.value = true;
            }
        });
    }

    // Delete (strictly if draft, as draft numbers carry no official sequence)
    if (props.reimbursement.status === 'draft' && hasPermission('delete-reimbursements')) {
        items.push({
            label: 'Hapus Dokumen Draf',
            icon: Trash2,
            danger: true,
            action: () => {
                showDeleteModal.value = true;
            }
        });
    }

    return items;
});

// Action Executions
const executeSubmit = () => {
    isProcessing.value = true;
    router.post(route('admin.reimbursements.submit', props.reimbursement.reimbursement_id), {}, {
        onSuccess: () => { showSubmitModal.value = false; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const executeRevertToDraft = () => {
    isProcessing.value = true;
    router.post(route('admin.reimbursements.revert-to-draft', props.reimbursement.reimbursement_id), {}, {
        onSuccess: () => { showRevertModal.value = false; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const executeApprove = () => {
    isProcessing.value = true;
    router.post(route('admin.reimbursements.approve', props.reimbursement.reimbursement_id), {
        notes: approveNotes.value
    }, {
        onSuccess: () => { showApproveModal.value = false; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const executeReject = () => {
    if (!rejectReason.value.trim()) return;

    isProcessing.value = true;
    router.post(route('admin.reimbursements.reject', props.reimbursement.reimbursement_id), {
        reason: rejectReason.value
    }, {
        onSuccess: () => { showRejectModal.value = false; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const openPayModal = () => {
    selectedBank.value = props.bankAccounts?.[0]?.company_bank_account_id || '';
    bankError.value = '';
    showPayModal.value = true;
};

const executePay = () => {
    if (!selectedBank.value) {
        bankError.value = 'Silakan pilih rekening kas/bank pengeluaran.';
        return;
    }

    isProcessing.value = true;
    router.post(route('admin.reimbursements.pay', props.reimbursement.reimbursement_id), {
        bank_account_id: selectedBank.value
    }, {
        onSuccess: () => { showPayModal.value = false; },
        onError: (err) => { bankError.value = err.bank_account_id || 'Gagal memproses pembayaran.'; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const executeVoid = () => {
    isProcessing.value = true;
    router.post(route('admin.reimbursements.void', props.reimbursement.reimbursement_id), {
        reason: voidReason.value
    }, {
        onSuccess: () => { showVoidModal.value = false; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const executeDelete = () => {
    isProcessing.value = true;
    router.delete(route('admin.reimbursements.destroy', props.reimbursement.reimbursement_id), {
        onSuccess: () => { showDeleteModal.value = false; },
        onFinish: () => { isProcessing.value = false; }
    });
};

const getAssetUrl = (path) => `/private-files/${path}`;
</script>

<template>
    <Head :title="`Detail Reimbursement: ${reimbursement.reimbursement_number}`" />

    <AuthenticatedLayout>
        <!-- ======================================================== -->
        <!-- FORMAL PRINT VOUCHER TEMPLATE (Hidden on Screen, Visible on Print) -->
        <!-- ======================================================== -->
        <div class="hidden print:block text-slate-900 text-xs font-sans leading-relaxed">
            <!-- Header Kop Perusahaan -->
            <div class="flex justify-between items-start border-b-2 border-slate-900 pb-4 mb-4">
                <div>
                    <h1 class="text-xl font-black uppercase tracking-wider text-slate-950">PT TROIS DINAMIKA SENTOSA</h1>
                    <p class="text-[11px] text-slate-600">Sistem Manajemen Terpadu & Pembukuan Finansial ERP</p>
                    <p class="text-[10px] text-slate-500">Jl. Operasional Bisnis, Indonesia</p>
                </div>
                <div class="text-right">
                    <h2 class="text-base font-extrabold uppercase tracking-wide text-slate-900">VOUCHER PENGELUARAN KAS</h2>
                    <p class="text-xs font-bold font-mono text-slate-800 mt-0.5">No: {{ reimbursement.reimbursement_number }}</p>
                    <p class="text-[11px] text-slate-600">Tanggal: {{ formatDate(reimbursement.date) }}</p>
                </div>
            </div>

            <!-- Identitas Dokumen & Pegawai -->
            <div class="grid grid-cols-2 gap-4 mb-4 p-3 bg-slate-50 border border-slate-300 rounded">
                <div class="space-y-1">
                    <p><span class="font-semibold text-slate-600 w-28 inline-block">Nama Pegawai:</span> <strong class="text-slate-900">{{ reimbursement.employee?.full_name || reimbursement.employee?.first_name + ' ' + (reimbursement.employee?.last_name || '') }}</strong></p>
                    <p><span class="font-semibold text-slate-600 w-28 inline-block">Kode Pegawai:</span> {{ reimbursement.employee?.employee_code || '-' }}</p>
                    <p><span class="font-semibold text-slate-600 w-28 inline-block">Departemen:</span> {{ reimbursement.employee?.department?.name || '-' }}</p>
                </div>
                <div class="space-y-1">
                    <p><span class="font-semibold text-slate-600 w-28 inline-block">Bank Tujuan:</span> {{ reimbursement.employee?.bank_name || '-' }}</p>
                    <p><span class="font-semibold text-slate-600 w-28 inline-block">No. Rekening:</span> {{ reimbursement.employee?.bank_account_number || '-' }}</p>
                    <p><span class="font-semibold text-slate-600 w-28 inline-block">Status Klaim:</span> <strong class="uppercase font-bold">{{ reimbursement.status }}</strong></p>
                </div>
            </div>

            <!-- Rincian Biaya -->
            <table class="w-full border-collapse border border-slate-300 text-xs mb-6">
                <thead>
                    <tr class="bg-slate-100">
                        <th class="border border-slate-300 px-3 py-2 text-left w-12">No.</th>
                        <th class="border border-slate-300 px-3 py-2 text-left">Deskripsi / Pos Akun Beban (COA)</th>
                        <th class="border border-slate-300 px-3 py-2 text-right w-40">Nominal (Rp)</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="border border-slate-300 px-3 py-3 text-center align-top">1</td>
                        <td class="border border-slate-300 px-3 py-3 align-top">
                            <p class="font-bold text-slate-900">{{ reimbursement.expense_account?.account_number }} - {{ reimbursement.expense_account?.account_name }}</p>
                            <p class="text-slate-700 mt-1 whitespace-pre-line leading-relaxed">{{ reimbursement.description }}</p>
                        </td>
                        <td class="border border-slate-300 px-3 py-3 text-right font-mono font-bold align-top">
                            {{ formatCurrency(reimbursement.amount) }}
                        </td>
                    </tr>
                    <tr class="bg-slate-50 font-bold">
                        <td colspan="2" class="border border-slate-300 px-3 py-2 text-right uppercase">Total Klaim</td>
                        <td class="border border-slate-300 px-3 py-2 text-right font-mono text-sm">
                            {{ formatCurrency(reimbursement.amount) }}
                        </td>
                    </tr>
                </tbody>
            </table>

            <!-- 4-Tier Signatures Block -->
            <div class="grid grid-cols-4 gap-4 text-center mt-10 pt-4">
                <div>
                    <p class="text-[11px] font-semibold text-slate-600">Yang Mengajukan,</p>
                    <div class="h-20 flex items-end justify-center pb-1">
                        <span class="border-b border-slate-900 font-bold block w-4/5 truncate">{{ reimbursement.employee?.full_name }}</span>
                    </div>
                    <p class="text-[10px] text-slate-500">Pegawai Pemohon</p>
                </div>

                <div>
                    <p class="text-[11px] font-semibold text-slate-600">Menyetujui,</p>
                    <div class="h-20 flex items-end justify-center pb-1">
                        <span class="border-b border-slate-900 block w-4/5 font-semibold text-slate-700">
                            {{ reimbursement.approvals?.[0]?.approver ? reimbursement.approvals[0].approver.first_name + ' ' + (reimbursement.approvals[0].approver.last_name || '') : 'Atasan Langsung' }}
                        </span>
                    </div>
                    <p class="text-[10px] text-slate-500">Manajer / Atasan</p>
                </div>

                <div>
                    <p class="text-[11px] font-semibold text-slate-600">Mengetahui,</p>
                    <div class="h-20 flex items-end justify-center pb-1">
                        <span class="border-b border-slate-900 block w-4/5 font-semibold text-slate-700">
                            {{ reimbursement.approvals?.[1]?.approver ? reimbursement.approvals[1].approver.first_name + ' ' + (reimbursement.approvals[1].approver.last_name || '') : 'Bagian Keuangan' }}
                        </span>
                    </div>
                    <p class="text-[10px] text-slate-500">Finance & Accounting</p>
                </div>

                <div>
                    <p class="text-[11px] font-semibold text-slate-600">Kasir / Pembayar,</p>
                    <div class="h-20 flex items-end justify-center pb-1">
                        <span class="border-b border-slate-900 block w-4/5 font-semibold text-slate-700">
                            {{ reimbursement.payment_date ? 'Sudah Dibayar' : '...........................' }}
                        </span>
                    </div>
                    <p class="text-[10px] text-slate-500">Kasir Perusahaan</p>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- ON-SCREEN INTERFACE (Modern Classic ERP Standard) -->
        <!-- ======================================================== -->
        <div class="print:hidden">
            <!-- PageHeader with ActionMenu (Rule 6: Secondary & Destructive Actions) -->
            <PageHeader 
                :title="reimbursement.reimbursement_number" 
                :subtitle="`Pengajuan klaim biaya oleh ${reimbursement.employee?.full_name} (${formatDate(reimbursement.date)})`"
            >
                <div class="flex items-center gap-2">
                    <BackButton :href="route('admin.reimbursements.index')" />
                    <ActionMenu 
                        v-if="actionMenuItems.length > 0" 
                        :items="actionMenuItems" 
                        label="Opsi" 
                    />
                </div>
            </PageHeader>

            <!-- Rule 6: WorkflowActionCard (Sequential Operational Linear Progression ONLY) -->
            <div class="mt-4">
                <!-- Stage 1: Draft -->
                <WorkflowActionCard 
                    v-if="reimbursement.status === 'draft'"
                    title="Draf Klaim Siap Diajukan"
                    description="Dokumen reimbursement masih berstatus draf. Ajukan klaim ke atasan atau bagian keuangan untuk memulai proses persetujuan resmi."
                    variant="amber"
                    :icon="Clock"
                >
                    <template #actions>
                        <PrimaryButton 
                            @click="showSubmitModal = true" 
                            :disabled="isProcessing" 
                            :icon="Send"
                            label="Ajukan Persetujuan (Submit)"
                        />
                    </template>
                </WorkflowActionCard>

                <!-- Stage 2: Submitted / Pending Approval -->
                <WorkflowActionCard 
                    v-else-if="['submitted', 'pending_approval'].includes(reimbursement.status)"
                    :title="`Menunggu Persetujuan Level ${currentPendingApproval?.level || 1}`"
                    :description="`Klaim ini sedang menunggu verifikasi dan persetujuan dari ${currentPendingApproval?.approver ? currentPendingApproval.approver.first_name + ' ' + (currentPendingApproval.approver.last_name || '') : 'Penyetuju'}.`"
                    variant="amber"
                    :icon="Clock"
                >
                    <template #actions>
                        <div class="flex items-center gap-2">
                            <!-- Approve & Reject for authorized users -->
                            <template v-if="canApprove">
                                <PrimaryButton 
                                    @click="showApproveModal = true" 
                                    :disabled="isProcessing" 
                                    :icon="CheckCircle2" 
                                    severity="success" 
                                    label="Setujui (Approve)"
                                />
                                <DangerButton 
                                    @click="showRejectModal = true" 
                                    :disabled="isProcessing" 
                                    :icon="XCircle"
                                    label="Tolak"
                                />
                            </template>

                            <!-- Withdraw / Revert to Draft action -->
                            <SecondaryButton 
                                v-if="canRevert"
                                @click="showRevertModal = true"
                                :disabled="isProcessing"
                                :icon="RotateCcw"
                                label="Tarik Pengajuan"
                                class="text-amber-700 dark:text-amber-400 border-amber-300 dark:border-amber-800 hover:bg-amber-50 dark:hover:bg-amber-950/30"
                            />
                        </div>
                    </template>
                </WorkflowActionCard>

                <!-- Stage 3: Approved (Ready to Pay) -->
                <WorkflowActionCard 
                    v-else-if="reimbursement.status === 'approved'"
                    title="Klaim Disetujui & Siap Dicairkan"
                    description="Klaim telah disetujui penuh. Jurnal akrual beban dan hutang reimbursement telah dibukukan di Buku Besar. Lakukan pencairan melalui rekening kas/bank perusahaan."
                    variant="sky"
                    :icon="ShieldCheck"
                >
                    <template #actions>
                        <PrimaryButton 
                            v-if="canPay" 
                            @click="openPayModal" 
                            :disabled="isProcessing" 
                            :icon="HandCoins" 
                            severity="success" 
                            label="Bayar / Cairkan Klaim"
                        />
                    </template>
                </WorkflowActionCard>

                <!-- Stage 4: Paid -->
                <WorkflowActionCard 
                    v-else-if="reimbursement.status === 'paid'"
                    title="Klaim Telah Dicairkan (Lunas)"
                    :description="`Klaim sebesar ${formatCurrency(reimbursement.amount)} telah berhasil dibayarkan pada ${formatDate(reimbursement.payment_date)} melalui rekening ${reimbursement.bank_account?.bank_name || 'Bank'} (${reimbursement.bank_account?.account_name}). Jurnal kas keluar telah tercatat di Buku Besar.`"
                    variant="emerald"
                    :icon="CheckCircle2"
                />

                <!-- Stage 5: Rejected (Withdraw to draft or void) -->
                <WorkflowActionCard 
                    v-else-if="reimbursement.status === 'rejected'"
                    title="Klaim Ditolak"
                    :description="`Pengajuan klaim reimbursement ini ditolak dengan alasan: '${reimbursement.rejection_reason || '-'}'. Anda dapat menarik kembali ke draf untuk diperbaiki atau batalkan secara resmi.`"
                    variant="rose"
                    :icon="XCircle"
                >
                    <template #actions>
                        <SecondaryButton 
                            v-if="canRevert"
                            @click="showRevertModal = true"
                            :disabled="isProcessing"
                            :icon="RotateCcw"
                            label="Tarik ke Draf untuk Revisi"
                            class="text-amber-700 dark:text-amber-400 border-amber-300 dark:border-amber-800 hover:bg-amber-50 dark:hover:bg-amber-950/30"
                        />
                    </template>
                </WorkflowActionCard>

                <!-- Stage 6: Void -->
                <WorkflowActionCard 
                    v-else-if="reimbursement.status === 'void'"
                    title="Dokumen Dibatalkan (Void)"
                    description="Dokumen reimbursement ini telah dibatalkan permanen. Seluruh pencatatan akuntansi terkait di Buku Besar telah dibalik secara otomatis."
                    variant="slate"
                    :icon="AlertCircle"
                />
            </div>

            <!-- Two-Column Layout (Rule 6: Left main transaction & Right secondary details) -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mt-6">
                <!-- Left Column (Main Information & Proofs) -->
                <div class="lg:col-span-2 space-y-6">
                    <!-- Card 1: Informasi Dokumen Klaim -->
                    <CardWrapper class="p-6">
                        <div class="flex justify-between items-start mb-6 pb-4 border-b border-gray-150 dark:border-gray-800">
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 flex items-center gap-2">
                                    <Receipt :size="18" class="text-primary" />
                                    Informasi Dokumen Klaim
                                </h3>
                                <p class="text-xs text-slate-500 mt-0.5">Rincian permohonan penggantian biaya operasional pegawai</p>
                            </div>
                            <Badge :variant="getStatusBadge(reimbursement.status).variant" class="uppercase text-xs font-semibold">
                                {{ getStatusBadge(reimbursement.status).label }}
                            </Badge>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-y-4 gap-x-6">
                            <div>
                                <span class="text-xs text-slate-500 font-medium">Tanggal Nota / Transaksi</span>
                                <p class="text-sm font-semibold text-slate-900 dark:text-slate-100 mt-0.5">
                                    {{ formatDate(reimbursement.date) }}
                                </p>
                            </div>

                            <div>
                                <span class="text-xs text-slate-500 font-medium">Total Nominal Klaim</span>
                                <p class="text-xl font-bold font-mono text-primary mt-0.5">
                                    {{ formatCurrency(reimbursement.amount) }}
                                </p>
                            </div>

                            <div class="sm:col-span-2">
                                <span class="text-xs text-slate-500 font-medium">Akun Beban Akuntansi (COA)</span>
                                <div class="mt-1 p-2.5 bg-slate-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700 flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200">
                                            {{ reimbursement.expense_account?.account_name || 'Beban Operasional' }}
                                        </p>
                                        <p class="text-xs font-mono text-slate-500">
                                            No. Akun: {{ reimbursement.expense_account?.account_number }}
                                        </p>
                                    </div>
                                    <span class="text-xs text-slate-400 uppercase font-mono">{{ reimbursement.expense_account?.account_type || 'Expense' }}</span>
                                </div>
                            </div>

                            <div class="sm:col-span-2">
                                <span class="text-xs text-slate-500 font-medium">Keterangan / Keperluan Klaim</span>
                                <div class="mt-1 p-3 bg-slate-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700 text-sm text-slate-700 dark:text-slate-300 whitespace-pre-line leading-relaxed">
                                    {{ reimbursement.description }}
                                </div>
                            </div>

                            <!-- Rejection Reason Notification Box -->
                            <div v-if="reimbursement.rejection_reason" class="sm:col-span-2 p-3 bg-red-50 dark:bg-red-950/30 rounded-md border border-red-200 dark:border-red-900/40 flex items-start gap-2.5">
                                <XCircle :size="18" class="text-red-600 dark:text-red-400 shrink-0 mt-0.5" />
                                <div>
                                    <p class="text-xs font-bold text-red-800 dark:text-red-300">Alasan Penolakan Terakhir:</p>
                                    <p class="text-xs text-red-700 dark:text-red-400 mt-0.5">{{ reimbursement.rejection_reason }}</p>
                                </div>
                            </div>
                        </div>
                    </CardWrapper>

                    <!-- Card 2: Lampiran Bukti Nota / Kuitansi -->
                    <CardWrapper class="p-6">
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-4 pb-3 border-b border-gray-150 dark:border-gray-800 flex items-center gap-2">
                            <Paperclip :size="18" class="text-primary" />
                            Lampiran Bukti Nota / Kuitansi ({{ reimbursement.attachments?.length || 0 }})
                        </h3>

                        <div v-if="reimbursement.attachments?.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div 
                                v-for="att in reimbursement.attachments" 
                                :key="att.attachment_id"
                                class="p-3 rounded-md border border-gray-200 dark:border-gray-700 hover:border-primary/50 transition flex items-center justify-between group bg-slate-50/50 dark:bg-gray-800/40"
                            >
                                <div class="flex items-center gap-3 overflow-hidden">
                                    <div class="w-10 h-10 rounded bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                        <FileText :size="20" />
                                    </div>
                                    <div class="overflow-hidden">
                                        <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 truncate" :title="att.file_name">
                                            {{ att.file_name }}
                                        </p>
                                        <p class="text-[11px] text-slate-400 uppercase font-mono mt-0.5">
                                            {{ att.mime_type?.split('/')[1] || 'File' }}
                                        </p>
                                    </div>
                                </div>

                                <a 
                                    :href="getAssetUrl(att.file_path)" 
                                    target="_blank" 
                                    class="p-2 text-slate-400 hover:text-primary rounded-md transition"
                                    title="Buka / Unduh Lampiran"
                                >
                                    <ExternalLink :size="16" />
                                </a>
                            </div>
                        </div>

                        <div v-else class="text-center py-8 text-slate-400 dark:text-slate-500 text-xs italic">
                            Tidak ada berkas bukti atau struk yang dilampirkan pada klaim ini.
                        </div>
                    </CardWrapper>

                    <!-- Card 3: Referensi Akuntansi & Jurnal Buku Besar (General Ledger) -->
                    <CardWrapper 
                        v-if="reimbursement.accrual_journal_group_id || reimbursement.payment_journal_group_id"
                        class="p-6"
                    >
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-4 pb-3 border-b border-gray-150 dark:border-gray-800 flex items-center gap-2">
                            <BookOpen :size="18" class="text-emerald-600" />
                            Referensi Jurnal Akuntansi (General Ledger)
                        </h3>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <!-- Accrual GL -->
                            <div v-if="reimbursement.accrual_journal_group_id" class="p-3.5 bg-slate-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700 space-y-1">
                                <span class="text-xs text-slate-500 font-medium">Jurnal Pengakuan Akrual Beban:</span>
                                <p class="font-mono text-xs font-bold text-primary">
                                    {{ reimbursement.accrual_journal_group_id }}
                                </p>
                                <p class="text-[11px] text-slate-500">Debit Beban Operasional vs Kredit Hutang Reimbursement</p>
                            </div>

                            <!-- Payment GL -->
                            <div v-if="reimbursement.payment_journal_group_id" class="p-3.5 bg-slate-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700 space-y-1">
                                <span class="text-xs text-slate-500 font-medium">Jurnal Pelunasan Kas Keluar:</span>
                                <p class="font-mono text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                    {{ reimbursement.payment_journal_group_id }}
                                </p>
                                <p class="text-[11px] text-slate-500" v-if="reimbursement.bank_account">
                                    Sumber Kas/Bank: {{ reimbursement.bank_account.bank_name }} - {{ reimbursement.bank_account.account_name }}
                                </p>
                            </div>
                        </div>
                    </CardWrapper>
                </div>

                <!-- Right Column (Employee Details & Approval Flow) -->
                <div class="space-y-6">
                    <!-- Card 1: Profil Pegawai & Rekening Tujuan -->
                    <CardWrapper class="p-6">
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-4 pb-3 border-b border-gray-150 dark:border-gray-800 flex items-center gap-2">
                            <User :size="18" class="text-primary" />
                            Profil Pegawai Pengaju
                        </h3>

                        <div class="space-y-3">
                            <div>
                                <span class="text-xs text-slate-500 font-medium">Nama Lengkap</span>
                                <p class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                    {{ reimbursement.employee?.full_name || reimbursement.employee?.first_name + ' ' + (reimbursement.employee?.last_name || '') }}
                                </p>
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <span class="text-slate-500 font-medium">Kode Pegawai</span>
                                    <p class="font-mono font-semibold text-slate-700 dark:text-slate-300 mt-0.5">
                                        {{ reimbursement.employee?.employee_code || '-' }}
                                    </p>
                                </div>
                                <div>
                                    <span class="text-slate-500 font-medium">Departemen</span>
                                    <p class="font-semibold text-slate-700 dark:text-slate-300 mt-0.5">
                                        {{ reimbursement.employee?.department?.name || '-' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Rekening Bank Pegawai (Tujuan Pencairan) -->
                            <div class="pt-3 border-t border-gray-150 dark:border-gray-800">
                                <span class="text-xs text-slate-500 font-medium">Rekening Bank Tujuan Pencairan:</span>
                                <div class="mt-1.5 p-3 bg-slate-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700">
                                    <p class="text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                                        <CreditCard :size="13" class="text-primary" />
                                        {{ reimbursement.employee?.bank_name || 'Bank Belum Terdaftar' }}
                                    </p>
                                    <p class="text-sm font-mono font-bold text-slate-900 dark:text-slate-100 mt-1">
                                        {{ reimbursement.employee?.bank_account_number || '-' }}
                                    </p>
                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        a.n. {{ reimbursement.employee?.bank_account_holder || reimbursement.employee?.full_name }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </CardWrapper>

                    <!-- Card 2: Alur Persetujuan (Approval Stepper) -->
                    <CardWrapper class="p-6">
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-4 pb-3 border-b border-gray-150 dark:border-gray-800 flex items-center gap-2">
                            <Clock :size="18" class="text-amber-600" />
                            Alur Persetujuan (Approval)
                        </h3>

                        <div v-if="reimbursement.approvals?.length > 0" class="space-y-4">
                            <div 
                                v-for="appr in reimbursement.approvals" 
                                :key="appr.approval_id"
                                class="p-3.5 rounded-md border text-xs space-y-1.5 transition"
                                :class="[
                                    appr.status === 'approved' ? 'bg-emerald-50/50 dark:bg-emerald-950/20 border-emerald-200 dark:border-emerald-800/40' :
                                    (appr.status === 'rejected' ? 'bg-red-50/50 dark:bg-red-950/20 border-red-200 dark:border-red-800/40' :
                                    'bg-amber-50/50 dark:bg-amber-950/20 border-amber-200 dark:border-amber-800/40')
                                ]"
                            >
                                <div class="flex items-center justify-between">
                                    <span class="font-bold text-slate-800 dark:text-slate-200">
                                        Level {{ appr.level }}: {{ appr.status === 'approved' ? 'Disetujui' : (appr.status === 'rejected' ? 'Ditolak' : 'Menunggu') }}
                                    </span>
                                    <span 
                                        class="px-2 py-0.5 rounded-full text-[10px] font-semibold uppercase"
                                        :class="[
                                            appr.status === 'approved' ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200' :
                                            (appr.status === 'rejected' ? 'bg-red-100 text-red-800 dark:bg-red-900 dark:text-red-200' :
                                            'bg-amber-100 text-amber-800 dark:bg-amber-900 dark:text-amber-200')
                                        ]"
                                    >
                                        {{ appr.status }}
                                    </span>
                                </div>

                                <p class="text-slate-600 dark:text-slate-400">
                                    Penyetuju: <span class="font-semibold text-slate-800 dark:text-slate-200">{{ appr.approver?.first_name }} {{ appr.approver?.last_name || '' }}</span>
                                </p>

                                <p v-if="appr.action_at" class="text-[11px] text-slate-500">
                                    Waktu: {{ formatDateTime(appr.action_at) }}
                                </p>

                                <p v-if="appr.notes" class="p-2 bg-white dark:bg-gray-800 rounded border border-gray-200 dark:border-gray-700 italic text-slate-600 dark:text-slate-300">
                                    "{{ appr.notes }}"
                                </p>
                            </div>
                        </div>

                        <div v-else class="text-center py-6 text-slate-400 text-xs italic">
                            Alur persetujuan akan dibentuk saat dokumen diajukan (Submit).
                        </div>
                    </CardWrapper>
                </div>
            </div>
        </div>

        <!-- ======================================================== -->
        <!-- SEMANTIC CONFIRMATION MODALS (Rule 7: Semantic 3-Tier Dialogs) -->
        <!-- ======================================================== -->

        <!-- Modal 1: Ajukan Klaim (Submit - Primary / Info Tier) -->
        <BottomSheet 
            v-model:visible="showSubmitModal" 
            title="Ajukan Klaim Reimbursement"
            maxWidth="28rem"
        >
            <div class="p-4 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-blue-100 dark:bg-blue-950/50 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 mt-0.5">
                        <Send :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                            Ajukan Klaim untuk Persetujuan?
                        </h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            Dokumen akan diterbitkan nomor urut resmi dan diteruskan ke atasan untuk verifikasi.
                        </p>
                    </div>
                </div>

                <div class="p-3 bg-gray-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700 text-xs space-y-1">
                    <div class="flex justify-between">
                        <span class="text-gray-500">No. Dokumen:</span>
                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ reimbursement.reimbursement_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Nominal Klaim:</span>
                        <span class="font-mono font-bold text-primary">{{ formatCurrency(reimbursement.amount) }}</span>
                    </div>
                    <div class="flex justify-between" v-if="reimbursement.employee">
                        <span class="text-gray-500">Pemohon:</span>
                        <span class="font-medium text-gray-700 dark:text-gray-300">{{ reimbursement.employee?.full_name }}</span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showSubmitModal = false" :disabled="isProcessing" />
                    <PrimaryButton 
                        label="Ya, Ajukan Sekarang" 
                        :icon="Send" 
                        @click="executeSubmit" 
                        :isLoading="isProcessing" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- Modal 2: Tarik Pengajuan (Revert to Draft - Amber Warning Tier) -->
        <BottomSheet 
            v-model:visible="showRevertModal" 
            title="Tarik Pengajuan Reimbursement"
            maxWidth="28rem"
        >
            <div class="p-4 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 mt-0.5">
                        <RotateCcw :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                            Tarik Pengajuan Kembali ke Draf?
                        </h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            Dokumen akan ditarik dari antrean verifikasi untuk dapat diperbaiki ulang.
                        </p>
                    </div>
                </div>

                <div class="p-3 bg-gray-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700 text-xs space-y-1">
                    <div class="flex justify-between">
                        <span class="text-gray-500">No. Dokumen:</span>
                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ reimbursement.reimbursement_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Nominal:</span>
                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ formatCurrency(reimbursement.amount) }}</span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showRevertModal = false" :disabled="isProcessing" />
                    <PrimaryButton 
                        label="Ya, Tarik ke Draf" 
                        :icon="RotateCcw" 
                        severity="warn" 
                        @click="executeRevertToDraft" 
                        :isLoading="isProcessing" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- Modal 3: Setujui Klaim (Approve - Emerald Success Tier) -->
        <BottomSheet 
            v-model:visible="showApproveModal" 
            title="Setujui Klaim Reimbursement"
            maxWidth="30rem"
        >
            <div class="p-4 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                        <CheckCircle2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Konfirmasi Persetujuan Klaim</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            Setujui pengajuan reimbursement dan lanjutkan ke tahap berikutnya.
                        </p>
                    </div>
                </div>

                <div class="p-3 bg-gray-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700 text-xs space-y-1">
                    <div class="flex justify-between">
                        <span class="text-gray-500">No. Dokumen:</span>
                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ reimbursement.reimbursement_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Nominal Disetujui:</span>
                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ formatCurrency(reimbursement.amount) }}</span>
                    </div>
                    <div class="flex justify-between" v-if="reimbursement.employee">
                        <span class="text-gray-500">Pegawai:</span>
                        <span class="font-medium text-gray-700 dark:text-gray-300">{{ reimbursement.employee?.full_name }}</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                        Catatan Persetujuan (Opsional)
                    </label>
                    <textarea 
                        v-model="approveNotes" 
                        rows="3" 
                        class="w-full text-xs rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 focus:border-primary focus:ring-primary shadow-2xs"
                        placeholder="Tambahkan catatan persetujuan jika diperlukan..."
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showApproveModal = false" :disabled="isProcessing" />
                    <PrimaryButton 
                        label="Konfirmasi Setuju" 
                        :icon="CheckCircle2" 
                        severity="success" 
                        @click="executeApprove" 
                        :isLoading="isProcessing" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- Modal 4: Tolak Klaim (Reject - Red Danger Tier) -->
        <BottomSheet 
            v-model:visible="showRejectModal" 
            title="Tolak Klaim Reimbursement"
            maxWidth="30rem"
        >
            <div class="p-4 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-950/50 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0 mt-0.5">
                        <XCircle :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Tolak Pengajuan Klaim</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            Alasan penolakan akan dicatat dan dikirimkan ke pegawai pemohon.
                        </p>
                    </div>
                </div>

                <div class="p-3 bg-gray-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700 text-xs space-y-1">
                    <div class="flex justify-between">
                        <span class="text-gray-500">No. Dokumen:</span>
                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ reimbursement.reimbursement_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Nominal:</span>
                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ formatCurrency(reimbursement.amount) }}</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                        Alasan Penolakan <span class="text-red-500">*</span>
                    </label>
                    <textarea 
                        v-model="rejectReason" 
                        rows="3" 
                        required
                        class="w-full text-xs rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 focus:border-red-500 focus:ring-red-500 shadow-2xs"
                        placeholder="Tuliskan alasan penolakan secara spesifik (misal: bukti nota tidak jelas, biaya melebihi plafon)..."
                    ></textarea>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showRejectModal = false" :disabled="isProcessing" />
                    <PrimaryButton 
                        label="Konfirmasi Tolak" 
                        :icon="XCircle" 
                        severity="danger" 
                        @click="executeReject" 
                        :isLoading="isProcessing" 
                        :disabled="!rejectReason.trim()" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- Modal 5: Pembayaran / Cairkan Kas (Pay - Emerald Success Tier) -->
        <BottomSheet 
            v-model:visible="showPayModal" 
            title="Pencairan / Pembayaran Reimbursement"
            maxWidth="32rem"
        >
            <div class="p-4 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">
                        <HandCoins :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Pencairan Dana Klaim</h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            Pilih rekening kas/bank pengeluaran operasional perusahaan.
                        </p>
                    </div>
                </div>

                <div class="p-3 bg-gray-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700 text-xs space-y-1.5">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Pegawai Penerima:</span>
                        <span class="font-bold text-gray-900 dark:text-white">{{ reimbursement.employee?.full_name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Rekening Tujuan:</span>
                        <span class="font-mono text-gray-800 dark:text-gray-200">
                            {{ reimbursement.employee?.bank_name || '-' }} ({{ reimbursement.employee?.bank_account_number || '-' }})
                        </span>
                    </div>
                    <div class="flex justify-between pt-1 border-t border-gray-200 dark:border-gray-700">
                        <span class="font-bold text-gray-700 dark:text-gray-300">Nominal Dicairkan:</span>
                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400 text-sm">
                            {{ formatCurrency(reimbursement.amount) }}
                        </span>
                    </div>
                </div>

                <div>
                    <SelectInput 
                        v-model="selectedBank"
                        label="Pilih Rekening Kas / Bank Pengeluar"
                        :options="bankOptions"
                        placeholder="Pilih Rekening Kas / Bank Perusahaan..."
                        :required="true"
                        :errorMessage="bankError"
                    />
                    <p class="text-[11px] text-gray-400 mt-1 flex items-center gap-1">
                        <AlertCircle :size="12" class="shrink-0" />
                        <span>Jurnal kas keluar akan otomatis dibukukan di Buku Besar (General Ledger).</span>
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showPayModal = false" :disabled="isProcessing" />
                    <PrimaryButton 
                        label="Cairkan Pembayaran" 
                        :icon="HandCoins" 
                        severity="success" 
                        @click="executePay" 
                        :isLoading="isProcessing" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- Modal 6: Batalkan Dokumen (Void - Red Danger Tier) -->
        <BottomSheet 
            v-model:visible="showVoidModal" 
            title="Batalkan (Void) Reimbursement"
            maxWidth="30rem"
        >
            <div class="p-4 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-950/50 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0 mt-0.5">
                        <XCircle :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                            Batalkan Dokumen Reimbursement?
                        </h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            Dokumen akan dibatalkan permanen dan dicatat pada log pembatalan resmi.
                        </p>
                    </div>
                </div>

                <div class="p-3 bg-gray-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700 text-xs space-y-1">
                    <div class="flex justify-between">
                        <span class="text-gray-500">No. Dokumen:</span>
                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ reimbursement.reimbursement_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Nominal:</span>
                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ formatCurrency(reimbursement.amount) }}</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                        Alasan Pembatalan (Void) <span class="text-red-500">*</span>
                    </label>
                    <textarea 
                        v-model="voidReason" 
                        rows="2" 
                        required
                        class="w-full text-xs rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 focus:border-red-500 focus:ring-red-500 shadow-2xs"
                        placeholder="Tuliskan alasan pembatalan dokumen secara spesifik..."
                    ></textarea>
                </div>

                <div class="bg-red-50/60 dark:bg-red-950/20 border border-red-200 dark:border-red-800/40 p-3 rounded-md text-xs text-red-800 dark:text-red-300">
                    <p class="flex items-start gap-2">
                        <AlertCircle :size="16" class="shrink-0 mt-0.5 text-red-600" />
                        <span>Perhatian: Seluruh jurnal Buku Besar terkait (akrual dan pengeluaran kas) akan secara otomatis dibuatkan jurnal pembalik (reversal).</span>
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Kembali" @click="showVoidModal = false" :disabled="isProcessing" />
                    <PrimaryButton 
                        label="Ya, Batalkan (Void)" 
                        :icon="XCircle" 
                        severity="danger" 
                        @click="executeVoid" 
                        :isLoading="isProcessing" 
                        :disabled="!voidReason.trim()" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- Modal 7: Hapus Draf (Delete - Red Danger Tier) -->
        <BottomSheet 
            v-model:visible="showDeleteModal" 
            title="Hapus Dokumen Draf"
            maxWidth="28rem"
        >
            <div class="p-4 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-950/50 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0 mt-0.5">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                            Hapus Dokumen Draf?
                        </h4>
                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                            Tindakan ini permanen dan berkas draf tidak dapat dipulihkan kembali.
                        </p>
                    </div>
                </div>

                <div class="p-3 bg-gray-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700 text-xs space-y-1">
                    <div class="flex justify-between">
                        <span class="text-gray-500">No. Draf:</span>
                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ reimbursement.reimbursement_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Nominal:</span>
                        <span class="font-mono font-bold text-gray-900 dark:text-white">{{ formatCurrency(reimbursement.amount) }}</span>
                    </div>
                    <div class="flex justify-between" v-if="reimbursement.employee">
                        <span class="text-gray-500">Pegawai:</span>
                        <span class="font-medium text-gray-700 dark:text-gray-300">{{ reimbursement.employee?.full_name }}</span>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" :disabled="isProcessing" />
                    <PrimaryButton 
                        label="Ya, Hapus" 
                        :icon="Trash2" 
                        severity="danger" 
                        @click="executeDelete" 
                        :isLoading="isProcessing" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
