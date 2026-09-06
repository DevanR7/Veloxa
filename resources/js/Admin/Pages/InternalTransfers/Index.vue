<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';
import { useConfirm } from "primevue/useconfirm";

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Modal from '@/Components/UI/Modal.vue';
import Column from 'primevue/column';

import { Search, Plus, ArrowRightLeft, Trash2, XCircle, CheckCircle2, Building2, Eye, Layers, Clock, Edit3 } from 'lucide-vue-next';

const props = defineProps({ transfers: Object, filters: Object, currentTab: String });
const confirm = useConfirm();

const search = ref(props.filters?.search || '');
const currentTab = ref(props.currentTab || 'completed');

const tabOptions = [
    { label: 'Semua', value: 'all', icon: Layers },
    { label: 'Selesai', value: 'completed', icon: CheckCircle2 },
    { label: 'Pending', value: 'pending', icon: Clock },
    { label: 'Draft', value: 'draft', icon: Edit3 },
    { label: 'Batal', value: 'cancelled', icon: XCircle },
];

watch([search, currentTab], throttle(([newSearch, newTab]) => {
    router.get(route('admin.internal-transfers.index'), { search: newSearch, status: newTab }, { preserveState: true, replace: true });
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

// State Modal Batal Mutasi
const showCancelModal = ref(false);
const selectedTransfer = ref(null);
const cancelForm = useForm({ cancel_reason: '' });

const openCancelModal = (transfer) => {
    selectedTransfer.value = transfer;
    cancelForm.cancel_reason = '';
    showCancelModal.value = true;
};

const submitCancel = () => {
    cancelForm.delete(route('admin.internal-transfers.destroy', selectedTransfer.value.transfer_id), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelModal.value = false;
        }
    });
};

const forceDestroy = (id) => {
    confirm.require({
        message: 'Hapus permanen dokumen mutasi yang batal ini dari database? Jurnal pembaliknya juga akan terhapus.',
        header: 'Hapus Permanen',
        icon: 'pi pi-trash',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.internal-transfers.forceDelete', id), { preserveScroll: true })
    });
};
</script>

<template>
    <Head title="Mutasi Kas/Bank" />

    <AuthenticatedLayout>
        <PageHeader title="Mutasi Kas & Bank Internal" subtitle="Manajemen perpindahan dana antar rekening perusahaan tanpa mempengaruhi pendapatan/biaya.">
            <Link :href="route('admin.internal-transfers.create')">
                <PrimaryButton :icon="Plus" label="Catat Mutasi Baru" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="w-full overflow-x-auto pb-1">
                    <TabSwitcher v-model="currentTab" :options="tabOptions" />
                </div>
                <div class="flex flex-col sm:flex-row gap-3 w-full items-center justify-between">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Mutasi atau Keterangan..." class="w-full sm:max-w-md" />
                    <span class="text-xs text-gray-500 font-medium hidden md:block whitespace-nowrap">{{ transfers.total }} Transaksi</span>
                </div>
            </div>

            <ResponsiveTable :items="transfers.data">
                <template #desktop>
                    <DataTable :value="transfers.data" dataKey="transfer_id" :paginator="false" hoverableRows>
                        <Column field="transfer_number" header="Nomor Mutasi & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-3" :class="{'opacity-50': data.status === 'cancelled'}">
                                    <div class="w-10 h-10 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 text-indigo-600 flex items-center justify-center shrink-0">
                                        <ArrowRightLeft :size="20" />
                                    </div>
                                    <div class="flex flex-col gap-0.5">
                                        <span class="font-bold text-gray-900 dark:text-white font-mono">{{ data.transfer_number }}</span>
                                        <span class="text-[11px] text-gray-500">{{ formatDate(data.transfer_date) }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Rute Dana (Dari ➔ Ke)">
                            <template #body="{ data }">
                                <div class="flex items-center gap-2" :class="{'opacity-50': data.status === 'cancelled'}">
                                    <div class="flex flex-col">
                                        <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Sumber Dana</span>
                                        <span class="text-xs font-bold text-red-600 dark:text-red-400">{{ data.from_account?.bank_name }}</span>
                                    </div>
                                    <ArrowRightLeft :size="14" class="text-gray-300 mx-2" />
                                    <div class="flex flex-col text-right">
                                        <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider">Tujuan Dana</span>
                                        <span class="text-xs font-bold text-green-600 dark:text-green-400">{{ data.to_account?.bank_name }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column field="amount" header="Nominal Mutasi" align="right" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col items-end" :class="{'opacity-50 line-through': data.status === 'cancelled'}">
                                    <span class="font-black text-gray-900 dark:text-white font-mono text-base">
                                        {{ formatCurrency(data.amount) }}
                                    </span>
                                    <span v-if="data.admin_fee_amount > 0" class="text-[10px] text-red-500 font-bold bg-red-50 dark:bg-red-900/30 px-1.5 py-0.5 rounded mt-0.5">
                                        + Admin {{ formatCurrency(data.admin_fee_amount) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column field="status" header="Status" align="center" sortable>
                            <template #body="{ data }">
                                <span v-if="data.status === 'completed'" class="text-[10px] bg-green-50 text-green-600 border border-green-200 px-2.5 py-1 rounded font-bold uppercase flex items-center gap-1 w-fit mx-auto dark:bg-green-900/30 dark:border-green-800 dark:text-green-400">
                                    <CheckCircle2 :size="12"/> Berhasil
                                </span>
                                <span v-else-if="data.status === 'pending'" class="text-[10px] bg-blue-50 text-blue-600 border border-blue-200 px-2.5 py-1 rounded font-bold uppercase flex items-center gap-1 w-fit mx-auto dark:bg-blue-900/30 dark:border-blue-800 dark:text-blue-400">
                                    <Clock :size="12"/> Pending
                                </span>
                                <span v-else-if="data.status === 'draft'" class="text-[10px] bg-gray-100 text-gray-600 border border-gray-300 px-2.5 py-1 rounded font-bold uppercase flex items-center gap-1 w-fit mx-auto dark:bg-gray-800 dark:border-gray-700 dark:text-gray-400">
                                    <Edit3 :size="12"/> Draft
                                </span>
                                <span v-else-if="data.status === 'cancelled'" class="text-[10px] bg-red-50 text-red-600 border border-red-200 px-2.5 py-1 rounded font-bold uppercase flex items-center gap-1 w-fit mx-auto dark:bg-red-900/30 dark:border-red-800 dark:text-red-400">
                                    <XCircle :size="12"/> Batal (Void)
                                </span>
                            </template>
                        </Column>

                        <Column header="Keterangan & User">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5" :class="{'opacity-50': data.status === 'cancelled'}">
                                    <span class="text-xs text-gray-700 dark:text-gray-300 max-w-[150px] truncate" :title="data.notes">{{ data.notes || '-' }}</span>
                                    <span class="text-[10px] text-gray-500"><Building2 :size="10" class="inline mb-0.5"/> {{ data.user?.full_name || 'System' }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    <TableActionButton :icon="Eye" :href="route('admin.internal-transfers.show', data.transfer_id)" title="Detail Mutasi" severity="info" />
                                    <TableActionButton v-if="data.status !== 'completed' && data.status !== 'cancelled'" :icon="Edit3" :href="route('admin.internal-transfers.edit', data.transfer_id)" title="Edit Mutasi" severity="success" />
                                    <TableActionButton v-if="data.status === 'completed'" :icon="XCircle" severity="warning" title="Batalkan Mutasi (Void)" @click="openCancelModal(data)" />
                                    <TableActionButton v-if="data.status === 'cancelled'" :icon="Trash2" severity="danger" title="Hapus Permanen" @click="forceDestroy(data.transfer_id)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
                
                <template #mobile="{ item: data }">
                    <div class="p-3">
                        <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-100 dark:border-gray-700 shadow-sm flex flex-col gap-3 relative overflow-hidden" :class="{'opacity-60': data.status === 'cancelled'}">
                            <div class="flex justify-between items-start">
                                <div class="flex items-center gap-2">
                                    <div class="w-8 h-8 rounded bg-indigo-50 dark:bg-indigo-900/30 text-indigo-600 flex items-center justify-center">
                                        <ArrowRightLeft :size="16" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="font-bold text-sm text-gray-900 dark:text-white font-mono">{{ data.transfer_number }}</span>
                                        <span class="text-[10px] text-gray-500">{{ formatDate(data.transfer_date) }}</span>
                                    </div>
                                </div>
                                <span v-if="data.status === 'completed'" class="text-[10px] bg-green-50 text-green-600 border border-green-200 px-2 py-0.5 rounded font-bold uppercase flex items-center gap-0.5"><CheckCircle2 :size="10" /> Berhasil</span>
                                <span v-else-if="data.status === 'pending'" class="text-[10px] bg-blue-50 text-blue-600 border border-blue-200 px-2 py-0.5 rounded font-bold uppercase flex items-center gap-0.5"><Clock :size="10" /> Pending</span>
                                <span v-else-if="data.status === 'draft'" class="text-[10px] bg-gray-100 text-gray-600 border border-gray-300 px-2 py-0.5 rounded font-bold uppercase flex items-center gap-0.5"><Edit3 :size="10" /> Draft</span>
                                <span v-else-if="data.status === 'cancelled'" class="text-[10px] bg-red-50 text-red-600 border border-red-200 px-2 py-0.5 rounded font-bold uppercase flex items-center gap-0.5"><XCircle :size="10" /> Void</span>
                            </div>
                            
                            <div class="flex justify-between items-center text-xs bg-gray-50 dark:bg-gray-900/50 p-2 rounded-lg">
                                <div class="flex flex-col">
                                    <span class="text-[9px] text-gray-400 font-bold uppercase">Sumber</span>
                                    <span class="font-bold text-red-600 dark:text-red-400 truncate max-w-[100px]">{{ data.from_account?.bank_name }}</span>
                                </div>
                                <ArrowRightLeft :size="12" class="text-gray-300 mx-1 shrink-0" />
                                <div class="flex flex-col text-right">
                                    <span class="text-[9px] text-gray-400 font-bold uppercase">Tujuan</span>
                                    <span class="font-bold text-green-600 dark:text-green-400 truncate max-w-[100px]">{{ data.to_account?.bank_name }}</span>
                                </div>
                            </div>
                            
                            <div class="flex justify-between items-end mt-1">
                                <div class="flex flex-col">
                                    <span class="text-[10px] text-gray-500">Nominal Mutasi:</span>
                                    <span class="font-black text-indigo-600 dark:text-indigo-400 text-lg font-mono leading-none">{{ formatCurrency(data.amount) }}</span>
                                    <span v-if="data.admin_fee_amount > 0" class="text-[10px] text-red-500 font-bold mt-0.5">+ Admin {{ formatCurrency(data.admin_fee_amount) }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <Link :href="route('admin.internal-transfers.show', data.transfer_id)" class="w-8 h-8 rounded bg-blue-50 hover:bg-blue-100 dark:bg-blue-900/30 text-blue-600 flex items-center justify-center transition-colors">
                                        <Eye :size="14" />
                                    </Link>
                                    <Link v-if="data.status !== 'completed' && data.status !== 'cancelled'" :href="route('admin.internal-transfers.edit', data.transfer_id)" class="w-8 h-8 rounded bg-green-50 hover:bg-green-100 dark:bg-green-900/30 text-green-600 flex items-center justify-center transition-colors">
                                        <Edit3 :size="14" />
                                    </Link>
                                    <button v-if="data.status === 'completed'" @click="openCancelModal(data)" class="w-8 h-8 rounded bg-amber-50 hover:bg-amber-100 dark:bg-amber-900/30 text-amber-600 flex items-center justify-center transition-colors">
                                        <XCircle :size="14" />
                                    </button>
                                    <button v-if="data.status === 'cancelled'" @click="forceDestroy(data.transfer_id)" class="w-8 h-8 rounded bg-red-600 hover:bg-red-700 text-white flex items-center justify-center transition-colors">
                                        <Trash2 :size="14" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>
            <DataTablePaginator :totalRecords="transfers.total" :rows="transfers.per_page" :first="(transfers.current_page - 1) * transfers.per_page" @page="(e) => router.get(route('admin.internal-transfers.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" />
        </div>

        <Modal :show="showCancelModal" header="Tarik/Batalkan Mutasi Internal" maxWidth="md" @close="showCancelModal = false">
            <form @submit.prevent="submitCancel" class="p-2">
                <div class="mb-4 p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg text-sm">
                    <p class="font-bold text-amber-800 dark:text-amber-400 mb-1">Peringatan Akuntansi!</p>
                    <p class="text-amber-700 dark:text-amber-500 text-xs">Membatalkan mutasi ini akan menghasilkan <strong>Jurnal Pembalik (Reversal)</strong> secara otomatis pada Buku Besar. Uang akan dikembalikan secara sistematis ke rekening asal.</p>
                </div>

                <TextareaInput v-model="cancelForm.cancel_reason" label="Alasan Pembatalan *" required placeholder="Cth: Salah input nominal atau salah pilih rekening..." :rows="3" :errorMessage="cancelForm.errors.cancel_reason" />
                
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Konfirmasi Batal" :isLoading="cancelForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600 shadow-md" />
                </div>
            </form>
        </Modal>

    </AuthenticatedLayout>
</template>
