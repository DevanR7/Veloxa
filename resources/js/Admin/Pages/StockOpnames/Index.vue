<script setup>
import { ref, watch, computed } from 'vue';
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
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';

import { Search, Plus, Eye, Trash2, DownloadCloud, Store, Filter, Edit, XCircle, ClipboardList, FileText, Clock, CheckCircle, RotateCcw } from 'lucide-vue-next';

const props = defineProps({
    opnames: Object,
    filters: Object,
    categories: Array, 
    brands: Array,
    branches: Array,
    canApprove: Boolean    
});

// Filter States
const search = ref(props.filters.search || '');
const statusTab = ref(props.filters.status || 'all');
const branchId = ref(props.filters.branch_id || '');
const dateFrom = ref(props.filters.date_from ? new Date(props.filters.date_from) : null);
const dateTo = ref(props.filters.date_to ? new Date(props.filters.date_to) : null);

const tabOptions = [
    { label: 'Semua Dokumen', value: 'all', icon: ClipboardList },
    { label: 'Draft', value: 'draft', icon: FileText },
    { label: 'Pending Approval', value: 'pending_approval', icon: Clock },
    { label: 'Selesai (Posted)', value: 'completed', icon: CheckCircle },
    { label: 'Dibatalkan (Void)', value: 'cancelled', icon: XCircle },
];

const formatDateForApi = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    if (isNaN(d.getTime())) return null;
    const yyyy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
};

const hasActiveFilters = computed(() => {
    return search.value || (statusTab.value && statusTab.value !== 'all') || branchId.value || dateFrom.value || dateTo.value;
});

const updateFilters = throttle(() => {
    router.get(route('admin.stock-opnames.index'), {
        search: search.value,
        status: statusTab.value,
        branch_id: branchId.value,
        date_from: formatDateForApi(dateFrom.value),
        date_to: formatDateForApi(dateTo.value),
    }, { preserveState: true, replace: true });
}, 300);

watch([search, statusTab, branchId, dateFrom, dateTo], () => {
    updateFilters();
});

const resetFilters = () => {
    search.value = '';
    statusTab.value = 'all';
    branchId.value = '';
    dateFrom.value = null;
    dateTo.value = null;
};

const onPageChange = (event) => {
    router.get(route('admin.stock-opnames.index'), { 
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value,
        status: statusTab.value,
        branch_id: branchId.value,
        date_from: formatDateForApi(dateFrom.value),
        date_to: formatDateForApi(dateTo.value),
    }, { preserveState: true, preserveScroll: true });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

// Modal Cetak Lembar Kerja
const isPrintModalOpen = ref(false);
const printFilters = ref({
    category_id: null,
    brand_id: null
});

const openPrintModal = () => {
    isPrintModalOpen.value = true;
};

const executePrint = () => {
    let url = route('admin.stock-opnames.worksheet') + '?';
    if (printFilters.value.category_id) url += `category_id=${printFilters.value.category_id}&`;
    if (printFilters.value.brand_id) url += `brand_id=${printFilters.value.brand_id}&`;
    
    window.open(url, '_blank');
    isPrintModalOpen.value = false;
};

// Modal Cancel / Reversal Dokumen
const showCancelModal = ref(false);
const selectedOpname = ref(null);
const cancelForm = useForm({
    cancel_reason: ''
});

const openCancelModal = (opname) => {
    selectedOpname.value = opname;
    cancelForm.reset();
    showCancelModal.value = true;
};

const executeCancel = () => {
    if (!selectedOpname.value) return;
    cancelForm.delete(route('admin.stock-opnames.destroy', selectedOpname.value.opname_id), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelModal.value = false;
            selectedOpname.value = null;
        }
    });
};
</script>

<template>
    <Head title="Riwayat Stock Opname" />

    <AuthenticatedLayout>
        <PageHeader title="Stock Opname" subtitle="Rekonsiliasi stok fisik gudang dengan pencatatan sistem (Audit Persediaan).">
            <SecondaryButton :icon="DownloadCloud" label="Cetak Lembar Kerja" @click="openPrintModal" />
            <Link :href="route('admin.stock-opnames.create')">
                <PrimaryButton :icon="Plus" label="Mulai Opname Baru" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-slate-900 rounded-lg shadow-sm border border-slate-200 dark:border-slate-800">
            <!-- Filter Section Sesuai Aturan design.md (Hierarki Filter & TabSwitcher) -->
            <div class="bg-slate-50/50 dark:bg-slate-800/30 rounded-t-lg">
                <!-- Baris Atas: TabSwitcher (Filter Cakupan Status Global) -->
                <div class="p-4 flex justify-start">
                    <TabSwitcher v-model="statusTab" :options="tabOptions" />
                </div>
                
                <!-- Pembatas Tipis -->
                <div class="border-t border-slate-200 dark:border-slate-800"></div>
                
                <!-- Baris Bawah: Advance Filters (Pencarian, Cabang, Rentang Tanggal) -->
                <div class="p-4 grid grid-cols-1 md:grid-cols-4 gap-3 items-end">
                    <div>
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nomor referensi..." class="!text-xs" />
                    </div>

                    <div v-if="branches && branches.length > 0">
                        <SelectInput 
                            v-model="branchId" 
                            :options="[{label: 'Semua Gudang / Cabang', value: ''}, ...branches]" 
                            class="!text-xs"
                        />
                    </div>

                    <div>
                        <DateInput v-model="dateFrom" placeholder="Tanggal Dari" class="!text-xs" />
                    </div>

                    <div class="flex items-center gap-2">
                        <div class="flex-1">
                            <DateInput v-model="dateTo" placeholder="Tanggal Sampai" class="!text-xs" />
                        </div>
                        <SecondaryButton 
                            v-if="hasActiveFilters"
                            @click="resetFilters" 
                            :icon="RotateCcw" 
                            title="Reset Filter"
                            class="!py-2 !px-2.5 shrink-0" 
                        />
                    </div>
                </div>
            </div>

            <ResponsiveTable :items="opnames.data">
                <template #desktop>
                    <DataTable :value="opnames.data" dataKey="opname_id" :paginator="false" hoverableRows>
                        
                        <Column field="opname_number" header="Nomor Referensi & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-bold font-mono tracking-wider text-slate-900 dark:text-white text-xs">{{ data.opname_number }}</span>
                                    <span class="text-[11px] text-slate-500">{{ formatDate(data.opname_date) }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="branch.name" header="Lokasi & Petugas" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5 text-xs">
                                    <span class="flex items-center gap-1.5 font-semibold text-slate-700 dark:text-slate-300">
                                        <Store :size="12" class="text-sky-500" /> {{ data.branch?.name || 'Kantor Pusat (HQ)' }}
                                    </span>
                                    <span class="text-slate-500 text-[11px]">Oleh: {{ data.user?.full_name || 'Sistem' }}</span>
                                </div>
                            </template>
                        </Column>
                        
                        <Column field="status" header="Status Dokumen" sortable>
                            <template #body="{ data }">
                                <div>
                                    <span v-if="data.status === 'draft'" class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-amber-50 text-amber-700 border border-amber-200 dark:bg-amber-950/40 dark:border-amber-800">Draft (In Progress)</span>
                                    <span v-else-if="data.status === 'pending_approval'" class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-indigo-50 text-indigo-700 border border-indigo-200 dark:bg-indigo-950/40 dark:border-indigo-800">Pending Approval</span>
                                    <span v-else-if="data.status === 'completed'" class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:border-emerald-800">Selesai (Posted)</span>
                                    <span v-else class="px-2.5 py-1 rounded-md text-[10px] font-bold uppercase tracking-wider bg-red-50 text-red-700 border border-red-200 dark:bg-red-950/40 dark:border-red-800">Dibatalkan (Void)</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="total_adjustment_value" header="Hasil Jurnal Penyesuaian" sortable>
                            <template #body="{ data }">
                                <div v-if="data.status === 'completed'" class="flex items-center gap-2">
                                    <span v-if="data.total_adjustment_value === 0" class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-600 dark:bg-slate-800 border border-slate-200 dark:border-slate-700">Balance</span>
                                    <span v-else-if="data.total_adjustment_value > 0" class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:border-emerald-800">Gain</span>
                                    <span v-else class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-red-50 text-red-700 border border-red-200 dark:bg-red-950/40 dark:border-red-800">Loss</span>
                                    
                                    <span v-if="data.total_adjustment_value !== 0" class="font-mono font-bold text-xs" :class="data.total_adjustment_value > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-600 dark:text-red-400'">
                                        {{ formatCurrency(Math.abs(data.total_adjustment_value)) }}
                                    </span>
                                </div>
                                <div v-else class="text-xs text-slate-400 italic">
                                    -
                                </div>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <TableActionButton v-if="data.status === 'draft'" :icon="Edit" :href="route('admin.stock-opnames.edit', data.opname_id)" title="Lanjutkan Draft" severity="warning" />
                                    <TableActionButton :icon="Eye" :href="route('admin.stock-opnames.show', data.opname_id)" :title="data.status === 'pending_approval' ? 'Review & Approve' : 'Detail Opname'" :severity="data.status === 'pending_approval' ? 'warn' : 'info'" />
                                    <TableActionButton v-if="data.status === 'completed'" :icon="Trash2" @click="openCancelModal(data)" title="Batalkan/Reversal" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col gap-0.5">
                                <span class="font-bold font-mono tracking-wider text-slate-900 dark:text-white text-xs">{{ data.opname_number }}</span>
                                <span class="text-[10px] font-bold text-slate-400 uppercase">{{ formatDate(data.opname_date) }}</span>
                            </div>
                            <span v-if="data.status === 'draft'" class="px-2 py-0.5 rounded-md text-[9px] font-bold uppercase bg-amber-100 text-amber-800">Draft</span>
                            <span v-else-if="data.status === 'pending_approval'" class="px-2 py-0.5 rounded-md text-[9px] font-bold uppercase bg-indigo-100 text-indigo-800">Pending</span>
                            <span v-else-if="data.status === 'completed'" class="px-2 py-0.5 rounded-md text-[9px] font-bold uppercase bg-emerald-100 text-emerald-800">Posted</span>
                            <span v-else class="px-2 py-0.5 rounded-md text-[9px] font-bold uppercase bg-red-100 text-red-800">Void</span>
                        </div>
                        
                        <div class="bg-slate-50 dark:bg-slate-800/50 p-3 rounded-md border border-slate-100 dark:border-slate-700">
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-slate-500">Gudang</span>
                                <span class="font-semibold text-slate-800 dark:text-slate-200">{{ data.branch?.name || 'HQ' }}</span>
                            </div>
                            <div v-if="data.status === 'completed' && data.total_adjustment_value !== 0" class="flex justify-between items-center text-xs mt-1.5 pt-1.5 border-t border-slate-200 dark:border-slate-700">
                                <span class="text-slate-500">Nilai Jurnal</span>
                                <span class="font-mono font-bold" :class="data.total_adjustment_value > 0 ? 'text-emerald-600' : 'text-red-600'">{{ formatCurrency(Math.abs(data.total_adjustment_value)) }}</span>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800 mt-1">
                            <SecondaryButton v-if="data.status === 'draft'" :icon="Edit" label="Lanjutkan" :href="route('admin.stock-opnames.edit', data.opname_id)" class="!text-xs !py-1" />
                            <SecondaryButton :icon="Eye" :label="data.status === 'pending_approval' ? 'Review & ACC' : 'Detail'" :href="route('admin.stock-opnames.show', data.opname_id)" class="!text-xs !py-1" />
                            <SecondaryButton v-if="data.status === 'completed'" :icon="Trash2" label="Batalkan" @click="openCancelModal(data)" severity="danger" class="!text-xs !py-1" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="opnames.total" :rows="opnames.per_page" :first="(opnames.current_page - 1) * opnames.per_page" @page="onPageChange" />
        </div>

        <!-- Setup Cetak Lembar Kerja BottomSheet -->
        <BottomSheet :show="isPrintModalOpen" header="Setup Cetak Lembar Kerja" maxWidth="32rem" @close="isPrintModalOpen = false">
            <div class="space-y-4">
                <div class="flex items-start gap-3 p-3 bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-900/50 rounded-md text-sky-800 dark:text-sky-300">
                    <Filter class="shrink-0 mt-0.5" :size="18" />
                    <div class="text-xs">
                        <h4 class="font-bold">Metode Cycle Counting</h4>
                        <p class="mt-0.5 leading-relaxed">Pilih Kategori atau Merek jika hanya ingin mencetak bagian tertentu dari persediaan gudang.</p>
                    </div>
                </div>

                <div class="space-y-3">
                    <SelectInput 
                        label="Filter Kategori Produk" 
                        v-model="printFilters.category_id" 
                        :options="[{label: 'Semua Kategori', value: null}, ...categories]" 
                    />
                    <SelectInput 
                        label="Filter Merek (Brand)" 
                        v-model="printFilters.brand_id" 
                        :options="[{label: 'Semua Merek', value: null}, ...brands]" 
                    />
                </div>
            </div>
            
            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="isPrintModalOpen = false" />
                    <PrimaryButton :icon="DownloadCloud" label="Generate & Cetak" @click="executePrint" />
                </div>
            </template>
        </BottomSheet>

        <!-- Cancellation BottomSheet -->
        <BottomSheet :show="showCancelModal" header="Batalkan Stock Opname (Void)" maxWidth="32rem" @close="showCancelModal = false">
            <div class="space-y-4">
                <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                    Tindakan ini akan membatalkan dokumen <strong>#{{ selectedOpname?.opname_number }}</strong>, mengembalikan kuantitas stok fisik gudang, dan melakukan <strong>Reversal Jurnal Akuntansi</strong>.
                </p>

                <form @submit.prevent="executeCancel" id="cancelForm">
                    <TextareaInput 
                        v-model="cancelForm.cancel_reason" 
                        label="Alasan Pembatalan *" 
                        placeholder="Contoh: Kesalahan fisik lapangan / dokumen ganda..." 
                        :rows="3"
                        :errorMessage="cancelForm.errors.cancel_reason"
                        required
                    />
                </form>
            </div>

            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" :disabled="cancelForm.processing" />
                    <PrimaryButton 
                        form="cancelForm"
                        type="submit" 
                        label="Konfirmasi Pembatalan" 
                        :icon="XCircle"
                        :isLoading="cancelForm.processing"
                        class="!bg-red-600 hover:!bg-red-700 !border-red-600"
                    />
                </div>
            </template>
        </BottomSheet>

    </AuthenticatedLayout>
</template>
