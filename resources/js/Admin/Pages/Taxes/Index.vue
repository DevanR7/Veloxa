<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

// Komponen Standar
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';
import { usePermissions } from '@/Admin/Composables/usePermissions';

// Lucide Icons
import { 
    Receipt, 
    Search, 
    Plus, 
    Trash2, 
    Edit, 
    RotateCcw, 
    Archive, 
    AlertTriangle, 
    ShieldAlert, 
    Layers
} from 'lucide-vue-next';

const props = defineProps({
    taxes: Object,
    filters: Object,
});

const { hasPermission } = usePermissions();

const search = ref(props.filters?.search || '');
const activeTab = ref(props.filters?.status === 'trash' ? 'trash' : 'active');
const isTrash = computed(() => activeTab.value === 'trash');

const tabOptions = [
    { label: 'Tarif Pajak Aktif', value: 'active', icon: Receipt },
    { label: 'Arsip / Nonaktif', value: 'trash', icon: Archive }
];

watch(activeTab, (newVal) => {
    router.get(route('admin.taxes.index'), {
        status: newVal === 'trash' ? 'trash' : null,
        search: search.value || undefined
    }, { preserveState: true });
});

watch(() => props.filters?.status, (newStatus) => {
    activeTab.value = newStatus === 'trash' ? 'trash' : 'active';
});

watch(search, throttle((value) => {
    router.get(route('admin.taxes.index'), { 
        search: value || undefined, 
        status: isTrash.value ? 'trash' : undefined 
    }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (e) => {
    router.get(route('admin.taxes.index'), {
        ...route().params,
        page: e.page + 1,
        per_page: e.rows,
        search: search.value || undefined,
        status: isTrash.value ? 'trash' : undefined
    }, { preserveState: true, preserveScroll: true });
};

// 1. Archive Modal State (Rule 7: Amber Warning)
const showArchiveModal = ref(false);
const itemToArchive = ref(null);
const isArchiving = ref(false);

const requestArchive = (tax) => {
    itemToArchive.value = tax;
    showArchiveModal.value = true;
};

const executeArchive = () => {
    if (!itemToArchive.value) return;
    isArchiving.value = true;
    router.delete(route('admin.taxes.destroy', itemToArchive.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showArchiveModal.value = false;
            itemToArchive.value = null;
        },
        onFinish: () => {
            isArchiving.value = false;
        }
    });
};

// 2. Restore Modal State (Rule 7: Emerald Success)
const showRestoreModal = ref(false);
const itemToRestore = ref(null);
const isRestoring = ref(false);

const requestRestore = (tax) => {
    itemToRestore.value = tax;
    showRestoreModal.value = true;
};

const executeRestore = () => {
    if (!itemToRestore.value) return;
    isRestoring.value = true;
    router.patch(route('admin.taxes.restore', itemToRestore.value.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            showRestoreModal.value = false;
            itemToRestore.value = null;
        },
        onFinish: () => {
            isRestoring.value = false;
        }
    });
};

// 3. Force Delete Modal State (Rule 7: Red Danger or Amber Protected)
const showForceDeleteModal = ref(false);
const itemToForceDelete = ref(null);
const isForceDeleting = ref(false);

const requestForceDelete = (tax) => {
    itemToForceDelete.value = tax;
    showForceDeleteModal.value = true;
};

const executeForceDelete = () => {
    if (!itemToForceDelete.value) return;
    isForceDeleting.value = true;
    router.delete(route('admin.taxes.force-delete', itemToForceDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showForceDeleteModal.value = false;
            itemToForceDelete.value = null;
        },
        onFinish: () => {
            isForceDeleting.value = false;
        }
    });
};
</script>

<template>
    <Head title="Manajemen Pajak" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Pajak" subtitle="Kelola tarif pajak (PPN, PPh, dll) untuk kalkulasi transaksi sistem.">
            <Link :href="route('admin.taxes.create')" v-if="!isTrash && hasPermission('create-taxes')">
                <PrimaryButton :icon="Plus" label="Tambah Pajak" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-md shadow-sm border border-gray-150 dark:border-gray-800">
            <!-- Filter Toolbar (Rule 4 & 5: Two-tier layout separated by divider) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-t-md space-y-3">
                <div class="flex items-center justify-between">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <span class="text-xs text-gray-500 font-medium hidden sm:inline">
                        Total: {{ taxes.total || 0 }} Tarif Pajak
                    </span>
                </div>

                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>

                <div class="flex items-center justify-between gap-4">
                    <div class="w-full sm:w-80">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama pajak..." />
                    </div>
                </div>
            </div>

            <ResponsiveTable :items="taxes.data">
                <template #desktop>
                    <DataTable :value="taxes.data" dataKey="id" :paginator="false" hoverableRows>
                        
                        <Column field="name" header="Nama Pajak" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <span class="font-bold text-gray-900 dark:text-gray-100 text-sm">{{ data.name }}</span>
                                    <div class="flex items-center gap-2 mt-0.5">
                                        <span v-if="data.tax_type" class="text-[10px] text-gray-500 uppercase tracking-wider font-semibold">
                                            {{ data.tax_type.replace('_', ' ') }}
                                        </span>
                                        <span v-if="isTrash && data.activity_count > 0" class="text-[10px] text-amber-600 dark:text-amber-400 font-medium flex items-center gap-1">
                                            <Layers :size="11" />
                                            {{ data.activity_count }} transaksi terikat
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column field="rate" header="Tarif (%)" sortable style="width: 10rem">
                            <template #body="{ data }">
                                <span class="font-mono bg-skybrand-50 dark:bg-skybrand-950/40 text-skybrand-600 dark:text-skybrand-400 px-2.5 py-1 rounded text-xs font-bold border border-skybrand-200 dark:border-skybrand-800">
                                    {{ data.rate }} %
                                </span>
                            </template>
                        </Column>

                        <Column field="is_withholding" header="Tipe Potongan" style="width: 13rem">
                            <template #body="{ data }">
                                <span v-if="data.is_withholding" class="text-xs text-amber-600 dark:text-amber-400 font-medium flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    Withholding (Potong)
                                </span>
                                <span v-else class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span>
                                    Standar (Pungut)
                                </span>
                            </template>
                        </Column>

                        <Column field="is_active" header="Status" style="width: 10rem">
                            <template #body="{ data }">
                                <template v-if="!isTrash">
                                    <span v-if="data.is_active" class="px-2.5 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-400 dark:border-emerald-800">
                                        Aktif
                                    </span>
                                    <span v-else class="px-2.5 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700">
                                        Nonaktif
                                    </span>
                                </template>
                                <template v-else>
                                    <span class="px-2.5 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-amber-50 text-amber-600 border-amber-200 dark:bg-amber-950/30 dark:text-amber-400 dark:border-amber-800">
                                        Diarsipkan
                                    </span>
                                </template>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <template v-if="!isTrash">
                                        <TableActionButton 
                                            v-if="hasPermission('edit-taxes')"
                                            :icon="Edit" 
                                            :href="route('admin.taxes.edit', data.id)" 
                                            title="Ubah Data" 
                                            severity="secondary" 
                                        />
                                        <TableActionButton 
                                            v-if="hasPermission('delete-taxes')"
                                            :icon="Archive" 
                                            @click="requestArchive(data)" 
                                            title="Arsipkan Pajak" 
                                            severity="warn" 
                                        />
                                    </template>
                                    <template v-else>
                                        <TableActionButton 
                                            v-if="hasPermission('delete-taxes')"
                                            :icon="RotateCcw" 
                                            @click="requestRestore(data)" 
                                            title="Pulihkan Pajak" 
                                            severity="success" 
                                        />
                                        <TableActionButton 
                                            v-if="hasPermission('delete-taxes')"
                                            :icon="Trash2" 
                                            @click="requestForceDelete(data)" 
                                            title="Hapus Permanen" 
                                            severity="danger" 
                                        />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col">
                                <span class="font-bold text-gray-900 dark:text-gray-100 text-sm">{{ data.name }}</span>
                                <div class="flex items-center gap-2 mt-1">
                                    <span class="font-mono text-xs font-bold text-skybrand-600 dark:text-skybrand-400">{{ data.rate }} %</span>
                                    <span v-if="data.is_withholding" class="text-[11px] text-amber-600 dark:text-amber-400 font-medium">(Withholding)</span>
                                    <span v-else class="text-[11px] text-gray-500 font-medium">(Standar)</span>
                                </div>
                                <span v-if="isTrash && data.activity_count > 0" class="text-[10px] text-amber-600 dark:text-amber-400 font-medium flex items-center gap-1 mt-1">
                                    <Layers :size="11" />
                                    {{ data.activity_count }} transaksi terikat
                                </span>
                            </div>
                            <template v-if="!isTrash">
                                <span v-if="data.is_active" class="px-2 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-emerald-50 text-emerald-600 border-emerald-200">Aktif</span>
                                <span v-else class="px-2 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200">Nonaktif</span>
                            </template>
                            <template v-else>
                                <span class="px-2 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-amber-50 text-amber-600 border-amber-200">Arsip</span>
                            </template>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="!isTrash">
                                <SecondaryButton 
                                    v-if="hasPermission('edit-taxes')"
                                    :icon="Edit" 
                                    label="Edit" 
                                    :href="route('admin.taxes.edit', data.id)" 
                                    class="!text-xs" 
                                />
                                <SecondaryButton 
                                    v-if="hasPermission('delete-taxes')"
                                    :icon="Archive" 
                                    label="Arsip" 
                                    @click="requestArchive(data)" 
                                    severity="warn" 
                                    class="!text-xs" 
                                />
                            </template>
                            <template v-else>
                                <SecondaryButton 
                                    v-if="hasPermission('delete-taxes')"
                                    :icon="RotateCcw" 
                                    label="Pulihkan" 
                                    @click="requestRestore(data)" 
                                    severity="success" 
                                    class="!text-xs" 
                                />
                                <SecondaryButton 
                                    v-if="hasPermission('delete-taxes')"
                                    :icon="Trash2" 
                                    label="Hapus Permanen" 
                                    @click="requestForceDelete(data)" 
                                    severity="danger" 
                                    class="!text-xs" 
                                />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator 
                :totalRecords="taxes.total" 
                :rows="taxes.per_page" 
                :first="(taxes.current_page - 1) * taxes.per_page" 
                @page="onPageChange" 
            />
        </div>

        <!-- Semantic Confirmation Modals (Rule 7: Standardized BottomSheet) -->

        <!-- 1. Archive Modal (Rule 7: Amber Warning) -->
        <BottomSheet v-model:visible="showArchiveModal" title="Arsipkan Pajak">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4 ring-8 ring-amber-50/50 dark:ring-amber-950/20">
                    <Archive :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Arsipkan Tarif Pajak?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Tarif pajak <span class="font-semibold text-gray-800 dark:text-gray-200">"{{ itemToArchive?.name }}" ({{ itemToArchive?.rate }}%)</span> akan dipindahkan ke tab Arsip dan disembunyikan dari pilihan transaksi baru.
                </p>
                <div class="flex items-center justify-center gap-3 mt-6 w-full">
                    <SecondaryButton label="Batal" @click="showArchiveModal = false" :disabled="isArchiving" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Ya, Arsipkan" 
                        :icon="Archive" 
                        severity="warn" 
                        @click="executeArchive" 
                        :isLoading="isArchiving" 
                        class="w-full sm:w-auto !bg-amber-600 hover:!bg-amber-700 !border-amber-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- 2. Restore Modal (Rule 7: Emerald Success) -->
        <BottomSheet v-model:visible="showRestoreModal" title="Pulihkan Pajak">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-4 ring-8 ring-emerald-50/50 dark:ring-emerald-950/20">
                    <RotateCcw :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Pulihkan Tarif Pajak?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Tarif pajak <span class="font-semibold text-gray-800 dark:text-gray-200">"{{ itemToRestore?.name }}" ({{ itemToRestore?.rate }}%)</span> akan diaktifkan kembali dan tersedia untuk kalkulasi transaksi.
                </p>
                <div class="flex items-center justify-center gap-3 mt-6 w-full">
                    <SecondaryButton label="Batal" @click="showRestoreModal = false" :disabled="isRestoring" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Ya, Pulihkan" 
                        :icon="RotateCcw" 
                        severity="success" 
                        @click="executeRestore" 
                        :isLoading="isRestoring" 
                        class="w-full sm:w-auto !bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- 3. Force Delete Modal (Rule 7: Red Danger or Amber Protected) -->
        <BottomSheet v-model:visible="showForceDeleteModal" :title="itemToForceDelete?.can_force_delete === false ? 'Penghapusan Dilindungi' : 'Hapus Permanen'">
            <!-- KASUS A: Pajak Memiliki Riwayat Transaksi (DILINDUNGI) -->
            <div v-if="itemToForceDelete?.can_force_delete === false" class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4 ring-8 ring-amber-50/50 dark:ring-amber-950/20">
                    <ShieldAlert :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Tidak Dapat Dihapus Permanen
                </h3>
                <p class="text-xs text-gray-600 dark:text-gray-300 max-w-sm leading-relaxed">
                    Tarif pajak <span class="font-semibold text-gray-800 dark:text-gray-100">"{{ itemToForceDelete?.name }}" ({{ itemToForceDelete?.rate }}%)</span> telah digunakan pada transaksi Invoice penjualan atau Purchase Order historis.
                </p>
                <div class="my-4 p-3 bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 rounded-md text-xs text-amber-800 dark:text-amber-300 text-left space-y-1.5 max-w-sm">
                    <div class="flex items-center gap-1.5 font-bold">
                        <AlertTriangle :size="14" class="text-amber-600 dark:text-amber-400 shrink-0" />
                        <span>Kepatuhan Audit Perpajakan & Faktur:</span>
                    </div>
                    <p class="text-[11px] leading-relaxed">
                        Data ini memiliki catatan historis (<strong class="font-semibold">{{ itemToForceDelete?.activity_count }} dokumen transaksi</strong>). Demi integritas perpajakan (e-Faktur), pembukuan, dan jejak audit ERP, tarif pajak ini <strong>hanya boleh diarsipkan</strong> dan tidak dapat dihapus permanen.
                    </p>
                </div>
                <div class="flex items-center justify-center gap-3 mt-4 w-full">
                    <PrimaryButton 
                        label="Saya Mengerti" 
                        severity="secondary" 
                        @click="showForceDeleteModal = false" 
                        class="w-full sm:w-auto" 
                    />
                </div>
            </div>

            <!-- KASUS B: Pajak Bersih (AMAN DIHAPUS) -->
            <div v-else class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 ring-8 ring-red-50/50 dark:ring-red-950/20">
                    <AlertTriangle :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Hapus Pajak Permanen?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Tarif pajak <span class="font-semibold text-gray-800 dark:text-gray-200">"{{ itemToForceDelete?.name }}" ({{ itemToForceDelete?.rate }}%)</span> belum pernah digunakan dalam transaksi dan akan dihapus secara total dari basis data. Tindakan ini permanen.
                </p>
                <div class="flex items-center justify-center gap-3 mt-6 w-full">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" :disabled="isForceDeleting" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Ya, Hapus Permanen" 
                        :icon="Trash2" 
                        severity="danger" 
                        @click="executeForceDelete" 
                        :isLoading="isForceDeleting" 
                        class="w-full sm:w-auto !bg-red-600 hover:!bg-red-700 !border-red-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
