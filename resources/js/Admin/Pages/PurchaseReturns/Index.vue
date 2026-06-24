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
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import Column from 'primevue/column';

import { Search, Plus, Eye, Trash2, RotateCcw, Store, FileText, XCircle } from 'lucide-vue-next';
import Modal from '@/Components/UI/Modal.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    purchaseReturns: Object,
    suppliers: Array,
    filters: Object,
});

const confirm = useConfirm();

// State Filter
const search = ref(props.filters.search || '');
const supplier_id = ref(props.filters.supplier_id || null);
const return_handling_type = ref(props.filters.return_handling_type || null);
const return_date = ref(props.filters.return_date ? new Date(props.filters.return_date) : null);

watch([search, supplier_id, return_handling_type, return_date], throttle(([newSearch, newSupplier, newHandling, newDate]) => {
    const formatDt = newDate ? `${newDate.getFullYear()}-${String(newDate.getMonth() + 1).padStart(2, '0')}-${String(newDate.getDate()).padStart(2, '0')}` : null;
    router.get(route('admin.purchase-returns.index'), { 
        search: newSearch, 
        supplier_id: newSupplier, 
        return_handling_type: newHandling, 
        return_date: formatDt,
        sort_by: props.filters.sort_by,
        sort_dir: props.filters.sort_dir
    }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    const formatDt = return_date.value ? `${return_date.value.getFullYear()}-${String(return_date.value.getMonth() + 1).padStart(2, '0')}-${String(return_date.value.getDate()).padStart(2, '0')}` : null;
    router.get(route('admin.purchase-returns.index'), { 
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value, 
        supplier_id: supplier_id.value, 
        return_handling_type: return_handling_type.value, 
        return_date: formatDt,
        sort_by: props.filters.sort_by,
        sort_dir: props.filters.sort_dir
    }, { preserveState: true, preserveScroll: true });
};

const onSort = (event) => {
    const formatDt = return_date.value ? `${return_date.value.getFullYear()}-${String(return_date.value.getMonth() + 1).padStart(2, '0')}-${String(return_date.value.getDate()).padStart(2, '0')}` : null;
    router.get(route('admin.purchase-returns.index'), {
        search: search.value,
        supplier_id: supplier_id.value,
        return_handling_type: return_handling_type.value,
        return_date: formatDt,
        sort_by: event.sortField,
        sort_dir: event.sortOrder === 1 ? 'asc' : 'desc'
    }, { preserveState: true, replace: true });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const cancelForm = useForm({
    cancel_reason: ''
});
const isCancelModalVisible = ref(false);
const returnToCancel = ref(null);

const deleteReturn = (id) => {
    returnToCancel.value = id;
    cancelForm.reset();
    isCancelModalVisible.value = true;
};

const submitCancel = () => {
    if (!returnToCancel.value) return;
    cancelForm.delete(route('admin.purchase-returns.destroy', returnToCancel.value), {
        preserveScroll: true,
        onSuccess: () => {
            isCancelModalVisible.value = false;
            returnToCancel.value = null;
        }
    });
};

const handlingOptions = [
    { label: 'Semua Tipe Penanganan', value: null },
    { label: 'Potong Tagihan PO (Deduct)', value: 'deduct_invoice' },
    { label: 'Simpan sbg Deposit (Titip)', value: 'store_as_deposit' },
];
</script>

<template>
    <Head title="Retur Pembelian" />

    <AuthenticatedLayout>
        <PageHeader title="Retur Pembelian" subtitle="Kelola pengembalian fisik barang cacat/rusak ke pihak vendor.">
            <Link :href="route('admin.purchase-returns.create')">
                <PrimaryButton :icon="Plus" label="Buat Retur Baru" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 grid grid-cols-1 md:grid-cols-4 gap-4 items-center rounded-t-2xl">
                <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Retur atau PO..." class="w-full" />
                <SelectInput v-model="supplier_id" :options="suppliers" optionLabel="supplier_name" optionValue="supplier_id" placeholder="Semua Supplier" class="w-full" />
                <SelectInput v-model="return_handling_type" :options="handlingOptions" :filter="false" class="w-full" />
                <DateInput v-model="return_date" placeholder="Filter Tanggal" class="w-full" />
            </div>

            <ResponsiveTable :items="purchaseReturns.data">
                <template #desktop>
                    <DataTable 
                        :value="purchaseReturns.data" 
                        dataKey="return_id" 
                        :paginator="false" 
                        hoverableRows
                        lazy
                        @sort="onSort"
                        :sortField="filters.sort_by"
                        :sortOrder="filters.sort_dir === 'asc' ? 1 : -1"
                    >
                        <Column field="return_number" header="Tanggal & No. Retur" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <span class="font-bold text-gray-900 dark:text-white font-mono text-sm tracking-wider text-blue-600 dark:text-blue-400">{{ data.return_number }}</span>
                                    <span class="text-xs text-gray-500">{{ formatDate(data.return_date) }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="supplier_name" header="Supplier & Referensi" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <span class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5"><Store :size="14" class="text-indigo-500" /> {{ data.supplier?.supplier_name }}</span>
                                    <span class="text-xs text-gray-500 flex items-center gap-1"><FileText :size="12"/> PO: <Link :href="route('admin.purchase-orders.show', data.purchase_order_id)" class="font-mono hover:text-indigo-600 dark:hover:text-indigo-400">{{ data.purchase_order?.po_number }}</Link></span>
                                </div>
                            </template>
                        </Column>

                        <Column field="return_handling_type" header="Tipe Penanganan" align="center" sortable>
                            <template #body="{ data }">
                                <span class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider" :class="data.return_handling_type === 'deduct_invoice' ? 'bg-indigo-50 text-indigo-600 border border-indigo-200 dark:bg-indigo-900/30 dark:border-indigo-800' : 'bg-green-50 text-green-600 border border-green-200 dark:bg-green-900/30 dark:border-green-800'">
                                    {{ data.return_handling_type === 'deduct_invoice' ? 'Potong Tagihan PO' : 'Titip sbg Deposit' }}
                                </span>
                            </template>
                        </Column>

                        <Column field="total_amount" header="Total Retur" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-black text-gray-900 dark:text-white">{{ formatCurrency(data.total_amount) }}</span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <TableActionButton :icon="Eye" :href="route('admin.purchase-returns.show', data.return_id)" title="Detail Retur" severity="info" />
                                    <TableActionButton :icon="Trash2" @click="deleteReturn(data.return_id)" title="Batal & Hapus" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col gap-1">
                                <span class="font-bold font-mono tracking-wider text-blue-600">{{ item.return_number }}</span>
                                <span class="text-xs text-gray-500 font-medium">{{ item.supplier?.supplier_name }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase" :class="item.return_handling_type === 'deduct_invoice' ? 'bg-indigo-50 text-indigo-600' : 'bg-green-50 text-green-600'">
                                {{ item.return_handling_type === 'deduct_invoice' ? 'Potong Tagihan' : 'Deposit' }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-500">Total Nilai:</span>
                            <span class="font-black text-gray-900 dark:text-white">{{ formatCurrency(item.total_amount) }}</span>
                        </div>
                        <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <TableActionButton :icon="Eye" :href="route('admin.purchase-returns.show', item.return_id)" title="Detail Retur" severity="info" />
                            <TableActionButton :icon="Trash2" @click="deleteReturn(item.return_id)" title="Batal & Hapus" severity="danger" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="purchaseReturns.total" :rows="purchaseReturns.per_page" :first="(purchaseReturns.current_page - 1) * purchaseReturns.per_page" @page="onPageChange" />
        </div>

        <Modal :show="isCancelModalVisible" @close="isCancelModalVisible = false" maxWidth="md">
            <div class="p-6">
                <div class="flex items-center gap-3 mb-4 text-red-600">
                    <XCircle class="w-8 h-8" />
                    <h2 class="text-lg font-bold">Batalkan Retur Pembelian</h2>
                </div>
                
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                    Tindakan ini akan membatalkan retur, mengembalikan stok persediaan, dan membalikkan (reverse) jurnal akuntansi terkait.
                </p>

                <form @submit.prevent="submitCancel">
                    <div class="mb-4">
                        <TextareaInput 
                            v-model="cancelForm.cancel_reason" 
                            label="Alasan Pembatalan *" 
                            placeholder="Contoh: Salah input kuantitas retur, membatalkan persetujuan..." 
                            :rows="3"
                            :errorMessage="cancelForm.errors.cancel_reason"
                            required
                        />
                    </div>
                    
                    <div class="flex justify-end gap-3 mt-6">
                        <SecondaryButton type="button" @click="isCancelModalVisible = false" label="Tutup" />
                        <PrimaryButton 
                            type="submit" 
                            label="Konfirmasi Batal" 
                            :icon="XCircle"
                            :isLoading="cancelForm.processing"
                            class="!bg-red-600 hover:!bg-red-700 !border-red-600"
                        />
                    </div>
                </form>
            </div>
        </Modal>

    </AuthenticatedLayout>
</template>
