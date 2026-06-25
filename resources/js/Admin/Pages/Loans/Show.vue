<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import PaymentModal from './Partials/PaymentModal.vue'; // <-- IMPORT MODAL
import { Landmark, CalendarDays, Wallet, Hash, Banknote, Edit, CheckCircle, Clock, Trash2, ArrowDownCircle } from 'lucide-vue-next';

const props = defineProps({
    loan: Object,
    expenseAccounts: Array,
    cashAccounts: Array
});

const confirm = useConfirm();
const showPaymentModal = ref(false);

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const paidAmount = parseFloat(props.loan.principal_amount) - parseFloat(props.loan.remaining_balance);
const progressPercentage = props.loan.principal_amount > 0 ? (paidAmount / props.loan.principal_amount) * 100 : 0;

const destroyPayment = (paymentId) => {
    confirm.require({
        message: 'Hapus pembayaran ini? Jurnal akuntansi akan dibalikkan (di-rollback) dan sisa pinjaman akan kembali bertambah.',
        header: 'Hapus Pembayaran',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.loan-payments.destroy', { loan: props.loan.loan_id, payment: paymentId }))
    });
};
</script>

<template>
    <Head :title="`Detail Pinjaman - ${loan.lender_name}`" />

    <AuthenticatedLayout>
        <PageHeader title="Detail Pinjaman" subtitle="Rincian informasi kreditur, hutang pokok, dan histori pembayaran.">
            <div class="flex items-center gap-2">
                <Link v-if="loan.status === 'active' && (!loan.payments || loan.payments.length === 0)" :href="route('admin.loans.edit', loan.loan_id)">
                    <button class="inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-semibold transition-all border rounded-xl text-gray-700 bg-white border-gray-200 hover:bg-gray-50 dark:bg-gray-800 dark:border-gray-700 dark:text-gray-200">
                        <Edit :size="16" /> Edit Pinjaman
                    </button>
                </Link>
                <PrimaryButton 
                    v-if="loan.status === 'active'" 
                    @click="showPaymentModal = true" 
                    :icon="ArrowDownCircle" 
                    label="Catat Pembayaran" 
                    class="!bg-green-600 hover:!bg-green-700 !border-green-600"
                />
                <BackButton :href="route('admin.loans.index')" />
            </div>
        </PageHeader>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
            <div class="bg-indigo-600 dark:bg-indigo-900 rounded-2xl p-6 shadow-sm text-white relative overflow-hidden">
                <div class="absolute top-0 right-0 -mt-4 -mr-4 text-indigo-500/30">
                    <Landmark :size="120" />
                </div>
                <div class="relative z-10">
                    <p class="text-indigo-100 text-sm font-medium mb-1">Sisa Pinjaman (Hutang Pokok)</p>
                    <h3 class="text-3xl font-black font-mono tracking-tight mb-4">{{ formatCurrency(loan.remaining_balance) }}</h3>
                    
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
                        <h2 class="text-2xl font-bold text-gray-900 dark:text-white">{{ loan.lender_name }}</h2>
                        <p class="text-gray-500 dark:text-gray-400 text-sm flex items-center gap-2 mt-1">
                            <Hash :size="14" /> {{ loan.loan_number }} {{ loan.reference_number ? `(Ref: ${loan.reference_number})` : '' }}
                        </p>
                    </div>
                    <span v-if="loan.status === 'active'" class="bg-amber-50 text-amber-600 px-3 py-1.5 rounded-lg font-bold text-xs uppercase border border-amber-200 flex items-center gap-1.5">
                        <Clock :size="14" /> Aktif
                    </span>
                    <span v-else-if="loan.status === 'paid_off'" class="bg-green-50 text-green-600 px-3 py-1.5 rounded-lg font-bold text-xs uppercase border border-green-200 flex items-center gap-1.5">
                        <CheckCircle :size="14" /> Lunas
                    </span>
                    <span v-else class="bg-red-50 text-red-600 px-3 py-1.5 rounded-lg font-bold text-xs uppercase border border-red-200">
                        Void / Cancelled
                    </span>
                </div>
                
                <div class="grid grid-cols-2 gap-4 mt-2 pt-4 border-t border-gray-50 dark:border-gray-800/50">
                    <div>
                        <p class="text-xs text-gray-400 uppercase tracking-wider font-semibold mb-1">Total Pokok Awal</p>
                        <p class="font-bold text-gray-800 dark:text-gray-200 font-mono">{{ formatCurrency(loan.principal_amount) }}</p>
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
                <h3 class="text-lg font-bold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <Wallet :size="20" class="text-gray-400" /> Pemetaan Akuntansi Awal (Jurnal)
                </h3>
                <div class="bg-gray-50 dark:bg-gray-800/50 rounded-xl p-4 space-y-4">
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
                        Tidak ada catatan tambahan untuk pinjaman ini.
                    </p>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800 overflow-hidden">
            <div class="p-6 border-b border-gray-100 dark:border-gray-800 flex justify-between items-center bg-gray-50/50 dark:bg-gray-800/30">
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
                        <button @click="destroyPayment(data.payment_id)" class="text-red-400 hover:text-red-600 transition-colors p-2" title="Hapus Pembayaran">
                            <Trash2 :size="16" />
                        </button>
                    </template>
                </Column>
            </DataTable>
        </div>
        
        <PaymentModal 
            :show="showPaymentModal" 
            :loan="loan" 
            :cashAccounts="cashAccounts" 
            :expenseAccounts="expenseAccounts"
            @close="showPaymentModal = false" 
        />

    </AuthenticatedLayout>
</template>