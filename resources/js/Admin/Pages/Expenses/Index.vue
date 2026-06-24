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
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Modal from '@/Components/UI/Modal.vue';
import Column from 'primevue/column';

import { Search, Plus, FileEdit, Trash2, ReceiptText, Banknote, CalendarDays, Eye, XCircle, CheckCircle2, Clock } from 'lucide-vue-next';

const props = defineProps({ expenses: Object, totalExpenses: Number, filters: Object });
const confirm = useConfirm();

const search = ref(props.filters?.search || '');
const start_date = ref(props.filters?.start_date ? new Date(props.filters.start_date) : null);
const end_date = ref(props.filters?.end_date ? new Date(props.filters.end_date) : null);
const activeTab = ref(props.filters?.tab || 'active');

const tabOptions = [
    { label: 'Selesai Dibukukan', value: 'active', icon: CheckCircle2 },
    { label: 'Draf & Pending', value: 'draft', icon: Clock },
    { label: 'Dibatalkan (Void)', value: 'cancelled', icon: XCircle },
];

const parseDate = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

watch([search, start_date, end_date, activeTab], throttle(([s, sd, ed, tab]) => {
    router.get(route('admin.expenses.index'), { search: s, start_date: parseDate(sd), end_date: parseDate(ed), tab: tab }, { preserveState: true, replace: true });
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const showCancelModal = ref(false);
const selectedExpense = ref(null);
const cancelForm = useForm({ cancel_reason: '' });

const openCancelModal = (expense) => {
    selectedExpense.value = expense;
    cancelForm.cancel_reason = '';
    showCancelModal.value = true;
};

const submitCancel = () => {
    cancelForm.delete(route('admin.expenses.cancel', selectedExpense.value.expense_id), {
        onSuccess: () => { showCancelModal.value = false; }
    });
};

const forceDestroy = (id) => {
    confirm.require({
        message: 'Hapus permanen dokumen ini? File lampiran struk di server juga akan dihapus.',
        header: 'Hapus Permanen',
        icon: 'pi pi-trash',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.expenses.forceDelete', id))
    });
};
</script>

<template>
    <Head title="Pengeluaran (Expenses)" />

    <AuthenticatedLayout>
        <PageHeader title="Pengeluaran Operasional (Expenses)" subtitle="Manajemen biaya operasional dengan persetujuan manajer dan pusat biaya (Cost Center).">
            <Link :href="route('admin.expenses.create')">
                <PrimaryButton :icon="Plus" label="Catat Pengeluaran" />
            </Link>
        </PageHeader>

        <div class="mb-6 bg-gradient-to-br from-red-50 to-orange-50 dark:from-red-900/20 dark:to-orange-900/10 border border-red-200 dark:border-red-800 rounded-2xl p-6 shadow-sm flex items-center justify-between">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-full bg-red-100 dark:bg-red-900/40 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0 shadow-sm"><ReceiptText :size="28" /></div>
                <div>
                    <p class="text-xs font-bold text-red-600 dark:text-red-400 uppercase tracking-widest mb-1">Total Biaya Sah (Dibukukan)</p>
                    <p class="text-3xl font-black text-red-700 dark:text-red-300 font-mono tracking-tight">{{ formatCurrency(totalExpenses) }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col md:flex-row gap-4 rounded-t-2xl items-center justify-between">
                <TabSwitcher v-model="activeTab" :options="tabOptions" />
                <div class="flex flex-col sm:flex-row gap-2 w-full md:w-auto">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari dokumen/keterangan..." class="w-full sm:w-64" />
                    <DateInput v-model="start_date" placeholder="Dari Tanggal" class="w-full sm:w-36" />
                    <DateInput v-model="end_date" placeholder="Sampai Tanggal" class="w-full sm:w-36" />
                </div>
            </div>

            <ResponsiveTable :items="expenses.data">
                <template #desktop>
                    <DataTable :value="expenses.data" dataKey="expense_id" :paginator="false" hoverableRows>
                        <Column field="expense_number" header="Nomor Bukti & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5" :class="{'opacity-50': data.status==='cancelled'}">
                                    <span class="font-bold text-gray-900 dark:text-white font-mono tracking-wider">{{ data.expense_number }}</span>
                                    <span class="text-[11px] font-bold text-orange-600 dark:text-orange-400 flex items-center gap-1"><CalendarDays :size="10"/> {{ formatDate(data.expense_date) }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Keterangan & Cost Center" style="max-width: 250px;">
                            <template #body="{ data }">
                                <div class="flex flex-col" :class="{'opacity-50': data.status==='cancelled'}">
                                    <span class="text-sm font-semibold text-gray-800 dark:text-gray-200 block truncate" :title="data.description">{{ data.description }}</span>
                                    <span class="text-[10px] text-gray-500 uppercase tracking-widest mt-0.5">{{ data.cost_center ? data.cost_center.name : 'Umum' }} &bull; {{ data.category }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Status" align="center">
                            <template #body="{ data }">
                                <span v-if="data.status === 'draft'" class="text-[10px] bg-gray-100 text-gray-600 px-2 py-1 rounded font-bold uppercase">Draf</span>
                                <span v-else-if="data.status === 'pending_approval'" class="text-[10px] bg-blue-50 text-blue-600 px-2 py-1 rounded font-bold uppercase">Menunggu Appv.</span>
                                <span v-else-if="data.status === 'completed'" class="text-[10px] bg-green-50 text-green-600 px-2 py-1 rounded font-bold uppercase">Selesai Dibukukan</span>
                                <span v-else class="text-[10px] bg-red-50 text-red-600 px-2 py-1 rounded font-bold uppercase">Dibatalkan</span>
                            </template>
                        </Column>

                        <Column field="amount" header="Total Keluar" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-black text-red-600 dark:text-red-400 font-mono text-base" :class="{'opacity-50 line-through': data.status==='cancelled'}">{{ formatCurrency(data.amount) }}</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    <TableActionButton :icon="Eye" :href="route('admin.expenses.show', data.expense_id)" title="Detail Bukti Kas" severity="info" />
                                    <template v-if="data.status === 'draft' || data.status === 'pending_approval'">
                                        <TableActionButton :icon="FileEdit" :href="route('admin.expenses.edit', data.expense_id)" title="Edit Draf" severity="secondary" />
                                        <TableActionButton :icon="XCircle" severity="danger" title="Batalkan Draf" @click="openCancelModal(data)" />
                                    </template>
                                    <template v-else-if="data.status === 'completed'">
                                        <TableActionButton :icon="XCircle" severity="warning" title="Void & Reversal" @click="openCancelModal(data)" />
                                    </template>
                                    <TableActionButton v-if="data.status === 'cancelled'" :icon="Trash2" severity="danger" title="Hapus Permanen" @click="forceDestroy(data.expense_id)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </ResponsiveTable>
            <DataTablePaginator :totalRecords="expenses.total" :rows="expenses.per_page" :first="(expenses.current_page - 1) * expenses.per_page" @page="(e) => router.get(route('admin.expenses.index', { page: e.page + 1, ...route().params }), {}, { preserveState: true, preserveScroll: true })" />
        </div>

        <Modal :show="showCancelModal" header="Batalkan Dokumen Pengeluaran" maxWidth="md" @close="showCancelModal = false">
            <form @submit.prevent="submitCancel" class="p-2">
                <div v-if="selectedExpense?.status === 'completed'" class="mb-4 p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl text-sm">
                    <p class="font-bold text-amber-800 dark:text-amber-400 mb-1">Peringatan Akuntansi!</p>
                    <p class="text-amber-700 dark:text-amber-500 text-xs">Jurnal akuntansi terkait dokumen ini akan dibalikkan secara otomatis ke kas perusahaan. Nomor urut dokumen akan dibebaskan.</p>
                </div>
                <TextareaInput v-model="cancelForm.cancel_reason" label="Alasan Pembatalan *" required placeholder="Cth: Salah input nilai nominal..." :rows="3" :errorMessage="cancelForm.errors.cancel_reason" />
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Konfirmasi Batal" :isLoading="cancelForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600" />
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>