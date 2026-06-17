<script setup>
import { ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import axios from 'axios';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';

import { RotateCcw, Save, ShoppingCart, Box, Loader2, AlertTriangle, AlertCircle } from 'lucide-vue-next';

const props = defineProps({
    purchaseOrders: Array,
    preselectedPoId: [String, Number]
});

const form = useForm({
    purchase_order_id: props.preselectedPoId ? parseInt(props.preselectedPoId) : null,
    return_date: new Date(),
    return_handling_type: 'deduct_invoice',
    notes: '',
    items: [] // Akan diisi: { item_id, quantity }
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

// State untuk load data items PO via AJAX
const poItems = ref([]);
const isLoadingItems = ref(false);
const fetchError = ref('');

const fetchPoItems = async (poId) => {
    if (!poId) {
        poItems.value = [];
        form.items = [];
        return;
    }

    isLoadingItems.value = true;
    fetchError.value = '';
    poItems.value = [];
    form.items = [];

    try {
        // FIX 1: Tambahkan 'admin.' di depan nama rute Ziggy agar sesuai dengan prefix grup route
        const response = await axios.get(route('admin.api.purchase-orders.items', poId));
        
        // FIX 2: Gunakan fallback || 0 agar jika data null/undefined tidak menyebabkan hasil perhitungan NaN
        poItems.value = response.data.items.filter(item => {
            const qtyReturned = item.quantity_returned || 0;
            return (item.quantity - qtyReturned) > 0.01;
        });
        
        // Inisialisasi form items dengan qty 0
        form.items = poItems.value.map(i => ({
            item_id: i.item_id,
            quantity: 0
        }));

        if (poItems.value.length === 0) {
            fetchError.value = "Semua item pada PO ini sudah diretur secara penuh.";
        }
    } catch (error) {
        console.error("Gagal load item PO:", error);
        // Tangkap pesan error dari server jika tersedia untuk diagnosis yang lebih baik
        const serverMsg = error.response?.data?.message || error.message || "Gagal memuat rincian barang. Pastikan koneksi internet stabil.";
        fetchError.value = serverMsg;
    } finally {
        isLoadingItems.value = false;
    }
};

// Trigger fetch jika preselectedPoId ada sejak awal
if (form.purchase_order_id) {
    fetchPoItems(form.purchase_order_id);
}

// Watcher untuk perubahan pilihan PO
watch(() => form.purchase_order_id, (newVal) => {
    fetchPoItems(newVal);
});

const handlingOptions = [
    { label: 'Potong Sisa Tagihan (Deduct Invoice)', value: 'deduct_invoice' },
    { label: 'Titip sebagai Deposit Supplier', value: 'store_as_deposit' },
];

const submit = () => {
    // Filter agar hanya item dengan quantity > 0 yang dikirim ke backend
    const filteredItems = form.items.filter(i => parseFloat(i.quantity) > 0);
    
    if (filteredItems.length === 0) {
        alert("Peringatan: Silakan isi kuantitas barang yang ingin diretur (minimal 1 item).");
        return;
    }

    const parseDate = (dObj) => {
        if (!dObj) return null;
        const d = new Date(dObj);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    form.transform((data) => ({
        ...data,
        return_date: parseDate(data.return_date),
        items: filteredItems
    })).post(route('admin.purchase-returns.store'));
};
</script>

<template>
    <Head title="Buat Retur Pembelian" />

    <AuthenticatedLayout>
        <PageHeader title="Surat Jalan Retur" subtitle="Kembalikan fisik barang cacat/rusak ke vendor.">
            <BackButton :href="route('admin.purchase-returns.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-28">
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                
                <!-- KOLOM KIRI: MAIN CONFIG -->
                <div class="space-y-6">
                    <CardWrapper>
                        <CardSection title="Informasi Retur" :icon="RotateCcw">
                            <div class="space-y-5">
                                <SelectInput 
                                    label="Pilih Purchase Order Asal *" 
                                    v-model="form.purchase_order_id" 
                                    :options="purchaseOrders" 
                                    optionLabel="po_number" 
                                    optionValue="po_id" 
                                    :errorMessage="form.errors.purchase_order_id" 
                                    required 
                                    placeholder="Ketik/Cari Nomor PO..."
                                    :disabled="isLoadingItems"
                                >
                                    <template #option="slotProps">
                                        {{ slotProps.option.po_number }} - {{ slotProps.option.supplier?.supplier_name }}
                                    </template>
                                </SelectInput>

                                <DateInput 
                                    label="Tanggal Barang Dikembalikan *" 
                                    v-model="form.return_date" 
                                    :errorMessage="form.errors.return_date" 
                                    required 
                                />

                                <div>
                                    <SelectInput 
                                        label="Penanganan Dana Retur *" 
                                        v-model="form.return_handling_type" 
                                        :options="handlingOptions" 
                                        :filter="false"
                                        :errorMessage="form.errors.return_handling_type" 
                                        required 
                                    />
                                    <p class="text-[10px] text-gray-500 mt-1 leading-relaxed">
                                        <strong>Potong Tagihan:</strong> Jika PO masih punya sisa hutang.<br>
                                        <strong>Titip Deposit:</strong> Jika PO sudah Lunas, uang retur diendapkan di dompet sistem untuk dipakai belanja lain waktu.
                                    </p>
                                </div>

                                <TextInput 
                                    label="Alasan / Catatan Retur *" 
                                    v-model="form.notes" 
                                    :errorMessage="form.errors.notes" 
                                    placeholder="Contoh: Barang cacat dari pabrik..."
                                />
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <!-- KOLOM KANAN: RINCIAN ITEM -->
                <div class="xl:col-span-2">
                    <CardWrapper class="h-full">
                        <CardSection title="Rincian Barang yang Diretur" :icon="Box">
                            
                            <!-- State: Belum pilih PO -->
                            <div v-if="!form.purchase_order_id" class="flex flex-col items-center justify-center py-16 text-gray-400 border border-dashed border-gray-300 dark:border-gray-700 rounded-xl bg-gray-50 dark:bg-gray-800/20">
                                <ShoppingCart class="mb-3 w-12 h-12 opacity-50" />
                                <p class="text-sm font-medium">Silakan pilih Purchase Order terlebih dahulu.</p>
                            </div>

                            <!-- State: Loading -->
                            <div v-else-if="isLoadingItems" class="flex flex-col items-center justify-center py-16 text-blue-500">
                                <Loader2 class="animate-spin mb-3 w-10 h-10" />
                                <p class="text-sm font-medium">Memuat barang dari PO...</p>
                            </div>

                            <!-- State: Error / Kosong -->
                            <div v-else-if="fetchError" class="flex flex-col items-center justify-center py-16 text-red-500 bg-red-50 dark:bg-red-900/10 rounded-xl border border-red-200 dark:border-red-800/50">
                                <AlertCircle class="mb-3 w-10 h-10" />
                                <p class="text-sm font-medium">{{ fetchError }}</p>
                            </div>

                            <!-- State: Data Ready -->
                            <div v-else class="space-y-4">
                                <div class="p-3 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg text-sm text-blue-800 dark:text-blue-300 flex items-start gap-2 shadow-sm mb-4">
                                    <AlertTriangle :size="16" class="shrink-0 mt-0.5" />
                                    <span>Isi kolom <strong>Kuantitas Retur</strong> dengan jumlah fisik yang dikembalikan. Biarkan 0 jika barang tersebut tidak ikut diretur. Sistem akan otomatis membalikkan HPP (Landed Cost) sesuai tagihan asli.</span>
                                </div>

                                <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-xl custom-scrollbar">
                                    <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                        <thead class="bg-gray-100 dark:bg-gray-800 text-[11px] uppercase text-gray-700 dark:text-gray-300">
                                            <tr>
                                                <th class="p-3">Item Produk</th>
                                                <th class="p-3 text-center">Dibeli</th>
                                                <th class="p-3 text-center">Bisa Diretur</th>
                                                <th class="p-3 text-right bg-amber-50 dark:bg-amber-900/20 text-amber-800 dark:text-amber-500 border-l border-amber-200 dark:border-amber-800">Qty Retur</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                            <tr v-for="(item, index) in poItems" :key="item.item_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors">
                                                <td class="p-3">
                                                    <div class="font-bold text-gray-900 dark:text-white">{{ item.product?.product_name }}</div>
                                                    <div class="text-[10px] text-gray-500 font-mono mt-0.5">{{ item.product?.product_code }} &bull; Rp {{ formatCurrency(item.price_per_unit) }} / {{ item.product?.unit?.name || 'pcs' }}</div>
                                                </td>
                                                <td class="p-3 text-center font-semibold">{{ item.quantity }}</td>
                                                <td class="p-3 text-center font-bold text-green-600 dark:text-green-400">{{ (item.quantity - item.quantity_returned).toFixed(2) }}</td>
                                                <td class="p-3 bg-amber-50/50 dark:bg-amber-900/10 border-l border-amber-100 dark:border-amber-900/50 w-32">
                                                    <input 
                                                        type="number" 
                                                        v-model="form.items[index].quantity" 
                                                        min="0" 
                                                        :max="item.quantity - item.quantity_returned" 
                                                        step="0.01"
                                                        class="w-full text-right p-1.5 text-sm border-amber-300 focus:ring-amber-500 focus:border-amber-500 rounded bg-white dark:bg-gray-900 dark:border-amber-700 dark:text-white font-bold shadow-inner"
                                                    >
                                                    <!-- Error spesifik item bisa ditangani manual jika mau -->
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>
            </div>

            <!-- STICKY ACTION BAR -->
            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 bg-white/80 dark:bg-gray-900/80 backdrop-blur-md border-t border-gray-200 dark:border-gray-700 p-4 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.05)] transition-all duration-300">
                <div class="max-w-7xl mx-auto flex items-center justify-between">
                    <div class="hidden sm:block">
                        <p class="text-sm font-bold text-gray-800 dark:text-gray-200">Proses Retur Pembelian</p>
                        <p class="text-xs text-gray-500">Stok fisik akan berkurang dan jurnal akuntansi akan dikoreksi otomatis.</p>
                    </div>
                    <div class="flex items-center gap-3 w-full sm:w-auto">
                        <BackButton :href="route('admin.purchase-returns.index')" label="Batal" class="flex-1 sm:flex-none justify-center" />
                        <PrimaryButton type="submit" :icon="Save" label="Simpan Retur" :isLoading="form.processing" class="flex-1 sm:flex-none justify-center !bg-blue-600 hover:!bg-blue-700" />
                    </div>
                </div>
            </div>
        </form>

    </AuthenticatedLayout>
</template>
