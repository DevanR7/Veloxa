<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import { 
    FileText, ArrowLeft, Package, Calendar, CreditCard, 
    Upload, Building2, AlertCircle, CheckCircle 
} from 'lucide-vue-next';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';

const props = defineProps({
    invoice: Object,
    salesUsers: Array,
    paymentMethods: Array,
    companyBankAccounts: Array,
    gatewayMethod: Object
});

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const form = useForm({
    payment_method_id: props.paymentMethods?.[0]?.payment_method_id || '',
    company_bank_account_id: props.companyBankAccounts?.[0]?.company_bank_account_id || '',
    payment_amount: props.invoice?.remaining_balance || 0,
    use_credit: false,
    proof_of_payment: null,
    reference_number: '',
    notes: ''
});

const handleFileChange = (e) => {
    form.proof_of_payment = e.target.files[0];
};

const submitPayment = () => {
    form.post(route('client.invoices.uploadProof', props.invoice.invoice_id), {
        preserveScroll: true
    });
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'unpaid':
            return { label: 'Belum Dibayar', color: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' };
        case 'partially_paid':
            return { label: 'Dibayar Sebagian', color: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300' };
        case 'paid':
            return { label: 'Lunas', color: 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' };
        case 'pending_verification':
            return { label: 'Menunggu Verifikasi', color: 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300' };
        default:
            return { label: status, color: 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300' };
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Detail Invoice #${invoice?.invoice_number}`" />

        <!-- Header -->
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <Link :href="route('client.invoices.index')" class="text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                        <ArrowLeft class="w-5 h-5" />
                    </Link>
                    <h1 class="text-2xl font-bold text-gray-800 dark:text-white flex items-center gap-2">
                        <FileText class="w-6 h-6 text-primary-600" />
                        Invoice {{ invoice?.invoice_number }}
                    </h1>
                </div>
                <p class="text-gray-500 text-sm pl-7">Rincian faktur penjualan dan pengiriman bukti pembayaran.</p>
            </div>

            <div>
                <span 
                    class="px-3 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider"
                    :class="getStatusBadge(invoice?.status).color"
                >
                    {{ getStatusBadge(invoice?.status).label }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Details Column (2 Cols) -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Information Card -->
                <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 p-6">
                    <h3 class="font-bold text-gray-800 dark:text-gray-100 text-sm mb-4 pb-2 border-b border-gray-100 dark:border-zinc-800 flex items-center gap-2">
                        <Calendar class="w-4 h-4 text-primary-600" />
                        Informasi Faktur
                    </h3>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                        <div>
                            <p class="text-xs text-gray-500 mb-0.5">No. Invoice</p>
                            <p class="font-semibold text-gray-900 dark:text-white">{{ invoice?.invoice_number }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-0.5">Tgl Order</p>
                            <p class="font-semibold text-gray-900 dark:text-white">
                                {{ new Date(invoice?.order_date).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' }) }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-0.5">Jatuh Tempo</p>
                            <p class="font-semibold text-gray-900 dark:text-white">
                                {{ new Date(invoice?.due_date).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' }) }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-0.5">Status Pembayaran</p>
                            <p class="font-semibold text-gray-900 dark:text-white capitalize">{{ invoice?.payment_status || invoice?.status }}</p>
                        </div>
                    </div>
                </div>

                <!-- Products Table -->
                <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 p-6">
                    <h3 class="font-bold text-gray-800 dark:text-gray-100 text-sm mb-4 pb-2 border-b border-gray-100 dark:border-zinc-800 flex items-center gap-2">
                        <Package class="w-4 h-4 text-primary-600" />
                        Detail Produk Faktur
                    </h3>

                    <div class="overflow-x-auto border border-gray-200 dark:border-zinc-800 rounded-lg">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 dark:bg-zinc-800/80 text-gray-600 dark:text-gray-400 font-semibold border-b border-gray-200 dark:border-zinc-800">
                                <tr>
                                    <th class="py-3 px-4">Produk</th>
                                    <th class="py-3 px-4 text-right">Harga</th>
                                    <th class="py-3 px-4 text-center">Qty</th>
                                    <th class="py-3 px-4 text-right">Subtotal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-zinc-800">
                                <tr v-for="item in invoice?.items" :key="item.id" class="hover:bg-gray-50/50 dark:hover:bg-zinc-800/30">
                                    <td class="py-3 px-4 font-medium text-gray-900 dark:text-white">
                                        {{ item.product?.product_name }}
                                    </td>
                                    <td class="py-3 px-4 text-right text-gray-700 dark:text-gray-300">
                                        {{ formatCurrency(item.unit_price) }}
                                    </td>
                                    <td class="py-3 px-4 text-center text-gray-700 dark:text-gray-300">
                                        {{ item.quantity }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold text-gray-900 dark:text-white">
                                        {{ formatCurrency(item.subtotal) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Payment Form Section (if not fully paid) -->
                <div v-if="invoice?.status !== 'paid'" class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 p-6">
                    <h3 class="font-bold text-gray-800 dark:text-gray-100 text-sm mb-4 pb-2 border-b border-gray-100 dark:border-zinc-800 flex items-center gap-2">
                        <CreditCard class="w-4 h-4 text-primary-600" />
                        Konfirmasi Pembayaran
                    </h3>

                    <form @submit.prevent="submitPayment" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Metode Pembayaran</label>
                                <select 
                                    v-model="form.payment_method_id"
                                    class="w-full rounded-md border border-gray-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-sm px-3 py-2"
                                >
                                    <option v-for="pm in props.paymentMethods" :key="pm.payment_method_id" :value="pm.payment_method_id">
                                        {{ pm.name }}
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Rekening Tujuan</label>
                                <select 
                                    v-model="form.company_bank_account_id"
                                    class="w-full rounded-md border border-gray-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-sm px-3 py-2"
                                >
                                    <option v-for="bank in props.companyBankAccounts" :key="bank.company_bank_account_id" :value="bank.company_bank_account_id">
                                        {{ bank.bank_name }} - {{ bank.account_number }} (a/n {{ bank.account_holder }})
                                    </option>
                                </select>
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Jumlah Pembayaran</label>
                                <input 
                                    type="number" 
                                    v-model.number="form.payment_amount" 
                                    step="any"
                                    class="w-full rounded-md border border-gray-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-sm px-3 py-2 font-semibold"
                                />
                            </div>

                            <div>
                                <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Nomor Referensi Transaksi</label>
                                <input 
                                    type="text" 
                                    v-model="form.reference_number" 
                                    placeholder="Contoh: Ref / No. Resi Bank"
                                    class="w-full rounded-md border border-gray-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-sm px-3 py-2"
                                />
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Unggah Bukti Transfer</label>
                            <input 
                                type="file" 
                                @change="handleFileChange" 
                                accept="image/*"
                                class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100"
                            />
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Catatan Tambahan</label>
                            <textarea 
                                v-model="form.notes" 
                                rows="2" 
                                class="w-full rounded-md border border-gray-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-sm px-3 py-2"
                            ></textarea>
                        </div>

                        <div class="flex justify-end pt-2">
                            <PrimaryButton 
                                type="submit" 
                                label="Kirim Bukti Pembayaran" 
                                :icon="Upload"
                                :isLoading="form.processing"
                                :disabled="form.processing"
                            />
                        </div>
                    </form>
                </div>

            </div>

            <!-- Summary Column (1 Col) -->
            <div class="lg:col-span-1 space-y-6">
                
                <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 p-6">
                    <h3 class="font-bold text-gray-800 dark:text-gray-100 text-sm mb-4 pb-2 border-b border-gray-100 dark:border-zinc-800">
                        Ringkasan Pembayaran
                    </h3>

                    <div class="space-y-3">
                        <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400">
                            <span>Subtotal Produk</span>
                            <span class="font-semibold text-gray-900 dark:text-white">{{ formatCurrency(invoice?.subtotal) }}</span>
                        </div>
                        <div v-if="invoice?.tax_amount" class="flex justify-between text-sm text-gray-600 dark:text-gray-400">
                            <span>Pajak</span>
                            <span class="font-semibold text-gray-900 dark:text-white">{{ formatCurrency(invoice?.tax_amount) }}</span>
                        </div>
                        <hr class="border-gray-100 dark:border-zinc-800 my-2" />
                        <div class="flex justify-between text-sm font-semibold text-gray-900 dark:text-white">
                            <span>Total Faktur</span>
                            <span>{{ formatCurrency(invoice?.total_amount) }}</span>
                        </div>
                        <div class="flex justify-between text-base font-bold text-red-600 dark:text-red-400">
                            <span>Sisa Tagihan</span>
                            <span>{{ formatCurrency(invoice?.remaining_balance) }}</span>
                        </div>
                    </div>
                </div>

            </div>

        </div>

    </AuthenticatedLayout>
</template>
