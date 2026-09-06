<script setup>
import { ref, watch } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import Pagination from '@/Components/UI/Pagination.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import Column from 'primevue/column';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import { RotateCcw, Trash2, Calendar, ShoppingCart } from 'lucide-vue-next';

const props = defineProps({
    myOrders: Object, // Paginated trashed orders
});

// Main tab — "trashed" is active on this page
const activeMainTab = ref('trashed');

// Main page tabs — mirrored from Index.vue
const mainTabOptions = [
    { label: 'Pesanan Saya', value: 'orders', icon: ShoppingCart },
    { label: 'Tong Sampah Draft', value: 'trashed', icon: Trash2 }
];

// Watch — if user switches back to "orders", navigate to Index
watch(activeMainTab, (val) => {
    if (val === 'orders') {
        router.visit(route('client.client-orders.index'));
    }
});

const showRestoreModal = ref(false);
const showForceDeleteModal = ref(false);
const selectedOrderId = ref(null);
const isProcessing = ref(false);

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        year: 'numeric', month: 'long', day: 'numeric',
        hour: '2-digit', minute: '2-digit'
    });
};

const handleRestore = (id) => {
    selectedOrderId.value = id;
    showRestoreModal.value = true;
};

const confirmRestore = () => {
    if (!selectedOrderId.value) return;
    isProcessing.value = true;
    router.post(route('client.client-orders.restore', selectedOrderId.value), {}, {
        onFinish: () => {
            isProcessing.value = false;
            showRestoreModal.value = false;
            selectedOrderId.value = null;
        }
    });
};

const handleForceDelete = (id) => {
    selectedOrderId.value = id;
    showForceDeleteModal.value = true;
};

const confirmForceDelete = () => {
    if (!selectedOrderId.value) return;
    isProcessing.value = true;
    router.delete(route('client.client-orders.forceDelete', selectedOrderId.value), {
        onFinish: () => {
            isProcessing.value = false;
            showForceDeleteModal.value = false;
            selectedOrderId.value = null;
        }
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Tong Sampah - Draft" />

        <!-- Header Utama ERP (PageHeader Component) -->
        <PageHeader
            title="Tong Sampah Draft"
            subtitle="Daftar draft pesanan online yang telah Anda hapus. Draft dapat dipulihkan atau dihapus secara permanen."
            badge="Trash"
            badgeVariant="danger"
        />

        <!-- Toolbar: Tab Utama (Pesanan Saya vs Tong Sampah) -->
        <CardWrapper class="p-4 mb-6">
            <TabSwitcher v-model="activeMainTab" :options="mainTabOptions" />
        </CardWrapper>

        <!-- Main Content Card -->
        <CardWrapper class="overflow-hidden">
            <ResponsiveTable :items="myOrders?.data || []">
                <!-- Desktop View (PrimeVue DataTable) -->
                <template #desktop>
                    <DataTable :value="myOrders?.data || []" :paginator="false" hoverableRows dataKey="order_id" stripedRows>
                        <Column field="order_number" header="No. Dokumen" sortable>
                            <template #body="{ data }">
                                <span class="font-mono font-bold text-primary-600 dark:text-primary-400">{{ data.order_number }}</span>
                            </template>
                        </Column>
                        <Column field="deleted_at" header="Waktu Dihapus" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-1.5 text-gray-600 dark:text-gray-400">
                                    <Calendar class="w-4 h-4 shrink-0" />
                                    {{ formatDate(data.deleted_at) }}
                                </div>
                            </template>
                        </Column>
                        <Column header="Aksi" class="text-center" headerClass="justify-center" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-center gap-2">
                                    <TableActionButton
                                        severity="info"
                                        title="Pulihkan Draft"
                                        :icon="RotateCcw"
                                        @click="handleRestore(data.order_id)"
                                    />
                                    <TableActionButton
                                        severity="danger"
                                        title="Hapus Permanen"
                                        :icon="Trash2"
                                        @click="handleForceDelete(data.order_id)"
                                    />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <!-- Mobile Card View -->
                <template #mobile="{ item }">
                    <div class="p-4 space-y-3">
                        <div class="flex justify-between items-center">
                            <span class="font-mono font-bold text-sm text-primary-600 dark:text-primary-400">
                                {{ item.order_number }}
                            </span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold uppercase border bg-red-50 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-300 dark:border-red-800/60">
                                Terhapus
                            </span>
                        </div>

                        <div class="text-xs text-gray-600 dark:text-gray-400">
                            <span class="text-gray-400 block mb-0.5">Waktu Dihapus:</span>
                            <span class="flex items-center gap-1">
                                <Calendar class="w-3.5 h-3.5 text-gray-400" />
                                {{ formatDate(item.deleted_at) }}
                            </span>
                        </div>

                        <div class="flex justify-end gap-2 pt-2.5 border-t border-dashed border-gray-150 dark:border-gray-800">
                            <SecondaryButton
                                label="Pulihkan"
                                :icon="RotateCcw"
                                @click="handleRestore(item.order_id)"
                            />
                            <PrimaryButton
                                label="Hapus"
                                :icon="Trash2"
                                @click="handleForceDelete(item.order_id)"
                                class="!bg-rose-600 hover:!bg-rose-700 !border-rose-600"
                            />
                        </div>
                    </div>
                </template>

                <!-- Empty State Fallback -->
                <template #empty>
                    <div class="text-center py-16 bg-gray-50/30 dark:bg-gray-900/30">
                        <Trash2 class="w-12 h-12 mx-auto text-gray-400 mb-3" />
                        <p class="text-base font-semibold text-gray-700 dark:text-gray-300">Tong Sampah Kosong</p>
                        <p class="text-sm text-gray-500 dark:text-gray-400 mt-1 max-w-md mx-auto">
                            Tidak ada draft pesanan online yang dihapus saat ini.
                        </p>
                    </div>
                </template>
            </ResponsiveTable>

            <!-- Paginated Navigation -->
            <Pagination :meta="myOrders" />
        </CardWrapper>

        <!-- BottomSheet Confirmation Modal: Restore -->
        <BottomSheet
            :show="showRestoreModal"
            header="Konfirmasi Pulihkan Draft"
            maxWidth="28rem"
            @close="showRestoreModal = false"
        >
            <div class="space-y-4 p-1">
                <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                    Apakah Anda yakin ingin memulihkan draft pesanan ini? Pesanan akan dikembalikan ke daftar draft aktif Anda.
                </p>
                <div class="flex justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showRestoreModal = false" :disabled="isProcessing" />
                    <PrimaryButton
                        label="Ya, Pulihkan"
                        :icon="RotateCcw"
                        @click="confirmRestore"
                        :isLoading="isProcessing"
                        :disabled="isProcessing"
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- BottomSheet Confirmation Modal: Hapus Permanen -->
        <BottomSheet
            :show="showForceDeleteModal"
            header="Hapus Permanen Draft"
            maxWidth="28rem"
            @close="showForceDeleteModal = false"
        >
            <div class="space-y-4 p-1">
                <div class="p-3 bg-rose-50 dark:bg-rose-950/30 rounded-lg border border-rose-200 dark:border-rose-900/50 text-rose-700 dark:text-rose-300 text-xs font-semibold">
                    Peringatan: Tindakan ini tidak dapat dibatalkan. Data draft pesanan beserta item di dalamnya akan dihapus secara permanen dari sistem.
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                    Apakah Anda yakin ingin menghapus permanen draft pesanan ini?
                </p>
                <div class="flex justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" :disabled="isProcessing" />
                    <PrimaryButton
                        label="Hapus Permanen"
                        :icon="Trash2"
                        @click="confirmForceDelete"
                        class="!bg-rose-600 hover:!bg-rose-700 !border-rose-600"
                        :isLoading="isProcessing"
                        :disabled="isProcessing"
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
