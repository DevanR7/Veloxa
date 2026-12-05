<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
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
    Truck, Search, Plus, Archive, Edit, RotateCcw, Trash2, 
    ShieldCheck, CheckCircle2, AlertTriangle, AlertCircle, Cpu, DollarSign, Package, Inbox
} from 'lucide-vue-next';

const props = defineProps({
    shippingProviders: Object,
    filters: Object,
});

const { hasPermission } = usePermissions();

const search = ref(props.filters?.search || '');
const activeTab = ref(props.filters?.status === 'trash' ? 'trash' : 'active');
const isTrash = computed(() => activeTab.value === 'trash');

const tabOptions = [
    { label: 'Provider Aktif', value: 'active', icon: Truck },
    { label: 'Arsip / Nonaktif', value: 'trash', icon: Archive }
];

watch(activeTab, (newVal) => {
    router.get(route('admin.shipping-providers.index'), {
        status: newVal === 'trash' ? 'trash' : null,
        search: search.value
    }, { preserveState: true });
});

watch(() => props.filters?.status, (newStatus) => {
    activeTab.value = newStatus === 'trash' ? 'trash' : 'active';
});

watch(search, throttle((value) => {
    router.get(route('admin.shipping-providers.index'), { 
        search: value, 
        status: isTrash.value ? 'trash' : null 
    }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    router.get(route('admin.shipping-providers.index'), { 
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value, 
        status: isTrash.value ? 'trash' : null 
    }, { preserveState: true, preserveScroll: true });
};

// Archive Modal State (Rule 7: Amber Warning)
const showArchiveModal = ref(false);
const providerToArchive = ref(null);
const isArchiving = ref(false);

const requestArchive = (provider) => {
    providerToArchive.value = provider;
    showArchiveModal.value = true;
};

const executeArchive = () => {
    if (!providerToArchive.value) return;
    isArchiving.value = true;
    router.delete(route('admin.shipping-providers.destroy', providerToArchive.value.shipping_provider_id), {
        preserveScroll: true,
        onSuccess: () => {
            showArchiveModal.value = false;
            providerToArchive.value = null;
        },
        onFinish: () => {
            isArchiving.value = false;
        }
    });
};

// Restore Modal State (Rule 7: Emerald Success)
const showRestoreModal = ref(false);
const providerToRestore = ref(null);
const isRestoring = ref(false);

const requestRestore = (provider) => {
    providerToRestore.value = provider;
    showRestoreModal.value = true;
};

const executeRestore = () => {
    if (!providerToRestore.value) return;
    isRestoring.value = true;
    router.patch(route('admin.shipping-providers.restore', providerToRestore.value.shipping_provider_id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            showRestoreModal.value = false;
            providerToRestore.value = null;
        },
        onFinish: () => {
            isRestoring.value = false;
        }
    });
};

// Force Delete Modal State (Rule 7: Red Danger)
const showForceDeleteModal = ref(false);
const providerToForceDelete = ref(null);
const isForceDeleting = ref(false);

const requestForceDelete = (provider) => {
    providerToForceDelete.value = provider;
    showForceDeleteModal.value = true;
};

const executeForceDelete = () => {
    if (!providerToForceDelete.value) return;
    isForceDeleting.value = true;
    router.delete(route('admin.shipping-providers.force-delete', providerToForceDelete.value.shipping_provider_id), {
        preserveScroll: true,
        onSuccess: () => {
            showForceDeleteModal.value = false;
            providerToForceDelete.value = null;
        },
        onFinish: () => {
            isForceDeleting.value = false;
        }
    });
};

// Toggle status active/inactive
const toggleStatus = (provider) => {
    router.patch(route('admin.shipping-providers.toggle-status', provider.shipping_provider_id), {}, {
        preserveScroll: true
    });
};

const getTypeLabel = (type) => {
    return type === 'gateway' ? 'API Gateway' : 'Manual / Internal';
};

const getTypeColor = (type) => {
    return type === 'gateway'
        ? 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800'
        : 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800';
};

const getPricingLabel = (pricingType, flatRate) => {
    const map = {
        free: 'Gratis Ongkir',
        flat: `Tarif Tetap (Rp ${Number(flatRate || 0).toLocaleString('id-ID')})`,
        calculated_api: 'Otomatis via API',
        manual_input: 'Input Manual',
    };
    return map[pricingType] || pricingType;
};

const getPricingColor = (pricingType) => {
    const map = {
        free: 'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-950/30 dark:text-emerald-300 dark:border-emerald-800',
        flat: 'bg-sky-50 text-sky-700 border-sky-200 dark:bg-sky-950/30 dark:text-sky-300 dark:border-sky-800',
        calculated_api: 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/30 dark:text-purple-300 dark:border-purple-800',
        manual_input: 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-950/30 dark:text-amber-300 dark:border-amber-800',
    };
    return map[pricingType] || 'bg-slate-100 text-slate-700';
};
</script>

<template>
    <Head title="Metode & Provider Pengiriman" />

    <AuthenticatedLayout>
        <!-- PAGE HEADER: Clean without help button -->
        <PageHeader title="Metode Pengiriman" subtitle="Kelola opsi pengiriman internal, armada toko, dan integrasi gateway logistik.">
            <Link :href="route('admin.shipping-providers.create')" v-if="!isTrash && hasPermission('create-shipping-providers')">
                <PrimaryButton :icon="Plus" label="Tambah Provider" />
            </Link>
        </PageHeader>

        <!-- TABLE CONTAINER: Wrapped in CardWrapper (design.md) -->
        <CardWrapper class="overflow-hidden">
            <!-- Filter Toolbar (Rule 4: Two-tier layout) -->
            <div class="p-4 bg-slate-50/60 dark:bg-slate-800/40 rounded-t-md space-y-3">
                <!-- Baris Atas: TabSwitcher Status & Counter -->
                <div class="flex items-center justify-between">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <span class="text-xs text-slate-500 dark:text-slate-400 font-medium hidden sm:inline">
                        Total: {{ shippingProviders.total || 0 }} Provider
                    </span>
                </div>

                <!-- Garis Pembatas Tipis -->
                <div class="border-t border-slate-200 dark:border-slate-800 -mx-4"></div>

                <!-- Baris Bawah: Pencarian Dinamis -->
                <div class="flex items-center justify-between gap-4">
                    <div class="w-full sm:w-80">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama provider atau kode..." />
                    </div>
                </div>
            </div>

            <!-- Responsive Table -->
            <ResponsiveTable :items="shippingProviders.data">
                <template #desktop>
                    <DataTable :value="shippingProviders.data" dataKey="shipping_provider_id" :paginator="false" hoverableRows>
                        
                        <!-- Kolom Nama & Identitas -->
                        <Column field="name" header="Provider Pengiriman" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1.5 py-1">
                                    <div class="flex items-center gap-2">
                                        <span class="font-bold text-slate-900 dark:text-slate-100 text-sm">{{ data.name }}</span>
                                        <span class="text-xs text-slate-400 font-mono">({{ data.code }})</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="px-2 py-0.5 rounded-md border text-[9px] font-bold uppercase tracking-wider" :class="getTypeColor(data.type)">
                                            {{ getTypeLabel(data.type) }}
                                        </span>
                                        <span v-if="data.type === 'gateway' && data.gateway_provider" class="text-[9px] font-bold uppercase tracking-wider text-purple-700 dark:text-purple-300 bg-purple-50 dark:bg-purple-950/40 px-1.5 py-0.5 rounded-md border border-purple-200 dark:border-purple-800">
                                            {{ data.gateway_provider }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1 mt-0.5 flex-wrap">
                                        <span v-if="data.is_available_for_admin" class="px-1.5 py-0.5 text-[9px] font-medium rounded-sm bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                            Admin
                                        </span>
                                        <span v-if="data.is_available_for_client" class="px-1.5 py-0.5 text-[9px] font-medium rounded-sm bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 border border-sky-200 dark:border-sky-800">
                                            Portal Klien
                                        </span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Skema Tarif -->
                        <Column header="Skema Ongkir">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <span class="px-2 py-0.5 rounded-md border text-[10px] font-semibold w-fit" :class="getPricingColor(data.pricing_type)">
                                        {{ getPricingLabel(data.pricing_type, data.flat_rate) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Kurir / Keterangan -->
                        <Column header="Kurir / Detail">
                            <template #body="{ data }">
                                <div v-if="data.type === 'gateway' && data.config?.active_couriers" class="flex flex-wrap gap-1 max-w-xs">
                                    <span 
                                        v-for="c in data.config.active_couriers" 
                                        :key="c" 
                                        class="px-1.5 py-0.5 text-[9px] font-mono font-bold uppercase rounded-sm bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700"
                                    >
                                        {{ c }}
                                    </span>
                                </div>
                                <div v-else class="text-xs text-slate-500 dark:text-slate-400 max-w-xs truncate" :title="data.config?.description">
                                    {{ data.config?.description || 'Pengiriman standar internal' }}
                                </div>
                            </template>
                        </Column>

                        <!-- Kolom Status Aktif -->
                        <Column header="Status" style="width: 120px">
                            <template #body="{ data }">
                                <button 
                                    v-if="hasPermission('edit-shipping-providers') && !isTrash"
                                    type="button"
                                    @click="toggleStatus(data)"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold transition-colors cursor-pointer"
                                    :class="data.is_active 
                                        ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800' 
                                        : 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400 border border-slate-200 dark:border-slate-700'"
                                    title="Klik untuk ubah status aktif/nonaktif"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full" :class="data.is_active ? 'bg-emerald-500' : 'bg-slate-400'"></span>
                                    <span>{{ data.is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </button>
                                <span v-else class="text-xs font-medium" :class="data.is_active ? 'text-emerald-600' : 'text-slate-400'">
                                    {{ data.is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </template>
                        </Column>

                        <!-- Kolom Aksi -->
                        <Column header="Aksi" style="width: 130px" class="text-right">
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-1">
                                    <template v-if="!isTrash">
                                        <TableActionButton 
                                            v-if="hasPermission('edit-shipping-providers')" 
                                            :icon="Edit" 
                                            :href="route('admin.shipping-providers.edit', data.shipping_provider_id)" 
                                            title="Ubah Provider" 
                                            severity="secondary" 
                                        />
                                        <TableActionButton 
                                            v-if="hasPermission('delete-shipping-providers')" 
                                            :icon="Archive" 
                                            @click="requestArchive(data)" 
                                            title="Arsipkan Provider" 
                                            severity="warn" 
                                        />
                                    </template>
                                    <template v-else>
                                        <TableActionButton 
                                            v-if="hasPermission('delete-shipping-providers')" 
                                            :icon="RotateCcw" 
                                            @click="requestRestore(data)" 
                                            title="Pulihkan Provider" 
                                            severity="success" 
                                        />
                                        <TableActionButton 
                                            v-if="hasPermission('delete-shipping-providers')" 
                                            :icon="Trash2" 
                                            @click="requestForceDelete(data)" 
                                            title="Hapus Permanen" 
                                            severity="danger" 
                                        />
                                    </template>
                                </div>
                            </template>
                        </Column>

                        <!-- Template Empty State -->
                        <template #empty>
                            <div class="flex flex-col items-center justify-center py-12 text-slate-400 dark:text-slate-500">
                                <Inbox :size="40" :stroke-width="1.5" class="mb-2.5 opacity-50" />
                                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Tidak ada data provider pengiriman.</p>
                            </div>
                        </template>
                    </DataTable>
                </template>

                <!-- Mobile Card View -->
                <template #mobile="{ item }">
                    <div class="p-4 space-y-3 bg-white dark:bg-slate-900 border-b border-slate-200 dark:border-slate-800">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h4 class="font-bold text-slate-900 dark:text-slate-100 text-sm">{{ item.name }}</h4>
                                <span class="text-xs text-slate-400 font-mono">{{ item.code }}</span>
                            </div>
                            <span class="px-2 py-0.5 rounded-md border text-[9px] font-bold uppercase" :class="getTypeColor(item.type)">
                                {{ getTypeLabel(item.type) }}
                            </span>
                        </div>

                        <div class="flex items-center gap-2">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-semibold border" :class="getPricingColor(item.pricing_type)">
                                {{ getPricingLabel(item.pricing_type, item.flat_rate) }}
                            </span>
                        </div>

                        <div class="flex items-center justify-between pt-2 border-t border-slate-100 dark:border-slate-800">
                            <span class="text-xs font-medium" :class="item.is_active ? 'text-emerald-600' : 'text-slate-400'">
                                {{ item.is_active ? 'Aktif' : 'Nonaktif' }}
                            </span>
                            <div class="flex items-center gap-1.5">
                                <template v-if="!isTrash">
                                    <SecondaryButton 
                                        v-if="hasPermission('edit-shipping-providers')" 
                                        :icon="Edit" 
                                        label="Edit" 
                                        :href="route('admin.shipping-providers.edit', item.shipping_provider_id)" 
                                        class="!text-xs !py-1 !px-2.5" 
                                    />
                                    <SecondaryButton 
                                        v-if="hasPermission('delete-shipping-providers')" 
                                        :icon="Archive" 
                                        label="Arsip" 
                                        @click="requestArchive(item)" 
                                        severity="warn" 
                                        class="!text-xs !py-1 !px-2.5" 
                                    />
                                </template>
                                <template v-else>
                                    <SecondaryButton 
                                        v-if="hasPermission('delete-shipping-providers')" 
                                        :icon="RotateCcw" 
                                        label="Pulihkan" 
                                        @click="requestRestore(item)" 
                                        severity="success" 
                                        class="!text-xs !py-1 !px-2.5" 
                                    />
                                    <SecondaryButton 
                                        v-if="hasPermission('delete-shipping-providers')" 
                                        :icon="Trash2" 
                                        label="Hapus" 
                                        @click="requestForceDelete(item)" 
                                        severity="danger" 
                                        class="!text-xs !py-1 !px-2.5" 
                                    />
                                </template>
                            </div>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Paginator -->
            <DataTablePaginator 
                :totalRecords="shippingProviders.total || 0" 
                :rows="shippingProviders.per_page || 15" 
                :first="(shippingProviders.current_page - 1) * (shippingProviders.per_page || 15)" 
                @page="onPageChange" 
            />
        </CardWrapper>

        <!-- MODAL ARSIP (Rule 7: Semantic Amber Warning) -->
        <BottomSheet 
            :show="showArchiveModal" 
            header="Arsipkan Provider Pengiriman" 
            maxWidth="30rem"
            @close="showArchiveModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-amber-600 dark:text-amber-400">
                    <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center shrink-0">
                        <Archive :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">Arsipkan Provider Pengiriman?</h4>
                        <p class="text-xs text-slate-500">Metode ini tidak akan muncul pada pilihan transaksi baru</p>
                    </div>
                </div>

                <div class="p-3.5 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 rounded-md text-xs text-amber-800 dark:text-amber-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertCircle :size="14" class="shrink-0" />
                        Dampak Penonaktifan:
                    </p>
                    <p>
                        Provider <strong>"{{ providerToArchive?.name }}"</strong> akan dipindahkan ke tab Arsip dan tidak dapat dipilih saat staf membuat pesanan atau surat jalan baru. Riwayat pengiriman sebelumnya tetap aman.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-200 dark:border-slate-800">
                    <SecondaryButton label="Batal" @click="showArchiveModal = false" :disabled="isArchiving" />
                    <PrimaryButton 
                        label="Ya, Arsipkan" 
                        :icon="Archive" 
                        severity="warn" 
                        :isLoading="isArchiving" 
                        @click="executeArchive" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- MODAL RESTORE (Rule 7: Semantic Emerald Success) -->
        <BottomSheet 
            :show="showRestoreModal" 
            header="Pulihkan Provider Pengiriman" 
            maxWidth="30rem"
            @close="showRestoreModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-emerald-600 dark:text-emerald-400">
                    <div class="w-10 h-10 rounded-full bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center shrink-0">
                        <RotateCcw :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">Pulihkan Provider Pengiriman?</h4>
                        <p class="text-xs text-slate-500">Provider akan diaktifkan kembali ke daftar aktif</p>
                    </div>
                </div>

                <div class="p-3.5 bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/50 rounded-md text-xs text-emerald-800 dark:text-emerald-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <CheckCircle2 :size="14" class="shrink-0" />
                        Konfirmasi Pemulihan:
                    </p>
                    <p>
                        Provider <strong>"{{ providerToRestore?.name }}"</strong> akan dipulihkan dan dapat kembali dipilih pada alur pengiriman logistik ERP.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-200 dark:border-slate-800">
                    <SecondaryButton label="Batal" @click="showRestoreModal = false" :disabled="isRestoring" />
                    <PrimaryButton 
                        label="Ya, Pulihkan" 
                        :icon="RotateCcw" 
                        severity="success" 
                        :isLoading="isRestoring" 
                        @click="executeRestore" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- MODAL FORCE DELETE (Rule 7: Semantic Red Danger) -->
        <BottomSheet 
            :show="showForceDeleteModal" 
            header="Hapus Provider Permanen" 
            maxWidth="30rem"
            @close="showForceDeleteModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white">Hapus Provider Permanen?</h4>
                        <p class="text-xs text-slate-500">Tindakan ini permanen dan tidak dapat dibatalkan</p>
                    </div>
                </div>

                <div class="p-3.5 bg-red-50 dark:bg-red-950/30 border border-red-200 dark:border-red-800/50 rounded-md text-xs text-red-800 dark:text-red-300 leading-relaxed space-y-1">
                    <p class="font-bold flex items-center gap-1.5">
                        <AlertTriangle :size="14" class="shrink-0" />
                        Peringatan Keutuhan Data:
                    </p>
                    <p>
                        Apakah Anda yakin ingin menghapus <strong>"{{ providerToForceDelete?.name }}"</strong> selamanya dari basis data? Jika ada transaksi yang terikat, tindakan ini akan ditolak demi keutuhan audit log.
                    </p>
                </div>

                <div class="flex justify-end gap-3 pt-2 border-t border-slate-200 dark:border-slate-800">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" :disabled="isForceDeleting" />
                    <PrimaryButton 
                        label="Hapus Permanen" 
                        :icon="Trash2" 
                        severity="danger" 
                        :isLoading="isForceDeleting" 
                        @click="executeForceDelete" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
