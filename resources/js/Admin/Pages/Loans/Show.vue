<script setup>
import { ref, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import Modal from '@/Components/UI/Modal.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

import PaymentModal from './Partials/PaymentModal.vue';
import { Landmark, CalendarDays, Wallet, Hash, Banknote, Edit, CheckCircle, Clock, Trash2, ArrowDownCircle, FileEdit, XCircle, MoreVertical } from 'lucide-vue-next';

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
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const paidAmount = parseFloat(props.loan.principal_amount) - parseFloat(props.loan.remaining_balance);
const progressPercentage = props.loan.principal_amount > 0 ? (paidAmount / props.loan.principal_amount) * 100 : 0;

// --- FUNGSI AKSI UTAMA ---

const activateLoan = () => {
    confirm.require({
        message: 'Posting jurnal akuntansi untuk pinjaman ini? Saldo Kas dan Hutang akan bertambah sesuai nominal.',
        header: 'Aktifkan Pinjaman',
        icon: 'pi pi-check-circle',
        acceptClass: 'p-button-primary',
        accept: () => router.post(route('admin.loans.activate', props.loan.loan_id))
    });
};

const submitCancel = () => {
    cancelForm.delete(route('admin.loans.cancel', props.loan.loan_id), {
        onSuccess: () => showCancelModal.value = false
    });
};

const forceDeleteLoan = () => {
    confirm.require({
        message: 'Hapus data ini secara permanen dari database? Nomor urut akan dibebaskan.',
        header: 'Hapus Permanen',
        icon: 'pi pi-trash',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.loans.forceDelete', props.loan.loan_id))
    });
};

const destroyPayment = (paymentId) => {
    confirm.require({
        message: 'Hapus pembayaran ini? Jurnal akuntansi akan dibalikkan (di-rollback) dan sisa pinjaman akan kembali bertambah.',
        header: 'Hapus Pembayaran',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.loan-payments.destroy', { loan: props.loan.loan_id, payment: paymentId }))
    });
};

// --- KONFIGURASI ACTION MENU DINAMIS ---
const actionMenuItems = computed(() => {
    const items = [];

    // Opsi: Edit (Untuk Draft & Aktif tanpa cicilan)
    if ((props.loan.status === 'draft' || props.loan.status === 'active') && (!props.loan.payments || props.loan.payments.length === 0)) {
        items.push({
            label: 'Edit Dokumen',
            icon: Edit,
            command: () => router.get(route('admin.loans.edit', props.loan.loan_id))
        });
    }

    // Opsi: Void / Batalkan (Untuk Draft, Aktif, dan Paid Off tanpa cicilan)
    if ((props.loan.status === 'draft' || props.loan.status === 'active' || props.loan.status === 'paid_off') && (!props.loan.payments || props.loan.payments.length === 0)) {
        items.push({
            label: 'Batalkan (Void) Dokumen',
            icon: XCircle,
            class: 'text-amber-600',
            command: () => { showCancelModal.value = true; }
        });
    }

    // Opsi: Hapus Permanen (HANYA untuk Cancelled)
    if (props.loan.status === 'cancelled') {
        items.push({
            label: 'Hapus Permanen',
            icon: Trash2,
            class: 'text-red-600',
            command: forceDeleteLoan
        });
    }

    return items;
});
</script>

<template>
    <Head :title="`Detail Pinjaman - ${loan.lender_name}`" />

    <AuthenticatedLayout>
        <PageHeader title="Detail Pinjaman" subtitle="Rincian informasi kreditur, hutang pokok, dan histori pembayaran.">
            <div class="flex items-center gap-2">
                
                <PrimaryButton 
                    v-if="loan.status === 'draft'" 
                    @click="activateLoan" 
                    :icon="CheckCircle" 
                    label="Posting Jurnal & Aktifkan" 
                    class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md shadow-indigo-500/20"
                />

                <PrimaryButton 
                    v-if="loan.status === 'active'" 
                    @click="showPaymentModal = true" 
                    :icon="ArrowDownCircle" 
                    label="Catat Pembayaran" 
                    class="!bg-green-600 hover:!bg-green-700 !border-green-600 shadow-md shadow-green-500/20"
                />

                <ActionMenu 
                    v-if="actionMenuItems.length > 0" 
                    :items="actionMenuItems" 
                    label="Opsi Lain" 
                    :icon="MoreVertical" 
                />

                <BackButton :href="route('admin.loans.index')" />
            </div>
        </PageHeader>

        <div v-if="loan.status === 'cancelled'" class="mb-6 bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 rounded-2xl p-4 flex items-start gap-4 shadow-sm">
            <div class="mt-0.5 bg-red-100 dark:bg-red-800/50 text-red-600 dark:text-red-400 p-2 rounded-full shrink-0">
                <XCircle :size="20" />
            </div>
            <div>
                <h3 class="text-red-800 dark:text-red-400 font-bold text-base mb-1">Dokumen Dibatalkan (Void)</h3>
                <p class="text-red-700 dark:text-red-300 text-sm leading-relaxed">
                    <strong class="font-semibold uppercase tracking-wider text-xs">Alasan:</strong> 
                    <br />
                    {{ loan.cancellation_log?.reason || 'Tidak ada catatan alasan pembatalan.' }}
                </p>
                <p v-if="loan.cancellation_log?.created_at" class="text-red-500 dark:text-red-500/80 text-xs mt-2 font-mono">
                    Waktu Void: {{ new Date(loan.cancellation_log.created_at).toLocaleString('id-ID') }}
                </p>
            </div>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-indigo-600 dark:bg-indigo-900 rounded-2xl p-6 shadow-sm text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 -mt-4 -mr-4 text-indigo-500/30">
                    <Landmark :size="120" />
                </div>
                <div class="relative z-10">
                    <p class="text-indigo-100 text-sm font-medium mb-1">Sisa Pinjaman (Hutang Pokok)</p>
                    <h3 class="text-3xl font-black font-mono tracking-tight mb-4" :class="{'line-through opacity-70': loan.status === 'cancelled'}">
                        {{ formatCurrency(loan.remaining_balance) }}
                    </h3>
                    
                    <div class="w-full bg-indigo-900/50 rounded-full h-2.5 mb-2">
                        <div class="bg-white h-2.5 rounded-full transition-all duration-500" :style="{ width: `${progressPercentage}%` }"></div>
                    </div>
                    <div class="flex justify-between text-xs text-indigo-200 font-medium">
                        <span>Lunas: {{ formatCurrency(paidAmount) }}</span>
                        <span>{{ progressPercentage.toFixed(1) }}%</span>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 border border-gray-100 dark:border-gray-800 rounded-2xl p-6 shadow-sm col-span-1 md:col-span-2 flex flex-col justify-center">
                <div class="flex justify-between items-start mb-4">
                    <div>
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white" :class="{'opacity-60': loan.status === 'cancelled'}">
                            {{ loan.lender_name }}
                        </h2>
                        <p class="text-gray-500 dark:text-gray-400 text-sm flex items-center gap-2 mt-1 font-mono">
                            <Hash :size="14" /> {{ loan.loan_number }} 
                            <span v-if="loan.reference_number" class="text-xs uppercase tracking-widest text-gray-400 ml-2">Ref: {{ loan.reference_number }}</span>
                        </p>
                    </div>

                    <span v-if="loan.status === 'draft'" class="bg-gray-100 text-gray-600 px-3 py-1.5 rounded-lg font-bold text-xs uppercase border border-gray-200 flex items-center gap-1.5">
                        <FileEdit :size="14" /> Draft
                    </span>
                    <span v-else-if="loan.status === 'active'" class="bg-amber-50 text-amber-600 px-3 py-1.5 rounded-lg font-bold text-xs uppercase border border-amber-200 flex items-center gap-1.5">
                        <Clock :size="14" /> Aktif
                    </span>
                    <span v-else-if="loan.status === 'paid_off'" class="bg-green-50 text-green-600 px-3 py-1.5 rounded-lg font-bold text-xs uppercase border border-green-200 flex items-center gap-1.5">
                        <CheckCircle :size="14" /> Lunas
                    </span>
                    <span v-else class="bg-red-50 text-red-600 px-3 py-1.5 rounded-lg font-bold text-xs uppercase border border-red-200 flex items-center gap-1.5">
                        <XCircle :size="14"/> Void
                    </span>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mt-2 pt-4 border-t border-gray-50 dark:border-gray-800/50">
                    <div>
                        <p class="text-xs text-gray-400 uppercase tracking-wider font-semibold mb-1">Total Pokok Awal</p>
                        <p class="font-bold text-gray-800 dark:text-gray-200 font-mono" :class="{'line-through opacity-60': loan.status === 'cancelled'}">{{ formatCurrency(loan.principal_amount) }}</p>
                    </div>
                    <div>
                        <p class="text-xs text-gray-400 uppercase tracking-wider font-semibold mb-1">Tanggal Diterima</p>
                        <p class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-2">
                            <CalendarDays :size="16" class="text-indigo-500" />
                            {{ formatDate(loan.loan_date) }}
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <div class="lg:col-span-2 bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <Wallet :size="20" class="text-gray-400" /> Pemetaan Akuntansi (Jurnal)
                    </h3>
                    <span v-if="loan.status === 'draft'" class="text-xs text-indigo-500 font-bold bg-indigo-50 px-2 py-1 rounded">Belum Diposting</span>
                    <span v-else-if="loan.status === 'cancelled'" class="text-xs text-red-500 font-bold bg-red-50 px-2 py-1 rounded">Di-Rollback</span>
                    <span v-else class="text-xs text-green-600 font-bold bg-green-50 px-2 py-1 rounded">Telah Diposting</span>
                </div>
                
                <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-4 space-y-4" :class="{'opacity-50 grayscale': loan.status === 'draft' || loan.status === 'cancelled'}">
                    <div class="flex justify-between items-center pb-4 border-b border-gray-200 dark:border-gray-700">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Kas/Bank (Debit)</p>
                            <p class="font-bold text-gray-900 dark:text-white mt-1">
                                {{ loan.cash_bank_account?.account_number }} - {{ loan.cash_bank_account?.account_name }}
                            </p>
                        </div>
                        <div class="text-right">
                            <span class="text-green-600 font-mono font-bold">{{ formatCurrency(loan.principal_amount) }}</span>
                        </div>
                    </div>
                    <div class="flex justify-between items-center">
                        <div>
                            <p class="text-sm font-medium text-gray-500 dark:text-gray-400">Akun Hutang (Kredit)</p>
                            <p class="font-bold text-gray-900 dark:text-white mt-1">
                                {{ loan.loan_account?.account_number }} - {{ loan.loan_account?.account_name }}
                            </p>
                        </div>
                        <div class="text-right">
                            <span class="text-gray-900 dark:text-white font-mono font-bold">{{ formatCurrency(loan.principal_amount) }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 p-6">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4">Catatan Tambahan</h3>
                <div class="bg-yellow-50 dark:bg-yellow-900/10 p-4 rounded-xl border border-yellow-100 dark:border-yellow-900/30 min-h-[120px]">
                    <p v-if="loan.description" class="text-sm text-gray-700 dark:text-gray-300 leading-relaxed whitespace-pre-wrap">
                        {{ loan.description }}
                    </p>
                    <p v-else class="text-sm text-gray-400 italic">
                        Tidak ada catatan tambahan.
                    </p>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 overflow-hidden">
            <div class="p-6 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30">
                <h3 class="text-lg font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <Banknote :size="20" class="text-green-500" /> Riwayat Pembayaran / Cicilan
                </h3>
            </div>
            
            <div v-if="!loan.payments || loan.payments.length === 0" class="p-12 text-center">
                <div class="w-16 h-16 bg-gray-100 dark:bg-gray-800 rounded-full flex items-center justify-center mx-auto mb-3">
                    <Banknote :size="24" class="text-gray-400" />
                </div>
                <h4 class="text-gray-900 dark:text-white font-bold mb-1">Belum Ada Pembayaran</h4>
                <p class="text-gray-500 text-sm mb-4">Pinjaman ini belum memiliki riwayat pelunasan atau cicilan.</p>
                
                <PrimaryButton v-if="loan.status === 'active'" @click="showPaymentModal = true" label="Buat Pembayaran Pertama" />
                <p v-if="loan.status === 'draft'" class="text-xs text-indigo-500 font-semibold mt-2">Aktifkan dokumen di atas untuk mulai mencatat cicilan.</p>
            </div>

            <DataTable v-else :value="loan.payments" hoverableRows class="p-datatable-sm">
                <Column field="payment_date" header="Tanggal" sortable>
                    <template #body="{ data }">
                        <span class="text-sm text-gray-700 dark:text-gray-300 font-medium">{{ formatDate(data.payment_date) }}</span>
                    </template>
                </Column>
                
                <Column header="Akun Pengeluaran">
                    <template #body="{ data }">
                        <span class="text-[11px] font-bold text-gray-600 dark:text-gray-400 uppercase tracking-widest bg-gray-100 dark:bg-gray-800 px-2 py-1 rounded">
                            {{ data.cash_bank_account?.account_name }}
                        </span>
                    </template>
                </Column>

                <Column field="principal_paid" header="Bayar Pokok" align="right">
                    <template #body="{ data }">
                        <span class="text-sm font-bold font-mono text-gray-900 dark:text-white">{{ formatCurrency(data.principal_paid) }}</span>
                    </template>
                </Column>

                <Column field="interest_paid" header="Bayar Bunga" align="right">
                    <template #body="{ data }">
                        <span class="text-sm font-medium font-mono" :class="data.interest_paid > 0 ? 'text-red-500' : 'text-gray-400'">
                            {{ formatCurrency(data.interest_paid) }}
                        </span>
                    </template>
                </Column>

                <Column header="Total Kas Keluar" align="right">
                    <template #body="{ data }">
                        <span class="text-sm font-black font-mono text-indigo-600 dark:text-indigo-400">
                            {{ formatCurrency(data.total_paid) }}
                        </span>
                    </template>
                </Column>
                
                <Column header="" align="center" style="width: 4rem">
                    <template #body="{ data }">
                        <button @click="destroyPayment(data.payment_id)" class="text-red-400 hover:text-red-600 transition-colors p-2" title="Hapus Pembayaran & Rollback Jurnal">
                            <Trash2 :size="16" />
                        </button>
                    </template>
                </Column>
            </DataTable>
        </div>
        
        <PaymentModal :show="showPaymentModal" :loan="loan" :cashAccounts="cashAccounts" :expenseAccounts="expenseAccounts" @close="showPaymentModal = false" />

        <Modal :show="showCancelModal" header="Batalkan Dokumen Pinjaman (Void)" maxWidth="md" @close="showCancelModal = false">
            <form @submit.prevent="submitCancel" class="p-2">
                <div class="mb-4 p-4 bg-amber-50 border border-amber-200 rounded-xl text-sm">
                    <p class="font-bold text-amber-800 mb-1">Perhatian!</p>
                    <p class="text-amber-700 text-xs">Jurnal akuntansi terkait penerimaan ini akan dibalikkan <span class="font-bold">(jika status sudah aktif)</span>. Nomor dokumen <span class="font-mono font-bold">{{ loan.loan_number }}</span> akan dilepas agar dapat digunakan kembali (Gapless).</p>
                </div>
                <TextareaInput v-model="cancelForm.cancel_reason" label="Alasan Pembatalan *" required placeholder="Cth: Salah input kreditur / Batal meminjam..." :rows="3" :errorMessage="cancelForm.errors.cancel_reason" />
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Konfirmasi Void" :isLoading="cancelForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600" />
                </div>
            </form>
        </Modal>

    </AuthenticatedLayout>
</template>