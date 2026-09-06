<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import { 
    FileText, CheckCircle2, XCircle, Printer, ArrowLeft, 
    Building2, AlertCircle, Clock, Calendar, MessageSquare, 
    User, ShoppingBag, Info, HelpCircle, ShieldCheck, Tag, RotateCcw,
    History, Send, Diff
} from 'lucide-vue-next';
import Badge from '@/Components/Badge.vue';
import InputNumber from 'primevue/inputnumber';

const props = defineProps({
    quotation: Object,
});

const getClientLogBadge = (action) => {
    switch (action) {
        case 'sent':
            return { label: 'Penawaran Diterbitkan', class: 'bg-sky-50 text-sky-700 dark:bg-sky-950/60 dark:text-sky-300 border border-sky-200 dark:border-sky-800' };
        case 'revision_requested':
            return { label: 'Permintaan Revisi', class: 'bg-amber-50 text-amber-700 dark:bg-amber-950/60 dark:text-amber-300 border border-amber-200 dark:border-amber-800' };
        case 'revision_rejected':
            return { label: 'Revisi Ditolak Sales', class: 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-200 dark:border-rose-800' };
        case 'accepted':
            return { label: 'Penawaran Disetujui', class: 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800' };
        case 'rejected':
            return { label: 'Penawaran Ditolak', class: 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-200 dark:border-rose-800' };
        case 'revert_to_draft':
            return { label: 'Persetujuan Dibatalkan', class: 'bg-orange-50 text-orange-700 dark:bg-orange-950/60 dark:text-orange-300 border border-orange-200 dark:border-orange-800' };
        case 'cancelled':
            return { label: 'Penawaran Dibatalkan', class: 'bg-rose-50 text-rose-700 dark:bg-rose-950/60 dark:text-rose-300 border border-rose-200 dark:border-rose-800' };
        case 'reorganize':
            return { label: 'Pembaruan Nomor', class: 'bg-blue-50 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200 dark:border-blue-800' };
        default:
            return { label: 'Pembaruan Dokumen', class: 'bg-gray-50 text-gray-700 dark:bg-gray-800 dark:text-gray-300 border border-gray-200 dark:border-gray-700' };
    }
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { 
        style: 'currency', 
        currency: 'IDR', 
        minimumFractionDigits: 0 
    }).format(val || 0);
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', { 
        year: 'numeric', 
        month: 'long', 
        day: 'numeric' 
    });
};

const isExpired = computed(() => {
    if (!props.quotation?.valid_until || props.quotation?.status === 'accepted') return false;
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    return new Date(props.quotation.valid_until) < today;
});

const getStatusBadge = (status) => {
    if (isExpired.value && status !== 'rejected') {
        return { 
            label: 'Kadaluarsa', 
            color: 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700', 
            icon: Clock 
        };
    }
    switch (status) {
        case 'sent':
            return { 
                label: 'Menunggu Tanggapan', 
                color: 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60', 
                icon: Clock 
            };
        case 'accepted':
            return { 
                label: 'Disetujui', 
                color: 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60', 
                icon: CheckCircle2 
            };
        case 'rejected':
            return { 
                label: 'Ditolak', 
                color: 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60', 
                icon: XCircle 
            };
        case 'revision_requested':
            return { 
                label: 'Permintaan Revisi', 
                color: 'bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800/60', 
                icon: AlertCircle 
            };
        case 'negotiation':
            return { 
                label: 'Usulan Rekonsiliasi Admin', 
                color: 'bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/60', 
                icon: ArrowRightLeft 
            };
        case 'expired':
            return { 
                label: 'Kadaluarsa', 
                color: 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700', 
                icon: Clock 
            };
        default:
            return { 
                label: status, 
                color: 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700', 
                icon: FileText 
            };
    }
};

const getWorkflowDetails = computed(() => {
    const status = props.quotation?.status;
    if (isExpired.value && status !== 'accepted' && status !== 'rejected') {
        return {
            variant: 'slate',
            title: 'PENAWARAN TELAH KADALUARSA',
            description: 'Masa berlaku penawaran harga ini telah berakhir. Silakan hubungi tim penjualan kami jika perusahaan Anda membutuhkan penerbitan penawaran harga yang baru.',
            icon: Clock
        };
    }
    switch (status) {
        case 'sent':
            return {
                variant: 'amber',
                title: 'MENUNGGU PERSETUJUAN ANDA',
                description: 'Tim sales telah menerbitkan dan mengirimkan penawaran harga ini. Anda dapat menyetujui, meminta revisi, atau menolaknya sebelum masa berlaku berakhir.',
                icon: Clock
            };
        case 'accepted':
            return {
                variant: 'emerald',
                title: 'PENAWARAN TELAH DISETUJUI',
                description: 'Anda telah menyetujui penawaran harga ini. Tim penjualan kami akan segera memproses penerbitan Sales Order dan pengiriman pesanan.',
                icon: CheckCircle2
            };
        case 'revision_requested':
            return {
                variant: 'sky',
                title: 'PERMINTAAN REVISI DIAJUKAN',
                description: 'Permintaan perubahan/revisi Anda telah dikirimkan ke tim sales. Kami sedang meninjau catatan Anda dan akan segera memperbarui dokumen penawaran.',
                icon: AlertCircle
            };
        case 'negotiation':
            return {
                variant: 'indigo',
                title: 'TINJAU USULAN BALASAN (REKONSILIASI) ADMIN',
                description: 'Tim sales telah merespons pengajuan perubahan Anda dengan memberikan rincian harga baru (Counter-Proposal). Silakan tinjau dan tanggapi usulan tersebut.',
                icon: ArrowRightLeft
            };
        case 'rejected':
            return {
                variant: 'rose',
                title: 'PENGAJUAN PENOLAKAN TELAH DIKIRIM',
                description: props.quotation?.client_note
                    ? `Anda telah mengajukan penolakan dengan alasan: "${props.quotation.client_note}". Menunggu konfirmasi tim sales apakah penolakan disetujui (dibatalkan) atau tim sales akan memberikan penawaran alternatif.`
                    : 'Anda telah mengajukan penolakan terhadap penawaran harga ini. Menunggu konfirmasi tim sales apakah penolakan disetujui (dibatalkan) atau tim sales akan memberikan penawaran alternatif.',
                icon: XCircle
            };
        case 'expired':
            return {
                variant: 'slate',
                title: 'PENAWARAN KADALUARSA',
                description: 'Masa berlaku penawaran harga ini telah habis.',
                icon: Clock
            };
        default:
            return {
                variant: 'slate',
                title: 'STATUS DOKUMEN',
                description: `Status penawaran: ${status}`,
                icon: FileText
            };
    }
});

const canAct = computed(() => ['sent', 'accepted'].includes(props.quotation?.status) && !isExpired.value);

// Modal / BottomSheet State
const showActionModal = ref(false);
const showHistoryModal = ref(false);
const showCancelApprovalModal = ref(false);
const isProcessing = ref(false);
const actionType = ref(''); // 'approve', 'reject', 'revise'
const form = useForm({
    note: '',
    items: (props.quotation?.items || []).map(item => {
        let currentDiscPercent = 0;
        if (item.discounts && Array.isArray(item.discounts) && item.discounts.length > 0) {
            const firstDisc = item.discounts[0];
            if (firstDisc.type === 'percentage') {
                currentDiscPercent = Number(firstDisc.value) || 0;
            }
        }
        return {
            product_id: item.product_id,
            description: item.description || '',
            quantity: Number(item.quantity) || 1,
            unit_price: Number(item.price_per_unit) || 0,
            discount_percent: currentDiscPercent,
            unit_name: item.product?.unit?.name || 'Unit'
        };
    })
});

const calculateItemTotal = (item) => {
    if (!item) return 0;
    const qty = Number(item.quantity) || 0;
    const price = Number(item.unit_price) || 0;
    const subtotal = qty * price;
    const discPercent = Number(item.discount_percent) || 0;
    const disc = subtotal * (discPercent / 100);
    return subtotal - disc;
};

// =========================================================================
// REVISION DETAIL & COMPARISON LOGIC (Review Klien Tanpa Menimpa Dokumen Asli)
// =========================================================================
const latestRevisionLog = computed(() => {
    if (!props.quotation?.logs) return null;
    return [...props.quotation.logs].reverse().find(log => log.action === 'revision_requested' && (log.payload || log.details || log.notes));
});

const latestRevisionRejectedLog = computed(() => {
    if (!props.quotation?.logs) return null;
    return [...props.quotation.logs].reverse().find(log => log.action === 'revision_rejected');
});

const latestReconciliationLog = computed(() => {
    if (!props.quotation?.logs) return null;
    return [...props.quotation.logs].reverse().find(log => log.action === 'reconciled');
});

const revisionData = computed(() => {
    if (!latestRevisionLog.value) return null;
    const payload = latestRevisionLog.value.payload || latestRevisionLog.value.details;
    const items = payload ? (Array.isArray(payload) ? payload : (payload.items || payload.proposed_items || [])) : [];
    const note = (payload && (payload.notes || payload.note)) || latestRevisionLog.value.notes || props.quotation?.client_note;
    
    return {
        actor_name: latestRevisionLog.value.actor_name || 'Perusahaan Anda',
        created_at: latestRevisionLog.value.created_at,
        note: note,
        items: items
    };
});

const hasRevisionDetails = computed(() => {
    return Boolean(
        props.quotation?.status === 'revision_requested' || 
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
        return parseFloat(props.quotation?.total_amount) || 0;
    }
    return revisionData.value.items.reduce((sum, item) => sum + calcProposedItemSubtotal(item), 0);
});

const totalAmountDifference = computed(() => {
    const original = parseFloat(props.quotation?.total_amount) || 0;
    const proposed = proposedTotalAmount.value;
    return proposed - original;
});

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

const cancelForm = useForm({
    reason: ''
});

const openActionModal = (type) => {
    actionType.value = type;
    form.note = '';
    form.clearErrors();
    form.items = (props.quotation?.items || []).map(item => {
        let currentDiscPercent = 0;
        if (item.discounts && Array.isArray(item.discounts) && item.discounts.length > 0) {
            const firstDisc = item.discounts[0];
            if (firstDisc.type === 'percentage') {
                currentDiscPercent = Number(firstDisc.value) || 0;
            }
        }
        return {
            product_id: item.product_id,
            description: item.description || '',
            quantity: Number(item.quantity) || 1,
            unit_price: Number(item.price_per_unit) || 0,
            discount_percent: currentDiscPercent,
            unit_name: item.product?.unit?.name || 'Unit'
        };
    });
    showActionModal.value = true;
};

const closeActionModal = () => {
    showActionModal.value = false;
    form.note = '';
    form.clearErrors();
};

const modalConfig = computed(() => {
    if (actionType.value === 'approve') {
        return {
            title: 'Setujui Penawaran Harga',
            description: 'Anda akan menyetujui penawaran harga ini. Anda dapat menambahkan catatan tambahan (opsional) untuk tim sales.',
            placeholder: 'Tuliskan catatan tambahan atau instruksi pengiriman (opsional)...',
            buttonLabel: 'Konfirmasi Setujui',
            buttonClass: 'bg-emerald-600 hover:bg-emerald-700 text-white',
            icon: CheckCircle2
        };
    }
    if (actionType.value === 'reject') {
        return {
            title: 'Ajukan Penolakan Penawaran',
            description: 'Silakan berikan alasan mengapa Anda menolak penawaran ini agar tim sales kami dapat meninjau dan mempertimbangkan alternatif yang lebih baik atau menyetujui pembatalan.',
            placeholder: 'Tuliskan alasan penolakan secara jelas (wajib)...',
            buttonLabel: 'Kirim Pengajuan Tolak',
            buttonClass: 'bg-rose-600 hover:bg-rose-700 text-white',
            icon: XCircle
        };
    }
    if (actionType.value === 'revise') {
        return {
            title: 'Minta Revisi Penawaran',
            description: 'Silakan jelaskan bagian mana dari penawaran harga (kuantitas, harga, spesifikasi, atau pengiriman) yang ingin Anda ubah.',
            placeholder: 'Tuliskan rincian revisi yang Anda inginkan (wajib)...',
            buttonLabel: 'Kirim Permintaan Revisi',
            buttonClass: 'bg-sky-600 hover:bg-sky-700 text-white',
            icon: AlertCircle
        };
    }
    return { title: '', description: '', placeholder: '', buttonLabel: 'Kirim', buttonClass: '', icon: FileText };
});

const submitAction = () => {
    if (['reject', 'revise'].includes(actionType.value) && !form.note.trim()) {
        form.setError('note', actionType.value === 'reject' ? 'Alasan penolakan wajib diisi.' : 'Catatan rincian revisi wajib diisi.');
        return;
    }

    const routeName = `client.sales-quotations.${actionType.value === 'revise' ? 'requestRevision' : actionType.value}`;
    
    let submitData = {
        preserveScroll: true,
        onSuccess: () => {
            closeActionModal();
        }
    };

    if (actionType.value === 'revise') {
        const payloadItems = form.items.map(item => ({
            product_id: item.product_id,
            description: item.description,
            quantity: Number(item.quantity) || 1,
            unit_price: Number(item.unit_price) || 0,
            price_per_unit: Number(item.unit_price) || 0,
            discounts: Number(item.discount_percent) > 0 ? [{ type: 'percentage', value: Number(item.discount_percent) }] : [],
            subtotal: calculateItemTotal(item)
        }));
        
        form.transform(data => ({
            note: data.note,
            notes: data.note,
            items: payloadItems,
            proposed_items: payloadItems
        })).post(route(routeName, props.quotation.quotation_id), submitData);
    } else {
        form.transform(data => ({
            note: data.note,
            notes: data.note
        })).post(route(routeName, props.quotation.quotation_id), submitData);
    }
};

const executeCancelApproval = () => {
    cancelForm.post(route('client.sales-quotations.cancelApproval', props.quotation.quotation_id), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelApprovalModal.value = false;
            cancelForm.reset();
        }
    });
};

const printQuotation = () => {
    window.open(route('client.sales-quotations.print', props.quotation.quotation_id), '_blank');
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Penawaran #${quotation.quotation_number}`" />

        <!-- Header Halaman Detail Sesuai Panduan design.md -->
        <PageHeader 
            :title="`Penawaran: ${quotation.quotation_number}`" 
            subtitle="Surat penawaran harga resmi dari perusahaan."
            :backUrl="route('client.sales-quotations.index')"
        >
            <template #actions>
                <SecondaryButton 
                    :icon="Printer" 
                    label="Cetak PDF" 
                    @click="printQuotation" 
                />
                <SecondaryButton 
                    :icon="History" 
                    label="Log Aktivitas" 
                    @click="showHistoryModal = true" 
                    class="!text-slate-600 hover:!bg-slate-100" 
                />
            </template>
        </PageHeader>

        <div class="space-y-6">
            <!-- =========================================================================
                 1. WORKFLOW ACTION CARD / STATUS BANNER (Sesuai Aturan design.md Rule 6)
            ========================================================================== -->
            <WorkflowActionCard 
                :title="getWorkflowDetails.title"
                :description="getWorkflowDetails.description"
                :variant="getWorkflowDetails.variant"
                :icon="getWorkflowDetails.icon"
            >
                <template #actions v-if="canAct">
                    <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        <PrimaryButton 
                            v-if="quotation.status === 'sent'"
                            :icon="CheckCircle2"
                            label="Setujui Penawaran"
                            class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-sm w-full sm:w-auto justify-center"
                            @click="openActionModal('approve')"
                        />
                        <SecondaryButton 
                            v-if="quotation.status === 'sent'"
                            :icon="RotateCcw"
                            label="Minta Revisi"
                            class="w-full sm:w-auto justify-center"
                            @click="openActionModal('revise')"
                        />
                        <DangerButton 
                            v-if="quotation.status === 'sent'"
                            :icon="XCircle"
                            label="Tolak"
                            variant="outline"
                            class="w-full sm:w-auto justify-center"
                            @click="openActionModal('reject')"
                        />
                        <SecondaryButton 
                            v-if="quotation.status === 'accepted' && !quotation.order"
                            :icon="RotateCcw"
                            label="Batalkan Persetujuan"
                            class="!text-amber-600 hover:!bg-amber-50 w-full sm:w-auto justify-center"
                            @click="showCancelApprovalModal = true"
                        />
                    </div>
                </template>
            </WorkflowActionCard>

            <!-- BANNER PEMBERITAHUAN PENOLAKAN REVISI DARI TIM SALES (JIKA ADA) -->
            <div 
                v-if="quotation.status === 'sent' && latestRevisionRejectedLog" 
                class="rounded-xl p-4 sm:p-5 flex items-start gap-3.5 shadow-sm border bg-amber-50/95 dark:bg-amber-950/40 border-amber-200 dark:border-amber-800/80"
            >
                <div class="p-2.5 rounded-xl shrink-0 bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300">
                    <AlertCircle class="w-5 h-5" />
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-amber-900 dark:text-amber-200">
                                Tanggapan Tim Sales (Permintaan Revisi Ditolak):
                            </h4>
                            <span class="text-[10px] bg-amber-200 dark:bg-amber-800/80 text-amber-900 dark:text-amber-100 font-bold px-2 py-0.5 rounded-full">
                                Penawaran Awal Berlaku
                            </span>
                        </div>
                        <span class="text-[11px] text-amber-800/70 dark:text-amber-300/70 font-mono">
                            {{ formatDate(latestRevisionRejectedLog.created_at) }}
                        </span>
                    </div>
                    <p class="mt-1.5 text-sm font-medium text-amber-950 dark:text-amber-100 whitespace-pre-wrap leading-relaxed italic">
                        "{{ latestRevisionRejectedLog.notes }}"
                    </p>
                </div>
            </div>

            <!-- BANNER REKONSILIASI ADMIN (NEGOTIATION) -->
            <div 
                v-if="quotation.status === 'negotiation' && latestReconciliationLog" 
                class="mb-6 p-4 bg-indigo-50 dark:bg-indigo-950/40 border-l-4 border-indigo-600 rounded-lg shadow-sm flex flex-col sm:flex-row sm:items-center gap-4 text-sm"
            >
                <div class="p-2.5 bg-white dark:bg-indigo-900/60 rounded-full text-indigo-600 shadow-sm shrink-0 mx-auto sm:mx-0">
                    <ArrowRightLeft class="w-6 h-6" />
                </div>
                <div class="flex-1 text-center sm:text-left">
                    <h4 class="font-bold text-indigo-900 dark:text-indigo-200 text-base">Tinjau Usulan Balasan (Rekonsiliasi) Admin</h4>
                    <p class="text-indigo-700 dark:text-indigo-400 mt-1">Admin telah merespons pengajuan revisi Anda dengan rincian penyesuaian (Counter-Proposal).</p>
                </div>
                <div class="shrink-0 flex justify-center mt-2 sm:mt-0">
                    <Link 
                        :href="route('client.sales-quotations.reviewReconciliation', quotation.quotation_id)" 
                        class="inline-flex items-center gap-2 px-4 py-2 text-sm font-bold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition-colors"
                    >
                        Tinjau Sekarang
                    </Link>
                </div>
            </div>

            <!-- BANNER TANGGAPAN / CATATAN DARI PERUSAHAAN ANDA (JIKA ADA) -->
            <div 
                v-if="quotation.client_note || (revisionData && revisionData.note)" 
                class="rounded-xl p-4 sm:p-5 flex items-start gap-3.5 shadow-sm border"
                :class="quotation.status === 'rejected'
                    ? 'bg-rose-50/95 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800/80'
                    : 'bg-sky-50/95 dark:bg-sky-950/40 border-sky-200 dark:border-sky-800/80'"
            >
                <div 
                    class="p-2.5 rounded-xl shrink-0"
                    :class="quotation.status === 'rejected'
                        ? 'bg-rose-100 dark:bg-rose-900/60 text-rose-700 dark:text-rose-300'
                        : 'bg-sky-100 dark:bg-sky-900/60 text-sky-700 dark:text-sky-300'"
                >
                    <MessageSquare class="w-5 h-5" />
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <h4 
                                class="text-xs font-bold uppercase tracking-wider"
                                :class="quotation.status === 'rejected' ? 'text-rose-900 dark:text-rose-200' : 'text-sky-900 dark:text-sky-200'"
                            >
                                {{ quotation.status === 'rejected' ? 'Alasan Penolakan dari Perusahaan Anda:' : (quotation.status === 'revision_requested' ? 'Catatan Permintaan Revisi Anda:' : 'Catatan Tanggapan:') }}
                            </h4>
                            <span 
                                v-if="quotation.status === 'revision_requested'" 
                                class="text-[10px] bg-sky-200 dark:bg-sky-800/80 text-sky-900 dark:text-sky-100 font-bold px-2 py-0.5 rounded-full"
                            >
                                Menunggu Peninjauan Sales
                            </span>
                            <span 
                                v-else-if="quotation.status === 'rejected'" 
                                class="text-[10px] bg-rose-200 dark:bg-rose-800/80 text-rose-900 dark:text-rose-100 font-bold px-2 py-0.5 rounded-full"
                            >
                                Pengajuan Tolak
                            </span>
                        </div>
                        <span v-if="revisionData?.created_at && quotation.status === 'revision_requested'" class="text-[11px] text-sky-800/70 dark:text-sky-300/70 font-mono">
                            Diajukan: {{ formatDate(revisionData.created_at) }}
                        </span>
                    </div>
                    <p 
                        class="mt-1.5 text-sm font-medium whitespace-pre-wrap leading-relaxed italic"
                        :class="quotation.status === 'rejected' ? 'text-rose-950 dark:text-rose-100' : 'text-sky-950 dark:text-sky-100'"
                    >
                        "{{ (revisionData && revisionData.note) || quotation.client_note }}"
                    </p>
                </div>
            </div>

            <!-- DOKUMEN UTAMA FULL WIDTH (ERP KLASIK DENSE) -->
            <CardWrapper class="overflow-hidden">
                <div class="p-0">
                    <!-- KOP DOKUMEN & INFORMASI UTAMA -->
                    <div class="flex flex-col md:flex-row justify-between p-6 sm:p-8 border-b border-gray-200 dark:border-gray-800 gap-8 bg-white dark:bg-gray-900">
                        
                        <!-- SISI KIRI: JUDUL DOKUMEN & INFORMASI KLIEN -->
                        <div class="flex-1 space-y-6">
                            <div>
                                <h2 class="text-2xl sm:text-3xl font-black text-gray-900 dark:text-white uppercase tracking-widest">SALES QUOTATION</h2>
                                <p class="text-xs font-mono font-bold text-gray-500 mt-1 uppercase tracking-wider">{{ quotation?.quotation_number }}</p>
                            </div>
                            
                            <div class="p-4 bg-gray-50/70 dark:bg-gray-800/40 rounded-xl border border-gray-200/80 dark:border-gray-700/60 max-w-xl">
                                <p class="text-[10px] font-bold text-gray-400 dark:text-gray-500 uppercase tracking-widest mb-2 flex items-center gap-1.5 border-b border-gray-200 dark:border-gray-700 pb-1.5">
                                    <Building2 :size="13" /> Penawaran Kepada:
                                </p>
                                <h3 class="text-base font-bold text-gray-900 dark:text-white">{{ quotation?.client?.client_name || '-' }}</h3>
                                <p class="text-xs text-gray-600 dark:text-gray-400 mt-1 leading-relaxed whitespace-pre-wrap">{{ quotation?.client?.address || 'Alamat tidak tersedia' }}</p>
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-gray-600 dark:text-gray-400 mt-2 pt-2 border-t border-gray-150 dark:border-gray-800">
                                    <span v-if="quotation?.client?.person_in_charge">
                                        PIC: <strong class="text-gray-800 dark:text-gray-200">{{ quotation.client.person_in_charge }}</strong>
                                    </span>
                                    <span v-if="quotation?.client?.email">
                                        Email: <strong class="text-gray-800 dark:text-gray-200">{{ quotation.client.email }}</strong>
                                    </span>
                                    <span v-if="quotation?.client?.phone_numbers || quotation?.client?.phone">
                                        Telp: <strong class="text-gray-800 dark:text-gray-200">{{ quotation.client.phone_numbers || quotation.client.phone }}</strong>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- SISI KANAN: NOMOR & INFORMASI DOKUMEN -->
                        <div class="md:w-80 space-y-4">
                            <div class="text-left md:text-right">
                                <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Nomor Penawaran</p>
                                <p class="text-xl font-black text-indigo-600 dark:text-indigo-400 font-mono">{{ quotation?.quotation_number }}</p>
                            </div>
                            
                            <div class="w-full border-t border-gray-100 dark:border-gray-800 my-2"></div>
                            
                            <!-- KOTAK INFORMASI DOKUMEN -->
                            <div class="grid grid-cols-2 gap-x-4 gap-y-2.5 text-xs text-left w-full bg-gray-50/70 dark:bg-gray-800/40 p-4 rounded-xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs">
                                <span class="text-gray-500">Tgl. Penawaran:</span>
                                <span class="font-bold text-gray-900 dark:text-white text-right font-mono">{{ formatDate(quotation?.quotation_date) }}</span>
                                
                                <span class="text-gray-500" v-if="quotation?.valid_until">Berlaku Hingga:</span>
                                <span class="font-bold text-amber-600 dark:text-amber-400 text-right font-mono" v-if="quotation?.valid_until">{{ formatDate(quotation?.valid_until) }}</span>

                                <span class="text-gray-500">Sales PIC:</span>
                                <span class="font-bold text-gray-900 dark:text-white text-right truncate">{{ quotation?.creator?.full_name || quotation?.creator?.name || 'Sistem' }}</span>

                                <span class="text-gray-500">Status:</span>
                                <div class="text-right">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-bold" :class="getStatusBadge(quotation?.status).color">
                                        {{ getStatusBadge(quotation?.status).label }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BAGIAN TABEL ITEM & RINGKASAN FINANSIAL -->
                    <div class="p-6 sm:p-8 space-y-8 bg-white dark:bg-gray-900">
                        
                        <!-- TABEL ITEM PENAWARAN (TERINTEGRASI PERBANDINGAN REVISI) -->
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <div class="flex items-center gap-2">
                                    <h3 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                        Rincian Produk & Jasa
                                    </h3>
                                    <span 
                                        v-if="quotation.status === 'revision_requested'" 
                                        class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-100 dark:bg-sky-900/60 text-sky-800 dark:text-sky-200 border border-sky-300 dark:border-sky-700"
                                    >
                                        <Diff :size="11" /> Menampilkan Usulan Perubahan Anda
                                    </span>
                                    <span 
                                        v-else-if="hasPastRevision" 
                                        class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800"
                                    >
                                        <CheckCircle2 :size="11" /> Versi Rekonsiliasi Terkini
                                    </span>
                                </div>
                            </div>

                            <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-xl bg-white dark:bg-gray-900">
                                <table class="w-full text-left border-collapse min-w-[720px]">
                                    <thead>
                                        <tr class="bg-gray-50/80 dark:bg-gray-800/80 text-[11px] uppercase tracking-wider text-gray-600 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700">
                                            <th class="p-3.5 font-bold w-12 text-center">No.</th>
                                            <th class="p-3.5 font-bold min-w-[220px]">Deskripsi Barang / Jasa</th>
                                            <th class="p-3.5 font-bold text-center w-36">Qty</th>
                                            <th class="p-3.5 font-bold text-right w-44">Harga Satuan</th>
                                            <th class="p-3.5 font-bold text-center w-36">Diskon</th>
                                            <th class="p-3.5 font-bold text-right w-40">Jumlah</th>
                                            <th v-if="quotation.status === 'revision_requested'" class="p-3.5 font-bold text-center w-24">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                                        <tr v-for="(item, index) in quotation?.items || []" :key="item.item_id || index" class="hover:bg-gray-50/60 dark:hover:bg-gray-800/30 transition-colors">
                                            <td class="p-3.5 text-center text-gray-500 font-medium">{{ index + 1 }}</td>
                                            
                                            <!-- Deskripsi Barang / Jasa -->
                                            <td class="p-3.5">
                                                <div class="font-bold text-gray-900 dark:text-white text-sm">{{ item.product?.product_name || item.description || '-' }}</div>
                                                <div class="text-[11px] text-gray-500 dark:text-gray-400 mt-1" v-if="item.description && item.description !== item.product?.product_name">{{ item.description }}</div>
                                                <div 
                                                    v-if="quotation.status === 'revision_requested' && getProposedItem(item, index)?.description && getProposedItem(item, index).description !== item.description" 
                                                    class="mt-1 text-[11px] text-sky-700 dark:text-sky-300 bg-sky-50 dark:bg-sky-900/30 px-2 py-0.5 rounded border border-sky-200 dark:border-sky-800/50 inline-block"
                                                >
                                                    Usulan Catatan: {{ getProposedItem(item, index).description }}
                                                </div>
                                            </td>

                                            <!-- Qty -->
                                            <td class="p-3.5 text-center font-mono font-medium">
                                                <div v-if="quotation.status === 'revision_requested' && hasQtyDiff(item, getProposedItem(item, index))" class="space-y-0.5">
                                                    <div class="line-through text-gray-400 text-xs">
                                                        {{ Number(item.quantity) }} {{ item.product?.unit?.unit_code || 'Pcs' }}
                                                    </div>
                                                    <div class="font-bold text-sky-700 dark:text-sky-400 bg-sky-50 dark:bg-sky-900/40 px-1.5 py-0.5 rounded border border-sky-200 dark:border-sky-800 text-xs inline-block">
                                                        {{ getProposedItem(item, index).quantity }} {{ item.product?.unit?.unit_code || 'Pcs' }}
                                                    </div>
                                                </div>
                                                <div v-else class="text-gray-700 dark:text-gray-300">
                                                    {{ Number(item.quantity) }} <span class="text-[10px] text-gray-400 ml-0.5">{{ item.product?.unit?.unit_code || 'Pcs' }}</span>
                                                </div>
                                            </td>

                                            <!-- Harga Satuan -->
                                            <td class="p-3.5 text-right font-mono font-medium">
                                                <div v-if="quotation.status === 'revision_requested' && hasPriceDiff(item, getProposedItem(item, index))" class="space-y-0.5">
                                                    <div class="line-through text-gray-400 text-xs">
                                                        {{ formatCurrency(item.price_per_unit) }}
                                                    </div>
                                                    <div class="font-bold text-sky-700 dark:text-sky-400 bg-sky-50 dark:bg-sky-900/40 px-1.5 py-0.5 rounded border border-sky-200 dark:border-sky-800 text-xs inline-block">
                                                        {{ formatCurrency(getProposedPrice(getProposedItem(item, index))) }}
                                                    </div>
                                                </div>
                                                <div v-else class="text-gray-700 dark:text-gray-300">
                                                    {{ formatCurrency(item.price_per_unit) }}
                                                </div>
                                            </td>

                                            <!-- Diskon -->
                                            <td class="p-3.5 text-center">
                                                <div v-if="quotation.status === 'revision_requested' && hasDiscDiff(item, getProposedItem(item, index))" class="space-y-0.5">
                                                    <div class="line-through text-gray-400 font-mono text-xs">
                                                        {{ formatOriginalDiscountLabel(item) }}
                                                    </div>
                                                    <div class="font-bold font-mono text-sky-700 dark:text-sky-400 bg-sky-50 dark:bg-sky-900/40 px-1.5 py-0.5 rounded border border-sky-200 dark:border-sky-800 text-xs inline-block">
                                                        {{ formatProposedDiscountLabel(getProposedItem(item, index)) }}
                                                    </div>
                                                </div>
                                                <div v-else-if="item.discounts && item.discounts.length > 0" class="flex flex-wrap items-center justify-center gap-1">
                                                    <span 
                                                        v-for="(d, dIdx) in item.discounts" 
                                                        :key="dIdx"
                                                        class="text-[10px] font-mono px-1.5 py-0.5 rounded bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800"
                                                    >
                                                        {{ d.type === 'percentage' ? `${d.value}%` : `Rp ${Number(d.value).toLocaleString('id-ID')}` }}
                                                    </span>
                                                </div>
                                                <span v-else class="text-gray-400">-</span>
                                            </td>

                                            <!-- Subtotal / Jumlah -->
                                            <td class="p-3.5 text-right font-mono font-bold text-gray-900 dark:text-white">
                                                <div v-if="quotation.status === 'revision_requested' && hasSubtotalDiff(item, getProposedItem(item, index))" class="space-y-0.5">
                                                    <div class="line-through text-gray-400 text-xs">
                                                        {{ formatCurrency(item.subtotal) }}
                                                    </div>
                                                    <div class="font-bold text-sky-700 dark:text-sky-300 text-xs">
                                                        {{ formatCurrency(calcProposedItemSubtotal(getProposedItem(item, index))) }}
                                                    </div>
                                                </div>
                                                <div v-else>
                                                    {{ formatCurrency(item.subtotal) }}
                                                </div>
                                            </td>

                                            <!-- Status Baris (Revisi Aktif) -->
                                            <td v-if="quotation.status === 'revision_requested'" class="p-3.5 text-center">
                                                <span 
                                                    v-if="hasItemDiff(item, getProposedItem(item, index))"
                                                    class="inline-block text-[10px] font-bold px-2 py-0.5 rounded-full bg-sky-100 dark:bg-sky-900/60 text-sky-800 dark:text-sky-200 border border-sky-300 dark:border-sky-700"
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
                        </div>

                        <!-- RINGKASAN FINANSIAL -->
                        <div class="flex flex-col sm:flex-row justify-between gap-6 sm:gap-12">
                            <!-- SISI KIRI: CATATAN & SYARAT KETENTUAN -->
                            <div class="flex-1 space-y-5">
                                <div v-if="quotation?.notes" class="bg-gray-50/70 dark:bg-gray-800/40 p-4 rounded-xl border border-gray-150 dark:border-gray-700/50">
                                    <h4 class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                                        <Info :size="14" class="text-sky-500" /> Catatan Penawaran:
                                    </h4>
                                    <p class="text-xs text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-relaxed">{{ quotation.notes }}</p>
                                </div>

                                <div v-if="quotation?.terms_conditions" class="bg-gray-50/70 dark:bg-gray-800/40 p-4 rounded-xl border border-gray-150 dark:border-gray-700/50">
                                    <h4 class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                                        <ShieldCheck :size="14" class="text-emerald-500" /> Syarat & Ketentuan Penjualan:
                                    </h4>
                                    <div class="text-xs text-gray-700 dark:text-gray-300 whitespace-pre-wrap leading-relaxed prose dark:prose-invert max-w-none prose-sm">{{ quotation.terms_conditions }}</div>
                                </div>
                            </div>

                            <!-- SISI KANAN: TABEL TOTAL -->
                            <div class="w-full sm:w-72 lg:w-80 shrink-0 space-y-3">
                                <div class="bg-gray-50/70 dark:bg-gray-800/60 p-5 rounded-xl border border-gray-200 dark:border-gray-700 space-y-3">
                                    <div class="flex justify-between items-center text-xs">
                                        <span class="text-gray-500 font-medium">Subtotal</span>
                                        <span class="font-mono text-gray-900 dark:text-gray-200">{{ formatCurrency(quotation?.subtotal) }}</span>
                                    </div>
                                    <div class="flex justify-between items-center text-xs" v-if="quotation?.discount_amount > 0">
                                        <span class="text-gray-500 font-medium">Total Diskon</span>
                                        <span class="font-mono text-rose-600 dark:text-rose-400">-{{ formatCurrency(quotation?.discount_amount) }}</span>
                                    </div>
                                    <div class="flex justify-between items-center text-xs" v-if="quotation?.ppn > 0">
                                        <span class="text-gray-500 font-medium">Pajak (PPN 12%)</span>
                                        <span class="font-mono text-amber-600 dark:text-amber-400">+{{ formatCurrency(quotation?.ppn) }}</span>
                                    </div>
                                    
                                    <div class="pt-3 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
                                        <span class="text-sm font-black text-gray-900 dark:text-white uppercase tracking-wider">TOTAL</span>
                                        <span class="text-lg font-black text-indigo-600 dark:text-indigo-400 font-mono">{{ formatCurrency(quotation?.total_amount) }}</span>
                                    </div>
                                </div>

                                <!-- Perbandingan Total Jika Status Revisi Aktif -->
                                <div v-if="quotation.status === 'revision_requested' && Math.abs(totalAmountDifference) > 0" class="p-4 bg-sky-50 dark:bg-sky-950/40 rounded-xl border border-sky-200 dark:border-sky-800 space-y-2 text-xs">
                                    <div class="flex justify-between items-center text-sky-900 dark:text-sky-200 font-medium">
                                        <span>Total Usulan Anda:</span>
                                        <span class="font-mono font-bold">{{ formatCurrency(proposedTotalAmount) }}</span>
                                    </div>
                                    <div class="flex justify-between items-center text-[11px] pt-1 border-t border-sky-200/60 dark:border-sky-800/60">
                                        <span class="text-gray-500 dark:text-gray-400">Selisih Penghematan:</span>
                                        <span class="font-mono font-bold" :class="totalAmountDifference < 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400'">
                                            {{ totalAmountDifference > 0 ? '+' : '' }}{{ formatCurrency(totalAmountDifference) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                    </div>
                </div>
            </CardWrapper>

            <!-- RIWAYAT AKTIVITAS & PERUBAHAN DOKUMEN (CLIENT PORTAL) -->
            <CardWrapper v-if="quotation.logs && quotation.logs.length > 0">
                <CardSection title="Riwayat Aktivitas & Perubahan" :icon="History">
                    <div class="space-y-3 max-h-64 overflow-y-auto pr-1">
                        <div 
                            v-for="(log, lIdx) in [...quotation.logs].reverse()" 
                            :key="lIdx"
                            class="p-3.5 bg-gray-50/70 dark:bg-gray-800/40 rounded-xl border border-gray-200/80 dark:border-gray-700/60 text-xs flex items-start gap-3"
                        >
                            <div class="p-1.5 rounded-lg bg-white dark:bg-gray-800 shadow-xs text-sky-600 dark:text-sky-400 shrink-0 mt-0.5 border border-gray-200/60 dark:border-gray-700">
                                <History :size="14" />
                            </div>
                            <div class="flex-1 min-w-0 space-y-1">
                                <div class="flex flex-wrap items-center justify-between gap-1.5">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-gray-800 dark:text-gray-200 text-xs">
                                            {{ log.actor_type === 'client' ? (quotation.client?.client_name || 'Perusahaan Anda') : 'Tim Sales (Veloxa)' }}
                                        </span>
                                        <span class="text-[10px] px-2 py-0.5 rounded-full font-bold" :class="getClientLogBadge(log.action).class">
                                            {{ getClientLogBadge(log.action).label }}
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

        <!-- =========================================================================
             3. RESPONSIVE ACTION MODAL / BOTTOM SHEET (Sesuai Aturan design.md Rule 4)
        ========================================================================== -->
        <BottomSheet 
            :show="showActionModal" 
            :header="modalConfig.title"
            :maxWidth="actionType === 'revise' ? '48rem' : '32rem'"
            @close="closeActionModal"
        >
            <div class="space-y-4 py-2">
                <p class="text-sm text-slate-600 dark:text-slate-400 leading-relaxed">
                    {{ modalConfig.description }}
                </p>
                
                <div v-if="actionType === 'revise'" class="space-y-4">
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                        <table class="w-full text-left border-collapse whitespace-nowrap min-w-[600px]">
                            <thead>
                                <tr class="bg-gray-50/80 dark:bg-gray-800/80 text-[10px] uppercase tracking-wider text-gray-600 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700">
                                    <th class="p-2 font-bold min-w-[200px]">Produk & Catatan</th>
                                    <th class="p-2 font-bold w-24 text-center">Qty</th>
                                    <th class="p-2 font-bold w-32 text-right">Harga (Rp)</th>
                                    <th class="p-2 font-bold w-24 text-center">Disc (%)</th>
                                    <th class="p-2 font-bold w-32 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                                <tr v-for="(item, index) in form.items" :key="index">
                                    <td class="p-2">
                                        <div class="font-bold text-gray-900 dark:text-white">{{ (quotation.items[index]?.product?.product_name || '-') }}</div>
                                        <input type="text" v-model="item.description" class="mt-1 block w-full text-xs rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500" placeholder="Catatan perubahan..." />
                                    </td>
                                    <td class="p-2">
                                        <InputNumber v-model="item.quantity" :min="1" fluid class="!text-xs w-full text-center" />
                                    </td>
                                    <td class="p-2">
                                        <InputNumber v-model="item.unit_price" :min="0" fluid class="!text-xs w-full text-right" />
                                    </td>
                                    <td class="p-2">
                                        <InputNumber v-model="item.discount_percent" :min="0" :max="100" fluid class="!text-xs w-full text-center" />
                                    </td>
                                    <td class="p-2 text-right font-mono font-bold text-gray-900 dark:text-white pt-3">
                                        {{ formatCurrency(calculateItemTotal(item)) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Catatan Tanggapan <span v-if="['reject', 'revise'].includes(actionType)" class="text-rose-500">*</span>
                    </label>
                    <TextareaInput 
                        v-model="form.note"
                        rows="4"
                        :placeholder="modalConfig.placeholder"
                        :errorMessage="form.errors.note || form.errors.notes"
                        class="w-full text-sm"
                    />
                </div>
            </div>

            <template #footer>
                <SecondaryButton 
                    label="Batal" 
                    :disabled="form.processing"
                    @click="closeActionModal" 
                />
                <button
                    type="button"
                    :disabled="form.processing || (['reject', 'revise'].includes(actionType) && !form.note.trim())"
                    @click="submitAction"
                    class="px-4 py-2 text-sm font-semibold rounded-lg transition-colors flex items-center justify-center gap-2 shadow-xs disabled:opacity-50 disabled:cursor-not-allowed"
                    :class="modalConfig.buttonClass"
                >
                    <component :is="modalConfig.icon" class="w-4 h-4" />
                    {{ form.processing ? 'Memproses...' : modalConfig.buttonLabel }}
                </button>
            </template>
        </BottomSheet>

        <!-- CANCEL APPROVAL MODAL -->
        <BottomSheet 
            :show="showCancelApprovalModal" 
            header="Batalkan Persetujuan"
            maxWidth="32rem"
            @close="showCancelApprovalModal = false; cancelForm.reset();"
        >
            <div class="space-y-4 py-2">
                <div class="bg-amber-50 dark:bg-amber-950/40 p-4 rounded-lg border border-amber-200 dark:border-amber-900">
                    <p class="text-sm text-amber-800 dark:text-amber-200 leading-relaxed font-medium">
                        Anda akan membatalkan persetujuan untuk penawaran harga ini. Proses ini akan mengembalikan status penawaran ke "Draf" di sisi kami.
                    </p>
                </div>
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                        Alasan Pembatalan <span class="text-rose-500">*</span>
                    </label>
                    <TextareaInput 
                        v-model="cancelForm.reason"
                        rows="4"
                        placeholder="Berikan alasan yang jelas mengapa Anda membatalkan persetujuan ini..."
                        :errorMessage="cancelForm.errors.reason"
                        class="w-full text-sm"
                    />
                </div>
            </div>

            <template #footer>
                <SecondaryButton 
                    label="Tutup" 
                    :disabled="cancelForm.processing"
                    @click="showCancelApprovalModal = false; cancelForm.reset();" 
                />
                <button
                    type="button"
                    :disabled="cancelForm.processing || !cancelForm.reason.trim()"
                    @click="executeCancelApproval"
                    class="px-4 py-2 text-sm font-semibold rounded-lg transition-colors flex items-center justify-center gap-2 shadow-xs bg-amber-600 hover:bg-amber-700 text-white disabled:opacity-50 disabled:cursor-not-allowed"
                >
                    <RotateCcw class="w-4 h-4" />
                    {{ cancelForm.processing ? 'Memproses...' : 'Konfirmasi Batalkan' }}
                </button>
            </template>
        </BottomSheet>

        <!-- HISTORY MODAL -->
        <BottomSheet 
            :show="showHistoryModal" 
            header="Riwayat Interaksi Dokumen" 
            maxWidth="32rem" 
            @close="showHistoryModal = false"
        >
            <div class="p-6">
                <div v-if="!quotation?.logs || quotation.logs.length === 0" class="text-center py-8 text-slate-500 text-sm">
                    Belum ada riwayat interaksi untuk dokumen ini.
                </div>
                <div v-else class="space-y-6 relative before:absolute before:inset-0 before:ml-5 before:-translate-x-px md:before:mx-auto md:before:translate-x-0 before:h-full before:w-0.5 before:bg-gradient-to-b before:from-transparent before:via-slate-200 dark:before:via-slate-700 before:to-transparent">
                    <div v-for="log in quotation.logs" :key="log.log_id" class="relative flex items-center justify-between md:justify-normal md:odd:flex-row-reverse group is-active">
                        <!-- Icon -->
                        <div class="flex items-center justify-center w-10 h-10 rounded-full border-4 border-white dark:border-slate-900 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 shrink-0 md:order-1 md:group-odd:-translate-x-1/2 md:group-even:translate-x-1/2 shadow-sm z-10"
                             :class="{
                                 '!bg-sky-100 !text-sky-600': log.action === 'sent',
                                 '!bg-emerald-100 !text-emerald-600': log.action === 'accepted' || log.action === 'approved_internal',
                                 '!bg-amber-100 !text-amber-600': log.action === 'revision_requested' || log.action === 'pending_internal_approval',
                                 '!bg-rose-100 !text-rose-600': log.action === 'rejected' || log.action === 'cancelled',
                             }">
                            <Clock v-if="log.action === 'pending_internal_approval'" class="w-4 h-4" />
                            <Send v-else-if="log.action === 'sent'" class="w-4 h-4" />
                            <CheckCircle2 v-else-if="log.action === 'accepted' || log.action === 'approved_internal'" class="w-4 h-4" />
                            <AlertCircle v-else-if="log.action === 'revision_requested'" class="w-4 h-4" />
                            <XCircle v-else-if="log.action === 'rejected' || log.action === 'cancelled'" class="w-4 h-4" />
                            <RotateCcw v-else-if="log.action === 'revert_to_draft'" class="w-4 h-4" />
                            <MessageSquare v-else class="w-4 h-4" />
                        </div>
                        
                        <!-- Card -->
                        <div class="w-[calc(100%-4rem)] md:w-[calc(50%-2.5rem)] p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shadow-sm">
                            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-2">
                                <span class="text-xs font-bold"
                                      :class="{
                                          'text-slate-900 dark:text-white': log.actor_type === 'admin',
                                          'text-indigo-600 dark:text-indigo-400': log.actor_type === 'client'
                                      }">
                                    {{ log.actor_type === 'client' ? 'Perusahaan Anda' : 'Veloxa (Admin)' }}
                                </span>
                                <time class="text-[10px] text-slate-500 font-mono mt-1 sm:mt-0">{{ formatDate(log.created_at) }}</time>
                            </div>
                            <p class="text-xs text-slate-700 dark:text-slate-300 leading-relaxed font-medium whitespace-pre-line">
                                {{ log.notes }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
