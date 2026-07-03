<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';

import { Calculator, Save, FileText, Info, Receipt } from 'lucide-vue-next';

const props = defineProps({
    invoice: Object,
    currencies: Array
});

const form = useForm({
    invoice_id: props.invoice.invoice_id,
    adjustment_date: new Date(),
    type: 'credit_note', // Default ke Credit Note (potong piutang)
    amount: 0,
    currency_code: props.invoice.currency_code || 'IDR',
    exchange_rate: props.invoice.exchange_rate || 1,
    reason: ''
});

const typeOptions = [
    { label: 'Credit Note (-) | Kurangi Piutang / Diskon Klien', value: 'credit_note' },
    { label: 'Debit Note (+) | Tambah Piutang / Tagihan Klien', value: 'debit_note' }
];

const currencyOptions = computed(() => props.currencies.map(c => ({ label: `${c.code} - ${c.name}`, value: c.code })));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const submit = () => {
    const parseDate = (dObj) => {
        if (!dObj) return null;
        const d = new Date(dObj);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    form.transform((data) => ({
        ...data,
        adjustment_date: parseDate(data.adjustment_date)
    })).post(route('admin.invoice-adjustments.store.manual'));
};
</script>

<template>
    <Head title="Nota Keuangan Faktur" />

    <AuthenticatedLayout>
        <PageHeader title="Penerbitan Nota Finansial (Adjustment)" subtitle="Sesuaikan nilai piutang penjualan tanpa mengubah fisik persediaan.">
            <BackButton :href="route('admin.invoice-adjustments.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-28">
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                
                <div class="xl:col-span-2 space-y-6">
                    <CardWrapper>
                        <CardSection title="Keterangan Nota" :icon="Calculator">
                            <div class="p-4 bg-blue-50 dark:bg-blue-900/10 border border-blue-200 dark:border-blue-800/50 rounded-xl mb-6 flex items-start gap-3">
                                <Info :size="20" class="text-blue-600 dark:text-blue-400 mt-0.5 shrink-0" />
                                <div class="text-sm text-blue-800 dark:text-blue-300">
                                    Modul ini <strong>hanya mengubah piutang akuntansi</strong> dan tidak akan menyentuh kuantitas persediaan di gudang. Cocok untuk mencatat potongan harga tambahan atau denda keterlambatan pembayaran.
                                </div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                                <div class="md:col-span-2">
                                    <SelectInput 
                                        label="Sifat Penyesuaian *" 
                                        v-model="form.type" 
                                        :options="typeOptions" 
                                        :filter="false"
                                        :errorMessage="form.errors.type" 
                                        required 
                                    />
                                    <p class="text-[10px] mt-1 italic font-medium" :class="form.type === 'credit_note' ? 'text-red-500' : 'text-blue-500'">
                                        {{ form.type === 'credit_note' ? 'Nilai total piutang / sisa tagihan klien akan BERKURANG.' : 'Nilai total piutang / sisa tagihan klien akan BERTAMBAH.' }}
                                    </p>
                                </div>

                                <DateInput 
                                    label="Tanggal Nota *" 
                                    v-model="form.adjustment_date" 
                                    :errorMessage="form.errors.adjustment_date" 
                                    required 
                                />

                                <div class="grid grid-cols-2 gap-4">
                                    <SelectInput 
                                        label="Mata Uang *" 
                                        v-model="form.currency_code" 
                                        :options="currencyOptions" 
                                        :errorMessage="form.errors.currency_code" 
                                        required 
                                    />
                                    <CurrencyInput 
                                        :label="`Nominal Koreksi (${form.currency_code}) *`" 
                                        v-model="form.amount" 
                                        :errorMessage="form.errors.amount" 
                                        required 
                                    />
                                </div>

                                <TextInput 
                                    type="number" 
                                    step="0.000001" 
                                    label="Kurs Mata Uang *" 
                                    v-model="form.exchange_rate" 
                                    :errorMessage="form.errors.exchange_rate" 
                                    required 
                                />

                                <div class="md:col-span-2">
                                    <TextInput 
                                        label="Alasan Koreksi *" 
                                        v-model="form.reason" 
                                        :errorMessage="form.errors.reason" 
                                        placeholder="Tuliskan alasan koreksi untuk dipertanggungjawabkan di audit..."
                                        required
                                    />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <div class="space-y-6">
                    <CardWrapper class="h-fit">
                        <CardSection title="Konteks Dokumen Faktur" :icon="FileText">
                            <div class="space-y-4 text-sm">
                                <div>
                                    <p class="text-xs text-gray-500 uppercase tracking-widest font-bold">Nomor Faktur</p>
                                    <p class="font-mono font-bold text-indigo-600 dark:text-indigo-400 mt-0.5 text-base">{{ invoice.invoice_number }}</p>
                                </div>
                                <div class="pt-3 border-t border-gray-100 dark:border-gray-800">
                                    <p class="text-xs text-gray-500 uppercase tracking-widest font-bold">Klien / Pelanggan</p>
                                    <p class="font-bold text-gray-900 dark:text-white mt-0.5">{{ invoice.client?.client_name }}</p>
                                </div>
                                
                                <div class="grid grid-cols-2 gap-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                                    <div>
                                        <p class="text-[10px] text-gray-500 uppercase tracking-widest font-bold mb-0.5">Tgl Order</p>
                                        <p class="text-xs font-medium">{{ new Date(invoice.order_date).toLocaleDateString('id-ID') }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] text-gray-500 uppercase tracking-widest font-bold mb-0.5">Tgl Jatuh Tempo</p>
                                        <p class="text-xs font-medium text-red-600">{{ new Date(invoice.due_date).toLocaleDateString('id-ID') }}</p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] text-gray-500 uppercase tracking-widest font-bold mb-0.5">Jumlah Koli</p>
                                        <p class="text-xs font-medium">{{ invoice.total_coly || 1 }} Koli</p>
                                    </div>
                                    <div>
                                        <p class="text-[10px] text-gray-500 uppercase tracking-widest font-bold mb-0.5">Sales Lapangan</p>
                                        <p class="text-xs font-medium">{{ invoice.salesperson ? `${invoice.salesperson.first_name} ${invoice.salesperson.last_name || ''}`.trim() : '-' }}</p>
                                    </div>
                                </div>
                                
                                <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-xl border border-gray-200 dark:border-gray-700 mt-4">
                                    <p class="text-xs text-gray-500 flex items-center gap-1.5 mb-1"><Receipt :size="14" /> Total Tagihan Asli</p>
                                    <p class="text-2xl font-black text-gray-900 dark:text-white">{{ formatCurrency(invoice.total_amount) }}</p>
                                </div>

                                <div class="bg-gradient-to-r from-gray-900 to-gray-800 p-4 rounded-xl text-white mt-4 shadow-md">
                                    <p class="text-xs text-gray-400 mb-1">Simulasi Total Tagihan Akhir (Estimasi)</p>
                                    <p class="text-2xl font-black" :class="form.type === 'credit_note' ? 'text-red-400' : 'text-blue-400'">
                                        {{ formatCurrency(form.type === 'credit_note' ? (invoice.total_amount - form.amount) : (parseFloat(invoice.total_amount) + parseFloat(form.amount))) }}
                                    </p>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

            </div>

            <!-- Spacer to prevent content from being hidden behind sticky footer -->
            <div class="h-10"></div>

            <div class="sticky bottom-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border border-gray-200 dark:border-gray-700 rounded-2xl shadow-[0_-8px_30px_rgba(0,0,0,0.12)] dark:shadow-[0_-8px_30px_rgba(0,0,0,0.4)] flex flex-col md:flex-row justify-between items-center gap-4 transition-all">
                <div class="flex items-center gap-3 w-full md:w-auto justify-center md:justify-start">
                    <div class="hidden sm:block">
                        <p class="text-sm font-bold text-gray-800 dark:text-gray-200">Terbitkan Nota Finansial</p>
                        <p class="text-xs text-gray-500">Nilai Tagihan Faktur akan otomatis disesuaikan dan langsung menjurnal ke Buku Besar.</p>
                    </div>
                </div>
                <div class="flex items-center gap-3 w-full md:w-auto">
                    <BackButton :href="route('admin.invoice-adjustments.index')" label="Batal" class="flex-1 md:flex-none justify-center" />
                    <PrimaryButton type="submit" :icon="Save" label="Simpan Penyesuaian" :isLoading="form.processing" class="flex-1 md:flex-none justify-center" />
                </div>
            </div>
        </form>

    </AuthenticatedLayout>
</template>