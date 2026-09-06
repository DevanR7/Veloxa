<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';

import { Search, Plus, Eye, Edit, Trash2, ShieldCheck, Lock, Unlock, RefreshCw, Users, Clock, Archive, Power, PowerOff } from 'lucide-vue-next';
import { usePermissions } from '@/Admin/Composables/usePermissions';

const props = defineProps({
    clients: Object,
    filters: Object,
    allowRegistration: Boolean,
    branches: Array,
    employees: Array,
});

const { hasRole: currentHasRole } = usePermissions();

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || 'active');
const branch_id = ref(props.filters.branch_id || null);
const employee_id_sales = ref(props.filters.employee_id_sales || null);

// BottomSheet Confirmation Modal State
const showConfirmModal = ref(false);
const confirmTitle = ref('');
const confirmMessage = ref('');
const confirmActionType = ref('danger'); // 'danger' | 'warning' | 'success'
const confirmActionHandler = ref(null);

const openConfirm = ({ title, message, type = 'danger', onConfirm }) => {
    confirmTitle.value = title;
    confirmMessage.value = message;
    confirmActionType.value = type;
    confirmActionHandler.value = onConfirm;
    showConfirmModal.value = true;
};

const handleConfirm = () => {
    if (confirmActionHandler.value) {
        confirmActionHandler.value();
    }
    showConfirmModal.value = false;
};

const statusOptions = [
    { label: 'Aktif', value: 'active', icon: Users },
    { label: 'Nonaktif', value: 'inactive', icon: PowerOff },
    { label: 'Unapproved', value: 'unapproved', icon: Clock },
    { label: 'Dibekukan', value: 'locked', icon: Lock },
    { label: 'Diarsipkan', value: 'deleted', icon: Archive },
];

const branchOptions = [
    { label: 'Semua Cabang', value: null },
    ...props.branches.map(b => ({ label: b.name, value: b.id }))
];

const employeeOptions = [
    { label: 'Semua Sales', value: null },
    ...props.employees.map(e => ({ label: e.name, value: e.id }))
];

watch([search, status, branch_id, employee_id_sales], throttle(([s, st, b, e]) => {
    router.get(route('admin.clients.index'), { search: s, status: st, branch_id: b, employee_id_sales: e }, { preserveState: true, replace: true });
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

// Actions with BottomSheet confirmation
const executeAction = (actionRoute, message, title = 'Konfirmasi Tindakan', type = 'danger') => {
    const isPatch = ['restore', 'approve', 'lock', 'unlock'].includes(actionRoute.split('/').pop());
    openConfirm({
        title,
        message,
        type,
        onConfirm: () => router.post(actionRoute, { _method: isPatch ? 'patch' : 'delete' })
    });
};

const toggleRegistration = () => {
    openConfirm({
        title: 'Konfirmasi Pendaftaran Klien',
        message: props.allowRegistration 
            ? 'Tutup pendaftaran klien baru? Klien tidak akan bisa mendaftar secara publik di portal.' 
            : 'Buka pendaftaran klien baru? Klien akan bisa mendaftar secara publik di portal.',
        type: props.allowRegistration ? 'warning' : 'success',
        onConfirm: () => router.post(route('admin.clients.toggle-registration'))
    });
};

const getInitials = (name) => {
    if (!name) return '?';
    const words = name.trim().split(/\s+/);
    if (words.length >= 2) {
        return (words[0][0] + words[1][0]).toUpperCase();
    }
    return name.charAt(0).toUpperCase();
};
</script>

<template>
    <Head title="Manajemen Klien" />

    <AuthenticatedLayout>
        <PageHeader title="Database Klien Resmi" subtitle="Kelola pelanggan perusahaan, pengaturan limit piutang, dan akses portal.">
            <div class="flex gap-2">
                <SecondaryButton 
                    v-if="currentHasRole('administrator')"
                    :icon="props.allowRegistration ? Unlock : Lock" 
                    :label="props.allowRegistration ? 'Tutup Pendaftaran' : 'Buka Pendaftaran'" 
                    @click="toggleRegistration"
                    :severity="props.allowRegistration ? 'warning' : 'success'"
                />
                <Link :href="route('admin.clients.create')">
                    <PrimaryButton :icon="Plus" label="Daftarkan Klien Baru" />
                </Link>
            </div>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-lg">
                <!-- Baris 1: TabSwitcher cakupan global di bagian atas -->
                <div class="w-full flex justify-start overflow-x-auto pb-1 sm:pb-0">
                    <TabSwitcher v-model="status" :options="statusOptions" />
                </div>

                <!-- Garis Pembatas Tipis (Divider) -->
                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>

                <!-- Baris 2: Filter Dinamis & Kotak Pencarian di bagian bawah -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                    <div class="sm:col-span-6 lg:col-span-6">
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Pencarian</label>
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama klien, email, PIC, atau no HP..." />
                    </div>
                    <div class="sm:col-span-3 lg:col-span-3">
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Filter Cabang</label>
                        <SelectInput v-model="branch_id" :options="branchOptions" />
                    </div>
                    <div class="sm:col-span-3 lg:col-span-3">
                        <label class="block text-xs font-medium text-gray-700 dark:text-gray-300 mb-1">Filter Sales PIC</label>
                        <SelectInput v-model="employee_id_sales" :options="employeeOptions" />
                    </div>
                </div>
            </div>

            <ResponsiveTable :items="clients.data">
                <template #desktop>
                    <DataTable :value="clients.data" dataKey="client_id" :paginator="false" hoverableRows>
                        <Column header="Profil Klien">
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div v-if="!data.avatar_url" class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center font-bold text-sm select-none shadow-sm shrink-0">
                                        {{ getInitials(data.client_name) }}
                                    </div>
                                    <img v-else :src="data.avatar_url" class="w-10 h-10 rounded-full bg-gray-100 object-cover shadow-sm shrink-0" @error="data.avatar_url = null" />
                                    <div class="flex flex-col">
                                        <span class="font-bold text-gray-900 dark:text-white">{{ data.client_name }}</span>
                                        <span class="text-xs text-gray-500">{{ data.email || 'Tidak ada email' }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Kontak / PIC">
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <span class="text-sm text-gray-800 dark:text-gray-200">{{ data.person_in_charge || '-' }}</span>
                                    <span class="text-xs text-gray-500">{{ data.phone_number || '-' }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Cabang & Sales">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span v-if="data.branch" class="text-xs font-bold text-gray-800 dark:text-gray-200">
                                        {{ data.branch.name }}
                                    </span>
                                    <span v-else class="text-[10px] bg-red-50 text-red-600 px-1.5 py-0.5 rounded font-bold w-max dark:bg-red-950/40 dark:text-red-400">
                                        Belum Set Cabang
                                    </span>
                                    <span v-if="data.salesperson" class="text-[11px] text-gray-500">
                                        Sales: {{ data.salesperson.first_name }} {{ data.salesperson.last_name }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Plafon Kredit (Limit)">
                            <template #body="{ data }">
                                <div v-if="data.has_credit_limit">
                                    <span class="font-bold font-mono text-gray-900 dark:text-white">{{ formatCurrency(data.credit_limit) }}</span>
                                </div>
                                <span v-else class="text-[10px] bg-green-50 text-green-600 px-2 py-0.5 rounded font-bold uppercase dark:bg-green-900/30">
                                    Tanpa Limit
                                </span>
                            </template>
                        </Column>

                        <Column header="Status Portal" align="center">
                            <template #body="{ data }">
                                <span v-if="!data.is_approved" class="text-[10px] bg-amber-50 text-amber-600 px-2 py-0.5 rounded font-bold uppercase animate-pulse">Menunggu Approval</span>
                                <span v-else-if="data.is_locked" class="text-[10px] bg-red-50 text-red-600 px-2 py-0.5 rounded font-bold uppercase"><Lock :size="10" class="inline mr-0.5"/> Dibekukan</span>
                                <span v-else class="text-[10px] bg-blue-50 text-blue-600 px-2 py-0.5 rounded font-bold uppercase"><ShieldCheck :size="10" class="inline mr-0.5"/> Akses Portal</span>
                            </template>
                        </Column>
                        
                        <Column header="Status Klien" align="center">
                            <template #body="{ data }">
                                <span v-if="data.deleted_at" class="text-[10px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded font-bold uppercase">Diarsipkan</span>
                                <span v-else-if="!data.is_active" class="text-[10px] bg-slate-100 text-slate-500 px-2 py-0.5 rounded font-bold uppercase"><PowerOff :size="10" class="inline mr-0.5"/> Nonaktif</span>
                                <span v-else class="text-[10px] bg-emerald-50 text-emerald-600 px-2 py-0.5 rounded font-bold uppercase"><Power :size="10" class="inline mr-0.5"/> Aktif</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 10rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <template v-if="!data.deleted_at">
                                        <TableActionButton :icon="Eye" :href="route('admin.clients.show', data.client_id)" title="Lihat Dasbor Klien" severity="info" />
                                        <TableActionButton :icon="Edit" :href="route('admin.clients.edit', data.client_id)" title="Edit Profil" severity="warn" />
                                        
                                        <TableActionButton v-if="data.is_active" :icon="PowerOff" @click="executeAction(route('admin.clients.toggle-active', data.client_id), 'Nonaktifkan klien ini? Mereka tidak akan muncul di daftar transaksi baru.', 'pi pi-power-off', 'p-button-warning')" title="Nonaktifkan" severity="warn" />
                                        <TableActionButton v-else :icon="Power" @click="executeAction(route('admin.clients.toggle-active', data.client_id), 'Aktifkan klien ini?', 'pi pi-power-off', 'p-button-success')" title="Aktifkan" severity="success" />

                                        <TableActionButton v-if="!data.is_approved" :icon="ShieldCheck" @click="executeAction(route('admin.clients.approve', data.client_id), 'Berikan akses portal untuk klien ini?', 'pi pi-check', 'p-button-success')" title="Setujui Klien" severity="success" />
                                        <TableActionButton v-else-if="data.is_locked" :icon="Unlock" @click="executeAction(route('admin.clients.unlock', data.client_id), 'Buka kembali akses portal klien?', 'pi pi-unlock', 'p-button-success')" title="Buka Bekukan" severity="success" />
                                        <TableActionButton v-else :icon="Lock" @click="executeAction(route('admin.clients.lock', data.client_id), 'Bekukan akses klien ke portal secara instan?')" title="Bekukan Klien" severity="danger" />
                                        
                                        <TableActionButton :icon="Trash2" @click="executeAction(route('admin.clients.destroy', data.client_id), 'Arsipkan data klien ini?')" title="Arsipkan" severity="danger" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RefreshCw" @click="executeAction(route('admin.clients.restore', data.client_id), 'Pulihkan klien ini dari arsip?', 'pi pi-refresh', 'p-button-info')" title="Pulihkan" severity="info" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div class="p-4 flex flex-col gap-3" :class="{'opacity-60': item.deleted_at}">
                        <div class="flex justify-between items-start">
                            <div class="flex items-center gap-3">
                                <div v-if="!item.avatar_url" class="w-8 h-8 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center font-bold text-xs select-none shadow-sm shrink-0">
                                    {{ getInitials(item.client_name) }}
                                </div>
                                <img v-else :src="item.avatar_url" class="w-8 h-8 rounded-full shadow-sm shrink-0" @error="item.avatar_url = null" />
                                <div class="flex flex-col">
                                    <span class="font-bold text-gray-900">{{ item.client_name }}</span>
                                    <span class="text-xs text-gray-500">{{ item.person_in_charge || item.phone_number }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="flex justify-end items-center mt-3 pt-3 border-t border-gray-100 dark:border-gray-800 gap-1.5">
                            <template v-if="!item.deleted_at">
                                <TableActionButton :icon="Eye" :href="route('admin.clients.show', item.client_id)" title="Lihat Dasbor Klien" severity="info" />
                                <TableActionButton :icon="Edit" :href="route('admin.clients.edit', item.client_id)" title="Edit Profil" severity="warn" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="clients.total" :rows="clients.per_page" :first="(clients.current_page - 1) * clients.per_page" @page="(e) => router.get(route('admin.clients.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" />
        </div>

        <!-- BottomSheet Modal Konfirmasi Aksi (Desktop Modal / Mobile Bottom Sheet) -->
        <BottomSheet :show="showConfirmModal" :header="confirmTitle" maxWidth="28rem" @close="showConfirmModal = false">
            <div class="space-y-4 pt-1">
                <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ confirmMessage }}</p>
                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showConfirmModal = false" class="!text-xs" />
                    <PrimaryButton 
                        :label="confirmTitle.includes('Hapus') || confirmTitle.includes('Nonaktif') ? 'Ya, Lanjutkan' : 'Ya, Setujui'" 
                        @click="handleConfirm" 
                        :class="confirmActionType === 'danger' ? '!bg-red-600 hover:!bg-red-700 !border-red-600' : (confirmActionType === 'warning' ? '!bg-amber-600 hover:!bg-amber-700 !border-amber-600' : '')"
                        class="!text-xs" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

