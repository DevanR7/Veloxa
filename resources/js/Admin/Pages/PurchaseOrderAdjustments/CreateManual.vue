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
    purchaseOrder: Object,
    currencies: Array
});

const form = useForm({
    purchase_order_id: props.purchaseOrder.po_id,
    adjustment_date: new Date(),
    type: 'credit_note', // Default ke Potong Hutang (sering terjadi)
    amount: 0,
    currency_code: props.purchaseOrder.currency_code || 'IDR',
    exchange_rate: props.purchaseOrder.exchange_rate || 1,
    reason: ''
});

const typeOptions = [
    { label: 'Credit Note (-) | Kurangi Tagihan / Diskon', value: 'credit_note' },
    { label: 'Debit Note (+) | Tambah Tagihan / Biaya', value: 'debit_note' }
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
    })).post(route('admin.purchase-order-adjustments.store.manual'));
};
</script>

<template>
    <Head title="Nota Keuangan PO" />

    <AuthenticatedLayout>
        <PageHeader title="Penerbitan Nota Finansial (Adjustment)" subtitle="Sesuaikan nilai tagihan pembelian tanpa mengubah fisik persediaan.">
            <BackButton :href="route('admin.purchase-order-adjustments.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-28">
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                
                <div class="xl:col-span-2 space-y-6">
                    <CardWrapper>
                        <CardSection title="Keterangan Nota" :icon="Calculator">
                            <div class="p-4 bg-blue-50 dark:bg-blue-900/10 border border-blue-200 dark:border-blue-800/50 rounded-lg mb-6 flex items-start gap-3">
                                <Info :size="20" class="text-blue-600 dark:text-blue-400 mt-0.5 shrink-0" />
                                <div class="text-sm text-blue-800 dark:text-blue-300">
                                    Modul ini <strong>hanya mengubah hutang akuntansi</strong> dan tidak akan menyentuh kuantitas atau HPP barang di gudang. Cocok untuk mencatat diskon promosi susulan atau biaya bongkar muat tambahan.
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
                                        {{ form.type === 'credit_note' ? 'Nilai total tagihan PO Anda akan BERKURANG.' : 'Nilai total tagihan PO Anda akan BERTAMBAH.' }}
                                    </p>
                                </div>

                                <DateInput 
                                    label="Tanggal Kesepakatan *" 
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
                                        :label="`Nominal Mutasi (${form.currency_code}) *`" 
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
                                        label="Alasan Kesepakatan *" 
                                        v-model="form.reason" 
                                        :errorMessage="form.errors.reason" 
                                        placeholder="Tuliskan keterangan detail untuk dipertanggungjawabkan di audit..."
                                        required
                                    />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <div class="space-y-6">
                    <CardWrapper class="h-fit">
                        <CardSection title="Konteks Dokumen PO" :icon="FileText">
                            <div class="space-y-4 text-sm">
                                <div>
                                    <p class="text-xs text-gray-500 uppercase tracking-widest font-bold">Nomor Dokumen</p>
                                    <p class="font-mono font-bold text-indigo-600 dark:text-indigo-400 mt-0.5 text-base">{{ purchaseOrder.po_number }}</p>
                                </div>
                                <div class="pt-3 border-t border-gray-100 dark:border-gray-800">
                                    <p class="text-xs text-gray-500 uppercase tracking-widest font-bold">Supplier Vendor</p>
                                    <p class="font-bold text-gray-900 dark:text-white mt-0.5">{{ purchaseOrder.supplier?.supplier_name }}</p>
                                </div>
                                
                                <div class="bg-gray-50 dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 mt-4">
                                    <p class="text-xs text-gray-500 flex items-center gap-1.5 mb-1"><Receipt :size="14" /> Total Tagihan Asli</p>
                                    <p class="text-2xl font-black text-gray-900 dark:text-white">{{ formatCurrency(purchaseOrder.total_amount) }}</p>
                                </div>

                                <div class="bg-gradient-to-r from-gray-900 to-gray-800 p-4 rounded-lg text-white mt-4 shadow-md">
                                    <p class="text-xs text-gray-400 mb-1">Simulasi Total Akhir (Estimasi)</p>
                                    <p class="text-2xl font-black" :class="form.type === 'credit_note' ? 'text-red-400' : 'text-blue-400'">
                                        {{ formatCurrency(form.type === 'credit_note' ? (purchaseOrder.total_amount - form.amount) : (purchaseOrder.total_amount + form.amount)) }}
                                    </p>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

            </div>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 bg-white/80 dark:bg-gray-900/80 backdrop-blur-md border-t border-gray-200 dark:border-gray-700 p-4 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] transition-all duration-300">
                <div class="max-w-7xl mx-auto flex items-center justify-between">
                    <div class="hidden sm:block">
                        <p class="text-sm font-bold text-gray-800 dark:text-gray-200">Terbitkan Nota Finansial</p>
                        <p class="text-xs text-gray-500">Nilai Tagihan PO akan otomatis berubah dan langsung menjurnal ke Buku Besar.</p>
                    </div>
                    <div class="flex items-center gap-3 w-full sm:w-auto">
                        <BackButton :href="route('admin.purchase-order-adjustments.index')" label="Batal" class="flex-1 sm:flex-none justify-center" />
                        <PrimaryButton type="submit" :icon="Save" label="Simpan Penyesuaian" :isLoading="form.processing" class="flex-1 sm:flex-none justify-center" />
                    </div>
                </div>
            </div>
        </form>

    </AuthenticatedLayout>
</template>

