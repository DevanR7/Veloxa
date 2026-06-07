<script setup>
import { ref, computed, onMounted } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import axios from 'axios';

// Layout & UI Components
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import Modal from '@/Components/UI/Modal.vue';

// Form Components
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import FileInput from '@/Components/Form/FileInput.vue';

import Dialog from 'primevue/dialog';
import Divider from 'primevue/divider';

import { 
    FileText, FileSignature, Receipt, Package, Truck, Wallet, 
    Calculator, CheckCircle2, Ban, XCircle, ChevronLeft, ChevronRight,
    Activity, ArrowRightLeft, CreditCard, Banknote, QrCode, Mail, Trash2
} from 'lucide-vue-next';

const props = defineProps({
    invoice: Object,
    paymentMethods: Array,
    companyBankAccounts: Array,
    gatewayMethod: Object
});

const confirm = useConfirm();

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

// ==========================================
// STATUS & PERHITUNGAN DASAR
// ==========================================
const isDraft = computed(() => props.invoice.status === 'draft');
const isPendingApproval = computed(() => props.invoice.status === 'pending_approval');
const isCancelled = computed(() => props.invoice.status === 'cancelled');
const isPaid = computed(() => props.invoice.status === 'paid');
const sisaTagihan = computed(() => Math.max(0, props.invoice.real_remaining_balance || 0));

// ==========================================
// FUNGSI AKSI UTAMA (CONFIRM & CANCEL)
// ==========================================
const confirmInvoice = () => {
    confirm.require({
        message: 'Konfirmasi Invoice akan MENGURANGI STOK GUDANG dan mencatat Jurnal Piutang & Pendapatan secara permanen. Lanjutkan?',
        header: 'Posting Invoice (Finalisasi)',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-success',
        accept: () => router.post(route('admin.invoices.confirm', props.invoice.invoice_id))
    });
};

const cancelInvoice = () => {
    confirm.require({
        message: 'Pembatalan Invoice akan mengembalikan stok barang dan membuat Jurnal Pembalik (Reversal). Proses ini tidak dapat dibatalkan.',
        header: 'Batalkan Invoice (Void)',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.post(route('admin.invoices.cancel', props.invoice.invoice_id))
    });
};

const requestApproval = () => {
    confirm.require({
        message: 'Anda akan mengajukan faktur ini ke Manajer untuk disetujui. Setelah diajukan, faktur tidak dapat diubah kecuali ditolak.',
        header: 'Ajukan Persetujuan',
        icon: 'pi pi-info-circle',
        acceptClass: 'p-button-primary',
        accept: () => router.post(route('admin.invoices.requestApproval', props.invoice.invoice_id))
    });
};

const showRejectModal = ref(false);
const rejectForm = useForm({
    reject_notes: ''
});

const executeRejectApproval = () => {
    rejectForm.post(route('admin.invoices.rejectApproval', props.invoice.invoice_id), {
        onSuccess: () => {
            showRejectModal.value = false;
            rejectForm.reset();
        }
    });
};

// ==========================================
// MODAL PEMBAYARAN MANUAL
// ==========================================
const showPaymentModal = ref(false);
const paymentForm = useForm({
    payment_date: new Date(),
    amount: sisaTagihan.value,
    use_credit: false,
    payment_method_id: null,
    company_bank_account_id: null,
    reference_number: '',
    notes: '',
    proof_of_payment: null
});

const bankOptions = computed(() => props.companyBankAccounts.map(b => ({ label: `${b.bank_name} - ${b.account_number} (${b.account_name})`, value: b.company_bank_account_id })));
const methodOptions = computed(() => props.paymentMethods.filter(m => m.type !== 'gateway').map(m => ({ label: m.name, value: m.payment_method_id })));

const openPaymentModal = () => {
    paymentForm.reset();
    paymentForm.amount = sisaTagihan.value;
    showPaymentModal.value = true;
};

const submitPayment = () => {
    if (!paymentForm.use_credit && paymentForm.amount <= 0) {
        return alert("Nominal bayar harus lebih dari 0 jika tidak menggunakan saldo deposit.");
    }
    paymentForm.post(route('admin.payments.store', props.invoice.invoice_id), {
        onSuccess: () => {
            showPaymentModal.value = false;
            loadTabData('history');
        }
    });
};

// ==========================================
// LAZY LOAD TABS LOGIC
// ==========================================
const activeTab = ref('history');
const tabData = ref([]);
const isLoadingTab = ref(false);

const tabs = [
    { id: 'history', label: 'Riwayat Bayar', icon: Banknote },
    { id: 'returns', label: 'Retur Penjualan', icon: ArrowRightLeft },
    { id: 'adjustments', label: 'Koreksi (Adjustment)', icon: FileText },
];

const loadTabData = async (tabId) => {
    activeTab.value = tabId;
    isLoadingTab.value = true;
    try {
        const response = await axios.get(route('admin.invoices.tab', { invoice: props.invoice.invoice_id, tab: tabId }));
        tabData.value = response.data;
    } catch (error) {
        console.error("Gagal memuat tab:", error);
    } finally {
        isLoadingTab.value = false;
    }
};

onMounted(() => {
    loadTabData('history');
});

// ==========================================
// MIDTRANS GATEWAY LOGIC
// ==========================================
const isProcessingGateway = ref(false);
const payViaGateway = async () => {
    isProcessingGateway.value = true;
    try {
        const response = await axios.post(route('admin.invoices.get-snap-token', props.invoice.invoice_id), {
            use_credit: false, 
            payment_method_id: props.gatewayMethod?.payment_method_id
        });
        
        if (response.data.status === 'success' && response.data.token) {
            // Asumsi script Midtrans Snap.js sudah diload di app.blade.php
            window.snap.pay(response.data.token, {
                onSuccess: function(result){ router.reload(); },
                onPending: function(result){ router.reload(); },
                onError: function(result){ alert("Pembayaran gagal!"); router.reload(); },
                onClose: function(){ router.reload(); }
            });
        } else {
            alert(response.data.message);
        }
    } catch (error) {
        alert(error.response?.data?.message || "Terjadi kesalahan sistem Gateway.");
    } finally {
        isProcessingGateway.value = false;
    }
};

const deletePayment = (paymentId) => {
    confirm.require({
        message: 'Hapus pembayaran ini? Jurnal akuntansi akan dibalikkan otomatis.',
        header: 'Hapus Bukti Bayar',
        icon: 'pi pi-trash',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.payments.destroy', paymentId), { onSuccess: () => loadTabData('history') })
    });
};
</script>

<template>
    <Head :title="`Invoice: ${invoice.invoice_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Faktur Penjualan: ${invoice.invoice_number}`" subtitle="Dokumen tagihan klien dan rekaman piutang penjualan.">
            <div class="flex gap-2">
                <a v-if="!isDraft && !isCancelled" :href="route('admin.invoices.pdf', invoice.invoice_id)" target="_blank">
                    <SecondaryButton :icon="FileText" label="Cetak PDF" class="!bg-white" />
                </a>
                <a v-if="!isDraft && !isCancelled" :href="route('admin.invoices.surat-jalan', invoice.invoice_id)" target="_blank">
                    <SecondaryButton :icon="Truck" label="Surat Jalan" class="!bg-white" />
                </a>
                <Link v-if="isDraft || isPendingApproval" :href="route('admin.invoices.edit', invoice.invoice_id)">
                    <PrimaryButton :icon="FileSignature" label="Ubah Dokumen" class="!bg-amber-500 hover:!bg-amber-600 !border-amber-500" />
                </Link>
                <SecondaryButton v-if="!isCancelled && sisaTagihan > 0" :icon="Ban" label="Batalkan Faktur" @click="cancelInvoice" class="!text-red-600 !border-red-200 hover:!bg-red-50" />
                <BackButton :href="route('admin.invoices.index')" />
            </div>
        </PageHeader>

        <div v-if="isDraft" class="bg-amber-50 dark:bg-amber-900/20 border-l-4 border-amber-500 p-4 rounded-r-xl mb-6 shadow-sm flex items-start gap-3">
            <FileText class="text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
            <div class="flex-1">
                <h4 class="font-bold text-amber-800 dark:text-amber-300">Dokumen Berstatus DRAFT</h4>
                <p class="text-sm text-amber-700 dark:text-amber-400 mt-0.5 mb-3">Faktur belum diposting. Stok barang belum dikurangi dan jurnal pendapatan belum dicatat.</p>
                <div class="flex gap-3">
                    <PrimaryButton @click="requestApproval" :icon="FileSignature" label="Ajukan Persetujuan" class="!bg-blue-600 hover:!bg-blue-700 !border-blue-600 shadow-md" />
                    <SecondaryButton @click="confirmInvoice" :icon="CheckCircle2" label="Posting Langsung (Bypass)" class="!bg-white !text-amber-700 !border-amber-300 hover:!bg-amber-50" />
                </div>
            </div>
        </div>

        <div v-if="isPendingApproval" class="bg-blue-50 dark:bg-blue-900/20 border-l-4 border-blue-500 p-4 rounded-r-xl mb-6 shadow-sm flex items-start gap-3">
            <FileText class="text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" />
            <div class="flex-1">
                <h4 class="font-bold text-blue-800 dark:text-blue-300">Menunggu Persetujuan (Pending Approval)</h4>
                <p class="text-sm text-blue-700 dark:text-blue-400 mt-0.5 mb-3">Faktur ini sedang menunggu tinjauan manajer sebelum bisa diposting menjadi piutang sah.</p>
                <div class="flex gap-3">
                    <PrimaryButton @click="confirmInvoice" :icon="CheckCircle2" label="Setujui & Posting Invoice" class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-md" />
                    <SecondaryButton @click="showRejectModal = true" :icon="XCircle" label="Tolak Ajuan" class="!bg-white !text-red-600 !border-red-200 hover:!bg-red-50" />
                </div>
            </div>
        </div>

        <div v-if="isCancelled" class="bg-red-50 border-l-4 border-red-500 p-4 rounded-r-xl mb-6 flex items-start gap-3">
            <XCircle class="text-red-600 shrink-0 mt-0.5" />
            <div>
                <h4 class="font-bold text-red-800">Dokumen Dibatalkan (Void)</h4>
                <p class="text-sm text-red-700 mt-0.5">Faktur ini telah dibatalkan. Stok barang telah dikembalikan ke gudang.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
            <div class="xl:col-span-2 space-y-6">
                <CardWrapper>
                    <CardSection title="Kredensial Penagihan" :icon="Receipt">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm">
                            <div class="space-y-3.5">
                                <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                    <span class="text-gray-500">No. Faktur:</span>
                                    <span class="font-black font-mono text-gray-900 dark:text-white">{{ invoice.invoice_number }}</span>
                                </div>
                                <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                    <span class="text-gray-500">Tgl. Terbit:</span>
                                    <span class="font-bold text-gray-800 dark:text-gray-200">{{ formatDate(invoice.order_date) }}</span>
                                </div>
                                <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                    <span class="text-gray-500">Jatuh Tempo:</span>
                                    <span class="font-bold text-red-600">{{ formatDate(invoice.due_date) }}</span>
                                </div>
                                <div class="flex justify-between border-b border-gray-100 dark:border-gray-800 pb-2">
                                    <span class="text-gray-500">Sales Lapangan:</span>
                                    <span class="font-bold text-gray-800 dark:text-gray-200">{{ invoice.sales?.full_name || 'Sistem' }}</span>
                                </div>
                            </div>

                            <div class="p-4 bg-indigo-50 dark:bg-indigo-900/10 rounded-xl border border-indigo-100 dark:border-indigo-800 shadow-sm flex flex-col gap-2">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-indigo-400 flex items-center gap-1"><Contact :size="12"/> Ditagihkan Kepada</span>
                                <span class="font-black text-lg text-gray-900 dark:text-white leading-tight">{{ invoice.client?.client_name }}</span>
                                <span class="text-xs text-gray-600 dark:text-gray-400">{{ invoice.client?.person_in_charge }} ({{ invoice.client?.phone_number || '-' }})</span>
                                <span class="text-xs text-gray-500 mt-1">{{ invoice.client?.address || 'Alamat tidak diatur' }}</span>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <CardWrapper>
                    <CardSection title="Rincian Komoditas Keluar" :icon="Package">
                        <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-xl mt-2">
                            <table class="w-full text-left text-sm text-gray-600 whitespace-nowrap">
                                <thead class="text-[11px] text-gray-500 uppercase bg-gray-50 dark:bg-gray-800">
                                    <tr>
                                        <th class="p-3 w-10 text-center">#</th>
                                        <th class="p-3">Nama Produk</th>
                                        <th class="p-3 text-center w-32">Qty</th>
                                        <th class="p-3 text-right w-40">Harga Satuan</th>
                                        <th class="p-3 text-center w-32">Diskon</th>
                                        <th class="p-3 text-right w-44 font-bold text-gray-900">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr v-for="(item, idx) in invoice.items" :key="item.item_id" class="hover:bg-gray-50/50">
                                        <td class="p-3 text-center font-bold text-gray-400">{{ idx + 1 }}</td>
                                        <td class="p-3">
                                            <div class="font-bold text-gray-900 dark:text-white">{{ item.product?.product_name }}</div>
                                            <div class="text-[10px] font-mono text-gray-500">{{ item.product?.product_code || '-' }}</div>
                                        </td>
                                        <td class="p-3 text-center font-black text-gray-800 bg-gray-50/50">
                                            {{ item.quantity }} <span class="text-[10px] font-normal uppercase ml-0.5 text-gray-400">{{ item.product?.unit?.name || 'Pcs' }}</span>
                                        </td>
                                        <td class="p-3 text-right font-mono">{{ formatCurrency(item.price_per_unit) }}</td>
                                        <td class="p-3 text-center">
                                            <span v-if="item.discounts && item.discounts.length > 0" class="text-xs bg-blue-50 text-blue-600 px-2 py-0.5 rounded font-bold">
                                                {{ item.discounts.join('% + ') }}%
                                            </span>
                                            <span v-else class="text-gray-400">-</span>
                                        </td>
                                        <td class="p-3 text-right font-black text-gray-900 font-mono text-base">{{ formatCurrency(item.subtotal) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </CardSection>
                </CardWrapper>

                <CardWrapper v-if="invoice.notes">
                    <CardSection title="Catatan Memo Faktur" :icon="FileText">
                        <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-xl border text-sm text-gray-700 min-h-[80px] whitespace-pre-wrap">
                            {{ invoice.notes }}
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <div class="space-y-6">
                <CardWrapper class="bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-200 shadow-sm flex flex-col justify-between">
                    <div class="p-6">
                        <span class="text-[10px] font-bold text-blue-800 uppercase tracking-widest flex items-center gap-1 mb-2"><Calculator :size="12"/> Nilai Tagihan Akhir (Grand Total)</span>
                        <h2 class="text-4xl font-black font-mono text-blue-600 tracking-tight">{{ formatCurrency(invoice.total_amount) }}</h2>
                        
                        <div class="mt-4 pt-4 border-t border-blue-200/60 space-y-2 text-sm">
                            <div class="flex justify-between font-bold text-gray-700">
                                <span>Telah Dibayar</span>
                                <span class="text-green-600">{{ formatCurrency(invoice.amount_paid) }}</span>
                            </div>
                            <div v-if="invoice.total_amount - invoice.amount_paid - sisaTagihan > 0" class="flex justify-between font-bold text-gray-700">
                                <span>Potongan (Retur/Adj)</span>
                                <span class="text-amber-600">{{ formatCurrency(invoice.total_amount - invoice.amount_paid - sisaTagihan) }}</span>
                            </div>
                            <div class="flex justify-between font-black text-gray-900 text-lg pt-2 border-t border-blue-200/60">
                                <span>SISA PIUTANG</span>
                                <span class="text-red-600">{{ formatCurrency(sisaTagihan) }}</span>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <CardWrapper v-if="!isDraft && !isPendingApproval && !isCancelled && sisaTagihan > 0" class="border-t-4 border-t-emerald-500 shadow-lg">
                    <CardSection title="Panel Kasir & Pembayaran" :icon="CreditCard">
                        <div class="space-y-3">
                            <div v-if="invoice.pending_snap_token" class="p-4 bg-orange-50 border border-orange-200 rounded-xl mb-2 text-center text-sm text-orange-800">
                                <p class="font-bold mb-2">Terdapat sesi Gateway (Midtrans) yang masih menggantung.</p>
                                <div class="flex gap-2">
                                    <PrimaryButton label="Lanjutkan Bayar" class="w-full justify-center !text-xs !bg-orange-600 hover:!bg-orange-700" @click="() => window.snap.pay(invoice.pending_snap_token)" />
                                    <SecondaryButton label="Batalkan" class="w-full justify-center !text-xs !text-red-600 !border-red-200" @click="() => router.post(route('admin.invoices.reset-token', invoice.invoice_id))" />
                                </div>
                            </div>

                            <template v-else>
                                <PrimaryButton @click="openPaymentModal" :icon="Wallet" label="Catat Pembayaran Manual" class="w-full justify-center !bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 py-3 shadow-md" />
                                <div class="relative flex py-2 items-center">
                                    <div class="flex-grow border-t border-gray-200"></div>
                                    <span class="shrink-0 mx-4 text-gray-400 text-xs font-bold uppercase tracking-widest">Atau via Klien</span>
                                    <div class="flex-grow border-t border-gray-200"></div>
                                </div>
                                <SecondaryButton v-if="gatewayMethod" @click="payViaGateway" :isLoading="isProcessingGateway" :icon="QrCode" label="Kirim Link Payment Gateway" class="w-full justify-center py-3 !border-blue-300 !text-blue-700 hover:!bg-blue-50" />
                                <div v-else class="text-[10px] text-center text-gray-400 italic">Metode Gateway (Midtrans) belum diaktifkan di Pengaturan.</div>
                            </template>
                        </div>
                    </CardSection>
                </CardWrapper>

                <CardWrapper v-else-if="isPaid">
                    <div class="p-6 bg-emerald-50 border border-emerald-200 rounded-xl flex flex-col items-center justify-center text-center">
                        <CheckCircle2 :size="48" class="text-emerald-500 mb-3" />
                        <h4 class="font-black text-emerald-800 text-xl">LUNAS</h4>
                        <p class="text-xs text-emerald-600 mt-1 font-medium">Seluruh tagihan untuk faktur ini telah diselesaikan.</p>
                    </div>
                </CardWrapper>

                <CardWrapper>
                    <CardSection title="Rincian Kalkulasi" :icon="Calculator">
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between text-gray-600">
                                <span>Subtotal Barang</span>
                                <span>{{ formatCurrency(invoice.subtotal) }}</span>
                            </div>
                            <div v-if="invoice.discount_amount > 0" class="flex justify-between text-red-500">
                                <span>Diskon Dokumen</span>
                                <span>- {{ formatCurrency(invoice.discount_amount) }}</span>
                            </div>
                            <div v-if="invoice.rounding_discount_amount > 0" class="flex justify-between text-orange-500">
                                <span>Pembulatan</span>
                                <span>- {{ formatCurrency(invoice.rounding_discount_amount) }}</span>
                            </div>
                            <div class="flex justify-between font-bold text-gray-900 pt-2 border-t">
                                <span>Dasar Pengenaan Pajak (DPP)</span>
                                <span>{{ formatCurrency(invoice.dpp) }}</span>
                            </div>
                            <div v-for="tax in invoice.taxes" :key="tax.id" class="flex justify-between text-indigo-600 pl-4 relative">
                                <span class="before:content-[''] before:absolute before:left-0 before:top-1/2 before:w-2 before:h-px before:bg-indigo-300">PPN {{ tax.pivot.rate }}%</span>
                                <span>+ {{ formatCurrency(tax.pivot.amount) }}</span>
                            </div>
                            <div v-for="cost in invoice.additional_costs" :key="cost.id" class="flex justify-between text-blue-600 pl-4 relative">
                                <span class="before:content-[''] before:absolute before:left-0 before:top-1/2 before:w-2 before:h-px before:bg-blue-300">{{ cost.description }}</span>
                                <span>+ {{ formatCurrency(cost.amount) }}</span>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>
        </div>

        <div v-if="!isDraft && !isPendingApproval" class="flex overflow-x-auto gap-2 mb-4 border-b border-gray-200 pb-px custom-scrollbar mt-8">
            <button v-for="tab in tabs" :key="tab.id" @click="loadTabData(tab.id)" class="px-5 py-3 text-sm font-bold border-b-2 transition-all flex items-center gap-2 whitespace-nowrap" :class="activeTab === tab.id ? 'border-indigo-600 text-indigo-600 bg-indigo-50/50' : 'border-transparent text-gray-500 hover:text-gray-800 hover:bg-gray-50'">
                <component :is="tab.icon" :size="16" /> {{ tab.label }}
            </button>
        </div>

        <CardWrapper v-if="!isDraft && !isPendingApproval" class="min-h-[300px] relative mb-20">
            <div v-if="isLoadingTab" class="absolute inset-0 z-10 bg-white/60 backdrop-blur-sm flex flex-col items-center justify-center rounded-2xl">
                <div class="w-8 h-8 border-4 border-indigo-500 border-t-transparent rounded-full animate-spin"></div>
            </div>

            <div class="overflow-x-auto p-1">
                <table class="w-full text-left text-sm text-gray-600 whitespace-nowrap">
                    <thead class="text-[11px] text-gray-500 uppercase bg-gray-50">
                        <tr v-if="activeTab === 'history'">
                            <th class="px-4 py-3 rounded-tl-xl">Waktu Transaksi</th>
                            <th class="px-4 py-3">Metode & Referensi</th>
                            <th class="px-4 py-3">Penerima</th>
                            <th class="px-4 py-3 text-right">Nominal Bayar</th>
                            <th class="px-4 py-3 text-center rounded-tr-xl">Aksi</th>
                        </tr>
                        <tr v-else-if="activeTab === 'returns'">
                            <th class="px-4 py-3 rounded-tl-xl">Tanggal Retur</th>
                            <th class="px-4 py-3">No. Dokumen</th>
                            <th class="px-4 py-3">Penanganan</th>
                            <th class="px-4 py-3 text-right rounded-tr-xl">Total Nilai</th>
                        </tr>
                        <tr v-else-if="activeTab === 'adjustments'">
                            <th class="px-4 py-3 rounded-tl-xl">Tanggal Nota</th>
                            <th class="px-4 py-3">Alasan / Referensi</th>
                            <th class="px-4 py-3 text-center">Tipe Nota</th>
                            <th class="px-4 py-3 text-right rounded-tr-xl">Nominal</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        <tr v-if="tabData.length === 0 && !isLoadingTab">
                            <td colspan="5" class="py-16 text-center text-gray-400">
                                <Activity :size="48" class="mx-auto mb-3 opacity-20" />
                                <p>Tidak ada rekaman data.</p>
                            </td>
                        </tr>

                        <template v-if="activeTab === 'history'">
                            <tr v-for="item in tabData" :key="item.payment_id" class="hover:bg-gray-50/50">
                                <td class="px-4 py-3 font-mono text-xs">{{ formatDate(item.payment_date) }}</td>
                                <td class="px-4 py-3">
                                    <span class="font-bold text-gray-900 block">{{ item.payment_method?.name || 'Saldo Deposit' }}</span>
                                    <span class="text-xs text-gray-500 font-mono">{{ item.reference_number || item.transaction_id || '-' }}</span>
                                </td>
                                <td class="px-4 py-3 text-xs">{{ item.received_by?.full_name || 'Gateway (Auto)' }}</td>
                                <td class="px-4 py-3 text-right font-black text-green-600">{{ formatCurrency(item.amount) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <TableActionButton :icon="Trash2" severity="danger" title="Hapus Jurnal Bayar" @click="deletePayment(item.payment_id)" />
                                </td>
                            </tr>
                        </template>

                        <template v-else-if="activeTab === 'returns'">
                            <tr v-for="item in tabData" :key="item.return_id" class="hover:bg-gray-50/50">
                                <td class="px-4 py-3">{{ formatDate(item.return_date) }}</td>
                                <td class="px-4 py-3 font-mono font-bold">{{ item.return_number }}</td>
                                <td class="px-4 py-3">
                                    <span class="text-[9px] px-2 py-0.5 rounded font-bold uppercase border border-gray-200">
                                        {{ item.return_handling_type.replace('_', ' ') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-black text-red-600">{{ formatCurrency(item.total_amount) }}</td>
                            </tr>
                        </template>

                        <template v-else-if="activeTab === 'adjustments'">
                            <tr v-for="item in tabData" :key="item.adjustment_id" class="hover:bg-gray-50/50">
                                <td class="px-4 py-3">{{ formatDate(item.adjustment_date) }}</td>
                                <td class="px-4 py-3 max-w-sm truncate" :title="item.reason">{{ item.reason }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="text-[9px] px-2 py-0.5 rounded font-bold uppercase" :class="item.type === 'debit_note' ? 'bg-blue-50 text-blue-600' : 'bg-red-50 text-red-600'">
                                        {{ item.type.replace('_', ' ') }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right font-black" :class="item.type === 'debit_note' ? 'text-blue-600' : 'text-red-600'">
                                    {{ item.type === 'debit_note' ? '+' : '-' }} {{ formatCurrency(item.amount) }}
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </CardWrapper>

        <Modal :show="showPaymentModal" header="Pencatatan Pembayaran Klien" maxWidth="2xl" @close="showPaymentModal = false">
            <form @submit.prevent="submitPayment" class="p-2">
                
                <div class="flex justify-between items-center bg-gray-50 p-4 rounded-xl border border-gray-200 mb-6">
                    <div>
                        <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Total Tagihan Berjalan</p>
                        <p class="text-2xl font-black text-red-600 font-mono">{{ formatCurrency(sisaTagihan) }}</p>
                    </div>
                    <div class="text-right border-l border-gray-200 pl-4">
                        <p class="text-xs text-gray-500 font-bold uppercase tracking-wider mb-1">Saldo Deposit Klien</p>
                        <p class="text-xl font-black text-green-600 font-mono">{{ formatCurrency(invoice.client?.balance || 0) }}</p>
                    </div>
                </div>

                <div class="space-y-5">
                    <div v-if="(invoice.client?.balance || 0) > 0" class="p-3 border border-emerald-200 bg-emerald-50 rounded-lg flex items-center gap-3">
                        <CheckboxInput v-model="paymentForm.use_credit" label="Potong Tagihan Menggunakan Saldo Deposit" :binary="true" />
                        <div v-if="paymentForm.use_credit" class="ml-auto text-sm font-bold text-emerald-700">
                            - {{ formatCurrency(Math.min(sisaTagihan, invoice.client?.balance || 0)) }}
                        </div>
                    </div>

                    <div v-if="!paymentForm.use_credit || sisaTagihan > (invoice.client?.balance || 0)">
                        <div class="bg-blue-50/50 p-4 rounded-xl border border-blue-100 space-y-4">
                            <h4 class="text-xs font-bold text-blue-800 uppercase tracking-widest flex items-center gap-1.5 border-b border-blue-100 pb-2 mb-2"><Banknote :size="14"/> Penerimaan Kas (Tunai/Bank)</h4>
                            
                            <CurrencyInput 
                                v-model="paymentForm.amount" 
                                label="Nominal Uang Diterima *" 
                                required 
                                :errorMessage="paymentForm.errors.amount" 
                            />
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <SelectInput 
                                    v-model="paymentForm.payment_method_id" 
                                    :options="methodOptions" 
                                    label="Cara Bayar *" 
                                    required 
                                    :errorMessage="paymentForm.errors.payment_method_id" 
                                />
                                <SelectInput 
                                    v-model="paymentForm.company_bank_account_id" 
                                    :options="bankOptions" 
                                    label="Disimpan Ke Rekening *" 
                                    required 
                                    :errorMessage="paymentForm.errors.company_bank_account_id" 
                                />
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <TextInput 
                                    v-model="paymentForm.reference_number" 
                                    label="Nomor Referensi (Struk/Mutasi)" 
                                    placeholder="Opsional..." 
                                />
                                <DateInput 
                                    v-model="paymentForm.payment_date" 
                                    label="Tanggal Diterima *" 
                                    required 
                                />
                            </div>
                            <FileInput 
                                v-model="paymentForm.proof_of_payment" 
                                label="Unggah Bukti Transfer (Opsional)" 
                                accept="image/jpeg, image/png, image/jpg" 
                            />
                        </div>
                    </div>

                    <TextareaInput 
                        v-model="paymentForm.notes" 
                        label="Catatan Tambahan" 
                        placeholder="Misal: Titip lewat kurir Lalamove..." 
                        :rows="2" 
                    />
                </div>

                <div class="mt-6 pt-4 border-t border-gray-100 flex justify-end gap-3">
                    <SecondaryButton label="Batal" @click="showPaymentModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="CheckCircle2" label="Simpan Transaksi Kas" :isLoading="paymentForm.processing" class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600" />
                </div>
            </form>
        </Modal>

        <Modal :show="showRejectModal" header="Tolak Ajuan Faktur" maxWidth="md" @close="showRejectModal = false">
            <form @submit.prevent="executeRejectApproval" class="p-2">
                <TextareaInput 
                    v-model="rejectForm.reject_notes" 
                    label="Alasan Penolakan *" 
                    required
                    placeholder="Berikan alasan mengapa faktur ini ditolak..." 
                    :rows="4" 
                    :errorMessage="rejectForm.errors.reject_notes"
                />
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton label="Batal" @click="showRejectModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Konfirmasi Tolak" :isLoading="rejectForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600" />
                </div>
            </form>
        </Modal>

    </AuthenticatedLayout>
</template>