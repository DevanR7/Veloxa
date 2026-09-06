<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Search, Plus, Eye, Edit, PackageCheck, Calendar, CheckCircle2 } from 'lucide-vue-next';
import { debounce } from 'lodash';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import TableActionButton from '@/Components/UI/TableActionButton.vue';

const props = defineProps({
    grns: Object,
    filters: Object,
    counts: Object,
    suppliers: Array,
});

const search = ref(props.filters.search || '');
const currentStatus = ref(props.filters.status || '');
const sort = ref(props.filters.sort || 'terbaru');
const date = ref(props.filters.date || 'all');
const supplier_id = ref(props.filters.supplier_id || '');

const statusOptions = [
    { label: `Semua (${props.counts.all})`, value: '' },
    { label: `Draft (${props.counts.draft})`, value: 'draft' },
    { label: `Approved (${props.counts.approved})`, value: 'approved' },
];

const sortOptions = [
    { label: 'Urutan: Terbaru', value: 'terbaru' },
    { label: 'Urutan: Terlama', value: 'terlama' },
    { label: 'Supplier: A - Z', value: 'supplier_az' },
    { label: 'Supplier: Z - A', value: 'supplier_za' },
];

const dateOptions = [
    { label: 'Tanggal: Semua Waktu', value: 'all' },
    { label: 'Tanggal: Hari Ini', value: 'today' },
    { label: 'Tanggal: Minggu Ini', value: 'this_week' },
    { label: 'Tanggal: Bulan Ini', value: 'this_month' },
    { label: 'Tanggal: Bulan Lalu', value: 'last_month' },
    { label: 'Tanggal: Tahun Ini', value: 'this_year' },
];

const supplierOptions = [
    { label: 'Semua Supplier', value: '' },
    ...props.suppliers.map(s => ({ label: s.name, value: s.supplier_id }))
];

const fetchGRNs = () => {
    router.get(route('admin.goods-receipt-notes.index'), {
        search: search.value,
        status: currentStatus.value,
        sort: sort.value,
        date: date.value,
        supplier_id: supplier_id.value,
    }, { preserveState: true, replace: true });
};

watch(search, debounce(fetchGRNs, 300));
watch([currentStatus, sort, date, supplier_id], fetchGRNs);

const formatDate = (val) => new Date(val).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const getStatusClasses = (status) => {
    switch (status) {
        case 'draft': return 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-slate-900/20';
        case 'approved': return 'bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-900/20';
        default: return 'bg-slate-50 text-slate-600 border-slate-200 dark:bg-slate-900/20';
    }
};

const getStatusLabel = (status) => {
    switch (status) {
        case 'draft': return 'Draft';
        case 'approved': return 'Diterima & Disetujui';
        default: return status.toUpperCase();
    }
};
</script>

<template>
    <Head title="Penerimaan Barang (GRN)" />

    <AuthenticatedLayout>
        <PageHeader title="Penerimaan Barang (GRN)" subtitle="Catat barang yang diterima dari supplier.">
            <Link :href="route('admin.goods-receipt-notes.create')">
                <PrimaryButton :icon="Plus" label="Terima Barang" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <!-- Filter Section Sesuai Aturan design.md (Hierarki Filter & TabSwitcher) -->
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-lg">
                <!-- Baris Atas: TabSwitcher (Filter Cakupan Status Global) -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <TabSwitcher v-model="currentStatus" :options="statusOptions" />
                    <div class="text-xs text-gray-500 dark:text-gray-400 hidden sm:block">
                        <span>{{ grns?.total || 0 }} penerimaan ditemukan</span>
                    </div>
                </div>
                
                <!-- Baris Bawah: Conditional & Advanced Filters (Dengan Divider) -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 pt-3 border-t border-gray-200/70 dark:border-gray-800">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari GRN / Ref / PO / Supplier..." />
                    <SelectInput v-model="supplier_id" :options="supplierOptions" placeholder="Filter Supplier" :filter="true" />
                    <SelectInput v-model="date" :options="dateOptions" :filter="false" />
                    <SelectInput v-model="sort" :options="sortOptions" :filter="false" />
                </div>
            </div>

            <!-- Tabel Data -->
            <ResponsiveTable :items="grns.data">
                <template #desktop>
                    <DataTable :value="grns.data" dataKey="grn_id" :paginator="false" hoverableRows class="p-datatable-sm w-full">
                        <template #empty>
                            <div class="p-8 text-center flex flex-col items-center justify-center">
                                <PackageCheck class="w-12 h-12 text-gray-300 dark:text-gray-600 mb-3" />
                                <span class="text-gray-500 font-medium">Belum ada data penerimaan barang.</span>
                            </div>
                        </template>

                        <Column field="grn_number" header="No. GRN & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-black text-gray-900 dark:text-white font-mono tracking-wider">{{ data.grn_number }}</span>
                                    <span class="text-xs text-gray-500 flex items-center gap-1">
                                        <Calendar class="w-3 h-3" /> {{ formatDate(data.receipt_date) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column field="supplier.name" header="Supplier & Referensi" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-bold text-gray-900 dark:text-white">{{ data.supplier?.name || '-' }}</span>
                                    <span class="text-xs text-gray-500 truncate max-w-[200px]" :title="data.reference_number">
                                        Ref: {{ data.reference_number || '-' }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column field="purchaseOrder.po_number" header="Dari PO">
                            <template #body="{ data }">
                                <span class="font-mono text-sm text-primary">{{ data.purchase_order?.po_number || '-' }}</span>
                            </template>
                        </Column>

                        <Column field="status" header="Status" align="center" sortable>
                            <template #body="{ data }">
                                <span class="text-[10px] border px-2 py-0.5 rounded font-bold uppercase tracking-wider flex items-center gap-1 w-max mx-auto" :class="getStatusClasses(data.status)">
                                    <CheckCircle2 v-if="data.status === 'approved'" class="w-3 h-3" />
                                    {{ getStatusLabel(data.status) }}
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <TableActionButton :icon="Eye" :href="route('admin.goods-receipt-notes.show', data.grn_id)" title="Detail" severity="info" />
                                    <TableActionButton v-if="data.status === 'draft'" :icon="Edit" :href="route('admin.goods-receipt-notes.edit', data.grn_id)" title="Ubah" severity="warn" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <!-- Mobile View -->
                <template #mobile="{ item }">
                    <div class="flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div>
                                <h4 class="font-black text-gray-900 dark:text-white font-mono">{{ item.grn_number }}</h4>
                                <div class="text-xs text-gray-500 flex items-center gap-1 mt-1">
                                    <Calendar class="w-3 h-3" /> {{ formatDate(item.receipt_date) }}
                                </div>
                            </div>
                            <span class="text-[10px] border px-2 py-0.5 rounded font-bold uppercase tracking-wider flex items-center gap-1" :class="getStatusClasses(item.status)">
                                <CheckCircle2 v-if="item.status === 'approved'" class="w-3 h-3" />
                                {{ getStatusLabel(item.status) }}
                            </span>
                        </div>
                        <div class="flex justify-between items-end border-t border-gray-100 dark:border-gray-800 pt-3">
                            <div class="flex flex-col">
                                <span class="text-xs text-gray-500">Supplier</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ item.supplier?.name || '-' }}</span>
                            </div>
                            <div class="flex flex-col items-end">
                                <span class="text-xs text-gray-500">No. PO</span>
                                <span class="font-mono text-sm text-primary">{{ item.purchase_order?.po_number || '-' }}</span>
                            </div>
                        </div>
                        <div class="flex gap-2 w-full mt-2">
                            <Link :href="route('admin.goods-receipt-notes.show', item.grn_id)" class="flex-1">
                                <PrimaryButton :icon="Eye" label="Detail" class="w-full justify-center" />
                            </Link>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Pagination Wrapper -->
            <div class="px-4 py-3 border-t border-gray-100 dark:border-gray-800">
                <div class="flex items-center justify-between">
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        Menampilkan {{ grns.from || 0 }} - {{ grns.to || 0 }} dari {{ grns.total }}
                    </span>
                    <div class="flex gap-1" v-if="grns.links.length > 3">
                        <Link v-for="(link, i) in grns.links" :key="i"
                              :href="link.url || ''"
                              class="px-3 py-1 text-sm rounded-md transition-colors"
                              :class="[
                                  link.active ? 'bg-primary text-white font-bold shadow-sm' : 'text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-800',
                                  !link.url ? 'opacity-50 cursor-not-allowed hover:bg-transparent' : ''
                              ]"
                              v-html="link.label">
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
