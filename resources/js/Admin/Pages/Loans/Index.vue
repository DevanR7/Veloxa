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
import StatCard from '@/Components/Dashboard/StatCard.vue';

import { Search, Plus, Trash2, XCircle, CheckCircle2, Eye, Clock, FilePlus, Landmark, Send, CalendarDays, WalletCards, Receipt } from 'lucide-vue-next';

const props = defineProps({ 
    loans: Object, 
    stats: Object, 
    filters: Object 
});
const confirm = useConfirm();

const search = ref(props.filters?.search || '');
const start_date = ref(props.filters?.start_date ? new Date(props.filters.start_date) : null);
const end_date = ref(props.filters?.end_date ? new Date(props.filters.end_date) : null);
const activeTab = ref(props.filters?.tab || 'all');

const tabOptions = [
    { label: 'Semua Pinjaman', value: 'all', icon: Landmark },
    { label: 'Draft', value: 'draft', icon: FilePlus },
    { label: 'Pending Approval', value: 'pending', icon: Clock },
    { label: 'Aktif', value: 'active', icon: WalletCards },
    { label: 'Lunas', value: 'paid_off', icon: CheckCircle2 },
    { label: 'Void', value: 'cancelled', icon: XCircle },
];

const parseDate = (dObj) => dObj ? `${dObj.getFullYear()}-${String(dObj.getMonth() + 1).padStart(2, '0')}-${String(dObj.getDate()).padStart(2, '0')}` : null;

watch([search, start_date, end_date, activeTab], throttle(([s, sd, ed, tab]) => {
    router.get(route('admin.loans.index'), { search: s, start_date: parseDate(sd), end_date: parseDate(ed), tab: tab }, { preserveState: true, replace: true });
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const showCancelModal = ref(false);
const selectedLoan = ref(null);
const cancelForm = useForm({ cancel_reason: '' });

const openCancelModal = (loan) => {
    selectedLoan.value = loan;
    cancelForm.cancel_reason = '';
    showCancelModal.value = true;
};

const submitCancel = () => {
    cancelForm.delete(route('admin.loans.cancel', selectedLoan.value.loan_id), {
        preserveScroll: true,
        onSuccess: () => { showCancelModal.value = false; }
    });
};

const forceDestroy = (id) => {
    confirm.require({
        message: 'Hapus data pinjaman ini secara permanen dari database? Nomor urut dokumen akan dibebaskan sepenuhnya.',
        header: 'Hapus Permanen',
        icon: 'pi pi-trash',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.loans.forceDelete', id), { preserveScroll: true })
    });
};

const submitLoan = (id) => {
    router.post(route('admin.loans.submit', id), {}, { preserveScroll: true });
};
</script>

<template>
    <Head title="Manajemen Pinjaman" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Pinjaman (Loans)" subtitle="Catat dan kelola penerimaan pinjaman perusahaan dengan otorisasi persetujuan.">
            <Link :href="route('admin.loans.create')">
                <PrimaryButton :icon="Plus" label="Catat Pinjaman Baru" />
            </Link>
        </PageHeader>

        <!-- STATISTIC GRID (AMAN DARI CRASH) -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-6 mb-6">
            <StatCard title="Sisa Hutang Berjalan" :value="stats?.remainingBalance || 0" :icon="WalletCards" color="orange" :isCurrency="true" />
            <StatCard title="Total Pokok Pinjaman" :value="stats?.totalPrincipal || 0" :icon="Landmark" color="primary" :isCurrency="true" />
            <StatCard title="Total Bunga Dibayar" :value="stats?.totalInterest || 0" :icon="Receipt" color="red" :isCurrency="true" />
            <StatCard title="Pinjaman Lunas" :value="(stats?.totalPaidOff || 0) + ' Dokumen'" :icon="CheckCircle2" color="green" :isCurrency="false" />
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="w-full overflow-x-auto pb-1">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                </div>
                
                <div class="flex flex-col sm:flex-row gap-3 w-full items-center justify-between">
                    <div class="flex flex-col sm:flex-row gap-2 w-full">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari no dokumen / kreditur / referensi..." class="w-full sm:flex-1 lg:max-w-md" />
                        <DateInput v-model="start_date" placeholder="Dari Tanggal" class="w-full sm:w-44" />
                        <DateInput v-model="end_date" placeholder="Sampai Tanggal" class="w-full sm:w-44" />
                    </div>
                    <span class="text-xs text-gray-500 font-medium hidden lg:block whitespace-nowrap">{{ loans.total }} Dokumen</span>
                </div>
            </div>

            <ResponsiveTable :items="loans.data">
                <template #desktop>
                    <DataTable :value="loans.data" dataKey="loan_id" :paginator="false" hoverableRows>
                        <Column field="loan_number" header="Nomor Dokumen & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5" :class="{'opacity-50': data.status === 'cancelled'}">
                                    <span class="font-bold text-gray-900 dark:text-white font-mono tracking-wider">{{ data.loan_number }}</span>
                                    <span class="text-[11px] font-bold text-indigo-600 dark:text-indigo-400 flex items-center gap-1">
                                        <CalendarDays :size="10"/> {{ formatDate(data.loan_date) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Kreditur & Referensi" sortable field="lender_name">
                            <template #body="{ data }">
                                <div class="flex flex-col" :class="{'opacity-50': data.status === 'cancelled'}">
                                    <span class="text-sm font-bold text-gray-800 dark:text-gray-200">{{ data.lender_name }}</span>
                                    <span v-if="data.reference_number" class="text-[10px] text-gray-500 uppercase tracking-widest mt-0.5">REF: {{ data.reference_number }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Status" align="center">
                            <template #body="{ data }">
                                <span v-if="data.status === 'draft'" class="text-[10px] bg-gray-100 text-gray-600 px-2 py-1 rounded font-bold uppercase w-fit mx-auto border border-gray-200">Draft</span>
                                <span v-else-if="data.status === 'pending'" class="text-[10px] bg-indigo-50 text-indigo-600 px-2 py-1 rounded font-bold uppercase border border-indigo-200">Pending</span>
                                <span v-else-if="data.status === 'active'" class="text-[10px] bg-amber-50 text-amber-600 px-2 py-1 rounded font-bold uppercase border border-amber-200 flex items-center gap-1 w-fit mx-auto"><Clock :size="12"/> Aktif</span>
                                <span v-else-if="data.status === 'paid_off'" class="text-[10px] bg-green-50 text-green-600 px-2 py-1 rounded font-bold uppercase border border-green-200 flex items-center gap-1 w-fit mx-auto"><CheckCircle2 :size="12"/> Lunas</span>
                                <span v-else class="text-[10px] bg-red-50 text-red-600 px-2 py-1 rounded font-bold uppercase border border-red-200 flex items-center gap-1 w-fit mx-auto"><XCircle :size="12"/> Void</span>
                            </template>
                        </Column>

                        <Column field="principal_amount" header="Total Pinjaman" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-bold text-gray-700 dark:text-gray-300 font-mono text-sm" :class="{'opacity-50 line-through': data.status === 'cancelled'}">{{ formatCurrency(data.principal_amount) }}</span>
                            </template>
                        </Column>

                        <Column field="remaining_balance" header="Sisa Hutang" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-black text-indigo-600 dark:text-indigo-400 font-mono text-base" :class="{'opacity-50 line-through': data.status === 'cancelled'}">{{ formatCurrency(data.remaining_balance) }}</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 7rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    <TableActionButton :icon="Eye" :href="route('admin.loans.show', data.loan_id)" title="Detail & Proses" severity="info" />
                                    
                                    <TableActionButton v-if="data.status === 'draft'" :icon="Send" severity="success" title="Ajukan Approval" @click="submitLoan(data.loan_id)" />
                                    
                                    <!-- LOGIKA BENAR: Semua kecuali cancelled harus Void dulu -->
                                    <TableActionButton v-if="['draft', 'pending', 'active', 'paid_off'].includes(data.status)" :icon="XCircle" severity="warning" title="Batalkan Dokumen (Void)" @click="openCancelModal(data)" />
                                    
                                    <!-- LOGIKA BENAR: Hanya Cancelled yang boleh dihapus permanen -->
                                    <TableActionButton v-if="data.status === 'cancelled'" :icon="Trash2" severity="danger" title="Hapus Permanen" @click="forceDestroy(data.loan_id)" />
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
                                        <Landmark :size="16" />
                                    </div>
                                    <div class="flex flex-col">
                                        <span class="font-bold text-sm text-gray-900 dark:text-white font-mono">{{ data.loan_number }}</span>
                                        <span class="text-[10px] text-gray-500">{{ formatDate(data.loan_date) }}</span>
                                    </div>
                                </div>
                                <span v-if="data.status === 'draft'" class="text-[9px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded font-bold uppercase">Draft</span>
                                <span v-else-if="data.status === 'pending'" class="text-[9px] bg-indigo-50 text-indigo-600 border border-indigo-200 px-2 py-0.5 rounded font-bold uppercase">Pending</span>
                                <span v-else-if="data.status === 'active'" class="text-[9px] bg-amber-50 text-amber-600 border border-amber-200 px-2 py-0.5 rounded font-bold uppercase flex items-center gap-0.5"><Clock :size="10" /> Aktif</span>
                                <span v-else-if="data.status === 'paid_off'" class="text-[9px] bg-green-50 text-green-600 border border-green-200 px-2 py-0.5 rounded font-bold uppercase flex items-center gap-0.5"><CheckCircle2 :size="10" /> Lunas</span>
                                <span v-else class="text-[9px] bg-red-50 text-red-600 border border-red-200 px-2 py-0.5 rounded font-bold uppercase flex items-center gap-0.5"><XCircle :size="10" /> Void</span>
                            </div>
                            
                            <div class="flex flex-col text-sm bg-gray-50 dark:bg-gray-900/50 p-2 rounded-lg">
                                <span class="text-[9px] text-gray-400 font-bold uppercase">Kreditur</span>
                                <span class="font-bold text-gray-800 dark:text-gray-200 truncate">{{ data.lender_name }}</span>
                                <span v-if="data.reference_number" class="text-[10px] text-gray-500 truncate mt-0.5">Ref: {{ data.reference_number }}</span>
                            </div>
                            
                            <div class="flex justify-between items-end mt-1">
                                <div class="flex flex-col">
                                    <span class="text-[10px] text-gray-500">Sisa Hutang:</span>
                                    <span class="font-black text-indigo-600 dark:text-indigo-400 text-lg font-mono leading-none">{{ formatCurrency(data.remaining_balance) }}</span>
                                    <span class="text-[9px] text-gray-400 mt-0.5">Pokok: {{ formatCurrency(data.principal_amount) }}</span>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <Link :href="route('admin.loans.show', data.loan_id)" class="w-8 h-8 rounded bg-blue-50 hover:bg-blue-100 dark:bg-blue-900/30 text-blue-600 flex items-center justify-center transition-colors">
                                        <Eye :size="14" />
                                    </Link>
                                    
                                    <!-- LOGIKA BENAR: Untuk Mobile View -->
                                    <button v-if="['draft', 'pending', 'active', 'paid_off'].includes(data.status)" @click="openCancelModal(data)" class="w-8 h-8 rounded bg-amber-50 hover:bg-amber-100 dark:bg-amber-900/30 text-amber-600 flex items-center justify-center transition-colors">
                                        <XCircle :size="14" />
                                    </button>
                                    <button v-if="data.status === 'cancelled'" @click="forceDestroy(data.loan_id)" class="w-8 h-8 rounded bg-red-600 hover:bg-red-700 text-white flex items-center justify-center transition-colors">
                                        <Trash2 :size="14" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="loans.total" :rows="loans.per_page" :first="(loans.current_page - 1) * loans.per_page" @page="(e) => router.get(route('admin.loans.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" />
        </div>

        <Modal :show="showCancelModal" header="Batalkan Dokumen Pinjaman (Void)" maxWidth="md" @close="showCancelModal = false">
            <form @submit.prevent="submitCancel" class="p-2">
                <div class="mb-4 p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg text-sm">
                    <p class="font-bold text-amber-800 dark:text-amber-400 mb-1">Perhatian Akuntansi!</p>
                    <p class="text-amber-700 dark:text-amber-500 text-xs">Jurnal akuntansi terkait penerimaan uang akan dibalikkan secara otomatis <span class="font-bold underline">(jika pinjaman berstatus Aktif)</span>. Nomor dokumen <span class="font-mono font-bold">{{ selectedLoan?.loan_number }}</span> akan dilepas agar dapat digunakan kembali secara Gapless.</p>
                </div>
                <TextareaInput v-model="cancelForm.cancel_reason" label="Alasan Pembatalan *" required placeholder="Cth: Salah input nilai atau kreditur..." :rows="3" :errorMessage="cancelForm.errors.cancel_reason" />
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Konfirmasi Void" :isLoading="cancelForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600 shadow-md" />
                </div>
            </form>
        </Modal>

    </AuthenticatedLayout>
</template>
