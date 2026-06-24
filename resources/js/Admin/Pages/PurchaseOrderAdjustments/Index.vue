<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Modal from '@/Components/UI/Modal.vue';
import Column from 'primevue/column';

import { 
    Search, Plus, Eye, Trash2, Settings2, 
    FileText, Calculator, AlertTriangle, CheckCircle2, RotateCcw 
} from 'lucide-vue-next';

const props = defineProps({
    adjustments: Object,
    purchaseOrders: Array,
    filters: Object,
    isCancelledTab: Boolean
});

const confirm = useConfirm();

// State Filter
const search = ref(props.filters.search || '');
const activeTab = ref(props.isCancelledTab ? 'cancelled' : 'active');

const tabOptions = [
    { label: 'Penyesuaian Aktif', value: 'active', icon: CheckCircle2 },
    { label: 'Dibatalkan / Undo', value: 'cancelled', icon: RotateCcw },
];

watch([search, activeTab], throttle(([newSearch, tab]) => {
    router.get(route('admin.purchase-order-adjustments.index'), { 
        search: newSearch,
        sort_by: props.filters.sort_by,
        sort_dir: props.filters.sort_dir,
        status: tab === 'cancelled' ? 'cancelled' : 'active'
    }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    router.get(route('admin.purchase-order-adjustments.index'), { 
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value,
        sort_by: props.filters.sort_by,
        sort_dir: props.filters.sort_dir,
        status: activeTab.value === 'cancelled' ? 'cancelled' : 'active'
    }, { preserveState: true, preserveScroll: true });
};

const onSort = (event) => {
    router.get(route('admin.purchase-order-adjustments.index'), {
        search: search.value,
        sort_by: event.sortField,
        sort_dir: event.sortOrder === 1 ? 'asc' : 'desc',
        status: activeTab.value === 'cancelled' ? 'cancelled' : 'active'
    }, { preserveState: true, replace: true });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const deleteAdjustment = (id) => {
    confirm.require({
        message: 'Batalkan penyesuaian ini? Tagihan dan Jurnal Akuntansi akan dikembalikan secara otomatis seperti sebelum disesuaikan.',
        header: 'Batal Penyesuaian',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.purchase-order-adjustments.destroy', id))
    });
};

// ==========================================
// LOGIKA MODAL PEMBUATAN ADJUSTMENT BARU
// ==========================================
const isCreateModalOpen = ref(false);
const formSelect = ref({
    po_id: null,
    type: 'manual'
});

const adjTypes = [
    { value: 'manual', label: 'Nota Finansial (Debit/Credit Note) - Tanpa Ubah Stok' },
    { value: 'auto', label: 'Revisi Data PO (Koreksi Human Error) - Hitung Ulang Stok' }
];

const proceedToCreate = () => {
    if (!formSelect.value.po_id) return alert("Pilih Purchase Order terlebih dahulu!");
    
    if (formSelect.value.type === 'manual') {
        router.get(route('admin.purchase-order-adjustments.create.manual', formSelect.value.po_id));
    } else {
        router.get(route('admin.purchase-order-adjustments.create.auto', formSelect.value.po_id));
    }
};
</script>

<template>
    <Head title="Penyesuaian PO (Adjustment)" />

    <AuthenticatedLayout>
        <PageHeader title="Penyesuaian PO (Adjustment)" subtitle="Manajemen Debit/Credit Note dan koreksi nilai transaksi pembelian.">
            <PrimaryButton :icon="Plus" label="Buat Penyesuaian" @click="isCreateModalOpen = true" />
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="flex justify-between items-center">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <span class="text-xs text-gray-500 hidden sm:block">{{ adjustments.total }} nota ditemukan</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari Alasan atau Nomor PO..." class="lg:col-span-2" />
                </div>
            </div>

            <ResponsiveTable :items="adjustments.data">
                <template #desktop>
                    <DataTable 
                        :value="adjustments.data" 
                        dataKey="adjustment_id" 
                        :paginator="false" 
                        hoverableRows
                        lazy
                        @sort="onSort"
                        :sortField="filters.sort_by"
                        :sortOrder="filters.sort_dir === 'asc' ? 1 : -1"
                    >
                        <Column field="adjustment_date" header="Tanggal & Alasan" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <span class="font-bold text-gray-900 dark:text-white text-sm">{{ data.reason }}</span>
                                    <span class="text-xs text-gray-500">{{ formatDate(data.adjustment_date) }} &bull; Oleh: {{ data.user?.full_name }}</span>
                                    <div v-if="!data.is_calculation_adjustment" class="text-[9px] text-amber-600 bg-amber-50 border border-amber-200 px-1.5 py-0.5 rounded font-bold mt-1 w-fit flex items-center gap-1 dark:bg-amber-900/30 dark:border-amber-800 dark:text-amber-400">
                                        <Settings2 :size="10" /> Revisi Sistem (Auto)
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column field="supplier_name" header="Referensi PO & Supplier" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <span class="font-bold text-gray-900 dark:text-white text-sm">{{ data.purchase_order?.supplier?.supplier_name }}</span>
                                    <span class="text-xs text-gray-500 flex items-center gap-1"><FileText :size="12"/> PO: <Link :href="route('admin.purchase-orders.show', data.purchase_order_id)" class="font-mono hover:text-indigo-600 dark:hover:text-indigo-400">{{ data.purchase_order?.po_number }}</Link></span>
                                </div>
                            </template>
                        </Column>

                        <Column field="type" header="Tipe Penyesuaian" align="center" sortable>
                            <template #body="{ data }">
                                <span class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider" :class="data.type === 'debit_note' ? 'bg-blue-50 text-blue-600 border border-blue-200 dark:bg-blue-900/30 dark:border-blue-800' : 'bg-red-50 text-red-600 border border-red-200 dark:bg-red-900/30 dark:border-red-800'">
                                    {{ data.type === 'debit_note' ? 'Debit Note (+)' : 'Credit Note (-)' }}
                                </span>
                            </template>
                        </Column>

                        <Column field="amount" header="Nominal Mutasi" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-black" :class="data.type === 'debit_note' ? 'text-blue-600 dark:text-blue-400' : 'text-red-600 dark:text-red-400'">
                                    {{ data.type === 'debit_note' ? '+' : '-' }} {{ formatCurrency(data.amount) }}
                                </span>
                            </template>
                        </Column>

                        <Column v-if="!isCancelledTab" header="Aksi" :exportable="false" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2">
                                    <TableActionButton :icon="Trash2" @click="deleteAdjustment(data.adjustment_id)" title="Batal & Hapus" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col gap-1 w-3/4">
                                <span class="font-bold text-gray-900 dark:text-white text-sm">{{ item.reason }}</span>
                                <span class="text-xs text-gray-500 font-mono">PO: {{ item.purchase_order?.po_number }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase shrink-0" :class="item.type === 'debit_note' ? 'bg-blue-50 text-blue-600' : 'bg-red-50 text-red-600'">
                                {{ item.type === 'debit_note' ? 'Debit (+)' : 'Credit (-)' }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center text-sm mt-1">
                            <span class="text-gray-500 text-xs">{{ formatDate(item.adjustment_date) }}</span>
                            <span class="font-black text-base" :class="item.type === 'debit_note' ? 'text-blue-600 dark:text-blue-400' : 'text-red-600 dark:text-red-400'">
                                {{ item.type === 'debit_note' ? '+' : '-' }} {{ formatCurrency(item.amount) }}
                            </span>
                        </div>
                        <div v-if="!isCancelledTab" class="flex items-center justify-end pt-2 border-t border-gray-100 dark:border-gray-800">
                            <TableActionButton :icon="Trash2" @click="deleteAdjustment(item.adjustment_id)" title="Batal & Hapus" severity="danger" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="adjustments.total" :rows="adjustments.per_page" :first="(adjustments.current_page - 1) * adjustments.per_page" @page="onPageChange" />
        </div>

        <Modal :show="isCreateModalOpen" header="Pilih Target Penyesuaian" @close="isCreateModalOpen = false" maxWidth="lg">
            <div class="p-6 space-y-6">
                <SelectInput 
                    label="Pilih Purchase Order *" 
                    v-model="formSelect.po_id" 
                    :options="purchaseOrders" 
                    optionLabel="po_number" 
                    optionValue="po_id" 
                    placeholder="Ketik Nomor PO..." 
                >
                    <template #option="slotProps">
                        {{ slotProps.option.po_number }} - {{ slotProps.option.supplier?.supplier_name }}
                    </template>
                </SelectInput>

                <div class="space-y-2 border-t border-gray-100 dark:border-gray-800 pt-4">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-2">Tujuan Penyesuaian *</label>
                    
                    <label class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-colors" :class="formSelect.type === 'manual' ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20' : 'border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800'">
                        <input type="radio" v-model="formSelect.type" value="manual" class="mt-1 w-4 h-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                        <div>
                            <p class="font-bold text-sm text-gray-900 dark:text-white flex items-center gap-1.5"><Calculator :size="16"/> Nota Keuangan Murni</p>
                            <p class="text-xs text-gray-500 mt-1">Gunakan ini untuk menambah biaya susulan atau memotong diskon susulan, <strong>tanpa mengubah fisik stok dan HPP barang</strong>.</p>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-colors" :class="formSelect.type === 'auto' ? 'border-amber-500 bg-amber-50 dark:bg-amber-900/20' : 'border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800'">
                        <input type="radio" v-model="formSelect.type" value="auto" class="mt-1 w-4 h-4 text-amber-600 focus:ring-amber-500 border-gray-300">
                        <div>
                            <p class="font-bold text-sm text-gray-900 dark:text-white flex items-center gap-1.5"><AlertTriangle :size="16"/> Revisi Kesalahan Input (Human Error)</p>
                            <p class="text-xs text-gray-500 mt-1">Gunakan ini jika Anda salah mengetik jumlah qty, salah isi harga dasar, atau salah pilih produk. Sistem akan otomatis <strong>menarik ulang stok dan memperbaiki HPP-nya</strong>.</p>
                        </div>
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="isCreateModalOpen = false" />
                    <PrimaryButton label="Lanjutkan" @click="proceedToCreate" />
                </div>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>
