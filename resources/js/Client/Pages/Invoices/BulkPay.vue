<script setup>
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import { CreditCard, Upload, DollarSign, AlertCircle } from 'lucide-vue-next';

const props = defineProps({
    invoices: {
        type: Array,
        default: () => []
    },
    availableBalance: {
        type: Number,
        default: 0
    },
    pendingBalance: {
        type: Number,
        default: 0
    },
    paymentMethods: {
        type: Array,
        default: () => []
    },
    companyBankAccounts: {
        type: Array,
        default: () => []
    },
    gatewayMethod: Object
});

const selectedInvoiceIds = ref([]);
const useCredit = ref(false);

const toggleAllInvoices = (e) => {
    if (e.target.checked) {
        selectedInvoiceIds.value = props.invoices.map(i => i.invoice_id);
    } else {
        selectedInvoiceIds.value = [];
    }
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' });
};

const selectedInvoicesTotal = computed(() => {
    return props.invoices
        .filter(i => selectedInvoiceIds.value.includes(i.invoice_id))
        .reduce((sum, i) => sum + Number(i.remaining_balance || i.total_amount || 0), 0);
});

const paymentMethodOptions = computed(() => {
    return props.paymentMethods.map(pm => ({
        label: pm.name,
        value: pm.payment_method_id
    }));
});

const companyBankOptions = computed(() => {
    return props.companyBankAccounts.map(bank => ({
        label: `${bank.bank_name} - ${bank.account_number} (a/n ${bank.account_holder})`,
        value: bank.company_bank_account_id
    }));
});

const form = useForm({
    invoice_ids: [],
    payment_method_id: props.paymentMethods?.[0]?.payment_method_id || '',
    company_bank_account_id: props.companyBankAccounts?.[0]?.company_bank_account_id || '',
    payment_amount: 0,
    use_credit: false,
    proof_of_payment: null,
    reference_number: '',
    notes: ''
});

const handleFileChange = (e) => {
    form.proof_of_payment = e.target.files[0];
};

const submitBulkPayment = () => {
    form.invoice_ids = selectedInvoiceIds.value;
    form.payment_amount = selectedInvoicesTotal.value;
    form.use_credit = useCredit.value;

    form.post(route('client.invoices.bulkPay.storeManual'), {
        preserveScroll: true
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Bayar Tagihan Sekaligus (Batch Payment)" />

        <!-- Header Utama ERP (Title di Kiri, Kembali di Kanan) -->
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <CreditCard class="w-6 h-6 text-primary-600" />
                    Bayar Tagihan Sekaligus (Batch Payment)
                </h1>
                <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Pilih beberapa faktur tagihan untuk dibayar sekaligus dalam satu transaksi transfer.</p>
            </div>

            <div class="shrink-0">
                <BackButton :href="route('client.invoices.index')" />
            </div>
        </div>

        <form @submit.prevent="submitBulkPayment" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left Column: Invoice Selector & Payment Form (2 Cols) -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Invoices Selection Card -->
                <CardWrapper>
                    <CardHeader 
                        title="Pilih Faktur Tagihan" 
                        description="Centang satu atau beberapa faktur tagihan yang ingin Anda lunasi sekaligus"
                    >
                        <template #icon>
                            <CreditCard class="w-5 h-5 text-primary-600" />
                        </template>

                        <template #action>
                            <label class="text-xs text-primary-600 dark:text-primary-400 font-semibold cursor-pointer flex items-center gap-1.5">
                                <input 
                                    type="checkbox" 
                                    @change="toggleAllInvoices"
                                    :checked="selectedInvoiceIds.length === props.invoices.length && props.invoices.length > 0"
                                    class="rounded border-gray-300 text-primary-600 focus:ring-primary-500"
                                />
                                Pilih Semua ({{ props.invoices.length }})
                            </label>
                        </template>
                    </CardHeader>

                    <CardSection>
                        <div class="overflow-hidden border border-gray-200 dark:border-gray-800 rounded-lg">
                            <ResponsiveTable :items="props.invoices">
                                <!-- Desktop View: PrimeVue DataTable -->
                                <template #desktop>
                                    <DataTable :value="props.invoices" :paginator="false" hoverableRows dataKey="invoice_id">
                                        <Column header="Pilih" class="text-center" headerClass="justify-center" style="width: 3.5rem">
                                            <template #body="{ data }">
                                                <input 
                                                    type="checkbox" 
                                                    :value="data.invoice_id" 
                                                    v-model="selectedInvoiceIds"
                                                    class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer"
                                                />
                                            </template>
                                        </Column>

                                        <Column field="invoice_number" header="No. Invoice">
                                            <template #body="{ data }">
                                                <span class="font-mono font-bold text-gray-900 dark:text-white">
                                                    {{ data.invoice_number }}
                                                </span>
                                            </template>
                                        </Column>

                                        <Column field="due_date" header="Jatuh Tempo">
                                            <template #body="{ data }">
                                                <span class="text-xs text-gray-700 dark:text-gray-300">
                                                    {{ formatDate(data.due_date) }}
                                                </span>
                                            </template>
                                        </Column>

                                        <Column field="remaining_balance" header="Sisa Tagihan" class="text-right" headerClass="justify-end">
                                            <template #body="{ data }">
                                                <span class="font-mono font-bold text-rose-600 dark:text-rose-400">
                                                    {{ formatCurrency(data.remaining_balance || data.total_amount) }}
                                                </span>
                                            </template>
                                        </Column>
                                    </DataTable>
                                </template>

                                <!-- Mobile Card View -->
                                <template #mobile="{ item }">
                                    <div class="p-4 space-y-2 border-b border-gray-150 dark:border-gray-800 last:border-0">
                                        <div class="flex justify-between items-start gap-2">
                                            <div class="flex items-center gap-2">
                                                <input 
                                                    type="checkbox" 
                                                    :value="item.invoice_id" 
                                                    v-model="selectedInvoiceIds"
                                                    class="rounded border-gray-300 text-primary-600 focus:ring-primary-500 cursor-pointer"
                                                />
                                                <div>
                                                    <p class="font-mono font-bold text-sm text-gray-900 dark:text-white">
                                                        {{ item.invoice_number }}
                                                    </p>
                                                    <p class="text-xs text-gray-400">
                                                        Jatuh Tempo: {{ formatDate(item.due_date) }}
                                                    </p>
                                                </div>
                                            </div>
                                            <span class="font-mono font-bold text-rose-600 text-sm">
                                                {{ formatCurrency(item.remaining_balance || item.total_amount) }}
                                            </span>
                                        </div>
                                    </div>
                                </template>

                                <!-- Empty State -->
                                <template #empty>
                                    <div class="text-center py-8 text-gray-400 dark:text-gray-500">
                                        <CreditCard class="w-8 h-8 mx-auto mb-2 opacity-50" />
                                        <p class="text-sm font-medium">Tidak ada faktur yang memerlukan pembayaran saat ini.</p>
                                    </div>
                                </template>
                            </ResponsiveTable>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Payment Details Card -->
                <CardWrapper>
                    <CardHeader 
                        title="Unggah Bukti Bayar Batch" 
                        description="Lengkapi metode pembayaran, rekening bank tujuan, dan file bukti pembayaran"
                    >
                        <template #icon>
                            <Upload class="w-5 h-5 text-primary-600" />
                        </template>
                    </CardHeader>

                    <CardSection>
                        <div class="space-y-5">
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
                                    placeholder="Pilih Bank Tujuan..."
                                    :errorMessage="form.errors.company_bank_account_id"
                                    required
                                />

                                <TextInput 
                                    v-model="form.reference_number"
                                    label="Nomor Referensi Transaksi"
                                    placeholder="Contoh: Ref / No. Resi Bank"
                                    :errorMessage="form.errors.reference_number"
                                />

                                <div class="flex flex-col gap-1.5 w-full text-left">
                                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Unggah Bukti Transfer <span class="text-red-500">*</span>
                                    </label>
                                    <input 
                                        type="file" 
                                        @change="handleFileChange" 
                                        accept="image/*"
                                        required
                                        class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 border border-gray-300 dark:border-gray-700 rounded-md bg-white dark:bg-gray-900"
                                    />
                                    <small v-if="form.errors.proof_of_payment" class="text-xs text-red-500 font-medium">
                                        {{ form.errors.proof_of_payment }}
                                    </small>
                                </div>
                            </div>

                            <TextareaInput 
                                v-model="form.notes"
                                label="Catatan Pembayaran Batch"
                                placeholder="Catatan opsional mengenai pembayaran batch ini..."
                                :errorMessage="form.errors.notes"
                                rows="2"
                            />
                        </div>
                    </CardSection>
                </CardWrapper>

            </div>

            <!-- Right Column: Summary Card (1 Col) -->
            <div class="lg:col-span-1 space-y-6">
                
                <CardWrapper class="sticky top-6">
                    <CardHeader 
                        title="Ringkasan Pembayaran" 
                        description="Rincian jumlah faktur dan total nilai pembayaran"
                    >
                        <template #icon>
                            <DollarSign class="w-5 h-5 text-primary-600" />
                        </template>
                    </CardHeader>

                    <CardSection>
                        <div class="space-y-5">
                            <div class="space-y-3">
                                <div class="flex justify-between text-xs text-gray-600 dark:text-gray-400">
                                    <span>Faktur Dipilih</span>
                                    <span class="font-semibold text-gray-900 dark:text-white">{{ selectedInvoiceIds.length }} Faktur</span>
                                </div>

                                <div v-if="props.availableBalance > 0" class="flex justify-between text-xs text-emerald-600 dark:text-emerald-400">
                                    <span>Saldo Kredit Tersedia</span>
                                    <span class="font-semibold font-mono">{{ formatCurrency(props.availableBalance) }}</span>
                                </div>

                                <div class="pt-3 border-t border-gray-150 dark:border-gray-800 flex justify-between items-baseline">
                                    <span class="text-xs uppercase tracking-wider font-bold text-gray-700 dark:text-gray-300">Total Pembayaran</span>
                                    <span class="text-xl font-bold font-mono text-primary-600 dark:text-primary-400">
                                        {{ formatCurrency(selectedInvoicesTotal) }}
                                    </span>
                                </div>
                            </div>

                            <PrimaryButton 
                                type="submit" 
                                label="Kirim Pembayaran Batch" 
                                :icon="CreditCard"
                                :isLoading="form.processing"
                                :disabled="form.processing || selectedInvoiceIds.length === 0"
                                class="w-full justify-center py-2.5"
                            />
                        </div>
                    </CardSection>
                </CardWrapper>

            </div>

        </form>

    </AuthenticatedLayout>
</template>
