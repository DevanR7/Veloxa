<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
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
import BottomSheet from '@/Components/UI/BottomSheet.vue';

import { Users, Search, Plus, Edit, Lock, Unlock, Trash2, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({
    clientUsers: Object,
    filters: Object,
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || 'all');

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
    { label: 'Semua Akun', value: 'all', icon: Users },
    { label: 'Aktif', value: 'active', icon: ShieldCheck },
    { label: 'Dibekukan', value: 'locked', icon: Lock },
];

const executeSearch = throttle(() => {
    router.get(route('admin.client-users.index'), { 
        search: search.value,
        status: status.value,
    }, { preserveState: true, replace: true });
}, 300);

watch([search, status], () => executeSearch());

const onPageChange = (event) => {
    router.get(route('admin.client-users.index'), { 
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value,
        status: status.value,
    }, { preserveState: true, preserveScroll: true });
};

const toggleLock = (user) => {
    const action = user.is_locked ? 'mengaktifkan kembali' : 'membekukan';
    openConfirm({
        title: user.is_locked ? 'Aktifkan Akun Portal' : 'Bekukan Akun Portal',
        message: `Apakah Anda yakin ingin ${action} akun portal untuk ${user.name}?`,
        type: user.is_locked ? 'success' : 'warning',
        onConfirm: () => router.patch(route('admin.client-users.toggle-lock', user.client_user_id))
    });
};

const deleteUser = (id) => {
    openConfirm({
        title: 'Hapus Akun Portal Klien',
        message: 'Apakah Anda yakin ingin menghapus akun portal ini secara permanen?',
        type: 'danger',
        onConfirm: () => router.delete(route('admin.client-users.destroy', id))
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
    <Head title="Akun Portal Klien" />

    <AuthenticatedLayout>
        <PageHeader title="Akun Portal Klien" subtitle="Kelola pengguna yang memiliki akses ke portal klien.">
            <Link :href="route('admin.client-users.create')" v-if="$can('create-client-users')">
                <PrimaryButton :icon="Plus" label="Tambah Akun" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-lg">
                <!-- Baris 1: TabSwitcher cakupan global -->
                <div class="w-full flex justify-start overflow-x-auto pb-1 sm:pb-0">
                    <TabSwitcher v-model="status" :options="statusOptions" />
                </div>

                <!-- Divider -->
                <div class="border-t border-gray-150 dark:border-gray-800 -mx-4"></div>

                <!-- Baris 2: Pencarian -->
                <div class="w-full sm:w-80">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama, email..." />
                </div>
            </div>

            <ResponsiveTable :items="clientUsers.data">
                <template #desktop>
                    <DataTable :value="clientUsers.data" dataKey="client_user_id" :paginator="false" hoverableRows>
                        
                        <Column header="Informasi Pengguna" sortable field="name">
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <img :src="data.avatar_url" @error="handleAvatarError" class="w-10 h-10 rounded-full border border-gray-200 dark:border-gray-700 object-cover" alt="Avatar">
                                    <div class="flex flex-col">
                                        <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.name }}</span>
                                        <span class="text-xs text-gray-500">{{ data.email }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Perusahaan Terhubung">
                            <template #body="{ data }">
                                <div v-if="data.clients.length === 0" class="text-gray-400 italic text-xs">Belum ada perusahaan</div>
                                <div v-else class="flex flex-wrap gap-1.5">
                                    <span v-for="client in data.clients" :key="client.client_id" class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase tracking-widest bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800">
                                        {{ client.client_name }} 
                                        <span class="text-gray-400 font-normal lowercase">({{ client.pivot.role }})</span>
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Status">
                            <template #body="{ data }">
                                <span v-if="data.is_locked" class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-xs bg-red-50 text-red-600 border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-800 inline-flex items-center gap-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
                                    <span>Dibekukan</span>
                                </span>
                                <span v-else class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-xs bg-green-50 text-green-600 border-green-200 dark:bg-green-950/20 dark:text-green-400 dark:border-green-800">
                                    Aktif
                                </span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 10rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <TableActionButton 
                                        v-if="$can('edit-client-users')"
                                        :icon="data.is_locked ? Unlock : Lock" 
                                        @click="toggleLock(data)" 
                                        :title="data.is_locked ? 'Aktifkan Akun' : 'Bekukan Akun'" 
                                        :severity="data.is_locked ? 'success' : 'warn'" 
                                    />
                                    <TableActionButton 
                                        v-if="$can('edit-client-users')"
                                        :icon="Edit" 
                                        :href="route('admin.client-users.edit', data.client_user_id)" 
                                        title="Edit" 
                                        severity="info" 
                                    />
                                    <TableActionButton 
                                        v-if="$can('delete-client-users')"
                                        :icon="Trash2" 
                                        @click="deleteUser(data.client_user_id)" 
                                        title="Hapus" 
                                        severity="danger" 
                                    />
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
                                    <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.name }}</span>
                                    <span class="text-xs text-gray-500">{{ data.email }}</span>
                                </div>
                            </div>
                            <span v-if="data.is_locked" class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase bg-red-50 text-red-600 border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-800">Dibekukan</span>
                            <span v-else class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase bg-green-50 text-green-600 border-green-200 dark:bg-green-950/20 dark:text-green-400 dark:border-green-800">Aktif</span>
                        </div>
                        <div class="flex flex-wrap gap-1">
                            <span v-for="client in data.clients" :key="client.client_id" class="px-2 py-0.5 rounded border text-[9px] font-bold uppercase bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-900/30 dark:text-blue-400 dark:border-blue-800">
                                {{ client.client_name }} ({{ client.pivot.role }})
                            </span>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <TableActionButton 
                                v-if="$can('edit-client-users')"
                                :icon="data.is_locked ? Unlock : Lock" 
                                @click="toggleLock(data)" 
                                :severity="data.is_locked ? 'success' : 'warn'" 
                            />
                            <TableActionButton 
                                v-if="$can('edit-client-users')"
                                :icon="Edit" 
                                :href="route('admin.client-users.edit', data.client_user_id)" 
                                severity="info" 
                            />
                            <TableActionButton 
                                v-if="$can('delete-client-users')"
                                :icon="Trash2" 
                                @click="deleteUser(data.client_user_id)" 
                                severity="danger" 
                            />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="clientUsers.total" :rows="clientUsers.per_page" :first="(clientUsers.current_page - 1) * clientUsers.per_page" @page="onPageChange" />
        </div>

        <!-- BottomSheet Modal Konfirmasi Aksi (Desktop Modal / Mobile Bottom Sheet) -->
        <BottomSheet :show="showConfirmModal" :header="confirmTitle" maxWidth="28rem" @close="showConfirmModal = false">
            <div class="space-y-4 pt-1">
                <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ confirmMessage }}</p>
                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showConfirmModal = false" class="!text-xs" />
                    <PrimaryButton 
                        :label="confirmTitle.includes('Hapus') || confirmTitle.includes('Bekukan') ? 'Ya, Lanjutkan' : 'Ya, Aktifkan'" 
                        @click="handleConfirm" 
                        :class="confirmActionType === 'danger' ? '!bg-red-600 hover:!bg-red-700 !border-red-600' : (confirmActionType === 'warning' ? '!bg-amber-600 hover:!bg-amber-700 !border-amber-600' : '')"
                        class="!text-xs" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
