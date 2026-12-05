<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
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
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';

import { 
    Building2, Search, Plus, Archive, Edit, RotateCcw, 
    Trash2, MapPin, PackageOpen, AlertTriangle, AlertCircle, CheckCircle2, Phone, User, Inbox
} from 'lucide-vue-next';

const props = defineProps({
    branches: Object,
    filters: Object,
});

const search = ref(props.filters?.search || '');
const isTrash = ref(props.filters?.status === 'trash');

const tabOptions = [
    { label: 'Cabang Aktif', value: false, icon: Building2 },
    { label: 'Arsip (Nonaktif)', value: true, icon: Archive }
];

watch(search, throttle((value) => {
    router.get(route('admin.branches.index'), { search: value, status: isTrash.value ? 'trash' : null }, { preserveState: true, replace: true });
}, 300));

watch(isTrash, (newValue) => {
    router.get(route('admin.branches.index'), { status: newValue ? 'trash' : null, search: search.value }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.branches.index'), { 
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value, 
        status: isTrash.value ? 'trash' : null 
    }, { preserveState: true, preserveScroll: true });
};

// Archive Modal State (Rule 7: Amber Warning)
const showArchiveModal = ref(false);
const branchToArchive = ref(null);
const isArchiving = ref(false);

const requestArchive = (branch) => {
    if (branch.is_hq) return;
    branchToArchive.value = branch;
    showArchiveModal.value = true;
};

const executeArchive = () => {
    if (!branchToArchive.value) return;
    isArchiving.value = true;
    router.delete(route('admin.branches.destroy', branchToArchive.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showArchiveModal.value = false;
            branchToArchive.value = null;
        },
        onFinish: () => {
            isArchiving.value = false;
        }
    });
};

// Restore Modal State (Rule 7: Emerald Success)
const showRestoreModal = ref(false);
const branchToRestore = ref(null);
const isRestoring = ref(false);

const requestRestore = (branch) => {
    branchToRestore.value = branch;
    showRestoreModal.value = true;
};

const executeRestore = () => {
    if (!branchToRestore.value) return;
    isRestoring.value = true;
    router.patch(route('admin.branches.restore', branchToRestore.value.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            showRestoreModal.value = false;
            branchToRestore.value = null;
        },
        onFinish: () => {
            isRestoring.value = false;
        }
    });
};

// Force Delete Modal State (Rule 7: Red Danger)
const showForceDeleteModal = ref(false);
const branchToForceDelete = ref(null);
const isForceDeleting = ref(false);

const requestForceDelete = (branch) => {
    branchToForceDelete.value = branch;
    showForceDeleteModal.value = true;
};

const executeForceDelete = () => {
    if (!branchToForceDelete.value) return;
    isForceDeleting.value = true;
    router.delete(route('admin.branches.forceDelete', branchToForceDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showForceDeleteModal.value = false;
            branchToForceDelete.value = null;
        },
        onFinish: () => {
            isForceDeleting.value = false;
        }
    });
};
</script>

<template>
    <Head title="Manajemen Cabang" />

    <AuthenticatedLayout>
        <!-- PAGE HEADER: Clean without help button -->
        <PageHeader title="Manajemen Cabang" subtitle="Kelola jaringan unit cabang, hierarki inventaris, dan wilayah kerja operasional.">
            <Link :href="route('admin.branches.create')" v-if="!isTrash">
                <PrimaryButton :icon="Plus" label="Tambah Cabang" />
            </Link>
        </PageHeader>

        <!-- TABLE CONTAINER: Wrapped in CardWrapper (design.md) -->
        <CardWrapper class="overflow-hidden">
            <!-- Filter Toolbar (Rule 4: Two-tier layout) -->
            <div class="p-4 bg-slate-50/60 dark:bg-slate-800/40 rounded-t-md space-y-3">
                <!-- Baris Atas: TabSwitcher Status & Counter -->
                <div class="flex items-center justify-between">
                    <TabSwitcher v-model="isTrash" :options="tabOptions" />
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-medium hidden sm:inline">
                        Total: {{ branches.total || 0 }} Cabang
                    </span>
                </div>

                <!-- Garis Pembatas Tipis -->
                <div class="border-t border-slate-200 dark:border-slate-800 -mx-4"></div>

                <!-- Baris Bawah: Pencarian Dinamis -->
                <div class="flex items-center justify-between gap-4">
                    <div class="w-full sm:w-80">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama atau kode cabang..." />
                    </div>
                </div>
            </div>

            <!-- Responsive Table -->
            <ResponsiveTable :items="branches.data">
                <template #desktop>
                    <DataTable :value="branches.data" dataKey="id" :paginator="false" hoverableRows>
                        
                        <!-- Kolom Nama Cabang -->
                        <Column field="name" header="Nama Cabang" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1 py-1">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900 dark:text-slate-100 text-sm">{{ data.name }}</span>
                                        <span 
                                            v-if="data.is_hq" 
                                            class="px-2 py-0.5 rounded-md border text-[9px] font-bold uppercase tracking-wider bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800"
                                        >
                                            Pusat (HQ)
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-2 text-xs">
                                        <span class="font-mono text-slate-400 font-medium">Kode: {{ data.code }}</span>
                                        <span v-if="data.contact_person" class="text-slate-500 dark:text-slate-400 flex items-center gap-1">
                                            • PIC: {{ data.contact_person }}
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Sumber Stok Induk -->
                        <Column header="Sumber Stok Induk">
                            <template #body="{ data }">
                                <div v-if="data.is_hq" class="text-xs text-slate-400 italic">
                                    Mandiri (Pusat)
                                </div>
                                <div v-else-if="data.inventory_source" class="flex items-center gap-1.5 text-xs text-slate-700 dark:text-slate-300">
                                    <PackageOpen :size="14" class="text-sky-600 dark:text-sky-400 shrink-0" />
                                    <span class="font-medium">{{ data.inventory_source.name }}</span>
                                </div>
                                <div v-else class="text-xs text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/30 px-2 py-0.5 rounded-md w-fit border border-amber-200 dark:border-amber-800 font-medium">
                                    Mandiri (Tanpa Induk)
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Kontak & Alamat -->
                        <Column field="address" header="Kontak & Alamat">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1 text-xs py-1">
                                    <span class="text-slate-600 dark:text-slate-300 flex items-center gap-1.5 truncate max-w-[240px]" :title="data.address">
                                        <MapPin :size="13" class="shrink-0 text-slate-400" /> 
                                        <span>{{ data.address || '-' }}</span>
                                    </span>
                                    <span v-if="data.phone" class="font-mono text-slate-500 dark:text-slate-400 flex items-center gap-1.5 pl-0.5">
                                        <Phone :size="12" class="shrink-0 text-slate-400" />
                                        <span>{{ data.phone }}</span>
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Aksi -->
                        <Column header="Aksi" style="width: 120px" class="text-right">
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1">
                                    <template v-if="!isTrash">
                                        <TableActionButton 
                                            :icon="Edit" 
                                            :href="route('admin.branches.edit', data.id)" 
                                            title="Ubah Cabang" 
                                            severity="secondary" 
                                        />
                                        <TableActionButton 
                                            :icon="Archive" 
                                            @click="data.is_hq ? null : requestArchive(data)" 
                                            :title="data.is_hq ? 'Cabang Pusat (HQ) tidak dapat dinonaktifkan' : 'Arsipkan Cabang'" 
                                            :severity="data.is_hq ? 'secondary' : 'warn'" 
                                            :class="{ 'opacity-30 !cursor-not-allowed': data.is_hq }"
                                        />
                                    </template>
                                    <template v-else>
                                        <TableActionButton 
                                            :icon="RotateCcw" 
                                            @click="requestRestore(data)" 
                                            title="Pulihkan Cabang" 
                                            severity="success" 
                                        />
                                        <TableActionButton 
                                            :icon="Trash2" 
                                            @click="requestForceDelete(data)" 
                                            title="Hapus Permanen" 
                                            severity="danger" 
                                        />
                                    </template>
                                </div>
                            </template>
                        </Column>

                        <!-- Template Empty State -->
                        <template #empty>
                            <div class="flex flex-col items-center justify-center py-12 text-slate-400 dark:text-slate-500">
                                <Inbox :size="40" :stroke-width="1.5" class="mb-2.5 opacity-50" />
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Tidak ada data cabang yang ditemukan.</p>
                            </div>
                        </template>
                    </DataTable>
                </template>

                <!-- Mobile Card View -->
                <template #mobile="{ item: data }">
                    <div class="p-4 space-y-3 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h4 class="font-bold text-slate-900 dark:text-slate-100 text-sm flex items-center gap-2">
                                    {{ data.name }}
                                    <span 
                                        v-if="data.is_hq" 
                                        class="px-1.5 py-0.5 rounded-sm border text-[8px] font-bold uppercase bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300"
                                    >
                                        HQ
                                    </span>
                                </h4>
                                <span class="text-xs font-mono text-slate-400">{{ data.code }}</span>
                            </div>
                        </div>

                        <div class="text-xs text-slate-600 dark:text-slate-400 space-y-1">
                            <div class="flex items-center gap-1.5">
                                <PackageOpen :size="13" class="text-sky-600 dark:text-sky-400 shrink-0" />
                                <span>Induk: {{ data.inventory_source?.name || 'Mandiri' }}</span>
                            </div>
                            <div class="flex items-center gap-1.5">
                                <MapPin :size="13" class="text-slate-400 shrink-0" />
                                <span class="truncate">{{ data.address || '-' }}</span>
                            </div>
                            <div v-if="data.phone" class="flex items-center gap-1.5">
                                <Phone :size="13" class="text-slate-400 shrink-0" />
                                <span class="font-mono">{{ data.phone }}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-1.5 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <template v-if="!isTrash">
                                <SecondaryButton 
                                    :icon="Edit" 
                                    label="Edit" 
                                    :href="route('admin.branches.edit', data.id)" 
                                    class="!text-xs !py-1 !px-2.5" 
                                />
                                <SecondaryButton 
                                    v-if="!data.is_hq" 
                                    :icon="Archive" 
                                    label="Arsip" 
                                    @click="requestArchive(data)" 
                                    severity="warn" 
                                    class="!text-xs !py-1 !px-2.5" 
                                />
                            </template>
                            <template v-else>
                                <SecondaryButton 
                                    :icon="RotateCcw" 
                                    label="Pulihkan" 
                                    @click="requestRestore(data)" 
                                    severity="success" 
                                    class="!text-xs !py-1 !px-2.5" 
                                />
                                <SecondaryButton 
                                    :icon="Trash2" 
                                    label="Hapus" 
                                    @click="requestForceDelete(data)" 
                                    severity="danger" 
                                    class="!text-xs !py-1 !px-2.5" 
                                />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Paginator -->
            <DataTablePaginator 
                :totalRecords="branches.total || 0" 
                :rows="branches.per_page || 15" 
                :first="(branches.current_page - 1) * (branches.per_page || 15)" 
                @page="onPageChange" 
            />
        </CardWrapper>

        <!-- MODAL KONFIRMASI ARSIP (Rule 7: Semantic Amber Warning) -->
        <BottomSheet 
            :show="showArchiveModal" 
            header="Konfirmasi Penonaktifan Cabang" 
            maxWidth="30rem" 
            @close="showArchiveModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-amber-600 dark:text-amber-400">
                    <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center shrink-0">
                        <Archive :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">Arsipkan Cabang?</h4>
                        <p class="text-xs text-slate-500">Cabang akan disembunyikan dari transaksi aktif</p>
                    </div>
                </div>

                <div class="p-3.5 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 rounded-md text-xs text-amber-800 dark:text-amber-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertCircle :size="14" class="shrink-0" />
                        Dampak Penonaktifan:
                    </p>
                    <p>
                        Cabang <strong>"{{ branchToArchive?.name }}"</strong> ({{ branchToArchive?.code }}) tidak akan dapat dipilih dalam formulir transaksi baru. Anda dapat memulihkannya kembali kapan saja dari tab Arsip.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-200 dark:border-slate-800">
                    <SecondaryButton label="Batal" @click="showArchiveModal = false" :disabled="isArchiving" />
                    <PrimaryButton 
                        label="Ya, Arsipkan Cabang" 
                        :icon="Archive" 
                        severity="warn" 
                        :isLoading="isArchiving" 
                        @click="executeArchive" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- MODAL KONFIRMASI PULIHKAN (Rule 7: Semantic Emerald Success) -->
        <BottomSheet 
            :show="showRestoreModal" 
            header="Pulihkan Data Cabang" 
            maxWidth="30rem" 
            @close="showRestoreModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-emerald-600 dark:text-emerald-400">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center shrink-0">
                        <RotateCcw :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">Aktifkan Kembali Cabang?</h4>
                        <p class="text-xs text-slate-500">Data cabang akan dikembalikan ke daftar aktif</p>
                    </div>
                </div>

                <div class="p-3.5 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/50 rounded-md text-xs text-emerald-800 dark:text-emerald-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="shrink-0" />
                        Konfirmasi Pemulihan:
                    </p>
                    <p>
                        Cabang <strong>"{{ branchToRestore?.name }}"</strong> akan kembali aktif dan dapat digunakan dalam operasional transaksi serta penempatan staf.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-200 dark:border-slate-800">
                    <SecondaryButton label="Batal" @click="showRestoreModal = false" :disabled="isRestoring" />
                    <PrimaryButton 
                        label="Ya, Pulihkan Cabang" 
                        :icon="RotateCcw" 
                        severity="success" 
                        :isLoading="isRestoring" 
                        @click="executeRestore" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- MODAL KONFIRMASI HAPUS PERMANEN (Rule 7: Semantic Red Danger) -->
        <BottomSheet 
            :show="showForceDeleteModal" 
            header="Hapus Cabang Permanen" 
            maxWidth="30rem" 
            @close="showForceDeleteModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">Hapus Cabang Permanen?</h4>
                        <p class="text-xs text-slate-500">Tindakan ini permanen dan tidak dapat dibatalkan</p>
                    </div>
                </div>

                <div class="p-3.5 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/50 rounded-md text-xs text-red-800 dark:text-red-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertTriangle :size="14" class="shrink-0" />
                        Peringatan Berbahaya:
                    </p>
                    <p>
                        Data cabang <strong>"{{ branchToForceDelete?.name }}"</strong> akan dihapus permanen dari basis data. Pastikan tidak ada data turunan historis yang terikat.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-200 dark:border-slate-800">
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
