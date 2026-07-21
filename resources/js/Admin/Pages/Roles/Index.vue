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
        message: 'Apakah Anda yakin ingin menghapus Role ini? Penghapusan bersifat permanen.',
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

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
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

                        <Column header="Hak Akses (Permissions)">
                            <template #body="{ data }">
                                <div class="flex flex-wrap gap-1.5 items-center">
                                    <span v-for="perm in data.permissions.slice(0, 3)" :key="perm.id" class="px-2 py-0.5 rounded border text-[10px] font-medium bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700">
                                        {{ perm.name }}
                                    </span>
                                    <span v-if="data.permissions.length > 3" class="px-2 py-0.5 rounded border text-[10px] font-bold bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800">
                                        +{{ data.permissions.length - 3 }} lainnya
                                    </span>
                                    <span v-if="data.permissions.length === 0" class="text-xs text-gray-400 italic">Belum ada</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <TableActionButton :icon="Edit" :href="route('admin.roles.edit', data.id)" title="Edit Role" severity="info" />
                                    
                                    <TableActionButton 
                                        v-if="data.name === 'executive_admin' || data.name === 'administrator'"
                                        :icon="Trash2" 
                                        title="Sistem Terkunci: Role inti tidak dapat dihapus." 
                                        severity="secondary" 
                                        class="opacity-50 !cursor-not-allowed"
                                    />
                                    <TableActionButton 
                                        v-else
                                        :icon="Trash2" 
                                        @click="confirmDelete(data.id)" 
                                        title="Hapus Role" 
                                        severity="danger" 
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
                                <div class="flex flex-wrap gap-1 mt-2">
                                    <span v-for="perm in data.permissions.slice(0, 2)" :key="perm.id" class="px-1.5 py-0.5 rounded border text-[9px] bg-gray-50 text-gray-600 border-gray-200">
                                        {{ perm.name }}
                                    </span>
                                    <span v-if="data.permissions.length > 2" class="px-1.5 py-0.5 rounded border text-[9px] font-bold bg-blue-50 text-blue-600 border-blue-200">
                                        +{{ data.permissions.length - 2 }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.roles.edit', data.id)" class="!text-xs" />
                            
                            <SecondaryButton 
                                v-if="data.name === 'executive_admin' || data.name === 'administrator'" 
                                :icon="Trash2" 
                                label="Terkunci" 
                                v-tooltip.top="'Role inti tidak dapat dihapus.'"
                                class="!text-xs opacity-50 !cursor-not-allowed" 
                            />
                            <SecondaryButton 
                                v-else 
                                :icon="Trash2" 
                                label="Hapus" 
                                @click="confirmDelete(data.id)" 
                                severity="danger" 
                                class="!text-xs" 
                            />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="roles.total" :rows="roles.per_page" :first="(roles.current_page - 1) * roles.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>

