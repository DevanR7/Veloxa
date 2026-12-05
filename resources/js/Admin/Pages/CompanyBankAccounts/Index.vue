<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import Column from 'primevue/column';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import { 
    Landmark, Search, Plus, Archive, Edit, RotateCcw, 
    Trash2, CreditCard, Building2, Eye, FileText, 
    ShoppingCart, Globe, BookOpen, AlertTriangle, ShieldAlert
} from 'lucide-vue-next';

const props = defineProps({
    accounts: Object,
    filters: Object,
});

const { hasPermission } = usePermissions();

const canCreate = computed(() => hasPermission('create-bank-accounts'));
const canEdit = computed(() => hasPermission('edit-bank-accounts'));
const canDelete = computed(() => hasPermission('delete-bank-accounts'));

const search = ref(props.filters.search || '');
const isTrash = ref(props.filters.status === 'trash');

const tabOptions = [
    { label: 'Rekening Aktif', value: false, icon: Landmark },
    { label: 'Arsip', value: true, icon: Archive }
];

watch(search, throttle((value) => {
    router.get(route('admin.company-bank-accounts.index'), { search: value, status: isTrash.value ? 'trash' : null }, { preserveState: true, replace: true });
}, 300));

watch(isTrash, (newValue) => {
    router.get(route('admin.company-bank-accounts.index'), { status: newValue ? 'trash' : null, search: search.value }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.company-bank-accounts.index'), { page: event.page + 1, per_page: event.rows, search: search.value, status: isTrash.value ? 'trash' : null }, { preserveState: true, preserveScroll: true });
};

// Archive Modal State (Rule 7: Amber Warning)
const showArchiveModal = ref(false);
const accountToArchive = ref(null);
const isArchiving = ref(false);

const requestArchive = (account) => {
    accountToArchive.value = account;
    showArchiveModal.value = true;
};

const executeArchive = () => {
    if (!accountToArchive.value) return;
    isArchiving.value = true;
    router.delete(route('admin.company-bank-accounts.destroy', accountToArchive.value.company_bank_account_id), {
        preserveScroll: true,
        onSuccess: () => {
            showArchiveModal.value = false;
            accountToArchive.value = null;
        },
        onFinish: () => {
            isArchiving.value = false;
        }
    });
};

// Restore Modal State (Rule 7: Emerald Success)
const showRestoreModal = ref(false);
const accountToRestore = ref(null);
const isRestoring = ref(false);

const requestRestore = (account) => {
    accountToRestore.value = account;
    showRestoreModal.value = true;
};

const executeRestore = () => {
    if (!accountToRestore.value) return;
    isRestoring.value = true;
    router.patch(route('admin.company-bank-accounts.restore', accountToRestore.value.company_bank_account_id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            showRestoreModal.value = false;
            accountToRestore.value = null;
        },
        onFinish: () => {
            isRestoring.value = false;
        }
    });
};

// Force Delete Modal State (Rule 7: Red Danger / Amber Warning if protected)
const showForceDeleteModal = ref(false);
const accountToForceDelete = ref(null);
const isForceDeleting = ref(false);

const requestForceDelete = (account) => {
    accountToForceDelete.value = account;
    showForceDeleteModal.value = true;
};

const executeForceDelete = () => {
    if (!accountToForceDelete.value || accountToForceDelete.value.can_force_delete === false) return;
    isForceDeleting.value = true;
    router.delete(route('admin.company-bank-accounts.force-delete', accountToForceDelete.value.company_bank_account_id), {
        preserveScroll: true,
        onSuccess: () => {
            showForceDeleteModal.value = false;
            accountToForceDelete.value = null;
        },
        onFinish: () => {
            isForceDeleting.value = false;
        }
    });
};
</script>

<template>
    <Head title="Akun Bank Perusahaan" />

    <AuthenticatedLayout>
        <PageHeader title="Akun Bank Perusahaan" subtitle="Kelola rekening penerimaan dan pengeluaran operasional bisnis.">
            <Link :href="route('admin.company-bank-accounts.create')" v-if="!isTrash && canCreate">
                <PrimaryButton :icon="Plus" label="Tambah Rekening" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-md shadow-sm border border-gray-200 dark:border-gray-800">
            <!-- Filter Toolbar (Rule 4: Two-tier layout separated by divider) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-t-md space-y-3">
                <div class="flex items-center justify-between">
                    <TabSwitcher v-model="isTrash" :options="tabOptions" />
                    <span class="text-xs text-gray-500 font-medium hidden sm:inline">
                        Total: {{ accounts.total }} Rekening
                    </span>
                </div>

                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>

                <div class="flex items-center justify-between gap-4">
                    <div class="w-full sm:w-80">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari bank, nomor, atau atas nama..." />
                    </div>
                </div>
            </div>

            <ResponsiveTable :items="accounts.data">
                <template #desktop>
                    <DataTable :value="accounts.data" dataKey="company_bank_account_id" :paginator="false" hoverableRows>
                        
                        <Column field="bank_name" header="Informasi Bank">
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-md bg-indigo-50 text-indigo-600 dark:bg-indigo-900/30 dark:text-indigo-400 flex items-center justify-center shrink-0 border border-indigo-100 dark:border-indigo-800">
                                        <Landmark :size="18" />
                                    </div>
                                    <div class="flex flex-col">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-gray-900 dark:text-gray-100 text-sm">{{ data.bank_name }}</span>
                                            <span v-if="data.bank_name.toLowerCase().includes('midtrans') || data.account?.account_number === '1101.99'" class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-purple-50 text-purple-700 dark:bg-purple-950/40 dark:text-purple-300 border border-purple-200 dark:border-purple-800">
                                                Gateway Penampung
                                            </span>
                                        </div>
                                        <span class="text-xs font-mono text-gray-600 dark:text-gray-400">{{ data.account_number || '-' }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Pemilik & Cabang">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-semibold text-xs text-gray-800 dark:text-gray-200">{{ data.account_name }}</span>
                                    <span class="text-[11px] flex items-center gap-1 text-gray-500">
                                        <Building2 :size="12" />
                                        {{ data.branch_id ? data.branch.name : 'Kantor Pusat (HQ)' }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Akun COA (Buku Besar)">
                            <template #body="{ data }">
                                <div class="flex items-center gap-1.5 text-xs text-gray-700 dark:text-gray-300 font-mono">
                                    <BookOpen :size="14" class="text-gray-400 shrink-0" />
                                    <span v-if="data.account">
                                        <strong class="text-gray-900 dark:text-gray-100">{{ data.account.account_number }}</strong> - {{ data.account.account_name }}
                                    </span>
                                    <span v-else class="text-gray-400 italic font-sans text-xs">Belum dihubungkan</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Visibilitas Kanal" style="width: 18%">
                            <template #body="{ data }">
                                <div class="flex items-center gap-2.5">
                                    <!-- Invoice Penjualan -->
                                    <span v-tooltip.top="'Tampil di Invoice Penjualan'" :class="data.show_in_invoice ? 'text-blue-500' : 'text-gray-300 dark:text-gray-700'">
                                        <CreditCard :size="16" />
                                    </span>
            
                                    <!-- Purchase Order -->
                                    <span v-tooltip.top="'Tampil di Purchase Order'" :class="data.show_in_purchase_order ? 'text-purple-500' : 'text-gray-300 dark:text-gray-700'">
                                        <ShoppingCart :size="16" />
                                    </span>
            
                                    <!-- PDF Ekspor -->
                                    <span v-tooltip.top="'Tampil di PDF Ekspor'" :class="data.show_in_pdf ? 'text-orange-500' : 'text-gray-300 dark:text-gray-700'">
                                        <FileText :size="16" />
                                    </span>
 
                                    <!-- Portal Klien B2B -->
                                    <span v-tooltip.top="'Tampil di Portal Klien B2B'" :class="data.show_in_client_portal ? 'text-emerald-500' : 'text-gray-300 dark:text-gray-700'">
                                        <Eye :size="16" />
                                    </span>

                                    <!-- Website Publik / Marketplace -->
                                    <span v-tooltip.top="'Tersedia di Website Publik / Marketplace'" :class="data.show_in_web ? 'text-sky-500' : 'text-gray-300 dark:text-gray-700'">
                                        <Globe :size="16" />
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Status" style="width: 10%">
                            <template #body="{ data }">
                                <span v-if="data.is_active" class="px-2.5 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-400 dark:border-emerald-800">Aktif</span>
                                <span v-else class="px-2.5 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700">Nonaktif</span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <template v-if="!isTrash">
                                        <TableActionButton v-if="canEdit" :icon="Edit" :href="route('admin.company-bank-accounts.edit', data.company_bank_account_id)" title="Edit" severity="secondary" />
                                        <TableActionButton v-if="canDelete" :icon="Archive" @click="requestArchive(data)" title="Arsipkan Rekening" severity="warn" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton v-if="canDelete" :icon="RotateCcw" @click="requestRestore(data)" title="Pulihkan Rekening" severity="success" />
                                        <TableActionButton v-if="canDelete" :icon="Trash2" @click="requestForceDelete(data)" title="Hapus Permanen" severity="danger" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                        
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col">
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-gray-900 dark:text-gray-100 text-sm">{{ data.bank_name }}</span>
                                    <span v-if="data.bank_name.toLowerCase().includes('midtrans') || data.account?.account_number === '1101.99'" class="px-1.5 py-0.5 rounded text-[9px] font-semibold bg-purple-50 text-purple-700 dark:bg-purple-950/40 dark:text-purple-300 border border-purple-200 dark:border-purple-800">
                                        Gateway Penampung
                                    </span>
                                </div>
                                <span class="font-mono text-xs text-gray-600 dark:text-gray-400 mt-0.5">{{ data.account_number || '-' }} a.n {{ data.account_name }}</span>
                                <span class="text-[11px] text-gray-500 mt-1 flex items-center gap-1">
                                    <Building2 :size="12" /> {{ data.branch_id ? data.branch.name : 'Kantor Pusat (HQ)' }}
                                </span>
                            </div>
                            <span v-if="data.is_active" class="px-2 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-emerald-50 text-emerald-600 border-emerald-200">Aktif</span>
                            <span v-else class="px-2 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200">Nonaktif</span>
                        </div>

                        <!-- Info COA & Channel Badges on Mobile -->
                        <div class="flex flex-wrap items-center gap-1.5 pt-1 text-[11px]">
                            <span v-if="data.account" class="px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-mono text-[10px]">
                                COA: {{ data.account.account_number }}
                            </span>
                            <span v-if="data.show_in_invoice" class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-blue-50 text-blue-700 dark:bg-blue-950/40 dark:text-blue-400">
                                [Invoice]
                            </span>
                            <span v-if="data.show_in_purchase_order" class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-purple-50 text-purple-700 dark:bg-purple-950/40 dark:text-purple-400">
                                [PO]
                            </span>
                            <span v-if="data.show_in_pdf" class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-orange-50 text-orange-700 dark:bg-orange-950/40 dark:text-orange-400">
                                [PDF]
                            </span>
                            <span v-if="data.show_in_client_portal" class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400">
                                [Portal B2B]
                            </span>
                            <span v-if="data.show_in_web" class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-sky-50 text-sky-700 dark:bg-sky-950/40 dark:text-sky-400">
                                [Web Publik]
                            </span>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="!isTrash">
                                <SecondaryButton v-if="canEdit" :icon="Edit" label="Edit" :href="route('admin.company-bank-accounts.edit', data.company_bank_account_id)" class="!text-xs" />
                                <SecondaryButton v-if="canDelete" :icon="Archive" label="Arsip" @click="requestArchive(data)" severity="warn" class="!text-xs" />
                            </template>
                            <template v-else>
                                <SecondaryButton v-if="canDelete" :icon="RotateCcw" label="Pulihkan" @click="requestRestore(data)" severity="success" class="!text-xs" />
                                <SecondaryButton v-if="canDelete" :icon="Trash2" label="Hapus Permanen" @click="requestForceDelete(data)" severity="danger" class="!text-xs" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="accounts.total" :rows="accounts.per_page" :first="(accounts.current_page - 1) * accounts.per_page" @page="onPageChange" />
        </div>

        <!-- Semantic Confirmation Modals (Rule 7: Standardized BottomSheet) -->

        <!-- 1. Archive Modal (Rule 7: Amber Warning) -->
        <BottomSheet v-model:visible="showArchiveModal" title="Arsipkan Rekening">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4 ring-8 ring-amber-50/50 dark:ring-amber-950/20">
                    <Archive :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Arsipkan Rekening Bank?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Rekening <span class="font-semibold text-gray-800 dark:text-gray-200">"{{ accountToArchive?.bank_name }} - {{ accountToArchive?.account_number }}"</span> akan dipindahkan ke tab Arsip dan tidak muncul di opsi transaksi baru.
                </p>
                <div class="flex items-center justify-center gap-3 mt-6 w-full">
                    <SecondaryButton label="Batal" @click="showArchiveModal = false" :disabled="isArchiving" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Ya, Arsipkan" 
                        :icon="Archive" 
                        severity="warn" 
                        @click="executeArchive" 
                        :isLoading="isArchiving" 
                        class="w-full sm:w-auto !bg-amber-600 hover:!bg-amber-700 !border-amber-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- 2. Restore Modal (Rule 7: Emerald Success) -->
        <BottomSheet v-model:visible="showRestoreModal" title="Pulihkan Rekening">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-4 ring-8 ring-emerald-50/50 dark:ring-emerald-950/20">
                    <RotateCcw :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Pulihkan Rekening Bank?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Rekening <span class="font-semibold text-gray-800 dark:text-gray-200">"{{ accountToRestore?.bank_name }} - {{ accountToRestore?.account_number }}"</span> akan diaktifkan kembali dan tersedia pada opsi transaksi.
                </p>
                <div class="flex items-center justify-center gap-3 mt-6 w-full">
                    <SecondaryButton label="Batal" @click="showRestoreModal = false" :disabled="isRestoring" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Ya, Pulihkan" 
                        :icon="RotateCcw" 
                        severity="success" 
                        @click="executeRestore" 
                        :isLoading="isRestoring" 
                        class="w-full sm:w-auto !bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- 3. Force Delete Modal (Rule 7: Red Danger or Amber Protected) -->
        <BottomSheet v-model:visible="showForceDeleteModal" :title="accountToForceDelete?.can_force_delete === false ? 'Penghapusan Dilindungi' : 'Hapus Permanen'">
            <!-- KASUS A: Rekening Memiliki Riwayat Transaksi (DILINDUNGI) -->
            <div v-if="accountToForceDelete?.can_force_delete === false" class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4 ring-8 ring-amber-50/50 dark:ring-amber-950/20">
                    <ShieldAlert :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Tidak Dapat Dihapus Permanen
                </h3>
                <p class="text-xs text-gray-600 dark:text-gray-300 max-w-sm leading-relaxed">
                    Rekening <span class="font-semibold text-gray-800 dark:text-gray-100">"{{ accountToForceDelete?.bank_name }} - {{ accountToForceDelete?.account_number }}"</span> telah digunakan pada riwayat transaksi perbankan/jurnal keuangan ERP.
                </p>
                <div class="my-4 p-3 bg-amber-50/80 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/60 rounded-md text-xs text-amber-800 dark:text-amber-300 text-left space-y-1.5 max-w-sm">
                    <div class="flex items-center gap-1.5 font-bold">
                        <AlertTriangle :size="14" class="text-amber-600 dark:text-amber-400 shrink-0" />
                        <span>Kepatuhan Audit Keuangan:</span>
                    </div>
                    <p class="text-[11px] leading-relaxed">
                        Data ini memiliki catatan transaksi akuntansi. Demi menjaga keseimbangan buku besar, laporan laba rugi, dan jejak audit, rekening ini <strong>hanya boleh diarsipkan</strong> dan tidak dapat dihapus permanen.
                    </p>
                </div>
                <div class="flex items-center justify-center gap-3 mt-4 w-full">
                    <PrimaryButton 
                        label="Saya Mengerti" 
                        severity="secondary" 
                        @click="showForceDeleteModal = false" 
                        class="w-full sm:w-auto" 
                    />
                </div>
            </div>

            <!-- KASUS B: Rekening Bersih (AMAN DIHAPUS) -->
            <div v-else class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 ring-8 ring-red-50/50 dark:ring-red-950/20">
                    <AlertTriangle :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Hapus Rekening Permanen?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Rekening <span class="font-semibold text-gray-800 dark:text-gray-200">"{{ accountToForceDelete?.bank_name }} - {{ accountToForceDelete?.account_number }}"</span> belum memiliki transaksi dan akan dihapus secara total dari basis data.
                </p>
                <div class="flex items-center justify-center gap-3 mt-6 w-full">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" :disabled="isForceDeleting" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Hapus Permanen" 
                        :icon="Trash2" 
                        severity="danger" 
                        @click="executeForceDelete" 
                        :isLoading="isForceDeleting" 
                        class="w-full sm:w-auto !bg-red-600 hover:!bg-red-700 !border-red-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
