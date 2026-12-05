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
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';

import { Megaphone, Search, Plus, Trash2, Edit, RotateCcw, Globe, Users, Building, Archive, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    announcementList: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');
const isTrash = ref(props.filters.status === 'deleted');
const audience = ref(props.filters.audience || 'client');

const tabOptions = [
    { label: 'Data Aktif', value: false, icon: Megaphone },
    { label: 'Arsip', value: true, icon: Archive }
];

const audienceOptions = [
    { label: 'Klien', value: 'client', icon: Building },
    { label: 'Staff Internal', value: 'staff', icon: Users }
];

watch(search, throttle((value) => {
    router.get(route('admin.announcements.index'), { search: value, status: isTrash.value ? 'deleted' : null, audience: audience.value }, { preserveState: true, replace: true });
}, 300));

watch(isTrash, (newValue) => {
    router.get(route('admin.announcements.index'), { status: newValue ? 'deleted' : null, search: search.value, audience: audience.value }, { preserveState: true });
});

watch(audience, (newValue) => {
    router.get(route('admin.announcements.index'), { status: isTrash.value ? 'deleted' : null, search: search.value, audience: newValue }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.announcements.index'), { page: event.page + 1, per_page: event.rows, search: search.value, status: isTrash.value ? 'deleted' : null, audience: audience.value }, { preserveState: true, preserveScroll: true });
};

// Archive Modal State (Rule 7: Amber Warning)
const showArchiveModal = ref(false);
const itemToArchive = ref(null);
const isArchiving = ref(false);

const requestArchive = (item) => {
    itemToArchive.value = item;
    showArchiveModal.value = true;
};

const executeArchive = () => {
    if (!itemToArchive.value) return;
    isArchiving.value = true;
    router.delete(route('admin.announcements.destroy', itemToArchive.value.id), {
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

// Restore Modal State (Rule 7: Emerald Success)
const showRestoreModal = ref(false);
const itemToRestore = ref(null);
const isRestoring = ref(false);

const requestRestore = (item) => {
    itemToRestore.value = item;
    showRestoreModal.value = true;
};

const executeRestore = () => {
    if (!itemToRestore.value) return;
    isRestoring.value = true;
    router.patch(route('admin.announcements.restore', itemToRestore.value.id), {}, {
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

// Force Delete Modal State (Rule 7: Red Danger)
const showForceDeleteModal = ref(false);
const itemToForceDelete = ref(null);
const isForceDeleting = ref(false);

const requestForceDelete = (item) => {
    itemToForceDelete.value = item;
    showForceDeleteModal.value = true;
};

const executeForceDelete = () => {
    if (!itemToForceDelete.value) return;
    isForceDeleting.value = true;
    router.delete(route('admin.announcements.force-delete', itemToForceDelete.value.id), {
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

const getTypeDetails = (type) => {
    switch(type) {
        case 'broadcast': return { label: 'Broadcast', icon: Globe, class: 'bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-800' };
        case 'targeted': return { label: 'Targeted', icon: Users, class: 'bg-purple-50 text-purple-600 border-purple-200 dark:bg-purple-950/40 dark:text-purple-400 dark:border-purple-800' };
        default: return { label: type, icon: Megaphone, class: 'bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700' };
    }
};
</script>

<template>
    <Head title="Manajemen Pengumuman" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Pengumuman" subtitle="Kelola broadcast informasi untuk klien dan staf internal.">
            <Link :href="route('admin.announcements.create', { audience: audience })" v-if="!isTrash">
                <PrimaryButton :icon="Plus" :label="audience === 'client' ? 'Buat Pengumuman Klien' : 'Buat Pengumuman Staf'" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-md shadow-sm border border-gray-150 dark:border-gray-800">
            <!-- Filter Toolbar (Rule 4: Two-tier layout separated by divider) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-t-md space-y-3">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-3">
                        <TabSwitcher v-model="audience" :options="audienceOptions" />
                        <div class="h-5 w-px bg-gray-300 dark:bg-gray-700 hidden sm:block"></div>
                        <TabSwitcher v-model="isTrash" :options="tabOptions" />
                    </div>
                    <span class="text-xs text-gray-500 font-medium hidden md:inline">
                        Total: {{ announcementList.total }} Pengumuman
                    </span>
                </div>

                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>

                <div class="flex items-center justify-between gap-4">
                    <div class="w-full sm:w-80">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari judul atau isi..." />
                    </div>
                </div>
            </div>

            <ResponsiveTable :items="announcementList.data">
                <template #desktop>
                    <DataTable :value="announcementList.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column field="title" header="Pengumuman">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1 max-w-sm">
                                    <span class="font-bold text-gray-900 dark:text-gray-100 text-sm truncate">{{ data.title || '(Tanpa Judul)' }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ data.content }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="type" header="Target (Tipe)" style="width: 12rem">
                            <template #body="{ data }">
                                <div class="flex items-center gap-1.5 px-2.5 py-0.5 w-fit rounded-md border text-xs font-semibold shadow-sm" :class="getTypeDetails(data.type).class">
                                    <component :is="getTypeDetails(data.type).icon" :size="13" />
                                    {{ getTypeDetails(data.type).label }}
                                </div>
                            </template>
                        </Column>

                        <Column field="is_active" header="Status" style="width: 10rem">
                            <template #body="{ data }">
                                <span v-if="data.is_active" class="px-2.5 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-400 dark:border-emerald-800">Aktif</span>
                                <span v-else class="px-2.5 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700">Draft</span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <template v-if="!isTrash">
                                        <TableActionButton :icon="Edit" :href="route('admin.announcements.edit', data.id)" title="Edit" severity="secondary" />
                                        <TableActionButton :icon="Archive" @click="requestArchive(data)" title="Arsipkan" severity="warn" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RotateCcw" @click="requestRestore(data)" title="Pulihkan" severity="success" />
                                        <TableActionButton :icon="Trash2" @click="requestForceDelete(data)" title="Hapus Permanen" severity="danger" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start gap-2">
                            <div class="flex flex-col overflow-hidden">
                                <span class="font-bold text-gray-900 dark:text-gray-100 text-sm truncate">{{ data.title || '(Tanpa Judul)' }}</span>
                                <div class="flex items-center gap-1.5 mt-2 px-2 py-0.5 w-fit rounded-md border text-[10px] font-bold uppercase tracking-widest shadow-sm" :class="getTypeDetails(data.type).class">
                                    <component :is="getTypeDetails(data.type).icon" :size="12" /> {{ getTypeDetails(data.type).label }}
                                </div>
                            </div>
                            <span v-if="data.is_active" class="px-2 py-0.5 shrink-0 rounded border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-emerald-50 text-emerald-600 border-emerald-200">Aktif</span>
                            <span v-else class="px-2 py-0.5 shrink-0 rounded border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200">Draft</span>
                        </div>
                        <p class="text-xs text-gray-500 line-clamp-2 leading-relaxed">{{ data.content }}</p>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-150 dark:border-gray-800">
                            <template v-if="!isTrash">
                                <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.announcements.edit', data.id)" class="!text-xs" />
                                <SecondaryButton :icon="Archive" label="Arsip" @click="requestArchive(data)" severity="warn" class="!text-xs" />
                            </template>
                            <template v-else>
                                <SecondaryButton :icon="RotateCcw" label="Pulihkan" @click="requestRestore(data)" severity="success" class="!text-xs" />
                                <SecondaryButton :icon="Trash2" label="Hapus Permanen" @click="requestForceDelete(data)" severity="danger" class="!text-xs" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="announcementList.total" :rows="announcementList.per_page" :first="(announcementList.current_page - 1) * announcementList.per_page" @page="onPageChange" />
        </div>

        <!-- Semantic Confirmation Modals (Rule 7: Standardized BottomSheet) -->

        <!-- 1. Archive Modal (Rule 7: Amber Warning) -->
        <BottomSheet v-model:visible="showArchiveModal" title="Arsipkan Pengumuman">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4 ring-8 ring-amber-50/50 dark:ring-amber-950/20">
                    <Archive :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Arsipkan Pengumuman?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Pengumuman <span class="font-semibold text-gray-800 dark:text-gray-200">"{{ itemToArchive?.title || itemToArchive?.content.substring(0, 30) + '...' }}"</span> akan disembunyikan dari dashboard dan dipindahkan ke Arsip.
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
        <BottomSheet v-model:visible="showRestoreModal" title="Pulihkan Pengumuman">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-4 ring-8 ring-emerald-50/50 dark:ring-emerald-950/20">
                    <RotateCcw :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Pulihkan Pengumuman?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Pengumuman akan diaktifkan kembali dan muncul pada feed pengumuman penerima.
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

        <!-- 3. Force Delete Modal (Rule 7: Red Danger) -->
        <BottomSheet v-model:visible="showForceDeleteModal" title="Hapus Permanen">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 ring-8 ring-red-50/50 dark:ring-red-950/20">
                    <AlertTriangle :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Hapus Pengumuman Permanen?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Pengumuman ini akan dihapus secara permanen dari basis data. Tindakan ini <strong class="text-red-600 dark:text-red-400">tidak dapat dibatalkan</strong>.
                </p>
                <div class="flex items-center justify-center gap-3 mt-6 w-full">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" :disabled="isForceDeleting" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Hapus Permanen" 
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
