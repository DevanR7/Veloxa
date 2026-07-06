<script setup>
import { ref, watch, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import axios from 'axios';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';

import InputNumber from 'primevue/inputnumber';
import { Save, ArrowRightLeft, Package, Info, AlertTriangle, Calculator } from 'lucide-vue-next';

const props = defineProps({
    purchaseOrders: Array,
});

const queryPoId = new URLSearchParams(window.location.search).get('purchase_order_id');
const form = useForm({
    purchase_order_id: queryPoId ? parseInt(queryPoId) : null,
    return_date: new Date(),
    return_handling_type: 'deduct_invoice',
    notes: '',
    items: []
});

const poOptions = computed(() => props.purchaseOrders.map(p => ({
    label: `${p.po_number} - ${p.supplier?.supplier_name || ''}`,
    value: p.po_id
})));

const handlingOptions = [
    { label: 'Potong Sisa Tagihan PO (Deduct Invoice)', value: 'deduct_invoice' },
    { label: 'Titip Sebagai Deposit Supplier (Store as Deposit)', value: 'store_as_deposit' },
];

const selectedPoData = ref(null);
const isLoadingItems = ref(false);
const availableItems = ref([]);

// Fetch items otomatis ketika PO dipilih
watch(() => form.purchase_order_id, async (newId) => {
    if (!newId) {
        availableItems.value = [];
        form.items = [];
        selectedPoData.value = null;
        return;
    }

    isLoadingItems.value = true;
    try {
        const response = await axios.get(route('admin.api.purchase-orders.items', newId));
        
        // Dapatkan data PO dari props untuk mengecek status lunas
        selectedPoData.value = props.purchaseOrders.find(p => p.po_id === newId) || {};
        
        // Simpan data diskon / pajak dari response API tambahan
        if (response.data.po) {
            selectedPoData.value = { ...selectedPoData.value, ...response.data.po };
        }
        
        const items = response.data.items.filter(item => (item.quantity - (item.quantity_returned || 0)) > 0);
        availableItems.value = items;
        
        form.items = items.map(i => ({
            item_id: i.item_id,
            product_name: i.product?.product_name,
            max_qty: i.quantity - (i.quantity_returned || 0),
            base_price: i.price_per_unit,
            quantity: 0
        }));

        if (selectedPoData.value?.status === 'paid') {
            form.return_handling_type = 'store_as_deposit'; // Paksa ke deposit jika PO sudah lunas
        }
    } catch (error) {
        console.error("Gagal memuat item PO:", error);
    } finally {
        isLoadingItems.value = false;
    }
}, { immediate: true });

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

// Kalkulator Proyeksi Nilai Retur
const projectedReturnTotal = computed(() => {
    if (!selectedPoData.value) return 0;
    const globalDisc = parseFloat(selectedPoData.value.disc_fee_percent) || 0;
    
    return form.items.reduce((sum, item) => {
        const qty = parseFloat(item.quantity) || 0;
        let netPrice = item.base_price;
        if (globalDisc > 0) {
            netPrice = netPrice * (1 - (globalDisc / 100));
        }
        return sum + (qty * netPrice);
    }, 0);
});

const submit = () => {
    form.clearErrors();

    if (!form.notes || !form.notes.trim()) {
        form.setError('notes', 'Alasan / catatan retur wajib diisi.');
        return;
    }

    const parseDate = (dObj) => {
        if (!dObj) return null;
        const d = new Date(dObj);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    // Filter hanya item yang diisi quantity nya > 0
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
    })).post(route('admin.purchase-returns.store'));
};
</script>

<template>
    <Head title="Buat Retur Pembelian" />

    <AuthenticatedLayout>
        <PageHeader title="Surat Jalan Retur" subtitle="Kembalikan fisik barang cacat/rusak ke vendor.">
            <BackButton :href="route('admin.purchase-returns.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-8 space-y-6">
                <CardWrapper class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-6">
                        <SelectInput v-model="form.purchase_order_id" :options="poOptions" label="Pilih Purchase Order Asal *" required filter class="md:col-span-2" />
                        
                        <DateInput v-model="form.return_date" label="Tanggal Barang Dikembalikan *" required :errorMessage="form.errors.return_date" />
                        
                        <div>
                            <SelectInput 
                                v-model="form.return_handling_type" 
                                :options="handlingOptions" 
                                label="Penanganan Dana Retur *" 
                                required 
                                :disabled="selectedPoData?.status === 'paid'"
                            />
                            <div class="mt-2 p-3 bg-slate-50 dark:bg-gray-800/50 rounded-lg border border-gray-100 dark:border-gray-800 text-[10px] text-gray-500 dark:text-gray-400 space-y-1">
                                <div class="flex items-center gap-1.5 font-bold text-gray-700 dark:text-gray-300">
                                    <Info :size="12" /> Info Penanganan Dana:
                                </div>
                                <p><strong>Potong Tagihan:</strong> Mengurangi saldo hutang PO aktif.</p>
                                <p><strong>Titip Deposit:</strong> Jika PO LUNAS, dana diendapkan sebagai deposit kredit di supplier.</p>
                            </div>
                        </div>
                    </div>
                    
                    <div v-if="selectedPoData?.status === 'paid'" class="flex gap-2 text-[10px] text-amber-700 bg-amber-50 p-2.5 rounded-lg border border-amber-200 leading-tight mb-4">
                        <Info :size="14" class="shrink-0" /> Karena PO referensi ini telah LUNAS, saldo retur otomatis akan dikonversi menjadi Deposit Supplier.
                    </div>

                    <TextareaInput v-model="form.notes" label="Alasan / Catatan Retur *" required placeholder="Cth: Barang cacat dari pabrik..." :rows="2" :errorMessage="form.errors.notes" />
                </CardWrapper>

                <CardWrapper>
                    <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex justify-between items-center">
                        <h3 class="font-bold text-gray-700 dark:text-gray-300 flex items-center gap-2"><Package :size="18"/> Identifikasi Barang Diretur</h3>
                        <div v-if="isLoadingItems" class="text-xs text-blue-500 animate-pulse">Memuat data PO...</div>
                    </div>
                    
                    <div v-if="!form.purchase_order_id" class="p-12 text-center text-gray-400 italic">
                        <ArrowRightLeft :size="32" class="mx-auto mb-2 opacity-30" /> Silakan pilih Purchase Order di atas terlebih dahulu.
                    </div>

                    <div v-else class="p-4 overflow-x-auto">
                        <table class="w-full text-left text-sm whitespace-nowrap">
                            <thead class="text-[10px] text-gray-500 uppercase border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="py-2 px-3">Nama Produk</th>
                                    <th class="py-2 px-3 text-right">Harga Beli (Base)</th>
                                    <th class="py-2 px-3 text-center">Batas Maks. Retur</th>
                                    <th class="py-2 px-3 text-center w-32">Kuantitas Diretur</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, index) in form.items" :key="index" class="hover:bg-gray-50/50">
                                    <td class="py-3 px-3 font-bold">{{ item.product_name }}</td>
                                    <td class="py-3 px-3 text-right font-mono text-xs">{{ formatCurrency(item.base_price) }}</td>
                                    <td class="py-3 px-3 text-center font-bold text-gray-500">{{ item.max_qty }}</td>
                                    <td class="py-3 px-3">
                                        <InputNumber v-model="item.quantity" :min="0" :max="item.max_qty" fluid :pt="{ pcInputText: { root: { class: '!text-center !font-bold !text-blue-600' } } }" />
                                    </td>
                                </tr>
                                <tr v-if="form.items.length === 0 && !isLoadingItems">
                                    <td colspan="4" class="py-6 text-center text-blue-500 text-xs font-bold">Semua barang di PO ini sudah diretur habis.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardWrapper>
            </div>

            <div class="lg:col-span-4 sticky top-6">
                <CardWrapper class="bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 border-blue-200 dark:border-blue-900/50">
                    <div class="p-6">
                        <div class="flex items-center gap-2 mb-4 text-blue-800 dark:text-blue-400 font-bold border-b border-blue-200 dark:border-blue-800/50 pb-2">
                            <Calculator :size="18" /> Estimasi Nilai Retur
                        </div>
                        
                        <div class="space-y-4 text-sm mb-6">
                            <div v-if="selectedPoData" class="flex flex-col gap-1 p-3 bg-white/60 dark:bg-gray-900/50 rounded border border-blue-100 dark:border-blue-800/50 text-xs">
                                <div class="flex justify-between"><span>Diskon Global PO:</span> <span class="font-bold">{{ parseFloat(selectedPoData.disc_fee_percent) || 0 }}%</span></div>
                                <div class="flex justify-between"><span>PPN PO:</span> <span class="font-bold">{{ selectedPoData.tax_rate > 0 ? 'Dikenakan' : 'Tidak (Komersial)' }}</span></div>
                            </div>
                            
                            <div class="flex justify-between text-lg font-black text-gray-900 dark:text-white pt-2">
                                <span>Total Proyeksi</span>
                                <span class="text-blue-600 font-mono">{{ formatCurrency(projectedReturnTotal) }}</span>
                            </div>
                        </div>

                        <div class="flex flex-col gap-2 text-[10px] text-blue-700 bg-blue-100/50 p-3 rounded-lg border border-blue-200 leading-relaxed dark:bg-blue-950/30 dark:border-blue-900">
                            <span class="font-bold flex items-center gap-1"><AlertTriangle :size="12" /> Catatan Sistem:</span>
                            1. Nilai ini adalah proyeksi estimasi kotor.<br>
                            2. Jika PO dikenakan PPN, sistem akuntansi akan otomatis memecah jurnal Persediaan, PPN Masukan, dan Hutang Netto.<br>
                            3. Stok barang akan otomatis dikurangkan dari Gudang/Cabang penerima PO.
                        </div>

                        <div class="mt-6 pt-4 border-t border-blue-200/50 flex justify-end">
                            <PrimaryButton type="submit" :icon="Save" label="Proses Retur" :isLoading="form.processing" :disabled="projectedReturnTotal <= 0" class="w-full justify-center py-3 text-sm !bg-blue-600 hover:!bg-blue-700 !border-blue-600 shadow-md" />
                        </div>
                    </div>
                </CardWrapper>
            </div>
        </form>
    </AuthenticatedLayout>
</template>

