<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
import axios from 'axios';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';

// Import Komponen Refund Supplier
import SupplierRefundModal from './Partials/SupplierRefundModal.vue';

// Import Partials untuk Tab Konten
import TabPurchaseOrders from './Partials/TabPurchaseOrders.vue';
import TabProducts from './Partials/TabProducts.vue';
import TabLedger from './Partials/TabLedger.vue';
import TabReturns from './Partials/TabReturns.vue';
import TabAdjustments from './Partials/TabAdjustments.vue';

// Icons
import { 
    Store, MapPin, Phone, CreditCard, Landmark, 
    Wallet, Undo2, Loader2, ArrowRight, Lock, Receipt,
    User, ChevronLeft, ChevronRight, ShoppingCart, 
    Package, BookOpen, RotateCcw, Settings2, AlertTriangle, Edit, Trash2
} from 'lucide-vue-next';

const props = defineProps({
    supplier: Object,
    companyBankAccounts: Array
});

const activeTab = ref('purchase_orders');
const tabData = ref({});
const isLoadingTab = ref(false);
const isRefundModalOpen = ref(false);
const confirm = useConfirm();

const actionMenuItems = computed(() => {
    const items = [];
    if (!props.supplier.deleted_at) {
        items.push({
            label: 'Edit Profil',
            icon: Edit,
            command: () => router.get(route('admin.suppliers.edit', props.supplier.supplier_id))
        });
        items.push({
            label: 'Nonaktifkan Supplier',
            icon: Trash2,
            class: 'text-red-600 dark:text-red-400',
            command: () => disableSupplier()
        });
    } else {
        items.push({
            label: 'Pulihkan Supplier',
            icon: RotateCcw,
            class: 'text-green-600 dark:text-green-400',
            command: () => restoreSupplier()
        });
    }
    return items;
});

// BottomSheet Confirmation Modal State
const showConfirmModal = ref(false);
const confirmTitle = ref('');
const confirmMessage = ref('');
const confirmActionType = ref('danger'); // 'danger' | 'success'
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

const disableSupplier = () => {
    openConfirm({
        title: 'Nonaktifkan Supplier',
        message: `Apakah Anda yakin ingin menonaktifkan supplier ${props.supplier.supplier_name}?`,
        type: 'danger',
        onConfirm: () => router.delete(route('admin.suppliers.destroy', props.supplier.supplier_id))
    });
};

const restoreSupplier = () => {
    openConfirm({
        title: 'Pulihkan Supplier',
        message: `Apakah Anda yakin ingin memulihkan kembali supplier ${props.supplier.supplier_name}?`,
        type: 'success',
        onConfirm: () => router.patch(route('admin.suppliers.restore', props.supplier.supplier_id))
    });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

// Fetcher Data Dinamis (Dilengkapi Pagination)
const fetchTabContent = async (tabName, page = 1, perPage = 10) => {
    isLoadingTab.value = true;
    try {
        const response = await axios.get(route('admin.suppliers.tab-content', props.supplier.supplier_id), {
            params: { tab: tabName, page: page, per_page: perPage }
        });
        tabData.value[tabName] = response.data;
    } catch (error) {
        console.error("Gagal load tab:", error);
    } finally {
        isLoadingTab.value = false;
    }
};

onMounted(() => fetchTabContent(activeTab.value));
watch(activeTab, (newTab) => {
    if (!tabData.value[newTab]) fetchTabContent(newTab);
});

// Helper Paginasi AJAX
const onPageChange = (event) => {
    fetchTabContent(activeTab.value, event.page + 1, event.rows);
};

const tabOptions = computed(() => [
    { label: 'Riwayat PO', value: 'purchase_orders', icon: ShoppingCart },
    { label: 'Daftar Produk', value: 'products', icon: Package },
    { label: 'Buku Besar (Ledger)', value: 'ledger', icon: BookOpen },
    { label: 'Retur Fisik', value: 'returns', icon: RotateCcw },
    { label: 'Penyesuaian Nilai', value: 'adjustments', icon: Settings2 }
]);
</script>

<template>
    <Head :title="`Supplier: ${supplier.supplier_name}`" />

    <AuthenticatedLayout>
        <PageHeader title="Pusat Informasi Vendor" subtitle="Pantau profil, saldo deposit, dan riwayat transaksi operasional supplier.">
            <BackButton :href="route('admin.suppliers.index')" />
        </PageHeader>

        <!-- BAGIAN ATAS: DASHBOARD INFORMASI -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">
            
            <!-- KOLOM KIRI: Profil & Kontak -->
            <CardWrapper class="xl:col-span-2 p-0 overflow-hidden flex flex-col">
                <div class="bg-gray-50 dark:bg-gray-800/50 p-6 border-b border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row gap-5 items-start">
                    <div class="w-16 h-16 rounded-lg bg-indigo-600 text-white flex items-center justify-center shrink-0 shadow-lg shadow-indigo-200 dark:shadow-none">
                        <Store :size="32" />
                    </div>
                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <h2 class="text-2xl font-black text-gray-900 dark:text-white uppercase tracking-tight">{{ supplier.supplier_name }}</h2>
                            <span v-if="supplier.supplier_code" class="bg-white dark:bg-gray-900 text-gray-600 dark:text-gray-400 px-2 py-0.5 rounded text-[10px] font-mono font-bold border border-gray-200 dark:border-gray-700 shadow-sm">{{ supplier.supplier_code }}</span>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-400 flex items-center gap-1.5 mt-2">
                            <MapPin :size="14" class="text-gray-400"/> {{ supplier.address || 'Alamat fisik belum diatur.' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-2 shrink-0">
                        <ActionMenu :items="actionMenuItems" label="Opsi" />
                    </div>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 dark:divide-gray-800 flex-1">
                    <div class="p-5 flex flex-col gap-1">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest flex items-center gap-1.5"><User :size="12"/> Penanggung Jawab</span>
                        <span class="font-bold text-gray-900 dark:text-gray-100 text-sm">{{ supplier.person_in_charge || 'Tanpa PIC' }}</span>
                        <div v-if="supplier.phone_numbers && supplier.phone_numbers.length" class="flex flex-col gap-0.5 mt-0.5">
                            <span v-for="(phone, index) in supplier.phone_numbers" :key="index" class="text-xs text-gray-500 font-mono flex items-center gap-1">
                                <Phone :size="10" /> {{ phone }}
                            </span>
                        </div>
                        <span v-else class="text-xs text-gray-500 font-mono">-</span>
                    </div>
                    <div class="p-5 flex flex-col gap-1">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest flex items-center gap-1.5"><Receipt :size="12"/> Kredensial Pajak</span>
                        <span class="font-bold text-gray-900 dark:text-gray-100 text-sm">NPWP Badan/Pribadi</span>
                        <span class="text-xs font-mono" :class="supplier.npwp ? 'text-gray-600 dark:text-gray-400' : 'text-red-500 italic'">{{ supplier.npwp || 'Belum didaftarkan' }}</span>
                    </div>
                    <div class="p-5 flex flex-col gap-1">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest flex items-center gap-1.5"><Landmark :size="12"/> Rekening Pencairan</span>
                        <span class="font-bold text-gray-900 dark:text-gray-100 text-sm">{{ supplier.bank_name || 'Bank -' }}</span>
                        <span class="text-xs font-mono" :class="supplier.account_number ? 'text-gray-600 dark:text-gray-400' : 'text-red-500 italic'">{{ supplier.account_number || 'Belum diatur' }}</span>
                    </div>
                </div>
            </CardWrapper>

            <!-- KOLOM KANAN: Wallet / Deposit Box -->
            <CardWrapper class="p-6 bg-gradient-to-br from-amber-50 to-orange-50 dark:from-amber-900/20 dark:to-orange-900/10 border-amber-200 dark:border-amber-800 flex flex-col justify-between">
                <div class="space-y-4">
                    <div class="bg-white/60 dark:bg-gray-900/40 p-4 rounded-lg border border-amber-100 dark:border-amber-800/50 backdrop-blur-sm">
                        <div class="flex items-center gap-2 text-amber-800 dark:text-amber-500 font-bold mb-1 text-xs uppercase tracking-wider">
                            <Wallet :size="14" /> Saldo Mengendap (Aktif)
                        </div>
                        <h3 class="text-3xl font-black text-amber-600 dark:text-amber-400">{{ formatCurrency(supplier.balance) }}</h3>
                    </div>

                    <div v-if="supplier.pending_balance > 0" class="bg-gray-50 dark:bg-gray-800/50 p-3 rounded-lg border border-gray-200 dark:border-gray-700 flex justify-between items-center shadow-sm">
                        <div class="flex items-center gap-2 text-gray-500 text-xs font-bold uppercase tracking-wider">
                            <Lock :size="14" /> Saldo Tertahan
                        </div>
                        <span class="text-sm font-bold text-gray-700 dark:text-gray-300">{{ formatCurrency(supplier.pending_balance) }}</span>
                    </div>
                </div>

                <div class="mt-6 pt-4 border-t border-amber-200/50 dark:border-amber-800/50">
                    <PrimaryButton 
                        v-if="supplier.balance > 0"
                        label="Tarik Tunai Deposit" 
                        :icon="Undo2" 
                        @click="isRefundModalOpen = true"
                        class="w-full justify-center !py-2.5 !bg-amber-600 hover:!bg-amber-700 !border-amber-600 shadow-sm"
                    />
                    <p v-else class="text-[10px] text-center text-amber-700/60 dark:text-amber-500/60 italic leading-tight">
                        Deposit berguna menampung uang kelebihan bayar atau pengembalian dana akibat retur fisik.
                    </p>
                </div>
            </CardWrapper>
        </div>

        <!-- BAGIAN BAWAH: TABEL DINAMIS (AJAX) -->
        <CardWrapper class="overflow-hidden">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex justify-start">
                <TabSwitcher v-model="activeTab" :options="tabOptions" />
            </div>
            
            <div class="p-0">
                
                <div v-if="isLoadingTab" class="flex flex-col items-center justify-center py-16 text-gray-400">
                    <Loader2 class="animate-spin mb-3 w-8 h-8 text-blue-500" />
                    <p class="text-sm font-medium">Memuat data sinkronisasi...</p>
                </div>

                <div v-else class="p-6 space-y-6">
                    
                    <!-- INFO BANNER: Menjelaskan Asal Usul Deposit (Overpayment / Retur) -->
                    <div v-if="supplier.balance > 0" class="p-4 bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900 rounded-lg flex items-start gap-3 shadow-sm text-sm">
                        <AlertTriangle class="text-amber-600 dark:text-amber-400 shrink-0 mt-0.5 animate-pulse" :size="18" />
                        <div>
                            <h4 class="font-bold text-amber-800 dark:text-amber-400">Pemberitahuan Saldo Deposit (Overpayment)</h4>
                            <p class="text-xs text-amber-700 dark:text-amber-500 mt-1 leading-relaxed">
                                Supplier ini memiliki saldo deposit mengendap sebesar <strong class="text-amber-800 dark:text-amber-300 font-extrabold">{{ formatCurrency(supplier.balance) }}</strong>. 
                                Saldo ini terkumpul secara otomatis akibat adanya **kelebihan bayar tagihan (overpayment)** pada beberapa Purchase Order atau hasil **retur barang fisik** yang dialokasikan ke saldo deposit. 
                                Anda dapat mencairkan saldo ini sewaktu-waktu menggunakan tombol <strong>"Tarik Tunai Deposit"</strong> di atas.
                            </p>
                        </div>
                    </div>

                    <!-- TAB 1: PURCHASE ORDERS -->
                    <div v-if="activeTab === 'purchase_orders' && tabData.purchase_orders">
                        <TabPurchaseOrders :data="tabData.purchase_orders.data" />
                    </div>

                    <!-- TAB 2: PRODUK TERSUPLAI -->
                    <div v-else-if="activeTab === 'products' && tabData.products">
                        <TabProducts :data="tabData.products.data" />
                    </div>

                    <!-- TAB 3: BUKU BESAR (LEDGER) -->
                    <div v-else-if="activeTab === 'ledger' && tabData.ledger">
                        <TabLedger :data="tabData.ledger.data" />
                    </div>

                    <!-- TAB 4: RETUR PEMBELIAN -->
                    <div v-else-if="activeTab === 'returns' && tabData.returns">
                        <TabReturns :data="tabData.returns.data" />
                    </div>

                    <!-- TAB 5: PENYESUAIAN NILAI (ADJUSTMENT) -->
                    <div v-else-if="activeTab === 'adjustments' && tabData.adjustments">
                        <TabAdjustments :data="tabData.adjustments.data" />
                    </div>

                    <!-- AJAX PAGINATION CONTROLS -->
                    <DataTablePaginator
                        v-if="tabData[activeTab] && tabData[activeTab].total > 0"
                        :totalRecords="tabData[activeTab].total"
                        :rows="tabData[activeTab].per_page"
                        :first="(tabData[activeTab].current_page - 1) * tabData[activeTab].per_page"
                        :rowsPerPageOptions="[10]"
                        @page="onPageChange"
                    />

                </div>
            </div>
        </CardWrapper>

        <!-- GLOBAL REFUND MODAL -->
        <SupplierRefundModal 
            v-model:show="isRefundModalOpen"
            :supplierId="supplier.supplier_id" 
            :availableBalance="supplier.balance"
            :companyBankAccounts="companyBankAccounts"
            @success="() => window.location.reload()"
        />

        <!-- BottomSheet Modal Konfirmasi Aksi (Desktop Modal / Mobile Bottom Sheet) -->
        <BottomSheet :show="showConfirmModal" :header="confirmTitle" maxWidth="28rem" @close="showConfirmModal = false">
            <div class="space-y-4 pt-1">
                <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ confirmMessage }}</p>
                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showConfirmModal = false" class="!text-xs" />
                    <PrimaryButton 
                        :label="confirmTitle.includes('Nonaktifkan') ? 'Ya, Lanjutkan' : 'Ya, Pulihkan'" 
                        @click="handleConfirm" 
                        :class="confirmActionType === 'danger' ? '!bg-red-600 hover:!bg-red-700 !border-red-600' : ''"
                        class="!text-xs" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
