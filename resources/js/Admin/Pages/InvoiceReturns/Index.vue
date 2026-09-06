<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';

import { Search, Plus, Eye, Trash2, XCircle, Undo2, Inbox, Clock, CheckCircle, CheckCircle2, Hourglass, FileEdit } from 'lucide-vue-next';

const props = defineProps({
    invoiceReturns: Object,
    clients: Array,
    filters: Object,
    tab: String,
});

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
        search: s, client_id: c_id, return_handling_type: r_type, return_date: parseDate(date), tab: props.tab || 'all'
    }, { preserveState: true, replace: true });
}, 300));

const formatCurrencyCode = (val, currency = 'IDR') => new Intl.NumberFormat('id-ID', { style: 'currency', currency, minimumFractionDigits: 0 }).format(val || 0);

const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const tabs = [
    { value: 'all', label: 'Semua Retur', icon: Inbox },
    { value: 'draft', label: 'Draft', icon: Clock },
    { value: 'pending_approval', label: 'Menunggu Persetujuan', icon: Hourglass },
    { value: 'approved', label: 'Disetujui', icon: CheckCircle },
    { value: 'posted', label: 'Diposting', icon: CheckCircle2 },
    { value: 'cancelled', label: 'Dibatalkan', icon: XCircle },
    { value: 'trashed', label: 'Tong Sampah', icon: Trash2 },
];

const changeTab = (tabName) => {
    router.get(route('admin.invoice-returns.index'), {
        ...props.filters,
        tab: tabName
    }, { preserveState: true, replace: true });
};

const handlingOptions = [
    { label: 'Semua Tipe Penanganan', value: null },
    { label: 'Potong Sisa Tagihan (-)', value: 'deduct_invoice' },
    { label: 'Titip ke Deposit (+)', value: 'store_as_credit' },
];

// BottomSheet Confirmation Modal State
const showConfirmModal = ref(false);
const confirmTitle = ref('');
const confirmMessage = ref('');
const confirmActionType = ref('primary');
const confirmActionHandler = ref(null);

const openConfirm = ({ title, message, type = 'primary', onConfirm }) => {
    confirmTitle.value = title;
    confirmMessage.value = message;
    confirmActionType.value = type;
    confirmActionHandler.value = onConfirm;
    showConfirmModal.value = true;
};

const handleConfirm = () => {
    if (confirmActionHandler.value) {
        confirmActionHandler.value();
    }
    showConfirmModal.value = false;
};

const actionForm = useForm({});
const restoreReturn = (id) => {
    openConfirm({
        title: 'Konfirmasi Pemulihan',
        message: 'Apakah Anda yakin ingin memulihkan retur ini dari tong sampah?',
        type: 'success',
        onConfirm: () => actionForm.post(route('admin.invoice-returns.restore', id), { preserveScroll: true })
    });
};
const forceDeleteReturn = (id) => {
    openConfirm({
        title: 'Hapus Permanen Dokumen',
        message: 'Apakah Anda yakin ingin menghapus retur ini SECARA PERMANEN? Data tidak dapat dikembalikan!',
        type: 'danger',
        onConfirm: () => actionForm.delete(route('admin.invoice-returns.forceDelete', id), { preserveScroll: true })
    });
};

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

        <CardWrapper class="overflow-hidden">
            <!-- Filter Section Sesuai Aturan design.md (Hierarki Filter & TabSwitcher) -->
            <div class="bg-slate-50/50 dark:bg-slate-800/30 rounded-t-lg">
                <!-- Baris 1: TabSwitcher cakupan global -->
                <div class="p-4 flex justify-start">
                    <TabSwitcher :options="tabs" :modelValue="props.tab || 'all'" @update:modelValue="changeTab" />
                </div>
                
                <!-- Pembatas Tipis -->
                <div class="border-t border-slate-200 dark:border-slate-800"></div>
                
                <!-- Baris 2: Advance Filter Grid -->
                <div class="p-4 grid grid-cols-1 md:grid-cols-4 gap-3 items-center">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Retur, Faktur, Klien..." class="w-full !text-xs" />
                    <SelectInput v-model="client_id" :options="clients" optionLabel="client_name" optionValue="client_id" placeholder="Semua Klien" class="w-full !text-xs" />
                    <SelectInput v-model="return_handling_type" :options="handlingOptions" :filter="false" class="w-full !text-xs" />
                    <DateInput v-model="return_date" placeholder="Filter Tanggal Retur" class="w-full !text-xs" />
                </div>
            </div>

            <ResponsiveTable :items="invoiceReturns.data">
                <template #desktop>
                    <DataTable :value="invoiceReturns.data" dataKey="return_id" :paginator="false" hoverableRows>
                        <Column field="return_number" header="Nomor Retur & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-black text-slate-900 dark:text-white font-mono tracking-wider text-xs">{{ data.return_number }}</span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ formatDate(data.return_date) }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Klien & Ref. Faktur">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-bold text-slate-900 dark:text-white text-xs">{{ data.client?.client_name }}</span>
                                    <Link :href="route('admin.invoices.show', data.invoice_id)" class="text-[11px] text-sky-600 hover:text-sky-700 dark:text-sky-400 hover:underline font-mono">
                                        Ref: {{ data.invoice?.invoice_number }}
                                    </Link>
                                </div>
                            </template>
                        </Column>

                        <Column field="status" header="Status" align="center" sortable>
                            <template #body="{ data }">
                                <span v-if="data.status === 'draft'" class="px-2 py-0.5 bg-slate-100 text-slate-700 border border-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700 text-[10px] rounded font-bold uppercase tracking-wider">Draft</span>
                                <span v-else-if="data.status === 'pending_approval'" class="px-2 py-0.5 bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-400 dark:border-amber-800 text-[10px] rounded font-bold uppercase tracking-wider">Mng. Persetujuan</span>
                                <span v-else-if="data.status === 'approved'" class="px-2 py-0.5 bg-sky-50 text-sky-700 border border-sky-200 dark:bg-sky-950/50 dark:text-sky-400 dark:border-sky-800 text-[10px] rounded font-bold uppercase tracking-wider">Disetujui</span>
                                <span v-else-if="data.status === 'posted'" class="px-2 py-0.5 bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/50 dark:text-emerald-400 dark:border-emerald-800 text-[10px] rounded font-bold uppercase tracking-wider">Diposting</span>
                                <span v-else-if="data.status === 'cancelled'" class="px-2 py-0.5 bg-rose-50 text-rose-700 border border-rose-200 dark:bg-rose-950/50 dark:text-rose-400 dark:border-rose-800 text-[10px] rounded font-bold uppercase tracking-wider">Dibatalkan</span>
                            </template>
                        </Column>

                        <Column header="Tipe Penanganan" align="center">
                            <template #body="{ data }">
                                <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded" :class="data.return_handling_type === 'deduct_invoice' ? 'bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-950/50 dark:text-indigo-400 dark:border-indigo-800' : 'bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/50 dark:text-amber-400 dark:border-amber-800'">
                                    {{ data.return_handling_type === 'deduct_invoice' ? 'Potong Tagihan' : 'Deposit Klien' }}
                                </span>
                            </template>
                        </Column>

                        <Column field="total_amount" header="Total Nilai Retur" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-black text-rose-600 dark:text-rose-400 font-mono text-sm">{{ formatCurrencyCode(data.total_amount, data.invoice?.currency_code || 'IDR') }}</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 9.5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    <template v-if="props.tab !== 'trashed'">
                                        <TableActionButton :icon="Eye" :href="route('admin.invoice-returns.show', data.return_id)" title="Detail Retur" severity="info" />
                                        <TableActionButton v-if="data.status === 'draft'" :icon="FileEdit" :href="route('admin.invoice-returns.edit', data.return_id)" title="Ubah Draft Retur" severity="warn" />
                                        <TableActionButton v-if="['draft', 'cancelled', 'approved', 'pending_approval'].includes(data.status)" :icon="Trash2" @click="cancelReturn(data.return_id)" title="Hapus Retur (Sampah)" severity="danger" />
                                        <TableActionButton v-if="data.status === 'posted'" :icon="XCircle" @click="cancelReturn(data.return_id)" title="Batalkan Retur" severity="danger" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="Undo2" @click="restoreReturn(data.return_id)" title="Pulihkan" severity="success" />
                                        <TableActionButton :icon="Trash2" @click="forceDeleteReturn(data.return_id)" title="Hapus Permanen" severity="danger" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col gap-1">
                                <span class="font-bold font-mono tracking-wider text-rose-600 dark:text-rose-400 text-xs">{{ item.return_number }}</span>
                                <span class="text-xs text-slate-700 dark:text-slate-300 font-medium">{{ item.client?.client_name }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[9px] font-bold uppercase" :class="item.return_handling_type === 'deduct_invoice' ? 'bg-indigo-50 text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800' : 'bg-amber-50 text-amber-700 dark:bg-amber-950/50 dark:text-amber-400 border border-amber-200 dark:border-amber-800'">
                                {{ item.return_handling_type === 'deduct_invoice' ? 'Potong Tagihan' : 'Deposit Klien' }}
                            </span>
                        </div>
                        <div class="flex justify-between items-center text-xs">
                            <span class="text-slate-500">Total Nilai:</span>
                            <span class="font-black text-rose-600 dark:text-rose-400 font-mono text-sm">{{ formatCurrencyCode(item.total_amount, item.invoice?.currency_code || 'IDR') }}</span>
                        </div>
                        <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <TableActionButton :icon="Eye" :href="route('admin.invoice-returns.show', item.return_id)" title="Detail Retur" severity="info" />
                            <TableActionButton v-if="item.status === 'draft'" :icon="FileEdit" :href="route('admin.invoice-returns.edit', item.return_id)" title="Ubah Draft Retur" severity="warn" />
                            <TableActionButton v-if="['draft', 'cancelled', 'approved', 'pending_approval'].includes(item.status)" :icon="Trash2" @click="cancelReturn(item.return_id)" title="Hapus Retur (Sampah)" severity="danger" />
                            <TableActionButton v-if="item.status === 'posted'" :icon="XCircle" @click="cancelReturn(item.return_id)" title="Batalkan Retur" severity="danger" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>
            <DataTablePaginator :totalRecords="invoiceReturns.total" :rows="invoiceReturns.per_page" :first="(invoiceReturns.current_page - 1) * invoiceReturns.per_page" @page="(e) => router.get(route('admin.invoice-returns.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" />
        </CardWrapper>

        <!-- Confirmation Drawer / Modal using BottomSheet Component (Mobile BottomSheet / Desktop Modal) -->
        <BottomSheet :show="isCancelModalVisible" header="Batalkan Retur Penjualan" maxWidth="30rem" @close="isCancelModalVisible = false">
            <div class="space-y-4">
                <div class="flex items-center gap-3 text-rose-600 dark:text-rose-400">
                    <XCircle class="w-7 h-7 shrink-0" />
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Tindakan ini akan membatalkan retur, menarik kembali stok yang sudah ditambah, dan membalikkan (reverse) jurnal akuntansi terkait.
                    </p>
                </div>

                <form @submit.prevent="submitCancel" id="cancel-form">
                    <TextareaInput 
                        v-model="cancelForm.cancel_reason" 
                        label="Alasan Pembatalan *" 
                        placeholder="Contoh: Salah input barang retur, salah invoice..." 
                        :rows="3"
                        :errorMessage="cancelForm.errors.cancel_reason"
                        required
                    />
                </form>
            </div>

            <template #footer>
                <SecondaryButton type="button" @click="isCancelModalVisible = false" label="Batal" />
                <PrimaryButton 
                    type="submit" 
                    form="cancel-form"
                    label="Konfirmasi Batal" 
                    :icon="XCircle"
                    :isLoading="cancelForm.processing"
                    class="!bg-rose-600 hover:!bg-rose-700 !border-rose-600"
                />
            </template>
        </BottomSheet>

        <!-- BottomSheet Modal Konfirmasi Aksi (Desktop Modal / Mobile Bottom Sheet) -->
        <BottomSheet :show="showConfirmModal" :header="confirmTitle" maxWidth="28rem" @close="showConfirmModal = false">
            <div class="space-y-4">
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    {{ confirmMessage }}
                </p>
            </div>

            <template #footer>
                <SecondaryButton type="button" @click="showConfirmModal = false" label="Batal" />
                <PrimaryButton 
                    type="button" 
                    @click="handleConfirm"
                    label="Konfirmasi"
                    :class="{
                        '!bg-rose-600 hover:!bg-rose-700 !border-rose-600': confirmActionType === 'danger',
                        '!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600': confirmActionType === 'success',
                        '!bg-amber-600 hover:!bg-amber-700 !border-amber-600': confirmActionType === 'warning',
                    }"
                />
            </template>
        </BottomSheet>

    </AuthenticatedLayout>
</template>

