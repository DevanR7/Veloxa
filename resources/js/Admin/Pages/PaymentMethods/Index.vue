<script setup>
import { ref, watch, computed } from 'vue';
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
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';

import { Wallet, Search, Plus, Archive, Edit, RefreshCw, XCircle, Users, ShieldCheck, CheckCircle2, Clock } from 'lucide-vue-next';

const props = defineProps({
    paymentMethods: Object,
    filters: Object,
});

const confirm = useConfirm();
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

const confirmArchive = (id) => {
    confirm.require({
        message: 'Arsipkan metode pembayaran ini? Metode ini tidak akan bisa dipilih lagi di form transaksi.',
        header: 'Konfirmasi Penonaktifan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.payment-methods.destroy', id))
    });
};

const confirmForceDelete = (id) => {
    confirm.require({
        message: 'Hapus permanen metode pembayaran ini? Pastikan metode ini tidak terikat dengan laporan.',
        header: 'Konfirmasi Hapus Permanen',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.payment-methods.force-delete', id))
    });
};

const restoreData = (id) => router.patch(route('admin.payment-methods.restore', id));

// Helpers untuk label
const getTypeLabel = (type) => {
    const types = { 'direct': 'Langsung (Kas)', 'pending': 'Transfer / Pending', 'gateway': 'Payment Gateway' };
    return types[type] || type;
};
const getTypeColor = (type) => {
    const colors = { 'direct': 'bg-green-50 text-green-600 border-green-200', 'pending': 'bg-orange-50 text-orange-600 border-orange-200', 'gateway': 'bg-purple-50 text-purple-600 border-purple-200' };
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
            <Link :href="route('admin.payment-methods.create')" v-if="!isTrash">
                <PrimaryButton :icon="Plus" label="Tambah Metode" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-150 dark:border-gray-800">
            <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4 rounded-t-2xl">
                <div class="flex items-center gap-4">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <div class="text-xs text-gray-500 dark:text-gray-400 hidden lg:block font-medium">
                        {{ paymentMethods.total || 0 }} metode ditemukan
                    </div>
                </div>
                <div class="w-full sm:w-80 shrink-0">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama metode pembayaran..." />
                </div>
            </div>

            <ResponsiveTable :items="paymentMethods.data">
                <template #desktop>
                    <DataTable :value="paymentMethods.data" dataKey="payment_method_id" :paginator="false" hoverableRows>
                        
                        <Column field="name" header="Metode Pembayaran" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1.5">
                                    <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.name }}</span>
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 rounded border text-[9px] font-bold uppercase tracking-widest" :class="getTypeColor(data.type)">
                                            {{ getTypeLabel(data.type) }}
                                        </span>
                                        <span v-if="data.type === 'gateway' && data.gateway_provider" class="text-[9px] font-bold uppercase tracking-wider text-gray-500">
                                            ({{ data.gateway_provider }})
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aturan Klien">
                            <template #body="{ data }">
                                <div v-if="!data.is_available_for_client" class="text-xs text-gray-400 italic">Tidak Tersedia</div>
                                <div v-else-if="data.type === 'gateway'" class="text-xs text-purple-600 dark:text-purple-400 font-semibold bg-purple-50 dark:bg-purple-900/20 px-2 py-1 rounded w-fit border border-purple-100 dark:border-purple-800">
                                    Diatur oleh Gateway
                                </div>
                                <div v-else class="flex flex-col gap-1 text-[11px]">
                                    <span class="text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> 
                                        Input: <strong class="text-gray-800 dark:text-gray-200">{{ getInputLabel(data.client_input_config) }}</strong>
                                    </span>
                                    <span class="text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="data.client_status_default === 'completed' ? 'bg-green-500' : 'bg-orange-500'"></span> 
                                        Status: <strong :class="data.client_status_default === 'completed' ? 'text-green-600' : 'text-orange-600'">{{ data.client_status_default === 'completed' ? 'Lunas' : 'Menunggu' }}</strong>
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aturan Internal / Admin">
                            <template #body="{ data }">
                                <div v-if="!data.is_available_for_admin" class="text-xs text-gray-400 italic">Tidak Tersedia</div>
                                <div v-else-if="data.type === 'gateway'" class="text-xs text-purple-600 dark:text-purple-400 font-semibold bg-purple-50 dark:bg-purple-900/20 px-2 py-1 rounded w-fit border border-purple-100 dark:border-purple-800">
                                    Diatur oleh Gateway
                                </div>
                                <div v-else class="flex flex-col gap-1 text-[11px]">
                                    <span class="text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full bg-gray-400"></span> 
                                        Input: <strong class="text-gray-800 dark:text-gray-200">{{ getInputLabel(data.internal_input_config) }}</strong>
                                    </span>
                                    <span class="text-gray-600 dark:text-gray-400 flex items-center gap-1.5">
                                        <span class="w-1.5 h-1.5 rounded-full" :class="data.internal_status_default === 'completed' ? 'bg-green-500' : 'bg-orange-500'"></span> 
                                        Status: <strong :class="data.internal_status_default === 'completed' ? 'text-green-600' : 'text-orange-600'">{{ data.internal_status_default === 'completed' ? 'Lunas' : 'Menunggu' }}</strong>
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Status" style="width: 10%">
                            <template #body="{ data }">
                                <span v-if="data.is_active" class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-green-50 text-green-600 border-green-200">Aktif</span>
                                <span v-else class="px-2.5 py-1 rounded-md border text-[10px] tracking-widest font-bold uppercase shadow-sm bg-gray-50 text-gray-600 border-gray-200">Nonaktif</span>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <template v-if="!isTrash">
                                        <TableActionButton :icon="Edit" :href="route('admin.payment-methods.edit', data.payment_method_id)" title="Edit" severity="info" />
                                        <TableActionButton :icon="Archive" @click="confirmArchive(data.payment_method_id)" title="Arsipkan" severity="warn" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RefreshCw" @click="restoreData(data.payment_method_id)" title="Pulihkan" severity="success" />
                                        <TableActionButton :icon="XCircle" @click="confirmForceDelete(data.payment_method_id)" title="Hapus Permanen" severity="danger" />
                                    </template>
                                </div>
                            </template>
                        </Column>
                        
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3 border-l-4" :class="data.is_active ? 'border-green-500' : 'border-gray-300'">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col">
                                <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.name }}</span>
                                <span class="text-xs text-gray-500 mt-1">{{ getTypeLabel(data.type) }} {{ data.gateway_provider ? `(${data.gateway_provider})` : '' }}</span>
                            </div>
                            <span v-if="data.is_active" class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase bg-green-50 text-green-600 border-green-200">Aktif</span>
                            <span v-else class="px-2 py-0.5 rounded border text-[10px] font-bold uppercase bg-gray-50 text-gray-600 border-gray-200">Nonaktif</span>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-2 mt-2">
                            <div class="bg-gray-50 dark:bg-gray-800/50 p-2 rounded border border-gray-100 dark:border-gray-700">
                                <span class="text-[10px] font-bold text-gray-400 uppercase block mb-1">Klien</span>
                                <div v-if="!data.is_available_for_client" class="text-[10px] text-gray-500 italic">Tidak Tersedia</div>
                                <div v-else-if="data.type === 'gateway'" class="text-[10px] text-purple-500 font-medium">Auto Gateway</div>
                                <div v-else class="text-[10px] text-gray-700 dark:text-gray-300 leading-tight">
                                    <div>In: <span class="font-semibold">{{ getInputLabel(data.client_input_config) }}</span></div>
                                    <div class="mt-0.5 flex items-center gap-1"><component :is="data.client_status_default === 'completed' ? CheckCircle2 : Clock" :size="10" :class="data.client_status_default === 'completed' ? 'text-green-500' : 'text-orange-500'" /> {{ data.client_status_default === 'completed' ? 'Lunas' : 'Menunggu' }}</div>
                                </div>
                            </div>
                            <div class="bg-gray-50 dark:bg-gray-800/50 p-2 rounded border border-gray-100 dark:border-gray-700">
                                <span class="text-[10px] font-bold text-gray-400 uppercase block mb-1">Internal</span>
                                <div v-if="!data.is_available_for_admin" class="text-[10px] text-gray-500 italic">Tidak Tersedia</div>
                                <div v-else-if="data.type === 'gateway'" class="text-[10px] text-purple-500 font-medium">Auto Gateway</div>
                                <div v-else class="text-[10px] text-gray-700 dark:text-gray-300 leading-tight">
                                    <div>In: <span class="font-semibold">{{ getInputLabel(data.internal_input_config) }}</span></div>
                                    <div class="mt-0.5 flex items-center gap-1"><component :is="data.internal_status_default === 'completed' ? CheckCircle2 : Clock" :size="10" :class="data.internal_status_default === 'completed' ? 'text-green-500' : 'text-orange-500'" /> {{ data.internal_status_default === 'completed' ? 'Lunas' : 'Menunggu' }}</div>
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800 mt-1">
                            <template v-if="!isTrash">
                                <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.payment-methods.edit', data.payment_method_id)" class="!text-xs" />
                                <SecondaryButton :icon="Archive" label="Arsip" @click="confirmArchive(data.payment_method_id)" severity="warn" class="!text-xs" />
                            </template>
                            <template v-else>
                                <SecondaryButton :icon="RefreshCw" label="Pulihkan" @click="restoreData(data.payment_method_id)" class="!text-xs" severity="success" />
                                <SecondaryButton :icon="XCircle" label="Hapus" @click="confirmForceDelete(data.payment_method_id)" severity="danger" class="!text-xs" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="paymentMethods.total" :rows="paymentMethods.per_page" :first="(paymentMethods.current_page - 1) * paymentMethods.per_page" @page="onPageChange" />
        </div>
    </AuthenticatedLayout>
</template>

