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
    Calendar, 
    Plus, 
    Search, 
    Eye, 
    Edit, 
    Trash2, 
    Ban, 
    CheckCircle2, 
    Clock, 
    XCircle, 
    AlertCircle, 
    FileText, 
    User,
    CalendarDays
} from 'lucide-vue-next';

const props = defineProps({
    leaveRequests: Object,
    filters: Object,
    tabCounts: {
        type: Object,
        default: () => ({ all: 0, pending: 0, approved: 0, rejected: 0, cancelled: 0, draft: 0 })
    }
});

const { hasPermission } = usePermissions();

// Filter & Tab Management (Rule 4 & 5)
const search = ref(props.filters?.search || '');
const activeTab = ref(props.filters?.status || 'all');

const tabOptions = computed(() => [
    { label: 'Semua Pengajuan', value: 'all', count: props.tabCounts?.all ?? 0, icon: CalendarDays },
    { label: 'Menunggu Persetujuan', value: 'pending', count: props.tabCounts?.pending ?? 0, icon: Clock, pulse: (props.tabCounts?.pending ?? 0) > 0, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Disetujui', value: 'approved', count: props.tabCounts?.approved ?? 0, icon: CheckCircle2, badgeColor: 'bg-sky-600 text-white' },
    { label: 'Ditolak', value: 'rejected', count: props.tabCounts?.rejected ?? 0, icon: XCircle, badgeColor: 'bg-rose-600 text-white' },
    { label: 'Dibatalkan', value: 'cancelled', count: props.tabCounts?.cancelled ?? 0, icon: Ban, badgeColor: 'bg-slate-600 text-white' },
    { label: 'Draf', value: 'draft', count: props.tabCounts?.draft ?? 0, icon: FileText, badgeColor: 'bg-slate-600 text-white' },
]);

watch(activeTab, (newVal) => {
    router.get(route('admin.leaves.requests.index'), {
        status: newVal === 'all' ? null : newVal,
        search: search.value || undefined
    }, { preserveState: true });
});

watch(() => props.filters?.status, (newStatus) => {
    activeTab.value = newStatus || 'all';
});

watch(search, throttle((value) => {
    router.get(route('admin.leaves.requests.index'), { 
        search: value || undefined, 
        status: activeTab.value === 'all' ? undefined : activeTab.value 
    }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    router.get(route('admin.leaves.requests.index'), { 
        ...route().params,
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value || undefined, 
        status: activeTab.value === 'all' ? undefined : activeTab.value 
    }, { preserveState: true, preserveScroll: true });
};

// Modal Pembatalan (Cancel)
const showCancelModal = ref(false);
const itemToCancel = ref(null);
const cancelReason = ref('');
const isCancelling = ref(false);

const requestCancel = (item) => {
    itemToCancel.value = item;
    cancelReason.value = '';
    showCancelModal.value = true;
};

const executeCancel = () => {
    if (!itemToCancel.value) return;
    isCancelling.value = true;
    router.post(route('admin.leaves.requests.cancel', itemToCancel.value.leave_request_id), {
        reason: cancelReason.value
    }, {
        preserveScroll: true,
        onSuccess: () => {
            showCancelModal.value = false;
            itemToCancel.value = null;
        },
        onFinish: () => {
            isCancelling.value = false;
        }
    });
};

// Modal Hapus Draf (Delete)
const showDeleteModal = ref(false);
const itemToDelete = ref(null);
const isDeleting = ref(false);

const requestDelete = (item) => {
    itemToDelete.value = item;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!itemToDelete.value) return;
    isDeleting.value = true;
    router.delete(route('admin.leaves.requests.destroy', itemToDelete.value.leave_request_id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false;
            itemToDelete.value = null;
        },
        onFinish: () => {
            isDeleting.value = false;
        }
    });
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'draft':
            return { label: 'Draf', class: 'bg-slate-100 text-slate-700 border-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700', icon: FileText };
        case 'submitted':
        case 'pending_approval':
            return { label: 'Menunggu Persetujuan', class: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800', icon: Clock };
        case 'approved':
            return { label: 'Disetujui', class: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800', icon: CheckCircle2 };
        case 'rejected':
            return { label: 'Ditolak', class: 'bg-rose-50 text-rose-700 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800', icon: XCircle };
        case 'cancelled':
            return { label: 'Dibatalkan', class: 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-300 dark:border-red-800', icon: Ban };
        default:
            return { label: status, class: 'bg-slate-100 text-slate-700 border-slate-200', icon: Clock };
    }
};
</script>

<template>
    <Head title="Pengajuan Cuti" />

    <AuthenticatedLayout>
        <!-- PageHeader Bersih Sesuai Design.md (Tanpa Tombol Panduan/Help) -->
        <PageHeader 
            title="Pengajuan Cuti" 
            subtitle="Kelola dan pantau seluruh permohonan hak cuti, izin, dan alur persetujuan karyawan."
        >
            <PrimaryButton 
                v-if="hasPermission('create-leaves')"
                :icon="Plus" 
                label="Buat Pengajuan Cuti" 
                :href="route('admin.leaves.requests.create')" 
            />
        </PageHeader>

        <!-- Container Utama Modern Classic ERP -->
        <div class="bg-white dark:bg-gray-900 rounded-md shadow-sm border border-gray-150 dark:border-gray-800">
            <!-- Filter Toolbar (Rule 4 & 5) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-t-md space-y-3">
                <div class="flex items-center justify-between">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <span class="text-xs text-gray-500 font-medium hidden sm:inline">
                        Total: {{ leaveRequests.total || 0 }} Pengajuan
                    </span>
                </div>

                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>

                <div class="flex items-center justify-between gap-4">
                    <div class="w-full sm:w-80">
                        <TextInput 
                            v-model="search" 
                            :leftIcon="Search" 
                            placeholder="Cari nomor, karyawan, tipe cuti..." 
                        />
                    </div>
                </div>
            </div>

            <!-- Responsive Table (Desktop & Mobile) -->
            <ResponsiveTable :items="leaveRequests.data">
                <!-- Desktop View -->
                <template #desktop>
                    <DataTable :value="leaveRequests.data" :paginator="false" dataKey="leave_request_id" hoverableRows>
                        <!-- Kolom Nomor & Tanggal -->
                        <Column field="request_number" header="Nomor Pengajuan" style="width: 170px;">
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <Link 
                                        :href="route('admin.leaves.requests.show', data.leave_request_id)"
                                        class="font-mono font-bold text-xs text-sky-600 hover:text-sky-700 dark:text-sky-400 hover:underline"
                                    >
                                        {{ data.request_number || `#LRQ-${data.leave_request_id}` }}
                                    </Link>
                                    <span class="text-[11px] text-slate-400 mt-0.5">
                                        {{ new Date(data.created_at).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Karyawan -->
                        <Column field="employee" header="Karyawan">
                            <template #body="{ data }">
                                <div class="flex items-center gap-2.5 py-0.5">
                                    <div class="w-8 h-8 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-bold text-xs flex items-center justify-center border border-slate-200 dark:border-slate-700 shrink-0">
                                        {{ data.employee?.first_name?.charAt(0) || 'K' }}
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span class="font-semibold text-slate-900 dark:text-slate-100 text-sm truncate">
                                            {{ data.employee?.full_name }}
                                        </span>
                                        <div class="flex items-center gap-1.5 text-[11px] text-slate-500">
                                            <span>{{ data.employee?.employee_code }}</span>
                                            <span v-if="data.employee?.department?.name">• {{ data.employee.department.name }}</span>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Tipe Cuti -->
                        <Column field="leave_type" header="Tipe Cuti" style="width: 170px;">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <span class="font-medium text-xs text-slate-800 dark:text-slate-200">
                                        {{ data.leave_type?.name }}
                                    </span>
                                    <span v-if="data.leave_type?.is_paid" class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-600 dark:text-emerald-400">
                                        Paid Leave
                                    </span>
                                    <span v-else class="inline-flex items-center gap-1 text-[10px] font-bold text-rose-600 dark:text-rose-400">
                                        Unpaid Leave
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Periode & Durasi -->
                        <Column field="start_date" header="Periode & Durasi" style="width: 200px;">
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <span class="text-xs text-slate-700 dark:text-slate-300 font-medium">
                                        {{ data.start_date }} s/d {{ data.end_date }}
                                    </span>
                                    <span class="text-xs font-bold text-slate-900 dark:text-slate-100 mt-0.5">
                                        Total: {{ data.total_days }} Hari
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Status -->
                        <Column field="status" header="Status" style="width: 160px;">
                            <template #body="{ data }">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded text-xs font-semibold border" :class="getStatusBadge(data.status).class">
                                    <component :is="getStatusBadge(data.status).icon" :size="13" />
                                    {{ getStatusBadge(data.status).label }}
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Aksi -->
                        <Column header="Aksi" style="width: 140px;" headerClass="text-right" bodyClass="text-right">
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- Detail -->
                                    <TableActionButton 
                                        :icon="Eye" 
                                        :href="route('admin.leaves.requests.show', data.leave_request_id)" 
                                        title="Lihat Detail & Persetujuan" 
                                        severity="secondary" 
                                    />
                                    <!-- Edit Draf -->
                                    <TableActionButton 
                                        v-if="data.status === 'draft' && hasPermission('edit-leaves')" 
                                        :icon="Edit" 
                                        :href="route('admin.leaves.requests.edit', data.leave_request_id)" 
                                        title="Ubah Draf" 
                                        severity="info" 
                                    />
                                    <!-- Batalkan -->
                                    <TableActionButton 
                                        v-if="['submitted', 'pending_approval', 'approved'].includes(data.status) && hasPermission('cancel-leaves')" 
                                        :icon="Ban" 
                                        @click="requestCancel(data)" 
                                        title="Batalkan Pengajuan" 
                                        severity="warn" 
                                    />
                                    <!-- Hapus Draf / Batal -->
                                    <TableActionButton 
                                        v-if="['draft', 'cancelled'].includes(data.status) && hasPermission('delete-leaves')" 
                                        :icon="Trash2" 
                                        @click="requestDelete(data)" 
                                        title="Hapus Pengajuan" 
                                        severity="danger" 
                                    />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <!-- Mobile View (Card Responsif) -->
                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col">
                                <Link 
                                    :href="route('admin.leaves.requests.show', data.leave_request_id)"
                                    class="font-mono font-bold text-xs text-sky-600 dark:text-sky-400"
                                >
                                    {{ data.request_number || `#LRQ-${data.leave_request_id}` }}
                                </Link>
                                <span class="font-bold text-slate-900 dark:text-slate-100 text-sm mt-0.5">
                                    {{ data.employee?.full_name }}
                                </span>
                                <span class="text-[11px] text-slate-500">
                                    {{ data.leave_type?.name }} • {{ data.total_days }} Hari
                                </span>
                            </div>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[11px] font-semibold border" :class="getStatusBadge(data.status).class">
                                {{ getStatusBadge(data.status).label }}
                            </span>
                        </div>

                        <div class="text-xs text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-slate-800/50 p-2.5 rounded border border-slate-100 dark:border-slate-800">
                            <div><strong>Periode:</strong> {{ data.start_date }} s/d {{ data.end_date }}</div>
                            <div class="mt-1 line-clamp-1 italic text-slate-500">"{{ data.reason }}"</div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100 dark:border-slate-800">
                            <SecondaryButton 
                                :icon="Eye" 
                                label="Detail" 
                                :href="route('admin.leaves.requests.show', data.leave_request_id)" 
                                class="!text-xs" 
                            />
                            <SecondaryButton 
                                v-if="data.status === 'draft' && hasPermission('edit-leaves')" 
                                :icon="Edit" 
                                label="Ubah" 
                                :href="route('admin.leaves.requests.edit', data.leave_request_id)" 
                                class="!text-xs" 
                            />
                            <SecondaryButton 
                                v-if="['submitted', 'pending_approval', 'approved'].includes(data.status) && hasPermission('cancel-leaves')" 
                                :icon="Ban" 
                                label="Batal" 
                                @click="requestCancel(data)" 
                                severity="warn" 
                                class="!text-xs" 
                            />
                            <SecondaryButton 
                                v-if="['draft', 'cancelled'].includes(data.status) && hasPermission('delete-leaves')" 
                                :icon="Trash2" 
                                label="Hapus" 
                                @click="requestDelete(data)" 
                                severity="danger" 
                                class="!text-xs" 
                            />
                        </div>
                    </div>
                </template>

                <template #empty>
                    <div class="p-8 text-center text-slate-500 dark:text-slate-400 text-sm">
                        Belum ada data pengajuan cuti yang terdaftar.
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Paginator -->
            <DataTablePaginator 
                :totalRecords="leaveRequests.total" 
                :rows="leaveRequests.per_page" 
                :first="(leaveRequests.current_page - 1) * leaveRequests.per_page" 
                @page="onPageChange" 
            />
        </div>

        <!-- =========================================================
             SEMANTIC CONFIRMATION MODALS (Rule 7)
        ========================================================== -->

        <!-- 1. Modal Pembatalan (Amber Warning) -->
        <BottomSheet v-model:visible="showCancelModal" title="Batalkan Pengajuan Cuti">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4 ring-8 ring-amber-50/50 dark:ring-amber-950/20">
                    <Ban :size="28" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">
                    Batalkan Pengajuan Cuti?
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed mb-4">
                    Pengajuan <span class="font-semibold text-slate-800 dark:text-slate-200">"{{ itemToCancel?.request_number || `#LRQ-${itemToCancel?.leave_request_id}` }}"</span> milik <span class="font-semibold text-slate-800 dark:text-slate-200">{{ itemToCancel?.employee?.full_name }}</span> akan dibatalkan dan kuota saldo cuti akan otomatis dikembalikan.
                </p>
                <div class="w-full text-left mb-4">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">Alasan Pembatalan (Opsional)</label>
                    <textarea 
                        v-model="cancelReason" 
                        class="w-full text-xs rounded-md border-slate-300 dark:border-slate-700 dark:bg-slate-800 focus:ring-amber-500 focus:border-amber-500" 
                        rows="2" 
                        placeholder="Cth: Perubahan jadwal dinas / permohonan dibatalkan..."
                    ></textarea>
                </div>
                <div class="flex items-center justify-center gap-3 w-full">
                    <SecondaryButton label="Tutup" @click="showCancelModal = false" :disabled="isCancelling" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Konfirmasi Batal" 
                        :icon="Ban" 
                        severity="warn" 
                        @click="executeCancel" 
                        :isLoading="isCancelling" 
                        class="w-full sm:w-auto !bg-amber-600 hover:!bg-amber-700 !border-amber-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- 2. Modal Hapus Draf (Red Danger) -->
        <BottomSheet v-model:visible="showDeleteModal" title="Hapus Pengajuan Cuti">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 ring-8 ring-red-50/50 dark:ring-red-950/20">
                    <Trash2 :size="28" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">
                    Hapus Pengajuan Cuti?
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed mb-6">
                    Data pengajuan cuti <span class="font-semibold text-slate-800 dark:text-slate-200">"{{ itemToDelete?.request_number || `#LRQ-${itemToDelete?.leave_request_id}` }}"</span> akan dihapus dari sistem. Tindakan ini tidak dapat dibatalkan.
                </p>
                <div class="flex items-center justify-center gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showDeleteModal = false" :disabled="isDeleting" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Ya, Hapus" 
                        :icon="Trash2" 
                        severity="danger" 
                        @click="executeDelete" 
                        :isLoading="isDeleting" 
                        class="w-full sm:w-auto !bg-red-600 hover:!bg-red-700 !border-red-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

