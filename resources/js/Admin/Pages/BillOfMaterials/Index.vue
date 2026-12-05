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
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Badge from '@/Components/Badge.vue';
import Column from 'primevue/column';

import { 
    Search, 
    Plus, 
    FileSpreadsheet, 
    Edit, 
    Trash2, 
    FilterX, 
    CheckCircle2, 
    XCircle,
    Building2,
    Package,
    Boxes,
    Eye,
    Calendar,
    User
} from 'lucide-vue-next';

const props = defineProps({ 
    boms: Object, 
    counts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) } 
});

const search = ref(props.filters?.search || '');
const statusTab = ref(props.filters?.status || 'all');
const sortField = ref(props.filters?.sort_field || 'created_at');
const sortOrder = ref(props.filters?.sort_order || 'desc');
const perPage = ref(props.filters?.per_page || 10);

const tabOptions = computed(() => [
    { label: 'Semua Formula', value: 'all', count: props.counts?.all || 0, icon: FileSpreadsheet },
    { label: 'Draf', value: 'draft', count: props.counts?.draft || 0, icon: FileSpreadsheet },
    { label: 'Menunggu Approval', value: 'waiting_approval', count: props.counts?.waiting_approval || 0, icon: FileSpreadsheet, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Disetujui', value: 'approved', count: props.counts?.approved || 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Aktif', value: 'active', count: props.counts?.active || 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Batal / Void', value: 'inactive', count: props.counts?.inactive || 0, icon: XCircle, badgeColor: 'bg-rose-600 text-white' },
    { label: 'Ditolak', value: 'rejected', count: props.counts?.rejected || 0, icon: XCircle, badgeColor: 'bg-red-600 text-white' }
]);

const updateData = () => {
    router.get(route('admin.bill-of-materials.index'), {
        search: search.value || undefined,
        status: statusTab.value !== 'all' ? statusTab.value : undefined,
        sort_field: sortField.value,
        sort_order: sortOrder.value,
        per_page: perPage.value !== 10 ? perPage.value : undefined
    }, { preserveState: true, replace: true });
};

watch([search, statusTab], throttle(() => {
    updateData();
}, 300));

const clearFilters = () => {
    search.value = '';
    statusTab.value = 'all';
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

// Modal Hapus BOM
const showDeleteModal = ref(false);
const selectedBom = ref(null);
const isDeleting = ref(false);

const confirmDelete = (bom) => {
    selectedBom.value = bom;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!selectedBom.value) return;
    isDeleting.value = true;
    router.delete(route('admin.bill-of-materials.destroy', selectedBom.value.id), {
        onSuccess: () => {
            showDeleteModal.value = false;
            selectedBom.value = null;
            isDeleting.value = false;
        },
        onError: () => {
            isDeleting.value = false;
        }
    });
};

const onPageChange = (event) => {
    const page = event.page + 1;
    perPage.value = event.rows;
    router.get(route('admin.bill-of-materials.index'), {
        page: page,
        search: search.value || undefined,
        status: statusTab.value !== 'all' ? statusTab.value : undefined,
        sort_field: sortField.value,
        sort_order: sortOrder.value,
        per_page: perPage.value !== 10 ? perPage.value : undefined
    }, { preserveState: true, preserveScroll: true });
};

const onSort = (event) => {
    sortField.value = event.sortField;
    sortOrder.value = event.sortOrder === 1 ? 'asc' : 'desc';
    updateData();
};
</script>

<template>
    <Head title="Bill of Materials (BOM)" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Bill of Materials (BOM)" 
            subtitle="Daftar formula komposisi, resep racikan, dan alokasi bahan baku komponen produksi manufaktur."
        >
            <Link v-if="$can('create-boms')" :href="route('admin.bill-of-materials.create')">
                <PrimaryButton :icon="Plus" label="Buat Formula BOM" />
            </Link>
        </PageHeader>

        <div class="space-y-6">
            <!-- 3 SUMMARY METRIC CARDS (RULE 10 DESIGN.MD) -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <!-- Total Formula BOM -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Formula BOM</p>
                        <p class="text-2xl font-bold font-mono text-gray-900 dark:text-white">{{ counts?.all || 0 }}</p>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500">Semua resep terdaftar</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0 shadow-2xs">
                        <FileSpreadsheet :size="20" />
                    </div>
                </div>

                <!-- Formula Aktif -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Formula Aktif</p>
                        <p class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ counts?.active || 0 }}</p>
                        <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium">Siap digunakan produksi</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50 flex items-center justify-center shrink-0 shadow-2xs">
                        <CheckCircle2 :size="20" />
                    </div>
                </div>

                <!-- Formula Dibatalkan / Void -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Formula Batal / Void</p>
                        <p class="text-2xl font-bold font-mono text-rose-600 dark:text-rose-400">{{ counts?.inactive || 0 }}</p>
                        <p class="text-[11px] text-rose-500 dark:text-rose-400 font-medium">Dibatalkan / Void</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 border border-rose-100 dark:border-rose-900/50 flex items-center justify-center shrink-0 shadow-2xs">
                        <XCircle :size="20" />
                    </div>
                </div>
            </div>

            <!-- TABLE SECTION WITH FOLDER TAB COUNTER (RULE 8 DESIGN.MD) -->
            <div>
                <FolderTabCounter 
                    :current="boms.data?.length || 0" 
                    :total="boms.total || 0" 
                    unit="Formula"
                />

                <!-- CONTAINER TABLE WITH HIERARCHICAL TOOLBAR (RULES 4 & 5 DESIGN.MD) -->
                <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none shadow-2xs border border-gray-200/90 dark:border-gray-800 overflow-hidden">
                    
                    <!-- HIERARKI TOOLBAR - BARIS 1: TAB SWITCHER (GLOBAL STATUS FILTER) -->
                    <div class="px-4 py-3 bg-gray-50/70 dark:bg-gray-800/40">
                        <TabSwitcher v-model="statusTab" :options="tabOptions" />
                    </div>

                    <!-- DIVIDER LINE -->
                    <div class="border-t border-gray-200/90 dark:border-gray-800"></div>

                    <!-- HIERARKI TOOLBAR - BARIS 2: SEARCH & ACTION FILTERS -->
                    <div class="p-4 flex flex-col md:flex-row gap-3 items-center justify-between">
                        <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto flex-1">
                            <TextInput 
                                v-model="search" 
                                :leftIcon="Search" 
                                placeholder="Cari nama formula BOM / nama produk..." 
                                class="w-full sm:max-w-md" 
                            />
                            <SecondaryButton 
                                v-if="search || statusTab !== 'all'" 
                                @click="clearFilters" 
                                :icon="FilterX" 
                                label="Reset" 
                                class="!px-3 text-xs shrink-0" 
                            />
                        </div>
                    </div>

                <!-- RESPONSIVE DATA TABLE -->
                <ResponsiveTable :items="boms.data">
                    <template #desktop>
                        <DataTable 
                            :value="boms.data" 
                            dataKey="id" 
                            :paginator="false"
                            hoverableRows
                            @sort="onSort"
                            :sortField="sortField"
                            :sortOrder="sortOrder === 'asc' ? 1 : -1"
                        >
                            <!-- Kolom 1: Formula BOM & Dokumen -->
                            <Column header="Formula BOM & Dokumen" field="name" sortable style="width: 36%">
                                <template #body="{ data }">
                                    <div class="flex items-start gap-2.5 py-1 min-w-0">
                                        <div class="w-8 h-8 rounded-md bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                                            <FileSpreadsheet :size="16" />
                                        </div>
                                        <div class="flex flex-col min-w-0 flex-1">
                                            <!-- Baris 1: Nomor Dokumen BOM -->
                                            <Link 
                                                :href="route('admin.bill-of-materials.show', data.id)" 
                                                class="font-mono font-bold text-sky-600 dark:text-sky-400 hover:underline text-xs tracking-tight truncate block"
                                                :title="data.bom_number || data.name"
                                            >
                                                {{ data.bom_number || data.name }}
                                            </Link>
                                            
                                            <!-- Baris 2: Nama Formula (jika berbeda dari nomor) -->
                                            <span 
                                                v-if="data.name && data.name !== data.bom_number" 
                                                class="font-semibold text-gray-900 dark:text-gray-100 text-xs truncate mt-0.5 block"
                                                :title="data.name"
                                            >
                                                {{ data.name }}
                                            </span>

                                            <!-- Baris 3: Tanggal & Dibuat oleh -->
                                            <div class="flex items-center gap-1.5 text-[11px] text-gray-400 dark:text-gray-500 font-mono mt-0.5 truncate">
                                                <span class="flex items-center gap-1 shrink-0">
                                                    <Calendar :size="11" class="text-gray-400 shrink-0" />
                                                    {{ formatDate(data.bom_date || data.created_at) }}
                                                </span>
                                                <span v-if="data.created_by?.full_name || data.createdBy?.full_name" class="flex items-center gap-1 truncate text-gray-400">
                                                    &bull;
                                                    <User :size="11" class="text-gray-400 shrink-0" />
                                                    <span class="truncate max-w-[120px]">{{ data.created_by?.full_name || data.createdBy?.full_name }}</span>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <!-- Kolom 2: Produk Jadi & Cabang -->
                            <Column header="Produk Jadi & Cabang" field="product_id" style="width: 32%">
                                <template #body="{ data }">
                                    <div class="flex items-start gap-2 py-1 min-w-0">
                                        <Package :size="15" class="text-sky-500 shrink-0 mt-0.5" />
                                        <div class="flex flex-col min-w-0 flex-1">
                                            <!-- Baris 1: Nama Produk Jadi -->
                                            <span 
                                                class="font-semibold text-gray-900 dark:text-gray-100 text-xs truncate block" 
                                                :title="data.product?.product_name"
                                            >
                                                {{ data.product?.product_name || '-' }}
                                            </span>

                                            <!-- Baris 2: Kode SKU Produk -->
                                            <div v-if="data.product?.product_code" class="mt-0.5">
                                                <span class="text-[10px] text-gray-500 dark:text-gray-400 font-mono bg-gray-100 dark:bg-gray-800 px-1.5 py-0.2 rounded border border-gray-200/60 dark:border-gray-700/60 inline-block truncate max-w-full">
                                                    {{ data.product?.product_code }}
                                                </span>
                                            </div>

                                            <!-- Baris 3: Cabang / Lokasi -->
                                            <div class="flex items-center gap-1 text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                                <Building2 :size="11" class="text-gray-400 shrink-0" />
                                                <span class="truncate">{{ data.branch?.name || 'Semua Cabang (Global)' }}</span>
                                            </div>
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <!-- Kolom 3: Komposisi Bahan Baku -->
                            <Column header="Komposisi" headerClass="whitespace-nowrap" class="whitespace-nowrap" style="width: 14%">
                                <template #body="{ data }">
                                    <div class="inline-flex items-center gap-1.5 bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 px-2 py-0.5 rounded text-xs border border-purple-200/70 dark:border-purple-800/70">
                                        <Boxes :size="12" class="text-purple-500 shrink-0" />
                                        <span class="font-bold font-mono text-[11px]">
                                            {{ data.items ? data.items.length : 0 }} Item Bahan
                                        </span>
                                    </div>
                                </template>
                            </Column>

                            <!-- Kolom 4: Status -->
                            <Column header="Status" field="status" align="center" headerClass="text-center whitespace-nowrap" class="text-center whitespace-nowrap" sortable style="width: 10%">
                                <template #body="{ data }">
                                    <Badge v-if="data.status === 'active'" variant="success">Aktif</Badge>
                                    <Badge v-else-if="data.status === 'draft'" variant="secondary">Draf</Badge>
                                    <Badge v-else-if="data.status === 'waiting_approval'" variant="warning">Menunggu</Badge>
                                    <Badge v-else-if="data.status === 'approved'" variant="success">Disetujui</Badge>
                                    <Badge v-else-if="data.status === 'rejected'" variant="danger">Ditolak</Badge>
                                    <Badge v-else-if="data.status === 'inactive' || data.status === 'cancelled'" variant="danger">Batal</Badge>
                                    <Badge v-else variant="secondary">Void</Badge>
                                </template>
                            </Column>

                            <!-- Kolom 5: Aksi -->
                            <Column header="Aksi" align="right" headerClass="text-right whitespace-nowrap" class="text-right whitespace-nowrap" style="width: 8%">
                                <template #body="{ data }">
                                    <div class="flex items-center justify-end gap-1">
                                        <TableActionButton 
                                            v-if="$can('view-boms')" 
                                            :icon="Eye" 
                                            :href="route('admin.bill-of-materials.show', data.id)" 
                                            title="Lihat Formula BOM" 
                                            severity="info" 
                                        />
                                        <TableActionButton 
                                            v-if="['draft', 'rejected'].includes(data.status) && $can('edit-boms')" 
                                            :icon="Edit" 
                                            :href="route('admin.bill-of-materials.edit', data.id)" 
                                            title="Edit Formula BOM" 
                                            severity="warn" 
                                        />
                                        <TableActionButton 
                                            v-if="['inactive', 'cancelled', 'void'].includes(data.status) && $can('delete-boms')" 
                                            :icon="Trash2" 
                                            @click="confirmDelete(data)" 
                                            title="Hapus Formula BOM" 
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
                                    <Link :href="route('admin.bill-of-materials.show', data.id)" class="font-bold text-gray-900 dark:text-white text-sm hover:text-sky-600 dark:hover:text-sky-400">{{ data.bom_number || data.name }}</Link>
                                    <span class="text-[10px] text-gray-400 font-mono">{{ formatDate(data.bom_date || data.created_at) }}</span>
                                </div>
                                <div class="flex gap-1">
                                    <Badge v-if="data.status === 'active'" variant="success">Aktif</Badge>
                                    <Badge v-else-if="data.status === 'draft'" variant="secondary">Draf</Badge>
                                    <Badge v-else-if="data.status === 'waiting_approval'" variant="warning">Menunggu Persetujuan</Badge>
                                    <Badge v-else-if="data.status === 'approved'" variant="success">Disetujui</Badge>
                                    <Badge v-else-if="data.status === 'rejected'" variant="danger">Ditolak</Badge>
                                    <Badge v-else-if="data.status === 'inactive' || data.status === 'cancelled'" variant="danger">Batal</Badge>
                                    <Badge v-else variant="secondary">Void</Badge>
                                </div>
                            </div>

                            <div class="bg-slate-50 dark:bg-slate-800/60 p-3 rounded-md border border-slate-200 dark:border-slate-800 text-xs space-y-2">
                                <div class="flex justify-between items-center">
                                    <span class="text-gray-500">Produk Jadi:</span>
                                    <span class="font-semibold text-gray-800 dark:text-gray-200 text-right">
                                        {{ data.product?.product_name }} ({{ data.product?.product_code || '-' }})
                                    </span>
                                </div>
                                <div class="flex justify-between items-center pt-1.5 border-t border-slate-200 dark:border-slate-700">
                                    <span class="text-gray-500">Cabang / Lokasi:</span>
                                    <span class="font-medium text-gray-700 dark:text-gray-300">
                                        {{ data.branch?.name || 'Semua Cabang (Global)' }}
                                    </span>
                                </div>
                                <div class="flex justify-between items-center pt-1.5 border-t border-slate-200 dark:border-slate-700">
                                    <span class="text-gray-500">Komposisi:</span>
                                    <span class="font-bold text-purple-600 dark:text-purple-400 font-mono">
                                        {{ data.items ? data.items.length : 0 }} Item Bahan Baku
                                    </span>
                                </div>
                            </div>

                            <div class="flex justify-end gap-2 pt-2 border-t border-gray-150 dark:border-gray-800">
                                <SecondaryButton 
                                    v-if="$can('view-boms')" 
                                    :icon="Eye" 
                                    label="Lihat" 
                                    :href="route('admin.bill-of-materials.show', data.id)" 
                                    class="!text-xs flex-1 justify-center" 
                                />
                                <SecondaryButton 
                                    v-if="['draft', 'rejected'].includes(data.status) && $can('edit-boms')" 
                                    :icon="Edit" 
                                    label="Edit" 
                                    :href="route('admin.bill-of-materials.edit', data.id)" 
                                    class="!text-xs flex-1 justify-center" 
                                />
                                <SecondaryButton 
                                    v-if="$can('delete-boms')" 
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
                    v-if="boms.total > boms.per_page"
                    :totalRecords="boms.total" 
                    :rows="boms.per_page" 
                    :first="(boms.current_page - 1) * boms.per_page" 
                    @page="onPageChange" 
                />
            </div>
        </div>
        </div>

        <!-- BOTTOM SHEET KONFIRMASI HAPUS (RULE 4 DESIGN.MD) -->
        <BottomSheet 
            :show="showDeleteModal" 
            header="Hapus Formula BOM" 
            maxWidth="30rem" 
            @close="showDeleteModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-rose-600 dark:text-rose-400">
                    <div class="w-10 h-10 rounded-full bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Formula Bill of Material?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini tidak dapat dibatalkan.</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Apakah Anda yakin ingin menghapus formula BOM <strong>"{{ selectedBom?.name }}"</strong>? Resep racikan bahan baku yang terdaftar di dalamnya akan terhapus.
                </p>

                <div class="flex justify-end gap-3 border-t border-gray-150 dark:border-gray-800 pt-4">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" :disabled="isDeleting" type="button" />
                    <PrimaryButton @click="executeDelete" :icon="Trash2" label="Ya, Hapus Formula" severity="danger" :isLoading="isDeleting" />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
