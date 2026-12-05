<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import ReconciliationPanel from './ReconciliationPanel.vue';

import { 
    FileText, 
    MapPin, 
    Contact, 
    Calendar, 
    CheckCircle2, 
    User, 
    Edit, 
    Ban, 
    Receipt, 
    ShoppingBag, 
    Printer, 
    MoreVertical, 
    Undo2, 
    Send,
    ArrowRight,
    MessageSquare,
    History,
    AlertCircle,
    Mail,
    Check,
    AlertTriangle,
    Diff,
    RotateCcw,
    XCircle,
    ShoppingCart,
    ArrowRightLeft
} from 'lucide-vue-next';

const props = defineProps({
    quotation: {
        type: Object,
        required: true
    }
});

const { hasPermission } = usePermissions();

const showCancelModal = ref(false);
const showRejectModal = ref(false);
const showRejectRevisionModal = ref(false);
const showConvertModal = ref(false);
const showSubmitInternalModal = ref(false);
const showApproveInternalModal = ref(false);
const showPostToClientModal = ref(false);
const showApproveQuotationModal = ref(false);
const showRevertDraftModal = ref(false);
const showReconciliationPanel = ref(false);

const isSubmitting = ref(false);
const cancelReason = ref('');
const rejectReason = ref('');
const rejectRevisionReason = ref('');

const form = useForm({
    reason: '',
    cancel_reason: ''
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' });
};

const getStatusBadge = (status) => {
    if (props.quotation.is_cancelled || status === 'cancelled') {
        return { label: 'Batal (VOID)', variant: 'danger' };
    }
    switch (status) {
        case 'draft': return { label: 'Draf Penawaran', variant: 'warning' };
        case 'pending_internal_approval': return { label: 'Menunggu ACC Internal', variant: 'warning' };
        case 'approved_internal': return { label: 'Disetujui Internal', variant: 'info' };
        case 'sent': return { label: 'Terkirim ke Klien', variant: 'info' };
        case 'revision_requested': return { label: 'Permintaan Revisi', variant: 'warning' };
        case 'accepted': return { label: 'Disetujui Klien', variant: 'success' };
        case 'rejected': return { label: 'Ditolak', variant: 'danger' };
        case 'expired': return { label: 'Kedaluwarsa', variant: 'secondary' };
        default: return { label: status, variant: 'secondary' };
    }
};

const getWorkflowDetails = computed(() => {
    if (props.quotation.is_cancelled || props.quotation.status === 'cancelled') {
        return {
            title: 'Penawaran Dibatalkan (VOID)',
            description: 'Dokumen ini telah dibatalkan. Nomor urut asli telah dilepas kembali ke sistem untuk mencegah terjadinya gap penomoran dokumen.',
            variant: 'rose'
        };
    }
    const s = props.quotation.status;
    switch (s) {
        case 'draft':
            return {
                title: 'Draf Surat Penawaran Harga',
                description: 'Penawaran harga ini masih berupa draf internal. Ajukan persetujuan internal terlebih dahulu sebelum diposting ke klien.',
                variant: 'amber'
            };
        case 'pending_internal_approval':
            return {
                title: 'Menunggu Persetujuan (ACC) Internal',
                description: 'Penawaran telah diajukan dan sedang menunggu persetujuan dari pejabat berwenang/manajer sales.',
                variant: 'indigo'
            };
        case 'approved_internal':
            return {
                title: 'Disetujui Internal (Siap Kirim)',
                description: 'Penawaran telah di-ACC internal. Anda sekarang dapat memposting penawaran ini ke portal klien.',
                variant: 'sky'
            };
        case 'sent':
            return {
                title: 'Terkirim ke Portal Klien',
                description: 'Penawaran harga telah tampil di portal klien dan sedang menunggu tanggapan persetujuan atau revisi dari pihak klien.',
                variant: 'sky'
            };
        case 'revision_requested':
            return {
                title: 'Klien Meminta Revisi Penawaran',
                description: 'Pihak klien mengajukan catatan atau usulan perubahan harga/kuantitas/diskon. Silakan ubah data penawaran ini.',
                variant: 'amber'
            };
        case 'accepted':
            return {
                title: 'Penawaran Disetujui oleh Klien',
                description: props.quotation.order_id 
                    ? `Penawaran telah dikonversi menjadi Sales Order #${props.quotation.order?.order_number || props.quotation.order_id}.`
                    : 'Klien telah menyetujui penawaran harga ini. Anda dapat langsung mengonversinya menjadi Sales Order resmi.',
                variant: 'emerald'
            };
        case 'rejected':
            return {
                title: 'Klien Mengajukan Penolakan Penawaran',
                description: props.quotation.client_note 
                    ? `Pihak klien telah mengajukan penolakan dengan alasan: "${props.quotation.client_note}". Anda dapat menyetujui penolakan untuk membatalkan dokumen atau melakukan perbaikan penawaran.`
                    : 'Pihak klien telah mengajukan penolakan terhadap proposal penawaran harga ini. Anda dapat menyetujui penolakan untuk membatalkan dokumen atau melakukan perbaikan penawaran.',
                variant: 'rose'
            };
        default:
            return {
                title: `Status: ${s}`,
                description: 'Berkas transaksi surat penawaran harga.',
                variant: 'slate'
            };
    }
});

const getLogActionBadge = (action) => {
    switch (action) {
        case 'draft_created':
            return { label: 'Draf Dibuat', class: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' };
        case 'pending_internal_approval':
            return { label: 'Diajukan Internal', class: 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300' };
        case 'approved_internal':
            return { label: 'Disetujui Internal', class: 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300' };
        case 'rejected_internal':
            return { label: 'Ditolak Internal', class: 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' };
        case 'sent':
            return { label: 'Terkirim ke Klien', class: 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300' };
        case 'revision_requested':
            return { label: 'Permintaan Revisi', class: 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' };
        case 'revision_rejected':
            return { label: 'Revisi Ditolak Sales', class: 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' };
        case 'accepted':
            return { label: 'Disetujui Klien', class: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300' };
        case 'rejected':
            return { label: 'Ditolak Klien', class: 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' };
        case 'converted_to_order':
            return { label: 'Dikonversi ke SO', class: 'bg-purple-50 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300' };
        case 'reorganize':
            return { label: 'Reorganisasi Nomor', class: 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300' };
        case 'date_period_changed':
            return { label: 'Periode Tanggal Diubah', class: 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300' };
        case 'revert_to_draft':
        case 'revert_draft':
            return { label: 'Dikembalikan ke Draf', class: 'bg-orange-50 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300' };
        case 'cancelled':
        case 'cancel':
            return { label: 'Dibatalkan (VOID)', class: 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300' };
        default:
            return { label: action, class: 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300' };
    }
};

const getDiscountBadges = (item) => {
    if (!item.discounts || !Array.isArray(item.discounts) || item.discounts.length === 0) {
        return [];
    }
    return item.discounts.map(d => {
        const val = parseFloat(d.value) || 0;
        if (d.type === 'percentage') {
            return `${val}%`;
        }
        return `Rp ${val.toLocaleString('id-ID')}`;
    });
};

const calcItemDiscountAmount = (item) => {
    const baseTotal = (parseFloat(item.quantity) || 0) * (parseFloat(item.price_per_unit) || 0);
    const subtotal = parseFloat(item.subtotal) || 0;
    return Math.max(0, baseTotal - subtotal);
};

const latestRevisionLog = computed(() => {
    if (!props.quotation?.logs) return null;
    return [...props.quotation.logs].reverse().find(log => log.action === 'revision_requested' && (log.payload || log.details || log.notes));
});

const revisionData = computed(() => {
    if (!latestRevisionLog.value) return null;
    const payload = latestRevisionLog.value.payload || latestRevisionLog.value.details;
    const items = payload ? (Array.isArray(payload) ? payload : (payload.items || payload.proposed_items || [])) : [];
    const note = (payload && (payload.notes || payload.note)) || latestRevisionLog.value.notes || props.quotation.client_note;
    
    return {
        actor_name: latestRevisionLog.value.actor_name || 'Klien / Pelanggan',
        created_at: latestRevisionLog.value.created_at,
        note: note,
        items: items
    };
});

const hasRevisionDetails = computed(() => {
    return Boolean(
        props.quotation.status === 'revision_requested' || 
        (revisionData.value && (revisionData.value.items?.length > 0 || revisionData.value.note))
    );
});

const getProposedItem = (item, index) => {
    if (!revisionData.value || !revisionData.value.items || revisionData.value.items.length === 0) return null;
    if (item && item.product_id) {
        const found = revisionData.value.items.find(p => p.product_id === item.product_id);
        if (found) return found;
    }
    return revisionData.value.items[index] || null;
};

const getProposedPrice = (pItem) => {
    if (!pItem) return 0;
    return parseFloat(pItem.unit_price || pItem.price_per_unit || pItem.selling_price) || 0;
};

const calcProposedItemSubtotal = (pItem) => {
    if (!pItem) return 0;
    if (pItem.subtotal !== undefined && pItem.subtotal !== null && !isNaN(pItem.subtotal)) {
        return parseFloat(pItem.subtotal);
    }
    const qty = parseFloat(pItem.quantity) || 0;
    const price = getProposedPrice(pItem);
    let discVal = 0;
    if (pItem.discounts && Array.isArray(pItem.discounts) && pItem.discounts.length > 0) {
        pItem.discounts.forEach(d => {
            const val = parseFloat(d.value) || 0;
            if (d.type === 'percentage') {
                discVal += (qty * price) * (val / 100);
            } else {
                discVal += val;
            }
        });
    } else if (pItem.discount_percent) {
        discVal = (qty * price) * (parseFloat(pItem.discount_percent) / 100);
    }
    return Math.max(0, (qty * price) - discVal);
};

const proposedTotalAmount = computed(() => {
    if (!revisionData.value || !revisionData.value.items || revisionData.value.items.length === 0) {
        return parseFloat(props.quotation.total_amount) || 0;
    }
    return revisionData.value.items.reduce((sum, item) => sum + calcProposedItemSubtotal(item), 0);
});

const totalAmountDifference = computed(() => {
    const original = parseFloat(props.quotation.total_amount) || 0;
    const proposed = proposedTotalAmount.value;
    return proposed - original;
});

const formatOriginalDiscountLabel = (item) => {
    const badges = getDiscountBadges(item);
    return badges.length > 0 ? badges.join(' + ') : '-';
};

const formatProposedDiscountLabel = (pItem) => {
    if (!pItem) return '-';
    if (pItem.discounts && Array.isArray(pItem.discounts) && pItem.discounts.length > 0) {
        return pItem.discounts.map(d => d.type === 'percentage' ? `${d.value}%` : `Rp ${parseFloat(d.value).toLocaleString('id-ID')}`).join(' + ');
    }
    if (pItem.discount_percent !== undefined && pItem.discount_percent !== null && parseFloat(pItem.discount_percent) > 0) {
        return `${pItem.discount_percent}%`;
    }
    return '-';
};

const hasQtyDiff = (item, pItem) => {
    if (!pItem || pItem.quantity === undefined || pItem.quantity === null) return false;
    return parseFloat(pItem.quantity) !== parseFloat(item.quantity);
};

const hasPriceDiff = (item, pItem) => {
    if (!pItem) return false;
    const proposed = getProposedPrice(pItem);
    return proposed > 0 && proposed !== parseFloat(item.price_per_unit);
};

const hasDiscDiff = (item, pItem) => {
    if (!pItem) return false;
    const origLabel = formatOriginalDiscountLabel(item);
    const propLabel = formatProposedDiscountLabel(pItem);
    return origLabel !== propLabel && propLabel !== '-';
};

const hasSubtotalDiff = (item, pItem) => {
    if (!pItem) return false;
    const propSub = calcProposedItemSubtotal(pItem);
    return propSub > 0 && Math.abs(propSub - parseFloat(item.subtotal)) > 1;
};

const hasItemDiff = (item, pItem) => {
    if (!pItem) return false;
    return hasQtyDiff(item, pItem) || hasPriceDiff(item, pItem) || hasDiscDiff(item, pItem) || (pItem.description && pItem.description !== item.description);
};

const hasPastRevision = computed(() => {
    if (!props.quotation?.logs) return false;
    return props.quotation.logs.some(log => log.action === 'revision_requested');
});

const submitInternal = () => {
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    router.post(route('admin.sales-quotations.submit-internal', props.quotation.quotation_id), {}, {
        preserveScroll: true,
        onFinish: () => {
            isSubmitting.value = false;
            showSubmitInternalModal.value = false;
        }
    });
};

const approveInternal = () => {
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    router.post(route('admin.sales-quotations.approve-internal', props.quotation.quotation_id), {}, {
        preserveScroll: true,
        onFinish: () => {
            isSubmitting.value = false;
            showApproveInternalModal.value = false;
        }
    });
};

const postToClient = () => {
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    router.post(route('admin.sales-quotations.post-to-client', props.quotation.quotation_id), {}, {
        preserveScroll: true,
        onFinish: () => {
            isSubmitting.value = false;
            showPostToClientModal.value = false;
        }
    });
};

const revertDraft = () => {
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    router.post(route('admin.sales-quotations.revert-draft', props.quotation.quotation_id), {}, {
        preserveScroll: true,
        onFinish: () => {
            isSubmitting.value = false;
            showRevertDraftModal.value = false;
        }
    });
};

const approveQuotation = () => {
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    router.post(route('admin.sales-quotations.approve', props.quotation.quotation_id), {}, {
        preserveScroll: true,
        onFinish: () => {
            isSubmitting.value = false;
            showApproveQuotationModal.value = false;
        }
    });
};

const convertToOrder = () => {
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    router.post(route('admin.sales-quotations.convert', props.quotation.quotation_id), {}, {
        preserveScroll: true,
        onFinish: () => {
            isSubmitting.value = false;
            showConvertModal.value = false;
        }
    });
};

const isSendingEmail = ref(false);
const sendEmail = () => {
    if (isSendingEmail.value) return;
    isSendingEmail.value = true;
    router.post(route('admin.sales-quotations.send-email', props.quotation.quotation_id), {}, {
        preserveScroll: true,
        onFinish: () => {
            isSendingEmail.value = false;
        }
    });
};

const printQuotation = () => {
    window.open(route('admin.sales-quotations.print', props.quotation.quotation_id), '_blank');
};

const submitReject = () => {
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    router.post(route('admin.sales-quotations.reject', props.quotation.quotation_id), {
        notes: rejectReason.value,
        reason: rejectReason.value
    }, {
        preserveScroll: true,
        onSuccess: () => { 
            showRejectModal.value = false;
            rejectReason.value = '';
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};

const submitRejectRevision = () => {
    if (isSubmitting.value) return;
    if (!rejectRevisionReason.value.trim()) return;
    isSubmitting.value = true;
    router.post(route('admin.sales-quotations.reject-revision', props.quotation.quotation_id), {
        reason: rejectRevisionReason.value
    }, {
        preserveScroll: true,
        onSuccess: () => { 
            showRejectRevisionModal.value = false;
            rejectRevisionReason.value = '';
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};

const submitCancel = () => {
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    router.post(route('admin.sales-quotations.cancel', props.quotation.quotation_id), {
        reason: cancelReason.value,
        cancel_reason: cancelReason.value
    }, {
        preserveScroll: true,
        onSuccess: () => { 
            showCancelModal.value = false;
            cancelReason.value = '';
        },
        onFinish: () => {
            isSubmitting.value = false;
        }
    });
};

const actionMenuItems = computed(() => {
    const list = [
        {
            label: 'Cetak PDF',
            icon: Printer,
            command: printQuotation
        },
        {
            label: isSendingEmail.value ? 'Mengirim Email...' : 'Kirim Email ke Klien',
            icon: Mail,
            disabled: isSendingEmail.value,
            command: sendEmail
        }
    ];

    if (props.quotation.status === 'draft') {
        list.push({
            label: 'Ubah Data Penawaran',
            icon: Edit,
            command: () => {
                router.visit(route('admin.sales-quotations.edit', props.quotation.quotation_id));
            }
        });
    }

    if (['pending_internal_approval', 'approved_internal', 'sent'].includes(props.quotation.status)) {
        list.push({
            label: 'Tarik Kembali ke Draf',
            icon: Undo2,
            class: 'text-amber-600 font-bold',
            command: () => {
                showRevertDraftModal.value = true;
            }
        });
    }

    if (!['cancelled'].includes(props.quotation.status) && !props.quotation.order_id) {
        list.push({
            label: 'Batalkan Penawaran',
            icon: Ban,
            class: 'text-red-600 font-bold',
            command: () => {
                showCancelModal.value = true;
            }
        });
    }

    return list;
});
</script>

<template>
    <Head :title="`Sales Quotation - ${quotation.quotation_number}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="`Penawaran: ${quotation.quotation_number}`" 
            subtitle="Surat penawaran harga resmi kepada pelanggan."
            :badge="getStatusBadge(quotation.status).label" 
            :badgeVariant="getStatusBadge(quotation.status).variant"
        >
            <ActionMenu :items="actionMenuItems" label="Opsi & Dokumen" :icon="MoreVertical" />
            <BackButton :href="route('admin.sales-quotations.index')" />
        </PageHeader>

        <!-- WORKFLOW ACTION CARD -->
        <WorkflowActionCard
            :title="getWorkflowDetails.title"
            :description="getWorkflowDetails.description"
            :variant="getWorkflowDetails.variant"
            class="mb-6"
        >
            <template #actions>
                <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <!-- DRAFT: AJUKAN PERSAMAAN INTERNAL -->
                    <PrimaryButton 
                        v-if="quotation.status === 'draft'" 
                        @click="showSubmitInternalModal = true"
                        :icon="Send"
                        label="Ajukan Persetujuan Internal"
                        class="w-full sm:w-auto justify-center"
                    />

                    <!-- PENDING INTERNAL: ACC / TOLAK INTERNAL -->
                    <template v-else-if="quotation.status === 'pending_internal_approval'">
                        <PrimaryButton 
                            @click="showApproveInternalModal = true"
                            :icon="Check"
                            label="Setujui Internal (ACC)"
                            class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-sm w-full sm:w-auto justify-center"
                        />
                        <DangerButton 
                            @click="showRejectModal = true"
                            :icon="Ban"
                            label="Tolak Pengajuan"
                            variant="outline"
                            class="w-full sm:w-auto justify-center"
                        />
                    </template>

                    <!-- APPROVED INTERNAL: POST KE KLIEN -->
                    <template v-else-if="quotation.status === 'approved_internal'">
                        <PrimaryButton 
                            @click="showPostToClientModal = true"
                            :icon="Send"
                            label="Posting ke Portal Klien"
                            class="!bg-sky-600 hover:!bg-sky-700 !border-sky-600 shadow-sm w-full sm:w-auto justify-center"
                        />
                    </template>

                    <!-- SENT: TANGGAPAN MANUAL (ACC OFFLINE) -->
                    <template v-else-if="quotation.status === 'sent'">
                        <PrimaryButton 
                            @click="showApproveQuotationModal = true"
                            :icon="CheckCircle2"
                            label="Setujui Penawaran (ACC Manual)"
                            class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-sm w-full sm:w-auto justify-center"
                        />
                    </template>

                    <!-- REVISION REQUESTED: EDIT / TOLAK REVISI -->
                    <template v-else-if="quotation.status === 'revision_requested'">
                        <PrimaryButton 
                            @click="showReconciliationPanel = true"
                            :icon="ArrowRightLeft"
                            label="Rekonsiliasi (Counter-Proposal)"
                            class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-sm text-white w-full sm:w-auto justify-center"
                        />
                        <PrimaryButton 
                            @click="router.visit(route('admin.sales-quotations.edit', quotation.quotation_id))"
                            :icon="Edit"
                            label="Perbarui Dokumen Penuh"
                            class="!bg-amber-600 hover:!bg-amber-700 !border-amber-600 shadow-sm text-white w-full sm:w-auto justify-center"
                        />
                        <DangerButton 
                            @click="showRejectRevisionModal = true"
                            :icon="XCircle"
                            label="Tolak Permintaan Revisi"
                            variant="outline"
                            class="w-full sm:w-auto justify-center"
                        />
                    </template>

                    <!-- REJECTED BY CLIENT: EDIT / TAWARKAN ULANG -->
                    <template v-else-if="quotation.status === 'rejected'">
                        <PrimaryButton 
                            @click="router.visit(route('admin.sales-quotations.edit', quotation.quotation_id))"
                            :icon="Edit"
                            label="Perbaiki & Tawarkan Ulang"
                            class="!bg-amber-600 hover:!bg-amber-700 !border-amber-600 shadow-sm text-white w-full sm:w-auto justify-center"
                        />
                    </template>

                    <!-- ACCEPTED: CONVERT TO SALES ORDER / BUKA SO -->
                    <template v-else-if="quotation.status === 'accepted'">
                        <PrimaryButton 
                            v-if="!quotation.order_id" 
                            @click="showConvertModal = true"
                            :icon="ArrowRight"
                            label="Konversi Menjadi Sales Order"
                            class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md w-full sm:w-auto justify-center"
                        />
                        <Link 
                            v-else 
                            :href="route('admin.sales-orders.show', quotation.order_id)"
                            class="w-full sm:w-auto"
                        >
                            <PrimaryButton 
                                :icon="ArrowRight"
                                :label="`Buka Sales Order #${quotation.order?.order_number || quotation.order_id}`"
                                class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md w-full sm:w-auto justify-center"
                            />
                        </Link>
                    </template>
                </div>
            </template>
        </WorkflowActionCard>

        <!-- BANNER DOKUMEN DIBATALKAN / VOID JIKA ADA -->
        <div 
            v-if="quotation.is_cancelled || quotation.status === 'cancelled'" 
            class="mb-6 bg-rose-50/95 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/80 rounded-md p-4 sm:p-5 flex items-start gap-3.5 shadow-2xs"
        >
            <div class="p-2.5 bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300 rounded-md shrink-0">
                <Ban class="w-5 h-5" />
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center gap-2">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-rose-900 dark:text-rose-200">
                        Dokumen Dibatalkan (VOID)
                    </h4>
                    <span class="text-[10px] bg-rose-200 dark:bg-rose-800/80 text-rose-900 dark:text-rose-100 font-bold px-2 py-0.5 rounded-full font-mono">
                        {{ quotation.quotation_number }}
                    </span>
                </div>
                <p v-if="quotation.cancellation_log?.cancel_reason" class="text-sm font-semibold text-rose-800 dark:text-rose-200 mt-1">
                    "{{ quotation.cancellation_log.cancel_reason }}"
                </p>
                <div class="mt-2 text-xs text-rose-700/80 dark:text-rose-300/80 flex flex-wrap items-center gap-x-4 gap-y-1">
                    <span v-if="quotation.cancellation_log?.user">
                        Dibatalkan oleh: <strong>{{ quotation.cancellation_log.user.name || quotation.cancellation_log.user.full_name }}</strong>
                    </span>
                    <span v-if="quotation.cancellation_log?.created_at">
                        Waktu: <strong>{{ formatDate(quotation.cancellation_log.created_at) }}</strong>
                    </span>
                    <span v-if="quotation.cancellation_log?.original_number">
                        No. Asli Sebelumnya: <strong class="font-mono">{{ quotation.cancellation_log.original_number }}</strong>
                    </span>
                </div>
            </div>
        </div>

        <!-- RECONCILIATION PANEL (NEGOTIATION) -->
        <Transition
            enter-active-class="transition duration-300 ease-out"
            enter-from-class="transform -translate-y-4 opacity-0"
            enter-to-class="transform translate-y-0 opacity-100"
            leave-active-class="transition duration-200 ease-in"
            leave-from-class="transform translate-y-0 opacity-100"
            leave-to-class="transform -translate-y-4 opacity-0"
        >
            <div v-if="showReconciliationPanel" class="mb-6">
                <ReconciliationPanel 
                    :quotation="quotation" 
                    :revisionData="revisionData" 
                    @cancel="showReconciliationPanel = false" 
                />
            </div>
        </Transition>

        <!-- BANNER TANGGAPAN / CATATAN DARI KLIEN (REVISI ATAU PENOLAKAN) -->
        <div 
            v-if="quotation.client_note || (revisionData && revisionData.note)" 
            class="mb-6 rounded-md p-4 sm:p-5 flex items-start gap-3.5 shadow-2xs border"
            :class="quotation.status === 'rejected' 
                ? 'bg-rose-50/95 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800/80' 
                : 'bg-amber-50/95 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/80'"
        >
            <div 
                class="p-2.5 rounded-md shrink-0"
                :class="quotation.status === 'rejected'
                    ? 'bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300'
                    : 'bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300'"
            >
                <MessageSquare class="w-5 h-5" />
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <h4 
                            class="text-xs font-bold uppercase tracking-wider"
                            :class="quotation.status === 'rejected' ? 'text-rose-900 dark:text-rose-200' : 'text-amber-900 dark:text-amber-200'"
                        >
                            {{ quotation.status === 'rejected' ? 'Alasan Penolakan dari Klien:' : (quotation.status === 'revision_requested' ? 'Catatan Permintaan Revisi dari Klien:' : 'Catatan Tanggapan dari Klien:') }}
                        </h4>
                        <span 
                            v-if="quotation.status === 'revision_requested'" 
                            class="text-[10px] bg-amber-200 dark:bg-amber-800/80 text-amber-900 dark:text-amber-100 font-bold px-2 py-0.5 rounded-full"
                        >
                            Permintaan Revisi Aktif
                        </span>
                        <span 
                            v-else-if="quotation.status === 'rejected'" 
                            class="text-[10px] bg-rose-200 dark:bg-rose-800/80 text-rose-900 dark:text-rose-100 font-bold px-2 py-0.5 rounded-full"
                        >
                            Pengajuan Tolak
                        </span>
                    </div>
                    <span v-if="revisionData?.created_at && quotation.status === 'revision_requested'" class="text-[11px] text-amber-800/70 dark:text-amber-300/70 font-mono">
                        Diajukan: {{ formatDate(revisionData.created_at) }}
                    </span>
                </div>
                <p 
                    class="mt-1.5 text-sm font-medium whitespace-pre-wrap leading-relaxed italic"
                    :class="quotation.status === 'rejected' ? 'text-rose-950 dark:text-rose-100' : 'text-amber-950 dark:text-amber-100'"
                >
                    "{{ (revisionData && revisionData.note) || quotation.client_note }}"
                </p>
            </div>
        </div>

        <div class="space-y-6">
            <!-- 1. INFORMASI UTAMA PENAWARAN & PELANGGAN -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                
                <!-- Info Pelanggan -->
                <CardWrapper class="lg:col-span-2">
                    <CardSection title="Informasi Pelanggan / Klien" :icon="User">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Nama Perusahaan / Klien</label>
                                <div class="text-base font-bold text-gray-900 dark:text-white">
                                    {{ quotation.client?.client_name || '-' }}
                                </div>
                                <div v-if="quotation.client?.person_in_charge" class="text-xs text-gray-600 dark:text-gray-400 mt-1 flex items-center gap-1.5">
                                    <Contact :size="14" class="text-gray-400" />
                                    PIC: {{ quotation.client.person_in_charge }}
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Kontak & Email</label>
                                <div class="text-sm font-mono text-gray-800 dark:text-gray-200">
                                    {{ quotation.client?.email || '-' }}
                                </div>
                                <div class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                                    Telp: {{ quotation.client?.phone_numbers || quotation.client?.phone || '-' }}
                                </div>
                            </div>
                            <div class="sm:col-span-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                                <label class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1">Alamat Pengiriman / Kantor</label>
                                <div class="text-xs text-gray-700 dark:text-gray-300 flex items-start gap-1.5 leading-relaxed">
                                    <MapPin :size="14" class="text-gray-400 shrink-0 mt-0.5" />
                                    {{ quotation.client?.address || 'Alamat tidak dicantumkan' }}
                                </div>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Info Waktu & Dokumen -->
                <CardWrapper>
                    <CardSection title="Waktu & Masa Berlaku" :icon="Calendar">
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between items-center py-1 border-b border-gray-100 dark:border-gray-800">
                                <span class="text-gray-500 text-xs">No. Penawaran</span>
                                <span class="font-mono font-bold text-gray-900 dark:text-white">{{ quotation.quotation_number }}</span>
                            </div>
                            <div class="flex justify-between items-center py-1 border-b border-gray-100 dark:border-gray-800">
                                <span class="text-gray-500 text-xs">Tanggal Diterbitkan</span>
                                <span class="font-semibold text-gray-800 dark:text-gray-200">{{ formatDate(quotation.quotation_date) }}</span>
                            </div>
                            <div class="flex justify-between items-center py-1 border-b border-gray-100 dark:border-gray-800">
                                <span class="text-gray-500 text-xs">Berlaku Hingga</span>
                                <span class="font-semibold" :class="quotation.valid_until ? 'text-amber-600 dark:text-amber-400' : 'text-gray-500'">
                                    {{ formatDate(quotation.valid_until) }}
                                </span>
                            </div>
                            <div class="flex justify-between items-center py-1">
                                <span class="text-gray-500 text-xs">Dibuat Oleh</span>
                                <span class="font-medium text-gray-700 dark:text-gray-300">{{ quotation.creator?.name || 'Sistem' }}</span>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

            </div>

            <!-- 2. DAFTAR ITEM PRODUK (TERINTEGRASI DENGAN PERBANDINGAN USULAN REVISI) -->
            <CardWrapper>
                <CardSection title="Rincian Produk & Penawaran Harga" :icon="ShoppingBag">
                    <template #badge>
                        <span 
                            v-if="quotation.status === 'revision_requested'" 
                            class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-200 border border-amber-300 dark:border-amber-700"
                        >
                            <Diff :size="12" /> Menampilkan Usulan Perubahan Klien
                        </span>
                        <span 
                            v-else-if="hasPastRevision" 
                            class="inline-flex items-center gap-1 text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800"
                        >
                            <CheckCircle2 :size="12" /> Versi Rekonsiliasi Terkini
                        </span>
                    </template>

                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                        <table class="w-full text-left text-sm text-gray-600 min-w-[720px]">
                            <thead class="bg-gray-50 dark:bg-gray-800 text-[11px] uppercase tracking-wider text-gray-500 border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="p-3 pl-4 w-12 text-center">#</th>
                                    <th class="p-3">Deskripsi Produk</th>
                                    <th class="p-3 text-center w-36">Kuantitas</th>
                                    <th class="p-3 text-right w-44">Harga Satuan</th>
                                    <th class="p-3 text-center w-40">Diskon</th>
                                    <th class="p-3 text-right w-40 pr-4">Subtotal</th>
                                    <th v-if="quotation.status === 'revision_requested'" class="p-3 text-center w-28 pr-4">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, idx) in quotation.items" :key="idx" class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="p-3 text-center text-xs font-bold text-gray-400">{{ idx + 1 }}</td>
                                    
                                    <!-- Deskripsi Produk & Catatan Usulan -->
                                    <td class="p-3">
                                        <div class="font-bold text-gray-900 dark:text-white">
                                            {{ item.product?.product_name || item.description || '-' }}
                                        </div>
                                        <div v-if="item.product?.product_code" class="text-xs font-mono text-gray-400">
                                            {{ item.product.product_code }}
                                        </div>
                                        <div v-if="item.description && item.description !== item.product?.product_name" class="text-xs text-gray-500 dark:text-gray-400 mt-1 italic">
                                            {{ item.description }}
                                        </div>
                                        <div 
                                            v-if="quotation.status === 'revision_requested' && getProposedItem(item, idx)?.description && getProposedItem(item, idx).description !== item.description" 
                                            class="mt-1 text-[11px] text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-900/30 px-2 py-0.5 rounded border border-amber-200 dark:border-amber-800/50 inline-block"
                                        >
                                            Usulan Catatan Klien: {{ getProposedItem(item, idx).description }}
                                        </div>
                                    </td>

                                    <!-- Kuantitas -->
                                    <td class="p-3 text-center font-mono">
                                        <div v-if="quotation.status === 'revision_requested' && hasQtyDiff(item, getProposedItem(item, idx))" class="space-y-0.5">
                                            <div class="line-through text-gray-400 text-xs">
                                                {{ item.quantity }} {{ item.product?.unit?.name || 'Pcs' }}
                                            </div>
                                            <div class="font-bold text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/40 px-1.5 py-0.5 rounded border border-amber-200 dark:border-amber-800 text-xs inline-block">
                                                {{ getProposedItem(item, idx).quantity }} {{ item.product?.unit?.name || 'Pcs' }}
                                            </div>
                                        </div>
                                        <div v-else>
                                            {{ item.quantity }} {{ item.product?.unit?.name || 'Pcs' }}
                                        </div>
                                    </td>

                                    <!-- Harga Satuan -->
                                    <td class="p-3 text-right font-mono font-medium text-gray-700 dark:text-gray-300">
                                        <div v-if="quotation.status === 'revision_requested' && hasPriceDiff(item, getProposedItem(item, idx))" class="space-y-0.5">
                                            <div class="line-through text-gray-400 text-xs">
                                                {{ formatCurrency(item.price_per_unit) }}
                                            </div>
                                            <div class="font-bold text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/40 px-1.5 py-0.5 rounded border border-amber-200 dark:border-amber-800 text-xs inline-block">
                                                {{ formatCurrency(getProposedPrice(getProposedItem(item, idx))) }}
                                            </div>
                                        </div>
                                        <div v-else>
                                            {{ formatCurrency(item.price_per_unit) }}
                                        </div>
                                    </td>

                                    <!-- Diskon -->
                                    <td class="p-3 text-center">
                                        <div v-if="quotation.status === 'revision_requested' && hasDiscDiff(item, getProposedItem(item, idx))" class="space-y-0.5">
                                            <div class="line-through text-gray-400 font-mono text-xs">
                                                {{ formatOriginalDiscountLabel(item) }}
                                            </div>
                                            <div class="font-bold font-mono text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/40 px-1.5 py-0.5 rounded border border-amber-200 dark:border-amber-800 text-xs inline-block">
                                                {{ formatProposedDiscountLabel(getProposedItem(item, idx)) }}
                                            </div>
                                        </div>
                                        <div v-else-if="getDiscountBadges(item).length > 0" class="flex flex-wrap items-center justify-center gap-1">
                                            <span 
                                                v-for="(badge, bIdx) in getDiscountBadges(item)" 
                                                :key="bIdx"
                                                class="text-[11px] font-bold font-mono px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800"
                                            >
                                                {{ badge }}
                                            </span>
                                            <div v-if="calcItemDiscountAmount(item) > 0" class="w-full text-[10px] text-gray-400 font-mono">
                                                (-{{ formatCurrency(calcItemDiscountAmount(item)) }})
                                            </div>
                                        </div>
                                        <span v-else class="text-gray-400">-</span>
                                    </td>

                                    <!-- Subtotal -->
                                    <td class="p-3 pr-4 text-right font-mono font-bold text-gray-900 dark:text-white">
                                        <div v-if="quotation.status === 'revision_requested' && hasSubtotalDiff(item, getProposedItem(item, idx))" class="space-y-0.5">
                                            <div class="line-through text-gray-400 text-xs">
                                                {{ formatCurrency(item.subtotal) }}
                                            </div>
                                            <div class="font-bold text-amber-700 dark:text-amber-300 text-xs">
                                                {{ formatCurrency(calcProposedItemSubtotal(getProposedItem(item, idx))) }}
                                            </div>
                                        </div>
                                        <div v-else>
                                            {{ formatCurrency(item.subtotal) }}
                                        </div>
                                    </td>

                                    <!-- Status Baris (Revisi Aktif) -->
                                    <td v-if="quotation.status === 'revision_requested'" class="p-3 pr-4 text-center">
                                        <span 
                                            v-if="hasItemDiff(item, getProposedItem(item, idx))"
                                            class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-200 border border-amber-300 dark:border-amber-700"
                                        >
                                            Diusulkan
                                        </span>
                                        <span 
                                            v-else
                                            class="inline-block text-[10px] font-medium px-2 py-0.5 rounded-full bg-gray-100 dark:bg-gray-800 text-gray-500"
                                        >
                                            Sesuai
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- 3. SYARAT, CATATAN & KALKULASI FINANSIAL -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                
                <!-- Catatan & Ketentuan -->
                <div class="lg:col-span-2 space-y-6">
                    <CardWrapper v-if="quotation.terms_conditions">
                        <CardSection title="Syarat & Ketentuan Komersial" :icon="FileText">
                            <div class="text-xs text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-relaxed font-sans bg-gray-50 dark:bg-gray-800/40 p-3.5 rounded-lg border border-gray-200/80 dark:border-gray-700/60">
                                {{ quotation.terms_conditions }}
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper v-if="quotation.notes">
                        <CardSection title="Catatan Dokumen" :icon="FileText">
                            <div class="text-xs text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-relaxed">
                                {{ quotation.notes }}
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- LOG AKTIVITAS / RIWAYAT -->
                    <CardWrapper v-if="quotation.logs && quotation.logs.length > 0">
                        <CardSection title="Riwayat Aktivitas & Perubahan" :icon="History">
                            <div class="space-y-3 max-h-72 overflow-y-auto pr-1">
                                <div 
                                    v-for="(log, lIdx) in [...quotation.logs].reverse()" 
                                    :key="lIdx"
                                    class="p-3 bg-gray-50/70 dark:bg-gray-800/40 rounded-md border border-gray-200/80 dark:border-gray-700/60 text-xs flex items-start gap-3"
                                >
                                    <div class="p-1.5 rounded-md bg-white dark:bg-gray-800 shadow-2xs text-indigo-600 dark:text-indigo-400 shrink-0 mt-0.5 border border-gray-200/60 dark:border-gray-700">
                                        <History :size="14" />
                                    </div>
                                    <div class="flex-1 min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-bold text-gray-800 dark:text-gray-200 text-xs">
                                                    {{ log.actor_name || (log.actor_type === 'client' ? 'Pihak Klien' : 'Internal Admin') }}
                                                </span>
                                                <span class="text-[10px] px-2 py-0.5 rounded-full font-bold" :class="getLogActionBadge(log.action).class">
                                                    {{ getLogActionBadge(log.action).label }}
                                                </span>
                                            </div>
                                            <span class="text-gray-400 dark:text-gray-500 text-[10px] font-mono">
                                                {{ formatDate(log.created_at) }}
                                            </span>
                                        </div>
                                        <p v-if="log.notes" class="text-gray-600 dark:text-gray-300 leading-relaxed text-xs">{{ log.notes }}</p>
                                    </div>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <!-- Ringkasan Finansial -->
                <CardWrapper>
                    <CardSection title="Ringkasan Finansial" :icon="Receipt">
                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                                <span>Subtotal Item</span>
                                <span class="font-mono font-bold text-gray-900 dark:text-white">{{ formatCurrency(quotation.subtotal) }}</span>
                            </div>

                            <div v-if="quotation.discount_amount > 0" class="flex justify-between items-center text-xs text-indigo-600 dark:text-indigo-400 py-1 border-t border-gray-100 dark:border-gray-800">
                                <span>Diskon Dokumen {{ quotation.discount_percentage > 0 ? `(${quotation.discount_percentage}%)` : '' }}</span>
                                <span class="font-mono font-bold">- {{ formatCurrency(quotation.discount_amount) }}</span>
                            </div>

                            <div v-if="quotation.apply_disc_fee && quotation.disc_fee_amount > 0" class="flex justify-between items-center text-xs text-indigo-600 dark:text-indigo-400 py-1 border-t border-gray-100 dark:border-gray-800">
                                <span>Potongan Khusus / Fee</span>
                                <span class="font-mono font-bold">- {{ formatCurrency(quotation.disc_fee_amount) }}</span>
                            </div>

                            <div v-if="quotation.apply_rounding_discount && quotation.rounding_discount_amount" class="flex justify-between items-center text-xs text-orange-600 dark:text-orange-400 py-1 border-t border-gray-100 dark:border-gray-800">
                                <span>Pembulatan</span>
                                <span class="font-mono font-bold">- {{ formatCurrency(quotation.rounding_discount_amount) }}</span>
                            </div>

                            <div v-if="quotation.ppn > 0" class="flex justify-between items-center text-xs text-gray-600 dark:text-gray-400 py-1 border-t border-gray-100 dark:border-gray-800">
                                <span>Pajak (PPN 12%)</span>
                                <span class="font-mono font-bold">{{ formatCurrency(quotation.ppn) }}</span>
                            </div>

                            <div class="pt-3 border-t-2 border-gray-200 dark:border-gray-700 flex justify-between items-center">
                                <span class="font-black text-gray-900 dark:text-white">TOTAL AKHIR</span>
                                <span class="text-lg font-black font-mono text-emerald-600 dark:text-emerald-400">
                                    {{ formatCurrency(quotation.total_amount) }}
                                </span>
                            </div>

                            <!-- Perbandingan Total Jika Status Revisi Aktif -->
                            <div v-if="quotation.status === 'revision_requested' && Math.abs(totalAmountDifference) > 0" class="mt-3 p-3 bg-amber-50 dark:bg-amber-950/40 rounded-md border border-amber-200 dark:border-amber-800 space-y-1.5 text-xs">
                                <div class="flex justify-between items-center text-amber-800 dark:text-amber-300 font-medium">
                                    <span>Total Usulan Klien:</span>
                                    <span class="font-mono font-bold">{{ formatCurrency(proposedTotalAmount) }}</span>
                                </div>
                                <div class="flex justify-between items-center text-[11px]">
                                    <span class="text-gray-500">Selisih Anggaran:</span>
                                    <span class="font-mono font-bold" :class="totalAmountDifference < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400'">
                                        {{ totalAmountDifference > 0 ? '+' : '' }}{{ formatCurrency(totalAmountDifference) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

            </div>
        </div>

        <!-- REJECT BOTTOM SHEET (DESKTOP MODAL / MOBILE BOTTOMSHEET) -->
        <BottomSheet 
            :show="showRejectModal" 
            header="Tolak Surat Penawaran" 
            maxWidth="30rem" 
            @close="showRejectModal = false"
        >
            <div class="space-y-3">
                <p class="text-xs text-gray-600 dark:text-gray-400">
                    Berikan alasan penolakan penawaran harga ini untuk dicatat ke riwayat log.
                </p>
                <TextareaInput 
                    v-model="rejectReason" 
                    label="Alasan Penolakan *" 
                    rows="3" 
                    placeholder="Tulis alasan penolakan..." 
                />
            </div>
            <template #footer>
                <SecondaryButton label="Batal" @click="showRejectModal = false" :disabled="isSubmitting" />
                <DangerButton label="Konfirmasi Tolak" @click="submitReject" :loading="isSubmitting" :disabled="!rejectReason.trim() || isSubmitting" />
            </template>
        </BottomSheet>

        <!-- REJECT REVISION BOTTOM SHEET (DESKTOP MODAL / MOBILE BOTTOMSHEET) -->
        <BottomSheet 
            :show="showRejectRevisionModal" 
            header="Tolak Permintaan Revisi Klien" 
            maxWidth="30rem" 
            @close="showRejectRevisionModal = false"
        >
            <div class="space-y-3">
                <p class="text-xs text-gray-600 dark:text-gray-400 leading-relaxed">
                    Permintaan revisi dari klien akan ditolak. Dokumen penawaran harga ini akan dikembalikan ke status aktif (Terkirim) ke portal klien menggunakan data penawaran awal beserta alasan penolakan Anda.
                </p>
                <TextareaInput 
                    v-model="rejectRevisionReason" 
                    label="Alasan Penolakan Revisi *" 
                    rows="3" 
                    placeholder="Contoh: Mohon maaf, diskon tambahan belum dapat kami setujui karena harga sudah netto..." 
                />
            </div>
            <template #footer>
                <SecondaryButton label="Batal" @click="showRejectRevisionModal = false" :disabled="isSubmitting" />
                <DangerButton label="Konfirmasi Tolak Revisi" @click="submitRejectRevision" :loading="isSubmitting" :disabled="!rejectRevisionReason.trim() || isSubmitting" />
            </template>
        </BottomSheet>

        <!-- CANCEL BOTTOM SHEET (DESKTOP MODAL / MOBILE BOTTOMSHEET) -->
        <BottomSheet 
            :show="showCancelModal" 
            header="Batalkan Penawaran Harga (VOID)" 
            maxWidth="30rem" 
            @close="showCancelModal = false"
        >
            <div class="space-y-3">
                <p class="text-xs text-gray-600 dark:text-gray-400">
                    Penawaran yang dibatalkan akan ditandai <strong>VOID</strong> dan nomor urut akan dibebaskan kembali agar tidak terjadi celah penomoran (*gapless numbering*).
                </p>
                <TextareaInput 
                    v-model="cancelReason" 
                    label="Alasan Pembatalan (Opsional)" 
                    rows="3" 
                    placeholder="Tulis alasan pembatalan..." 
                />
            </div>
            <template #footer>
                <SecondaryButton label="Tutup" @click="showCancelModal = false" :disabled="isSubmitting" />
                <DangerButton label="Batalkan Penawaran" @click="submitCancel" :loading="isSubmitting" :disabled="isSubmitting" />
            </template>
        </BottomSheet>

        <!-- CONVERT TO SALES ORDER BOTTOM SHEET -->
        <BottomSheet 
            :show="showConvertModal" 
            header="Konversi ke Sales Order (SO)" 
            maxWidth="32rem" 
            @close="showConvertModal = false"
        >
            <div class="space-y-4">
                <div class="p-3.5 bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/60 rounded-md flex items-start gap-3">
                    <div class="p-2 bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 rounded-md shrink-0 mt-0.5">
                        <ShoppingCart class="w-5 h-5" />
                    </div>
                    <div class="text-xs space-y-1 text-indigo-900 dark:text-indigo-200">
                        <p class="font-bold">Konfirmasi Pembuatan Pesanan Penjualan</p>
                        <p class="text-indigo-700 dark:text-indigo-300 leading-relaxed">
                            Penawaran harga ini akan dikonversi menjadi dokumen <strong>Sales Order (SO)</strong> baru dengan seluruh item produk, kuantitas, harga kesepakatan, dan diskon yang sama.
                        </p>
                    </div>
                </div>

                <div class="bg-gray-50 dark:bg-gray-800/60 p-3 rounded-md space-y-2 text-xs">
                    <div class="flex justify-between">
                        <span class="text-gray-500">Nomor Penawaran:</span>
                        <span class="font-mono font-bold text-gray-800 dark:text-gray-200">{{ quotation.quotation_number }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Klien / Pelanggan:</span>
                        <span class="font-semibold text-gray-800 dark:text-gray-200">{{ quotation.client?.client_name || '-' }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-500">Total Nilai Pesanan:</span>
                        <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ formatCurrency(quotation.total_amount) }}</span>
                    </div>
                </div>
            </div>
            <template #footer>
                <SecondaryButton label="Batal" @click="showConvertModal = false" :disabled="isSubmitting" />
                <PrimaryButton 
                    label="Konfirmasi Konversi ke SO" 
                    :icon="ArrowRight" 
                    class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-2xs" 
                    @click="convertToOrder" 
                    :loading="isSubmitting"
                    :disabled="isSubmitting" 
                />
            </template>
        </BottomSheet>

        <!-- SUBMIT INTERNAL BOTTOM SHEET -->
        <BottomSheet 
            :show="showSubmitInternalModal" 
            header="Ajukan Persetujuan Internal" 
            maxWidth="30rem" 
            @close="showSubmitInternalModal = false"
        >
            <div class="space-y-3">
                <div class="p-3.5 bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/60 rounded-md flex items-start gap-3">
                    <div class="p-2 bg-sky-100 dark:bg-sky-900/60 text-sky-700 dark:text-sky-300 rounded-md shrink-0 mt-0.5">
                        <Send class="w-5 h-5" />
                    </div>
                    <div class="text-xs text-sky-900 dark:text-sky-200 leading-relaxed">
                        <p class="font-bold mb-1">Ajukan Draf ke Supervisor / Manajer</p>
                        Dokumen draf penawaran harga ini akan diajukan ke atasan untuk ditinjau kelayakan harga, margin laba, dan ketersediaan stok barang.
                    </div>
                </div>
            </div>
            <template #footer>
                <SecondaryButton label="Batal" @click="showSubmitInternalModal = false" :disabled="isSubmitting" />
                <PrimaryButton 
                    label="Ajukan Sekarang" 
                    :icon="Send" 
                    class="!bg-sky-600 hover:!bg-sky-700 !border-sky-600 shadow-2xs" 
                    @click="submitInternal" 
                    :loading="isSubmitting"
                    :disabled="isSubmitting" 
                />
            </template>
        </BottomSheet>

        <!-- APPROVE INTERNAL BOTTOM SHEET -->
        <BottomSheet 
            :show="showApproveInternalModal" 
            header="Setujui Penawaran Internal (ACC)" 
            maxWidth="30rem" 
            @close="showApproveInternalModal = false"
        >
            <div class="space-y-3">
                <div class="p-3.5 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 rounded-md flex items-start gap-3">
                    <div class="p-2 bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 rounded-md shrink-0 mt-0.5">
                        <Check class="w-5 h-5" />
                    </div>
                    <div class="text-xs text-emerald-900 dark:text-emerald-200 leading-relaxed">
                        <p class="font-bold mb-1">Konfirmasi Persetujuan Internal</p>
                        Anda menyetujui rincian harga dan spesifikasi penawaran ini. Setelah disetujui, penawaran dapat diterbitkan/diposting ke portal klien.
                    </div>
                </div>
            </div>
            <template #footer>
                <SecondaryButton label="Batal" @click="showApproveInternalModal = false" :disabled="isSubmitting" />
                <PrimaryButton 
                    label="Setujui Internal (ACC)" 
                    :icon="Check" 
                    class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-2xs" 
                    @click="approveInternal" 
                    :loading="isSubmitting"
                    :disabled="isSubmitting" 
                />
            </template>
        </BottomSheet>

        <!-- POST TO CLIENT BOTTOM SHEET -->
        <BottomSheet 
            :show="showPostToClientModal" 
            header="Posting Penawaran ke Portal Klien" 
            maxWidth="30rem" 
            @close="showPostToClientModal = false"
        >
            <div class="space-y-3">
                <div class="p-3.5 bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/60 rounded-md flex items-start gap-3">
                    <div class="p-2 bg-sky-100 dark:bg-sky-900/60 text-sky-700 dark:text-sky-300 rounded-md shrink-0 mt-0.5">
                        <Send class="w-5 h-5" />
                    </div>
                    <div class="text-xs text-sky-900 dark:text-sky-200 leading-relaxed">
                        <p class="font-bold mb-1">Terbitkan ke Portal Klien</p>
                        Dokumen penawaran harga ini akan berstatus <strong>Terkirim (Sent)</strong> dan dapat diakses langsung oleh klien pada portal mereka untuk disetujui atau dinegosiasikan.
                    </div>
                </div>
            </div>
            <template #footer>
                <SecondaryButton label="Batal" @click="showPostToClientModal = false" :disabled="isSubmitting" />
                <PrimaryButton 
                    label="Posting ke Portal Klien" 
                    :icon="Send" 
                    class="!bg-sky-600 hover:!bg-sky-700 !border-sky-600 shadow-2xs" 
                    @click="postToClient" 
                    :loading="isSubmitting"
                    :disabled="isSubmitting" 
                />
            </template>
        </BottomSheet>

        <!-- APPROVE QUOTATION (MANUAL ACC) BOTTOM SHEET -->
        <BottomSheet 
            :show="showApproveQuotationModal" 
            header="Konfirmasi Persetujuan Klien (Manual)" 
            maxWidth="30rem" 
            @close="showApproveQuotationModal = false"
        >
            <div class="space-y-3">
                <div class="p-3.5 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 rounded-md flex items-start gap-3">
                    <div class="p-2 bg-emerald-100 dark:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 rounded-md shrink-0 mt-0.5">
                        <CheckCircle2 class="w-5 h-5" />
                    </div>
                    <div class="text-xs text-emerald-900 dark:text-emerald-200 leading-relaxed">
                        <p class="font-bold mb-1">Pencatatan Persetujuan Manual</p>
                        Gunakan aksi ini jika klien telah mengonfirmasi persetujuan penawaran secara langsung (offline, telepon, atau pesan singkat). Status akan diubah menjadi <strong>Disetujui Klien</strong>.
                    </div>
                </div>
            </div>
            <template #footer>
                <SecondaryButton label="Batal" @click="showApproveQuotationModal = false" :disabled="isSubmitting" />
                <PrimaryButton 
                    label="Setujui Penawaran" 
                    :icon="CheckCircle2" 
                    class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-2xs" 
                    @click="approveQuotation" 
                    :loading="isSubmitting"
                    :disabled="isSubmitting" 
                />
            </template>
        </BottomSheet>

        <!-- REVERT TO DRAFT BOTTOM SHEET -->
        <BottomSheet 
            :show="showRevertDraftModal" 
            header="Tarik Kembali ke Draf" 
            maxWidth="30rem" 
            @close="showRevertDraftModal = false"
        >
            <div class="space-y-3">
                <div class="p-3.5 bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 rounded-md flex items-start gap-3">
                    <div class="p-2 bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 rounded-md shrink-0 mt-0.5">
                        <Undo2 class="w-5 h-5" />
                    </div>
                    <div class="text-xs text-amber-900 dark:text-amber-200 leading-relaxed">
                        <p class="font-bold mb-1">Kembalikan Status ke Draf</p>
                        Dokumen akan ditarik dari antrean verifikasi / portal klien dan statusnya dikembalikan menjadi <strong>Draf</strong> sehingga Anda dapat mengedit kembali rincian produk dan harga.
                    </div>
                </div>
            </div>
            <template #footer>
                <SecondaryButton label="Batal" @click="showRevertDraftModal = false" :disabled="isSubmitting" />
                <PrimaryButton 
                    label="Tarik ke Draf" 
                    :icon="Undo2" 
                    class="!bg-amber-600 hover:!bg-amber-700 !border-amber-600 text-white shadow-2xs" 
                    @click="revertDraft" 
                    :loading="isSubmitting"
                    :disabled="isSubmitting" 
                />
            </template>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
