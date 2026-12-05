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
    Briefcase,
    Activity,
    Calculator,
    Coins,
    FileSpreadsheet,
    CheckCircle2, 
    PauseCircle,
    XCircle,
    Eye,
    Edit,
    FilterX,
    Building2,
    Calendar,
    UserCheck,
    AlertTriangle
} from 'lucide-vue-next';

const props = defineProps({ 
    projects: Object, 
    clients: { type: Array, default: () => [] },
    metrics: { type: Object, default: () => ({}) },
    tabCounts: { type: Object, default: () => ({}) },
    filters: { type: Object, default: () => ({}) } 
});

const search = ref(props.filters?.search || '');
const clientId = ref(props.filters?.client_id || '');
const statusTab = ref(props.filters?.tab || 'all');
const perPage = ref(props.projects?.per_page || 10);

const tabOptions = computed(() => [
    { label: 'Semua Proyek', value: 'all', count: props.tabCounts?.all || 0, icon: Briefcase },
    { label: 'Draf', value: 'draft', count: props.tabCounts?.draft || 0, icon: FileSpreadsheet, badgeColor: 'bg-gray-600 text-white' },
    { label: 'Aktif', value: 'active', count: props.tabCounts?.active || 0, icon: Activity, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Selesai', value: 'completed', count: props.tabCounts?.completed || 0, icon: CheckCircle2, badgeColor: 'bg-blue-600 text-white' },
    { label: 'Ditunda', value: 'on_hold', count: props.tabCounts?.on_hold || 0, icon: PauseCircle, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Dibatalkan', value: 'cancelled', count: props.tabCounts?.cancelled || 0, icon: XCircle, badgeColor: 'bg-rose-600 text-white' },
]);

const clientOptions = computed(() => [
    { label: 'Semua Klien', value: '' },
    ...props.clients.map(c => ({
        label: c.client_name,
        value: c.client_id
    }))
]);

const updateData = () => {
    router.get(route('admin.projects.index'), {
        search: search.value || undefined,
        client_id: clientId.value || undefined,
        tab: statusTab.value !== 'all' ? statusTab.value : undefined,
        per_page: perPage.value !== 10 ? perPage.value : undefined
    }, { preserveState: true, replace: true });
};

watch([search, clientId, statusTab], throttle(() => {
    updateData();
}, 300));

const clearFilters = () => {
    search.value = '';
    clientId.value = '';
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
        case 'active':
            return { type: 'success', label: 'Aktif' };
        case 'draft':
            return { type: 'default', label: 'Draf' };
        case 'completed':
            return { type: 'info', label: 'Selesai' };
        case 'on_hold':
            return { type: 'warning', label: 'Ditunda' };
        case 'cancelled':
            return { type: 'danger', label: 'Dibatalkan' };
        default:
            return { type: 'default', label: status };
    }
};

// Cancel / Void Modal
const showCancelModal = ref(false);
const selectedProject = ref(null);
const cancelReason = ref('');
const isSubmittingCancel = ref(false);

const openCancelModal = (project) => {
    selectedProject.value = project;
    cancelReason.value = '';
    showCancelModal.value = true;
};

const executeCancel = () => {
    if (!selectedProject.value) return;
    isSubmittingCancel.value = true;
    router.patch(route('admin.projects.cancel', selectedProject.value.project_id), {
        reason: cancelReason.value,
    }, {
        onSuccess: () => {
            showCancelModal.value = false;
            selectedProject.value = null;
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
    router.get(route('admin.projects.index'), {
        page: page,
        search: search.value || undefined,
        client_id: clientId.value || undefined,
        tab: statusTab.value !== 'all' ? statusTab.value : undefined,
        per_page: perPage.value !== 10 ? perPage.value : undefined
    }, { preserveState: true, preserveScroll: true });
};
</script>

<template>
    <Head title="Proyek & Job Costing" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Proyek & Job Costing" 
            subtitle="Pantau dan kelola seluruh proyek operasional, estimasi anggaran biaya, progres, dan profitabilitas P&L."
        >
            <Link v-if="$can('create-projects')" :href="route('admin.projects.create')">
                <PrimaryButton :icon="Plus" label="Tambah Proyek Baru" />
            </Link>
        </PageHeader>

        <div class="space-y-6">
            <!-- 4 SUMMARY METRIC CARDS (RULE 10 DESIGN.MD) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <StatCard 
                    title="Total Proyek" 
                    :value="metrics?.total_projects || 0" 
                    :icon="Briefcase" 
                    color="primary" 
                />
                <StatCard 
                    title="Proyek Aktif" 
                    :value="metrics?.active_projects || 0" 
                    :icon="Activity" 
                    color="green" 
                />
                <StatCard 
                    title="Total Anggaran Biaya" 
                    :value="metrics?.total_budget || 0" 
                    :icon="Calculator" 
                    color="orange" 
                    :isCurrency="true" 
                />
                <StatCard 
                    title="Total Estimasi Pendapatan" 
                    :value="metrics?.total_revenue || 0" 
                    :icon="Coins" 
                    color="blue" 
                    :isCurrency="true" 
                />
            </div>

            <!-- TABLE SECTION WITH FOLDER TAB COUNTER (RULE 8 DESIGN.MD) -->
            <div>
                <FolderTabCounter 
                    :current="projects.data?.length || 0" 
                    :total="projects.total || 0" 
                    unit="Proyek"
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
                                placeholder="Cari nomor proyek / nama proyek / klien..." 
                                class="w-full sm:max-w-md" 
                            />
                            <SelectInput 
                                v-model="clientId" 
                                :options="clientOptions"
                                class="w-full sm:w-60" 
                            />
                            <SecondaryButton 
                                v-if="search || clientId || statusTab !== 'all'" 
                                @click="clearFilters" 
                                :icon="FilterX" 
                                label="Reset" 
                                class="!px-3 text-xs shrink-0" 
                            />
                        </div>
                    </div>

                    <!-- RESPONSIVE DATA TABLE -->
                    <ResponsiveTable :items="projects.data">
                        <template #desktop>
                            <DataTable 
                                :value="projects.data" 
                                dataKey="project_id" 
                                :paginator="false"
                                hoverableRows
                            >
                                <!-- Kolom 1: No. Proyek & Nama Proyek -->
                                <Column header="Proyek & Dokumen" style="width: 32%">
                                    <template #body="{ data }">
                                        <div class="flex items-start gap-2.5 py-1 min-w-0">
                                            <div class="w-8 h-8 rounded-md bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                                                <Briefcase :size="16" />
                                            </div>
                                            <div class="flex flex-col min-w-0 flex-1">
                                                <Link 
                                                    :href="route('admin.projects.show', data.project_id)" 
                                                    class="font-mono font-bold text-sky-600 dark:text-sky-400 hover:underline text-xs tracking-tight truncate block"
                                                    :title="data.project_number"
                                                >
                                                    {{ data.project_number }}
                                                </Link>
                                                <span class="text-xs font-medium text-gray-900 dark:text-gray-100 truncate block mt-0.5">
                                                    {{ data.name }}
                                                </span>
                                                <div class="flex items-center gap-1 text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 truncate">
                                                    <Building2 :size="12" class="shrink-0 text-gray-400" />
                                                    <span class="truncate">{{ data.client?.client_name || '-' }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </template>
                                </Column>

                                <!-- Kolom 2: Periode Proyek -->
                                <Column header="Periode Pelaksanaan" style="width: 22%">
                                    <template #body="{ data }">
                                        <div class="text-xs space-y-1 py-1">
                                            <div class="flex items-center gap-1.5 text-gray-700 dark:text-gray-300">
                                                <Calendar :size="13" class="text-gray-400 shrink-0" />
                                                <span>{{ formatDate(data.start_date) }} s/d {{ formatDate(data.end_date) }}</span>
                                            </div>
                                            <div v-if="data.manager" class="flex items-center gap-1.5 text-gray-500 dark:text-gray-400 text-[11px]">
                                                <UserCheck :size="13" class="text-gray-400 shrink-0" />
                                                <span>PIC: {{ data.manager.first_name }} {{ data.manager.last_name || '' }}</span>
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

                                <!-- Kolom 4: Estimasi Anggaran & Pendapatan -->
                                <Column header="Finansial Proyek" style="width: 20%">
                                    <template #body="{ data }">
                                        <div class="text-xs space-y-0.5 py-1">
                                            <div class="flex justify-between items-center text-gray-700 dark:text-gray-300">
                                                <span class="text-gray-500 dark:text-gray-400 text-[11px]">Budget:</span>
                                                <span class="font-mono font-medium">{{ formatCurrency(data.estimated_budget) }}</span>
                                            </div>
                                            <div class="flex justify-between items-center text-gray-700 dark:text-gray-300">
                                                <span class="text-gray-500 dark:text-gray-400 text-[11px]">Target:</span>
                                                <span class="font-mono font-medium text-emerald-600 dark:text-emerald-400">{{ formatCurrency(data.estimated_revenue) }}</span>
                                            </div>
                                        </div>
                                    </template>
                                </Column>

                                <!-- Kolom 5: Aksi -->
                                <Column header="Aksi" style="width: 12%" alignHeader="center">
                                    <template #body="{ data }">
                                        <div class="flex items-center justify-center gap-1.5 py-1">
                                            <TableActionButton 
                                                :icon="Eye" 
                                                :href="route('admin.projects.show', data.project_id)" 
                                                severity="info" 
                                                title="Detail P&L" 
                                            />
                                            <TableActionButton 
                                                v-if="data.status !== 'cancelled' && $can('edit-projects')"
                                                :icon="Edit" 
                                                :href="route('admin.projects.edit', data.project_id)" 
                                                severity="secondary" 
                                                title="Edit Proyek" 
                                            />
                                            <TableActionButton 
                                                v-if="data.status !== 'cancelled' && $can('delete-projects')"
                                                :icon="XCircle" 
                                                severity="danger" 
                                                title="Batalkan Proyek" 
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
                                    v-for="item in projects.data" 
                                    :key="item.project_id"
                                    class="p-4 space-y-3 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors"
                                >
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0 flex-1">
                                            <Link 
                                                :href="route('admin.projects.show', item.project_id)"
                                                class="font-mono font-bold text-sky-600 dark:text-sky-400 hover:underline text-xs"
                                            >
                                                {{ item.project_number }}
                                            </Link>
                                            <p class="text-sm font-semibold text-gray-900 dark:text-white mt-0.5">
                                                {{ item.name }}
                                            </p>
                                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                                {{ item.client?.client_name || '-' }}
                                            </p>
                                        </div>
                                        <Badge :type="getStatusBadge(item.status).type">
                                            {{ getStatusBadge(item.status).label }}
                                        </Badge>
                                    </div>

                                    <div class="grid grid-cols-2 gap-2 text-xs pt-1 border-t border-gray-100 dark:border-gray-800">
                                        <div>
                                            <span class="text-gray-400 text-[11px] block">Anggaran Biaya</span>
                                            <span class="font-mono font-medium text-gray-800 dark:text-gray-200">
                                                {{ formatCurrency(item.estimated_budget) }}
                                            </span>
                                        </div>
                                        <div>
                                            <span class="text-gray-400 text-[11px] block">Target Pendapatan</span>
                                            <span class="font-mono font-medium text-emerald-600 dark:text-emerald-400">
                                                {{ formatCurrency(item.estimated_revenue) }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                                        <TableActionButton 
                                            :icon="Eye" 
                                            :href="route('admin.projects.show', item.project_id)" 
                                            severity="info" 
                                            title="Detail P&L" 
                                        />
                                        <TableActionButton 
                                            v-if="item.status !== 'cancelled' && $can('edit-projects')"
                                            :icon="Edit" 
                                            :href="route('admin.projects.edit', item.project_id)" 
                                            severity="secondary" 
                                            title="Edit Proyek" 
                                        />
                                        <TableActionButton 
                                            v-if="item.status !== 'cancelled' && $can('delete-projects')"
                                            :icon="XCircle" 
                                            severity="danger" 
                                            title="Batalkan Proyek" 
                                            @click="openCancelModal(item)"
                                        />
                                    </div>
                                </div>

                                <div v-if="projects.data.length === 0" class="p-8 text-center text-gray-500 dark:text-gray-400 text-sm">
                                    Tidak ada data proyek yang sesuai.
                                </div>
                            </div>
                        </template>
                    </ResponsiveTable>

                    <!-- PAGINATION FOOTER -->
                    <DataTablePaginator 
                        v-if="projects.total > 0"
                        :first="(projects.current_page - 1) * projects.per_page"
                        :rows="projects.per_page"
                        :totalRecords="projects.total"
                        @page="onPageChange"
                    />
                </div>
            </div>
        </div>

        <!-- MODAL CANCEL / VOID PROYEK -->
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
                        <h3 class="text-base font-bold text-gray-900 dark:text-white">Batalkan Proyek</h3>
                        <p class="text-xs text-gray-500 dark:text-gray-400">Konfirmasi pembatalan dokumen proyek ini.</p>
                    </div>
                </div>

                <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 rounded-md p-3 text-xs text-amber-800 dark:text-amber-300">
                    <p class="font-medium">SOP Pembatalan Dokumen:</p>
                    <p class="mt-1">Nomor proyek <strong>{{ selectedProject?.project_number }}</strong> akan dimutasi menjadi status VOID dan nomor resmi akan dibebaskan kembali untuk sistem gap-filling.</p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                        Alasan Pembatalan <span class="text-rose-500">*</span>
                    </label>
                    <textarea 
                        v-model="cancelReason" 
                        rows="3" 
                        class="w-full text-xs rounded-md border border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white p-2.5 focus:ring-2 focus:ring-rose-500 focus:outline-none"
                        placeholder="Tuliskan alasan pembatalan proyek..."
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
                        <span>{{ isSubmittingCancel ? 'Memproses...' : 'Ya, Batalkan Proyek' }}</span>
                    </button>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
