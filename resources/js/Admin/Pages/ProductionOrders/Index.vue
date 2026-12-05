<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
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
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import Badge from '@/Components/Badge.vue';
import Column from 'primevue/column';

import { 
    Search, 
    Plus, 
    Eye, 
    Edit, 
    Trash2, 
    FilterX, 
    ClipboardList, 
    Clock, 
    CheckCircle2, 
    XCircle, 
    PlayCircle, 
    FileEdit,
    Building2,
    Package,
    Calendar,
    User,
    Layers
} from 'lucide-vue-next';

const props = defineProps({ 
    orders: Object, 
    counts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) } 
});

const search = ref(props.filters?.search || '');
const activeTab = ref(props.filters?.tab || 'all');
const sortField = ref(props.filters?.sort_field || 'created_at');
const sortOrder = ref(props.filters?.sort_order || 'desc');
const perPage = ref(props.filters?.per_page || 10);

const tabOptions = computed(() => [
    { label: 'Semua SPK', value: 'all', count: props.counts?.all || 0, icon: ClipboardList },
    { label: 'Draf', value: 'draft', count: props.counts?.draft || 0, icon: FileEdit, badgeColor: 'bg-slate-600 text-white' },
    { label: 'Menunggu Approval', value: 'waiting_approval', count: props.counts?.waiting_approval || 0, icon: Clock, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Disetujui', value: 'approved', count: props.counts?.approved || 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Sedang Berjalan', value: 'in_progress', count: props.counts?.in_progress || 0, icon: PlayCircle, badgeColor: 'bg-sky-600 text-white' },
    { label: 'Selesai', value: 'completed', count: props.counts?.completed || 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Ditolak', value: 'rejected', count: props.counts?.rejected || 0, icon: XCircle, badgeColor: 'bg-rose-600 text-white' },
    { label: 'Batal / Void', value: 'cancelled', count: props.counts?.cancelled || 0, icon: XCircle, badgeColor: 'bg-rose-600 text-white' },
]);

watch([search, activeTab], throttle(([s, tab]) => {
    router.get(route('admin.production-orders.index'), { 
        search: s || undefined, 
        tab: tab !== 'all' ? tab : undefined,
        sort_field: sortField.value,
        sort_order: sortOrder.value,
        per_page: perPage.value !== 10 ? perPage.value : undefined
    }, { preserveState: true, replace: true });
}, 300));

const clearFilters = () => {
    search.value = '';
    activeTab.value = 'all';
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const formatNumber = (val) => {
    return Number(val || 0).toLocaleString('id-ID', { maximumFractionDigits: 2 });
};

// Modal Hapus SPK
const showDeleteModal = ref(false);
const selectedOrder = ref(null);
const isDeleting = ref(false);

const confirmDelete = (order) => {
    selectedOrder.value = order;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!selectedOrder.value || isDeleting.value) return;
    isDeleting.value = true;
    router.delete(route('admin.production-orders.destroy', selectedOrder.value.id), {
        onSuccess: () => {
            showDeleteModal.value = false;
            selectedOrder.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        }
    });
};

const onPageChange = (event) => {
    const page = event.page + 1;
    perPage.value = event.rows;
    router.get(route('admin.production-orders.index'), {
        page: page,
        search: search.value || undefined,
        tab: activeTab.value !== 'all' ? activeTab.value : undefined,
        sort_field: sortField.value,
        sort_order: sortOrder.value,
        per_page: perPage.value !== 10 ? perPage.value : undefined
    }, { preserveState: true, preserveScroll: true });
};

const onSort = (event) => {
    sortField.value = event.sortField;
    sortOrder.value = event.sortOrder === 1 ? 'asc' : 'desc';
    router.get(route('admin.production-orders.index'), { 
        search: search.value || undefined, 
        tab: activeTab.value !== 'all' ? activeTab.value : undefined,
        sort_field: sortField.value,
        sort_order: sortOrder.value,
        per_page: perPage.value !== 10 ? perPage.value : undefined
    }, { preserveState: true, replace: true });
};
</script>

<template>
    <Head title="Perintah Produksi (Production Orders)" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Perintah Produksi (Production Orders)" 
            subtitle="Kelola alur kerja SPK manufaktur, jadwal produksi, penggunaan bahan baku, dan konversi barang jadi."
        >
            <Link v-if="$can('create-production-orders')" :href="route('admin.production-orders.create')">
                <PrimaryButton :icon="Plus" label="Buat SPK Produksi" />
            </Link>
        </PageHeader>

        <div class="space-y-6">
            <!-- 4 SUMMARY METRIC CARDS (ERP ANALYTICS) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Total SPK Produksi -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total SPK Produksi</p>
                        <p class="text-2xl font-bold font-mono text-gray-900 dark:text-white">{{ counts?.all || 0 }}</p>
                        <p class="text-[11px] text-gray-400">Semua riwayat pesanan</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0 shadow-2xs">
                        <ClipboardList :size="20" />
                    </div>
                </div>

                <!-- Draf / Rencana -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Draf / Menunggu</p>
                        <p class="text-2xl font-bold font-mono text-amber-600 dark:text-amber-400">{{ (counts?.draft || 0) + (counts?.waiting_approval || 0) }}</p>
                        <p class="text-[11px] text-amber-500 font-medium">Perlu verifikasi & SPK</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-900/50 flex items-center justify-center shrink-0 shadow-2xs">
                        <Clock :size="20" />
                    </div>
                </div>

                <!-- Sedang Berjalan -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Sedang Berjalan</p>
                        <p class="text-2xl font-bold font-mono text-sky-600 dark:text-sky-400">{{ counts?.in_progress || 0 }}</p>
                        <p class="text-[11px] text-sky-500 font-medium">Dalam proses manufaktur</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0 shadow-2xs">
                        <PlayCircle :size="20" />
                    </div>
                </div>

                <!-- Selesai Diproduksi -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Selesai (Completed)</p>
                        <p class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ counts?.completed || 0 }}</p>
                        <p class="text-[11px] text-emerald-500 font-medium">Stok barang jadi bertambah</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50 flex items-center justify-center shrink-0 shadow-2xs">
                        <CheckCircle2 :size="20" />
                    </div>
                </div>
            </div>

            <!-- TABLE SECTION WITH FLUSH FOLDER TAB COUNTER -->
            <div>
                <!-- TAB COUNTER FLUSH (RULE 8 DESIGN.MD) -->
                <div class="flex justify-end -mb-px relative z-10">
                    <FolderTabCounter 
                        :current="orders.data?.length || 0" 
                        :total="orders.total || 0" 
                        unit="SPK" 
                    />
                </div>

                <!-- CONTAINER TABLE WITH HIERARCHICAL TOOLBAR (RULES 4 & 5 DESIGN.MD) -->
                <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none shadow-2xs border border-gray-200/90 dark:border-gray-800 overflow-hidden">
                    
                    <!-- HIERARKI TOOLBAR - BARIS 1: TAB SWITCHER (GLOBAL STATUS FILTER) -->
                    <div class="px-4 py-3 bg-gray-50/70 dark:bg-gray-800/40">
                        <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    </div>

                    <!-- DIVIDER LINE -->
                    <div class="border-t border-gray-200 dark:border-gray-800"></div>

                    <!-- HIERARKI TOOLBAR - BARIS 2: SEARCH & ACTION FILTERS -->
                    <div class="p-4 flex flex-col md:flex-row gap-3 items-center justify-between">
                        <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto flex-1">
                            <TextInput 
                                v-model="search" 
                                :leftIcon="Search" 
                                placeholder="Cari No. SPK / nama produk..." 
                                class="w-full sm:max-w-md" 
                            />
                            <SecondaryButton 
                                v-if="search || activeTab !== 'all'" 
                                @click="clearFilters" 
                                :icon="FilterX" 
                                label="Reset" 
                                class="!px-3 text-xs shrink-0" 
                            />
                        </div>
                    </div>

                <!-- RESPONSIVE DATA TABLE -->
                <ResponsiveTable :items="orders.data">
                    <template #desktop>
                        <DataTable 
                            :value="orders.data" 
                            dataKey="id" 
                            :paginator="false"
                            hoverableRows
                            @sort="onSort"
                            :sortField="sortField"
                            :sortOrder="sortOrder === 'asc' ? 1 : -1"
                        >
                            <!-- Kolom 1: No. SPK & Produk Jadi -->
                            <Column header="No. SPK & Produk Jadi" field="po_number" sortable style="width: 35%">
                                <template #body="{ data }">
                                    <div class="flex items-start gap-2.5 py-1 min-w-0">
                                        <div class="w-8 h-8 rounded-md bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                                            <ClipboardList :size="16" />
                                        </div>
                                        <div class="flex flex-col min-w-0 flex-1">
                                            <!-- Baris 1: No SPK & Target Qty -->
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <Link 
                                                    :href="route('admin.production-orders.show', data.id)" 
                                                    class="font-mono font-bold text-sky-600 dark:text-sky-400 hover:underline text-xs tracking-tight"
                                                >
                                                    {{ data.po_number }}
                                                </Link>
                                                <span class="inline-flex items-center px-1.5 py-0.2 rounded text-[10px] font-bold font-mono bg-sky-50 text-sky-700 dark:bg-sky-900/30 dark:text-sky-300 border border-sky-200/60 dark:border-sky-800/60">
                                                    Target: {{ formatNumber(data.quantity) }} {{ data.product?.unit?.name || 'Unit' }}
                                                </span>
                                            </div>
                                            <!-- Baris 2: Nama Produk Jadi -->
                                            <span class="font-medium text-gray-900 dark:text-gray-100 text-xs truncate mt-0.5 block" :title="data.product?.product_name">
                                                {{ data.product?.product_name || '-' }}
                                            </span>
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <!-- Kolom 2: Formula BOM & Cabang/Pabrik -->
                            <Column header="Formula BOM & Pabrik" style="width: 25%">
                                <template #body="{ data }">
                                    <div class="flex flex-col gap-1 py-1 min-w-0">
                                        <div v-if="data.bill_of_material" class="inline-flex items-center gap-1.5 bg-purple-50 dark:bg-purple-950/30 text-purple-700 dark:text-purple-300 px-2 py-0.5 rounded text-xs border border-purple-200/70 dark:border-purple-800/70 w-fit max-w-full">
                                            <Layers :size="12" class="text-purple-500 shrink-0" />
                                            <span class="font-medium truncate text-[11px]" :title="data.bill_of_material.name">{{ data.bill_of_material.name }}</span>
                                        </div>
                                        <span v-else class="text-[11px] text-gray-400 italic">Formula Manual</span>

                                        <div class="flex items-center gap-1 text-[11px] text-gray-500 dark:text-gray-400 truncate">
                                            <Building2 :size="11" class="text-gray-400 shrink-0" />
                                            <span class="truncate" :title="data.branch?.name || 'Kantor Pusat (HQ)'">
                                                {{ data.branch?.name || 'Kantor Pusat (HQ)' }}
                                            </span>
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <!-- Kolom 3: Jadwal & Pembuat -->
                            <Column header="Jadwal & Dibuat" field="start_date" sortable style="width: 20%">
                                <template #body="{ data }">
                                    <div class="flex flex-col gap-0.5 py-1 text-xs font-mono">
                                        <div class="flex items-center gap-1 text-gray-700 dark:text-gray-300 text-[11px]">
                                            <Calendar :size="11" class="text-gray-400 shrink-0" />
                                            <span>Mulai: <strong>{{ formatDate(data.start_date) }}</strong></span>
                                        </div>
                                        <div class="text-[11px] text-gray-400 flex items-center gap-1 truncate">
                                            <User :size="11" class="text-gray-400 shrink-0" />
                                            <span class="truncate">{{ data.created_by?.full_name || data.createdBy?.full_name || data.created_by?.username || data.createdBy?.username || 'Admin' }} &bull; {{ formatDate(data.created_at) }}</span>
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <!-- Kolom 4: Status -->
                            <Column header="Status" field="status" align="center" headerClass="text-center whitespace-nowrap" class="text-center whitespace-nowrap" sortable style="width: 12%">
                                <template #body="{ data }">
                                    <Badge v-if="data.status === 'draft'" variant="secondary">Draf</Badge>
                                    <Badge v-else-if="data.status === 'waiting_approval'" variant="warning">Menunggu</Badge>
                                    <Badge v-else-if="data.status === 'approved'" variant="success">Disetujui</Badge>
                                    <Badge v-else-if="data.status === 'in_progress'" variant="info">Berjalan</Badge>
                                    <Badge v-else-if="data.status === 'completed'" variant="success">Selesai</Badge>
                                    <Badge v-else-if="data.status === 'rejected'" variant="danger">Ditolak</Badge>
                                    <Badge v-else-if="data.status === 'cancelled'" variant="danger">Batal</Badge>
                                    <Badge v-else variant="secondary">Void</Badge>
                                </template>
                            </Column>

                            <!-- Kolom 5: Aksi -->
                            <Column header="Aksi" align="right" headerClass="text-right whitespace-nowrap" class="text-right whitespace-nowrap" style="width: 8%">
                                <template #body="{ data }">
                                    <div class="flex items-center justify-end gap-1">
                                        <TableActionButton 
                                            :icon="Eye" 
                                            :href="route('admin.production-orders.show', data.id)" 
                                            title="Lihat Detail SPK" 
                                            severity="info" 
                                        />
                                        <TableActionButton 
                                            v-if="data.status === 'draft' && $can('edit-production-orders')" 
                                            :icon="Edit" 
                                            :href="route('admin.production-orders.edit', data.id)" 
                                            title="Edit Draf SPK" 
                                            severity="warn" 
                                        />
                                        <TableActionButton 
                                            v-if="['cancelled', 'void'].includes(data.status) && $can('delete-production-orders')" 
                                            :icon="Trash2" 
                                            @click="confirmDelete(data)" 
                                            title="Hapus SPK" 
                                            severity="danger" 
                                        />
                                    </div>
                                </template>
                            </Column>
                        </DataTable>
                    </template>

                    <!-- MOBILE CARD LAYOUT -->
                    <template #mobile="{ item: data }">
                        <div class="p-4 flex flex-col gap-3">
                            <div class="flex justify-between items-start">
                                <div class="flex flex-col">
                                    <Link 
                                        :href="route('admin.production-orders.show', data.id)" 
                                        class="font-mono font-bold text-sky-600 dark:text-sky-400 text-sm"
                                    >
                                        {{ data.po_number }}
                                    </Link>
                                    <span class="text-[10px] text-gray-400 font-mono">{{ formatDate(data.created_at) }}</span>
                                </div>
                                <Badge v-if="data.status === 'draft'" variant="secondary">Draf</Badge>
                                <Badge v-else-if="data.status === 'waiting_approval'" variant="warning">Menunggu Approval</Badge>
                                <Badge v-else-if="data.status === 'approved'" variant="success">Disetujui</Badge>
                                <Badge v-else-if="data.status === 'in_progress'" variant="info">Berjalan</Badge>
                                <Badge v-else-if="data.status === 'completed'" variant="success">Selesai</Badge>
                                <Badge v-else-if="data.status === 'rejected'" variant="danger">Ditolak</Badge>
                                <Badge v-else-if="data.status === 'cancelled'" variant="danger">Batal</Badge>
                                <Badge v-else variant="secondary">Void</Badge>
                            </div>

                            <div class="bg-slate-50 dark:bg-slate-800/60 p-3 rounded-md border border-slate-200 dark:border-slate-800 text-xs space-y-2">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-500">Produk Target:</span>
                                    <span class="font-bold text-gray-800 dark:text-gray-200 text-right">
                                        {{ data.product?.product_name }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center pt-1.5 border-t border-slate-200 dark:border-slate-700">
                                    <span class="text-gray-500">Target Jumlah:</span>
                                    <span class="font-semibold text-sky-600 dark:text-sky-400 font-mono">
                                        {{ formatNumber(data.quantity) }} {{ data.product?.unit?.name || 'Unit' }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center pt-1.5 border-t border-slate-200 dark:border-slate-700">
                                    <span class="text-gray-500">Cabang / Pabrik:</span>
                                    <span class="font-medium text-gray-700 dark:text-gray-300">
                                        {{ data.branch?.name || 'Kantor Pusat (HQ)' }}
                                    </span>
                                </div>
                            </div>

                            <div class="flex justify-end gap-2 pt-2 border-t border-gray-150 dark:border-gray-800">
                                <SecondaryButton 
                                    :icon="Eye" 
                                    label="Detail" 
                                    :href="route('admin.production-orders.show', data.id)" 
                                    class="!text-xs flex-1 justify-center" 
                                />
                                <SecondaryButton 
                                    v-if="data.status === 'draft' && $can('edit-production-orders')" 
                                    :icon="Edit" 
                                    label="Edit" 
                                    :href="route('admin.production-orders.edit', data.id)" 
                                    class="!text-xs flex-1 justify-center" 
                                />
                                <SecondaryButton 
                                    v-if="data.status !== 'completed' && $can('delete-production-orders')" 
                                    :icon="Trash2" 
                                    label="Hapus" 
                                    @click="confirmDelete(data)" 
                                    class="!text-xs !text-red-600 !border-red-200 hover:!bg-red-50 flex-1 justify-center" 
                                />
                            </div>
                        </div>
                    </template>
                </ResponsiveTable>

                <!-- PAGINATOR -->
                <DataTablePaginator 
                    v-if="orders.total > orders.per_page"
                    :totalRecords="orders.total" 
                    :rows="orders.per_page" 
                    :first="(orders.current_page - 1) * orders.per_page" 
                    @page="onPageChange" 
                />
            </div>
        </div>
    </div>

        <!-- BOTTOM SHEET KONFIRMASI HAPUS -->
        <BottomSheet 
            :show="showDeleteModal" 
            header="Hapus Perintah Produksi" 
            maxWidth="30rem" 
            @close="showDeleteModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-rose-600 dark:text-rose-400">
                    <div class="w-10 h-10 rounded-md bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center shrink-0 shadow-2xs">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Surat Perintah Kerja (SPK)?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini tidak dapat dibatalkan.</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Apakah Anda yakin ingin menghapus SPK Produksi <strong>"{{ selectedOrder?.po_number }}"</strong>?
                </p>

                <div class="flex justify-end gap-3 border-t border-gray-150 dark:border-gray-800 pt-4">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" type="button" :disabled="isDeleting" />
                    <PrimaryButton @click="executeDelete" :icon="Trash2" label="Ya, Hapus SPK" severity="danger" :loading="isDeleting" :disabled="isDeleting" />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
