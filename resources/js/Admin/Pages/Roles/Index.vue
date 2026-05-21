<script setup>
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import Column from 'primevue/column';

import { Shield, Plus, Edit, Trash2, Key } from 'lucide-vue-next';

const props = defineProps({
    roles: Object,
});

const confirm = useConfirm();

const onPageChange = (event) => {
    router.get(route('admin.roles.index'), { page: event.page + 1, per_page: event.rows }, { preserveState: true, preserveScroll: true });
};

const confirmDelete = (id) => {
    confirm.require({
        message: 'Apakah Anda yakin ingin menghapus Role ini? Pengguna dengan role ini akan kehilangan akses.',
        header: 'Konfirmasi Penghapusan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.roles.destroy', id))
    });
};
</script>

<template>
    <Head title="Manajemen Roles" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Roles" subtitle="Atur grup hak akses dan perizinan sistem untuk setiap tipe user.">
            <Link :href="route('admin.roles.create')">
                <PrimaryButton :icon="Plus" label="Tambah Role" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            <ResponsiveTable :items="roles.data">
                <template #desktop>
                    <DataTable :value="roles.data" dataKey="id" :paginator="false" hoverableRows>
                        
                        <Column field="name" header="Nama Role" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <Shield :size="16" class="text-blue-500" />
                                    <span class="font-bold text-gray-900 dark:text-gray-100 uppercase tracking-wide">{{ data.name }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Hak Akses Terpasang">
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <span class="px-2.5 py-1 rounded-md border text-xs font-semibold shadow-sm bg-gray-50 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700 max-w-[16rem] truncate" :title="data.permissions.map(p => p.name).join(', ') || 'Belum ada hak akses'">
                                        <template v-if="data.permissions.length > 0">
                                            {{ data.permissions.slice(0, 3).map(p => p.name).join(', ') }}
                                            <span v-if="data.permissions.length > 3" class="text-blue-500 ml-1 font-bold">+{{ data.permissions.length - 3 }}++</span>
                                        </template>
                                        <template v-else>
                                            <span class="text-gray-400 italic">Belum ada hak akses</span>
                                        </template>
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <TableActionButton :icon="Edit" :href="route('admin.roles.edit', data.id)" title="Edit Role" severity="info" />
                                    <TableActionButton 
                                        v-if="data.name !== 'admin' && data.name !== 'superadmin'"
                                        :icon="Trash2" 
                                        @click="confirmDelete(data.id)" 
                                        title="Hapus Role" 
                                        severity="danger" 
                                    />
                                    <TableActionButton 
                                        v-else
                                        :icon="Trash2" 
                                        title="Role sistem inti tidak dapat dihapus" 
                                        severity="secondary"
                                        class="opacity-50 cursor-not-allowed"
                                        @click.prevent
                                    />
                                </div>
                            </template>
                        </Column>
                        
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start gap-2">
                            <div class="flex flex-col">
                                <span class="font-bold text-gray-900 dark:text-gray-100 uppercase tracking-wide flex items-center gap-1.5"><Shield :size="14" class="text-blue-500" /> {{ data.name }}</span>
                                <span class="text-xs text-gray-500 mt-1 flex items-center gap-1 truncate max-w-[16rem]" :title="data.permissions.map(p => p.name).join(', ')">
                                    <Key :size="12" class="shrink-0" /> 
                                    <template v-if="data.permissions.length > 0">
                                        {{ data.permissions.slice(0, 2).map(p => p.name).join(', ') }} <span v-if="data.permissions.length > 2" class="text-blue-500 font-bold ml-1">+{{ data.permissions.length - 2 }}++</span>
                                    </template>
                                    <template v-else>Belum ada hak akses</template>
                                </span>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.roles.edit', data.id)" class="!text-xs" />
                            <SecondaryButton v-if="data.name !== 'admin' && data.name !== 'superadmin'" :icon="Trash2" label="Hapus" @click="confirmDelete(data.id)" severity="danger" class="!text-xs" />
                            <SecondaryButton v-else :icon="Trash2" label="Hapus" title="Role sistem inti tidak dapat dihapus" severity="secondary" class="!text-xs opacity-50 cursor-not-allowed" @click.prevent />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="roles.total" :rows="roles.per_page" :first="(roles.current_page - 1) * roles.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>