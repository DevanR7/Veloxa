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

import { Wallet, Search, Plus, Archive, Edit, RotateCcw, Trash2, Users, ShieldCheck, CheckCircle2, Clock, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    paymentMethods: Object,
    filters: Object,
});

const { hasPermission } = usePermissions();

const search = ref(props.filters.search || '');

const activeTab = ref(props.filters.status === 'trash' ? 'trash' : 'active');
const isTrash = computed(() => activeTab.value === 'trash');

const tabOptions = [
    { label: 'Metode Aktif', value: 'active', icon: Wallet },
    { label: 'Arsip / Nonaktif', value: 'trash', icon: Archive }
];

watch(activeTab, (newVal) => {
    router.get(route('admin.payment-methods.index'), {
        status: newVal === 'trash' ? 'trash' : null,
        search: search.value
    }, { preserveState: true });
});

watch(() => props.filters.status, (newStatus) => {
    activeTab.value = newStatus === 'trash' ? 'trash' : 'active';
});

watch(search, throttle((value) => {
    router.get(route('admin.payment-methods.index'), { search: value, status: isTrash.value ? 'trash' : null }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    router.get(route('admin.payment-methods.index'), { page: event.page + 1, per_page: event.rows, search: search.value, status: isTrash.value ? 'trash' : null }, { preserveState: true, preserveScroll: true });
};

// Archive Modal State (Rule 7: Amber Warning)
const showArchiveModal = ref(false);
const methodToArchive = ref(null);
const isArchiving = ref(false);

const requestArchive = (method) => {
    methodToArchive.value = method;
    showArchiveModal.value = true;
};

const executeArchive = () => {
    if (!methodToArchive.value) return;
    isArchiving.value = true;
    router.delete(route('admin.payment-methods.destroy', methodToArchive.value.payment_method_id), {
        preserveScroll: true,
        onSuccess: () => {
            showArchiveModal.value = false;
            methodToArchive.value = null;
        },
        onFinish: () => {
            isArchiving.value = false;
        }
    });
};

// Restore Modal State (Rule 7: Emerald Success)
const showRestoreModal = ref(false);
const methodToRestore = ref(null);
const isRestoring = ref(false);

const requestRestore = (method) => {
    methodToRestore.value = method;
    showRestoreModal.value = true;
};

const executeRestore = () => {
    if (!methodToRestore.value) return;
    isRestoring.value = true;
    router.patch(route('admin.payment-methods.restore', methodToRestore.value.payment_method_id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            showRestoreModal.value = false;
            methodToRestore.value = null;
        },
        onFinish: () => {
            isRestoring.value = false;
        }
    });
};

// Force Delete Modal State (Rule 7: Red Danger)
const showForceDeleteModal = ref(false);
const methodToForceDelete = ref(null);
const isForceDeleting = ref(false);

const requestForceDelete = (method) => {
    methodToForceDelete.value = method;
    showForceDeleteModal.value = true;
};

const executeForceDelete = () => {
    if (!methodToForceDelete.value) return;
    isForceDeleting.value = true;
    router.delete(route('admin.payment-methods.force-delete', methodToForceDelete.value.payment_method_id), {
        preserveScroll: true,
        onSuccess: () => {
            showForceDeleteModal.value = false;
            methodToForceDelete.value = null;
        },
        onFinish: () => {
            isForceDeleting.value = false;
        }
    });
};

// Helpers untuk label
const getTypeLabel = (type) => {
    const types = { 'direct': 'Langsung (Kas)', 'pending': 'Transfer / Pending', 'gateway': 'Payment Gateway' };
    return types[type] || type;
};
const getTypeColor = (type) => {
    const colors = { 'direct': 'bg-emerald-50 text-emerald-600 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-400', 'pending': 'bg-orange-50 text-orange-600 border-orange-200 dark:bg-orange-950/30 dark:border-orange-800 dark:text-orange-400', 'gateway': 'bg-purple-50 text-purple-600 border-purple-200 dark:bg-purple-950/30 dark:border-purple-800 dark:text-purple-400' };
    return colors[type] || 'bg-gray-50 text-gray-600 border-gray-200';
};

const getInputLabel = (config) => {
    const configs = {
        'none': 'Tanpa Input',
        'proof_only': 'Upload Bukti',
        'reference_only': 'Nomor Referensi',
        'proof_and_reference': 'Bukti & Referensi'
    };
    return configs[config] || config;
};
</script>

<template>
    <Head title="Metode Pembayaran" />

    <AuthenticatedLayout>
        <PageHeader title="Metode Pembayaran" subtitle="Kelola opsi pembayaran untuk klien dan kasir internal.">
            <Link :href="route('admin.payment-methods.create')" v-if="!isTrash && hasPermission('create-payment-methods')">
                <PrimaryButton :icon="Plus" label="Tambah Metode" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-md shadow-sm border border-gray-150 dark:border-gray-800">
            <!-- Filter Toolbar (Rule 4: Two-tier layout separated by divider) -->
            <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-t-md space-y-3">
                <div class="flex items-center justify-between">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <span class="text-xs text-gray-500 font-medium hidden sm:inline">
                        Total: {{ paymentMethods.total || 0 }} Metode
                    </span>
                </div>

                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>

                <div class="flex items-center justify-between gap-4">
                    <div class="w-full sm:w-80">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama metode pembayaran..." />
                    </div>
                </div>
            </div>

            <ResponsiveTable :items="paymentMethods.data">
                <template #desktop>
                    <DataTable :value="paymentMethods.data" dataKey="payment_method_id" :paginator="false" hoverableRows>
                        
                        <Column field="name" header="Metode Pembayaran" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1.5">
                                    <span class="font-bold text-gray-900 dark:text-gray-100 text-sm">{{ data.name }}</span>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-2 py-0.5 rounded-md border text-[9px] font-bold uppercase tracking-widest" :class="getTypeColor(data.type)">
                                            {{ getTypeLabel(data.type) }}
                                        </span>
                                        <span v-if="data.type === 'gateway' && data.gateway_provider" class="text-[9px] font-bold uppercase tracking-wider text-gray-500">
                                            ({{ data.gateway_provider }})
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1 mt-0.5 flex-wrap">
                                        <span v-if="data.is_available_for_admin" class="px-1.5 py-0.2 text-[9px] font-medium rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">Admin</span>
                                        <span v-if="data.is_available_for_client" class="px-1.5 py-0.2 text-[9px] font-medium rounded bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-200 dark:border-sky-800">B2B Portal</span>
                                        <span v-if="data.is_available_for_web" class="px-1.5 py-0.2 text-[9px] font-medium rounded bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800">Web Publik</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aturan Klien">
                            <template #body="{ data }">
                                <div v-if="!data.is_available_for_client" class="text-xs text-gray-400 italic">Tidak Tersedia</div>
                                <div v-else-if="data.type === 'gateway'" class="text-xs text-purple-600 dark:text-purple-400 font-semibold bg-purple-50 dark:bg-purple-900/20 px-2 py-1 rounded-md w-fit border border-purple-100 dark:border-purple-800">
                                    Diatur oleh Gateway
                                </div>
                                <div v-else class="flex flex-col gap-1 text-[11px]">
                                    <span class="text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> 
                                        Input: <strong class="text-gray-800 dark:text-gray-200">{{ getInputLabel(data.client_input_config) }}</strong>
                                    </span>
                                    <span class="text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="data.client_status_default === 'completed' ? 'bg-emerald-500' : 'bg-orange-500'"></span> 
                                        Status: <strong :class="data.client_status_default === 'completed' ? 'text-emerald-600 dark:text-emerald-400' : 'text-orange-600 dark:text-orange-400'">{{ data.client_status_default === 'completed' ? 'Lunas' : 'Menunggu' }}</strong>
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aturan Admin">
                            <template #body="{ data }">
                                <div v-if="!data.is_available_for_admin" class="text-xs text-gray-400 italic">Tidak Tersedia</div>
                                <div v-else-if="data.type === 'gateway'" class="text-xs text-purple-600 dark:text-purple-400 font-semibold bg-purple-50 dark:bg-purple-900/20 px-2 py-1 rounded-md w-fit border border-purple-100 dark:border-purple-800">
                                    Diatur oleh Gateway
                                </div>
                                <div v-else class="flex flex-col gap-1 text-[11px]">
                                    <span class="text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> 
                                        Input: <strong class="text-gray-800 dark:text-gray-200">{{ getInputLabel(data.internal_input_config) }}</strong>
                                    </span>
                                    <span class="text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="data.internal_status_default === 'completed' ? 'bg-emerald-500' : 'bg-orange-500'"></span> 
                                        Status: <strong :class="data.internal_status_default === 'completed' ? 'text-emerald-600 dark:text-emerald-400' : 'text-orange-600 dark:text-orange-400'">{{ data.internal_status_default === 'completed' ? 'Lunas' : 'Menunggu' }}</strong>
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aturan Web">
                            <template #body="{ data }">
                                <div v-if="!data.is_available_for_web" class="text-xs text-gray-400 italic">Tidak Tersedia</div>
                                <div v-else-if="data.type === 'gateway'" class="text-xs text-purple-600 dark:text-purple-400 font-semibold bg-purple-50 dark:bg-purple-900/20 px-2 py-1 rounded-md w-fit border border-purple-100 dark:border-purple-800">
                                    Diatur oleh Gateway
                                </div>
                                <div v-else class="flex flex-col gap-1 text-[11px]">
                                    <span class="text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> 
                                        Input: <strong class="text-gray-800 dark:text-gray-200">{{ getInputLabel(data.web_input_config) }}</strong>
                                    </span>
                                    <span class="text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="data.web_status_default === 'completed' ? 'bg-emerald-500' : 'bg-orange-500'"></span> 
                                        Status: <strong :class="data.web_status_default === 'completed' ? 'text-emerald-600 dark:text-emerald-400' : 'text-orange-600 dark:text-orange-400'">{{ data.web_status_default === 'completed' ? 'Lunas' : 'Menunggu' }}</strong>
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
                                        <TableActionButton v-if="hasPermission('edit-payment-methods')" :icon="Edit" :href="route('admin.payment-methods.edit', data.payment_method_id)" title="Edit" severity="secondary" />
                                        <TableActionButton v-if="hasPermission('delete-payment-methods')" :icon="Archive" @click="requestArchive(data)" title="Arsipkan Metode" severity="warn" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton v-if="hasPermission('delete-payment-methods')" :icon="RotateCcw" @click="requestRestore(data)" title="Pulihkan Metode" severity="success" />
                                        <TableActionButton v-if="hasPermission('delete-payment-methods')" :icon="Trash2" @click="requestForceDelete(data)" title="Hapus Permanen" severity="danger" />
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
                                <span class="font-bold text-gray-900 dark:text-gray-100 text-sm">{{ data.name }}</span>
                                <div class="flex items-center gap-2 mt-1 flex-wrap">
                                    <span class="px-2 py-0.5 rounded-md border text-[9px] font-bold uppercase" :class="getTypeColor(data.type)">
                                        {{ getTypeLabel(data.type) }}
                                    </span>
                                </div>
                                <div class="flex items-center gap-1 mt-1.5 flex-wrap">
                                    <span v-if="data.is_available_for_admin" class="px-1.5 py-0.2 text-[9px] font-medium rounded bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">Admin</span>
                                    <span v-if="data.is_available_for_client" class="px-1.5 py-0.2 text-[9px] font-medium rounded bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-200 dark:border-sky-800">B2B Portal</span>
                                    <span v-if="data.is_available_for_web" class="px-1.5 py-0.2 text-[9px] font-medium rounded bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 border border-indigo-200 dark:border-indigo-800">Web Publik</span>
                                </div>
                            </div>
                            <span v-if="data.is_active" class="px-2 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-emerald-50 text-emerald-600 border-emerald-200">Aktif</span>
                            <span v-else class="px-2 py-0.5 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200">Nonaktif</span>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="!isTrash">
                                <SecondaryButton v-if="hasPermission('edit-payment-methods')" :icon="Edit" label="Edit" :href="route('admin.payment-methods.edit', data.payment_method_id)" class="!text-xs" />
                                <SecondaryButton v-if="hasPermission('delete-payment-methods')" :icon="Archive" label="Arsip" @click="requestArchive(data)" severity="warn" class="!text-xs" />
                            </template>
                            <template v-else>
                                <SecondaryButton v-if="hasPermission('delete-payment-methods')" :icon="RotateCcw" label="Pulihkan" @click="requestRestore(data)" severity="success" class="!text-xs" />
                                <SecondaryButton v-if="hasPermission('delete-payment-methods')" :icon="Trash2" label="Hapus Permanen" @click="requestForceDelete(data)" severity="danger" class="!text-xs" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="paymentMethods.total" :rows="paymentMethods.per_page" :first="(paymentMethods.current_page - 1) * paymentMethods.per_page" @page="onPageChange" />
        </div>

        <!-- Semantic Confirmation Modals (Rule 7: Standardized BottomSheet) -->

        <!-- 1. Archive Modal (Rule 7: Amber Warning) -->
        <BottomSheet v-model:visible="showArchiveModal" title="Arsipkan Metode Pembayaran">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400 flex items-center justify-center mb-4 ring-8 ring-amber-50/50 dark:ring-amber-950/20">
                    <Archive :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Arsipkan Metode Pembayaran?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Metode <span class="font-semibold text-gray-800 dark:text-gray-200">"{{ methodToArchive?.name }}"</span> akan dipindahkan ke tab Arsip dan dinonaktifkan dari form transaksi.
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
        <BottomSheet v-model:visible="showRestoreModal" title="Pulihkan Metode">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-4 ring-8 ring-emerald-50/50 dark:ring-emerald-950/20">
                    <RotateCcw :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Pulihkan Metode Pembayaran?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Metode <span class="font-semibold text-gray-800 dark:text-gray-200">"{{ methodToRestore?.name }}"</span> akan diaktifkan kembali untuk transaksi.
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

        <!-- 3. Force Delete Modal (Rule 7: Red Danger) -->
        <BottomSheet v-model:visible="showForceDeleteModal" title="Hapus Permanen">
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-4 ring-8 ring-red-50/50 dark:ring-red-950/20">
                    <AlertTriangle :size="28" />
                </div>
                <h3 class="text-base font-bold text-gray-900 dark:text-gray-100 mb-2">
                    Hapus Metode Permanen?
                </h3>
                <p class="text-xs text-gray-500 dark:text-gray-400 max-w-sm leading-relaxed">
                    Metode pembayaran <span class="font-semibold text-gray-800 dark:text-gray-200">"{{ methodToForceDelete?.name }}"</span> akan dihapus permanen. Pastikan tidak ada transaksi aktif yang bergantung pada metode ini.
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
