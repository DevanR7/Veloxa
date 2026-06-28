<script setup>
import { computed, ref } from 'vue';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";

// Menggunakan Komponen Standar Sistem Anda
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import Modal from '@/Components/UI/Modal.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import ActivityTimeline from '@/Components/UI/ActivityTimeline.vue'; 

import { 
    CalendarDays, Building2, FileText, CheckCircle2, XCircle, 
    Clock, Trash2, MoreVertical, Send, ArrowRightLeft, ArrowDownToLine, 
    ArrowUpFromLine, Briefcase, Check, ShieldCheck, Ban
} from 'lucide-vue-next';

const props = defineProps({
    transaction: Object,
});

const confirm = useConfirm();
const showCancelModal = ref(false);
const showRejectModal = ref(false);
const cancelForm = useForm({ cancel_reason: '' });
const rejectForm = useForm({ reject_notes: '' });

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDateTime = (dateString) => new Date(dateString).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

// --- WORKFLOW BUTTONS INTERACTION ---
const requestApproval = () => router.post(route('admin.equity-transactions.requestApproval', props.transaction.transaction_id), {}, { preserveScroll: true });

const approveTransaction = () => {
    confirm.require({
        message: 'Setujui transaksi modal ini? Sistem akan memposting jurnal ke Buku Besar secara otomatis.',
        header: 'Approve & Posting Jurnal', icon: 'pi pi-check-circle', acceptClass: 'p-button-success',
        accept: () => router.post(route('admin.equity-transactions.confirm', props.transaction.transaction_id), {}, { preserveScroll: true })
    });
};

const submitReject = () => {
    rejectForm.post(route('admin.equity-transactions.rejectApproval', props.transaction.transaction_id), {
        preserveScroll: true,
        onSuccess: () => showRejectModal.value = false
    });
};

const submitCancel = () => {
    cancelForm.delete(route('admin.equity-transactions.cancel', props.transaction.transaction_id), { 
        preserveScroll: true, 
        onSuccess: () => showCancelModal.value = false 
    });
};

const forceDestroy = () => {
    confirm.require({ 
        message: 'Hapus data transaksi ini secara permanen dari database?', 
        header: 'Hapus Permanen', icon: 'pi pi-trash', acceptClass: 'p-button-danger', 
        accept: () => router.delete(route('admin.equity-transactions.forceDelete', props.transaction.transaction_id)) 
    });
};

// --- OTORISASI ---
const canApprove = computed(() => {
    const user = usePage().props.auth.user;
    return user?.isGlobal || user?.permissions?.includes('edit-equity-transactions');
});

const actionMenuItems = computed(() => {
    const items = [];
    if (['draft', 'pending_approval'].includes(props.transaction.status)) {
        items.push({ label: 'Edit Dokumen', icon: FileText, command: () => router.get(route('admin.equity-transactions.edit', props.transaction.transaction_id)) });
    }
    if (['draft', 'pending_approval', 'completed'].includes(props.transaction.status)) {
        items.push({ label: 'Batalkan Dokumen (Void)', icon: XCircle, class: 'text-amber-600', command: () => showCancelModal.value = true });
    }
    if (['draft', 'cancelled'].includes(props.transaction.status)) {
        items.push({ label: 'Hapus Permanen', icon: Trash2, class: 'text-red-600', command: forceDestroy });
    }
    return items;
});

// --- HORIZONTAL PROGRESS STEPS TRACKER ---
const steps = computed(() => {
    if (props.transaction.status === 'cancelled') {
        return [
            { label: 'Draft', desc: 'Transaksi Dicatat', state: 'completed', icon: FileText },
            { label: 'Batal', desc: 'Dokumen Void', state: 'cancelled', icon: XCircle }
        ];
    }
    return [
        { label: 'Draft', desc: 'Transaksi Dicatat', state: props.transaction.status !== 'draft' ? 'completed' : 'active', icon: FileText },
        { label: 'Persetujuan', desc: 'Otorisasi Atasan', state: props.transaction.status === 'completed' ? 'completed' : (props.transaction.status === 'pending_approval' ? 'active' : 'pending'), icon: ShieldCheck },
        { label: 'Selesai', desc: 'Buku Besar Posted', state: props.transaction.status === 'completed' ? 'completed' : 'pending', icon: CheckCircle2 }
    ];
});

// --- LOGIKA ACTIVITY TIMELINE ---
const timelineEvents = computed(() => {
    const events = [];
    events.push({
        title: 'Draft Transaksi Dibuat',
        date: formatDateTime(props.transaction.created_at),
        description: `Draf transaksi dicatat oleh ${props.transaction.user?.full_name || 'System'}.`,
        icon: FileText,
        color: 'bg-gray-500'
    });
    if (props.transaction.approved_at) {
        events.push({
            title: 'Transaksi Disetujui (Posted)',
            date: formatDateTime(props.transaction.approved_at),
            description: `Di-approve oleh ${props.transaction.approver?.full_name || '-'}. Jurnal akuntansi otomatis terbentuk.`,
            icon: ShieldCheck,
            color: 'bg-green-500'
        });
    }
    if (props.transaction.status === 'cancelled') {
        events.push({
            title: 'Dokumen Dibatalkan (Void)',
            date: formatDateTime(props.transaction.updated_at),
            description: `Alasan Batal: ${props.transaction.cancellation_log?.cancel_reason || '-'}`,
            icon: XCircle,
            color: 'bg-red-500'
        });
    }
    return events;
});

const isInvestment = computed(() => props.transaction.type === 'investment');
</script>

<template>
    <Head :title="`Transaksi Modal - ${transaction.transaction_number}`" />
    <AuthenticatedLayout>
        
        <PageHeader title="Detail Transaksi Modal" subtitle="Informasi rincian mutasi modal masuk (investasi) maupun keluar (prive) dengan persetujuan.">
            <div class="flex items-center gap-2">
                <PrimaryButton v-if="transaction.status === 'draft'" @click="requestApproval" :icon="Send" label="Ajukan Approval" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md" />
                
                <template v-if="transaction.status === 'pending_approval' && canApprove">
                    <PrimaryButton @click="approveTransaction" :icon="CheckCircle2" label="Approve & Posting" class="!bg-green-600 hover:!bg-green-700 !border-green-600 shadow-md" />
                    <SecondaryButton @click="showRejectModal = true" :icon="Ban" label="Tolak" class="!text-red-500 !border-red-200 hover:!bg-red-50" />
                </template>

                <ActionMenu v-if="actionMenuItems.length > 0" :items="actionMenuItems" label="Opsi Lain" :icon="MoreVertical" />
                <BackButton :href="route('admin.equity-transactions.index')" />
            </div>
        </PageHeader>

        <!-- BANNER ALASAN VOID -->
        <div v-if="transaction.status === 'cancelled'" class="mb-6 bg-red-50 border border-red-200 rounded-2xl p-4 flex items-start gap-4 shadow-sm">
            <div class="mt-0.5 bg-red-100 text-red-600 p-2 rounded-full shrink-0"><XCircle :size="20" /></div>
            <div>
                <h3 class="text-red-800 font-bold text-base mb-1">Dokumen Dibatalkan (Void)</h3>
                <p class="text-red-700 text-sm leading-relaxed"><strong class="font-semibold uppercase tracking-wider text-xs">Alasan:</strong><br/>{{ transaction.cancellation_log?.cancel_reason || '-' }}</p>
            </div>
        </div>

        <!-- PROGRESS TIMELINE HORIZONTAL -->
        <div class="mb-6 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-5 shadow-sm">
            <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-6 md:gap-4 select-none relative max-w-3xl mx-auto">
                <div v-for="(step, idx) in steps" :key="idx" class="flex-1 flex flex-row md:flex-col items-center gap-4 md:gap-2.5 relative group">
                    <div v-if="idx < steps.length - 1" class="hidden md:block absolute top-6 left-[calc(50%+24px)] right-[calc(-50%+24px)] h-1 bg-gray-100 dark:bg-gray-800 rounded-full z-0 transition-colors duration-500">
                        <div class="h-full bg-gradient-to-r from-red-500 to-green-500 rounded-full transition-all duration-500"
                             :class="{
                                 'w-full': step.state === 'completed',
                                 'w-1/2': step.state === 'active' && steps[idx+1].state === 'pending',
                                 'w-0': step.state === 'pending'
                             }"></div>
                    </div>

                    <div class="w-12 h-12 rounded-full flex items-center justify-center shrink-0 border-2 z-10 transition-all duration-300 shadow-sm"
                         :class="[
                             step.state === 'completed' ? 'bg-gradient-to-br from-green-400 to-emerald-600 border-emerald-500 text-white shadow-emerald-100' : '',
                             step.state === 'active' ? 'bg-gradient-to-br from-blue-500 to-indigo-600 border-indigo-500 text-white shadow-indigo-100 ring-4 ring-indigo-50 dark:ring-indigo-950/40 animate-pulse' : '',
                             step.state === 'cancelled' ? 'bg-gradient-to-br from-red-500 to-rose-600 border-rose-500 text-white shadow-red-100' : '',
                             step.state === 'pending' ? 'bg-white dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-400' : ''
                         ]">
                        <Check v-if="step.state === 'completed'" :size="20" class="stroke-[3px]" />
                        <component v-else :is="step.icon" :size="20" class="stroke-[2px]" />
                    </div>

                    <div class="flex flex-col text-left md:text-center">
                        <span class="font-bold text-sm transition-colors duration-300"
                              :class="[
                                  step.state === 'completed' ? 'text-emerald-600' : '',
                                  step.state === 'active' ? 'text-indigo-600' : '',
                                  step.state === 'cancelled' ? 'text-red-500' : '',
                                  step.state === 'pending' ? 'text-gray-500' : ''
                              ]">
                            {{ step.label }}
                        </span>
                        <span class="text-xs text-gray-400 dark:text-gray-500 mt-0.5 max-w-[150px] leading-tight md:mx-auto">{{ step.desc }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- LAYOUT ENTERPRISE KLASIK (8 KIRI : 4 KANAN) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 pb-10">
            <div class="lg:col-span-8 space-y-6">
                <CardWrapper>
                    <CardSection title="Informasi Transaksi Modal" :icon="Briefcase">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6" :class="{'opacity-50 grayscale': transaction.status === 'cancelled'}">
                            <div class="md:col-span-2">
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">Nomor Transaksi</span>
                                <h2 class="text-xl font-bold font-mono tracking-tight text-gray-900 dark:text-white" :class="{'line-through': transaction.status === 'cancelled'}">{{ transaction.transaction_number }}</h2>
                                <div class="text-xs font-bold mt-2" :class="isInvestment ? 'text-green-600' : 'text-orange-600'">
                                    <span class="flex items-center gap-1">
                                        <ArrowDownToLine v-if="isInvestment" :size="14" />
                                        <ArrowUpFromLine v-else :size="14" />
                                        Tipe: {{ isInvestment ? 'Setoran Modal (Investasi Masuk)' : 'Penarikan Modal (Prive Keluar)' }}
                                    </span>
                                </div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">Tanggal Transaksi</span>
                                <div class="font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                    <CalendarDays :size="14" class="text-indigo-500"/> {{ formatDate(transaction.transaction_date) }}
                                </div>
                            </div>
                            
                            <div>
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">Kantor / Cabang Pencatat</span>
                                <div class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                                    <Building2 :size="14" class="text-gray-400"/> {{ transaction.branch?.name || 'Kantor Pusat (HQ)' }}
                                </div>
                            </div>

                            <!-- Visualisasi Jurnal Dinamis Berdasarkan Tipe -->
                            <div class="md:col-span-2 p-4 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-xl flex flex-col md:flex-row items-center gap-4 shadow-sm">
                                <div class="flex-1 w-full md:text-right order-3 md:order-1">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-0.5">Jurnal Debit</span>
                                    <div class="font-bold text-sm text-green-600 dark:text-green-400">
                                        {{ isInvestment ? (transaction.cash_bank_account?.account_name || transaction.cashBankAccount?.account_name || '-') : (transaction.equity_account?.account_name || transaction.equityAccount?.account_name || '-') }}
                                    </div>
                                    <div class="text-xs font-mono text-gray-500 mt-0.5">
                                        {{ isInvestment ? (transaction.cash_bank_account?.account_number || transaction.cashBankAccount?.account_number || '-') : (transaction.equity_account?.account_number || transaction.equityAccount?.account_number || '-') }}
                                    </div>
                                </div>
                                <div class="hidden md:flex text-gray-300 order-2 shrink-0"><ArrowRightLeft :size="18"/></div>
                                <div class="flex-1 w-full order-1 md:order-3">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-0.5">Jurnal Kredit</span>
                                    <div class="font-bold text-sm text-red-600 dark:text-red-400">
                                        {{ isInvestment ? (transaction.equity_account?.account_name || transaction.equityAccount?.account_name || '-') : (transaction.cash_bank_account?.account_name || transaction.cashBankAccount?.account_name || '-') }}
                                    </div>
                                    <div class="text-xs font-mono text-gray-500 mt-0.5">
                                        {{ isInvestment ? (transaction.equity_account?.account_number || transaction.equityAccount?.account_number || '-') : (transaction.cash_bank_account?.account_number || transaction.cashBankAccount?.account_number || '-') }}
                                    </div>
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">Keterangan / Tujuan</span>
                                <div class="font-medium text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-800/40 p-3 rounded-lg border border-gray-100 dark:border-gray-800 leading-relaxed">
                                    {{ transaction.description || '-' }}
                                </div>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- KOLOM KANAN -->
            <div class="lg:col-span-4 space-y-6">
                <!-- Ringkasan Finansial -->
                <CardWrapper class="p-6 text-center border-t-4" 
                    :class="{'border-t-green-500': isInvestment && transaction.status === 'completed', 'border-t-orange-500': !isInvestment && transaction.status === 'completed', 'border-t-gray-400': ['draft', 'pending_approval'].includes(transaction.status), 'border-t-red-500': transaction.status === 'cancelled'}">
                    <div class="flex flex-col items-center gap-2" :class="{'opacity-50 line-through grayscale': transaction.status === 'cancelled'}">
                        <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest block mb-1">Nominal Transaksi</span>
                        <div class="w-16 h-16 rounded-full flex items-center justify-center mb-1 shadow-sm" :class="isInvestment ? 'bg-green-100 text-green-600' : 'bg-orange-100 text-orange-600'">
                            <ArrowDownToLine v-if="isInvestment" :size="32" />
                            <ArrowUpFromLine v-else :size="32" />
                        </div>
                        <h3 class="text-3xl font-black font-mono tracking-tight" :class="isInvestment ? 'text-green-600 dark:text-green-400' : 'text-orange-600 dark:text-orange-400'">
                            {{ formatCurrency(transaction.amount) }}
                        </h3>
                        <span v-if="transaction.status === 'completed'" class="text-[9px] bg-green-50 text-green-700 border border-green-200 px-2 py-0.5 rounded font-bold uppercase tracking-wider mt-1">Buku Besar Posted</span>
                        <span v-else-if="transaction.status === 'pending_approval'" class="text-[9px] bg-indigo-50 text-indigo-700 border border-indigo-200 px-2 py-0.5 rounded font-bold uppercase tracking-wider mt-1">Menunggu Review</span>
                        <span v-else-if="transaction.status === 'draft'" class="text-[9px] bg-gray-100 text-gray-600 border border-gray-200 px-2 py-0.5 rounded font-bold uppercase tracking-wider mt-1">Draft Belum Diajukan</span>
                        <span v-else class="text-[9px] bg-red-100 text-red-700 border border-red-200 px-2 py-0.5 rounded font-bold uppercase tracking-wider mt-1">Dokumen Void</span>
                    </div>
                </CardWrapper>

                <CardWrapper>
                    <CardSection title="Jejak Audit Dokumen" :icon="Clock">
                        <ActivityTimeline :events="timelineEvents" />
                    </CardSection>
                </CardWrapper>
            </div>
        </div>

        <!-- MODAL REJECT PERSETUJUAN -->
        <Modal :show="showRejectModal" header="Tolak Pencatatan Modal" maxWidth="md" @close="showRejectModal = false">
            <form @submit.prevent="submitReject" class="p-2">
                <div class="mb-4 p-4 bg-red-50 border border-red-200 rounded-xl text-sm">
                    <p class="font-bold text-red-800 mb-1">Tolak Dokumen</p>
                    <p class="text-red-700 text-xs">Dokumen ini akan dikembalikan menjadi Draft. Silakan berikan alasan penolakan agar pembuat dokumen dapat memperbaikinya.</p>
                </div>
                
                <TextareaInput 
                    v-model="rejectForm.reject_notes" 
                    label="Alasan Penolakan *" 
                    required 
                    placeholder="Tulis catatan perbaikan form draf..." 
                    :rows="3" 
                    :errorMessage="rejectForm.errors.reject_notes" 
                />
                
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton label="Batal" @click="showRejectModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="Ban" label="Tolak & Balikkan Draf" :isLoading="rejectForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600 shadow-sm" />
                </div>
            </form>
        </Modal>

        <!-- MODAL CANCEL (VOID) -->
        <Modal :show="showCancelModal" header="Batalkan Transaksi Modal (Void)" maxWidth="md" @close="showCancelModal = false">
            <form @submit.prevent="submitCancel" class="p-2">
                <div class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm">
                    <p class="font-bold text-amber-800 mb-1">Perhatian Akuntansi!</p>
                    <p class="text-amber-700 text-xs">Jurnal akuntansi terkait modal ini akan dibalikkan secara otomatis ke Buku Besar <span class="font-bold underline">(jika transaksi berstatus Posted)</span>. Nomor dokumen <span class="font-mono font-bold">{{ transaction.transaction_number }}</span> akan dilepas (Gapless).</p>
                </div>
                <TextareaInput v-model="cancelForm.cancel_reason" label="Alasan Pembatalan *" required placeholder="Cth: Salah input nilai atau akun modal..." :rows="3" :errorMessage="cancelForm.errors.cancel_reason" />
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Konfirmasi Void" :isLoading="cancelForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600" />
                </div>
            </form>
        </Modal>

    </AuthenticatedLayout>
</template>