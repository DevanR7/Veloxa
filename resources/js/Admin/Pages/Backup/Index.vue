<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import { useConfirm } from 'primevue/useconfirm';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import Column from 'primevue/column';

import { RefreshCw, Download, Trash2, DatabaseBackup, HardDrive } from 'lucide-vue-next';

const props = defineProps({
    backups: {
        type: Array,
        required: true,
    }
});

const confirm = useConfirm();
const isBackingUp = ref(false);

const runBackup = () => {
    isBackingUp.value = true;
    router.post(route('admin.backups.create'), {}, {
        onFinish: () => {
            isBackingUp.value = false;
        }
    });
};

const confirmDelete = (fileName) => {
    confirm.require({
        message: `Apakah Anda yakin ingin menghapus file backup "${fileName}"?`,
        header: 'Hapus File Backup',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(route('admin.backups.delete'), {
                data: { file_name: fileName }
            });
        }
    });
};

const downloadBackup = (fileName) => {
    window.location.href = route('admin.backups.download', { file_name: fileName });
};
</script>

<template>
    <Head title="Manajemen Backup Database" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Backup" subtitle="Kelola dan buat file cadangan (backup) database & file sistem Anda.">
            <PrimaryButton 
                :icon="RefreshCw" 
                :label="isBackingUp ? 'Sedang Memproses Backup...' : 'Buat Backup Baru'" 
                :disabled="isBackingUp"
                @click="runBackup" 
            />
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex items-center justify-between rounded-t-2xl">
                <div class="flex items-center gap-2">
                    <DatabaseBackup class="w-5 h-5 text-gray-500" />
                    <h3 class="font-bold text-gray-900 dark:text-white">Daftar File Backup</h3>
                </div>
                <span class="text-xs text-gray-500">Total File: {{ backups.length }}</span>
            </div>

            <ResponsiveTable :items="backups">
                <template #desktop>
                    <DataTable :value="backups" dataKey="file_name" :paginator="false" hoverableRows>
                        
                        <Column field="file_name" header="Nama File Backup">
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-lg bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                                        <HardDrive :size="18" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="font-bold text-gray-900 dark:text-white text-sm">{{ data.file_name }}</span>
                                        <span class="text-xs text-gray-400">{{ data.file_path }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column field="file_size" header="Ukuran File" style="width: 15%">
                            <template #body="{ data }">
                                <span class="px-2.5 py-1 rounded-md text-[11px] font-bold bg-slate-100 dark:bg-gray-800 text-slate-700 dark:text-gray-300">
                                    {{ data.file_size }}
                                </span>
                            </template>
                        </Column>

                        <Column field="last_modified" header="Tanggal Dibuat" style="width: 20%">
                            <template #body="{ data }">
                                <span class="text-xs text-gray-600 dark:text-gray-400">
                                    {{ data.last_modified }}
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <TableActionButton :icon="Download" @click="downloadBackup(data.file_name)" title="Download Backup" severity="success" />
                                    <TableActionButton :icon="Trash2" @click="confirmDelete(data.file_name)" title="Hapus Backup" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-lg bg-blue-50 dark:bg-blue-900/30 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                                <HardDrive :size="18" />
                            </div>
                            <div class="flex flex-col overflow-hidden">
                                <span class="font-bold text-gray-900 dark:text-white text-sm truncate">{{ data.file_name }}</span>
                                <span class="text-xs text-gray-500">{{ data.last_modified }} ({{ data.file_size }})</span>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <TableActionButton :icon="Download" @click="downloadBackup(data.file_name)" title="Download" severity="success" />
                            <TableActionButton :icon="Trash2" @click="confirmDelete(data.file_name)" title="Hapus" severity="danger" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>
        </div>
    </AuthenticatedLayout>
</template>
