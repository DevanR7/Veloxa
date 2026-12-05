<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';

import { RefreshCw, Download, Trash2, DatabaseBackup, HardDrive, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    backups: {
        type: Array,
        required: true,
    }
});

const isBackingUp = ref(false);

const runBackup = () => {
    isBackingUp.value = true;
    router.post(route('admin.backups.create'), {}, {
        onFinish: () => {
            isBackingUp.value = false;
        }
    });
};

// Delete Backup Modal State (Rule 7: Red Danger)
const showDeleteModal = ref(false);
const fileToDelete = ref(null);
const isDeleting = ref(false);

const requestDelete = (fileName) => {
    fileToDelete.value = fileName;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!fileToDelete.value) return;
    isDeleting.value = true;
    router.delete(route('admin.backups.delete'), {
        data: { file_name: fileToDelete.value },
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false;
            fileToDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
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
        <PageHeader title="Manajemen Backup" subtitle="Kelola dan buat berkas cadangan (backup) database & media sistem Anda.">
            <PrimaryButton 
                :icon="RefreshCw" 
                :label="isBackingUp ? 'Sedang Memproses Backup...' : 'Buat Backup Baru'" 
                :disabled="isBackingUp"
                :isLoading="isBackingUp"
                @click="runBackup" 
            />
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-md shadow-sm border border-gray-150 dark:border-gray-800">
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 flex items-center justify-between rounded-t-md border-b border-gray-150 dark:border-gray-800">
                <div class="flex items-center gap-2">
                    <DatabaseBackup class="w-5 h-5 text-skybrand-600 dark:text-skybrand-400" />
                    <h3 class="font-bold text-sm text-gray-900 dark:text-white">Daftar Berkas Cadangan</h3>
                </div>
                <span class="text-xs text-gray-500 font-medium">Total: {{ backups.length }} Berkas</span>
            </div>

            <ResponsiveTable :items="backups">
                <template #desktop>
                    <DataTable :value="backups" dataKey="file_name" :paginator="false" hoverableRows>
                        
                        <Column field="file_name" header="Nama Berkas Backup">
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded bg-skybrand-50 dark:bg-skybrand-950/40 text-skybrand-600 dark:text-skybrand-400 flex items-center justify-center shrink-0 border border-skybrand-100 dark:border-skybrand-800">
                                        <HardDrive :size="18" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="font-bold text-gray-900 dark:text-white text-sm">{{ data.file_name }}</span>
                                        <span class="text-xs text-gray-400">{{ data.file_path }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column field="file_size" header="Ukuran" style="width: 15%">
                            <template #body="{ data }">
                                <span class="px-2.5 py-1 rounded text-xs font-mono font-semibold bg-slate-100 dark:bg-gray-800 text-slate-700 dark:text-gray-300 border border-slate-200 dark:border-gray-700">
                                    {{ data.file_size }}
                                </span>
                            </template>
                        </Column>

                        <Column field="last_modified" header="Waktu Pembuatan" style="width: 20%">
                            <template #body="{ data }">
                                <span class="text-xs text-gray-600 dark:text-gray-400">
                                    {{ data.last_modified }}
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <TableActionButton :icon="Download" @click="downloadBackup(data.file_name)" title="Unduh Berkas" severity="secondary" />
                                    <TableActionButton :icon="Trash2" @click="requestDelete(data.file_name)" title="Hapus Berkas" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded bg-skybrand-50 dark:bg-skybrand-950/40 text-skybrand-600 dark:text-skybrand-400 flex items-center justify-center shrink-0 border border-skybrand-100 dark:border-skybrand-800">
                                <HardDrive :size="18" />
                            </div>
                            <div class="flex flex-col overflow-hidden">
                                <span class="font-bold text-gray-900 dark:text-white text-sm truncate">{{ data.file_name }}</span>
                                <span class="text-xs text-gray-500">{{ data.last_modified }} ({{ data.file_size }})</span>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-150 dark:border-gray-800">
                            <SecondaryButton :icon="Download" label="Unduh" @click="downloadBackup(data.file_name)" class="!text-xs" />
                            <SecondaryButton :icon="Trash2" label="Hapus" @click="requestDelete(data.file_name)" severity="danger" class="!text-xs" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>
        </div>

        <!-- Semantic Confirmation Modal (Rule 7: Standardized BottomSheet) -->
        <BottomSheet v-model:visible="showDeleteModal" title="Hapus Berkas Cadangan">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 ring-8 ring-red-50/50 dark:ring-red-950/20">
                    <AlertTriangle :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Hapus Berkas Backup?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Berkas cadangan <span class="font-semibold text-gray-800 dark:text-gray-200 font-mono text-[11px] block mt-1 break-all bg-gray-100 dark:bg-gray-800 p-1.5 rounded">{{ fileToDelete }}</span> akan dihapus dari server penyimpanan secara permanen.
                </p>
                <div class="flex items-center justify-center gap-3 mt-6 w-full">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" :disabled="isDeleting" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Hapus Permanen" 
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
