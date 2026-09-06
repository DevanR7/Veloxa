<script setup>
import { ref, watch } from 'vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { Save, ArrowLeft, Plus, Info, FileText, CheckCircle2, Search, Building } from 'lucide-vue-next';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import { useToast } from 'primevue/usetoast';

const props = defineProps({
    suppliers: Array,
    purchaseOrders: Array,
    selectedPoId: [Number, String],
});

const toast = useToast();

const form = useForm({
    supplier_id: null,
    purchase_order_id: props.selectedPoId ? Number(props.selectedPoId) : null,
    receipt_date: new Date(),
    reference_number: '',
    received_by: '',
    notes: '',
    items: [],
});

const isLoadingItems = ref(false);

const fetchPoItems = async (poId) => {
    if (!poId) {
        form.items = [];
        return;
    }
    
    isLoadingItems.value = true;
    try {
        const response = await fetch(route('admin.goods-receipt-notes.pending-po-items', poId));
        if (response.ok) {
            const data = await response.json();
            form.supplier_id = data.po.supplier_id;
            form.items = data.items.map(item => ({
                ...item,
                received_quantity: item.expected_quantity, // Default isi full
                rejected_quantity: 0
            }));
        } else {
            toast.add({ severity: 'error', summary: 'Error', detail: 'Gagal mengambil data item PO.', life: 3000 });
        }
    } catch (e) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'Terjadi kesalahan jaringan.', life: 3000 });
    } finally {
        isLoadingItems.value = false;
    }
};

// Fetch initial items if PO is pre-selected
if (form.purchase_order_id) {
    fetchPoItems(form.purchase_order_id);
}

// Watch for PO change
watch(() => form.purchase_order_id, (newVal) => {
    fetchPoItems(newVal);
});

const filteredPOs = ref([...props.purchaseOrders]);

// If supplier changes manually, filter POs
watch(() => form.supplier_id, (newVal) => {
    if (newVal) {
        filteredPOs.value = props.purchaseOrders.filter(po => po.supplier_id === newVal);
        // If current selected PO doesn't belong to this supplier, clear it
        if (form.purchase_order_id) {
            const currentPo = props.purchaseOrders.find(po => po.po_id === form.purchase_order_id);
            if (currentPo && currentPo.supplier_id !== newVal) {
                form.purchase_order_id = null;
            }
        }
    } else {
        filteredPOs.value = [...props.purchaseOrders];
    }
});

const supplierOptions = props.suppliers.map(s => ({
    label: s.name,
    value: s.supplier_id
}));

const getPOOptions = () => {
    return filteredPOs.value.map(po => ({
        label: `${po.po_number} (${po.supplier?.name || ''})`,
        value: po.po_id
    }));
};

const submit = () => {
    if (form.items.length === 0) {
        toast.add({ severity: 'error', summary: 'Error', detail: 'Barang yang diterima tidak boleh kosong.', life: 3000 });
        return;
    }

    form.post(route('admin.goods-receipt-notes.store'), {
        preserveScroll: true,
        onError: () => {
            toast.add({ severity: 'error', summary: 'Error', detail: 'Periksa kembali form Anda', life: 3000 });
        }
    });
};
</script>

<template>
    <Head title="Terima Barang (GRN)" />

    <AuthenticatedLayout>
        <PageHeader title="Terima Barang (GRN Baru)" subtitle="Catat penerimaan fisik barang dari Supplier berdasarkan Purchase Order.">
            <Link :href="route('admin.goods-receipt-notes.index')">
                <SecondaryButton :icon="ArrowLeft" label="Kembali" />
            </Link>
        </PageHeader>

        <form @submit.prevent="submit" class="max-w-7xl mx-auto space-y-6 pb-24">
            
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <!-- Left Side: Main Form -->
                <div class="lg:col-span-1 space-y-6">
                    <CardWrapper>
                        <CardHeader title="Referensi Dokumen" icon="FileText" />
                        <CardSection>
                            <div class="space-y-4">
                                <SelectInput
                                    v-model="form.supplier_id"
                                    :options="supplierOptions"
                                    label="Supplier (Opsional filter)"
                                    :error="form.errors.supplier_id"
                                    :filter="true"
                                />
                                
                                <SelectInput
                                    v-model="form.purchase_order_id"
                                    :options="getPOOptions()"
                                    label="Purchase Order (PO)"
                                    :error="form.errors.purchase_order_id"
                                    required
                                    :filter="true"
                                />

                                <div class="pt-4 border-t border-gray-100 dark:border-gray-800 space-y-4">
                                    <DateInput
                                        v-model="form.receipt_date"
                                        label="Tanggal Terima"
                                        :error="form.errors.receipt_date"
                                        required
                                    />
                                    <TextInput
                                        v-model="form.reference_number"
                                        label="No. Surat Jalan / Referensi"
                                        :error="form.errors.reference_number"
                                        placeholder="Contoh: SJ-2023-001"
                                    />
                                    <TextInput
                                        v-model="form.received_by"
                                        label="Penerima Barang"
                                        :error="form.errors.received_by"
                                        placeholder="Nama petugas gudang"
                                    />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardHeader title="Catatan" icon="Info" />
                        <CardSection>
                            <TextareaInput
                                v-model="form.notes"
                                label="Catatan Tambahan (Opsional)"
                                :error="form.errors.notes"
                                rows="3"
                                placeholder="Kondisi barang, keterangan pengiriman..."
                            />
                        </CardSection>
                    </CardWrapper>
                </div>

                <!-- Right Side: Items -->
                <div class="lg:col-span-2 space-y-6">
                    <CardWrapper>
                        <div class="flex justify-between items-center p-4 border-b border-gray-200 dark:border-gray-800 bg-gray-50 dark:bg-gray-800/30">
                            <div class="flex items-center gap-2">
                                <div class="bg-primary/10 p-1.5 rounded text-primary">
                                    <Plus class="w-4 h-4" />
                                </div>
                                <h3 class="font-bold text-gray-900 dark:text-white">Rincian Barang Diterima</h3>
                            </div>
                            <span v-if="isLoadingItems" class="text-primary text-sm flex items-center gap-2">
                                <i class="pi pi-spin pi-spinner"></i> Memuat data...
                            </span>
                        </div>
                        
                        <div class="p-4">
                            <!-- Empty / Not Selected State -->
                            <div v-if="!form.purchase_order_id" class="py-12 text-center bg-gray-50/50 dark:bg-gray-800/30 rounded-lg border border-dashed border-gray-300 dark:border-gray-700">
                                <Search class="w-10 h-10 text-gray-300 dark:text-gray-600 mx-auto mb-3" />
                                <p class="text-gray-500 font-medium">Pilih Purchase Order terlebih dahulu</p>
                                <p class="text-xs text-gray-400 mt-1">Daftar barang akan dimuat otomatis dari sistem.</p>
                            </div>
                            
                            <!-- All Received State -->
                            <div v-else-if="form.items.length === 0 && !isLoadingItems" class="py-12 text-center bg-emerald-50 dark:bg-emerald-900/10 rounded-lg border border-dashed border-emerald-200 dark:border-emerald-800">
                                <CheckCircle2 class="w-10 h-10 text-emerald-400 mx-auto mb-3" />
                                <p class="text-emerald-700 dark:text-emerald-400 font-medium">Semua barang sudah diterima penuh.</p>
                            </div>
                            
                            <!-- Item List -->
                            <div v-else class="space-y-4">
                                <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-800 p-3 rounded-lg flex gap-3 text-sm text-blue-800 dark:text-blue-300">
                                    <Info class="w-5 h-5 shrink-0" />
                                    <p>Pastikan jumlah kuantitas fisik sesuai. Anda dapat mengurangi jumlah <strong>Qty Diterima</strong> jika ada pengiriman parsial. Barang yang rusak dicatat di <strong>Qty Ditolak</strong>.</p>
                                </div>

                                <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-800">
                                    <table class="w-full text-left border-collapse min-w-[700px]">
                                        <thead>
                                            <tr class="bg-gray-50 dark:bg-gray-800/50 border-b border-gray-200 dark:border-gray-800 text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">
                                                <th class="p-3 font-semibold w-1/3">Produk</th>
                                                <th class="p-3 font-semibold w-24 text-center">Qty Pesan</th>
                                                <th class="p-3 font-semibold w-28">Qty Diterima</th>
                                                <th class="p-3 font-semibold w-28">Qty Ditolak</th>
                                                <th class="p-3 font-semibold">Keterangan</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800/50">
                                            <tr v-for="(item, index) in form.items" :key="index" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/20">
                                                <td class="p-3">
                                                    <div class="font-bold text-gray-900 dark:text-white">{{ item.product_name }}</div>
                                                    <div class="text-xs text-gray-500 font-mono mt-0.5">{{ item.product_code }}</div>
                                                </td>
                                                <td class="p-3 text-center">
                                                    <span class="inline-flex items-center justify-center bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 font-bold text-sm px-2 py-1 rounded">
                                                        {{ item.expected_quantity }} {{ item.unit }}
                                                    </span>
                                                </td>
                                                <td class="p-3 align-top">
                                                    <div class="flex items-center gap-2">
                                                        <input 
                                                            type="number" 
                                                            v-model.number="item.received_quantity" 
                                                            min="0" 
                                                            :max="item.expected_quantity"
                                                            class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-primary focus:ring-primary rounded-md shadow-sm sm:text-sm"
                                                        >
                                                    </div>
                                                </td>
                                                <td class="p-3 align-top">
                                                    <div class="flex items-center gap-2">
                                                        <input 
                                                            type="number" 
                                                            v-model.number="item.rejected_quantity" 
                                                            min="0" 
                                                            :max="item.expected_quantity"
                                                            class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-primary focus:ring-primary rounded-md shadow-sm sm:text-sm"
                                                        >
                                                    </div>
                                                </td>
                                                <td class="p-3 align-top">
                                                    <input 
                                                        type="text" 
                                                        v-model="item.notes" 
                                                        placeholder="Catatan..."
                                                        class="w-full border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-primary focus:ring-primary rounded-md shadow-sm sm:text-sm"
                                                    >
                                                </td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </CardWrapper>
                </div>

            </div>

            <FloatingFormActions
                :submitLabel="'Simpan GRN (Draft)'"
                :submitIcon="Save"
                :cancelHref="route('admin.goods-receipt-notes.index')"
                :processing="form.processing"
                :disabled="form.processing"
            />
        </form>
    </AuthenticatedLayout>
</template>
