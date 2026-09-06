<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';
import Dialog from 'primevue/dialog';
import { useConfirm } from "primevue/useconfirm";

import { Search, Plus, Eye, FileEdit, Trash2, BookOpen, Lock } from 'lucide-vue-next';

const props = defineProps({ manualJournals: Object, filters: Object, isCancelledTab: Boolean });
const confirm = useConfirm();

const search = ref(props.filters?.search || '');
const activeTab = ref(props.isCancelledTab ? 'cancelled' : 'active');

const tabOptions = [
    { label: 'Jurnal Aktif', value: 'active', icon: BookOpen },
    { label: 'Dibatalkan', value: 'cancelled', icon: Trash2 },
];

watch([search, activeTab], throttle(([searchValue, tabValue]) => {
    router.get(route('admin.manual-journals.index'), { search: searchValue, status: tabValue }, { preserveState: true, replace: true });
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const cancelForm = useForm({
    cancel_reason: ''
});
const isCancelModalVisible = ref(false);
const journalToCancel = ref(null);

const deleteJournal = (id, number) => {
    journalToCancel.value = { id, number };
    cancelForm.reset();
    isCancelModalVisible.value = true;
};

const submitCancel = () => {
    if (!journalToCancel.value) return;
    cancelForm.delete(route('admin.manual-journals.destroy', journalToCancel.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            isCancelModalVisible.value = false;
            journalToCancel.value = null;
        }
    });
};

const forceDeleteJournal = (id, number) => {
    confirm.require({
        message: `HAPUS PERMANEN Jurnal Manual ${number}? Data dan log pembatalannya akan dihapus secara fisik dari database. Tindakan ini tidak dapat dibatalkan.`,
        header: 'Force Delete Jurnal',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.manual-journals.forceDelete', id), { preserveScroll: true })
    });
};
</script>

<template>
    <Head title="Jurnal Manual (Memorial)" />

    <AuthenticatedLayout>
        <PageHeader title="Jurnal Manual & Bukti Memorial" subtitle="Pencatatan penyesuaian akuntansi, koreksi saldo, dan entri ganda (Compound Entry) secara manual.">
            <Link v-if="$can('create-manual-journals')" :href="route('admin.manual-journals.create')">
                <PrimaryButton :icon="Plus" label="Buat Jurnal Baru" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="flex justify-between items-center gap-4 flex-wrap">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <span class="text-xs text-gray-500 font-medium hidden md:block">{{ manualJournals.total }} Jurnal Tersimpan</span>
                </div>
                <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Jurnal atau Keterangan..." class="w-full md:max-w-md" />
            </div>

            <ResponsiveTable :items="manualJournals.data">
                <template #desktop>
                    <DataTable :value="manualJournals.data" dataKey="journal_id" :paginator="false" hoverableRows>
                        <Column field="journal_number" header="No. Jurnal & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 flex items-center justify-center shrink-0 relative">
                                        <BookOpen :size="20" />
                                        <div v-if="data.is_locked" class="absolute -top-1.5 -right-1.5 w-5 h-5 rounded-full bg-amber-500 text-white flex items-center justify-center border-2 border-white dark:border-gray-900 shadow-xs" title="Terkunci">
                                            <Lock :size="10" />
                                        </div>
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-bold text-gray-900 dark:text-white font-mono" :class="{'line-through text-gray-400 dark:text-gray-500': data.is_cancelled}">{{ data.journal_number }}</span>
                                            <span v-if="data.is_cancelled" class="text-[9px] bg-red-50 text-red-600 dark:bg-red-950/30 dark:text-red-400 px-1.5 py-0.5 rounded font-bold uppercase tracking-wider border border-red-200 dark:border-red-900 flex items-center gap-0.5">
                                                CANCELED
                                            </span>
                                            <span v-else-if="data.is_locked" class="text-[9px] bg-amber-50 text-amber-600 dark:bg-amber-950/30 dark:text-amber-400 px-1.5 py-0.5 rounded font-bold uppercase tracking-wider border border-amber-200 dark:border-amber-900 flex items-center gap-0.5">
                                                <Lock :size="8"/> Lock
                                            </span>
                                        </div>
                                        <span class="text-[11px] text-gray-500">{{ formatDate(data.entry_date) }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Keterangan Transaksi" style="max-width: 300px;">
                            <template #body="{ data }">
                                <span class="text-sm text-gray-700 dark:text-gray-300 truncate block" :title="data.description">{{ data.description }}</span>
                            </template>
                        </Column>

                        <Column field="total_debit" header="Total Debit" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-bold text-blue-600 dark:text-blue-400 font-mono text-sm">{{ formatCurrency(data.total_debit) }}</span>
                            </template>
                        </Column>

                        <Column field="total_credit" header="Total Kredit" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-bold text-red-600 dark:text-red-400 font-mono text-sm">{{ formatCurrency(data.total_credit) }}</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    <TableActionButton :icon="Eye" :href="route('admin.manual-journals.show', data.journal_id)" title="Detail Jurnal" severity="info" />
                                    <template v-if="!isCancelledTab">
                                        <TableActionButton v-if="$can('edit-manual-journals') && !data.is_locked" :icon="FileEdit" :href="route('admin.manual-journals.edit', data.journal_id)" title="Edit Jurnal" severity="secondary" />
                                        <TableActionButton v-if="$can('delete-manual-journals') && !data.is_locked" :icon="Trash2" severity="danger" title="Batalkan Jurnal" @click="deleteJournal(data.journal_id, data.journal_number)" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton v-if="$can('delete-manual-journals')" :icon="Trash2" severity="danger" title="Hapus Permanen" @click="forceDeleteJournal(data.journal_id, data.journal_number)" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3" :class="{ 'opacity-75': item.is_locked }">
                        <div class="flex items-start justify-between gap-2 text-left">
                            <div class="flex items-center gap-2">
                                <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 flex items-center justify-center shrink-0 relative">
                                    <BookOpen :size="16" />
                                    <div v-if="item.is_locked" class="absolute -top-1 -right-1 w-3.5 h-3.5 rounded-full bg-amber-500 text-white flex items-center justify-center border border-white dark:border-gray-900 shadow-xs">
                                        <Lock :size="7" />
                                    </div>
                                </div>
                                <div class="flex flex-col">
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold text-gray-900 dark:text-white font-mono text-sm" :class="{'line-through text-gray-400 dark:text-gray-500': item.is_cancelled}">{{ item.journal_number }}</span>
                                        <span v-if="item.is_cancelled" class="text-[8px] bg-red-50 text-red-600 dark:bg-red-950/30 dark:text-red-400 px-1 py-0.5 rounded font-bold uppercase tracking-wider border border-red-200 dark:border-red-900 flex items-center">
                                            CANCELED
                                        </span>
                                        <span v-else-if="item.is_locked" class="text-[8px] bg-amber-50 text-amber-600 dark:bg-amber-950/30 dark:text-amber-400 px-1 py-0.5 rounded font-bold uppercase tracking-wider border border-amber-200 dark:border-amber-900 flex items-center">
                                            <Lock :size="7"/> Lock
                                        </span>
                                    </div>
                                    <span class="text-[10px] text-gray-500">{{ formatDate(item.entry_date) }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="text-xs text-gray-600 dark:text-gray-400 line-clamp-2" :title="item.description">
                            {{ item.description }}
                        </div>
                        <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-800">
                            <div class="flex flex-col">
                                <span class="text-[9px] text-gray-400 font-sans uppercase">Total Debit / Kredit</span>
                                <span class="font-bold text-gray-900 dark:text-white font-mono text-sm">
                                    <span class="text-blue-600 dark:text-blue-400 font-mono">{{ formatCurrency(item.total_debit) }}</span>
                                </span>
                            </div>
                            <div class="flex items-center justify-end gap-1.5">
                                <TableActionButton :icon="Eye" :href="route('admin.manual-journals.show', item.journal_id)" title="Detail Jurnal" severity="info" />
                                <template v-if="!isCancelledTab">
                                    <TableActionButton v-if="$can('edit-manual-journals') && !item.is_locked" :icon="FileEdit" :href="route('admin.manual-journals.edit', item.journal_id)" title="Edit Jurnal" severity="secondary" />
                                    <TableActionButton v-if="$can('delete-manual-journals') && !item.is_locked" :icon="Trash2" severity="danger" title="Batalkan Jurnal" @click="deleteJournal(item.journal_id, item.journal_number)" />
                                </template>
                                <template v-else>
                                    <TableActionButton v-if="$can('delete-manual-journals')" :icon="Trash2" severity="danger" title="Hapus Permanen" @click="forceDeleteJournal(item.journal_id, item.journal_number)" />
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>
            <DataTablePaginator :totalRecords="manualJournals.total" :rows="manualJournals.per_page" :first="(manualJournals.current_page - 1) * manualJournals.per_page" @page="(e) => router.get(route('admin.manual-journals.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" />
        </div>

        <Dialog v-model:visible="isCancelModalVisible" modal header="Batalkan Jurnal Manual" :style="{ width: '30rem' }" :closable="false">
            <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                Dokumen <span class="font-bold">{{ journalToCancel?.number }}</span> akan dibatalkan, GL Entries akan dihapus, dan nomor jurnal akan ditandai (-CANC).
            </p>
            <form @submit.prevent="submitCancel">
                <div class="mb-4">
                    <TextareaInput 
                        id="cancel_reason"
                        v-model="cancelForm.cancel_reason"
                        label="Alasan Pembatalan"
                        placeholder="Masukkan alasan kenapa jurnal ini dibatalkan"
                        :errorMessage="cancelForm.errors.cancel_reason"
                        required
                    />
                </div>
                <div class="flex justify-end gap-2">
                    <SecondaryButton type="button" @click="isCancelModalVisible = false" label="Tutup" />
                    <DangerButton type="submit" :disabled="cancelForm.processing || !cancelForm.cancel_reason" label="Konfirmasi Batal" />
                </div>
            </form>
        </Dialog>
    </AuthenticatedLayout>
</template>
