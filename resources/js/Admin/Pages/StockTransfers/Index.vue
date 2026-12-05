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
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Badge from '@/Components/Badge.vue';
import Column from 'primevue/column';

import { 
    Search, 
    Plus, 
    Eye, 
    Truck, 
    ArrowRightLeft, 
    FileEdit, 
    CheckCircle2, 
    Clock, 
    ShieldCheck,
    XCircle, 
    Edit, 
    FilterX, 
    ArrowRight, 
    Building2,
    AlertTriangle,
    AlertCircle,
    User,
    RefreshCw
} from 'lucide-vue-next';

const props = defineProps({ 
    transfers: Object, 
    counts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) }, 
    branches: Array 
});

const search = ref(props.filters?.search || '');
const activeTab = ref(props.filters?.tab || 'all');
const originBranchId = ref(props.filters?.origin_branch_id || null);
const destBranchId = ref(props.filters?.destination_branch_id || null);

const branchOptions = computed(() => {
    return props.branches ? props.branches.map(b => ({ label: b.name, value: b.id })) : [];
});

const tabOptions = computed(() => [
    { label: 'Semua Mutasi', value: 'all', count: props.counts?.all || 0, icon: ArrowRightLeft },
    { label: 'Draf', value: 'draft', count: props.counts?.draft || 0, icon: FileEdit, badgeColor: 'bg-slate-600 text-white' },
    { label: 'Menunggu ACC', value: 'pending_approval', count: props.counts?.pending_approval || 0, icon: Clock, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Disetujui', value: 'approved', count: props.counts?.approved || 0, icon: ShieldCheck, badgeColor: 'bg-indigo-600 text-white' },
    { label: 'Dikirim (In Transit)', value: 'in_transit', count: props.counts?.in_transit || 0, icon: Truck, badgeColor: 'bg-sky-600 text-white' },
    { label: 'Selesai', value: 'completed', count: props.counts?.completed || 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Sebagian Diterima', value: 'partially_received', count: props.counts?.partially_received || 0, icon: AlertTriangle, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Batal (Void)', value: 'cancelled', count: props.counts?.cancelled || 0, icon: XCircle, badgeColor: 'bg-rose-600 text-white' },
]);

watch([search, activeTab, originBranchId, destBranchId], throttle(([s, tab, orig, dest]) => {
    router.get(route('admin.stock-transfers.index'), { 
        search: s, 
        tab: tab !== 'all' ? tab : undefined, 
        origin_branch_id: orig || undefined, 
        destination_branch_id: dest || undefined 
    }, { preserveState: true, replace: true });
}, 300));

const clearFilters = () => {
    originBranchId.value = null;
    destBranchId.value = null;
    search.value = '';
};

const formatDate = (dateString) => dateString ? new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) : '-';

// LOGIKA REORGANIZE SEQUENCE (GAP ORGANIZER)
const showReorganizeModal = ref(false);
const isReorganizing = ref(false);

const executeReorganize = () => {
    isReorganizing.value = true;
    router.post(route('admin.stock-transfers.reorganize'), {}, {
        preserveScroll: true,
        onSuccess: () => {
            showReorganizeModal.value = false;
            isReorganizing.value = false;
        },
        onError: () => {
            isReorganizing.value = false;
        }
    });
};
</script>

<template>
    <Head title="Mutasi Stok Antar Cabang" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Mutasi Stok (Stock Transfers)" 
            subtitle="Manajemen perpindahan barang antar gudang pusat dan cabang-cabang secara terintegrasi."
        >
            <div class="flex items-center gap-2">
                <SecondaryButton 
                    v-if="$can('reorganize-stock-transfers') || $role('administrator') || $role('executive_admin')"
                    @click="showReorganizeModal = true" 
                    :icon="RefreshCw" 
                    label="Re-organize No" 
                    title="Merapikan / menata ulang urutan nomor dokumen jika ada celah (Gap Organizer)"
                />
                <Link v-if="$can('create-stock-transfers')" :href="route('admin.stock-transfers.create')">
                    <PrimaryButton :icon="Plus" label="Buat Mutasi Baru" />
                </Link>
            </div>
        </PageHeader>

        <div class="space-y-6">
            <!-- 4 SUMMARY METRIC CARDS (ERP ANALYTICS - RULE 10) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                
                <!-- Total Dokumen Mutasi -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Mutasi</p>
                        <p class="text-2xl font-bold font-mono text-gray-900 dark:text-white">{{ counts?.all || 0 }}</p>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500">Semua riwayat transfer</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/40 flex items-center justify-center shrink-0">
                        <ArrowRightLeft :size="20" />
                    </div>
                </div>

                <!-- Draf Menunggu Dikirim -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Draf Menunggu</p>
                        <p class="text-2xl font-bold font-mono text-slate-700 dark:text-slate-300">{{ counts?.draft || 0 }}</p>
                        <p class="text-[11px] text-slate-500 dark:text-slate-400 font-medium">Belum dikirim</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                        <FileEdit :size="20" />
                    </div>
                </div>

                <!-- Dalam Perjalanan (In Transit) -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Dalam Perjalanan</p>
                        <p class="text-2xl font-bold font-mono text-sky-600 dark:text-sky-400">{{ counts?.in_transit || 0 }}</p>
                        <p class="text-[11px] text-sky-600 dark:text-sky-400 font-medium">Menuju gudang tujuan</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/40 flex items-center justify-center shrink-0">
                        <Truck :size="20" />
                    </div>
                </div>

                <!-- Selesai / Diterima Penuh -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">Mutasi Selesai</p>
                        <p class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ counts?.completed || 0 }}</p>
                        <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium">Diterima di tujuan</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/40 flex items-center justify-center shrink-0">
                        <CheckCircle2 :size="20" />
                    </div>
                </div>

            </div>

            <!-- FOLDER TAB COUNTER + CONTAINER TABLE (RULES 4, 8 & 12 DESIGN.MD) -->
            <div>
                <!-- COUNTER TAB MENEMPEL FLUSH DI ATAS KANAN WADAH TABEL -->
                <div class="flex justify-end">
                    <FolderTabCounter
                        :current="transfers.data?.length || 0"
                        :total="transfers.total || 0"
                        unit="Dokumen"
                    />
                </div>

                <!-- CONTAINER TABLE -->
                <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none shadow-2xs border border-gray-200/90 dark:border-gray-800 overflow-hidden">
                    
                    <!-- HIERARKI TOOLBAR - BARIS 1: TAB SWITCHER (GLOBAL SCOPE FILTER) -->
                    <div class="p-4 bg-gray-50/70 dark:bg-gray-800/40">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <TabSwitcher v-model="activeTab" :options="tabOptions" />
                        </div>
                    </div>

                    <!-- DIVIDER LINE BETWEEN FILTER LEVELS (RULES 4 & 5 DESIGN.MD) -->
                    <div class="border-t border-gray-200/90 dark:border-gray-800"></div>

                    <!-- HIERARKI TOOLBAR - BARIS 2: SEARCH & BRANCH FILTERS -->
                    <div class="p-4 flex flex-col md:flex-row gap-3 items-center justify-between">
                        <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto flex-1">
                            <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Dokumen Mutasi..." class="w-full sm:max-w-xs" />
                            <SelectInput v-model="originBranchId" :options="branchOptions" placeholder="Semua Gudang Asal" class="w-full sm:w-48" />
                            <SelectInput v-model="destBranchId" :options="branchOptions" placeholder="Semua Gudang Tujuan" class="w-full sm:w-48" />
                            <SecondaryButton v-if="originBranchId || destBranchId || search" @click="clearFilters" :icon="FilterX" label="Reset" class="!px-3 text-xs shrink-0" />
                        </div>
                    </div>

                    <!-- RESPONSIVE DATA TABLE -->
                    <ResponsiveTable :items="transfers.data">
                        <template #desktop>
                            <DataTable :value="transfers.data" dataKey="transfer_id" :paginator="false" hoverableRows>
                                
                                <!-- Nomor Mutasi & Tanggal -->
                                <Column field="transfer_number" header="Nomor Mutasi & Tanggal" sortable>
                                    <template #body="{ data }">
                                        <div class="flex items-center gap-3 py-1">
                                            <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/40 flex items-center justify-center shrink-0 shadow-2xs">
                                                <ArrowRightLeft :size="18" />
                                            </div>
                                            <div class="flex flex-col">
                                                <span class="font-bold text-gray-900 dark:text-white font-mono tracking-wide text-sm">{{ data.transfer_number }}</span>
                                                <span class="text-[11px] text-gray-400 dark:text-gray-500 font-mono">{{ formatDate(data.transfer_date) }}</span>
                                            </div>
                                        </div>
                                    </template>
                                </Column>

                                <!-- Rute Perpindahan -->
                                <Column header="Rute Perpindahan Gudang">
                                    <template #body="{ data }">
                                        <div class="flex items-center gap-2 text-xs">
                                            <span class="font-semibold text-gray-800 dark:text-gray-200 flex items-center gap-1">
                                                <Building2 :size="13" class="text-gray-400" /> {{ data.origin_branch?.name || 'Kantor Pusat (HQ)' }}
                                            </span>
                                            <ArrowRight :size="14" class="text-sky-500 shrink-0" />
                                            <span class="font-semibold text-sky-700 dark:text-sky-300 flex items-center gap-1">
                                                <Building2 :size="13" class="text-sky-500" /> {{ data.destination_branch?.name || 'Kantor Pusat (HQ)' }}
                                            </span>
                                        </div>
                                    </template>
                                </Column>

                                <!-- Status Dokumen -->
                                <Column field="status" header="Status" align="center" sortable>
                                    <template #body="{ data }">
                                        <Badge v-if="data.status === 'draft'" variant="secondary">Draf</Badge>
                                        <Badge v-else-if="data.status === 'pending_approval'" variant="warning">Menunggu ACC</Badge>
                                        <Badge v-else-if="data.status === 'approved'" variant="info">Disetujui</Badge>
                                        <Badge v-else-if="data.status === 'in_transit'" variant="info">Dikirim (In Transit)</Badge>
                                        <Badge v-else-if="data.status === 'completed'" variant="success">Selesai (Diterima)</Badge>
                                        <Badge v-else-if="data.status === 'partially_received'" variant="warning">Diterima Sebagian</Badge>
                                        <Badge v-else-if="data.status === 'rejected'" variant="danger">Ditolak</Badge>
                                        <Badge v-else variant="danger">Dibatalkan</Badge>
                                    </template>
                                </Column>

                                <!-- Dibuat Oleh -->
                                <Column header="Dibuat Oleh">
                                    <template #body="{ data }">
                                        <span class="text-xs text-gray-600 dark:text-gray-400 flex items-center gap-1">
                                            <User :size="12" class="text-gray-400" /> {{ data.creator?.full_name || 'Sistem' }}
                                        </span>
                                    </template>
                                </Column>

                                <!-- Aksi -->
                                <Column header="Aksi" style="width: 7rem" alignFrozen="right" frozen>
                                    <template #body="{ data }">
                                        <div class="flex items-center justify-end gap-1.5 pr-2">
                                            <TableActionButton 
                                                v-if="data.status === 'draft' && $can('edit-stock-transfers')" 
                                                :icon="Edit" 
                                                :href="route('admin.stock-transfers.edit', data.transfer_id)" 
                                                title="Edit Draf Mutasi" 
                                                severity="warn" 
                                            />
                                            <TableActionButton 
                                                v-if="$can('view-stock-transfers')"
                                                :icon="Eye" 
                                                :href="route('admin.stock-transfers.show', data.transfer_id)" 
                                                title="Detail Mutasi" 
                                                severity="info" 
                                            />
                                        </div>
                                    </template>
                                </Column>
                            </DataTable>
                        </template>

                        <!-- MOBILE CARD LAYOUT -->
                        <template #mobile="{ item: data }">
                            <div class="p-4 flex flex-col gap-3">
                                <div class="flex justify-between items-start">
                                    <div class="flex flex-col">
                                        <span class="font-bold text-gray-900 dark:text-white font-mono text-sm tracking-wider">{{ data.transfer_number }}</span>
                                        <span class="text-[10px] text-gray-400 font-mono">{{ formatDate(data.transfer_date) }}</span>
                                    </div>
                                    <Badge v-if="data.status === 'draft'" variant="secondary">Draf</Badge>
                                    <Badge v-else-if="data.status === 'pending_approval'" variant="warning">Menunggu ACC</Badge>
                                    <Badge v-else-if="data.status === 'approved'" variant="info">Disetujui</Badge>
                                    <Badge v-else-if="data.status === 'in_transit'" variant="info">Dikirim</Badge>
                                    <Badge v-else-if="data.status === 'completed'" variant="success">Selesai</Badge>
                                    <Badge v-else-if="data.status === 'partially_received'" variant="warning">Sebagian</Badge>
                                    <Badge v-else-if="data.status === 'rejected'" variant="danger">Ditolak</Badge>
                                    <Badge v-else variant="danger">Batal</Badge>
                                </div>
                                
                                <div class="bg-slate-50 dark:bg-slate-800/60 p-3 rounded-md border border-slate-200 dark:border-slate-800 text-xs space-y-2">
                                    <div class="flex justify-between items-center">
                                        <span class="text-gray-500">Gudang Asal:</span>
                                        <span class="font-semibold text-gray-800 dark:text-gray-200">{{ data.origin_branch?.name || 'Kantor Pusat (HQ)' }}</span>
                                    </div>
                                    <div class="flex justify-between items-center pt-1.5 border-t border-slate-200 dark:border-slate-700">
                                        <span class="text-gray-500">Gudang Tujuan:</span>
                                        <span class="font-semibold text-sky-700 dark:text-sky-400">{{ data.destination_branch?.name || 'Kantor Pusat (HQ)' }}</span>
                                    </div>
                                    <div class="flex justify-between items-center pt-1.5 border-t border-slate-200 dark:border-slate-700">
                                        <span class="text-gray-500">Dibuat Oleh:</span>
                                        <span class="text-gray-700 dark:text-gray-300">{{ data.creator?.full_name || 'Sistem' }}</span>
                                    </div>
                                </div>

                                <div class="flex justify-end gap-2 pt-2 border-t border-gray-150 dark:border-gray-800">
                                    <SecondaryButton 
                                        v-if="data.status === 'draft' && $can('edit-stock-transfers')" 
                                        :icon="Edit" 
                                        label="Edit" 
                                        :href="route('admin.stock-transfers.edit', data.transfer_id)" 
                                        class="!text-xs w-full justify-center" 
                                    />
                                    <SecondaryButton 
                                        v-if="$can('view-stock-transfers')"
                                        :icon="Eye" 
                                        label="Detail" 
                                        :href="route('admin.stock-transfers.show', data.transfer_id)" 
                                        class="!text-xs w-full justify-center" 
                                    />
                                </div>
                            </div>
                        </template>
                    </ResponsiveTable>

                    <!-- PAGINATOR -->
                    <DataTablePaginator 
                        :totalRecords="transfers.total" 
                        :rows="transfers.per_page" 
                        :first="(transfers.current_page - 1) * transfers.per_page" 
                        @page="(e) => router.get(route('admin.stock-transfers.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" 
                    />
                </div>
            </div>
        </div>

        <!-- REORGANIZE CONFIRMATION BOTTOM SHEET -->
        <BottomSheet 
            :show="showReorganizeModal" 
            header="Reorganisasi Urutan Nomor Mutasi (Gap Organizer)" 
            maxWidth="32rem" 
            @close="showReorganizeModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-indigo-600 dark:text-indigo-400">
                    <div class="w-10 h-10 rounded-md bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center shrink-0 shadow-2xs">
                        <RefreshCw :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Rapikan Urutan Nomor Mutasi?</h4>
                        <p class="text-xs text-gray-500">Menata ulang urutan 0001, 0002... agar tidak ada celah (gap)</p>
                    </div>
                </div>

                <div class="p-3.5 bg-amber-50 dark:bg-amber-950/30 border border-amber-200/90 dark:border-amber-800/50 rounded-md text-xs text-amber-800 dark:text-amber-300 leading-relaxed space-y-1.5 shadow-2xs">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertCircle :size="14" class="shrink-0" />
                        Perhatian Penggunaan Fitur:
                    </p>
                    <p>
                        Sistem akan mengurutkan seluruh dokumen mutasi resmi aktif berdasarkan tanggal transfer dan memberikan nomor urut baru secara rapat mulai dari <strong>0001</strong> per cabang dan per bulan.
                    </p>
                    <p class="text-[11px] text-amber-700/80 dark:text-amber-400/80">
                        *Gunakan fitur ini jika terdapat celah/lompatan nomor akibat pembatalan dokumen dan ingin dirapikan kembali.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showReorganizeModal = false" :disabled="isReorganizing" />
                    <PrimaryButton 
                        label="Ya, Rapikan Urutan Sekarang" 
                        class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600" 
                        :icon="RefreshCw"
                        :disabled="isReorganizing"
                        :loading="isReorganizing"
                        @click="executeReorganize" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
