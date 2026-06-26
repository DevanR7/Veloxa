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

import { Search, Plus, FileEdit, Trash2, Landmark, CalendarDays, Eye, CheckCircle2, Clock, XCircle, FilePlus, CheckCircle } from 'lucide-vue-next';

const props = defineProps({ 
    loans: Object, 
    totalActiveLoans: Number, 
    filters: Object 
});
const confirm = useConfirm();

const search = ref(props.filters?.search || '');
const start_date = ref(props.filters?.start_date ? new Date(props.filters.start_date) : null);
const end_date = ref(props.filters?.end_date ? new Date(props.filters.end_date) : null);
const activeTab = ref(props.filters?.tab || 'active');

const tabOptions = [
    { label: 'Draft', value: 'draft', icon: FilePlus },
    { label: 'Pinjaman Aktif', value: 'active', icon: Clock },
    { label: 'Lunas', value: 'paid_off', icon: CheckCircle2 },
    { label: 'Dibatalkan (Void)', value: 'cancelled', icon: XCircle },
    { label: 'Semua Status', value: 'all', icon: Landmark },
];

const parseDate = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

watch([search, start_date, end_date, activeTab], throttle(([s, sd, ed, tab]) => {
    router.get(route('admin.loans.index'), { search: s, start_date: parseDate(sd), end_date: parseDate(ed), tab: tab }, { preserveState: true, replace: true });
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

// --- MODAL & FUNGSI AKSI ---

// 1. Aktivasi Dokumen Draft
const activateLoan = (id) => {
    confirm.require({
        message: 'Posting jurnal akuntansi untuk pinjaman ini? Saldo Kas dan Hutang akan bertambah sesuai nominal.',
        header: 'Aktifkan Pinjaman',
        icon: 'pi pi-check-circle',
        acceptClass: 'p-button-primary',
        accept: () => router.post(route('admin.loans.activate', id))
    });
};

// 2. Void Dokumen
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
        onSuccess: () => { showCancelModal.value = false; }
    });
};

// 3. Hapus Permanen (Hanya untuk dokumen Cancelled)
const forceDestroy = (id) => {
    confirm.require({
        message: 'Hapus data pinjaman ini secara permanen dari database? Nomor urut dokumen akan dibebaskan sepenuhnya.',
        header: 'Hapus Permanen',
        icon: 'pi pi-trash',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.loans.forceDelete', id))
    });
};
</script>

<template>
    <Head title="Manajemen Pinjaman" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Pinjaman (Loans)" subtitle="Catat dan kelola pinjaman perusahaan, cicilan, serta rekonsiliasi akun liabilitas.">
            <Link :href="route('admin.loans.create')">
                <PrimaryButton :icon="Plus" label="Tambah Pinjaman" />
            </Link>
        </PageHeader>

        <div class="mb-6 bg-gradient-to-br from-indigo-50 to-blue-50 dark:from-indigo-900/20 dark:to-blue-900/10 border border-indigo-200 dark:border-indigo-800 rounded-2xl p-6 shadow-sm flex items-center justify-between">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-full bg-indigo-100 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0 shadow-sm">
                    <Landmark :size="28" />
                </div>
                <div>
                    <p class="text-xs font-bold text-indigo-600 dark:text-indigo-400 uppercase tracking-widest mb-1">Total Sisa Pinjaman Aktif</p>
                    <p class="text-3xl font-black text-indigo-700 dark:text-indigo-300 font-mono tracking-tight">{{ formatCurrency(totalActiveLoans) }}</p>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-100 dark:border-gray-800">
            
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="w-full overflow-x-auto pb-1">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                </div>
                
                <div class="flex flex-col sm:flex-row gap-3 w-full">
                    <TextInput 
                        v-model="search" 
                        :leftIcon="Search" 
                        placeholder="Cari nomor dokumen, kreditur, atau referensi..." 
                        class="w-full sm:flex-1 lg:max-w-md" 
                    />
                    <DateInput 
                        v-model="start_date" 
                        placeholder="Dari Tanggal" 
                        class="w-full sm:w-44" 
                    />
                    <DateInput 
                        v-model="end_date" 
                        placeholder="Sampai Tanggal" 
                        class="w-full sm:w-44" 
                    />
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
                                <span v-if="data.status === 'draft'" class="text-[10px] bg-gray-100 text-gray-600 px-2 py-1 rounded font-bold uppercase border border-gray-200">Draft</span>
                                <span v-else-if="data.status === 'active'" class="text-[10px] bg-amber-50 text-amber-600 px-2 py-1 rounded font-bold uppercase border border-amber-200">Aktif</span>
                                <span v-else-if="data.status === 'paid_off'" class="text-[10px] bg-green-50 text-green-600 px-2 py-1 rounded font-bold uppercase border border-green-200">Lunas</span>
                                <span v-else class="text-[10px] bg-red-50 text-red-600 px-2 py-1 rounded font-bold uppercase border border-red-200">Void</span>
                            </template>
                        </Column>

                        <Column field="principal_amount" header="Total Pokok" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-bold text-gray-700 dark:text-gray-300 font-mono text-sm" :class="{'opacity-50 line-through': data.status === 'cancelled'}">{{ formatCurrency(data.principal_amount) }}</span>
                            </template>
                        </Column>

                        <Column field="remaining_balance" header="Sisa Saldo" align="right" sortable>
                            <template #body="{ data }">
                                <span class="font-black text-indigo-600 dark:text-indigo-400 font-mono text-base" :class="{'opacity-50 line-through': data.status === 'cancelled'}">{{ formatCurrency(data.remaining_balance) }}</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 8.5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2 gap-1.5">
                                    
                                    <TableActionButton :icon="Eye" :href="route('admin.loans.show', data.loan_id)" title="Detail Pinjaman" severity="info" />
                                    
                                    <template v-if="data.status === 'draft'">
                                        <TableActionButton :icon="CheckCircle" title="Posting Jurnal & Aktifkan" severity="success" @click="activateLoan(data.loan_id)" />
                                        <TableActionButton :icon="FileEdit" :href="route('admin.loans.edit', data.loan_id)" title="Edit Dokumen" severity="secondary" />
                                        <TableActionButton :icon="XCircle" severity="warning" title="Batalkan (Void) Draft" @click="openCancelModal(data)" />
                                    </template>

                                    <template v-if="data.status === 'active' || data.status === 'paid_off'">
                                        <TableActionButton :icon="FileEdit" :href="route('admin.loans.edit', data.loan_id)" title="Edit Pinjaman" severity="secondary" />
                                        <TableActionButton :icon="XCircle" severity="warning" title="Batalkan (Void) Dokumen" @click="openCancelModal(data)" />
                                    </template>
                                    
                                    <template v-if="data.status === 'cancelled'">
                                        <TableActionButton :icon="Trash2" severity="danger" title="Hapus Permanen" @click="forceDestroy(data.loan_id)" />
                                    </template>

                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="loans.total" :rows="loans.per_page" :first="(loans.current_page - 1) * loans.per_page" @page="(e) => router.get(route('admin.loans.index', { page: e.page + 1, ...route().params }), {}, { preserveState: true, preserveScroll: true })" />
        </div>

        <Modal :show="showCancelModal" header="Batalkan Dokumen Pinjaman (Void)" maxWidth="md" @close="showCancelModal = false">
            <form @submit.prevent="submitCancel" class="p-2">
                <div class="mb-4 p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-xl text-sm">
                    <p class="font-bold text-amber-800 dark:text-amber-400 mb-1">Perhatian!</p>
                    <p class="text-amber-700 dark:text-amber-500 text-xs">Jurnal akuntansi akan dibalikkan secara otomatis <span class="font-bold underline">(jika dokumen sudah aktif)</span>. Nomor dokumen <span class="font-mono font-bold">{{ selectedLoan?.loan_number }}</span> akan di-rename menjadi 'CANC' dan nomor aslinya akan dibebaskan untuk dokumen baru.</p>
                </div>
                <TextareaInput v-model="cancelForm.cancel_reason" label="Alasan Pembatalan *" required placeholder="Cth: Salah input nilai / Batal transaksi..." :rows="3" :errorMessage="cancelForm.errors.cancel_reason" />
                <div class="mt-6 flex justify-end gap-3">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" type="button" />
                    <PrimaryButton type="submit" :icon="XCircle" label="Konfirmasi Void" :isLoading="cancelForm.processing" class="!bg-red-600 hover:!bg-red-700 !border-red-600" />
                </div>
            </form>
        </Modal>

    </AuthenticatedLayout>
</template>