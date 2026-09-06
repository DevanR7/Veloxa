<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import InvoiceReturnStatusTracker from '@/Components/UI/InvoiceReturnStatusTracker.vue';

import { 
    Check, RotateCcw, Play, FileText, Package, Trash2, 
    Contact, Calculator, Printer, CheckCircle2,
    ArrowRight, XCircle, Edit3, Send, Clock, ShieldCheck
} from 'lucide-vue-next';

const props = defineProps({
    invoiceReturn: Object,
});

const formatCurrencyCode = (val, currency = 'IDR') => new Intl.NumberFormat('id-ID', { style: 'currency', currency, minimumFractionDigits: 0 }).format(val || 0);
const formatCurrency = (val) => formatCurrencyCode(val, props.invoiceReturn?.invoice?.currency_code || 'IDR');
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const isDraft = computed(() => props.invoiceReturn.status === 'draft');
const isPendingApproval = computed(() => props.invoiceReturn.status === 'pending_approval');
const isApproved = computed(() => props.invoiceReturn.status === 'approved');
const isPosted = computed(() => props.invoiceReturn.status === 'posted');
const isCancelled = computed(() => props.invoiceReturn.status === 'cancelled');
const isTrashed = computed(() => props.invoiceReturn.deleted_at !== null);

// BottomSheet Confirmation Modal State
const showConfirmModal = ref(false);
const confirmTitle = ref('');
const confirmMessage = ref('');
const confirmActionType = ref('primary'); // 'danger' | 'success' | 'warning' | 'primary'
const confirmActionHandler = ref(null);

const openConfirm = ({ title, message, type = 'primary', onConfirm }) => {
    confirmTitle.value = title;
    confirmMessage.value = message;
    confirmActionType.value = type;
    confirmActionHandler.value = onConfirm;
    showConfirmModal.value = true;
};

const handleConfirm = () => {
    if (confirmActionHandler.value) {
        confirmActionHandler.value();
    }
    showConfirmModal.value = false;
};

const isCancelModalVisible = ref(false);
const cancelForm = useForm({
    cancel_reason: ''
});

const openCancelModal = () => {
    cancelForm.reset();
    isCancelModalVisible.value = true;
};

const submitCancel = () => {
    cancelForm.delete(route('admin.invoice-returns.destroy', props.invoiceReturn.return_id), {
        preserveScroll: true,
        onSuccess: () => {
            isCancelModalVisible.value = false;
        }
    });
};

const requestApproval = () => {
    openConfirm({
        title: 'Ajukan Persetujuan Retur',
        message: 'Apakah Anda yakin ingin mengajukan retur ini untuk persetujuan wewenang?',
        type: 'primary',
        onConfirm: () => router.post(route('admin.invoice-returns.requestApproval', props.invoiceReturn.return_id))
    });
};

const approveReturn = () => {
    openConfirm({
        title: 'Setujui Retur Penjualan',
        message: 'Apakah Anda yakin ingin menyetujui ajuan retur penjualan ini?',
        type: 'success',
        onConfirm: () => router.post(route('admin.invoice-returns.approve', props.invoiceReturn.return_id))
    });
};

const isDenyModalVisible = ref(false);
const denyForm = useForm({
    notes: ''
});

const openDenyModal = () => {
    denyForm.reset();
    isDenyModalVisible.value = true;
};

const submitDeny = () => {
    denyForm.post(route('admin.invoice-returns.deny', props.invoiceReturn.return_id), {
        preserveScroll: true,
        onSuccess: () => {
            isDenyModalVisible.value = false;
        }
    });
};

const revokeReturn = () => {
    openConfirm({
        title: 'Tarik Persetujuan Retur',
        message: 'Apakah Anda yakin ingin menarik persetujuan dan mengembalikan dokumen ini menjadi Draft?',
        type: 'warning',
        onConfirm: () => router.post(route('admin.invoice-returns.revoke', props.invoiceReturn.return_id))
    });
};

const postReturn = () => {
    openConfirm({
        title: 'Posting Retur Penjualan',
        message: 'Apakah Anda yakin ingin memposting retur ini? Tindakan ini akan menambah stok barang dan mencatat jurnal akuntansi secara resmi.',
        type: 'success',
        onConfirm: () => router.post(route('admin.invoice-returns.post', props.invoiceReturn.return_id))
    });
};

const restoreReturn = () => {
    openConfirm({
        title: 'Pulihkan Retur Penjualan',
        message: 'Apakah Anda yakin ingin memulihkan dokumen retur ini dari tong sampah?',
        type: 'primary',
        onConfirm: () => router.post(route('admin.invoice-returns.restore', props.invoiceReturn.return_id))
    });
};

const forceDeleteReturn = () => {
    openConfirm({
        title: 'Hapus Permanen Retur',
        message: 'HAPUS PERMANEN Retur ini? Data retur dan log pembatalannya akan dihapus secara fisik dari database. Tindakan ini tidak dapat dibatalkan.',
        type: 'danger',
        onConfirm: () => router.delete(route('admin.invoice-returns.forceDelete', props.invoiceReturn.return_id))
    });
};

const actionMenuItems = computed(() => {
    const items = [];

    if (isDraft.value && !isTrashed.value) {
        items.push({
            label: 'Ubah Draft Retur',
            icon: Edit3,
            command: () => router.visit(route('admin.invoice-returns.edit', props.invoiceReturn.return_id))
        });
    }

    if (!isTrashed.value) {
        items.push({ label: 'Cetak Nota Retur', icon: Printer, command: () => alert('Fitur Cetak PDF sedang dibangun.') });
    }

    if (isTrashed.value) {
        if (!isCancelled.value) {
            items.push({
                label: 'Pulihkan Dokumen',
                icon: RotateCcw,
                command: restoreReturn,
                class: 'text-indigo-600 dark:text-indigo-400 font-bold'
            });
        }
        items.push({
            label: 'Hapus Permanen',
            icon: Trash2,
            command: forceDeleteReturn,
            class: 'text-rose-600 dark:text-rose-400 font-bold'
        });
    } else if (isDraft.value || isApproved.value || isCancelled.value || isPendingApproval.value) {
        items.push({
            label: 'Hapus Retur (Ke Sampah)',
            icon: Trash2,
            class: 'text-rose-600 dark:text-rose-400',
            command: () => router.delete(route('admin.invoice-returns.destroy', props.invoiceReturn.return_id))
        });
    } else if (isPosted.value) {
        items.push({
            label: 'Batalkan Retur (Undo)',
            icon: XCircle,
            class: 'text-rose-600 dark:text-rose-400',
            command: openCancelModal
        });
    }

    return items;
});
</script>

<template>
    <Head :title="`Retur: ${invoiceReturn.return_number}`" />

    <AuthenticatedLayout>
        
        <PageHeader :title="`Dokumen Retur: ${invoiceReturn.return_number}`" subtitle="Bukti pengembalian fisik barang dan pemotongan finansial piutang.">
            <div class="flex items-center gap-2 flex-wrap">
                <ActionMenu :items="actionMenuItems" label="Opsi Dokumen" />
                <BackButton :href="route('admin.invoice-returns.index')" />
            </div>
        </PageHeader>

        <!-- Status Tracker (Horizontal Activity Timeline) -->
        <InvoiceReturnStatusTracker :status="invoiceReturn.status" class="mb-6" />

        <div class="flex gap-2 mb-4 justify-end">
            <!-- Status Badges -->
            <span v-if="isDraft && !isTrashed" class="px-3 py-1.5 bg-slate-100 text-slate-700 text-xs rounded-lg font-black uppercase tracking-wider border border-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 shadow-sm flex items-center gap-1.5"><FileText :size="14" /> DRAFT</span>
            <span v-else-if="isPendingApproval" class="px-3 py-1.5 bg-amber-50 text-amber-700 text-xs rounded-lg font-black uppercase tracking-wider border border-amber-200 dark:bg-amber-950/50 dark:text-amber-400 dark:border-amber-800 shadow-sm flex items-center gap-1.5"><Clock :size="14" /> MENUNGGU PERSETUJUAN</span>
            <span v-else-if="isApproved" class="px-3 py-1.5 bg-sky-50 text-sky-700 text-xs rounded-lg font-black uppercase tracking-wider border border-sky-200 dark:bg-sky-950/50 dark:text-sky-400 dark:border-sky-800 shadow-sm flex items-center gap-1.5"><CheckCircle2 :size="14" /> DISETUJUI</span>
            <span v-else-if="isPosted" class="px-3 py-1.5 bg-emerald-50 text-emerald-700 text-xs rounded-lg font-black uppercase tracking-wider border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-400 dark:border-emerald-800 shadow-sm flex items-center gap-1.5"><ShieldCheck :size="14" /> DIPOSTING</span>
            <span v-else-if="isCancelled" class="px-3 py-1.5 bg-rose-50 text-rose-700 text-xs rounded-lg font-black uppercase tracking-wider border border-rose-200 dark:bg-rose-950/50 dark:text-rose-400 dark:border-rose-800 shadow-sm flex items-center gap-1.5"><XCircle :size="14" /> DIBATALKAN</span>

            <span v-if="isTrashed" class="px-3 py-1.5 bg-slate-800 text-slate-100 text-xs rounded-lg font-black uppercase tracking-wider border border-slate-900 shadow-sm flex items-center gap-1.5"><Trash2 :size="14" /> DI TONG SAMPAH</span>
        </div>

        <!-- Workflow Action Card Banner -->
        <WorkflowActionCard
            v-if="isTrashed"
            variant="draft"
            :icon="Trash2"
            title="Dokumen Berada di Tong Sampah"
            :description="isCancelled ? 'Dokumen retur ini telah dibatalkan dan dihapus secara logis. Anda hanya dapat menghapusnya secara permanen.' : 'Dokumen retur ini telah dihapus (masuk tong sampah). Anda dapat memulihkannya kembali agar aktif dan dapat diproses lebih lanjut.'"
        >
            <template #actions>
                <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <PrimaryButton v-if="!isCancelled" :icon="RotateCcw" label="Pulihkan Dokumen" @click="restoreReturn" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-sm w-full sm:w-auto justify-center" />
                    <SecondaryButton :icon="Trash2" label="Hapus Permanen" @click="forceDeleteReturn" class="!border-rose-200 dark:!border-rose-900 !text-rose-600 dark:!text-rose-400 hover:!bg-rose-50 dark:hover:!bg-rose-950/50 w-full sm:w-auto justify-center" />
                </div>
            </template>
        </WorkflowActionCard>

        <WorkflowActionCard
            v-else-if="!isCancelled"
            :variant="isDraft ? 'draft' : isPendingApproval ? 'amber' : isApproved ? 'sky' : 'emerald'"
            :icon="isDraft ? FileText : isPendingApproval ? Clock : isApproved ? CheckCircle2 : ShieldCheck"
            :title="isDraft ? 'Dokumen Retur dalam Status Draft' : isPendingApproval ? 'Menunggu Persetujuan Wewenang' : isApproved ? 'Dokumen Retur Telah Disetujui' : 'Dokumen Retur Resmi Diposting'"
            :description="isDraft ? 'Dokumen ini masih berupa draft. Ajukan persetujuan bila rincian fisik barang dan nominal retur sudah sesuai.' : isPendingApproval ? 'Dokumen sedang menunggu verifikasi/persetujuan oleh pengguna dengan wewenang yang sesuai.' : isApproved ? 'Dokumen telah disetujui dan siap diposting untuk memperbarui stok barang serta jurnal akuntansi.' : 'Penyesuaian stok dan jurnal akuntansi telah berhasil dicatatkan secara resmi ke dalam sistem.'"
        >
            <template #actions>
                <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <PrimaryButton v-if="isDraft" :icon="Send" label="Ajukan Persetujuan" @click="requestApproval" class="w-full sm:w-auto justify-center" />
                    
                    <template v-if="isPendingApproval">
                        <PrimaryButton :icon="Check" label="Setujui" @click="approveReturn" class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-sm w-full sm:w-auto justify-center" />
                        <SecondaryButton :icon="XCircle" label="Tolak" @click="openDenyModal" class="!border-rose-200 dark:!border-rose-900 !text-rose-600 dark:!text-rose-400 hover:!bg-rose-50 dark:hover:!bg-rose-950/50 w-full sm:w-auto justify-center" />
                    </template>

                    <template v-if="isApproved">
                        <PrimaryButton :icon="Play" label="Posting Sekarang" @click="postReturn" class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-sm w-full sm:w-auto justify-center" />
                        <SecondaryButton :icon="RotateCcw" label="Tarik Ke Draft" @click="revokeReturn" class="w-full sm:w-auto justify-center" />
                    </template>
                </div>
            </template>
        </WorkflowActionCard>

        <!-- Banner Pembatalan jika Retur Dibatalkan -->
        <div v-if="isCancelled" class="mb-6 bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900 p-4 rounded-xl flex flex-col md:flex-row items-start gap-4">
            <div class="flex items-start gap-3 flex-1">
                <XCircle class="text-rose-500 shrink-0 mt-0.5" :size="20" />
                <div>
                    <h4 class="font-bold text-rose-800 dark:text-rose-400 text-sm">Retur Penjualan Dibatalkan</h4>
                    <p class="text-xs text-rose-700 dark:text-rose-300 mt-0.5">Dokumen ini telah divoid. Stok barang telah dikembalikan dan jurnal terkait telah di-reverse otomatis.</p>
                    
                    <div v-if="invoiceReturn.cancellation_log" class="mt-3 bg-white/70 dark:bg-slate-900/70 p-3 rounded-lg border border-rose-200/60 dark:border-rose-900/50 text-xs">
                        <div class="grid grid-cols-[100px_1fr] gap-1.5">
                            <span class="text-rose-800/70 dark:text-rose-400/70 font-medium">Dibatalkan Oleh:</span>
                            <span class="text-rose-900 dark:text-rose-300 font-bold">{{ invoiceReturn.cancellation_log.user?.full_name || 'Sistem' }}</span>
                            
                            <span class="text-rose-800/70 dark:text-rose-400/70 font-medium">Tanggal Batal:</span>
                            <span class="text-rose-900 dark:text-rose-300">{{ new Date(invoiceReturn.cancellation_log.created_at).toLocaleString('id-ID') }}</span>
                            
                            <span class="text-rose-800/70 dark:text-rose-400/70 font-medium">Alasan:</span>
                            <span class="text-rose-900 dark:text-rose-300 italic">"{{ invoiceReturn.cancellation_log.cancel_reason }}"</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <CardWrapper class="lg:col-span-2">
                <CardSection title="Informasi Relasi Dokumen" :icon="FileText">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-xs">
                        <div class="space-y-3">
                            <div class="flex justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                                <span class="text-slate-500 dark:text-slate-400">Nomor Retur Sistem:</span>
                                <span class="font-black font-mono text-slate-900 dark:text-white">{{ invoiceReturn.return_number }}</span>
                            </div>
                            <div class="flex justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                                <span class="text-slate-500 dark:text-slate-400">Tanggal Retur Klien:</span>
                                <span class="font-bold text-slate-900 dark:text-white">{{ formatDate(invoiceReturn.return_date) }}</span>
                            </div>
                            <div class="flex justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                                <span class="text-slate-500 dark:text-slate-400">Dibuat Oleh:</span>
                                <span class="font-medium text-slate-900 dark:text-white">{{ invoiceReturn.user?.full_name || 'System' }}</span>
                            </div>
                        </div>
                        
                        <div class="p-4 bg-slate-50 dark:bg-slate-800/50 rounded-lg border border-slate-200 dark:border-slate-700">
                            <div class="flex items-start gap-3 mb-3">
                                <Contact class="text-rose-500 shrink-0 mt-0.5" :size="18"/>
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Klien Pembeli</p>
                                    <p class="font-bold text-sm text-slate-900 dark:text-white">{{ invoiceReturn.client?.client_name }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3 pt-3 border-t border-slate-200 dark:border-slate-700">
                                <FileText class="text-sky-500 shrink-0 mt-0.5" :size="18"/>
                                <div>
                                    <p class="text-[10px] font-bold uppercase tracking-widest text-slate-400">Referensi Faktur Asal</p>
                                    <Link :href="route('admin.invoices.show', invoiceReturn.invoice_id)" class="font-bold text-sky-600 hover:text-sky-700 dark:text-sky-400 hover:underline flex items-center gap-1">
                                        {{ invoiceReturn.invoice?.invoice_number }}
                                        <ArrowRight :size="12" />
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>

            <CardWrapper class="h-fit">
                <CardSection title="Kalkulasi Dana Retur" :icon="Calculator" class="h-full">
                    <div class="p-4 bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900/50 rounded-lg mb-4">
                        <p class="text-[10px] text-rose-700 dark:text-rose-400 font-bold uppercase tracking-widest mb-1 flex items-center gap-1.5"><CheckCircle2 :size="13"/> Total Pengurang Tagihan</p>
                        <h3 class="text-2xl font-black text-rose-600 dark:text-rose-400 font-mono">{{ formatCurrency(invoiceReturn.total_amount) }}</h3>
                    </div>

                    <div class="space-y-1 text-xs">
                        <p class="text-slate-500 dark:text-slate-400">Penanganan Uang Retur:</p>
                        <div class="p-2 bg-slate-100 dark:bg-slate-800 rounded-md border border-slate-200 dark:border-slate-700 font-bold text-slate-800 dark:text-slate-200 text-center">
                            {{ invoiceReturn.return_handling_type === 'deduct_invoice' ? 'Potong Sisa Tagihan Faktur (-)' : 'Dititip ke Deposit Klien (+)' }}
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>
        </div>

        <CardWrapper class="mb-6">
            <CardSection title="Rincian Barang Fisik yang Dikembalikan" :icon="Package">
                <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-lg mt-2">
                    <table class="w-full text-left text-xs whitespace-nowrap">
                        <thead class="text-[10px] text-slate-500 uppercase bg-slate-50 dark:bg-slate-800 dark:text-slate-400 border-b border-slate-200 dark:border-slate-800">
                            <tr>
                                <th class="px-4 py-3 w-10 text-center">#</th>
                                <th class="px-4 py-3">Produk</th>
                                <th class="px-4 py-3 text-center border-x border-slate-200 dark:border-slate-800 bg-rose-50/50 dark:bg-rose-950/20">Qty Kembali</th>
                                <th class="px-4 py-3 text-right">Nilai / Unit (Netto)</th>
                                <th class="px-4 py-3 text-right font-bold text-slate-900 dark:text-slate-200">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                            <tr v-for="(item, index) in invoiceReturn.items" :key="item.item_id" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                                <td class="px-4 py-3 text-center font-bold text-slate-400">{{ index + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-slate-900 dark:text-white">{{ item.product?.product_name }}</div>
                                    <div class="text-[10px] font-mono text-slate-500 mt-0.5">{{ item.product?.product_code }}</div>
                                </td>
                                <td class="px-4 py-3 text-center font-bold text-rose-700 dark:text-rose-400 border-x border-slate-100 dark:border-slate-800 bg-rose-50/30 dark:bg-rose-950/10">
                                    {{ item.quantity }} <span class="text-[10px] font-normal ml-0.5 uppercase">{{ item.product?.unit?.name || 'Unit' }}</span>
                                </td>
                                <td class="px-4 py-3 text-right font-mono text-slate-600 dark:text-slate-400">{{ formatCurrency(item.price_per_unit) }}</td>
                                <td class="px-4 py-3 text-right font-black text-slate-900 dark:text-white font-mono text-sm">{{ formatCurrency(item.subtotal) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardSection>
        </CardWrapper>

        <!-- Banner Alasan Penolakan -->
        <div v-if="invoiceReturn.reject_reason && isDraft" class="mb-6 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 p-4 rounded-xl flex items-start gap-3">
            <XCircle class="text-amber-500 shrink-0 mt-0.5" :size="20" />
            <div>
                <h4 class="font-bold text-amber-800 dark:text-amber-400 text-sm mb-1">Ajuan Persetujuan Ditolak</h4>
                <div class="text-xs text-amber-700 dark:text-amber-300 whitespace-pre-wrap">{{ invoiceReturn.reject_reason }}</div>
            </div>
        </div>
        <CardWrapper>
            <CardSection title="Catatan & Alasan Retur" :icon="FileText">
                <div class="p-4 bg-slate-50 dark:bg-slate-800/50 rounded-lg border border-slate-200 dark:border-slate-700 text-xs text-slate-700 dark:text-slate-300 min-h-[80px] whitespace-pre-wrap leading-relaxed">
                    {{ invoiceReturn.notes || 'Tidak ada catatan retur yang dilampirkan.' }}
                </div>
            </CardSection>
        </CardWrapper>

        <!-- BottomSheet for cancellation confirmation (Mobile BottomSheet / Desktop Modal) -->
        <BottomSheet :show="isCancelModalVisible" header="Batalkan Retur Penjualan" maxWidth="30rem" @close="isCancelModalVisible = false">
            <div class="space-y-4">
                <div class="flex items-center gap-3 text-rose-600 dark:text-rose-400">
                    <XCircle class="w-7 h-7 shrink-0" />
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Tindakan ini akan membatalkan retur, menarik kembali stok yang sudah ditambah, dan membalikkan (reverse) jurnal akuntansi terkait.
                    </p>
                </div>

                <form @submit.prevent="submitCancel" id="cancel-show-form">
                    <TextareaInput 
                        v-model="cancelForm.cancel_reason" 
                        label="Alasan Pembatalan *" 
                        placeholder="Contoh: Salah input barang retur, salah invoice..." 
                        :rows="3"
                        :errorMessage="cancelForm.errors.cancel_reason"
                        required
                    />
                </form>
            </div>

            <template #footer>
                <SecondaryButton type="button" @click="isCancelModalVisible = false" label="Batal" />
                <PrimaryButton 
                    type="submit" 
                    form="cancel-show-form"
                    label="Konfirmasi Batal" 
                    :icon="XCircle"
                    :isLoading="cancelForm.processing"
                    class="!bg-rose-600 hover:!bg-rose-700 !border-rose-600"
                />
            </template>
        </BottomSheet>

        <!-- BottomSheet for deny approval confirmation -->
        <BottomSheet :show="isDenyModalVisible" header="Tolak Persetujuan Retur" maxWidth="30rem" @close="isDenyModalVisible = false">
            <div class="space-y-4">
                <div class="flex items-center gap-3 text-rose-600 dark:text-rose-400">
                    <XCircle class="w-7 h-7 shrink-0" />
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Tindakan ini akan menolak ajuan retur dan mengembalikannya ke status Draft. Harap berikan alasan penolakan.
                    </p>
                </div>

                <form @submit.prevent="submitDeny" id="deny-show-form">
                    <TextareaInput 
                        v-model="denyForm.notes" 
                        label="Alasan Penolakan *" 
                        placeholder="Contoh: Nominal retur tidak sesuai kesepakatan, mohon cek kembali..." 
                        :rows="3"
                        :errorMessage="denyForm.errors.notes"
                        required
                    />
                </form>
            </div>

            <template #footer>
                <SecondaryButton type="button" @click="isDenyModalVisible = false" label="Batal" />
                <PrimaryButton 
                    type="submit" 
                    form="deny-show-form"
                    label="Tolak Persetujuan" 
                    :icon="XCircle"
                    :isLoading="denyForm.processing"
                    class="!bg-rose-600 hover:!bg-rose-700 !border-rose-600"
                />
            </template>
        </BottomSheet>

        <!-- BottomSheet Modal Konfirmasi Aksi Workflow (Desktop Modal / Mobile Bottom Sheet) -->
        <BottomSheet :show="showConfirmModal" :header="confirmTitle" maxWidth="28rem" @close="showConfirmModal = false">
            <div class="space-y-4">
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    {{ confirmMessage }}
                </p>
            </div>

            <template #footer>
                <SecondaryButton type="button" @click="showConfirmModal = false" label="Batal" />
                <PrimaryButton 
                    type="button" 
                    @click="handleConfirm"
                    label="Konfirmasi"
                    :class="{
                        '!bg-rose-600 hover:!bg-rose-700 !border-rose-600': confirmActionType === 'danger',
                        '!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600': confirmActionType === 'success',
                        '!bg-amber-600 hover:!bg-amber-700 !border-amber-600': confirmActionType === 'warning',
                    }"
                />
            </template>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

