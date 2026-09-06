<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Badge from '@/Components/Badge.vue';
import Column from 'primevue/column';

import { 
    History, 
    ClipboardList, 
    Calendar, 
    FilterX, 
    Activity, 
    Edit3, 
    PlusCircle,
    Trash2,
    Package,
    User,
    Building2,
    Layers
} from 'lucide-vue-next';

const props = defineProps({
    products: Array,
    selectedProduct: Object,
    history: Array,
    actionCounts: { type: Object, default: () => ({}) },
    stats: Object,
    filters: Object,
    isGlobalUser: Boolean
});

const filterForm = ref({
    product_id: props.filters?.product_id || null,
    action: props.filters?.action || 'all',
    start_date: props.filters?.start_date ? new Date(props.filters.start_date) : null,
    end_date: props.filters?.end_date ? new Date(props.filters.end_date) : null,
});

// Freeze array product options untuk performa render 6.000+ item tanpa reactive overhead
const productOptions = computed(() => Object.freeze(
    (props.products || []).map(p => ({ 
        label: `[${p.product_code || '-'}] ${p.product_name}`, 
        value: p.product_id 
    }))
));

const actionOptions = computed(() => [
    { label: 'Semua Aktivitas', value: 'all', count: props.actionCounts?.all || 0, icon: Activity },
    { label: 'Dibuat (Created)', value: 'created', count: props.actionCounts?.created || 0, icon: PlusCircle, badgeColor: 'bg-emerald-600 text-white' },
    { label: 'Diubah (Updated)', value: 'updated', count: props.actionCounts?.updated || 0, icon: Edit3, badgeColor: 'bg-amber-600 text-white' },
    { label: 'Dihapus (Deleted)', value: 'deleted', count: props.actionCounts?.deleted || 0, icon: Trash2, badgeColor: 'bg-rose-600 text-white' },
]);

const formatDateString = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

// OPTIMASI INERTIA: Partial reload agar data 6.000+ produk tidak dikirim ulang saat pergantian filter
const partialReloadOnly = ['history', 'actionCounts', 'stats', 'filters', 'selectedProduct'];

const applyFilter = () => {
    if (!filterForm.value.product_id) return;
    
    router.get(route('admin.reports.product-history'), {
        product_id: filterForm.value.product_id,
        action: filterForm.value.action || 'all',
        start_date: formatDateString(filterForm.value.start_date),
        end_date: formatDateString(filterForm.value.end_date),
    }, { 
        preserveState: true, 
        replace: true, 
        preserveScroll: true,
        only: partialReloadOnly
    });
};

const resetFilter = () => {
    filterForm.value.product_id = null;
    filterForm.value.action = 'all';
    filterForm.value.start_date = null;
    filterForm.value.end_date = null;
    
    if (props.selectedProduct) {
        router.get(route('admin.reports.product-history'), {}, { preserveState: true, replace: true });
    }
};

watch(
    () => [filterForm.value.product_id, filterForm.value.action, filterForm.value.start_date, filterForm.value.end_date],
    throttle(() => {
        applyFilter();
    }, 400),
    { deep: true }
);

const formatDate = (dateString) => {
    if (!dateString || dateString === '-') return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });
};
</script>

<template>
    <Head title="Audit Trail Riwayat Produk" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Audit Trail Riwayat Produk" 
            subtitle="Log rekam jejak histori perubahan master data produk (Harga, Nama, Kategori, Stok Cabang, Status) secara kronologis."
        />

        <!-- 4 SUMMARY METRIC CARDS (ERP ANALYTICS) -->
        <div v-if="selectedProduct && stats" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            
            <!-- Total Aktivitas -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Aktivitas</p>
                    <p class="text-2xl font-black font-mono text-sky-600 dark:text-sky-400">{{ stats.totalActivities }}</p>
                    <p class="text-[11px] text-gray-400 font-mono">Semua log tercatat</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0">
                    <History :size="22" />
                </div>
            </div>

            <!-- Log Pembuatan -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Pembuatan Awal</p>
                    <p class="text-2xl font-black font-mono text-emerald-600 dark:text-emerald-400">{{ stats.totalCreated }}</p>
                    <p class="text-[11px] text-emerald-500/80 font-mono">Aksi created</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50 flex items-center justify-center shrink-0">
                    <PlusCircle :size="22" />
                </div>
            </div>

            <!-- Log Perubahan -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">Total Perubahan</p>
                    <p class="text-2xl font-black font-mono text-amber-600 dark:text-amber-400">{{ stats.totalUpdated }}</p>
                    <p class="text-[11px] text-amber-500/80 font-mono">Aksi updated / harga</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-900/50 flex items-center justify-center shrink-0">
                    <Edit3 :size="22" />
                </div>
            </div>

            <!-- Aktivitas Terakhir -->
            <div class="p-4 bg-white dark:bg-gray-900 rounded-lg border border-gray-150 dark:border-gray-800 shadow-sm flex items-center justify-between">
                <div class="space-y-1">
                    <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Aktivitas Terakhir</p>
                    <p class="text-sm font-bold text-gray-900 dark:text-white truncate pt-1">{{ stats.latestActivity }}</p>
                    <p class="text-[10px] text-gray-400 font-mono">Waktu modifikasi terakhir</p>
                </div>
                <div class="w-11 h-11 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-slate-700 flex items-center justify-center shrink-0">
                    <Calendar :size="22" />
                </div>
            </div>

        </div>

        <!-- MAIN CONTAINER WITH HIERARCHICAL TOOLBAR (RULES 4 & 5 DESIGN.MD) -->
        <CardWrapper class="mb-20 overflow-hidden bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg shadow-sm">
            
            <!-- HIERARKI TOOLBAR - BARIS 1: TAB SWITCHER (FILTER AKSI AUDIT) -->
            <div class="p-4 bg-gray-50/70 dark:bg-gray-800/40">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <TabSwitcher v-model="filterForm.action" :options="actionOptions" />
                    <SecondaryButton @click="resetFilter" :icon="FilterX" label="Reset Filter" class="shrink-0 !text-xs !px-3" />
                </div>
            </div>

            <!-- DIVIDER PEMBATAS LEVEL TOOLBAR -->
            <div class="border-t border-gray-200 dark:border-gray-800"></div>

            <!-- HIERARKI TOOLBAR - BARIS 2: PRODUCT SELECT & DATE RANGE -->
            <div class="p-4 grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                <div class="md:col-span-6">
                    <SelectInput 
                        v-model="filterForm.product_id" 
                        :options="productOptions" 
                        label="Pilih Komoditas Produk *" 
                        filter 
                        placeholder="Ketik kode SKU atau nama barang..." 
                        class="w-full"
                    />
                </div>

                <div class="md:col-span-3">
                    <DateInput 
                        v-model="filterForm.start_date" 
                        label="Dari Tanggal (Opsional)" 
                        class="w-full"
                    />
                </div>

                <div class="md:col-span-3">
                    <DateInput 
                        v-model="filterForm.end_date" 
                        label="Sampai Tanggal (Opsional)" 
                        class="w-full"
                    />
                </div>
            </div>

            <!-- CONTENT AREA: EMPTY STATE OR DATA TABLE -->
            <div v-if="!selectedProduct" class="py-20 text-center text-gray-400 bg-white dark:bg-gray-900">
                <div class="w-16 h-16 rounded-full bg-sky-50 dark:bg-sky-950/30 text-sky-500 mx-auto flex items-center justify-center mb-3">
                    <Package :size="32" />
                </div>
                <h4 class="text-sm font-bold text-gray-800 dark:text-gray-200 mb-1">Belum Ada Produk Dipilih</h4>
                <p class="text-xs text-gray-500 max-w-sm mx-auto">Silakan pilih produk pada kolom di atas untuk menelusuri seluruh riwayat perubahan (Audit Trail) yang pernah terjadi.</p>
            </div>

            <div v-else>
                <!-- SELECTED PRODUCT BANNER -->
                <div class="p-5 border-t border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-black text-gray-900 dark:text-white uppercase tracking-wide">{{ selectedProduct.product_name }}</h3>
                        <p class="text-xs text-gray-500 font-mono mt-0.5">
                            KODE: <strong class="text-sky-600 dark:text-sky-400">{{ selectedProduct.product_code || '-' }}</strong> | 
                            SATUAN: {{ selectedProduct.unit?.name || 'Pcs' }} | 
                            KATEGORI: {{ selectedProduct.category?.category_name || '-' }}
                        </p>
                    </div>
                    <div class="text-xs text-gray-500 font-medium">
                        Menampilkan: <span class="font-bold text-gray-900 dark:text-white font-mono">{{ history.length }}</span> Log Aktivitas
                    </div>
                </div>

                <!-- RESPONSIVE DATA TABLE DENGAN PAGINATION -->
                <ResponsiveTable :items="history">
                    <template #desktop>
                        <DataTable 
                            :value="history" 
                            dataKey="id" 
                            :paginator="history && history.length > 15" 
                            :rows="15" 
                            hoverableRows
                        >
                            <!-- Timestamp -->
                            <Column header="Waktu Aktivitas" style="width: 15%">
                                <template #body="{ data }">
                                    <span class="font-mono text-xs text-gray-600 dark:text-gray-400 block">{{ formatDate(data.date) }}</span>
                                    <span class="text-[10px] text-gray-400 font-mono">IP: {{ data.ip_address }}</span>
                                </template>
                            </Column>

                            <!-- User & Cabang -->
                            <Column header="Pelaku (User & Cabang)" style="width: 18%">
                                <template #body="{ data }">
                                    <div class="space-y-0.5">
                                        <span class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1">
                                            <User :size="12" class="text-gray-400 shrink-0" /> {{ data.user_name }}
                                        </span>
                                        <span class="inline-flex items-center gap-1 text-[11px] text-gray-500 dark:text-gray-400 font-medium">
                                            <Building2 :size="11" class="text-gray-400 shrink-0" /> {{ data.user_branch }}
                                        </span>
                                    </div>
                                </template>
                            </Column>

                            <!-- Aksi -->
                            <Column header="Aksi" style="width: 11%" align="center">
                                <template #body="{ data }">
                                    <Badge v-if="data.action === 'created'" variant="success">Created</Badge>
                                    <Badge v-else-if="data.action === 'updated'" variant="warning">Updated</Badge>
                                    <Badge v-else-if="data.action === 'deleted'" variant="danger">Deleted</Badge>
                                    <Badge v-else variant="secondary">{{ data.action }}</Badge>
                                </template>
                            </Column>

                            <!-- Deskripsi Kejadian -->
                            <Column header="Keterangan Modifikasi" style="width: 20%">
                                <template #body="{ data }">
                                    <div class="text-xs text-gray-800 dark:text-gray-200 font-medium">
                                        {{ data.description }}
                                    </div>
                                    <span v-if="data.is_stock_log" class="inline-block mt-0.5 text-[10px] font-mono text-sky-600 dark:text-sky-400 bg-sky-50 dark:bg-sky-950/40 px-1.5 py-0.2 rounded border border-sky-100 dark:border-sky-900/50">
                                        Stok/Harga Cabang
                                    </span>
                                </template>
                            </Column>

                            <!-- Detail Perubahan (Properties Diff) -->
                            <Column header="Detail Perubahan (Properti)">
                                <template #body="{ data }">
                                    <div v-if="data.properties && data.properties.length > 0" class="flex flex-wrap gap-1.5 py-1">
                                        <span 
                                            v-for="(prop, pIdx) in data.properties" 
                                            :key="pIdx" 
                                            class="inline-flex items-center gap-1 bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-[11px] px-2 py-0.5 rounded border border-gray-200 dark:border-gray-700"
                                        >
                                            <span class="font-bold text-gray-500">{{ prop.label }}:</span>
                                            <span class="font-semibold text-sky-700 dark:text-sky-300 truncate max-w-[200px]" :title="prop.value">
                                                {{ prop.value }}
                                            </span>
                                        </span>
                                    </div>
                                    <span v-else class="text-gray-400 text-xs italic">-</span>
                                </template>
                            </Column>
                        </DataTable>
                    </template>

                    <!-- MOBILE CARD LAYOUT -->
                    <template #mobile="{ item: row }">
                        <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-white dark:bg-gray-900 flex flex-col gap-2">
                            <div class="flex justify-between items-center">
                                <span class="text-[10px] font-mono text-gray-400">{{ formatDate(row.date) }}</span>
                                <Badge v-if="row.action === 'created'" variant="success">Created</Badge>
                                <Badge v-else-if="row.action === 'updated'" variant="warning">Updated</Badge>
                                <Badge v-else-if="row.action === 'deleted'" variant="danger">Deleted</Badge>
                                <Badge v-else variant="secondary">{{ row.action }}</Badge>
                            </div>

                            <div class="flex justify-between items-start pt-1">
                                <div>
                                    <span class="font-bold text-gray-900 dark:text-white text-xs flex items-center gap-1">
                                        <User :size="12" class="text-gray-400" /> {{ row.user_name }}
                                    </span>
                                    <span class="text-[10px] text-gray-500 flex items-center gap-1 mt-0.5">
                                        <Building2 :size="10" /> {{ row.user_branch }}
                                    </span>
                                </div>
                                <p class="text-xs text-gray-700 dark:text-gray-300 text-right font-medium max-w-[180px]">{{ row.description }}</p>
                            </div>

                            <div v-if="row.properties && row.properties.length > 0" class="pt-2 mt-1 border-t border-gray-100 dark:border-gray-800">
                                <div class="text-[10px] font-bold text-gray-400 uppercase mb-1">Perubahan:</div>
                                <div class="flex flex-wrap gap-1">
                                    <span 
                                        v-for="(prop, pIdx) in row.properties" 
                                        :key="pIdx" 
                                        class="bg-gray-50 dark:bg-gray-800 text-gray-700 dark:text-gray-300 text-[10px] px-1.5 py-0.5 rounded border border-gray-200 dark:border-gray-700"
                                    >
                                        <span class="font-bold text-gray-500">{{ prop.label }}:</span> {{ prop.value }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>

                    <template #empty>
                        <div class="py-12 text-center text-gray-400 italic">Belum ada riwayat perubahan tercatat untuk produk ini pada rentang waktu terpilih.</div>
                    </template>
                </ResponsiveTable>
            </div>
        </CardWrapper>

    </AuthenticatedLayout>
</template>
