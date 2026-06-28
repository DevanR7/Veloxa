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
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import Column from 'primevue/column';

import { Megaphone, Search, Plus, Trash2, Edit, RefreshCw, XCircle, Globe, Users, Building, Archive } from 'lucide-vue-next';

const props = defineProps({
    announcementList: Object, // Menggunakan properti baru agar tidak bentrok
    filters: Object,
});

const confirm = useConfirm();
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

const confirmDelete = (id, isForce = false) => {
    confirm.require({
        message: isForce ? 'Pengumuman akan dihapus permanen. Lanjutkan?' : 'Arsipkan pengumuman ini?',
        header: 'Konfirmasi Penghapusan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => isForce ? router.delete(route('admin.announcements.force-delete', id)) : router.delete(route('admin.announcements.destroy', id))
    });
};

const restoreData = (id) => {
    router.patch(route('admin.announcements.restore', id));
};
const getTypeDetails = (type) => {
    switch(type) {
        case 'broadcast': return { label: 'Broadcast', icon: Globe, class: 'bg-blue-50 text-blue-600 border-blue-200' };
        case 'targeted': return { label: 'Targeted', icon: Users, class: 'bg-purple-50 text-purple-600 border-purple-200' };
        default: return { label: type, icon: Megaphone, class: 'bg-gray-50 text-gray-600 border-gray-200' };
    }
};
</script>

<template>
    <Head title="Manajemen Pengumuman" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Pengumuman" subtitle="Kelola broadcast informasi untuk klien dan staff internal.">
            <Link :href="route('admin.announcements.create')" v-if="!isTrash">
                <PrimaryButton :icon="Plus" label="Buat Pengumuman" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col md:flex-row gap-4 items-center justify-between rounded-t-2xl">
                <div class="flex flex-col sm:flex-row gap-4 items-center">
                    <TabSwitcher v-model="audience" :options="audienceOptions" />
                    <div class="h-6 w-px bg-gray-300 dark:bg-gray-700 hidden sm:block"></div>
                    <TabSwitcher v-model="isTrash" :options="tabOptions" />
                </div>
                <div class="w-full md:w-72">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari judul atau isi..." />
                </div>
            </div>

            <ResponsiveTable :items="announcementList.data">
                <template #desktop>
                    <DataTable :value="announcementList.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column field="title" header="Pengumuman">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1 max-w-sm">
                                    <span class="font-bold text-gray-900 dark:text-gray-100 truncate">{{ data.title || '(Tanpa Judul)' }}</span>
                                    <span class="text-xs text-gray-500 dark:text-gray-400 truncate">{{ data.content }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="type" header="Target (Tipe)">
                            <template #body="{ data }">
                                <div class="flex items-center gap-1.5 px-2.5 py-1 w-fit rounded-md border text-xs font-semibold shadow-sm" :class="getTypeDetails(data.type).class">
                                    <component :is="getTypeDetails(data.type).icon" :size="14" />
                                    {{ getTypeDetails(data.type).label }}
                                </div>
                            </template>
                        </Column>

                        <Column field="is_active" header="Status">
                            <template #body="{ data }">
                                <span v-if="data.is_active" class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-green-50 text-green-600 border-green-200">Aktif</span>
                                <span v-else class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200">Draft</span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <template v-if="!isTrash">
                                        <TableActionButton :icon="Edit" :href="route('admin.announcements.edit', data.id)" title="Edit" severity="info" />
                                        <TableActionButton :icon="Archive" @click="confirmDelete(data.id)" title="Arsipkan" severity="warn" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RefreshCw" @click="restoreData(data.id)" title="Pulihkan" severity="success" />
                                        <TableActionButton :icon="XCircle" @click="confirmDelete(data.id, true)" title="Hapus Permanen" severity="danger" />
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
                                <span class="font-bold text-gray-900 dark:text-gray-100 truncate">{{ data.title || '(Tanpa Judul)' }}</span>
                                <div class="flex items-center gap-1.5 mt-2 px-2 py-0.5 w-fit rounded-md border text-[10px] font-bold uppercase tracking-widest shadow-sm" :class="getTypeDetails(data.type).class">
                                    <component :is="getTypeDetails(data.type).icon" :size="12" /> {{ getTypeDetails(data.type).label }}
                                </div>
                            </div>
                            <span v-if="data.is_active" class="px-2 py-0.5 shrink-0 rounded border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-green-50 text-green-600 border-green-200">Aktif</span>
                            <span v-else class="px-2 py-0.5 shrink-0 rounded border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200">Draft</span>
                        </div>
                        <p class="text-xs text-gray-500 line-clamp-2 leading-relaxed">{{ data.content }}</p>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="!isTrash">
                                <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.announcements.edit', data.id)" class="!text-xs" />
                                <SecondaryButton :icon="Archive" label="Arsip" @click="confirmDelete(data.id)" severity="warn" class="!text-xs" />
                            </template>
                            <template v-else>
                                <SecondaryButton :icon="RefreshCw" label="Pulihkan" @click="restoreData(data.id)" class="!text-xs" />
                                <SecondaryButton :icon="XCircle" label="Hapus" @click="confirmDelete(data.id, true)" severity="danger" class="!text-xs" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="announcementList.total" :rows="announcementList.per_page" :first="(announcementList.current_page - 1) * announcementList.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>
