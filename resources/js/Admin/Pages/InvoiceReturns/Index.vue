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
import DateInput from '@/Components/Form/DateInput.vue';
import Column from 'primevue/column';

import { Search, Plus, Eye, ArrowRightLeft, Trash2, XCircle } from 'lucide-vue-next';
import Modal from '@/Components/UI/Modal.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
    invoiceReturns: Object,
    clients: Array,
    filters: Object,
});

const confirm = useConfirm();

const search = ref(props.filters?.search || '');
const client_id = ref(props.filters?.client_id || null);
const return_handling_type = ref(props.filters?.return_handling_type || null);
const return_date = ref(props.filters?.return_date ? new Date(props.filters.return_date) : null);

const parseDate = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

watch(() => props.filters, (newFilters) => {
    if (newFilters) {
        if (newFilters.search !== undefined && search.value !== (newFilters.search || '')) {
            search.value = newFilters.search || '';
        }
        if (newFilters.client_id !== undefined && client_id.value !== (newFilters.client_id || null)) {
            client_id.value = newFilters.client_id || null;
        }
        if (newFilters.return_handling_type !== undefined && return_handling_type.value !== (newFilters.return_handling_type || null)) {
            return_handling_type.value = newFilters.return_handling_type || null;
        }
        const newDate = newFilters.return_date ? new Date(newFilters.return_date) : null;
        if (parseDate(return_date.value) !== parseDate(newDate)) {
            return_date.value = newDate;
        }
    }
}, { deep: true });

watch([search, client_id, return_handling_type, return_date], throttle(([s, c_id, r_type, date]) => {
    router.get(route('admin.invoice-returns.index'), {
        search: s, client_id: c_id, return_handling_type: r_type, return_date: parseDate(date)
    }, { preserveState: true, replace: true });
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const handlingOptions = [
    { label: 'Semua Tipe Penanganan', value: null },
    { label: 'Potong Sisa Tagihan (-)', value: 'deduct_invoice' },
    { label: 'Titip ke Deposit (+)', value: 'store_as_credit' },
];

const cancelForm = useForm({
    cancel_reason: ''
});
const isCancelModalVisible = ref(false);
const returnToCancel = ref(null);

const cancelReturn = (id) => {
    returnToCancel.value = id;
    cancelForm.reset();
    isCancelModalVisible.value = true;
};

const submitCancel = () => {
    if (!returnToCancel.value) return;
    cancelForm.delete(route('admin.invoice-returns.destroy', returnToCancel.value), {
        preserveScroll: true,
        onSuccess: () => {
            isCancelModalVisible.value = false;
            returnToCancel.value = null;
        }
    });
};
</script>

<template>
    <Head title="Retur Penjualan (Invoice Returns)" />

    <AuthenticatedLayout>
        <PageHeader title="Retur Penjualan Klien" subtitle="Manajemen pengembalian barang, pemotongan piutang, dan deposit klien.">
            <Link :href="route('admin.invoice-returns.create')">
                <PrimaryButton :icon="Plus" label="Catat Retur Baru" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 grid grid-cols-1 md:grid-cols-4 gap-4 items-center rounded-t-2xl">
                <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Retur, Faktur, Klien..." class="w-full" />
                <SelectInput v-model="client_id" :options="clients" optionLabel="client_name" optionValue="client_id" placeholder="Semua Klien" class="w-full" />
                <SelectInput v-model="return_handling_type" :options="handlingOptions" :filter="false" class="w-full" />
                <DateInput v-model="return_date" placeholder="Filter Tanggal Retur" class="w-full" />
            </div>

            <ResponsiveTable :items="invoiceReturns.data">
                <template #desktop>
                    <DataTable :value="invoiceReturns.data" dataKey="return_id" :paginator="false" hoverableRows>
                        <Column field="return_number" header="Nomor Retur & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-black text-gray-900 dark:text-white font-mono tracking-wider text-sm">{{ data.return_number }}</span>
                                    <span class="text-[11px] text-gray-500">{{ formatDate(data.return_date) }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Klien & Ref. Faktur">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-bold text-gray-900 dark:text-white">{{ data.client?.client_name }}</span>
                                    <Link :href="route('admin.invoices.show', data.invoice_id)" class="text-[11px] text-blue-600 hover:underline font-mono">
                                        Ref: {{ data.invoice?.invoice_number }}
                                    </Link>
                                </div>
                            </template>
                        </Column>

                        <Column header="Tipe Penanganan" align="center">
                            <template #body="{ data }">
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-1 rounded" :class="data.return_handling_type === 'deduct_invoice' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200' : 'bg-amber-50 text-amber-700 border border-amber-200'">
                                    {{ data.return_handling_type.replace('_', ' ') }}
                                </span>
                            </template>
                        </Column>

                        <Column field="total_amount" header="Total Nilai Retur" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-black text-red-600 dark:text-red-400 font-mono text-base">{{ formatCurrency(data.total_amount) }}</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    <TableActionButton :icon="Eye" :href="route('admin.invoice-returns.show', data.return_id)" title="Detail Retur" severity="info" />
                                    <TableActionButton :icon="Trash2" @click="cancelReturn(data.return_id)" title="Batalkan Retur" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col gap-1">
                                <span class="font-bold font-mono tracking-wider text-red-600">{{ item.return_number }}</span>
                                <span class="text-xs text-gray-500 font-medium">{{ item.client?.client_name }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase" :class="item.return_handling_type === 'deduct_invoice' ? 'bg-indigo-50 text-indigo-600' : 'bg-amber-50 text-amber-700 border border-amber-200'">
                                {{ item.return_handling_type === 'deduct_invoice' ? 'Potong Tagihan' : 'Deposit Klien' }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-gray-500">Total Nilai:</span>
                            <span class="font-black text-red-600 dark:text-red-400 font-mono text-base">{{ formatCurrency(item.total_amount) }}</span>
                        </div>
                        <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <TableActionButton :icon="Eye" :href="route('admin.invoice-returns.show', item.return_id)" title="Detail Retur" severity="info" />
                            <TableActionButton :icon="Trash2" @click="cancelReturn(item.return_id)" title="Batalkan Retur" severity="danger" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>
            <DataTablePaginator :totalRecords="invoiceReturns.total" :rows="invoiceReturns.per_page" :first="(invoiceReturns.current_page - 1) * invoiceReturns.per_page" @page="(e) => router.get(route('admin.invoice-returns.index', { page: e.page + 1, ...route().params }), {}, { preserveState: true, preserveScroll: true })" />
        </div>

        <Modal :show="isCancelModalVisible" @close="isCancelModalVisible = false" maxWidth="md">
            <div class="p-6">
                <div class="flex items-center gap-3 mb-4 text-red-600">
                    <XCircle class="w-8 h-8" />
                    <h2 class="text-lg font-bold">Batalkan Retur Penjualan</h2>
                </div>
                
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4">
                    Tindakan ini akan membatalkan retur, menarik kembali stok yang sudah ditambah, dan membalikkan (reverse) jurnal akuntansi terkait.
                </p>

                <form @submit.prevent="submitCancel">
                    <div class="mb-4">
                        <TextareaInput 
                            v-model="cancelForm.cancel_reason" 
                            label="Alasan Pembatalan *" 
                            placeholder="Contoh: Salah input barang retur, salah invoice..." 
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
