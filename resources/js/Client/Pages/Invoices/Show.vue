<script setup>
import { computed } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import InvoiceStatusTracker from '@/Components/UI/InvoiceStatusTracker.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import FileInput from '@/Components/Form/FileInput.vue';
import { 
    FileText, Package, Calendar, CreditCard, 
    Upload, Building2, AlertCircle, CheckCircle2,
    Clock, ShieldCheck, History, DollarSign, Globe, Truck, Calculator
} from 'lucide-vue-next';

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

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' });
};

// Mesin Reverse-Engineering Desimal ke Pecahan untuk DPP
const decimalToFraction = (decimalValue) => {
    if (!decimalValue && decimalValue !== 0) return '';
    const dec = parseFloat(decimalValue);
    if (isNaN(dec) || dec <= 0) return '';
    
    // Quick check untuk rasio standar 11/12 (~0.91666667)
    if (Math.abs(dec - (11/12)) < 0.0005) {
        return `11/12 (${dec.toFixed(5)})`;
    }

    const tolerance = 1.0E-6;
    let h1 = 1, h2 = 0, k1 = 0, k2 = 1;
    let b = dec;
    
    do {
        let a = Math.floor(b);
        let aux = h1; h1 = a * h1 + h2; h2 = aux;
        aux = k1; k1 = a * k1 + k2; k2 = aux;
        if (Math.abs(b - a) < tolerance) break;
        b = 1 / (b - a);
    } while (Math.abs(dec - h1 / k1) > tolerance && k1 <= 1000);

    if (k1 > 1 && k1 <= 1000) {
        return `${h1}/${k1} (${dec.toFixed(5)})`;
    }
    return dec.toFixed(5);
};

const dppFactorInfo = computed(() => {
    if (props.invoice?.custom_dpp_factor) {
        return decimalToFraction(props.invoice.custom_dpp_factor);
    }
    if (props.invoice?.use_custom_dpp_factor) {
        return decimalToFraction(11/12);
    }
    if (props.invoice?.dpp && props.invoice?.taxable_amount && props.invoice.taxable_amount > 0) {
        const ratio = props.invoice.dpp / props.invoice.taxable_amount;
        if (Math.abs(ratio - 1) > 0.001) {
            return decimalToFraction(ratio);
        }
    }
    return null;
});

const form = useForm({
    payment_method_id: props.paymentMethods?.[0]?.payment_method_id || '',
    company_bank_account_id: props.companyBankAccounts?.[0]?.company_bank_account_id || '',
    payment_amount: props.invoice?.remaining_balance || props.invoice?.total_amount || 0,
    use_credit: false,
    proof_of_payment: null,
    reference_number: '',
    notes: ''
});

const paymentMethodOptions = computed(() => {
    return (props.paymentMethods || []).map(pm => ({
        label: pm.name,
        value: pm.payment_method_id
    }));
});

const companyBankOptions = computed(() => {
    return (props.companyBankAccounts || []).map(bank => ({
        label: `${bank.bank_name} - ${bank.account_number} (a/n ${bank.account_holder})`,
        value: bank.company_bank_account_id
    }));
});

const submitPayment = () => {
    form.post(route('client.invoices.uploadProof', props.invoice.invoice_id), {
        preserveScroll: true
    });
};

const getStatusBadge = (status, dueDate) => {
    const isOverdue = dueDate && new Date(dueDate) < new Date() && status !== 'paid';
    if (isOverdue) {
        return { 
            label: 'Jatuh Tempo', 
            color: 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60',
            icon: AlertCircle
        };
    }
    switch (status) {
        case 'unpaid':
            return { 
                label: 'Belum Dibayar', 
                color: 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60',
                icon: Clock
            };
        case 'partially_paid':
            return { 
                label: 'Dibayar Sebagian', 
                color: 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60',
                icon: Clock
            };
        case 'paid':
            return { 
                label: 'Lunas', 
                color: 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60',
                icon: CheckCircle2
            };
        case 'pending_verification':
            return { 
                label: 'Menunggu Verifikasi', 
                color: 'bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 border border-purple-200 dark:border-purple-800/60',
                icon: ShieldCheck
            };
        default:
            return { 
                label: status, 
                color: 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700',
                icon: Clock
            };
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Detail Invoice #${invoice?.invoice_number}`" />

        <!-- Header Utama ERP (Title di Kiri, Kembali di Kanan) -->
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <FileText class="w-6 h-6 text-primary-600 dark:text-primary-400" />
                        Invoice <span class="font-mono text-primary-600 dark:text-primary-400">#{{ invoice?.invoice_number }}</span>
                    </h1>
                    <span 
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider"
                        :class="getStatusBadge(invoice?.status, invoice?.due_date).color"
                    >
                        <component :is="getStatusBadge(invoice?.status, invoice?.due_date).icon" class="w-3.5 h-3.5" />
                        {{ getStatusBadge(invoice?.status, invoice?.due_date).label }}
                    </span>
                </div>
                <p class="text-slate-500 dark:text-slate-400 text-sm mt-1">Rincian faktur penjualan dan pengiriman bukti pembayaran.</p>
            </div>

            <div class="shrink-0">
                <BackButton :href="route('client.invoices.index')" />
            </div>
        </div>

        <!-- Status Tracker Progress Bar -->
        <InvoiceStatusTracker :status="invoice?.status || 'draft'" class="mb-6" />

        <!-- Layout Grid utama 3 Kolom -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Details Column (2 Cols) -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Information Card -->
                <CardWrapper>
                    <CardHeader 
                        title="Informasi Faktur" 
                        description="Detail nomor faktur, tanggal penerbitan, dan jatuh tempo pembayaran"
                    >
                        <template #icon>
                            <Calendar class="w-5 h-5 text-primary-600 dark:text-primary-400" />
                        </template>
                    </CardHeader>

                    <CardSection>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                            <div>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mb-0.5">No. Invoice</p>
                                <p class="font-mono font-bold text-slate-900 dark:text-white">{{ invoice?.invoice_number }}</p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mb-0.5">Tgl Order</p>
                                <p class="font-semibold text-slate-900 dark:text-white">
                                    {{ formatDate(invoice?.order_date) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mb-0.5">Jatuh Tempo</p>
                                <p class="font-semibold text-slate-900 dark:text-white">
                                    {{ formatDate(invoice?.due_date) }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-slate-400 dark:text-slate-500 mb-0.5">Status Tagihan</p>
                                <p class="font-semibold text-slate-900 dark:text-white capitalize">
                                    {{ getStatusBadge(invoice?.status, invoice?.due_date).label }}
                                </p>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Notes Card (If exists) -->
                <CardWrapper v-if="invoice?.public_notes">
                    <CardHeader 
                        title="Catatan / Instruksi" 
                        description="Catatan tambahan dari pihak perusahaan"
                    >
                        <template #icon>
                            <FileText class="w-5 h-5 text-primary-600 dark:text-primary-400" />
                        </template>
                    </CardHeader>
                    <CardSection>
                        <div class="whitespace-pre-wrap text-sm text-slate-700 dark:text-slate-300 bg-slate-50 dark:bg-slate-800/50 p-4 rounded-lg border border-slate-100 dark:border-slate-800">
                            {{ invoice.public_notes }}
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Products Table Card -->
                <CardWrapper>
                    <CardHeader 
                        title="Detail Produk Faktur" 
                        description="Daftar item produk dan rincian kuantitas pada faktur ini"
                    >
                        <template #icon>
                            <Package class="w-5 h-5 text-primary-600 dark:text-primary-400" />
                        </template>
                    </CardHeader>

                    <CardSection>
                        <div class="overflow-hidden border border-slate-200 dark:border-slate-800 rounded-lg">
                            <ResponsiveTable :items="invoice?.items || []">
                                <!-- Desktop View: PrimeVue DataTable -->
                                <template #desktop>
                                    <DataTable :value="invoice?.items || []" :paginator="false" hoverableRows dataKey="id">
                                        <Column field="product.product_name" header="Produk">
                                            <template #body="{ data }">
                                                <span class="font-medium text-slate-900 dark:text-white">
                                                    {{ data.product?.product_name || '-' }}
                                                </span>
                                            </template>
                                        </Column>

                                        <Column field="price_per_unit" header="Harga Satuan" class="text-right" headerClass="justify-end">
                                            <template #body="{ data }">
                                                <span class="font-mono text-slate-700 dark:text-slate-300">
                                                    {{ formatCurrency(data.price_per_unit) }}
                                                </span>
                                            </template>
                                        </Column>

                                        <Column field="quantity" header="Qty" class="text-center" headerClass="justify-center">
                                            <template #body="{ data }">
                                                <span class="font-semibold text-slate-800 dark:text-slate-200">
                                                    {{ data.quantity }}
                                                </span>
                                            </template>
                                        </Column>

                                        <Column field="discounts" header="Diskon" class="text-center" headerClass="justify-center">
                                            <template #body="{ data }">
                                                <span v-if="data.discounts && data.discounts.length > 0" class="text-xs bg-blue-50 text-blue-600 border border-blue-200 px-2 py-0.5 rounded font-bold dark:bg-blue-900/30 dark:border-blue-800 dark:text-blue-400">
                                                    {{ data.discounts.join('% + ') }}%
                                                </span>
                                                <span v-else class="text-slate-400">-</span>
                                            </template>
                                        </Column>

                                        <Column field="subtotal" header="Subtotal" class="text-right" headerClass="justify-end">
                                            <template #body="{ data }">
                                                <span class="font-mono font-bold text-slate-900 dark:text-white">
                                                    {{ formatCurrency(data.subtotal) }}
                                                </span>
                                            </template>
                                        </Column>
                                    </DataTable>
                                </template>

                                <!-- Mobile Card View -->
                                <template #mobile="{ item }">
                                    <div class="p-4 space-y-2 border-b border-slate-150 dark:border-slate-800 last:border-0">
                                        <p class="font-semibold text-slate-900 dark:text-white text-sm">
                                            {{ item.product?.product_name || '-' }}
                                        </p>
                                        <div class="flex justify-between items-center text-xs text-slate-500 dark:text-slate-400">
                                            <span>
                                                {{ item.quantity }} x {{ formatCurrency(item.price_per_unit) }}
                                                <span v-if="item.discounts && item.discounts.length > 0" class="ml-1 text-blue-600 dark:text-blue-400 font-bold">({{ item.discounts.join('% + ') }}%)</span>
                                            </span>
                                            <span class="font-mono font-bold text-slate-900 dark:text-white text-sm">
                                                {{ formatCurrency(item.subtotal) }}
                                            </span>
                                        </div>
                                    </div>
                                </template>

                                <!-- Empty State -->
                                <template #empty>
                                    <div class="text-center py-6 text-slate-400">
                                        Tidak ada item produk pada faktur ini.
                                    </div>
                                </template>
                            </ResponsiveTable>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Biaya Tambahan Card (If exists) -->
                <CardWrapper v-if="invoice?.additional_costs && invoice.additional_costs.length > 0">
                    <CardHeader 
                        title="Biaya Tambahan Faktur" 
                        description="Rincian biaya penanganan atau pengiriman"
                    >
                        <template #icon>
                            <Truck class="w-5 h-5 text-primary-600 dark:text-primary-400" />
                        </template>
                    </CardHeader>
                    <CardSection>
                        <div class="space-y-2">
                            <div v-for="cost in invoice.additional_costs" :key="cost.id" class="flex justify-between items-center text-sm text-slate-700 dark:text-slate-300 bg-slate-50 dark:bg-slate-800/50 p-3 rounded-lg border border-slate-100 dark:border-slate-800">
                                <span class="font-medium">{{ cost.description }}</span>
                                <span class="font-bold font-mono text-slate-900 dark:text-white">{{ formatCurrency(cost.amount) }}</span>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Payment History Card (If Payments exist) -->
                <CardWrapper v-if="invoice?.payments && invoice.payments.length > 0">
                    <CardHeader 
                        title="Riwayat Pembayaran" 
                        description="Catatan riwayat pembayaran yang telah dikirimkan atau diverifikasi"
                    >
                        <template #icon>
                            <History class="w-5 h-5 text-primary-600 dark:text-primary-400" />
                        </template>
                    </CardHeader>

                    <CardSection>
                        <div class="overflow-hidden border border-slate-200 dark:border-slate-800 rounded-lg">
                            <ResponsiveTable :items="invoice.payments">
                                <template #desktop>
                                    <DataTable :value="invoice.payments" :paginator="false" hoverableRows dataKey="payment_id">
                                        <Column field="payment_date" header="Tanggal">
                                            <template #body="{ data }">
                                                <span class="text-slate-700 dark:text-slate-300">
                                                    {{ formatDate(data.payment_date) }}
                                                </span>
                                            </template>
                                        </Column>

                                        <Column field="paymentMethod.name" header="Metode">
                                            <template #body="{ data }">
                                                <span class="font-medium text-slate-800 dark:text-slate-200">
                                                    {{ data.paymentMethod?.name || 'Saldo Kredit' }}
                                                </span>
                                            </template>
                                        </Column>

                                        <Column field="amount" header="Jumlah" class="text-right" headerClass="justify-end">
                                            <template #body="{ data }">
                                                <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">
                                                    {{ formatCurrency(data.amount) }}
                                                </span>
                                            </template>
                                        </Column>

                                        <Column field="status" header="Status" class="text-center" headerClass="justify-center">
                                            <template #body="{ data }">
                                                <span 
                                                    class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                                    :class="data.status === 'completed' ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300'"
                                                >
                                                    {{ data.status === 'completed' ? 'Terverifikasi' : 'Menunggu Verifikasi' }}
                                                </span>
                                            </template>
                                        </Column>
                                    </DataTable>
                                </template>

                                <template #mobile="{ item }">
                                    <div class="p-4 space-y-1.5 border-b border-slate-150 dark:border-slate-800 last:border-0">
                                        <div class="flex justify-between items-center">
                                            <span class="font-semibold text-slate-800 dark:text-slate-200 text-sm">
                                                {{ item.paymentMethod?.name || 'Saldo Kredit' }}
                                            </span>
                                            <span class="font-mono font-bold text-emerald-600 text-sm">
                                                {{ formatCurrency(item.amount) }}
                                            </span>
                                        </div>
                                        <div class="flex justify-between items-center text-xs text-slate-500">
                                            <span>{{ formatDate(item.payment_date) }}</span>
                                            <span class="capitalize font-medium">{{ item.status }}</span>
                                        </div>
                                    </div>
                                </template>
                            </ResponsiveTable>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Payment Upload Form Section (If not fully paid) -->
                <CardWrapper v-if="invoice?.status !== 'paid'">
                    <CardHeader 
                        title="Konfirmasi Pembayaran Transfer" 
                        description="Unggah bukti pembayaran dan masukkan informasi transfer bank Anda"
                    >
                        <template #icon>
                            <CreditCard class="w-5 h-5 text-primary-600 dark:text-primary-400" />
                        </template>
                    </CardHeader>

                    <CardSection>
                        <form @submit.prevent="submitPayment" class="space-y-5">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <SelectInput 
                                    v-model="form.payment_method_id"
                                    label="Metode Pembayaran"
                                    :options="paymentMethodOptions"
                                    optionLabel="label"
                                    optionValue="value"
                                    placeholder="Pilih Metode..."
                                    :errorMessage="form.errors.payment_method_id"
                                    required
                                />

                                <SelectInput 
                                    v-model="form.company_bank_account_id"
                                    label="Rekening Bank Tujuan"
                                    :options="companyBankOptions"
                                    optionLabel="label"
                                    optionValue="value"
                                    placeholder="Pilih Rekening Tujuan..."
                                    :errorMessage="form.errors.company_bank_account_id"
                                    required
                                />

                                <CurrencyInput 
                                    v-model="form.payment_amount"
                                    label="Jumlah Pembayaran"
                                    placeholder="0"
                                    :errorMessage="form.errors.payment_amount"
                                    required
                                />

                                <TextInput 
                                    v-model="form.reference_number"
                                    label="Nomor Referensi Transaksi"
                                    placeholder="Contoh: Ref / No. Resi Bank"
                                    :errorMessage="form.errors.reference_number"
                                />
                            </div>

                            <FileInput 
                                v-model="form.proof_of_payment"
                                label="Unggah Bukti Transfer"
                                accept="image/*"
                                :errorMessage="form.errors.proof_of_payment"
                            />

                            <TextareaInput 
                                v-model="form.notes"
                                label="Catatan Tambahan"
                                placeholder="Catatan opsional mengenai pembayaran ini..."
                                :errorMessage="form.errors.notes"
                                rows="2"
                            />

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
                    </CardSection>
                </CardWrapper>

            </div>

            <!-- Summary Column (1 Col) -->
            <div class="lg:col-span-1 space-y-6">
                
                <CardWrapper class="sticky top-6">
                    <CardHeader 
                        title="Ringkasan Pembayaran" 
                        description="Rincian akumulasi nilai faktur dan sisa tagihan"
                    >
                        <template #icon>
                            <DollarSign class="w-5 h-5 text-primary-600 dark:text-primary-400" />
                        </template>
                    </CardHeader>

                    <CardSection>
                        <div class="space-y-4">
                            <div class="space-y-2.5">
                                <div class="flex justify-between text-xs text-slate-500 dark:text-slate-400">
                                    <span>Subtotal Barang (Gross)</span>
                                    <span class="font-mono font-semibold text-slate-800 dark:text-slate-200">
                                        {{ formatCurrency(invoice?.subtotal) }}
                                    </span>
                                </div>

                                <div v-if="invoice?.discount_amount" class="flex justify-between text-xs text-rose-600 dark:text-rose-400">
                                    <span>Diskon Dokumen</span>
                                    <span class="font-mono font-semibold">
                                        - {{ formatCurrency(invoice.discount_amount) }}
                                    </span>
                                </div>

                                <div v-if="invoice?.rounding_discount_amount" class="flex justify-between text-xs text-amber-600 dark:text-amber-400">
                                    <span>Pembulatan</span>
                                    <span class="font-mono font-semibold">
                                        {{ (invoice.rounding_discount_amount || 0) > 0 ? '-' : '+' }} {{ formatCurrency(Math.abs(invoice.rounding_discount_amount || 0)) }}
                                    </span>
                                </div>

                                <div v-if="invoice?.dpp || invoice?.taxable_amount" class="flex justify-between items-center text-xs font-bold text-slate-700 dark:text-slate-300 pt-2 border-t border-slate-150 dark:border-slate-800">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span>DPP / Netto</span>
                                        <span v-if="dppFactorInfo" class="bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400 text-[10px] px-1.5 py-0.5 rounded font-mono font-bold normal-case tracking-normal">
                                            Faktor: {{ dppFactorInfo }}
                                        </span>
                                    </div>
                                    <span class="font-mono">
                                        {{ formatCurrency(invoice.dpp || invoice.taxable_amount) }}
                                    </span>
                                </div>

                                <div v-if="invoice?.ppn || invoice?.tax_amount" class="flex justify-between text-xs text-indigo-600 dark:text-indigo-400">
                                    <span>Pajak (PPN)</span>
                                    <span class="font-mono font-semibold">
                                        + {{ formatCurrency(invoice.ppn || invoice.tax_amount) }}
                                    </span>
                                </div>

                                <div v-if="invoice?.additional_costs && invoice.additional_costs.length > 0" class="flex justify-between text-xs text-blue-600 dark:text-blue-400">
                                    <span>Total Biaya Tambahan</span>
                                    <span class="font-mono font-semibold">
                                        + {{ formatCurrency(invoice.additional_costs.reduce((sum, c) => sum + parseFloat(c.amount), 0)) }}
                                    </span>
                                </div>

                                <div class="pt-3 border-t border-slate-150 dark:border-slate-800 flex justify-between items-baseline">
                                    <span class="text-xs uppercase tracking-wider font-bold text-slate-700 dark:text-slate-300">Total Faktur</span>
                                    <span class="text-base font-bold font-mono text-slate-900 dark:text-white">
                                        {{ formatCurrency(invoice?.total_amount) }}
                                    </span>
                                </div>

                                <div v-if="invoice?.amount_paid" class="flex justify-between text-xs text-emerald-600 dark:text-emerald-400">
                                    <span>Telah Dibayar</span>
                                    <span class="font-mono font-semibold">
                                        {{ formatCurrency(invoice.amount_paid) }}
                                    </span>
                                </div>

                                <div class="pt-2 border-t border-slate-150 dark:border-slate-800 flex justify-between items-baseline">
                                    <span class="text-xs uppercase tracking-wider font-bold text-rose-600 dark:text-rose-400">Sisa Tagihan</span>
                                    <span class="text-xl font-bold font-mono text-rose-600 dark:text-rose-400">
                                        {{ formatCurrency(invoice?.real_remaining_balance ?? invoice?.remaining_balance ?? (invoice?.status === 'paid' ? 0 : invoice?.total_amount)) }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

            </div>

        </div>

    </AuthenticatedLayout>
</template>
