<script setup>
import { ref, watch } from 'vue';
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
import Column from 'primevue/column';

import { 
    Ruler, Search, Plus, Archive, Edit, RotateCcw, 
    Trash2, AlertTriangle, AlertCircle, CheckCircle2 
} from 'lucide-vue-next';

const props = defineProps({
    units: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');
const isTrash = ref(props.filters.status === 'trash');

const tabOptions = [
    { label: 'Satuan Aktif', value: false, icon: Ruler },
    { label: 'Arsip (Nonaktif)', value: true, icon: Archive }
];

watch(search, throttle((value) => {
    router.get(route('admin.units.index'), { 
        search: value, 
        status: isTrash.value ? 'trash' : null 
    }, { preserveState: true, replace: true });
}, 300));

watch(isTrash, (newValue) => {
    router.get(route('admin.units.index'), { status: newValue ? 'trash' : null, search: search.value }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.units.index'), {
        page: event.page + 1,
        per_page: event.rows,
        search: search.value,
        status: isTrash.value ? 'trash' : null
    }, { preserveState: true, preserveScroll: true });
};

// Archive Modal State (Rule 7: Amber Warning)
const showArchiveModal = ref(false);
const unitToArchive = ref(null);
const isArchiving = ref(false);

const requestArchive = (unit) => {
    unitToArchive.value = unit;
    showArchiveModal.value = true;
};

const executeArchive = () => {
    if (!unitToArchive.value) return;
    isArchiving.value = true;
    router.delete(route('admin.units.destroy', unitToArchive.value.unit_id), {
        preserveScroll: true,
        onSuccess: () => {
            showArchiveModal.value = false;
            unitToArchive.value = null;
        },
        onFinish: () => {
            isArchiving.value = false;
        }
    });
};

// Restore Modal State (Rule 7: Emerald Success)
const showRestoreModal = ref(false);
const unitToRestore = ref(null);
const isRestoring = ref(false);

const requestRestore = (unit) => {
    unitToRestore.value = unit;
    showRestoreModal.value = true;
};

const executeRestore = () => {
    if (!unitToRestore.value) return;
    isRestoring.value = true;
    router.patch(route('admin.units.restore', unitToRestore.value.unit_id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            showRestoreModal.value = false;
            unitToRestore.value = null;
        },
        onFinish: () => {
            isRestoring.value = false;
        }
    });
};

// Force Delete Modal State (Rule 7: Red Danger)
const showForceDeleteModal = ref(false);
const unitToForceDelete = ref(null);
const isForceDeleting = ref(false);

const requestForceDelete = (unit) => {
    unitToForceDelete.value = unit;
    showForceDeleteModal.value = true;
};

const executeForceDelete = () => {
    if (!unitToForceDelete.value) return;
    isForceDeleting.value = true;
    router.delete(route('admin.units.forceDelete', unitToForceDelete.value.unit_id), {
        preserveScroll: true,
        onSuccess: () => {
            showForceDeleteModal.value = false;
            unitToForceDelete.value = null;
        },
        onFinish: () => {
            isForceDeleting.value = false;
        }
    });
};
</script>

<template>
    <Head title="Manajemen Satuan" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Satuan" subtitle="Kelola unit pengukuran produk (contoh: Pcs, Kg, Box, Liter).">
            <Link :href="route('admin.units.create')" v-if="!isTrash">
                <PrimaryButton :icon="Plus" label="Tambah Satuan" />
            </Link>
        </PageHeader>

        <!-- Jendolan Folder Tab: Indikator Data (Melandai di Kiri, Rata Kanan) -->
        <FolderTabCounter 
            v-if="units"
            :current="units.data?.length || 0" 
            :total="units.total || 0" 
            label="Satuan" 
        />

        <!-- Container Utama Modern Classic ERP -->
        <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border border-gray-200/90 dark:border-gray-800 shadow-xs relative">
            <!-- Filter Toolbar (Normal/Lama) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-tl-md space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <TabSwitcher v-model="isTrash" :options="tabOptions" />
                </div>

                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>

                <div class="flex items-center justify-between gap-4">
                    <div class="w-full sm:w-80">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama satuan..." />
                    </div>
                </div>
            </div>

            <ResponsiveTable :items="units.data">
                <template #desktop>
                    <DataTable :value="units.data" dataKey="unit_id" :paginator="false" hoverableRows>
                        
                        <Column field="name" header="Nama Satuan" sortable>
                            <template #body="{ data }">
                                <span class="font-bold text-gray-900 dark:text-gray-100 text-sm">{{ data.name }}</span>
                            </template>
                        </Column>

                        <Column field="is_active" header="Status" style="width: 12rem">
                            <template #body="{ data }">
                                <span v-if="data.is_active" class="px-2.5 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-400 dark:border-emerald-800">Aktif</span>
                                <span v-else class="px-2.5 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700">Nonaktif</span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <template v-if="!isTrash">
                                        <TableActionButton :icon="Edit" :href="route('admin.units.edit', data.unit_id)" title="Edit" severity="secondary" />
                                        <TableActionButton :icon="Archive" @click="requestArchive(data)" title="Arsipkan Satuan" severity="warn" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RotateCcw" @click="requestRestore(data)" title="Pulihkan Satuan" severity="success" />
                                        <TableActionButton :icon="Trash2" @click="requestForceDelete(data)" title="Hapus Permanen" severity="danger" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                        
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-center">
                            <span class="font-bold text-gray-900 dark:text-gray-100 text-sm">{{ data.name }}</span>
                            <span v-if="data.is_active" class="px-2 py-0.5 rounded border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-emerald-50 text-emerald-600 border-emerald-200">Aktif</span>
                            <span v-else class="px-2 py-0.5 rounded border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200">Nonaktif</span>
                        </div>
                        <div class="flex justify-end gap-1.5 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="!isTrash">
                                <TableActionButton :icon="Edit" :href="route('admin.units.edit', data.unit_id)" title="Edit" severity="secondary" />
                                <TableActionButton :icon="Archive" @click="requestArchive(data)" title="Arsipkan" severity="warn" />
                            </template>
                            <template v-else>
                                <TableActionButton :icon="RotateCcw" @click="requestRestore(data)" title="Pulihkan" severity="success" />
                                <TableActionButton :icon="Trash2" @click="requestForceDelete(data)" title="Hapus Permanen" severity="danger" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="units.total" :rows="units.per_page" :first="(units.current_page - 1) * units.per_page" @page="onPageChange" />
        </div>

        <!-- MODAL KONFIRMASI ARSIP (Rule 7: Amber Warning Dialog) -->
        <BottomSheet 
            :show="showArchiveModal" 
            header="Konfirmasi Arsipkan Satuan" 
            maxWidth="28rem" 
            @close="showArchiveModal = false"
        >
            <div class="p-5 space-y-4">
                <div class="flex items-center gap-3 text-amber-600 dark:text-amber-400">
                    <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center shrink-0">
                        <Archive :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Arsipkan Satuan?</h4>
                        <p class="text-xs text-gray-500">Satuan tidak dapat dipilih saat menambah produk baru</p>
                    </div>
                </div>

                <div class="p-3.5 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 rounded-md text-xs text-amber-800 dark:text-amber-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertCircle :size="14" class="shrink-0" />
                        Dampak Arsip:
                    </p>
                    <p>
                        Satuan <strong>"{{ unitToArchive?.name }}"</strong> akan dinonaktifkan. Produk yang sudah menggunakan satuan ini tidak akan rusak, tetapi satuan ini tidak muncul di opsi produk baru.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showArchiveModal = false" :disabled="isArchiving" />
                    <PrimaryButton 
                        label="Ya, Arsipkan Satuan" 
                        :icon="Archive" 
                        severity="warn" 
                        :isLoading="isArchiving" 
                        @click="executeArchive" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- MODAL KONFIRMASI PULIHKAN (Rule 7: Emerald Success Dialog) -->
        <BottomSheet 
            :show="showRestoreModal" 
            header="Pulihkan Data Satuan" 
            maxWidth="28rem" 
            @close="showRestoreModal = false"
        >
            <div class="p-5 space-y-4">
                <div class="flex items-center gap-3 text-emerald-600 dark:text-emerald-400">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center shrink-0">
                        <RotateCcw :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Pulihkan Satuan?</h4>
                        <p class="text-xs text-gray-500">Satuan akan kembali aktif di katalog produk</p>
                    </div>
                </div>

                <div class="p-3.5 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/50 rounded-md text-xs text-emerald-800 dark:text-emerald-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="shrink-0" />
                        Konfirmasi Pemulihan:
                    </p>
                    <p>
                        Satuan <strong>"{{ unitToRestore?.name }}"</strong> akan diaktifkan kembali dan dapat dipilih pada saat pembuatan produk baru.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showRestoreModal = false" :disabled="isRestoring" />
                    <PrimaryButton 
                        label="Ya, Pulihkan Satuan" 
                        :icon="RotateCcw" 
                        severity="success" 
                        :isLoading="isRestoring" 
                        @click="executeRestore" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- MODAL KONFIRMASI HAPUS PERMANEN (Rule 7: Red Danger Dialog) -->
        <BottomSheet 
            :show="showForceDeleteModal" 
            header="Hapus Satuan Permanen" 
            maxWidth="28rem" 
            @close="showForceDeleteModal = false"
        >
            <div class="p-5 space-y-4">
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Satuan Permanen?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini tidak dapat dibatalkan</p>
                    </div>
                </div>

                <div class="p-3.5 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/50 rounded-md text-xs text-red-800 dark:text-red-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertTriangle :size="14" class="shrink-0" />
                        Peringatan Berbahaya:
                    </p>
                    <p>
                        Satuan <strong>"{{ unitToForceDelete?.name }}"</strong> akan dihapus permanen. Satuan yang terikat dengan produk historis akan dilindungi oleh sistem dan tidak dapat dihapus.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" :disabled="isForceDeleting" />
                    <PrimaryButton 
                        label="Ya, Hapus Permanen" 
                        :icon="Trash2" 
                        severity="danger" 
                        :isLoading="isForceDeleting" 
                        @click="executeForceDelete" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

