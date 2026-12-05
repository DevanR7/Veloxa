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
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import ImageLightboxModal from '@/Components/UI/ImageLightboxModal.vue';
import Badge from '@/Components/Badge.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import Collapsible from '@/Components/UI/Collapsible.vue';

import { 
    Package, 
    Search, 
    Plus, 
    Archive, 
    Edit, 
    RotateCcw, 
    Trash2, 
    Eye, 
    Tag, 
    MapPin, 
    EyeOff, 
    FilterX, 
    SlidersHorizontal,
    Ban,
    CheckCircle2,
    Star,
    Globe
} from 'lucide-vue-next';

const props = defineProps({ 
    products: Object, 
    categories: { type: Array, default: () => [] },
    brands: { type: Array, default: () => [] },
    units: { type: Array, default: () => [] },
    suppliers: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) } 
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || 'active');
const categoryId = ref(props.filters.category_id ? Number(props.filters.category_id) : null);
const brandId = ref(props.filters.brand_id ? Number(props.filters.brand_id) : null);
const unitId = ref(props.filters.unit_id ? Number(props.filters.unit_id) : null);
const supplierId = ref(props.filters.supplier_id ? Number(props.filters.supplier_id) : null);
const stockStatus = ref(props.filters.stock_status || null);
const sort = ref(props.filters.sort || 'name_asc');

const showAdvancedFilters = ref(false);

const tabOptions = [
    { label: 'Produk Aktif', value: 'active', icon: Package },
    { label: 'Non-Aktif', value: 'inactive', icon: EyeOff },
    { label: 'Arsip / Sampah', value: 'trash', icon: Archive }
];

const stockStatusOptions = [
    { label: 'Semua Ketersediaan', value: null },
    { label: 'Ada Stok (> 0)', value: 'in_stock' },
    { label: 'Stok Menipis (<= Reorder Point)', value: 'low_stock' },
    { label: 'Stok Habis (0)', value: 'out_of_stock' }
];

const sortOptions = [
    { label: 'Nama Produk (A - Z)', value: 'name_asc' },
    { label: 'Nama Produk (Z - A)', value: 'name_desc' },
    { label: 'Kode Produk (A - Z)', value: 'code_asc' },
    { label: 'Kode Produk (Z - A)', value: 'code_desc' },
    { label: 'Harga Terendah', value: 'price_asc' },
    { label: 'Harga Tertinggi', value: 'price_desc' },
    { label: 'Stok Terendah', value: 'stock_asc' },
    { label: 'Stok Tertinggi', value: 'stock_desc' },
    { label: 'Terbaru Ditambahkan', value: 'terbaru' },
    { label: 'Terlama Ditambahkan', value: 'terlama' },
];

const hasActiveFilters = computed(() => {
    return !!(categoryId.value || brandId.value || unitId.value || supplierId.value || stockStatus.value || search.value);
});

const applyFilters = () => {
    router.get(route('admin.products.index'), {
        search: search.value || undefined,
        status: status.value,
        category_id: categoryId.value || undefined,
        brand_id: brandId.value || undefined,
        unit_id: unitId.value || undefined,
        supplier_id: supplierId.value || undefined,
        stock_status: stockStatus.value || undefined,
        sort: sort.value,
    }, { preserveState: true, replace: true });
};

const resetFilters = () => {
    search.value = '';
    categoryId.value = null;
    brandId.value = null;
    unitId.value = null;
    supplierId.value = null;
    stockStatus.value = null;
    sort.value = 'name_asc';
    applyFilters();
};

watch(search, throttle(() => {
    applyFilters();
}, 300));

watch([status, categoryId, brandId, unitId, supplierId, stockStatus, sort], () => {
    applyFilters();
});


const onPageChange = (event) => {
    router.get(route('admin.products.index'), { 
        page: event.page + 1, 
        per_page: event.rows, 
        search: search.value || undefined, 
        status: status.value,
        category_id: categoryId.value || undefined,
        brand_id: brandId.value || undefined,
        unit_id: unitId.value || undefined,
        supplier_id: supplierId.value || undefined,
        stock_status: stockStatus.value || undefined,
        sort: sort.value,
    }, { preserveState: true, preserveScroll: true });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);

const showArchiveModal = ref(false);
const showForceDeleteModal = ref(false);
const selectedProduct = ref(null);

const previewImages = ref([]);
const previewTitle = ref('');
const showLightboxModal = ref(false);

const openProductImagePreview = (product) => {
    if (!product.image_path && (!product.images || product.images.length === 0)) return;
    previewTitle.value = `${product.product_name} (${product.product_code})`;
    previewImages.value = product.images && product.images.length > 0 
        ? product.images 
        : ['/storage/' + product.image_path];
    showLightboxModal.value = true;
};

const confirmArchive = (product) => {
    selectedProduct.value = product;
    showArchiveModal.value = true;
};

const isArchiving = ref(false);
const executeArchive = () => {
    if (selectedProduct.value) {
        isArchiving.value = true;
        router.delete(route('admin.products.destroy', selectedProduct.value.product_id), {
            onFinish: () => { 
                isArchiving.value = false;
                showArchiveModal.value = false;
                selectedProduct.value = null; 
            }
        });
    }
};

const confirmForceDelete = (product) => {
    selectedProduct.value = product;
    showForceDeleteModal.value = true;
};

const isForceDeleting = ref(false);
const executeForceDelete = () => {
    if (selectedProduct.value) {
        isForceDeleting.value = true;
        router.delete(route('admin.products.forceDelete', selectedProduct.value.product_id), {
            onFinish: () => { 
                isForceDeleting.value = false;
                showForceDeleteModal.value = false;
                selectedProduct.value = null; 
            }
        });
    }
};

const restoreData = (id) => router.patch(route('admin.products.restore', id));

const showToggleStatusModal = ref(false);
const isTogglingStatus = ref(false);

const confirmToggleStatus = (product) => {
    selectedProduct.value = product;
    showToggleStatusModal.value = true;
};

const executeToggleStatus = () => {
    if (selectedProduct.value) {
        isTogglingStatus.value = true;
        router.patch(route('admin.products.toggle-status', selectedProduct.value.product_id), {}, {
            preserveScroll: true,
            onFinish: () => {
                isTogglingStatus.value = false;
                showToggleStatusModal.value = false;
                selectedProduct.value = null;
            }
        });
    }
};
</script>

<template>
    <Head title="Katalog Produk" />

    <AuthenticatedLayout>
        <PageHeader title="Katalog Produk" subtitle="Manajemen master data barang, harga, dan ketersediaan stok.">
            <Link :href="route('admin.products.create')" v-if="status !== 'trash'">
                <PrimaryButton :icon="Plus" label="Tambah Produk" />
            </Link>
        </PageHeader>

        <!-- Jendolan Folder Tab: Indikator Data (Melandai di Kiri, Rata Kanan) -->
        <FolderTabCounter 
            v-if="products"
            :current="products.data?.length || 0" 
            :total="products.total || 0" 
            label="Produk" 
        />

        <!-- Container Utama Modern Classic ERP -->
        <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border border-gray-200/90 dark:border-gray-800 shadow-xs relative">
            <div class="bg-gray-50/50 dark:bg-gray-800/30 rounded-tl-md">
                <!-- Baris Atas: TabSwitcher (Filter Status) & Tombol Filter Lanjutan -->
                <div class="p-4 flex justify-between items-center flex-wrap gap-3">
                    <TabSwitcher v-model="status" :options="tabOptions" />
                    
                    <div class="flex items-center gap-2">
                        <SecondaryButton 
                            :icon="SlidersHorizontal" 
                            :label="showAdvancedFilters ? 'Sembunyikan Filter' : 'Filter Lanjutan'" 
                            @click="showAdvancedFilters = !showAdvancedFilters" 
                            :class="{ '!border-blue-500 !text-blue-600 dark:!text-blue-400': hasActiveFilters || showAdvancedFilters }"
                        />
                    </div>
                </div>
                
                <!-- Pembatas Tipis -->
                <div class="border-t border-gray-200 dark:border-gray-800"></div>
                
                <!-- Baris Pencarian & Sortir Utama -->
                <div class="p-4 flex flex-col md:flex-row justify-between items-center gap-4">
                    <div class="w-full md:w-80">
                        <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nama atau SKU..." />
                    </div>

                    <div class="flex items-center gap-3 w-full md:w-auto">
                        <div class="w-full md:w-60">
                            <SelectInput 
                                v-model="sort" 
                                :options="sortOptions" 
                                optionLabel="label" 
                                optionValue="value" 
                                placeholder="Urutkan..."
                                :showClear="false"
                                :filter="false"
                            />
                        </div>

                        <SecondaryButton 
                            v-if="hasActiveFilters"
                            :icon="FilterX" 
                            label="Reset" 
                            @click="resetFilters" 
                            severity="danger"
                            title="Reset Filter"
                        />
                    </div>
                </div>

                <!-- Panel Filter Lanjutan (Collapsible Panel) -->
                <Collapsible :open="showAdvancedFilters">
                    <div class="p-4 bg-blue-50/40 dark:bg-gray-800/60 border-t border-gray-200 dark:border-gray-800 grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3">
                        <div>
                            <SelectInput 
                                v-model="categoryId" 
                                :options="categories" 
                                optionLabel="label" 
                                optionValue="value" 
                                placeholder="Semua Kategori"
                                label="Kategori"
                            />
                        </div>

                        <div>
                            <SelectInput 
                                v-model="brandId" 
                                :options="brands" 
                                optionLabel="label" 
                                optionValue="value" 
                                placeholder="Semua Merek"
                                label="Merek / Brand"
                            />
                        </div>

                        <div>
                            <SelectInput 
                                v-model="unitId" 
                                :options="units" 
                                optionLabel="label" 
                                optionValue="value" 
                                placeholder="Semua Satuan"
                                label="Satuan (Unit)"
                            />
                        </div>

                        <div>
                            <SelectInput 
                                v-model="supplierId" 
                                :options="suppliers" 
                                optionLabel="label" 
                                optionValue="value" 
                                placeholder="Semua Pemasok"
                                label="Pemasok Utama"
                            />
                        </div>

                        <div>
                            <SelectInput 
                                v-model="stockStatus" 
                                :options="stockStatusOptions" 
                                optionLabel="label" 
                                optionValue="value" 
                                placeholder="Status Stok"
                                label="Filter Stok"
                            />
                        </div>
                    </div>
                </Collapsible>
            </div>

            <ResponsiveTable :items="products.data">
                <template #desktop>
                    <DataTable :value="products.data" dataKey="product_id" :paginator="false" hoverableRows>
                        
                        <Column field="product_name" header="Produk" style="width: 35%" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-3">
                                    <div 
                                        @click="openProductImagePreview(data)"
                                        class="w-12 h-12 rounded-md bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex shrink-0 items-center justify-center overflow-hidden transition-all group"
                                        :class="data.image_path || (data.images && data.images.length > 0) ? 'cursor-pointer hover:border-sky-500 hover:ring-2 hover:ring-sky-500/30' : ''"
                                        :title="data.image_path ? 'Klik untuk memperbesar gambar' : ''"
                                    >
                                        <img v-if="data.image_path" :src="'/storage/' + data.image_path" class="w-full h-full object-cover transition-transform group-hover:scale-110" />
                                        <Package v-else :size="24" class="text-gray-400" />
                                    </div>
                                    <div class="flex flex-col">
                                        <div class="flex items-center gap-2">
                                            <span class="font-bold text-gray-900 dark:text-white line-clamp-1">{{ data.product_name }}</span>
                                            <span v-if="data.rating_count > 0 || (data.rating_avg && Number(data.rating_avg) > 0)" class="text-[10px] font-bold px-1.5 py-0.2 rounded bg-amber-50 text-amber-700 dark:bg-amber-950/40 dark:text-amber-300 border border-amber-200 dark:border-amber-800 flex items-center gap-1 shrink-0">
                                                <Star :size="10" class="fill-amber-400 text-amber-400" />
                                                <span>{{ Number(data.rating_avg).toFixed(1) }}</span>
                                            </span>
                                        </div>
                                        <span class="text-xs font-mono text-gray-500">{{ data.product_code }}</span>
                                    </div>
                                </div>
                            </template>
                        </Column>

                        <Column field="category.name" header="Kategori & Brand" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1 text-[11px]">
                                    <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded border border-blue-200 w-fit flex items-center gap-1 dark:bg-blue-900/30"><Tag :size="10"/> {{ data.category?.name || 'Tanpa Kategori' }}</span>
                                    <span class="bg-indigo-50 text-indigo-600 px-2 py-0.5 rounded border border-indigo-200 w-fit flex items-center gap-1 dark:bg-indigo-900/30"><MapPin :size="10"/> {{ data.brand?.name || 'No Brand' }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="selling_price" header="Harga Jual & Stok" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col">
                                    <span class="font-black text-green-600 dark:text-green-400">{{ formatCurrency(data.selling_price) }}</span>
                                    <span 
                                        class="text-xs font-semibold mt-1"
                                        :class="data.stock_quantity <= 0 ? 'text-red-500 font-bold' : (data.stock_quantity <= data.reorder_point ? 'text-amber-600 dark:text-amber-400 font-bold' : 'text-gray-600 dark:text-gray-400')"
                                    >
                                        Stok: {{ data.stock_quantity }} {{ data.unit?.name }}
                                        <span v-if="data.stock_quantity <= 0" class="text-[10px] bg-red-100 text-red-700 px-1.5 py-0.2 rounded ml-1">Habis</span>
                                        <span v-else-if="data.stock_quantity <= data.reorder_point" class="text-[10px] bg-amber-100 text-amber-700 px-1.5 py-0.2 rounded ml-1">Menipis</span>
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column field="is_active" header="Status ERP & Web" align="center" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col items-center gap-1">
                                    <Badge v-if="data.is_active" variant="success">ERP Aktif</Badge>
                                    <Badge v-else variant="danger">ERP Nonaktif</Badge>
                                    
                                    <span v-if="data.is_published_web" class="text-[10px] font-bold text-sky-700 dark:text-sky-300 bg-sky-50 dark:bg-sky-950/40 px-1.5 py-0.2 rounded border border-sky-200 dark:border-sky-800 flex items-center gap-1">
                                        <Globe :size="10" /> Marketplace
                                    </span>
                                    <span v-else class="text-[10px] font-bold text-gray-500 bg-gray-100 dark:bg-gray-800 px-1.5 py-0.2 rounded border border-gray-200 dark:border-gray-700">
                                        Internal Only
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aksi" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <template v-if="status !== 'trash'">
                                        <TableActionButton :icon="Eye" :href="route('admin.products.show', data.product_id)" title="Detail" severity="success" />
                                        <TableActionButton :icon="Edit" :href="route('admin.products.edit', data.product_id)" title="Edit" severity="info" />
                                        <TableActionButton v-if="data.is_active" :icon="Ban" @click="confirmToggleStatus(data)" title="Nonaktifkan Produk" severity="danger" />
                                        <TableActionButton v-else :icon="CheckCircle2" @click="confirmToggleStatus(data)" title="Aktifkan Produk" severity="success" />
                                        <TableActionButton :icon="Archive" @click="confirmArchive(data)" title="Arsipkan" severity="warn" />
                                    </template>
                                    <template v-else>
                                        <TableActionButton :icon="RotateCcw" @click="restoreData(data.product_id)" title="Pulihkan" severity="success" />
                                        <TableActionButton :icon="Trash2" @click="confirmForceDelete(data)" title="Hapus Permanen" severity="danger" />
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
                                <div 
                                    @click="openProductImagePreview(data)"
                                    class="w-12 h-12 rounded-md bg-gray-100 dark:bg-gray-800 border border-gray-200 dark:border-gray-700 flex shrink-0 items-center justify-center overflow-hidden transition-all"
                                    :class="data.image_path || (data.images && data.images.length > 0) ? 'cursor-pointer active:scale-95' : ''"
                                >
                                    <img v-if="data.image_path" :src="'/storage/' + data.image_path" class="w-full h-full object-cover" />
                                    <Package v-else :size="24" class="text-gray-400" />
                                </div>
                                <div class="flex flex-col">
                                    <span class="font-bold text-gray-900 dark:text-white">{{ data.product_name }}</span>
                                    <span class="text-xs font-mono text-gray-500">{{ data.product_code }}</span>
                                </div>
                            </div>
                            <Badge v-if="data.is_active" variant="success">Aktif</Badge>
                            <Badge v-else variant="danger">Nonaktif</Badge>
                        </div>
                        <div class="flex flex-wrap gap-2 text-[10px] bg-gray-50 dark:bg-gray-800/50 p-2 rounded-md border border-gray-100 dark:border-gray-800 justify-between items-center">
                            <div class="flex flex-col gap-1">
                                <span class="bg-blue-50 text-blue-600 px-2 py-0.5 rounded border border-blue-200 w-fit flex items-center gap-1 dark:bg-blue-900/30"><Tag :size="10"/> {{ data.category?.name || 'Tanpa Kategori' }}</span>
                                <span class="bg-indigo-50 text-indigo-600 px-2 py-0.5 rounded border border-indigo-200 w-fit flex items-center gap-1 dark:bg-indigo-900/30"><MapPin :size="10"/> {{ data.brand?.name || 'No Brand' }}</span>
                            </div>
                            <div class="text-right">
                                <div class="font-black text-green-600 dark:text-green-400 text-sm">{{ formatCurrency(data.selling_price) }}</div>
                                <div class="text-gray-500 font-semibold">Stok: {{ data.stock_quantity }} {{ data.unit?.name }}</div>
                            </div>
                        </div>
                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800">
                            <template v-if="status !== 'trash'">
                                <SecondaryButton :icon="Eye" label="Detail" :href="route('admin.products.show', data.product_id)" class="!text-xs" severity="success" />
                                <SecondaryButton :icon="Edit" label="Edit" :href="route('admin.products.edit', data.product_id)" class="!text-xs" />
                                <SecondaryButton v-if="data.is_active" :icon="Ban" label="Nonaktifkan" @click="confirmToggleStatus(data)" severity="danger" class="!text-xs" />
                                <SecondaryButton v-else :icon="CheckCircle2" label="Aktifkan" @click="confirmToggleStatus(data)" severity="success" class="!text-xs" />
                                <SecondaryButton :icon="Archive" label="Arsipkan" @click="confirmArchive(data)" severity="warn" class="!text-xs" />
                            </template>
                            <template v-else>
                                <SecondaryButton :icon="RotateCcw" label="Pulihkan" @click="restoreData(data.product_id)" class="!text-xs" severity="success" />
                                <SecondaryButton :icon="Trash2" label="Hapus" @click="confirmForceDelete(data)" severity="danger" class="!text-xs" />
                            </template>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="products.total" :rows="products.per_page" :first="(products.current_page - 1) * products.per_page" @page="onPageChange" />
        </div>

        <!-- Status Toggle Confirmation BottomSheet -->
        <BottomSheet 
            :show="showToggleStatusModal" 
            :header="selectedProduct?.is_active ? 'Konfirmasi Nonaktifkan Produk' : 'Konfirmasi Aktifkan Produk'" 
            maxWidth="32rem" 
            @close="showToggleStatusModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3" :class="selectedProduct?.is_active ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400'">
                    <div 
                        class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"
                        :class="selectedProduct?.is_active ? 'bg-amber-100 dark:bg-amber-900/30' : 'bg-emerald-100 dark:bg-emerald-900/30'"
                    >
                        <Ban v-if="selectedProduct?.is_active" :size="20" />
                        <CheckCircle2 v-else :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">
                            {{ selectedProduct?.is_active ? 'Nonaktifkan Produk Ini?' : 'Aktifkan Kembali Produk Ini?' }}
                        </h4>
                        <p class="text-xs text-gray-500">
                            {{ selectedProduct?.is_active ? 'Produk akan disembunyikan dari transaksi baru.' : 'Produk akan kembali aktif di katalog dan kasir.' }}
                        </p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    <template v-if="selectedProduct?.is_active">
                        Produk <strong>"{{ selectedProduct?.product_name }}"</strong> ({{ selectedProduct?.product_code }}) tidak akan muncul pada pilihan transaksi baru (PO, SO, Invoice, BOM) atau katalog Kasir/POS.
                    </template>
                    <template v-else>
                        Produk <strong>"{{ selectedProduct?.product_name }}"</strong> ({{ selectedProduct?.product_code }}) akan dapat dipilih kembali pada seluruh transaksi dan pencarian katalog Kasir/POS.
                    </template>
                </p>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" @click="showToggleStatusModal = false" :disabled="isTogglingStatus" />
                    <PrimaryButton 
                        :label="selectedProduct?.is_active ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'" 
                        @click="executeToggleStatus" 
                        :severity="selectedProduct?.is_active ? 'danger' : 'success'" 
                        :loading="isTogglingStatus" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- Archive Confirmation BottomSheet -->
        <BottomSheet 
            :show="showArchiveModal" 
            header="Konfirmasi Arsip Produk" 
            maxWidth="32rem" 
            @close="showArchiveModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-amber-600 dark:text-amber-400">
                    <div class="w-10 h-10 rounded-full bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center shrink-0">
                        <Archive :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Arsipkan Produk Ini?</h4>
                        <p class="text-xs text-gray-500">Data dapat dipulihkan kapan saja dari tab Arsip.</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Produk <strong>"{{ selectedProduct?.product_name }}"</strong> ({{ selectedProduct?.product_code }}) akan dipindahkan ke folder arsip dan disembunyikan dari katalog aktif utama serta transaksi POS.
                </p>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" @click="showArchiveModal = false" :disabled="isArchiving" />
                    <PrimaryButton label="Arsipkan Produk" @click="executeArchive" severity="warn" :loading="isArchiving" />
                </div>
            </div>
        </BottomSheet>

        <!-- Force Delete Confirmation BottomSheet -->
        <BottomSheet 
            :show="showForceDeleteModal" 
            header="Konfirmasi Hapus Permanen" 
            maxWidth="32rem" 
            @close="showForceDeleteModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3 text-red-600 dark:text-red-400">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Permanen Produk?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini bersifat permanen dan tidak dapat dibatalkan.</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Apakah Anda yakin ingin menghapus secara permanen master produk <strong>"{{ selectedProduct?.product_name }}"</strong> ({{ selectedProduct?.product_code }}) beserta seluruh riwayat galeri gambarnya?
                </p>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" :disabled="isForceDeleting" />
                    <PrimaryButton label="Ya, Hapus Permanen" @click="executeForceDelete" severity="danger" :loading="isForceDeleting" />
                </div>
            </div>
        </BottomSheet>

        <!-- Image Lightbox Preview Modal -->
        <ImageLightboxModal 
            :show="showLightboxModal" 
            :images="previewImages" 
            :title="previewTitle" 
            @close="showLightboxModal = false" 
        />
    </AuthenticatedLayout>
</template>
