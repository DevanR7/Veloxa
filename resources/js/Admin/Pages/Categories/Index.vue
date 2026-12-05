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
    Tags, 
    Search, 
    Plus, 
    Archive, 
    Edit, 
    RefreshCw, 
    XCircle, 
    Package, 
    EyeOff, 
    Tag, 
    Ban, 
    CheckCircle2 
} from 'lucide-vue-next';
import * as LucideIcons from 'lucide-vue-next';

const props = defineProps({
    categories: Object,
    counts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) },
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || 'active');
const isProcessing = ref(false);

const tabOptions = computed(() => [
    { label: 'Kategori Aktif', value: 'active', count: props.counts?.active || 0, icon: Tags, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Non-Aktif', value: 'inactive', count: props.counts?.inactive || 0, icon: EyeOff, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Arsip / Sampah', value: 'trash', count: props.counts?.trash || 0, icon: Archive, badgeColor: 'bg-rose-600 text-white' }
]);

watch(search, throttle((value) => {
    router.get(route('admin.categories.index'), { search: value, status: status.value }, { preserveState: true, replace: true });
}, 300));

watch(status, (newValue) => {
    router.get(route('admin.categories.index'), { status: newValue, search: search.value }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.categories.index'), { page: event.page + 1, per_page: event.rows, search: search.value, status: status.value }, { preserveState: true, preserveScroll: true });
};

// Helper Pemanggil Ikon Dinamis Lucide
const getIconComponent = (iconName) => {
    if (!iconName) return Tag;
    const pascalName = iconName.charAt(0).toUpperCase() + iconName.slice(1);
    return LucideIcons[pascalName] || Tag;
};

// LOGIKA STATUS TOGGLE
const showToggleModal = ref(false);
const selectedCategory = ref(null);

const confirmToggleStatus = (category) => {
    selectedCategory.value = category;
    showToggleModal.value = true;
};

const executeToggleStatus = () => {
    if (!selectedCategory.value || isProcessing.value) return;
    isProcessing.value = true;
    router.patch(route('admin.categories.toggle-status', selectedCategory.value.category_id), {}, {
        onSuccess: () => {
            showToggleModal.value = false;
            selectedCategory.value = null;
        },
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};

// LOGIKA ARSIP (SOFT DELETE)
const showArchiveModal = ref(false);
const categoryToArchive = ref(null);

const confirmArchive = (category) => {
    categoryToArchive.value = category;
    showArchiveModal.value = true;
};

const executeArchive = () => {
    if (!categoryToArchive.value || isProcessing.value) return;
    isProcessing.value = true;
    router.delete(route('admin.categories.destroy', categoryToArchive.value.category_id), {
        onSuccess: () => {
            showArchiveModal.value = false;
            categoryToArchive.value = null;
        },
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};

// LOGIKA PULIHKAN (RESTORE)
const showRestoreModal = ref(false);
const categoryToRestore = ref(null);

const confirmRestore = (category) => {
    categoryToRestore.value = category;
    showRestoreModal.value = true;
};

const executeRestore = () => {
    if (!categoryToRestore.value || isProcessing.value) return;
    isProcessing.value = true;
    router.patch(route('admin.categories.restore', categoryToRestore.value.category_id), {}, {
        onSuccess: () => {
            showRestoreModal.value = false;
            categoryToRestore.value = null;
        },
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};

// LOGIKA HAPUS PERMANEN (FORCE DELETE)
const showForceDeleteModal = ref(false);
const categoryToForceDelete = ref(null);

const confirmForceDelete = (category) => {
    categoryToForceDelete.value = category;
    showForceDeleteModal.value = true;
};

const executeForceDelete = () => {
    if (!categoryToForceDelete.value || isProcessing.value) return;
    isProcessing.value = true;
    router.delete(route('admin.categories.forceDelete', categoryToForceDelete.value.category_id), {
        onSuccess: () => {
            showForceDeleteModal.value = false;
            categoryToForceDelete.value = null;
        },
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};
</script>

<template>
    <Head title="Kategori Produk" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Kategori Produk" 
            subtitle="Kelola pengelompokan dan klasifikasi barang untuk struktur katalog ERP."
        >
            <Link v-if="$can('create-categories') && status !== 'trash'" :href="route('admin.categories.create')">
                <PrimaryButton :icon="Plus" label="Tambah Kategori Baru" />
            </Link>
        </PageHeader>

        <div class="space-y-6">
            <!-- 4 SUMMARY METRIC CARDS (ERP ANALYTICS - RULE 10) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                
                <!-- Total Kategori Terdaftar -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Kategori</p>
                        <p class="text-2xl font-bold font-mono text-gray-900 dark:text-white">{{ counts?.all || 0 }}</p>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500">Katalog master data</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/40 flex items-center justify-center shrink-0">
                        <Tags :size="20" />
                    </div>
                </div>

                <!-- Kategori Aktif -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Kategori Aktif</p>
                        <p class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ counts?.active || 0 }}</p>
                        <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium">Siap digunakan produk</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/40 flex items-center justify-center shrink-0">
                        <CheckCircle2 :size="20" />
                    </div>
                </div>

                <!-- Kategori Non-Aktif -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Non-Aktif</p>
                        <p class="text-2xl font-bold font-mono text-amber-600 dark:text-amber-400">{{ counts?.inactive || 0 }}</p>
                        <p class="text-[11px] text-amber-600 dark:text-amber-400 font-medium">Ditutup sementara</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-900/40 flex items-center justify-center shrink-0">
                        <EyeOff :size="20" />
                    </div>
                </div>

                <!-- Produk Terhubung -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Produk Terhubung</p>
                        <p class="text-2xl font-bold font-mono text-indigo-600 dark:text-indigo-400">{{ counts?.total_products || 0 }}</p>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500">Item dalam klasifikasi</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-indigo-900/40 flex items-center justify-center shrink-0">
                        <Package :size="20" />
                    </div>
                </div>

            </div>

            <!-- FOLDER TAB COUNTER + CONTAINER TABLE (RULES 4, 8 & 12 DESIGN.MD) -->
            <div>
                <!-- COUNTER TAB MENEMPEL FLUSH DI ATAS KANAN WADAH TABEL -->
                <div class="flex justify-end">
                    <FolderTabCounter
                        :current="categories.data?.length || 0"
                        :total="categories.total || 0"
                        unit="Kategori"
                    />
                </div>

                <!-- CONTAINER TABLE -->
                <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none shadow-2xs border border-gray-200/90 dark:border-gray-800 overflow-hidden">
                    
                    <!-- HIERARKI TOOLBAR - BARIS 1: TAB SWITCHER (GLOBAL SCOPE FILTER) -->
                    <div class="p-4 bg-gray-50/70 dark:bg-gray-800/40">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <TabSwitcher v-model="status" :options="tabOptions" />
                        </div>
                    </div>

                    <!-- DIVIDER LINE BETWEEN FILTER LEVELS (RULES 4 & 5 DESIGN.MD) -->
                    <div class="border-t border-gray-200/90 dark:border-gray-800"></div>

                    <!-- HIERARKI TOOLBAR - BARIS 2: SEARCH -->
                    <div class="p-4 flex flex-col md:flex-row gap-4 items-center justify-between">
                        <div class="w-full sm:w-80">
                            <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama kategori..." />
                        </div>
                    </div>

                    <!-- RESPONSIVE DATA TABLE -->
                    <ResponsiveTable :items="categories.data">
                        <template #desktop>
                            <DataTable :value="categories.data" dataKey="category_id" :paginator="false" hoverableRows>
                                
                                <!-- Nama Kategori & Icon -->
                                <Column field="name" header="Identitas Kategori" sortable>
                                    <template #body="{ data }">
                                        <div class="flex items-center gap-3 py-1">
                                            <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/40 flex items-center justify-center shrink-0 shadow-2xs">
                                                <component :is="getIconComponent(data.icon)" :size="20" />
                                            </div>
                                            <div class="flex flex-col">
                                                <span class="font-bold text-gray-900 dark:text-white text-sm">{{ data.name }}</span>
                                                <span class="text-[11px] font-mono text-gray-400 dark:text-gray-500">{{ data.slug }}</span>
                                            </div>
                                        </div>
                                    </template>
                                </Column>

                                <!-- Deskripsi -->
                                <Column field="description" header="Deskripsi">
                                    <template #body="{ data }">
                                        <span class="text-xs text-gray-600 dark:text-gray-400 line-clamp-2 w-full max-w-sm">{{ data.description || '—' }}</span>
                                    </template>
                                </Column>

                                <!-- Total Produk -->
                                <Column field="products_count" header="Total Produk" sortable align="center">
                                    <template #body="{ data }">
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-bold font-mono bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-300 border border-sky-200/60 dark:border-sky-900/40">
                                            <Package :size="13" class="text-sky-500" /> {{ data.products_count || 0 }} Item
                                        </span>
                                    </template>
                                </Column>

                                <!-- Status Keaktifan -->
                                <Column header="Status" align="center">
                                    <template #body="{ data }">
                                        <Badge v-if="data.is_active" variant="success">Aktif</Badge>
                                        <Badge v-else variant="danger">Non-Aktif</Badge>
                                    </template>
                                </Column>

                                <!-- Aksi -->
                                <Column header="Aksi" :exportable="false" style="width: 9rem" alignFrozen="right" frozen>
                                    <template #body="{ data }">
                                        <div class="flex items-center justify-end gap-1.5 pr-2">
                                            <template v-if="status !== 'trash'">
                                                <TableActionButton 
                                                    v-if="$can('edit-categories')"
                                                    :icon="Edit" 
                                                    :href="route('admin.categories.edit', data.category_id)" 
                                                    title="Edit Kategori" 
                                                    severity="info" 
                                                />
                                                <TableActionButton 
                                                    v-if="$can('edit-categories')"
                                                    :icon="data.is_active ? Ban : CheckCircle2" 
                                                    @click="confirmToggleStatus(data)" 
                                                    :title="data.is_active ? 'Nonaktifkan Kategori' : 'Aktifkan Kategori'" 
                                                    :severity="data.is_active ? 'warn' : 'success'" 
                                                />
                                                <TableActionButton 
                                                    v-if="$can('delete-categories')"
                                                    :icon="Archive" 
                                                    @click="confirmArchive(data)" 
                                                    title="Arsipkan Kategori" 
                                                    severity="danger" 
                                                />
                                            </template>
                                            <template v-else>
                                                <TableActionButton 
                                                    v-if="$can('delete-categories')"
                                                    :icon="RefreshCw" 
                                                    @click="confirmRestore(data)" 
                                                    title="Pulihkan Kategori" 
                                                    severity="success" 
                                                />
                                                <TableActionButton 
                                                    v-if="$can('delete-categories')"
                                                    :icon="XCircle" 
                                                    @click="confirmForceDelete(data)" 
                                                    title="Hapus Permanen" 
                                                    severity="danger" 
                                                />
                                            </template>
                                        </div>
                                    </template>
                                </Column>
                            </DataTable>
                        </template>

                        <!-- MOBILE CARD LAYOUT -->
                        <template #mobile="{ item: data }">
                            <div class="p-4 flex flex-col gap-3">
                                <div class="flex justify-between items-start gap-2">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/40 flex items-center justify-center shrink-0 shadow-2xs">
                                            <component :is="getIconComponent(data.icon)" :size="20" />
                                        </div>
                                        <div class="flex flex-col">
                                            <span class="font-bold text-gray-900 dark:text-white text-sm">{{ data.name }}</span>
                                            <span class="text-[10px] font-mono text-gray-400">{{ data.slug }}</span>
                                        </div>
                                    </div>
                                    <Badge v-if="data.is_active" variant="success">Aktif</Badge>
                                    <Badge v-else variant="danger">Non-Aktif</Badge>
                                </div>

                                <p v-if="data.description" class="text-xs text-gray-500 dark:text-gray-400 line-clamp-2">
                                    {{ data.description }}
                                </p>
                                
                                <div class="flex items-center justify-between text-xs bg-slate-50 dark:bg-slate-800/60 p-2.5 rounded-md border border-slate-200 dark:border-slate-800 font-mono">
                                    <span class="text-gray-500">Jumlah Produk:</span>
                                    <span class="font-bold text-gray-900 dark:text-white flex items-center gap-1.5">
                                        <Package :size="13" class="text-sky-500"/> {{ data.products_count || 0 }} Item
                                    </span>
                                </div>

                                <div class="flex justify-end gap-2 pt-2 border-t border-gray-150 dark:border-gray-800">
                                    <template v-if="status !== 'trash'">
                                        <SecondaryButton 
                                            v-if="$can('edit-categories')"
                                            :icon="Edit" 
                                            label="Edit" 
                                            :href="route('admin.categories.edit', data.category_id)" 
                                            class="!text-xs" 
                                        />
                                        <SecondaryButton 
                                            v-if="$can('edit-categories')"
                                            :icon="data.is_active ? Ban : CheckCircle2" 
                                            :label="data.is_active ? 'Nonaktifkan' : 'Aktifkan'" 
                                            @click="confirmToggleStatus(data)" 
                                            :severity="data.is_active ? 'warn' : 'success'" 
                                            class="!text-xs" 
                                        />
                                        <SecondaryButton 
                                            v-if="$can('delete-categories')"
                                            :icon="Archive" 
                                            label="Arsip" 
                                            @click="confirmArchive(data)" 
                                            severity="danger" 
                                            class="!text-xs" 
                                        />
                                    </template>
                                    <template v-else>
                                        <SecondaryButton 
                                            v-if="$can('delete-categories')"
                                            :icon="RefreshCw" 
                                            label="Pulihkan" 
                                            @click="confirmRestore(data)" 
                                            severity="success" 
                                            class="!text-xs" 
                                        />
                                        <SecondaryButton 
                                            v-if="$can('delete-categories')"
                                            :icon="XCircle" 
                                            label="Hapus" 
                                            @click="confirmForceDelete(data)" 
                                            severity="danger" 
                                            class="!text-xs" 
                                        />
                                    </template>
                                </div>
                            </div>
                        </template>
                    </ResponsiveTable>

                    <!-- PAGINATOR -->
                    <DataTablePaginator 
                        :totalRecords="categories.total" 
                        :rows="categories.per_page" 
                        :first="(categories.current_page - 1) * categories.per_page" 
                        @page="onPageChange" 
                    />
                </div>
            </div>
        </div>

        <!-- BOTTOM SHEET / MODAL KONFIRMASI STATUS TOGGLE -->
        <BottomSheet 
            :show="showToggleModal" 
            :header="selectedCategory?.is_active ? 'Konfirmasi Nonaktifkan Kategori' : 'Konfirmasi Aktifkan Kategori'"
            maxWidth="30rem"
            @close="showToggleModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3" :class="selectedCategory?.is_active ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400'">
                    <div class="w-10 h-10 rounded-md flex items-center justify-center shrink-0 shadow-2xs" :class="selectedCategory?.is_active ? 'bg-amber-100 dark:bg-amber-900/30' : 'bg-emerald-100 dark:bg-emerald-900/30'">
                        <component :is="selectedCategory?.is_active ? Ban : CheckCircle2" :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                            {{ selectedCategory?.is_active ? 'Nonaktifkan Kategori?' : 'Aktifkan Kembali Kategori?' }}
                        </h4>
                        <p class="text-xs text-gray-500">Perubahan visibilitas katalog</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Apakah Anda yakin ingin <strong>{{ selectedCategory?.is_active ? 'menonaktifkan' : 'mengaktifkan' }}</strong> kategori <strong>"{{ selectedCategory?.name }}"</strong>?
                </p>
                <div v-if="selectedCategory?.is_active" class="text-xs text-amber-700 dark:text-amber-400 bg-amber-50 dark:bg-amber-950/40 p-3 rounded-md border border-amber-200 dark:border-amber-900/40">
                    *Kategori nonaktif tidak akan muncul pada pilihan formulir pembuatan/pengeditan produk baru, namun produk historis yang menggunakan kategori ini tetap aman.
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" :disabled="isProcessing" @click="showToggleModal = false" />
                    <PrimaryButton 
                        :label="selectedCategory?.is_active ? 'Ya, Nonaktifkan Kategori' : 'Ya, Aktifkan Kategori'" 
                        :severity="selectedCategory?.is_active ? 'warn' : 'success'" 
                        :disabled="isProcessing"
                        :loading="isProcessing"
                        @click="executeToggleStatus" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- BOTTOM SHEET / MODAL KONFIRMASI ARSIP -->
        <BottomSheet 
            :show="showArchiveModal" 
            header="Konfirmasi Arsipkan Kategori"
            maxWidth="30rem"
            @close="showArchiveModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-amber-600 dark:text-amber-400">
                    <div class="w-10 h-10 rounded-md bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center shrink-0 shadow-2xs">
                        <Archive :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Pindahkan Kategori ke Sampah?</h4>
                        <p class="text-xs text-gray-500">Data dapat dipulihkan kapan saja.</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Kategori <strong>"{{ categoryToArchive?.name }}"</strong> akan dipindahkan ke tab Sampah. Kategori tidak akan muncul pada pilihan penambahan produk baru.
                </p>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" :disabled="isProcessing" @click="showArchiveModal = false" />
                    <PrimaryButton 
                        label="Ya, Arsipkan Kategori" 
                        severity="warn" 
                        :disabled="isProcessing"
                        :loading="isProcessing"
                        @click="executeArchive" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- BOTTOM SHEET / MODAL KONFIRMASI PULIHKAN -->
        <BottomSheet 
            :show="showRestoreModal" 
            header="Konfirmasi Pulihkan Kategori"
            maxWidth="30rem"
            @close="showRestoreModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-emerald-600 dark:text-emerald-400">
                    <div class="w-10 h-10 rounded-md bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center shrink-0 shadow-2xs">
                        <RefreshCw :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Pulihkan Kategori?</h4>
                        <p class="text-xs text-gray-500">Kategori akan kembali aktif.</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Apakah Anda yakin ingin memulihkan kategori <strong>"{{ categoryToRestore?.name }}"</strong> dari sampah?
                </p>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" :disabled="isProcessing" @click="showRestoreModal = false" />
                    <PrimaryButton 
                        label="Ya, Pulihkan Kategori" 
                        severity="success" 
                        :disabled="isProcessing"
                        :loading="isProcessing"
                        @click="executeRestore" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- BOTTOM SHEET / MODAL KONFIRMASI HAPUS PERMANEN -->
        <BottomSheet 
            :show="showForceDeleteModal" 
            header="Konfirmasi Hapus Permanen Kategori"
            maxWidth="30rem"
            @close="showForceDeleteModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-rose-600 dark:text-rose-400">
                    <div class="w-10 h-10 rounded-md bg-rose-100 dark:bg-rose-900/30 flex items-center justify-center shrink-0 shadow-2xs">
                        <XCircle :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Permanen Kategori?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini tidak dapat dibatalkan.</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Kategori <strong>"{{ categoryToForceDelete?.name }}"</strong> akan dihapus permanen dari basis data. Pastikan tidak ada produk yang masih terhubung dengan kategori ini.
                </p>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" :disabled="isProcessing" @click="showForceDeleteModal = false" />
                    <PrimaryButton 
                        label="Ya, Hapus Permanen" 
                        severity="danger" 
                        :disabled="isProcessing"
                        :loading="isProcessing"
                        @click="executeForceDelete" 
                    />
                </div>
            </div>
        </BottomSheet>

    </AuthenticatedLayout>
</template>
