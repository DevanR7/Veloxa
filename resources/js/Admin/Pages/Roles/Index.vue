<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';

import { Shield, Plus, Edit, Trash2, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    roles: Object,
});

const onPageChange = (event) => {
    router.get(route('admin.roles.index'), { page: event.page + 1, per_page: event.rows }, { preserveState: true, preserveScroll: true });
};

// Delete Role Modal State (Rule 7: Red Danger)
const showDeleteModal = ref(false);
const roleToDelete = ref(null);
const isDeleting = ref(false);

const requestDelete = (role) => {
    roleToDelete.value = role;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!roleToDelete.value) return;
    isDeleting.value = true;
    router.delete(route('admin.roles.destroy', roleToDelete.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false;
            roleToDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        }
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

        <div class="bg-white dark:bg-gray-900 rounded-md shadow-sm border border-gray-150 dark:border-gray-800">
            <!-- Toolbar Header -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-t-md flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <Shield :size="18" class="text-skybrand-600 dark:text-skybrand-400" />
                    <span class="font-bold text-sm text-gray-900 dark:text-gray-100">Daftar Role & Perizinan</span>
                </div>
                <span class="text-xs text-gray-500 font-medium">
                    Total: {{ roles.total }} Role Terdaftar
                </span>
            </div>

            <ResponsiveTable :items="roles.data">
                <template #desktop>
                    <DataTable :value="roles.data" dataKey="id" :paginator="false" hoverableRows>
                        
                        <Column field="name" header="Nama Role" sortable style="width: 25%">
                            <template #body="{ data }">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded bg-skybrand-50 text-skybrand-600 dark:bg-skybrand-950/40 dark:text-skybrand-400 flex items-center justify-center shrink-0 border border-skybrand-100 dark:border-skybrand-800">
                                        <Shield :size="16" />
                                    </div>
                                    <span class="font-bold text-gray-900 dark:text-gray-100 uppercase tracking-wide text-xs">{{ data.name }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Hak Akses (Permissions)">
                            <template #body="{ data }">
                                <div class="flex flex-wrap gap-1.5 items-center">
                                    <span v-for="perm in data.permissions.slice(0, 4)" :key="perm.id" class="px-2 py-0.5 rounded border text-[10px] font-medium bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700">
                                        {{ perm.name }}
                                    </span>
                                    <span v-if="data.permissions.length > 4" class="px-2 py-0.5 rounded border text-[10px] font-bold bg-skybrand-50 text-skybrand-600 border-skybrand-200 dark:bg-skybrand-950/40 dark:text-skybrand-400 dark:border-skybrand-800">
                                        +{{ data.permissions.length - 4 }} lainnya
                                    </span>
                                    <span v-if="data.permissions.length === 0" class="text-xs text-gray-400 italic">Belum ada</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <TableActionButton :icon="Edit" :href="route('admin.roles.edit', data.id)" title="Edit Role" severity="secondary" />
                                    
                                    <TableActionButton 
                                        v-if="data.name === 'executive_admin' || data.name === 'administrator'"
                                        :icon="Trash2" 
                                        title="Sistem Terkunci: Role inti tidak dapat dihapus." 
                                        severity="secondary" 
                                        class="opacity-40 !cursor-not-allowed"
                                    />
                                    <TableActionButton 
                                        v-else
                                        :icon="Trash2" 
                                        @click="requestDelete(data)" 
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
                                <span class="font-bold text-gray-900 dark:text-gray-100 uppercase tracking-wide flex items-center gap-1.5 text-xs">
                                    <Shield :size="14" class="text-skybrand-600 dark:text-skybrand-400" /> {{ data.name }}
                                </span>
                                <div class="flex flex-wrap gap-1 mt-2">
                                    <span v-for="perm in data.permissions.slice(0, 3)" :key="perm.id" class="px-1.5 py-0.5 rounded border text-[9px] bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:border-gray-700">
                                        {{ perm.name }}
                                    </span>
                                    <span v-if="data.permissions.length > 3" class="px-1.5 py-0.5 rounded border text-[9px] font-bold bg-skybrand-50 text-skybrand-600 border-skybrand-200 dark:bg-skybrand-950/40 dark:text-skybrand-400 dark:border-skybrand-800">
                                        +{{ data.permissions.length - 3 }}
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-150 dark:border-gray-800">
                            <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.roles.edit', data.id)" class="!text-xs" />
                            
                            <SecondaryButton 
                                v-if="data.name === 'executive_admin' || data.name === 'administrator'" 
                                :icon="Trash2" 
                                label="Terkunci" 
                                class="!text-xs opacity-40 !cursor-not-allowed" 
                            />
                            <SecondaryButton 
                                v-else 
                                :icon="Trash2" 
                                label="Hapus" 
                                @click="requestDelete(data)" 
                                severity="danger" 
                                class="!text-xs" 
                            />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="roles.total" :rows="roles.per_page" :first="(roles.current_page - 1) * roles.per_page" @page="onPageChange" />
        </div>

        <!-- Semantic Confirmation Modal (Rule 7: Standardized BottomSheet) -->
        <BottomSheet v-model:visible="showDeleteModal" title="Hapus Role Akses">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 ring-8 ring-red-50/50 dark:ring-red-950/20">
                    <AlertTriangle :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Hapus Role Akses?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Role <span class="font-semibold text-gray-800 dark:text-gray-200">"{{ roleToDelete?.name }}"</span> akan dihapus permanen. Staf yang terhubung ke role ini akan kehilangan hak akses yang terkait.
                </p>
                <div class="flex items-center justify-center gap-3 mt-6 w-full">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" :disabled="isDeleting" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Hapus Role" 
                        :icon="Trash2" 
                        severity="danger" 
                        @click="executeDelete" 
                        :isLoading="isDeleting" 
                        class="w-full sm:w-auto !bg-red-600 hover:!bg-red-700 !border-red-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
