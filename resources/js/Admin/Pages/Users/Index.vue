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
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';

import { Users, Search, Plus, Archive, Edit, RefreshCw, ShieldCheck, MailWarning, UserCheck, Lock, Unlock, Eye } from 'lucide-vue-next';
import { usePermissions } from '@/Admin/Composables/usePermissions';

const props = defineProps({
    users: Object,
    roles: Array,
    filters: Object,
    allowRegistration: Boolean,
});

const page = usePage();
const { hasRole: currentHasRole } = usePermissions();
console.log('User roles in Users/Index:', page.props.auth.user?.roles);

const canLockUser = (targetUser) => {
    // 1. Diri sendiri tidak bisa dikunci
    const authId = page.props.auth.user.user_id;
    if (targetUser.user_id === authId) return false;

    // Ambil role target
    const targetRole = targetUser.roles[0]?.name;

    // 2. Administrator tidak bisa dikunci oleh siapa pun
    if (targetRole === 'administrator') return false;

    // 3. Executive Admin hanya bisa dikunci oleh Administrator
    if (targetRole === 'executive_admin') {
        return currentHasRole('administrator');
    }

    // 4. Staf biasa bisa dikunci oleh Executive Admin / Administrator
    return true;
};

const confirm = useConfirm();
const search = ref(props.filters.search || '');
const roleFilter = ref(props.filters.role || null);
const isTrash = ref(props.filters.status === 'trash');

const tabOptions = [
    { label: 'Staf Aktif', value: false, icon: Users },
    { label: 'Staf Nonaktif', value: true, icon: Archive }
];

const executeSearch = throttle(() => {
    router.get(route('admin.users.index'), { 
        search: search.value, 
        role: roleFilter.value,
        status: isTrash.value ? 'trash' : null 
    }, { preserveState: true, replace: true });
}, 300);

watch([search, roleFilter], () => executeSearch());

watch(isTrash, (newVal) => {
    router.get(route('admin.users.index'), {
        status: newVal ? 'trash' : null,
        search: search.value,
        role: roleFilter.value
    }, { preserveState: true });
});

const onPageChange = (event) => {
    router.get(route('admin.users.index'), { 
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value, 
        role: roleFilter.value,
        status: isTrash.value ? 'trash' : null 
    }, { preserveState: true, preserveScroll: true });
};

const confirmArchive = (id) => {
    confirm.require({
        message: 'Nonaktifkan akun ini? Staf tidak akan bisa login ke sistem lagi.',
        header: 'Konfirmasi Penonaktifan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.users.archive', id))
    });
};

const approveUser = (id) => router.patch(route('admin.users.approve', id));
const restoreUser = (id) => router.patch(route('admin.users.restore', id));
const toggleLockUser = (id) => router.patch(route('admin.users.toggle-lock', id));

const toggleRegistration = () => {
    confirm.require({
        message: props.allowRegistration 
            ? 'Tutup pendaftaran pengguna baru? Pengguna tidak akan bisa mendaftar secara publik.' 
            : 'Buka pendaftaran pengguna baru? Pengguna akan bisa mendaftar secara publik.',
        header: 'Konfirmasi Pendaftaran',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: props.allowRegistration ? 'p-button-danger' : 'p-button-success',
        accept: () => router.post(route('admin.users.toggle-registration'))
    });
};

const handleAvatarError = (event) => {
    if (event.target.dataset.failed) return;
    event.target.dataset.failed = "true";
    event.target.src = "data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='100' height='100' viewBox='0 0 24 24' fill='none' stroke='%239CA3AF' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'><path d='M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2'/><circle cx='12' cy='7' r='4'/></svg>";
    event.target.classList.add('bg-gray-100', 'dark:bg-gray-800', 'p-1.5');
};
</script>

<template>
    <Head title="Manajemen Pengguna" />

    <AuthenticatedLayout>
        <PageHeader title="Manajemen Pengguna" subtitle="Kelola akses staf, persetujuan akun, dan penempatan cabang.">
            <div class="flex gap-2">
                <SecondaryButton 
                    v-if="currentHasRole('administrator')"
                    :icon="props.allowRegistration ? Unlock : Lock" 
                    :label="props.allowRegistration ? 'Tutup Pendaftaran' : 'Buka Pendaftaran'" 
                    @click="toggleRegistration"
                    :severity="props.allowRegistration ? 'warning' : 'success'"
                />
                <Link :href="route('admin.users.create')" v-if="!isTrash">
                    <PrimaryButton :icon="Plus" label="Daftarkan Staf" />
                </Link>
            </div>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col md:flex-row gap-4 items-center justify-between rounded-t-2xl">
                <TabSwitcher v-model="isTrash" :options="tabOptions" />
                <div class="flex flex-col md:flex-row gap-3 w-full md:w-auto">
                    <div class="w-full md:w-64">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama, email..." />
                    </div>
                    <div class="w-full md:w-48">
                        <SelectInput v-model="roleFilter" :options="roles" placeholder="Semua Role" :filter="false" />
                    </div>
                </div>
            </div>

            <ResponsiveTable :items="users.data">
                <template #desktop>
                    <DataTable :value="users.data" dataKey="user_id" :paginator="false" hoverableRows>
                        
                        <Column field="full_name" header="Informasi Staf" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <img :src="data.avatar_url" @error="handleAvatarError" class="w-10 h-10 rounded-full border border-gray-200 dark:border-gray-700 object-cover" alt="Avatar">
                                    <div class="flex flex-col">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.full_name }}</span>
                                            
                                            <span v-if="data.google_id" v-tooltip.top="'Akun terverifikasi resmi via Google SSO'" class="flex items-center justify-center w-4 h-4 bg-white rounded-full shadow-sm border border-gray-100">
                                                <svg viewBox="0 0 24 24" width="12" height="12" xmlns="http://www.w3.org/2000/svg"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
                                            </span>
                                        </div>
                                        <span class="text-xs text-gray-500">{{ data.email }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Role & Cabang">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1 items-start">
                                    <span class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase tracking-widest bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800">
                                        {{ data.roles[0]?.name || 'N/A' }}
                                    </span>
                                    <span class="text-xs font-semibold text-gray-600 dark:text-gray-400">
                                        {{ data.branch_id === null ? 'Pusat (HQ)' : (data.branch?.name || 'Unknown') }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Status">
                            <template #body="{ data }">
                                <span v-if="data.is_locked" class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-red-50 text-red-600 border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-800 inline-flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse animate-duration-1000"></span>
                                    <span>Terkunci</span>
                                </span>
                                <span v-else-if="!data.is_approved" class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-orange-50 text-orange-600 border-orange-200 dark:bg-orange-950/20 dark:text-orange-400 dark:border-orange-800">Menunggu</span>
                                <span v-else-if="!isTrash" class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-green-50 text-green-600 border-green-200 dark:bg-green-950/20 dark:text-green-400 dark:border-green-800">Aktif</span>
                                <span v-else class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-red-50 text-red-600 border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-800">Nonaktif</span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 14rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <template v-if="!isTrash">
                                        <TableActionButton v-if="!data.is_approved" :icon="UserCheck" @click="approveUser(data.user_id)" title="Setujui Akun" severity="success" />
                                        <TableActionButton :icon="Eye" :href="route('admin.users.show', data.user_id)" title="Detail" severity="success" />
                                        <TableActionButton 
                                            v-if="canLockUser(data)"
                                            :icon="data.is_locked ? Unlock : Lock" 
                                            @click="toggleLockUser(data.user_id)" 
                                            :title="data.is_locked ? 'Buka Kunci Akun' : 'Kunci Akun'" 
                                            :severity="data.is_locked ? 'success' : 'warn'" 
                                        />
                                        <TableActionButton :icon="Edit" :href="route('admin.users.edit', data.user_id)" title="Edit" severity="info" />
                                        <TableActionButton :icon="Archive" @click="confirmArchive(data.user_id)" title="Nonaktifkan (Arsip)" severity="danger" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RefreshCw" @click="restoreUser(data.user_id)" title="Aktifkan Kembali" severity="success" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                        
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start gap-2">
                            <div class="flex items-center gap-3">
                                <img :src="data.avatar_url" @error="handleAvatarError" class="w-10 h-10 rounded-full border border-gray-200 dark:border-gray-700 object-cover" alt="Avatar">
                                <div class="flex flex-col">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.full_name }}</span>
                                        <svg v-if="data.google_id" viewBox="0 0 24 24" width="12" height="12" xmlns="http://www.w3.org/2000/svg"><path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/><path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/><path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/><path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/></svg>
                                    </div>
                                    <span class="px-2 py-0.5 mt-1 rounded border text-[9px] w-fit font-bold uppercase bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800">{{ data.roles[0]?.name || 'N/A' }}</span>
                                </div>
                            </div>
                            <span v-if="data.is_locked" class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase bg-red-50 text-red-600 border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-800">Terkunci</span>
                            <span v-else-if="!data.is_approved" class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase bg-orange-50 text-orange-600 border-orange-200 dark:bg-orange-950/20 dark:text-orange-400 dark:border-orange-800">Menunggu</span>
                            <span v-else-if="!isTrash" class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase bg-green-50 text-green-600 border-green-200 dark:bg-green-950/20 dark:text-green-400 dark:border-green-800">Aktif</span>
                            <span v-else class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase bg-red-50 text-red-600 border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-800">Nonaktif</span>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="!isTrash">
                                <SecondaryButton v-if="!data.is_approved" :icon="UserCheck" label="Setujui" @click="approveUser(data.user_id)" class="!text-xs" severity="success" />
                                <SecondaryButton :icon="Eye" label="Detail" :href="route('admin.users.show', data.user_id)" class="!text-xs" severity="info" />
                                <SecondaryButton 
                                    v-if="canLockUser(data)"
                                    :icon="data.is_locked ? Unlock : Lock" 
                                    :label="data.is_locked ? 'Buka Kunci' : 'Kunci'" 
                                    @click="toggleLockUser(data.user_id)" 
                                    class="!text-xs" 
                                    :severity="data.is_locked ? 'success' : 'warn'" 
                                />
                                <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.users.edit', data.user_id)" class="!text-xs" />
                                <SecondaryButton :icon="Archive" label="Nonaktifkan" @click="confirmArchive(data.user_id)" severity="danger" class="!text-xs" />
                            </template>
                            <template v-else>
                                <SecondaryButton :icon="RefreshCw" label="Aktifkan" @click="restoreUser(data.user_id)" class="!text-xs" severity="success" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="users.total" :rows="users.per_page" :first="(users.current_page - 1) * users.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>

