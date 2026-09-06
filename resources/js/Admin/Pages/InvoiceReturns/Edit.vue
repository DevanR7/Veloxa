<script setup>
import { ref, watch, computed, onMounted } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import axios from 'axios';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

import InputNumber from 'primevue/inputnumber';
import { Save, Package, Info, AlertTriangle, Calculator, FileText } from 'lucide-vue-next';

const props = defineProps({
    invoices: Array,
    invoiceReturn: Object,
});

const form = useForm({
    invoice_id: props.invoiceReturn.invoice_id,
    return_date: new Date(props.invoiceReturn.return_date),
    return_handling_type: props.invoiceReturn.return_handling_type,
    notes: props.invoiceReturn.notes || '',
    items: []
});

const invoiceOptions = computed(() => props.invoices.map(i => ({
    label: `${i.invoice_number} - ${i.client?.client_name || ''}`,
    value: i.invoice_id
})));

const handlingOptions = [
    { label: 'Potong Sisa Tagihan Faktur Ini (Deduct Invoice)', value: 'deduct_invoice' },
    { label: 'Simpan Sebagai Saldo Deposit Klien (Store as Credit)', value: 'store_as_credit' },
];

const selectedInvoiceData = ref(props.invoiceReturn.invoice);
const isLoadingItems = ref(false);
const availableItems = ref([]);

watch(() => form.invoice_id, async (newId) => {
    if (!newId) {
        availableItems.value = [];
        form.items = [];
        selectedInvoiceData.value = null;
        return;
    }

    isLoadingItems.value = true;
    try {
        const response = await axios.get(route('admin.api.invoices.items', newId));
        selectedInvoiceData.value = response.data.invoice;
        
        // Restore items with their existing returned quantities from the draft
        const draftItems = props.invoiceReturn.items || [];
        
        const items = response.data.items.map(i => {
            const draftItem = draftItems.find(d => d.product_id === i.product_id);
            const returnedQtyInDraft = draftItem ? parseFloat(draftItem.quantity) : 0;
            // Max qty is original qty minus qty returned in OTHER processed returns
            const max_qty = i.quantity - (i.quantity_returned || 0);
            
            return {
                item_id: i.item_id,
                product_id: i.product_id,
                product_name: i.product?.product_name,
                max_qty: max_qty,
                base_price: i.price_per_unit,
                original_qty: i.quantity,
                original_subtotal: parseFloat(i.subtotal),
                quantity: returnedQtyInDraft
            };
        }).filter(item => item.max_qty > 0 || item.quantity > 0);

        availableItems.value = items;
        form.items = items;

        if (selectedInvoiceData.value?.status === 'paid') {
            form.return_handling_type = 'store_as_credit'; 
        }
    } catch (error) {
        console.error("Gagal memuat item faktur:", error);
    } finally {
        isLoadingItems.value = false;
    }
}, { immediate: true });

const formatCurrencyCode = (val, currency = 'IDR') => new Intl.NumberFormat('id-ID', { style: 'currency', currency, minimumFractionDigits: 0 }).format(val || 0);
const formatCurrency = (val) => formatCurrencyCode(val, selectedInvoiceData.value?.currency_code || 'IDR');

const calculateItemReturn = (item) => {
    if (!selectedInvoiceData.value) return 0;
    const qtyReturned = parseFloat(item.quantity) || 0;
    if (qtyReturned <= 0) return 0;

    const invoiceSubtotal = parseFloat(selectedInvoiceData.value.subtotal) || 0;
    const invoiceTaxable = parseFloat(selectedInvoiceData.value.taxable_amount) || 0;
    const invoicePpn = parseFloat(selectedInvoiceData.value.ppn) || 0;

    const itemSubtotalForReturnedQty = (item.original_subtotal / item.original_qty) * qtyReturned;
    const proportionalRatio = invoiceSubtotal > 0 ? (itemSubtotalForReturnedQty / invoiceSubtotal) : 0;
            
    const proportionalTaxable = invoiceTaxable * proportionalRatio;
    const proportionalPpn = invoicePpn * proportionalRatio;
            
    return proportionalTaxable + proportionalPpn;
};

const projectedTaxableReturn = computed(() => {
    if (!selectedInvoiceData.value) return 0;
    const invoiceSubtotal = parseFloat(selectedInvoiceData.value.subtotal) || 0;
    const invoiceTaxable = parseFloat(selectedInvoiceData.value.taxable_amount) || 0;

    return form.items.reduce((sum, item) => {
        const qtyReturned = parseFloat(item.quantity) || 0;
        if (qtyReturned > 0) {
            const itemSubtotalForReturnedQty = (item.original_subtotal / item.original_qty) * qtyReturned;
            const proportionalRatio = invoiceSubtotal > 0 ? (itemSubtotalForReturnedQty / invoiceSubtotal) : 0;
            return sum + (invoiceTaxable * proportionalRatio);
        }
        return sum;
    }, 0);
});

const projectedPpnReturn = computed(() => {
    if (!selectedInvoiceData.value) return 0;
    const invoiceSubtotal = parseFloat(selectedInvoiceData.value.subtotal) || 0;
    const invoicePpn = parseFloat(selectedInvoiceData.value.ppn) || 0;

    return form.items.reduce((sum, item) => {
        const qtyReturned = parseFloat(item.quantity) || 0;
        if (qtyReturned > 0) {
            const itemSubtotalForReturnedQty = (item.original_subtotal / item.original_qty) * qtyReturned;
            const proportionalRatio = invoiceSubtotal > 0 ? (itemSubtotalForReturnedQty / invoiceSubtotal) : 0;
            return sum + (invoicePpn * proportionalRatio);
        }
        return sum;
    }, 0);
});

const projectedReturnTotal = computed(() => {
    return projectedTaxableReturn.value + projectedPpnReturn.value;
});

const submit = () => {
    form.clearErrors();

    if (!form.notes || !form.notes.trim()) {
        form.setError('notes', 'Alasan / kondisi retur wajib diisi.');
        return;
    }

    const parseDate = (dObj) => {
        if (!dObj) return null;
        const d = new Date(dObj);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    const payloadItems = form.items.filter(i => i.quantity > 0).map(i => ({
        item_id: i.item_id,
        quantity: i.quantity
    }));

    if (payloadItems.length === 0) {
        return alert("Harap isi setidaknya satu kuantitas barang yang diretur!");
    }

    form.transform((data) => ({
        ...data,
        return_date: parseDate(data.return_date),
        items: payloadItems
    })).put(route('admin.invoice-returns.update', props.invoiceReturn.return_id));
};
</script>
<template>
    <Head title="Ubah Draft Retur" />

    <AuthenticatedLayout>
        <PageHeader title="Ubah Draft Retur" subtitle="Edit rincian barang dan catatan untuk retur yang masih berupa Draft.">
            <BackButton :href="route('admin.invoice-returns.show', invoiceReturn.return_id)" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-20">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                
                <!-- Main Input Cards (lg:col-span-8) -->
                <div class="lg:col-span-8 space-y-6">
                    <CardWrapper>
                        <CardSection title="Informasi Dokumen & Penanganan" :icon="FileText">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <!-- Invoice ID is disabled because changing invoice on existing return is not recommended -->
                                <SelectInput v-model="form.invoice_id" :options="invoiceOptions" label="Pilih Faktur Referensi *" required disabled class="md:col-span-2" />
                                
                                <DateInput v-model="form.return_date" label="Tanggal Dokumen Retur *" required :errorMessage="form.errors.return_date" />
                                
                                <div>
                                    <SelectInput 
                                        v-model="form.return_handling_type" 
                                        :options="handlingOptions" 
                                        label="Perlakuan Saldo (Handling) *" 
                                        required 
                                        :disabled="selectedInvoiceData?.status === 'paid'"
                                    />
                                    <div class="mt-2 p-2.5 bg-slate-50 dark:bg-slate-800/50 rounded-lg border border-slate-200 dark:border-slate-800 text-[11px] text-slate-500 dark:text-slate-400 space-y-1">
                                        <div class="flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-300">
                                            <Info :size="13" /> Info Penanganan Dana:
                                        </div>
                                        <p><strong>Potong Tagihan:</strong> Mengurangi saldo piutang faktur aktif.</p>
                                        <p><strong>Titip Deposit:</strong> Jika faktur LUNAS, dana diendapkan sebagai deposit kredit klien.</p>
                                    </div>
                                </div>
                                
                                <div class="md:col-span-2">
                                    <div v-if="selectedInvoiceData?.status === 'paid'" class="flex gap-2 text-xs text-amber-700 bg-amber-50 dark:bg-amber-950/30 p-3 rounded-lg border border-amber-200 dark:border-amber-900 leading-tight mb-3">
                                        <Info :size="16" class="shrink-0 mt-0.5" /> Karena faktur referensi ini telah LUNAS, saldo retur otomatis akan dikonversi menjadi Deposit Klien.
                                    </div>

                                    <TextareaInput v-model="form.notes" label="Alasan / Kondisi Retur *" required placeholder="Cth: Barang cacat pabrik atau pecah saat pengiriman..." :rows="2" :errorMessage="form.errors.notes" />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Identifikasi Barang Diretur" :icon="Package">
                            <template #action>
                                <span v-if="isLoadingItems" class="text-xs text-sky-500 animate-pulse font-medium">Memuat rincian faktur...</span>
                            </template>
                            
                            <div v-if="!form.invoice_id" class="p-12 text-center text-slate-400 italic flex flex-col items-center justify-center">
                                <FileText :size="48" class="mb-3 opacity-20" />
                                <span>Silakan pilih faktur referensi di atas terlebih dahulu untuk memuat daftar barang.</span>
                            </div>

                            <div v-else class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-lg">
                                <table class="w-full text-left text-xs whitespace-nowrap">
                                    <thead class="text-[10px] text-slate-500 dark:text-slate-400 uppercase border-b border-slate-200 dark:border-slate-800 bg-slate-50 dark:bg-slate-800/50">
                                        <tr>
                                            <th class="py-3 px-4">Nama Produk</th>
                                            <th class="py-3 px-3 text-right">Harga Satuan</th>
                                            <th class="py-3 px-3 text-center">Tersedia</th>
                                            <th class="py-3 px-3 text-center w-36">Kuantitas Diretur</th>
                                            <th class="py-3 px-4 text-right">Estimasi Nominal Retur</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <tr v-for="(item, index) in form.items" :key="index" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/20 transition-colors">
                                            <td class="py-3 px-4 font-bold text-slate-800 dark:text-slate-200">{{ item.product_name }}</td>
                                            <td class="py-3 px-3 text-right font-mono text-slate-500 dark:text-slate-400">{{ formatCurrency(item.base_price) }}</td>
                                            <td class="py-3 px-3 text-center font-bold text-slate-400 dark:text-slate-500 bg-slate-50/50 dark:bg-slate-800/10">{{ item.max_qty }}</td>
                                            <td class="py-3 px-3">
                                                <InputNumber v-model="item.quantity" :min="0" :max="item.max_qty" fluid :pt="{ pcInputText: { root: { class: '!text-center !font-bold !text-rose-600 focus:!ring-rose-500 !text-xs !py-1.5' } } }" />
                                            </td>
                                            <td class="py-3 px-4 text-right font-black text-slate-800 dark:text-slate-200 font-mono">
                                                {{ calculateItemReturn(item) > 0 ? formatCurrency(calculateItemReturn(item)) : '-' }}
                                            </td>
                                        </tr>
                                        <tr v-if="form.items.length === 0 && !isLoadingItems">
                                            <td colspan="5" class="py-8 text-center text-rose-500 text-xs font-bold bg-rose-50/30 dark:bg-rose-900/10">Semua barang di faktur ini sudah diretur (Terkuras habis).</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <!-- Right Column: Calculation Summary (lg:col-span-4) -->
                <div class="lg:col-span-4 sticky top-6">
                    <CardWrapper class="bg-gradient-to-br from-slate-50 to-rose-50/40 dark:from-slate-900 dark:to-rose-950/20 border-rose-200 dark:border-rose-900/40">
                        <CardSection title="Rincian Akuntansi Retur" :icon="Calculator">
                            <div class="space-y-4 text-xs">
                                <!-- Referensi Faktur Asli -->
                                <div v-if="selectedInvoiceData" class="flex flex-col gap-1.5 p-3 bg-white/90 dark:bg-slate-900/90 rounded-lg border border-slate-200 dark:border-slate-800 text-[11px] shadow-xs">
                                    <div class="font-bold text-[10px] uppercase tracking-widest text-slate-400 border-b border-slate-100 dark:border-slate-800 pb-1 mb-1">Referensi Kalkulasi Faktur Asli</div>
                                    <div class="flex justify-between text-slate-500"><span>Subtotal Gross:</span> <span>{{ formatCurrency(selectedInvoiceData.subtotal) }}</span></div>
                                    <div class="flex justify-between text-slate-500"><span>Diskon Global & Pembulatan:</span> <span>{{ formatCurrency((parseFloat(selectedInvoiceData.discount_amount) || 0) + (parseFloat(selectedInvoiceData.rounding_discount_amount) || 0)) }}</span></div>
                                    <div class="flex justify-between font-bold text-slate-700 dark:text-slate-300 mt-1 pt-1 border-t border-slate-100 dark:border-slate-800"><span>Dasar Pengenaan Pajak (DPP):</span> <span>{{ formatCurrency(selectedInvoiceData.taxable_amount) }}</span></div>
                                    <div class="flex justify-between text-sky-600 dark:text-sky-400 font-bold"><span>PPN Keluaran:</span> <span>{{ selectedInvoiceData.ppn > 0 ? formatCurrency(selectedInvoiceData.ppn) : 'Tidak Dikenakan' }}</span></div>
                                    <div class="flex justify-between font-black text-slate-900 dark:text-white mt-1 pt-1 border-t border-slate-200 dark:border-slate-700"><span>Grand Total Faktur:</span> <span>{{ formatCurrency(selectedInvoiceData.total_amount) }}</span></div>
                                </div>
                                
                                <!-- Proyeksi Retur Proporsional -->
                                <div class="flex flex-col gap-2.5 bg-white/60 dark:bg-slate-900/60 p-3.5 rounded-lg border border-rose-200/60 dark:border-rose-900/40">
                                    <div class="font-bold text-[10px] uppercase tracking-widest text-rose-600 dark:text-rose-400 border-b border-rose-100 dark:border-rose-900/50 pb-1 mb-1">Proyeksi Jurnal Pembalik</div>
                                    <div class="flex justify-between text-xs">
                                        <span class="text-slate-600 dark:text-slate-400">Pengembalian DPP (Netto):</span>
                                        <span class="font-bold text-slate-800 dark:text-slate-200">{{ formatCurrency(projectedTaxableReturn) }}</span>
                                    </div>
                                    <div class="flex justify-between text-xs">
                                        <span class="text-slate-600 dark:text-slate-400">Pengembalian PPN (Pajak):</span>
                                        <span class="font-bold text-sky-600 dark:text-sky-400">{{ formatCurrency(projectedPpnReturn) }}</span>
                                    </div>
                                    <div class="flex justify-between items-end pt-3 mt-1 border-t-2 border-rose-200 dark:border-rose-900">
                                        <span class="text-xs font-black text-slate-900 dark:text-white uppercase tracking-widest leading-tight">Total Nilai<br>Retur</span>
                                        <span class="text-xl text-rose-600 dark:text-rose-400 font-mono font-black tracking-tight">{{ formatCurrency(projectedReturnTotal) }}</span>
                                    </div>
                                </div>

                                <div class="flex flex-col gap-1.5 text-[11px] text-rose-700 dark:text-rose-300 bg-rose-100/50 dark:bg-rose-950/30 p-3 rounded-lg border border-rose-200 dark:border-rose-900 leading-relaxed">
                                    <span class="font-bold flex items-center gap-1"><AlertTriangle :size="13" /> Catatan Otomasi Sistem:</span>
                                    <ol class="list-decimal list-inside space-y-0.5">
                                        <li>Retur dihitung <strong>secara proporsional</strong> terhadap total tagihan.</li>
                                        <li>Pembaruan hanya disimpan pada <strong>DRAFT</strong>.</li>
                                        <li>Jurnal & Stok <strong>BELUM</strong> dieksekusi sebelum disetujui & diposting.</li>
                                    </ol>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>
            </div>

            <!-- Sticky Floating Action Bar at Bottom -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan Draft"
                cancelLabel="Batal"
                :cancelHref="route('admin.invoice-returns.show', invoiceReturn.return_id)"
            />
        </form>
    </AuthenticatedLayout>
</template>
