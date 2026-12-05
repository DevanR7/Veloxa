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
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import StatCard from '@/Components/Dashboard/StatCard.vue';
import Badge from '@/Components/Badge.vue';
import Column from 'primevue/column';

import { 
    Search, 
    Plus, 
    Boxes,
    Coins,
    CheckCircle2, 
    FileSpreadsheet,
    XCircle,
    Eye,
    FilterX,
    Briefcase,
    Calendar,
    UserCheck,
    AlertTriangle,
    Send
} from 'lucide-vue-next';

const props = defineProps({ 
    usages: Object, 
    projects: { type: Array, default: () => [] },
    metrics: { type: Object, default: () => ({}) },
    tabCounts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) } 
});

const search = ref(props.filters?.search || '');
const projectId = ref(props.filters?.project_id || '');
const statusTab = ref(props.filters?.tab || 'all');
const perPage = ref(props.usages?.per_page || 10);

const tabOptions = computed(() => [
    { label: 'Semua Dokumen', value: 'all', count: props.tabCounts?.all || 0, icon: Boxes },
    { label: 'Terposting', value: 'posted', count: props.tabCounts?.posted || 0, icon: CheckCircle2, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Draf', value: 'draft', count: props.tabCounts?.draft || 0, icon: FileSpreadsheet, badgeColor: 'bg-gray-600 text-white' },
    { label: 'Dibatalkan', value: 'cancelled', count: props.tabCounts?.cancelled || 0, icon: XCircle, badgeColor: 'bg-rose-600 text-white' },
]);

const projectOptions = computed(() => [
    { label: 'Semua Proyek', value: '' },
    ...props.projects.map(p => ({
        label: `${p.project_number} - ${p.name}`,
        value: p.project_id
    }))
]);

const updateData = () => {
    router.get(route('admin.project-material-usages.index'), {
        search: search.value || undefined,
        project_id: projectId.value || undefined,
        tab: statusTab.value !== 'all' ? statusTab.value : undefined,
        per_page: perPage.value !== 10 ? perPage.value : undefined
    }, { preserveState: true, replace: true });
};

watch([search, projectId, statusTab], throttle(() => {
    updateData();
}, 300));

const clearFilters = () => {
    search.value = '';
    projectId.value = '';
    statusTab.value = 'all';
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'posted':
            return { type: 'success', label: 'Terposting' };
        case 'draft':
            return { type: 'default', label: 'Draf' };
        case 'cancelled':
            return { type: 'danger', label: 'Dibatalkan (VOID)' };
        default:
            return { type: 'default', label: status };
    }
};

// Post Draft Modal / Action
const executePost = (usage) => {
    if (confirm(`Posting dokumen PMU ${usage.usage_number}? Stok barang di gudang akan langsung dipotong.`)) {
        router.patch(route('admin.project-material-usages.post', usage.project_material_usage_id));
    }
};

// Cancel / Void Modal
const showCancelModal = ref(false);
const selectedUsage = ref(null);
const cancelReason = ref('');
const isSubmittingCancel = ref(false);

const openCancelModal = (usage) => {
    selectedUsage.value = usage;
    cancelReason.value = '';
    showCancelModal.value = true;
};

const executeCancel = () => {
    if (!selectedUsage.value) return;
    isSubmittingCancel.value = true;
    router.patch(route('admin.project-material-usages.cancel', selectedUsage.value.project_material_usage_id), {
        reason: cancelReason.value,
    }, {
        onSuccess: () => {
            showCancelModal.value = false;
            selectedUsage.value = null;
            isSubmittingCancel.value = false;
        },
        onError: () => {
            isSubmittingCancel.value = false;
        }
    });
};

const onPageChange = (event) => {
    const page = event.page + 1;
    perPage.value = event.rows;
    router.get(route('admin.project-material-usages.index'), {
        page: page,
        search: search.value || undefined,
        project_id: projectId.value || undefined,
        tab: statusTab.value !== 'all' ? statusTab.value : undefined,
        per_page: perPage.value !== 10 ? perPage.value : undefined
    }, { preserveState: true, preserveScroll: true });
};
</script>

<template>
    <Head title="Pemakaian Material Proyek (PMU)" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Pemakaian Material Proyek (PMU)" 
            subtitle="Pencatatan konsumsi bahan baku dari persediaan gudang, pembebanan biaya material riil ke proyek kerja, dan integrasi mutasi stok."
        >
            <Link v-if="$can('create-projects')" :href="route('admin.project-material-usages.create')">
                <PrimaryButton :icon="Plus" label="Catat Pemakaian Material" />
            </Link>
        </PageHeader>

        <div class="space-y-6">
            <!-- 4 SUMMARY METRIC CARDS (RULE 10 DESIGN.MD) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <StatCard 
                    title="Total Dokumen PMU" 
                    :value="metrics?.total_usages || 0" 
                    :icon="Boxes" 
                    color="primary" 
                />
                <StatCard 
                    title="Total Biaya Material" 
                    :value="metrics?.total_cost || 0" 
                    :icon="Coins" 
                    color="orange" 
                    :isCurrency="true" 
                />
                <StatCard 
                    title="PMU Terposting" 
                    :value="metrics?.posted_usages || 0" 
                    :icon="CheckCircle2" 
                    color="green" 
                />
                <StatCard 
                    title="PMU Draf" 
                    :value="metrics?.draft_usages || 0" 
                    :icon="FileSpreadsheet" 
                    color="blue" 
                />
            </div>

            <!-- TABLE SECTION WITH FOLDER TAB COUNTER (RULE 8 DESIGN.MD) -->
            <div>
                <FolderTabCounter 
                    :current="usages.data?.length || 0" 
                    :total="usages.total || 0" 
                    unit="Dokumen PMU"
                />

                <!-- CONTAINER TABLE WITH HIERARCHICAL TOOLBAR (RULES 4 & 5 DESIGN.MD) -->
                <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none shadow-2xs border border-gray-200/90 dark:border-gray-800 overflow-hidden">
                    
                    <!-- HIERARKI TOOLBAR - BARIS 1: TAB SWITCHER (GLOBAL STATUS FILTER) -->
                    <div class="px-4 py-3 bg-gray-50/70 dark:bg-gray-800/40">
                        <TabSwitcher v-model="statusTab" :options="tabOptions" />
                    </div>

                    <!-- DIVIDER LINE -->
                    <div class="border-t border-gray-200/90 dark:border-gray-800"></div>

                    <!-- HIERARKI TOOLBAR - BARIS 2: SEARCH & ACTION FILTERS -->
                    <div class="p-4 flex flex-col md:flex-row gap-3 items-center justify-between">
                        <div class="flex flex-col sm:flex-row gap-3 w-full md:w-auto flex-1">
                            <TextInput 
                                v-model="search" 
                                :leftIcon="Search" 
                                placeholder="Cari nomor PMU / proyek / catatan..." 
                                class="w-full sm:max-w-md" 
                            />
                            <SelectInput 
                                v-model="projectId" 
                                :options="projectOptions"
                                class="w-full sm:w-72" 
                            />
                            <SecondaryButton 
                                v-if="search || projectId || statusTab !== 'all'" 
                                @click="clearFilters" 
                                :icon="FilterX" 
                                label="Reset" 
                                class="!px-3 text-xs shrink-0" 
                            />
                        </div>
                    </div>

                    <!-- RESPONSIVE DATA TABLE -->
                    <ResponsiveTable :items="usages.data">
                        <template #desktop>
                            <DataTable 
                                :value="usages.data" 
                                dataKey="project_material_usage_id" 
                                :paginator="false"
                                hoverableRows
                            >
                                <!-- Kolom 1: No. PMU & Proyek -->
                                <Column header="Dokumen PMU & Proyek" style="width: 35%">
                                    <template #body="{ data }">
                                        <div class="flex items-start gap-2.5 py-1 min-w-0">
                                            <div class="w-8 h-8 rounded-md bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                                                <Boxes :size="16" />
                                            </div>
                                            <div class="flex flex-col min-w-0 flex-1">
                                                <Link 
                                                    :href="route('admin.project-material-usages.show', data.project_material_usage_id)" 
                                                    class="font-mono font-bold text-sky-600 dark:text-sky-400 hover:underline text-xs tracking-tight truncate block"
                                                    :title="data.usage_number"
                                                >
                                                    {{ data.usage_number }}
                                                </Link>
                                                <div class="flex items-center gap-1 text-xs text-gray-900 dark:text-gray-100 font-medium mt-0.5 truncate">
                                                    <Briefcase :size="12" class="shrink-0 text-gray-400" />
                                                    <span class="truncate">{{ data.project?.name || '-' }}</span>
                                                </div>
                                                <span v-if="data.notes" class="text-[11px] text-gray-400 truncate mt-0.5">
                                                    {{ data.notes }}
                                                </span>
                                            </div>
                                        </div>
                                    </template>
                                </Column>

                                <!-- Kolom 2: Tanggal & Penerbit -->
                                <Column header="Tanggal & Petugas" style="width: 25%">
                                    <template #body="{ data }">
                                        <div class="text-xs space-y-1 py-1">
                                            <div class="flex items-center gap-1.5 text-gray-700 dark:text-gray-300">
                                                <Calendar :size="13" class="text-gray-400 shrink-0" />
                                                <span>{{ formatDate(data.usage_date) }}</span>
                                            </div>
                                            <div class="flex items-center gap-1.5 text-gray-500 dark:text-gray-400 text-[11px]">
                                                <UserCheck :size="13" class="text-gray-400 shrink-0" />
                                                <span>{{ data.issuer?.name || data.issuer?.first_name || 'System' }}</span>
                                            </div>
                                        </div>
                                    </template>
                                </Column>

                                <!-- Kolom 3: Status -->
                                <Column header="Status" style="width: 14%">
                                    <template #body="{ data }">
                                        <Badge :type="getStatusBadge(data.status).type">
                                            {{ getStatusBadge(data.status).label }}
                                        </Badge>
                                    </template>
                                </Column>

                                <!-- Kolom 4: Total Biaya Material -->
                                <Column header="Total Biaya (HPP)" style="width: 16%" alignHeader="right">
                                    <template #body="{ data }">
                                        <div class="text-xs font-mono font-bold text-right text-gray-900 dark:text-white py-1">
                                            {{ formatCurrency(data.total_cost) }}
                                        </div>
                                    </template>
                                </Column>

                                <!-- Kolom 5: Aksi -->
                                <Column header="Aksi" style="width: 10%" alignHeader="center">
                                    <template #body="{ data }">
                                        <div class="flex items-center justify-center gap-1.5 py-1">
                                            <TableActionButton 
                                                :icon="Eye" 
                                                :href="route('admin.project-material-usages.show', data.project_material_usage_id)" 
                                                severity="info" 
                                                title="Detail PMU" 
                                            />
                                            <TableActionButton 
                                                v-if="data.status === 'draft' && $can('create-projects')"
                                                :icon="Send" 
                                                severity="success" 
                                                title="Posting PMU (Potong Stok)" 
                                                @click="executePost(data)"
                                            />
                                            <TableActionButton 
                                                v-if="data.status !== 'cancelled' && $can('delete-projects')"
                                                :icon="XCircle" 
                                                severity="danger" 
                                                title="Batalkan PMU" 
                                                @click="openCancelModal(data)"
                                            />
                                        </div>
                                    </template>
                                </Column>
                            </DataTable>
                        </template>

                        <!-- Mobile Card View -->
                        <template #mobile>
                            <div class="divide-y divide-gray-100 dark:divide-gray-800">
                                <div 
                                    v-for="item in usages.data" 
                                    :key="item.project_material_usage_id"
                                    class="p-4 space-y-3 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <Link 
                                                :href="route('admin.project-material-usages.show', item.project_material_usage_id)"
                                                class="font-mono font-bold text-sky-600 dark:text-sky-400 hover:underline text-xs"
                                            >
                                                {{ item.usage_number }}
                                            </Link>
                                            <p class="text-sm font-semibold text-gray-900 dark:text-white mt-0.5">
                                                {{ item.project?.name || '-' }}
                                            </p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ formatDate(item.usage_date) }} • {{ item.issuer?.name || 'System' }}
                                            </p>
                                        </div>
                                        <Badge :type="getStatusBadge(item.status).type">
                                            {{ getStatusBadge(item.status).label }}
                                        </Badge>
                                    </div>

                                    <div class="flex justify-between items-center text-xs pt-1 border-t border-gray-100 dark:border-gray-800">
                                        <span class="text-gray-400 text-[11px]">Total Biaya Material (HPP)</span>
                                        <span class="font-mono font-bold text-gray-900 dark:text-white">
                                            {{ formatCurrency(item.total_cost) }}
                                        </span>
                                    </div>

                                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                                        <TableActionButton 
                                            :icon="Eye" 
                                            :href="route('admin.project-material-usages.show', item.project_material_usage_id)" 
                                            severity="info" 
                                            title="Detail PMU" 
                                        />
                                        <TableActionButton 
                                            v-if="item.status === 'draft' && $can('create-projects')"
                                            :icon="Send" 
                                            severity="success" 
                                            title="Posting PMU" 
                                            @click="executePost(item)"
                                        />
                                        <TableActionButton 
                                            v-if="item.status !== 'cancelled' && $can('delete-projects')"
                                            :icon="XCircle" 
                                            severity="danger" 
                                            title="Batalkan PMU" 
                                            @click="openCancelModal(item)"
                                        />
                                    </div>
                                </div>

                                <div v-if="usages.data.length === 0" class="p-8 text-center text-gray-500 dark:text-gray-400 text-sm">
                                    Tidak ada data pemakaian material yang sesuai.
                                </div>
                            </div>
                        </template>
                    </ResponsiveTable>

                    <!-- PAGINATION FOOTER -->
                    <DataTablePaginator 
                        v-if="usages.total > 0"
                        :first="(usages.current_page - 1) * usages.per_page"
                        :rows="usages.per_page"
                        :totalRecords="usages.total"
                        @page="onPageChange"
                    />
                </div>
            </div>
        </div>

        <!-- MODAL CANCEL / VOID DOKUMEN PMU -->
        <div 
            v-if="showCancelModal" 
            class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div class="bg-white dark:bg-gray-900 rounded-lg shadow-xl border border-gray-200 dark:border-gray-800 max-w-md w-full p-6 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-rose-50 dark:bg-rose-950/50 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                        <AlertTriangle :size="20" />
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Batalkan Dokumen PMU</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Konfirmasi pembatalan pemakaian material.</p>
                    </div>
                </div>

                <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 rounded-md p-3 text-xs text-amber-800 dark:text-amber-300">
                    <p class="font-medium">SOP Pembatalan & Stock Reversal:</p>
                    <p class="mt-1">
                        Nomor PMU <strong>{{ selectedUsage?.usage_number }}</strong> akan dimutasi menjadi status VOID. Jika sebelumnya dokumen telah terposting, kuantitas stok barang akan dipulihkan kembali ke persediaan gudang secara otomatis.
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                        Alasan Pembatalan <span class="text-rose-500">*</span>
                    </label>
                    <textarea 
                        v-model="cancelReason" 
                        rows="3" 
                        class="w-full text-xs rounded-md border border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white p-2.5 focus:ring-2 focus:ring-rose-500 focus:outline-none"
                        placeholder="Tuliskan alasan pembatalan PMU ini..."
                        required
                    ></textarea>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <SecondaryButton 
                        @click="showCancelModal = false" 
                        label="Kembali" 
                        :disabled="isSubmittingCancel"
                    />
                    <button 
                        @click="executeCancel" 
                        :disabled="isSubmittingCancel || !cancelReason.trim()"
                        class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold rounded-md shadow-xs transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-1.5"
                    >
                        <XCircle :size="14" />
                        <span>{{ isSubmittingCancel ? 'Memproses...' : 'Ya, Batalkan PMU' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
