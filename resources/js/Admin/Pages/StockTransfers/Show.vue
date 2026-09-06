<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import ActivityTimeline from '@/Components/UI/ActivityTimeline.vue';
import TransferStatusTracker from '@/Components/UI/TransferStatusTracker.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import { 
    ArrowRightLeft, 
    Package, 
    Truck, 
    CheckCircle2, 
    XCircle, 
    Stamp, 
    MapPin, 
    User, 
    CheckSquare, 
    FileEdit, 
    AlertTriangle, 
    Trash2, 
    Plus, 
    History, 
    Edit, 
    AlertCircle, 
    RefreshCcw,
    Send,
    ShieldCheck,
    Clock,
    Check
} from 'lucide-vue-next';

const props = defineProps({ transfer: Object });

const { hasPermission } = usePermissions();

const currentTab = ref('details');
const tabOptions = [
    { label: 'Nota Mutasi', value: 'details', icon: FileEdit },
    { label: 'Riwayat Log', value: 'history', icon: History }
];

const isDraft = computed(() => props.transfer.status === 'draft');
const isPendingApproval = computed(() => props.transfer.status === 'pending_approval');
const isApproved = computed(() => props.transfer.status === 'approved');
const isInTransit = computed(() => props.transfer.status === 'in_transit');
const isCompleted = computed(() => props.transfer.status === 'completed');
const isCancelled = computed(() => props.transfer.status === 'cancelled');
const isPartiallyReceived = computed(() => props.transfer.status === 'partially_received');
const isRejected = computed(() => props.transfer.status === 'rejected');
const needsReturnProcessing = computed(() => (isPartiallyReceived.value || isRejected.value) && !props.transfer.returns_processed);
const canCreateReplacement = computed(() => (isPartiallyReceived.value || isRejected.value) && props.transfer.returns_processed);

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => dateString ? new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' }) : '-';

const timelineEvents = computed(() => {
    if (!props.transfer.activities) return [];
    
    return props.transfer.activities.map(activity => {
        let title = activity.description;
        let description = `Oleh: ${activity.user?.full_name || 'Sistem'}`;
        let icon = FileEdit;
        let color = 'bg-gray-500';
        
        if (activity.action === 'created') {
            title = 'Draft Mutasi Dibuat';
            icon = Plus;
            color = 'bg-emerald-500';
        } else if (activity.action === 'deleted') {
            title = 'Dokumen Dihapus';
            icon = Trash2;
            color = 'bg-red-500';
        } else if (activity.action === 'submitted') {
            title = 'Diajukan untuk Persetujuan (Menunggu ACC)';
            icon = Clock;
            color = 'bg-amber-500';
        } else if (activity.action === 'approved') {
            title = 'Mutasi Disetujui (ACC)';
            icon = ShieldCheck;
            color = 'bg-indigo-600';
        } else if (activity.action === 'rejected') {
            title = 'Pengajuan Mutasi Ditolak';
            icon = XCircle;
            color = 'bg-rose-600';
        } else if (activity.action === 'reverted') {
            title = 'Pengajuan Ditarik Kembali ke Draf';
            icon = RefreshCcw;
            color = 'bg-slate-500';
        } else if (activity.action === 'sent') {
            title = 'Barang Diposting & Dikirim (In Transit)';
            icon = Truck;
            color = 'bg-blue-600';
        } else if (activity.action === 'received') {
            title = 'Penerimaan Barang Diproses';
            icon = CheckCircle2;
            color = 'bg-emerald-600';
        }

        if (activity.properties) {
            const propsObj = activity.properties;
            const status = propsObj.status || propsObj.new?.status;
            const rejectNotes = propsObj.reject_notes || propsObj.new?.reject_notes;

            const approvalNotes = propsObj.approval_notes || propsObj.new?.approval_notes;

            if (status) {
                 if (status === 'pending_approval') {
                     title = 'Diajukan untuk Persetujuan (Menunggu ACC)';
                     icon = Clock;
                     color = 'bg-amber-500';
                 } else if (status === 'approved') {
                     title = 'Mutasi Disetujui (ACC)';
                     icon = ShieldCheck;
                     color = 'bg-indigo-600';
                 } else if (status === 'in_transit') {
                     title = 'Barang Diposting & Dikirim (In Transit)';
                     icon = Truck;
                     color = 'bg-blue-600';
                 } else if (status === 'completed') {
                     title = 'Barang Diterima Penuh (Completed)';
                     icon = CheckCircle2;
                     color = 'bg-emerald-600';
                 } else if (status === 'cancelled') {
                     title = 'Dokumen Dibatalkan (Void)';
                     icon = XCircle;
                     color = 'bg-rose-600';
                 } else if (status === 'partially_received') {
                     title = 'Diterima Sebagian (Partially Received)';
                     icon = AlertCircle;
                     color = 'bg-amber-500';
                 } else if (status === 'rejected') {
                     title = 'Ditolak Penuh (Rejected)';
                     icon = XCircle;
                     color = 'bg-red-600';
                 } else if (status === 'draft') {
                     if (rejectNotes) {
                         title = 'Pengajuan Mutasi Ditolak';
                         icon = XCircle;
                         color = 'bg-rose-600';
                     } else {
                         title = 'Dokumen Dikembalikan ke Draf';
                         icon = FileEdit;
                         color = 'bg-slate-500';
                     }
                 }
            }

            if (approvalNotes && !description.includes(approvalNotes)) {
                description += ` • Catatan Persetujuan: "${approvalNotes}"`;
            }

            if (rejectNotes && !description.includes(rejectNotes)) {
                description += ` • Alasan Penolakan: "${rejectNotes}"`;
            }

            if (propsObj.returns_processed === true || propsObj.returns_processed === 1 || propsObj.new?.returns_processed === true || propsObj.new?.returns_processed === 1) {
                 title = 'Retur Barang Diproses (Selesai)';
                 icon = RefreshCcw;
                 color = 'bg-teal-500';
            }
        }

        const dateFormatted = new Date(activity.created_at).toLocaleString('id-ID', { 
            day: '2-digit', month: 'short', year: 'numeric', 
            hour: '2-digit', minute: '2-digit' 
        });

        return {
            title: title,
            date: dateFormatted,
            description: description,
            icon: icon,
            color: color
        };
    });
});

// LOGIKA PENGAJUAN (SUBMIT)
const showSubmitModal = ref(false);
const executeSubmit = () => {
    router.post(route('admin.stock-transfers.submit', props.transfer.transfer_id), {}, {
        onSuccess: () => { showSubmitModal.value = false; }
    });
};

// LOGIKA PERSETUJUAN (APPROVE / ACC)
const showApproveModal = ref(false);
const approveForm = useForm({
    approval_notes: ''
});
const executeApprove = () => {
    approveForm.post(route('admin.stock-transfers.approve', props.transfer.transfer_id), {
        onSuccess: () => { 
            showApproveModal.value = false;
            approveForm.reset();
        }
    });
};

// LOGIKA PENOLAKAN (REJECT)
const showRejectModal = ref(false);
const rejectForm = useForm({ reject_notes: '' });
const executeReject = () => {
    rejectForm.post(route('admin.stock-transfers.reject', props.transfer.transfer_id), {
        onSuccess: () => { 
            showRejectModal.value = false;
            rejectForm.reset();
        }
    });
};

// LOGIKA TARIK PENGAJUAN (REVERT DRAFT)
const showRevertModal = ref(false);
const executeRevert = () => {
    router.post(route('admin.stock-transfers.revertDraft', props.transfer.transfer_id), {}, {
        onSuccess: () => { showRevertModal.value = false; }
    });
};

// LOGIKA PENGIRIMAN (SEND / POSTING)
const showSendModal = ref(false);
const executeSend = () => {
    router.post(route('admin.stock-transfers.send', props.transfer.transfer_id), {}, {
        onSuccess: () => { showSendModal.value = false; }
    });
};

// LOGIKA PENERIMAAN (RECEIVE)
const showReceiveModal = ref(false);
const receiveForm = useForm({
    reject_notes: '',
    items: []
});

const openReceiveModal = () => {
    receiveForm.items = props.transfer.items.map(item => ({
        item_id: item.item_id,
        product_name: item.product?.product_name,
        quantity: item.quantity,
        received_quantity: item.quantity,
        rejected_quantity: 0,
        reject_reason: ''
    }));
    receiveForm.reject_notes = '';
    showReceiveModal.value = true;
};

const updateQty = (index, field) => {
    const item = receiveForm.items[index];
    if (field === 'received') {
        item.rejected_quantity = item.quantity - item.received_quantity;
    } else {
        item.received_quantity = item.quantity - item.rejected_quantity;
    }
};

const submitReceive = () => {
    receiveForm.post(route('admin.stock-transfers.receive', props.transfer.transfer_id), {
        onSuccess: () => { showReceiveModal.value = false; }
    });
};

// LOGIKA PROSES RETUR KE GUDANG ASAL
const showReturnModal = ref(false);
const executeReturn = () => {
    router.post(route('admin.stock-transfers.processReturn', props.transfer.transfer_id), {}, {
        onSuccess: () => { showReturnModal.value = false; }
    });
};

// LOGIKA MUTASI PENGGANTI (REPLACEMENT)
const showReplacementModal = ref(false);
const executeReplacement = () => {
    router.post(route('admin.stock-transfers.createReplacement', props.transfer.transfer_id), {}, {
        onSuccess: () => { showReplacementModal.value = false; }
    });
};

// LOGIKA BUAT MUTASI BALIK (CREATE RETURN TRANSFER)
const showCreateReturnModal = ref(false);
const executeCreateReturn = () => {
    router.post(route('admin.stock-transfers.createReturn', props.transfer.transfer_id), {}, {
        onSuccess: () => { showCreateReturnModal.value = false; }
    });
};

// LOGIKA PEMBATALAN (CANCEL / VOID)
const showCancelModal = ref(false);
const cancelForm = useForm({ cancel_reason: '' });

const executeCancel = () => {
    cancelForm.delete(route('admin.stock-transfers.cancel', props.transfer.transfer_id), {
        onSuccess: () => { showCancelModal.value = false; }
    });
};

// LOGIKA HAPUS PERMANEN (FORCE DELETE)
const showForceDestroyModal = ref(false);
const executeForceDestroy = () => {
    router.delete(route('admin.stock-transfers.forceDelete', props.transfer.transfer_id), {
        onSuccess: () => { showForceDestroyModal.value = false; }
    });
};

// MENU OPSI (ACTION MENU - RULE 6 IN DESIGN.MD)
// Memisahkan aksi non-linear / utilitas dokumen / pembatalan agar tidak redundan dengan WorkflowActionCard
const actionMenuItems = computed(() => {
    const items = [];

    // 1. Edit Dokumen (Hanya saat status Draf)
    if (isDraft.value && (hasPermission('edit-stock-transfers') || hasPermission('create-stock-transfers'))) {
        items.push({
            label: 'Edit Draf',
            icon: Edit,
            command: () => router.get(route('admin.stock-transfers.edit', props.transfer.transfer_id))
        });
    }

    // 2. Tarik Pengajuan / Tarik Persetujuan ke Draf (Saat Pending Approval atau Disetujui sebelum dikirim)
    if ((isPendingApproval.value || isApproved.value) && (hasPermission('revert-stock-transfers') || hasPermission('create-stock-transfers') || hasPermission('approve-stock-transfers'))) {
        items.push({
            label: isApproved.value ? 'Tarik Persetujuan (ke Draf)' : 'Tarik Pengajuan',
            icon: RefreshCcw,
            command: () => { showRevertModal.value = true; }
        });
    }

    // 3. Pembatalan Dokumen / Void / Tarik Balik
    if ((isDraft.value || isPendingApproval.value || isApproved.value || isInTransit.value) && hasPermission('cancel-stock-transfers')) {
        items.push({
            label: isInTransit.value ? 'Tarik Balik (Batal)' : 'Batalkan Dokumen',
            icon: XCircle,
            class: 'text-rose-600 dark:text-rose-400',
            command: () => { showCancelModal.value = true; }
        });
    }

    // 4. Hapus Permanen (Jika dokumen sudah berstatus Batal)
    if (isCancelled.value && hasPermission('delete-stock-transfers')) {
        items.push({
            label: 'Hapus Permanen',
            icon: Trash2,
            class: 'text-rose-600 dark:text-rose-400 font-bold',
            command: () => { showForceDestroyModal.value = true; }
        });
    }

    return items;
});
</script>

<template>
    <Head :title="`Mutasi: ${transfer.transfer_number}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="`Surat Perintah Mutasi: ${transfer.transfer_number}`" 
            subtitle="Dokumen kontrol perpindahan fisik barang dan HPP antar lokasi perusahaan."
        >
            <div class="flex flex-wrap items-center gap-2">
                <ActionMenu v-if="actionMenuItems.length > 0" :items="actionMenuItems" label="Opsi" />
                <BackButton :href="route('admin.stock-transfers.index')" />
            </div>
        </PageHeader>

        <TransferStatusTracker :status="transfer.status" class="mb-6" />

        <!-- WORKFLOW ACTION CARD (RULE 6 IN DESIGN.MD - HANYA ALUR OPERASIONAL BERURUTAN) -->
        <div class="max-w-7xl mx-auto mb-6">
            <!-- 1. DRAFT -->
            <WorkflowActionCard 
                v-if="isDraft"
                :title="transfer.reject_notes ? 'Draf Mutasi (Sebelumnya Ditolak)' : 'Draf Dokumen Mutasi Stok'"
                :description="transfer.reject_notes 
                    ? `Pengajuan mutasi ini sebelumnya ditolak dengan alasan: &quot;${transfer.reject_notes}&quot;. Silakan periksa kembali rute atau muatan komoditas, lalu ajukan ulang persetujuan.` 
                    : 'Dokumen mutasi masih berstatus Draf. Ajukan persetujuan untuk menerbitkan nomor mutasi resmi dan meminta persetujuan (ACC) dari Manager / Approver.'"
                :variant="transfer.reject_notes ? 'rose' : 'slate'"
                :icon="transfer.reject_notes ? AlertCircle : FileEdit"
            >
                <template #actions>
                    <PrimaryButton 
                        v-if="$can('submit-stock-transfers') || $can('create-stock-transfers') || $can('edit-stock-transfers')"
                        @click="showSubmitModal = true" 
                        :icon="Send" 
                        label="Ajukan Persetujuan" 
                        class="!bg-indigo-600 !border-indigo-600 hover:!bg-indigo-700 shadow-sm w-full sm:w-auto justify-center" 
                    />
                </template>
            </WorkflowActionCard>

            <!-- 2. PENDING APPROVAL -->
            <WorkflowActionCard 
                v-else-if="isPendingApproval"
                title="Menunggu Persetujuan (ACC)"
                description="Dokumen mutasi telah diajukan dan sedang menunggu verifikasi serta persetujuan dari pihak berwenang sebelum barang dapat diposting dan dikirim."
                variant="amber"
                :icon="Clock"
            >
                <template #actions>
                    <SecondaryButton 
                        v-if="$can('reject-stock-transfers') || $can('approve-stock-transfers')"
                        @click="showRejectModal = true" 
                        :icon="XCircle" 
                        label="Tolak" 
                        class="!text-amber-700 !border-amber-300 hover:!bg-amber-50 dark:!text-amber-400 dark:!border-amber-800 dark:hover:!bg-amber-950/30 w-full sm:w-auto justify-center"
                    />
                    <PrimaryButton 
                        v-if="$can('approve-stock-transfers')"
                        @click="showApproveModal = true" 
                        :icon="ShieldCheck" 
                        label="Setujui (ACC)" 
                        class="!bg-emerald-600 !border-emerald-600 hover:!bg-emerald-700 shadow-sm w-full sm:w-auto justify-center" 
                    />
                </template>
            </WorkflowActionCard>

            <!-- 3. APPROVED -->
            <WorkflowActionCard 
                v-else-if="isApproved"
                title="Dokumen Mutasi Telah Disetujui (ACC)"
                :description="transfer.approval_notes 
                    ? `Mutasi telah di-ACC oleh ${transfer.approver?.full_name || 'Manajer'}. Catatan: &quot;${transfer.approval_notes}&quot;. Segera posting & kirim barang untuk memulai perjalanan mutasi.`
                    : `Mutasi telah di-ACC oleh ${transfer.approver?.full_name || 'Manajer'}. Stok barang masih berada di gudang asal. Segera posting & kirim barang untuk memotong stok pengirim dan memulai perjalanan mutasi.`"
                variant="indigo"
                :icon="ShieldCheck"
            >
                <template #actions>
                    <PrimaryButton 
                        v-if="$can('process-stock-transfers')"
                        @click="showSendModal = true" 
                        :icon="Truck" 
                        label="Posting & Kirim" 
                        class="!bg-sky-600 !border-sky-600 hover:!bg-sky-700 shadow-sm w-full sm:w-auto justify-center" 
                    />
                </template>
            </WorkflowActionCard>

            <!-- 4. IN TRANSIT -->
            <WorkflowActionCard 
                v-else-if="isInTransit"
                title="Barang Dalam Perjalanan (In Transit)"
                description="Stok di gudang asal telah dikurangi. Menunggu konfirmasi penerimaan dan verifikasi kuantitas fisik dari gudang tujuan."
                variant="sky"
                :icon="Truck"
            >
                <template #actions>
                    <PrimaryButton 
                        v-if="$can('process-stock-transfers')"
                        @click="openReceiveModal" 
                        :icon="CheckCircle2" 
                        label="Proses Penerimaan Barang" 
                        class="!bg-emerald-600 !border-emerald-600 hover:!bg-emerald-700 shadow-sm w-full sm:w-auto justify-center" 
                    />
                </template>
            </WorkflowActionCard>

            <!-- 5. COMPLETED -->
            <WorkflowActionCard 
                v-else-if="isCompleted"
                title="Mutasi Stok Selesai (Diterima Penuh)"
                description="Seluruh komoditas barang telah berhasil diterima di gudang tujuan dan stok fisik gudang tujuan telah diperbarui."
                variant="emerald"
                :icon="CheckCircle2"
            >
                <template #actions>
                    <SecondaryButton 
                        v-if="$can('create-stock-transfers')"
                        @click="showCreateReturnModal = true" 
                        :icon="RefreshCcw" 
                        label="Buat Mutasi Balik" 
                        class="w-full sm:w-auto justify-center"
                    />
                </template>
            </WorkflowActionCard>

            <!-- 6. RETURN PROCESSING NEEDED -->
            <WorkflowActionCard 
                v-else-if="needsReturnProcessing"
                title="Terdapat Barang Retur (Ditolak / Sebagian)"
                description="Gudang penerima menolak sebagian atau seluruh unit barang. Gudang pengirim harus memproses retur agar stok fisik dan HPP dikembalikan."
                variant="amber"
                :icon="RefreshCcw"
            >
                <template #actions>
                    <PrimaryButton 
                        v-if="$can('process-stock-transfers')"
                        @click="showReturnModal = true" 
                        :icon="RefreshCcw" 
                        label="Proses Retur Ke Gudang Asal" 
                        class="!bg-amber-600 !border-amber-600 hover:!bg-amber-700 shadow-sm w-full sm:w-auto justify-center" 
                    />
                </template>
            </WorkflowActionCard>

            <!-- 7. REPLACEMENT CAN BE CREATED -->
            <WorkflowActionCard 
                v-else-if="canCreateReplacement"
                title="Retur Selesai Diproses"
                description="Stok barang retur telah kembali ke gudang asal. Anda dapat membuatkan dokumen mutasi pengganti untuk unit yang sebelumnya ditolak."
                variant="emerald"
                :icon="Plus"
            >
                <template #actions>
                    <PrimaryButton 
                        v-if="$can('create-stock-transfers')"
                        @click="showReplacementModal = true" 
                        :icon="Plus" 
                        label="Buat Mutasi Pengganti" 
                        class="!bg-emerald-600 !border-emerald-600 hover:!bg-emerald-700 shadow-sm w-full sm:w-auto justify-center" 
                    />
                </template>
            </WorkflowActionCard>

            <!-- 8. CANCELLED -->
            <WorkflowActionCard 
                v-else-if="isCancelled"
                title="Dokumen Dibatalkan (Void)"
                :description="`Dokumen mutasi ini telah dibatalkan. Alasan: ${transfer.cancellation_log?.cancel_reason || '-'}`"
                variant="rose"
                :icon="XCircle"
            />
        </div>

        <!-- TAB SWITCHER -->
        <div class="max-w-7xl mx-auto mb-6">
            <TabSwitcher v-model="currentTab" :options="tabOptions" />
        </div>

        <!-- DETAIL TAB CONTENT -->
        <div v-if="currentTab === 'details'" class="max-w-7xl mx-auto mb-10">
            <CardWrapper class="relative bg-white dark:bg-gray-900 border border-gray-250 dark:border-gray-700/80 rounded-lg overflow-hidden">
                <div v-if="isCompleted" class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-[0.03] dark:opacity-[0.02] pointer-events-none select-none flex flex-col items-center justify-center mix-blend-multiply dark:mix-blend-lighten">
                    <Stamp :size="200" class="text-emerald-600" />
                    <span class="text-5xl font-black text-emerald-600 tracking-widest mt-2 font-mono">DITERIMA</span>
                </div>

                <div v-if="isPartiallyReceived" class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-[0.03] dark:opacity-[0.02] pointer-events-none select-none flex flex-col items-center justify-center mix-blend-multiply dark:mix-blend-lighten">
                    <Stamp :size="200" class="text-amber-600" />
                    <span class="text-4xl font-black text-amber-600 tracking-widest mt-2 font-mono text-center">SEBAGIAN<br>DITOLAK</span>
                </div>

                <div v-if="isRejected" class="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 -rotate-12 opacity-[0.03] dark:opacity-[0.02] pointer-events-none select-none flex flex-col items-center justify-center mix-blend-multiply dark:mix-blend-lighten">
                    <Stamp :size="200" class="text-red-600" />
                    <span class="text-5xl font-black text-red-600 tracking-widest mt-2 font-mono">DITOLAK</span>
                </div>

                <div class="flex flex-col md:flex-row justify-between p-8 md:p-10 border-b border-dashed border-gray-300 dark:border-gray-700 gap-8 bg-gradient-to-b from-gray-50/50 to-transparent dark:from-gray-800/20">
                    <div>
                        <h2 class="text-3xl md:text-4xl font-black text-transparent bg-clip-text bg-gradient-to-r from-gray-900 to-gray-600 dark:from-white dark:to-gray-400 uppercase tracking-widest font-sans">Surat Mutasi Stok</h2>
                        <div class="flex items-center gap-3 mt-3">
                            <span class="px-2.5 py-1 rounded-md bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 text-[10px] font-black uppercase tracking-widest border border-indigo-100 dark:border-indigo-800">Internal Transfer</span>
                            <span v-if="isDraft" class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 text-[10px] font-black uppercase tracking-widest border border-slate-200">Draf</span>
                            <span v-if="isPendingApproval" class="px-2.5 py-1 rounded-md bg-amber-50 text-amber-700 text-[10px] font-black uppercase tracking-widest border border-amber-200">Menunggu ACC</span>
                            <span v-if="isApproved" class="px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 text-[10px] font-black uppercase tracking-widest border border-indigo-200">Disetujui (ACC)</span>
                            <span v-if="isInTransit" class="px-2.5 py-1 rounded-md bg-sky-50 text-sky-700 text-[10px] font-black uppercase tracking-widest border border-sky-200">In Transit</span>
                            <span v-if="isCompleted" class="px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 text-[10px] font-black uppercase tracking-widest border border-emerald-200">Selesai</span>
                            <span v-if="isCancelled" class="px-2.5 py-1 rounded-md bg-rose-50 text-rose-700 text-[10px] font-black uppercase tracking-widest border border-rose-100">Void</span>
                            <span v-if="isPartiallyReceived" class="px-2.5 py-1 rounded-md bg-amber-50 text-amber-700 text-[10px] font-black uppercase tracking-widest border border-amber-100">Sebagian Diterima</span>
                            <span v-if="isRejected" class="px-2.5 py-1 rounded-md bg-red-50 text-red-700 text-[10px] font-black uppercase tracking-widest border border-red-100">Ditolak</span>
                        </div>
                    </div>
                    
                    <div class="bg-white dark:bg-gray-800/80 p-5 rounded-lg border border-gray-100 dark:border-gray-700 min-w-[280px]">
                        <div class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                            <span class="text-gray-400 font-bold uppercase text-[10px] tracking-widest self-center">No. Dokumen</span>
                            <span class="font-black text-indigo-600 dark:text-indigo-400 font-mono text-base text-right">{{ transfer.transfer_number }}</span>
                            
                            <span class="text-gray-400 font-bold uppercase text-[10px] tracking-widest self-center">Tgl. Berangkat</span>
                            <span class="font-bold text-gray-800 dark:text-gray-200 text-right">{{ formatDate(transfer.transfer_date) }}</span>

                            <template v-if="transfer.approved_at">
                                <span class="text-gray-400 font-bold uppercase text-[10px] tracking-widest self-center">Tgl. Disetujui</span>
                                <span class="font-bold text-indigo-600 dark:text-indigo-400 text-right">{{ formatDate(transfer.approved_at) }}</span>
                            </template>
                            
                            <span class="text-gray-400 font-bold uppercase text-[10px] tracking-widest self-center">Tgl. Diterima</span>
                            <span class="font-bold text-right" :class="transfer.received_date ? 'text-emerald-600 dark:text-emerald-400' : 'text-orange-500 italic'">{{ formatDate(transfer.received_date) }}</span>
                        </div>
                    </div>
                </div>

                <div class="p-8 md:p-10 pb-6 grid grid-cols-1 md:grid-cols-7 gap-6 md:gap-8 items-center relative">
                    <!-- PENGIRIM -->
                    <div class="md:col-span-3 p-6 bg-gradient-to-br from-gray-50 to-gray-100 dark:from-gray-800/40 dark:to-gray-800/80 rounded-lg border border-gray-200/80 dark:border-gray-700 text-center relative overflow-hidden group">
                        <div class="absolute -right-4 -top-4 text-gray-200 dark:text-gray-700/30 rotate-12 transition-transform group-hover:scale-110"><Package :size="80" /></div>
                        <div class="relative z-10">
                            <div class="w-10 h-10 mx-auto bg-white dark:bg-gray-700 rounded-full flex items-center justify-center text-gray-500 mb-3 border border-gray-100 dark:border-gray-600">
                                <MapPin :size="16" />
                            </div>
                            <p class="text-[10px] font-black text-gray-400 uppercase tracking-widest mb-1">Gudang Asal (Sender)</p>
                            <h4 class="text-lg font-black text-gray-900 dark:text-white uppercase mt-2">{{ transfer.origin_branch?.name || 'Kantor Pusat (HQ)' }}</h4>
                            <p class="text-[11px] font-medium text-gray-500 mt-2 flex items-center justify-center gap-1.5"><User :size="12" class="text-gray-400"/> {{ transfer.creator?.full_name || 'System' }}</p>
                        </div>
                    </div>
                    
                    <!-- PANAH -->
                    <div class="md:col-span-1 flex justify-center text-indigo-300 dark:text-indigo-600/50">
                        <div class="p-3 bg-white dark:bg-gray-800 rounded-full border border-gray-100 dark:border-gray-700 relative">
                            <div class="absolute inset-0 bg-indigo-400/20 rounded-full animate-ping" v-if="isInTransit"></div>
                            <ArrowRightLeft :size="24" class="relative z-10 text-indigo-600 dark:text-indigo-400" />
                        </div>
                    </div>

                    <!-- PENERIMA -->
                    <div class="md:col-span-3 p-6 bg-gradient-to-br from-indigo-50 to-blue-50 dark:from-indigo-900/10 dark:to-blue-900/10 rounded-lg border border-indigo-200/60 dark:border-indigo-800/60 text-center relative overflow-hidden group">
                        <div class="absolute -right-4 -top-4 text-indigo-100 dark:text-indigo-900/20 -rotate-12 transition-transform group-hover:scale-110"><CheckSquare :size="80" /></div>
                        <div class="relative z-10">
                            <div class="w-10 h-10 mx-auto bg-white dark:bg-gray-800 rounded-full flex items-center justify-center text-indigo-500 mb-3 border border-indigo-100 dark:border-indigo-800">
                                <CheckSquare :size="16" />
                            </div>
                            <p class="text-[10px] font-black text-indigo-400 uppercase tracking-widest mb-1">Tujuan (Receiver)</p>
                            <h4 class="text-lg font-black text-indigo-900 dark:text-indigo-400 uppercase mt-2">{{ transfer.destination_branch?.name || 'Kantor Pusat (HQ)' }}</h4>
                            <p class="text-[11px] font-medium text-gray-650/80 mt-2 flex items-center justify-center gap-1.5"><User :size="12" class="text-gray-400"/> {{ transfer.receiver?.full_name || 'Menunggu Konfirmasi...' }}</p>
                        </div>
                    </div>
                </div>

                <!-- LOG CATATAN DOKUMEN / PERSETUJUAN / PENOLAKAN SECARA TERPISAH (RULE: JANGAN DIGABUNG) -->
                <div v-if="transfer.notes || transfer.reject_notes || transfer.approval_notes || transfer.approved_at" class="px-8 md:px-10 pb-6 flex flex-col gap-3">
                    <!-- 1. CATATAN DOKUMEN / PENGIRIM (DARI PEMBUAT DRAF) -->
                    <div v-if="transfer.notes" class="p-4 rounded-lg bg-slate-50/90 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 border-dashed">
                        <p class="text-[10px] font-bold text-slate-500 uppercase tracking-widest mb-1.5 flex items-center gap-1.5">
                            <FileEdit :size="13"/> Catatan Dokumen (Pengirim)
                        </p>
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-200 leading-relaxed">{{ transfer.notes }}</p>
                    </div>

                    <!-- 2. CATATAN PERSETUJUAN (ACC) DARI APPROVER -->
                    <div v-if="transfer.approval_notes || (transfer.approved_at && (isApproved || isInTransit || isCompleted || isPartiallyReceived))" class="p-4 rounded-lg bg-emerald-50/80 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/60 border-dashed">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <p class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 uppercase tracking-widest flex items-center gap-1.5">
                                <ShieldCheck :size="13"/> Catatan Persetujuan (ACC)
                            </p>
                            <span class="text-[11px] font-medium text-emerald-700/80 dark:text-emerald-400/80">
                                Disetujui oleh: <strong class="font-bold">{{ transfer.approver?.full_name || 'Approver' }}</strong> 
                                <span v-if="transfer.approved_at">({{ formatDate(transfer.approved_at) }})</span>
                            </span>
                        </div>
                        <p class="text-sm font-semibold text-emerald-950 dark:text-emerald-200 leading-relaxed">
                            {{ transfer.approval_notes || 'Disetujui tanpa catatan khusus.' }}
                        </p>
                    </div>

                    <!-- 3. ALASAN PENOLAKAN TERAKHIR (JIKA PERNAH DITOLAK) -->
                    <div v-if="transfer.reject_notes" class="p-4 rounded-lg bg-rose-50/80 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-800/60 border-dashed">
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <p class="text-[10px] font-bold text-rose-700 dark:text-rose-400 uppercase tracking-widest flex items-center gap-1.5">
                                <AlertCircle :size="13"/> Alasan Penolakan Terakhir
                            </p>
                            <span class="text-[10px] font-bold text-rose-600/80 uppercase tracking-wider bg-rose-100 dark:bg-rose-900/40 px-2 py-0.5 rounded">
                                Draf Perlu Revisi
                            </span>
                        </div>
                        <p class="text-sm font-semibold text-rose-950 dark:text-rose-200 leading-relaxed">{{ transfer.reject_notes }}</p>
                    </div>
                </div>

                <div class="px-8 md:px-10 pb-10">
                    <h4 class="text-xs font-black text-gray-500 uppercase tracking-widest mb-4 flex items-center gap-2"><Package :size="14"/> Muatan Komoditas</h4>
                    
                    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
                        <table class="w-full text-left text-sm whitespace-nowrap">
                            <thead class="bg-gray-50 dark:bg-gray-900/50 text-[10px] font-black text-gray-500 uppercase tracking-widest border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="py-3 px-4 text-center w-12">#</th>
                                    <th class="py-3 px-4">Nama Barang & Spesifikasi</th>
                                    <th class="py-3 px-4 text-right">HPP Terekam</th>
                                    <th class="py-3 px-4 text-center w-24">Dikirim</th>
                                    <th v-if="!isDraft && !isInTransit && !isCancelled" class="py-3 px-4 text-center w-24">Diterima</th>
                                    <th v-if="!isDraft && !isInTransit && !isCancelled" class="py-3 px-4 text-center w-24">Ditolak</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, idx) in transfer.items" :key="item.item_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                    <td class="py-3.5 px-4 text-center text-gray-400 font-bold">{{ idx + 1 }}</td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-bold text-gray-900 dark:text-white">{{ item.product?.product_name }}</div>
                                        <div class="text-[10px] text-gray-500 font-mono mt-0.5">{{ item.product?.product_code || '-' }}</div>
                                        <div v-if="item.reject_reason" class="mt-1 inline-flex items-center gap-1 bg-red-50 dark:bg-red-950/20 text-red-700 dark:text-red-400 px-2 py-0.5 rounded text-[10px] font-medium border border-red-100 dark:border-red-900/30">
                                            <AlertCircle :size="10" class="shrink-0 text-red-500" />
                                            <span class="font-bold uppercase tracking-wider text-[8px]">Kendala:</span> {{ item.reject_reason }}
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-right">
                                        <span v-if="item.cost_per_unit > 0" class="font-mono text-xs font-semibold text-gray-600 dark:text-gray-400 bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded-md">{{ formatCurrency(item.cost_per_unit) }}</span>
                                        <span v-else class="text-[10px] text-orange-500 font-bold bg-orange-50 dark:bg-orange-900/20 px-2 py-1 rounded-md uppercase tracking-wider">Tertunda</span>
                                    </td>
                                    <td class="py-3.5 px-4 text-center">
                                        <div class="inline-flex items-center gap-1.5 bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 px-2 py-0.5 rounded border border-gray-200 dark:border-gray-700">
                                            <span class="font-bold text-xs">{{ item.quantity }}</span>
                                        </div>
                                    </td>
                                    <td v-if="!isDraft && !isInTransit && !isCancelled" class="py-3.5 px-4 text-center">
                                        <div class="inline-flex items-center gap-1.5 bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 px-2 py-0.5 rounded border border-emerald-200 dark:border-emerald-800" v-if="item.received_quantity !== null">
                                            <span class="font-bold text-xs">{{ item.received_quantity }}</span>
                                        </div>
                                        <span v-else class="text-gray-400">-</span>
                                    </td>
                                    <td v-if="!isDraft && !isInTransit && !isCancelled" class="py-3.5 px-4 text-center">
                                        <div class="inline-flex items-center gap-1.5 bg-red-50 dark:bg-red-900/30 text-red-700 dark:text-red-400 px-2 py-0.5 rounded border border-red-200 dark:border-red-800" v-if="item.rejected_quantity > 0">
                                            <span class="font-bold text-xs">{{ item.rejected_quantity }}</span>
                                        </div>
                                        <span v-else class="text-gray-400">-</span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </CardWrapper>
        </div>

        <!-- HISTORY TAB CONTENT -->
        <div v-if="currentTab === 'history'" class="max-w-7xl mx-auto mb-10">
            <CardWrapper class="p-5 sm:p-6 bg-white dark:bg-gray-900 border border-gray-250 dark:border-gray-700/80 rounded-lg shadow-xs">
                <div class="flex items-center justify-between gap-3 mb-4 pb-3 border-b border-gray-100 dark:border-gray-800">
                    <div class="flex items-center gap-2.5">
                        <div class="p-2 bg-indigo-50 dark:bg-indigo-900/30 rounded-lg text-indigo-600 dark:text-indigo-400">
                            <History :size="18" />
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-gray-900 dark:text-white">Riwayat & Log Prosesi Dokumen</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">Jejak rekam aktivitas pengguna (Audit Trail) terhadap dokumen mutasi ini.</p>
                        </div>
                    </div>
                    <span class="text-[10px] font-bold uppercase tracking-wider bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-400 px-2.5 py-1 rounded-full border border-indigo-100 dark:border-indigo-800 shrink-0">
                        {{ timelineEvents.length }} Aktivitas
                    </span>
                </div>

                <!-- SCROLLABLE LOG CONTAINER (COMPACT & SCROLLABLE UNTUK MENGHEMAT RUANG) -->
                <div 
                    class="max-h-[380px] overflow-y-auto pr-2 scrollbar-thin scrollbar-thumb-gray-200 dark:scrollbar-thumb-gray-800 hover:scrollbar-thumb-gray-300 dark:hover:scrollbar-thumb-gray-700 [scrollbar-width:thin]"
                >
                    <ActivityTimeline :events="timelineEvents" :compact="true" />
                </div>
            </CardWrapper>
        </div>

        <!-- SUBMIT CONFIRMATION BOTTOM SHEET -->
        <BottomSheet 
            :show="showSubmitModal" 
            header="Ajukan Persetujuan Dokumen Mutasi" 
            maxWidth="30rem" 
            @close="showSubmitModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-indigo-600 dark:text-indigo-400">
                    <div class="w-10 h-10 rounded-full bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center shrink-0">
                        <Send :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Ajukan Dokumen Mutasi?</h4>
                        <p class="text-xs text-gray-500">Nomor resmi mutasi akan diterbitkan & dikunci</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Sesuai SOP Penomoran Dokumen, nomor urut resmi mutasi stok akan digenerate dan dikunci di sistem. Dokumen akan diteruskan ke pihak berwenang (Manager / Approver) untuk di-ACC.
                </p>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showSubmitModal = false" />
                    <PrimaryButton 
                        label="Ya, Ajukan Sekarang" 
                        class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600" 
                        :icon="Send"
                        @click="executeSubmit" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- APPROVE CONFIRMATION BOTTOM SHEET -->
        <BottomSheet 
            :show="showApproveModal" 
            header="Persetujuan Mutasi Stok (ACC)" 
            maxWidth="30rem" 
            @close="showApproveModal = false"
        >
            <form @submit.prevent="executeApprove" class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-emerald-600 dark:text-emerald-400">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center shrink-0">
                        <ShieldCheck :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Setujui (ACC) Mutasi Ini?</h4>
                        <p class="text-xs text-gray-500">Memberikan otorisasi pengeluaran barang</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Dengan menyetujui mutasi ini, staf gudang asal dapat segera memposting pengeluaran barang dan memproses pengiriman ke gudang tujuan.
                </p>

                <TextareaInput 
                    v-model="approveForm.approval_notes" 
                    label="Catatan Persetujuan (Opsional)" 
                    placeholder="Contoh: Disetujui untuk pemenuhan permintaan stok cabang akhir pekan..." 
                    :rows="2" 
                />

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showApproveModal = false" type="button" />
                    <PrimaryButton 
                        type="submit"
                        label="Ya, Setujui (ACC)" 
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600" 
                        :icon="ShieldCheck"
                        :isLoading="approveForm.processing"
                    />
                </div>
            </form>
        </BottomSheet>

        <!-- REJECT MODAL BOTTOM SHEET -->
        <BottomSheet 
            :show="showRejectModal" 
            header="Tolak Pengajuan Mutasi Stok" 
            maxWidth="30rem" 
            @close="showRejectModal = false"
        >
            <form @submit.prevent="executeReject" class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-amber-600 dark:text-amber-400">
                    <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center shrink-0">
                        <XCircle :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Tolak Pengajuan Mutasi?</h4>
                        <p class="text-xs text-gray-500">Dokumen akan dikembalikan ke status Draf</p>
                    </div>
                </div>

                <TextareaInput 
                    v-model="rejectForm.reject_notes" 
                    label="Alasan Penolakan *" 
                    required 
                    placeholder="Contoh: Stok sedang dialokasikan untuk pesanan lain / gudang asal belum siap..." 
                    :rows="3" 
                />

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Tutup" @click="showRejectModal = false" type="button" />
                    <PrimaryButton 
                        type="submit" 
                        label="Konfirmasi Tolak" 
                        :icon="XCircle" 
                        severity="danger" 
                        :isLoading="rejectForm.processing" 
                    />
                </div>
            </form>
        </BottomSheet>

        <!-- REVERT TO DRAFT MODAL BOTTOM SHEET -->
        <BottomSheet 
            :show="showRevertModal" 
            :header="isApproved ? 'Tarik Persetujuan Mutasi (ke Draf)' : 'Tarik Pengajuan Mutasi'" 
            maxWidth="30rem" 
            @close="showRevertModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-slate-600 dark:text-slate-400">
                    <div class="w-10 h-10 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center shrink-0">
                        <RefreshCcw :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                            {{ isApproved ? 'Tarik Persetujuan ke Draf?' : 'Tarik Pengajuan ke Draf?' }}
                        </h4>
                        <p class="text-xs text-gray-500">
                            {{ isApproved ? 'Membatalkan ACC dan melepas nomor resmi kembali' : 'Anda dapat mengubah kembali kuantitas atau komoditas' }}
                        </p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    <span v-if="isApproved">
                        Persetujuan (ACC) mutasi ini akan dicabut dan nomor resmi dilepas kembali ke antrean. Status dokumen dikembalikan menjadi <strong>Draf</strong> sehingga dapat diedit kembali sebelum diposting.
                    </span>
                    <span v-else>
                        Pengajuan mutasi akan ditarik dari antrean persetujuan dan status dokumen kembali menjadi <strong>Draf</strong>.
                    </span>
                </p>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showRevertModal = false" />
                    <PrimaryButton 
                        label="Ya, Tarik ke Draf" 
                        class="!bg-slate-700 hover:!bg-slate-800 !border-slate-700" 
                        :icon="RefreshCcw"
                        @click="executeRevert" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- SEND CONFIRMATION BOTTOM SHEET -->
        <BottomSheet 
            :show="showSendModal" 
            header="Konfirmasi Pengiriman Barang" 
            maxWidth="30rem" 
            @close="showSendModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-sky-600 dark:text-sky-400">
                    <div class="w-10 h-10 rounded-full bg-sky-100 dark:bg-sky-900/30 flex items-center justify-center shrink-0">
                        <Send :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Keluarkan & Kirim Barang?</h4>
                        <p class="text-xs text-gray-500">Status akan berubah menjadi Dalam Perjalanan</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Stok barang fisik di Gudang Asal (<strong>{{ transfer.origin_branch?.name || 'Kantor Pusat (HQ)' }}</strong>) akan langsung dipotong dan status dokumen mutasi berubah menjadi <strong>In Transit</strong>.
                </p>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" @click="showSendModal = false" />
                    <PrimaryButton 
                        label="Ya, Kirim Barang Sekarang" 
                        class="!bg-sky-600 hover:!bg-sky-700 !border-sky-600" 
                        @click="executeSend" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- RECEIVE MODAL BOTTOM SHEET -->
        <BottomSheet 
            :show="showReceiveModal" 
            header="Proses Penerimaan Barang" 
            maxWidth="40rem" 
            @close="showReceiveModal = false"
        >
            <form @submit.prevent="submitReceive" class="p-6 flex flex-col gap-4">
                <div class="bg-blue-50 text-blue-800 dark:bg-blue-950/30 dark:text-blue-300 p-3 rounded-lg text-xs border border-blue-200 dark:border-blue-900/40 flex items-start gap-2.5">
                    <CheckCircle2 :size="18" class="shrink-0 mt-0.5 text-blue-600 dark:text-blue-400"/>
                    <div>
                        <strong class="font-bold">Verifikasi Kuantitas Fisik:</strong><br/>
                        Periksa kondisi fisik barang. Anda dapat menerima seluruh barang atau mencatat barang yang ditolak jika ada kerusakan/ketidaksesuaian.
                    </div>
                </div>

                <div class="border rounded-lg overflow-hidden border-gray-200 dark:border-gray-700">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-gray-50 dark:bg-gray-800 text-gray-600 dark:text-gray-300 uppercase text-[10px] font-bold">
                            <tr>
                                <th class="p-2.5">Produk</th>
                                <th class="p-2.5 text-center w-20">Dikirim</th>
                                <th class="p-2.5 text-center w-28">Diterima</th>
                                <th class="p-2.5 text-center w-28">Ditolak</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <template v-for="(item, idx) in receiveForm.items" :key="item.item_id">
                                <tr>
                                    <td class="p-2.5 font-medium text-gray-900 dark:text-white">{{ item.product_name }}</td>
                                    <td class="p-2.5 text-center font-bold font-mono">{{ item.quantity }}</td>
                                    <td class="p-2">
                                        <TextInput type="number" v-model="item.received_quantity" min="0" :max="item.quantity" @input="updateQty(idx, 'received')" class="w-full text-center font-mono font-bold" />
                                    </td>
                                    <td class="p-2">
                                        <TextInput type="number" v-model="item.rejected_quantity" min="0" :max="item.quantity" @input="updateQty(idx, 'rejected')" class="w-full text-center text-red-600 font-bold font-mono" />
                                    </td>
                                </tr>
                                <tr v-if="item.rejected_quantity > 0" class="bg-red-50/50 dark:bg-red-950/20">
                                    <td colspan="4" class="p-2 pl-4 pb-3">
                                        <TextInput v-model="item.reject_reason" placeholder="Alasan penolakan barang ini..." class="w-full text-xs" />
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <div>
                    <TextareaInput v-model="receiveForm.reject_notes" label="Catatan Tambahan (Opsional)" placeholder="Tambahkan catatan jika ada barang yang ditolak atau instruksi penanganan..." :rows="2" />
                </div>

                <div class="flex justify-end gap-3 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showReceiveModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="CheckSquare" label="Simpan Penerimaan" :isLoading="receiveForm.processing" />
                </div>
            </form>
        </BottomSheet>

        <!-- CANCEL MODAL BOTTOM SHEET -->
        <BottomSheet 
            :show="showCancelModal" 
            header="Tarik / Batalkan Mutasi Stok" 
            maxWidth="30rem" 
            @close="showCancelModal = false"
        >
            <form @submit.prevent="executeCancel" class="p-6 space-y-4">
                <div v-if="isInTransit" class="p-3 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/40 text-amber-700 dark:text-amber-400 text-xs rounded-lg flex items-start gap-2">
                    <AlertTriangle :size="16" class="shrink-0 mt-0.5" /> 
                    <span>Barang sedang dalam perjalanan. Jika dibatalkan, barang akan otomatis ditarik dan dimasukkan kembali ke stok gudang asal pengirim beserta nilai HPP-nya.</span>
                </div>
                
                <TextareaInput v-model="cancelForm.cancel_reason" label="Alasan Pembatalan *" required placeholder="Cth: Salah input gudang tujuan..." :rows="3" />
                
                <div class="flex justify-end gap-3 border-t border-gray-150 dark:border-gray-800 pt-4">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Konfirmasi Batal" :isLoading="cancelForm.processing" severity="danger" />
                </div>
            </form>
        </BottomSheet>

        <!-- RETURN MODAL BOTTOM SHEET -->
        <BottomSheet 
            :show="showReturnModal" 
            header="Proses Retur Barang Ke Gudang Asal" 
            maxWidth="30rem" 
            @close="showReturnModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="text-xs text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/40 p-3 rounded-lg flex items-start gap-2">
                    <AlertTriangle :size="16" class="shrink-0 mt-0.5" /> 
                    <span>Barang yang ditolak (retur) akan masuk kembali ke stok gudang asal Anda dan HPP akan disesuaikan secara otomatis.</span>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Apakah Anda yakin ingin memproses penerimaan retur barang ini?
                </p>
                <div class="flex justify-end gap-3 border-t border-gray-150 dark:border-gray-800 pt-4">
                    <SecondaryButton label="Batal" @click="showReturnModal = false" type="button" />
                    <PrimaryButton @click="executeReturn" :icon="RefreshCcw" label="Konfirmasi Retur" severity="warn" />
                </div>
            </div>
        </BottomSheet>

        <!-- REPLACEMENT MODAL BOTTOM SHEET -->
        <BottomSheet 
            :show="showReplacementModal" 
            header="Konfirmasi Mutasi Pengganti" 
            maxWidth="30rem" 
            @close="showReplacementModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-emerald-600 dark:text-emerald-400">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center shrink-0">
                        <Plus :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Buat Mutasi Pengganti?</h4>
                        <p class="text-xs text-gray-500">Inisiasi dokumen mutasi baru untuk item ditolak</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Sistem akan membuatkan dokumen mutasi draf baru yang berisi seluruh komoditas barang yang sebelumnya ditolak pada transaksi ini.
                </p>

                <div class="flex justify-end gap-3 border-t border-gray-150 dark:border-gray-800 pt-4">
                    <SecondaryButton label="Batal" @click="showReplacementModal = false" type="button" />
                    <PrimaryButton @click="executeReplacement" :icon="Plus" label="Ya, Buat Mutasi Pengganti" severity="success" />
                </div>
            </div>
        </BottomSheet>

        <!-- CREATE RETURN TRANSFER MODAL BOTTOM SHEET -->
        <BottomSheet 
            :show="showCreateReturnModal" 
            header="Buat Mutasi Balik" 
            maxWidth="30rem" 
            @close="showCreateReturnModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="text-xs text-indigo-700 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900/40 p-3 rounded-lg flex items-start gap-2">
                    <RefreshCcw :size="16" class="shrink-0 mt-0.5" /> 
                    <span>Sistem akan membuat draft mutasi balik ke gudang asal berdasarkan barang yang telah Anda terima di mutasi ini.</span>
                </div>
                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Apakah Anda yakin ingin membuat dokumen mutasi balik (return transfer)? Anda dapat menyesuaikan item dan jumlahnya di halaman draf.
                </p>
                <div class="flex justify-end gap-3 border-t border-gray-150 dark:border-gray-800 pt-4">
                    <SecondaryButton label="Batal" @click="showCreateReturnModal = false" type="button" />
                    <PrimaryButton @click="executeCreateReturn" :icon="RefreshCcw" label="Buat Mutasi Balik" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600" />
                </div>
            </div>
        </BottomSheet>

        <!-- FORCE DESTROY MODAL BOTTOM SHEET -->
        <BottomSheet 
            :show="showForceDestroyModal" 
            header="Hapus Permanen Dokumen Mutasi" 
            maxWidth="30rem" 
            @close="showForceDestroyModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-rose-600 dark:text-rose-400">
                    <div class="w-10 h-10 rounded-full bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Permanen Dokumen?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini tidak dapat dibatalkan.</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Dokumen mutasi yang telah dibatalkan ini akan dihapus permanen dari database sistem.
                </p>

                <div class="flex justify-end gap-3 border-t border-gray-150 dark:border-gray-800 pt-4">
                    <SecondaryButton label="Batal" @click="showForceDestroyModal = false" type="button" />
                    <PrimaryButton @click="executeForceDestroy" :icon="Trash2" label="Ya, Hapus Permanen" severity="danger" />
                </div>
            </div>
        </BottomSheet>

    </AuthenticatedLayout>
</template>
