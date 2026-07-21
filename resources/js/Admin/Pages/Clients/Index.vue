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
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';

import { Search, Plus, Eye, Edit, Trash2, ShieldCheck, Lock, Unlock, RefreshCw, Users, Clock, Archive } from 'lucide-vue-next';
import { usePermissions } from '@/Admin/Composables/usePermissions';

const props = defineProps({
    clients: Object,
    filters: Object,
    allowRegistration: Boolean,
});

const { hasRole: currentHasRole } = usePermissions();
console.log('User roles in Clients/Index:', usePage().props.auth.user?.roles);

const confirm = useConfirm();

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || 'active');

const statusOptions = [
    { label: 'Aktif', value: 'active', icon: Users },
    { label: 'Unapproved', value: 'unapproved', icon: Clock },
    { label: 'Dibekukan', value: 'locked', icon: Lock },
    { label: 'Diarsipkan', value: 'deleted', icon: Archive },
];

watch([search, status], throttle(([s, st]) => {
    router.get(route('admin.clients.index'), { search: s, status: st }, { preserveState: true, replace: true });
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

// Actions
const executeAction = (actionRoute, message, iconStr = 'pi pi-exclamation-triangle', acceptClass = 'p-button-danger') => {
    confirm.require({
        message, header: 'Konfirmasi Tindakan', icon: iconStr, acceptClass,
        accept: () => router.post(actionRoute, { _method: ['restore', 'approve', 'lock', 'unlock'].includes(actionRoute.split('/').pop()) ? 'patch' : 'delete' })
    });
};

const toggleRegistration = () => {
    confirm.require({
        message: props.allowRegistration 
            ? 'Tutup pendaftaran klien baru? Klien tidak akan bisa mendaftar secara publik di portal.' 
            : 'Buka pendaftaran klien baru? Klien akan bisa mendaftar secara publik di portal.',
        header: 'Konfirmasi Pendaftaran',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: props.allowRegistration ? 'p-button-danger' : 'p-button-success',
        accept: () => router.post(route('admin.clients.toggle-registration'))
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
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col md:flex-row gap-4 items-center justify-between rounded-t-2xl">
                <div class="w-full md:w-1/2">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama klien, email, PIC, atau no HP..." />
                </div>
                <div class="w-full md:w-auto flex justify-start md:justify-end">
                    <TabSwitcher v-model="status" :options="statusOptions" />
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
                                <span v-if="data.deleted_at" class="text-[10px] bg-gray-100 text-gray-600 px-2 py-0.5 rounded font-bold uppercase">Diarsipkan</span>
                                <span v-else-if="!data.is_approved" class="text-[10px] bg-amber-50 text-amber-600 px-2 py-0.5 rounded font-bold uppercase animate-pulse">Menunggu Approval</span>
                                <span v-else-if="data.is_locked" class="text-[10px] bg-red-50 text-red-600 px-2 py-0.5 rounded font-bold uppercase"><Lock :size="10" class="inline mr-0.5"/> Dibekukan</span>
                                <span v-else class="text-[10px] bg-blue-50 text-blue-600 px-2 py-0.5 rounded font-bold uppercase"><ShieldCheck :size="10" class="inline mr-0.5"/> Aktif</span>
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 10rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1.5 pr-2">
                                    <template v-if="!data.deleted_at">
                                        <TableActionButton :icon="Eye" :href="route('admin.clients.show', data.client_id)" title="Lihat Dasbor Klien" severity="info" />
                                        <TableActionButton :icon="Edit" :href="route('admin.clients.edit', data.client_id)" title="Edit Profil" severity="warn" />
                                        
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

            <DataTablePaginator :totalRecords="clients.total" :rows="clients.per_page" :first="(clients.current_page - 1) * clients.per_page" @page="(e) => router.get(route('admin.clients.index', { page: e.page + 1, ...route().params }), {}, { preserveState: true, preserveScroll: true })" />
        </div>
    </AuthenticatedLayout>
</template>

