<script setup>
import { ref, computed } from 'vue';
import { Head, router, Link } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import ImageLightboxModal from '@/Components/UI/ImageLightboxModal.vue';
import TabOverviewDetail from './Partials/TabOverviewDetail.vue';
import TabProductSuppliers from './Partials/TabProductSuppliers.vue';
import TabSalesHistory from './Partials/TabSalesHistory.vue';
import { 
    Package, 
    Edit, 
    Trash2, 
    Archive,
    RotateCcw,
    Printer, 
    Building2, 
    History, 
    Receipt, 
    CheckCircle2, 
    Ban,
    AlertCircle, 
    RefreshCw, 
    Plus,
    Activity as ActivityIcon,
    FileText
} from 'lucide-vue-next';

const props = defineProps({
    product: { type: Object, required: true },
    barcodeSVG: { type: String, default: null },
    barcodePNG: { type: String, default: null },
    totalSold: { type: Number, default: 0 },
    totalRevenue: { type: Number, default: 0 },
    marginPerUnit: { type: Number, default: 0 },
    marginPercentage: { type: Number, default: 0 },
    markupPercentage: { type: Number, default: 0 },
    potentialProfit: { type: Number, default: 0 },
    activities: { type: Array, default: () => [] },
    allSuppliers: { type: Array, default: () => [] }
});

const toast = useToast();
const activeBottomTab = ref('suppliers');

const bottomTabOptions = computed(() => [
    { label: 'Pemasok Terdaftar', value: 'suppliers', icon: Building2, count: props.product.supplier_links?.length || 0 },
    { label: 'Riwayat Penjualan & Opname', value: 'history', icon: Receipt, count: (props.product.invoice_items?.length || 0) + (props.product.stock_opname_items?.length || 0) },
    { label: 'Log Audit Sistem', value: 'activity', icon: History, count: props.activities?.length || 0 }
]);

const showLightbox = ref(false);
const lightboxInitialIndex = ref(0);
const showArchiveModal = ref(false);
const showForceDeleteModal = ref(false);
const showToggleStatusModal = ref(false);
const isArchiving = ref(false);
const isForceDeleting = ref(false);
const isTogglingStatus = ref(false);

const executeToggleStatus = () => {
    isTogglingStatus.value = true;
    router.patch(route('admin.products.toggle-status', props.product.product_id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            showToggleStatusModal.value = false;
            toast.add({ 
                severity: 'success', 
                summary: 'Berhasil', 
                detail: `Status produk berhasil diperbarui.`, 
                life: 3000 
            });
        },
        onError: (err) => {
            toast.add({ 
                severity: 'error', 
                summary: 'Gagal', 
                detail: err.message || 'Terjadi kesalahan sistem.', 
                life: 3500 
            });
        },
        onFinish: () => {
            isTogglingStatus.value = false;
        }
    });
};

const menuItems = computed(() => {
    const items = [];
    
    if (!props.product.deleted_at) {
        // 1. Edit Master Produk
        items.push({
            label: 'Edit Produk',
            icon: Edit,
            command: () => router.visit(route('admin.products.edit', props.product.product_id))
        });

        // 2. Kartu Stok
        items.push({
            label: 'Kartu Stok',
            icon: FileText,
            command: () => router.visit(route('admin.reports.stock-card', { product_id: props.product.product_id }))
        });

        // 3. Riwayat Audit Produk
        items.push({
            label: 'Riwayat Audit Produk',
            icon: History,
            command: () => router.visit(route('admin.reports.product-history', { product_id: props.product.product_id }))
        });

        // 4. Cetak Barcode Label
        items.push({
            label: 'Cetak Label Barcode',
            icon: Printer,
            command: () => window.open(route('admin.products.print-barcode', props.product.product_id), '_blank')
        });

        // 3. Toggle Aktif/Nonaktif
        if (props.product.is_active) {
            items.push({
                label: 'Nonaktifkan Produk',
                icon: Ban,
                command: () => { showToggleStatusModal.value = true; }
            });
        } else {
            items.push({
                label: 'Aktifkan Produk',
                icon: CheckCircle2,
                command: () => { showToggleStatusModal.value = true; }
            });
        }

        // 4. Arsipkan Produk (Soft Delete)
        items.push({
            label: 'Arsipkan Produk',
            icon: Archive,
            class: 'text-rose-600 dark:text-rose-400',
            command: () => { showArchiveModal.value = true; }
        });
    } else {
        // Pulihkan jika di tong sampah
        items.push({
            label: 'Pulihkan Produk',
            icon: RotateCcw,
            class: 'text-emerald-600 dark:text-emerald-400',
            command: () => router.patch(route('admin.products.restore', props.product.product_id))
        });
    }

    // 5. Hapus Permanen
    items.push({
        label: 'Hapus Permanen',
        icon: Trash2,
        class: 'text-rose-600 dark:text-rose-400',
        command: () => { showForceDeleteModal.value = true; }
    });

    return items;
});

const openLightbox = (index = 0) => {
    lightboxInitialIndex.value = index;
    showLightbox.value = true;
};

const executeArchive = () => {
    isArchiving.value = true;
    router.delete(route('admin.products.destroy', props.product.product_id), {
        preserveScroll: true,
        onSuccess: () => {
            showArchiveModal.value = false;
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Produk dipindahkan ke sampah.', life: 3000 });
        },
        onError: (err) => {
            toast.add({ severity: 'error', summary: 'Gagal', detail: err.message || 'Terjadi kesalahan sistem.', life: 3500 });
        },
        onFinish: () => {
            isArchiving.value = false;
        }
    });
};

const executeForceDelete = () => {
    isForceDeleting.value = true;
    router.delete(route('admin.products.forceDelete', props.product.product_id), {
        preserveScroll: true,
        onSuccess: () => {
            showForceDeleteModal.value = false;
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Produk dihapus permanen.', life: 3000 });
        },
        onError: (err) => {
            toast.add({ severity: 'error', summary: 'Gagal', detail: err.message || 'Terjadi kesalahan sistem.', life: 3500 });
        },
        onFinish: () => {
            isForceDeleting.value = false;
        }
    });
};

const formattedActivities = computed(() => {
    return props.activities.map(act => {
        let icon = ActivityIcon;
        let color = 'bg-blue-500';
        let title = 'Aktivitas Sistem';

        if (act.event === 'created') {
            icon = Plus;
            color = 'bg-emerald-500';
            title = 'Produk Dibuat';
        } else if (act.event === 'updated') {
            icon = RefreshCw;
            color = 'bg-sky-500';
            title = 'Data Diperbarui';
        } else if (act.event === 'deleted') {
            icon = Trash2;
            color = 'bg-rose-500';
            title = 'Produk Diarsipkan';
        }

        return {
            title,
            icon,
            color,
            description: `${act.causer?.full_name || 'Sistem'} melakukan perubahan pada master produk.`,
            date: new Date(act.created_at).toLocaleDateString('id-ID', {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            })
        };
    });
});
</script>

<template>
    <Head :title="product.product_name" />

    <AuthenticatedLayout>
        <div class="space-y-6 pb-16">
            
            <!-- PAGE HEADER: ACTION MENU ON LEFT, BACK BUTTON ON FAR RIGHT -->
            <PageHeader 
                :title="product.product_name" 
                :subtitle="`Master SKU: ${product.product_code} | Kategori: ${product.category?.name || 'Umum'} | Satuan: ${product.unit?.name || 'Unit'}`"
                :badge="product.is_active ? 'Aktif ERP' : 'Non-Aktif'"
                :badgeVariant="product.is_active ? 'success' : 'danger'"
            >
                <ActionMenu :items="menuItems" label="Opsi Produk" />
                <BackButton :href="route('admin.products.index')" />
            </PageHeader>

            <!-- BAGIAN 1: IKHTISAR LENGKAP & KINERJA GLOBAL PRODUK -->
            <TabOverviewDetail 
                :product="product"
                :barcodeSVG="barcodeSVG"
                :barcodePNG="barcodePNG"
                :totalSold="totalSold"
                :totalRevenue="totalRevenue"
                :marginPerUnit="marginPerUnit"
                :marginPercentage="marginPercentage"
                :markupPercentage="markupPercentage"
                :potentialProfit="potentialProfit"
                @open-lightbox="openLightbox"
            />

            <!-- BAGIAN 2: TABBED CARD UNTUK DATA TERKAIT (PEMASOK, PENJUALAN, LOG AUDIT) -->
            <CardWrapper class="overflow-hidden">
                <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex justify-start">
                    <TabSwitcher v-model="activeBottomTab" :options="bottomTabOptions" />
                </div>

                <div class="p-6">
                    <!-- TAB 1: PEMASOK TERHUBUNG -->
                    <div v-show="activeBottomTab === 'suppliers'">
                        <TabProductSuppliers
                            :product="product"
                            :all-suppliers="allSuppliers"
                        />
                    </div>

                    <!-- TAB 2: RIWAYAT PENJUALAN & OPNAME -->
                    <div v-show="activeBottomTab === 'history'">
                        <TabSalesHistory 
                            :product="product" 
                        />
                    </div>

                    <!-- TAB 3: LOG AUDIT SISTEM -->
                    <div v-show="activeBottomTab === 'activity'" class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h4 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider flex items-center gap-1.5">
                                <History :size="15" class="text-sky-500" />
                                Riwayat Jejak Audit Perubahan Produk
                            </h4>
                            <span class="text-xs font-mono text-gray-400 font-semibold">{{ formattedActivities.length }} Catatan</span>
                        </div>
                        
                        <div v-if="formattedActivities.length > 0" class="max-h-96 overflow-y-auto pr-2 space-y-2.5 border border-gray-200 dark:border-gray-800 rounded-lg p-4 bg-gray-50/50 dark:bg-gray-900/40">
                            <div 
                                v-for="(log, idx) in formattedActivities" 
                                :key="idx"
                                class="p-3 bg-white dark:bg-gray-800 rounded-md border border-gray-200 dark:border-gray-700/80 shadow-xs flex items-start justify-between gap-3 text-xs"
                            >
                                <div class="flex items-start gap-3">
                                    <div class="w-7 h-7 rounded-full flex items-center justify-center shrink-0 text-white mt-0.5" :class="log.color">
                                        <component :is="log.icon" :size="14" />
                                    </div>
                                    <div>
                                        <h5 class="font-bold text-gray-900 dark:text-white text-xs">{{ log.title }}</h5>
                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5">{{ log.description }}</p>
                                    </div>
                                </div>
                                <span class="text-[10px] font-mono font-semibold text-gray-400 dark:text-gray-500 shrink-0 bg-gray-50 dark:bg-gray-900 px-2 py-1 rounded border border-gray-150 dark:border-gray-800">
                                    {{ log.date }}
                                </span>
                            </div>
                        </div>
                        <div v-else class="text-center text-gray-400 dark:text-gray-600 py-12">
                            <History :size="36" class="mx-auto mb-2 opacity-30" />
                            <span class="text-xs italic">Belum ada catatan aktivitas sistem pada produk ini.</span>
                        </div>
                    </div>
                </div>
            </CardWrapper>

        </div>

        <!-- MODAL TOGGLE STATUS (AKTIF/NONAKTIF) -->
        <BottomSheet 
            :show="showToggleStatusModal" 
            :header="product.is_active ? 'Konfirmasi Nonaktifkan Produk' : 'Konfirmasi Aktifkan Produk'" 
            maxWidth="32rem" 
            @close="showToggleStatusModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3" :class="product.is_active ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400'">
                    <div 
                        class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"
                        :class="product.is_active ? 'bg-amber-100 dark:bg-amber-900/30' : 'bg-emerald-100 dark:bg-emerald-900/30'"
                    >
                        <Ban v-if="product.is_active" :size="20" />
                        <CheckCircle2 v-else :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                            {{ product.is_active ? 'Nonaktifkan Produk Ini?' : 'Aktifkan Kembali Produk Ini?' }}
                        </h4>
                        <p class="text-xs text-gray-500">
                            {{ product.is_active ? 'Produk akan disembunyikan dari transaksi penjualan baru.' : 'Produk akan kembali aktif di katalog dan kasir.' }}
                        </p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    <template v-if="product.is_active">
                        Apakah Anda yakin ingin menonaktifkan produk <strong>"{{ product.product_name }}"</strong> ({{ product.product_code }})? Produk yang dinonaktifkan tidak akan dapat dipilih pada transaksi penjualan baru dan disembunyikan dari katalog publik.
                    </template>
                    <template v-else>
                        Apakah Anda yakin ingin mengaktifkan kembali produk <strong>"{{ product.product_name }}"</strong> ({{ product.product_code }})? Produk akan dapat kembali dipilih pada seluruh transaksi operasional.
                    </template>
                </p>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" @click="showToggleStatusModal = false" :disabled="isTogglingStatus" />
                    <PrimaryButton 
                        :label="product.is_active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'" 
                        @click="executeToggleStatus" 
                        :severity="product.is_active ? 'danger' : 'success'" 
                        :loading="isTogglingStatus" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- MODAL ARSIP / SOFT DELETE -->
        <BottomSheet 
            :show="showArchiveModal" 
            header="Konfirmasi Arsip Master Produk" 
            maxWidth="32rem" 
            @close="showArchiveModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-amber-600 dark:text-amber-400">
                    <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center shrink-0">
                        <Archive :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Pindahkan Produk ke Arsip?</h4>
                        <p class="text-xs text-gray-500">Data dapat dipulihkan kapan saja melalui menu Arsip.</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Produk <strong>"{{ product.product_name }}"</strong> ({{ product.product_code }}) akan dipindahkan ke arsip sampah dan disembunyikan dari transaksi baru serta pencarian kasir.
                </p>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" @click="showArchiveModal = false" :disabled="isArchiving" />
                    <PrimaryButton label="Arsipkan Produk" @click="executeArchive" severity="warn" :loading="isArchiving" />
                </div>
            </div>
        </BottomSheet>

        <!-- MODAL FORCE DELETE -->
        <BottomSheet 
            :show="showForceDeleteModal" 
            header="Hapus Permanen Master Produk" 
            maxWidth="32rem" 
            @close="showForceDeleteModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Permanen Master Produk?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini permanen dan bersifat ireversibel.</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Apakah Anda yakin ingin menghapus secara permanen master produk <strong>"{{ product.product_name }}"</strong> ({{ product.product_code }}) beserta seluruh riwayat galeri gambarnya?
                </p>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" :disabled="isForceDeleting" />
                    <PrimaryButton label="Ya, Hapus Permanen" @click="executeForceDelete" severity="danger" :loading="isForceDeleting" />
                </div>
            </div>
        </BottomSheet>

        <!-- MODAL IMAGE LIGHTBOX PREVIEW -->
        <ImageLightboxModal 
            :show="showLightbox" 
            :images="product.images && product.images.length > 0 ? product.images : (product.image_path ? [`/storage/${product.image_path}`] : [])" 
            :initialIndex="lightboxInitialIndex" 
            :title="`${product.product_name} (${product.product_code})`" 
            @close="showLightbox = false" 
        />
    </AuthenticatedLayout>
</template>

<style>
/* Responsive barcode SVG scaling so long product codes never overflow the box */
.barcode-svg-container svg {
    width: 100% !important;
    height: auto !important;
    max-height: 48px !important;
    display: block;
}
</style>
