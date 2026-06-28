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
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import Modal from '@/Components/UI/Modal.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import ActivityTimeline from '@/Components/UI/ActivityTimeline.vue'; 

import PaymentModal from './Partials/PaymentModal.vue';

import { 
    CalendarDays, Building2, FileText, CheckCircle2, XCircle, 
    Clock, Trash2, MoreVertical, Send, WalletCards, 
    PiggyBank, ArrowRightLeft, ShieldCheck, Plus, Check, User
} from 'lucide-vue-next';

const props = defineProps({
    loan: Object,
    expenseAccounts: Array,
    cashAccounts: Array
});

const confirm = useConfirm();
const showPaymentModal = ref(false);
const showCancelModal = ref(false);
const cancelForm = useForm({ cancel_reason: '' });

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDateTime = (dateString) => new Date(dateString).toLocaleString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const submitLoan = () => router.post(route('admin.loans.submit', props.loan.loan_id), {}, { preserveScroll: true });
const approveLoan = () => {
    confirm.require({
        message: 'Setujui penerimaan pinjaman ini? Sistem akan memposting jurnal pengakuan hutang dan penambahan saldo kas.',
        header: 'Approve & Posting', icon: 'pi pi-check-circle', acceptClass: 'p-button-success',
        accept: () => router.post(route('admin.loans.approve', props.loan.loan_id), {}, { preserveScroll: true })
    });
};
const submitCancel = () => cancelForm.delete(route('admin.loans.cancel', props.loan.loan_id), { preserveScroll: true, onSuccess: () => showCancelModal.value = false });
const forceDestroy = () => confirm.require({ message: 'Hapus permanen dokumen ini?', header: 'Hapus Permanen', icon: 'pi pi-trash', acceptClass: 'p-button-danger', accept: () => router.delete(route('admin.loans.forceDelete', props.loan.loan_id)) });
const deletePayment = (paymentId) => confirm.require({ message: 'Hapus riwayat pembayaran ini? Jurnal akan dibalikkan.', header: 'Hapus Pembayaran', icon: 'pi pi-exclamation-triangle', acceptClass: 'p-button-danger', accept: () => router.delete(route('admin.loan-payments.destroy', [props.loan.loan_id, paymentId]), { preserveScroll: true }) });

const canApprove = computed(() => {
    const user = usePage().props.auth.user;
    return user?.isGlobal || user?.permissions?.includes('edit-loans');
});

// --- REVISI: PERBAIKAN LOGIKA TOMBOL AKSI STANDAR ERP ---
const actionMenuItems = computed(() => {
    const items = [];
    
    if (['draft', 'pending'].includes(props.loan.status)) {
        items.push({ label: 'Edit Dokumen', icon: FileText, command: () => router.get(route('admin.loans.edit', props.loan.loan_id)) });
    }
    
    // SEMUA STATUS (Kecuali Cancelled) BISA DI-VOID
    if (['draft', 'pending', 'active', 'paid_off'].includes(props.loan.status)) {
        items.push({ label: 'Batalkan (Void)', icon: XCircle, class: 'text-amber-600', command: () => showCancelModal.value = true });
    }
    
    // HANYA CANCELLED YANG BISA DIHAPUS PERMANEN
    if (props.loan.status === 'cancelled') {
        items.push({ label: 'Hapus Permanen', icon: Trash2, class: 'text-red-600', command: forceDestroy });
    }
    return items;
});

const steps = computed(() => {
    if (props.loan.status === 'cancelled') {
        return [
            { label: 'Draft', desc: 'Dibuat', state: 'completed', icon: FileText },
            { label: 'Batal', desc: 'Void', state: 'cancelled', icon: XCircle }
        ];
    }
    return [
        { label: 'Draft', desc: 'Dibuat', state: props.loan.status !== 'draft' ? 'completed' : 'active', icon: FileText },
        { label: 'Pending', desc: 'Persetujuan', state: ['active', 'paid_off'].includes(props.loan.status) ? 'completed' : (props.loan.status === 'pending' ? 'active' : 'pending'), icon: ShieldCheck },
        { label: 'Aktif', desc: 'Berjalan', state: props.loan.status === 'paid_off' ? 'completed' : (props.loan.status === 'active' ? 'active' : 'pending'), icon: WalletCards },
        { label: 'Lunas', desc: 'Selesai', state: props.loan.status === 'paid_off' ? 'completed' : 'pending', icon: CheckCircle2 }
    ];
});

const timelineEvents = computed(() => {
    const events = [];
    events.push({
        title: 'Draft Pinjaman Dibuat',
        date: formatDateTime(props.loan.created_at),
        description: `Dokumen dibuat oleh ${props.loan.user?.full_name || 'System'}.`,
        icon: FileText,
        color: 'bg-gray-500'
    });
    if (props.loan.approved_at) {
        events.push({
            title: 'Pinjaman Disetujui (Aktif)',
            date: formatDateTime(props.loan.approved_at),
            description: `Di-approve oleh ${props.loan.approver?.full_name || '-'}. Saldo kas masuk.`,
            icon: ShieldCheck,
            color: 'bg-indigo-500'
        });
    }
    if (props.loan.status === 'paid_off') {
        events.push({
            title: 'Pinjaman Dilunasi',
            date: formatDateTime(props.loan.updated_at),
            description: 'Seluruh sisa pokok hutang telah berhasil dibayarkan lunas.',
            icon: CheckCircle2,
            color: 'bg-green-500'
        });
    }
    if (props.loan.status === 'cancelled') {
        events.push({
            title: 'Dokumen Dibatalkan (Void)',
            date: formatDateTime(props.loan.updated_at),
            description: `Alasan Batal: ${props.loan.cancellation_log?.cancel_reason || '-'}`,
            icon: XCircle,
            color: 'bg-red-500'
        });
    }
    return events;
});
</script>

<template>
    <Head :title="`Pinjaman - ${loan.loan_number}`" />
    <AuthenticatedLayout>
        <PageHeader title="Detail Pinjaman (Loan)" subtitle="Informasi pencairan dana pinjaman dan riwayat cicilan.">
            <div class="flex items-center gap-2">
                <PrimaryButton v-if="loan.status === 'draft'" @click="submitLoan" :icon="Send" label="Ajukan Approval" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md" />
                <PrimaryButton v-if="loan.status === 'pending' && canApprove" @click="approveLoan" :icon="CheckCircle2" label="Approve & Posting Jurnal" class="!bg-green-600 hover:!bg-green-700 !border-green-600 shadow-md" />
                <ActionMenu v-if="actionMenuItems.length > 0" :items="actionMenuItems" label="Opsi Lain" :icon="MoreVertical" />
                <BackButton :href="route('admin.loans.index')" />
            </div>
        </PageHeader>

        <!-- BANNER ALASAN VOID -->
        <div v-if="loan.status === 'cancelled'" class="mb-6 bg-red-50 dark:bg-red-900/20 border border-red-200 rounded-2xl p-4 flex items-start gap-4 shadow-sm">
            <div class="mt-0.5 bg-red-100 text-red-600 p-2 rounded-full shrink-0"><XCircle :size="20" /></div>
            <div>
                <h3 class="text-red-800 font-bold text-base mb-1">Dokumen Dibatalkan (Void)</h3>
                <p class="text-red-700 text-sm leading-relaxed"><strong class="font-semibold uppercase tracking-wider text-xs">Alasan:</strong><br/>{{ loan.cancellation_log?.cancel_reason || '-' }}</p>
            </div>
        </div>

        <!-- PROGRESS TIMELINE HORIZONTAL -->
        <div class="mb-6 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-5 shadow-sm">
            <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-6 md:gap-4 select-none relative max-w-4xl mx-auto">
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
            
            <!-- KOLOM KIRI -->
            <div class="lg:col-span-8 space-y-6">
                <CardWrapper>
                    <CardSection title="Informasi Dokumen Pinjaman" :icon="FileText">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6" :class="{'opacity-50 grayscale': loan.status === 'cancelled'}">
                            <div class="md:col-span-2">
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">Nomor Dokumen & Referensi</span>
                                <h2 class="text-xl font-bold font-mono tracking-tight text-gray-900 dark:text-white" :class="{'line-through': loan.status === 'cancelled'}">{{ loan.loan_number }}</h2>
                                <div class="text-xs font-mono font-bold text-indigo-600 dark:text-indigo-400 mt-1">REF: {{ loan.reference_number || '-' }}</div>
                            </div>

                            <div>
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">Kreditur (Pemberi Pinjaman)</span>
                                <div class="font-bold text-gray-900 dark:text-white text-base">{{ loan.lender_name }}</div>
                            </div>
                            
                            <div>
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">Kantor / Cabang</span>
                                <div class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-1.5">
                                    <Building2 :size="14" class="text-gray-400"/> {{ loan.branch?.name || 'Kantor Pusat (HQ)' }}
                                </div>
                            </div>

                            <div class="md:col-span-2 p-4 bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-xl flex flex-col md:flex-row items-center gap-4 shadow-sm">
                                <div class="flex-1 w-full md:text-right order-3 md:order-1">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-0.5">Rekening Kas (Debit)</span>
                                    <div class="font-bold text-sm text-green-600 dark:text-green-400">{{ loan.cash_bank_account?.account_name || loan.cashBankAccount?.account_name || '-' }}</div>
                                    <div class="text-xs font-mono text-gray-500 mt-0.5">{{ loan.cash_bank_account?.account_number || loan.cashBankAccount?.account_number || '-' }}</div>
                                </div>
                                <div class="hidden md:flex text-gray-300 order-2 shrink-0"><ArrowRightLeft :size="18"/></div>
                                <div class="flex-1 w-full order-1 md:order-3">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-0.5">Akun Hutang (Kredit)</span>
                                    <div class="font-bold text-sm text-red-600 dark:text-red-400">{{ loan.loan_account?.account_name || loan.loanAccount?.account_name || '-' }}</div>
                                    <div class="text-xs font-mono text-gray-500 mt-0.5">{{ loan.loan_account?.account_number || loan.loanAccount?.account_number || '-' }}</div>
                                </div>
                            </div>

                            <div class="md:col-span-2">
                                <span class="text-[10px] font-bold text-gray-400 uppercase tracking-wider block mb-1">Catatan Dokumen</span>
                                <div class="font-medium text-sm text-gray-700 dark:text-gray-300 bg-gray-50 dark:bg-gray-800/40 p-3 rounded-lg border border-gray-100 dark:border-gray-800">
                                    {{ loan.description || 'Tidak ada catatan.' }}
                                </div>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Riwayat Pembayaran (Cicilan) -->
                <CardWrapper v-if="['active', 'paid_off', 'cancelled'].includes(loan.status)">
                    <CardSection>
                        <template #title>
                            <div class="flex justify-between items-center">
                                <h3 class="font-semibold text-gray-700 dark:text-gray-300 flex items-center gap-2"><WalletCards :size="20" class="text-gray-400" /> Riwayat Pembayaran (Cicilan)</h3>
                                <PrimaryButton v-if="loan.status === 'active'" label="Catat Pembayaran" :icon="Plus" size="small" class="!py-1.5 !text-xs !bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600" @click="showPaymentModal = true" />
                            </div>
                        </template>

                        <DataTable :value="loan.payments" :paginator="false" class="text-sm border rounded-xl overflow-hidden" :class="{'opacity-50 grayscale': loan.status === 'cancelled'}">
                            <Column header="Tgl Bayar">
                                <template #body="{ data }">
                                    <span class="font-medium">{{ formatDate(data.payment_date) }}</span>
                                    <div class="text-[10px] text-gray-400 mt-0.5">{{ data.cash_bank_account?.bank_name || data.cashBankAccount?.bank_name || '-' }}</div>
                                </template>
                            </Column>
                            <Column header="Pokok" align="right">
                                <template #body="{ data }">
                                    <span class="font-mono text-gray-900 dark:text-white">{{ formatCurrency(data.principal_paid) }}</span>
                                </template>
                            </Column>
                            <Column header="Bunga" align="right">
                                <template #body="{ data }">
                                    <span class="font-mono text-red-500">{{ formatCurrency(data.interest_paid) }}</span>
                                </template>
                            </Column>
                            <Column header="Total" align="right">
                                <template #body="{ data }">
                                    <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ formatCurrency(data.total_paid) }}</span>
                                </template>
                            </Column>
                            <Column header="" align="right" style="width: 3rem">
                                <template #body="{ data }">
                                    <button v-if="loan.status !== 'cancelled'" @click="deletePayment(data.payment_id)" class="text-red-400 hover:text-red-600 p-1 transition-colors" v-tooltip.top="'Hapus Pembayaran (Rollback Jurnal)'">
                                        <Trash2 :size="16" />
                                    </button>
                                </template>
                            </Column>
                            <template #empty>
                                <div class="p-8 text-center text-gray-400 text-xs bg-gray-50/50 dark:bg-gray-800/20">Belum ada riwayat pembayaran (cicilan).</div>
                            </template>
                        </DataTable>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- KOLOM KANAN -->
            <div class="lg:col-span-4 space-y-6">
                <CardWrapper class="p-6 text-center border-t-4" 
                    :class="{'border-t-green-500': loan.status === 'paid_off', 'border-t-red-500': loan.status === 'cancelled', 'border-t-amber-500': loan.status === 'active', 'border-t-gray-400': ['draft', 'pending'].includes(loan.status)}">
                    <div class="flex flex-col items-center gap-2" :class="{'opacity-50 line-through grayscale': loan.status === 'cancelled'}">
                        <span class="text-[10px] font-black text-gray-400 uppercase tracking-widest block mb-1">Sisa Hutang Berjalan</span>
                        <div class="w-16 h-16 rounded-full flex items-center justify-center mb-1 shadow-sm" :class="loan.status === 'paid_off' ? 'bg-green-100 text-green-600' : 'bg-amber-100 text-amber-600'">
                            <CheckCircle2 v-if="loan.status === 'paid_off'" :size="32" />
                            <PiggyBank v-else :size="32" />
                        </div>
                        <h3 class="text-3xl font-black text-gray-900 dark:text-white font-mono tracking-tight">{{ formatCurrency(loan.remaining_balance) }}</h3>
                        
                        <div class="w-full mt-4 pt-4 border-t border-gray-100 dark:border-gray-800 text-left space-y-3">
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-gray-500">Pokok Pinjaman</span>
                                <span class="font-bold text-gray-900 dark:text-white font-mono">{{ formatCurrency(loan.principal_amount) }}</span>
                            </div>
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-gray-500">Pokok Terbayar</span>
                                <span class="font-bold text-green-600 font-mono">{{ formatCurrency(loan.principal_amount - loan.remaining_balance) }}</span>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <CardWrapper>
                    <CardSection title="Jejak Audit Dokumen" :icon="Clock">
                        <ActivityTimeline :events="timelineEvents" />
                    </CardSection>
                </CardWrapper>
            </div>
        </div>

        <Modal :show="showCancelModal" header="Batalkan Dokumen Pinjaman (Void)" maxWidth="md" @close="showCancelModal = false">
            <form @submit.prevent="submitCancel" class="p-2">
                <div class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm">
                    <p class="font-bold text-amber-800 mb-1">Perhatian Akuntansi!</p>
                    <p class="text-amber-700 text-xs">Jurnal akuntansi terkait dokumen ini akan dibalikkan secara otomatis <span class="font-bold underline">(jika pinjaman berstatus Aktif)</span>. Nomor dokumen <span class="font-mono font-bold">{{ loan.loan_number }}</span> akan dilepas agar dapat digunakan kembali secara Gapless.</p>
                </div>
                <TextareaInput v-model="cancelForm.cancel_reason" label="Alasan Pembatalan *" required placeholder="Cth: Salah input nilai atau kreditur..." :rows="3" />
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Konfirmasi Void" :isLoading="cancelForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600" />
                </div>
            </form>
        </Modal>

        <PaymentModal :show="showPaymentModal" @close="showPaymentModal = false" :loan="loan" :cashAccounts="cashAccounts" :expenseAccounts="expenseAccounts" />
    </AuthenticatedLayout>
</template>