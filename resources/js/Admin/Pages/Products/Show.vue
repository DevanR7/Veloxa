<script setup>
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import ActivityTimeline from '@/Components/UI/ActivityTimeline.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import TabProductSuppliers from './Partials/TabProductSuppliers.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';

import { 
    Package, Edit, Archive, DownloadCloud, Activity as ActivityIcon, 
    TrendingUp, TrendingDown, DollarSign, Store, ClipboardCheck, History,
    PlusCircle, Edit3, Trash2, RefreshCw, Info, Ban, CheckCircle, Truck
} from 'lucide-vue-next';

const props = defineProps({
    product: Object,
    totalSold: Number,
    totalRevenue: Number,
    marginPerUnit: Number,
    marginPercentage: Number,
    markupPercentage: Number,
    potentialProfit: Number,
    barcodeSVG: String,
    barcodePNG: String,
    activities: Array,
    allSuppliers: Array,
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit' });

const showArchiveModal = ref(false);
const showForceDeleteModal = ref(false);

const toggleStatus = () => router.patch(route('admin.products.toggle-status', props.product.product_id));

const confirmArchive = () => {
    showArchiveModal.value = true;
};

const isArchiving = ref(false);
const executeArchive = () => {
    isArchiving.value = true;
    router.delete(route('admin.products.destroy', props.product.product_id), {
        onFinish: () => {
            isArchiving.value = false;
            showArchiveModal.value = false;
        }
    });
};

const confirmForceDelete = () => {
    showForceDeleteModal.value = true;
};

const isForceDeleting = ref(false);
const executeForceDelete = () => {
    isForceDeleting.value = true;
    router.delete(route('admin.products.forceDelete', props.product.product_id), {
        onFinish: () => {
            isForceDeleting.value = false;
            showForceDeleteModal.value = false;
        }
    });
};

// Transformasi data aktivitas dari backend agar cocok dengan prop ActivityTimeline kita
const formattedActivities = computed(() => {
    if (!props.activities || props.activities.length === 0) return [];
    
    return props.activities.map(log => {
        let icon = Info;
        let color = 'bg-gray-500';
        
        switch(log.action) {
            case 'created': icon = PlusCircle; color = 'bg-green-500'; break;
            case 'updated': icon = Edit3; color = 'bg-blue-500'; break;
            case 'deleted': icon = Trash2; color = 'bg-red-500'; break;
            case 'restored': icon = RefreshCw; color = 'bg-teal-500'; break;
        }

        return {
            title: log.description,
            description: `Oleh: ${log.user?.full_name || 'Sistem / Auto'}`,
            date: formatDate(log.created_at),
            icon: icon,
            color: color
        };
    });
});

const menuItems = computed(() => {
    const items = [];
    if (!props.product.deleted_at) {
        items.push({
            label: 'Edit Produk',
            icon: Edit,
            command: () => router.get(route('admin.products.edit', props.product.product_id))
        });
        items.push({
            label: props.product.is_active ? 'Nonaktifkan Produk' : 'Aktifkan Produk',
            icon: props.product.is_active ? Ban : CheckCircle,
            command: () => toggleStatus()
        });
        items.push({
            label: 'Arsipkan Produk',
            icon: Archive,
            class: 'text-red-600 dark:text-red-400',
            command: () => confirmArchive()
        });
    } else {
        items.push({
            label: 'Pulihkan Produk',
            icon: RotateCcw,
            class: 'text-green-600 dark:text-green-400',
            command: () => router.patch(route('admin.products.restore', props.product.product_id))
        });
        items.push({
            label: 'Hapus Permanen',
            icon: Trash2,
            class: 'text-red-600 dark:text-red-400',
            command: () => confirmForceDelete()
        });
    }
    return items;
});
</script>

<template>
    <Head :title="`Detail Produk: ${product.product_code}`" />

    <AuthenticatedLayout>
        <PageHeader title="Detail Produk" subtitle="Informasi Master Produk">
            <BackButton :href="route('admin.products.index')" />
            <ActionMenu :items="menuItems" label="Opsi Produk" />
        </PageHeader>

        <div class="space-y-6">
            <CardWrapper class="p-6">
                <div class="flex flex-col lg:flex-row gap-8">
                    
                    <div class="shrink-0 mx-auto lg:mx-0 w-full sm:w-64">
                        <div class="w-full aspect-square rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 flex items-center justify-center overflow-hidden shadow-inner relative group">
                            <img v-if="product.image_path" :src="'/storage/' + product.image_path" class="w-full h-full object-contain p-2 transition-transform duration-500 group-hover:scale-110" />
                            <div v-else class="text-center text-gray-400 dark:text-gray-600 flex flex-col items-center">
                                <Package :size="48" class="mb-2 opacity-50" />
                                <span class="text-xs font-medium uppercase tracking-widest">Tanpa Foto</span>
                            </div>
                        </div>
                        <div class="mt-4 text-center">
                            <span v-if="product.is_active" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-green-100 text-green-700 border border-green-200 dark:bg-green-900/30 dark:text-green-400 dark:border-green-800">Aktif Dijual</span>
                            <span v-else class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-red-100 text-red-700 border border-red-200 dark:bg-red-900/30 dark:text-red-400 dark:border-red-800">Nonaktif</span>
                        </div>
                    </div>

                    <div class="flex-1 flex flex-col justify-between space-y-6">
                        
                        <div class="flex flex-col sm:flex-row justify-between gap-6 border-b border-gray-100 dark:border-gray-800 pb-6">
                            <div class="space-y-3">
                                <div class="flex flex-wrap gap-2 text-xs">
                                    <span class="bg-gray-100 dark:bg-gray-800 text-gray-700 dark:text-gray-300 px-3 py-1.5 rounded-lg border border-gray-200 dark:border-gray-700 font-semibold">
                                        Kategori: {{ product.category?.name || 'Tanpa Kategori' }}
                                    </span>
                                    <span class="bg-indigo-50 dark:bg-indigo-900/30 text-indigo-700 dark:text-indigo-300 px-3 py-1.5 rounded-lg border border-indigo-200 dark:border-indigo-800 font-semibold">
                                        Merek: {{ product.brand?.name || 'Tanpa Merek' }}
                                    </span>
                                    <Link :href="route('admin.suppliers.show', product.supplier_id)" class="bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300 px-3 py-1.5 rounded-lg border border-blue-200 dark:border-blue-800 font-semibold hover:bg-blue-100 transition-colors">
                                        Supplier: {{ product.supplier?.supplier_name || 'Tidak Diketahui' }}
                                    </Link>
                                </div>
                                <div class="pt-2">
                                    <h2 class="text-2xl font-black text-gray-900 dark:text-white leading-tight">{{ product.product_name }}</h2>
                                    <p class="text-xs text-gray-500 mt-1">Kode Master Produk: <span class="font-mono font-bold">{{ product.product_code }}</span></p>
                                </div>
                            </div>

                            <div class="bg-white dark:bg-gray-800 p-4 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm flex flex-col items-center shrink-0 w-full sm:w-auto">
                                <div class="bg-white px-2 py-1 rounded w-full flex justify-center" v-html="barcodeSVG"></div>
                                <span class="text-xs font-mono tracking-[0.2em] font-bold mt-2 text-gray-900 dark:text-gray-200">{{ product.product_code }}</span>
                                <div class="flex gap-2 mt-3 w-full">
                                    <a :href="route('admin.products.print-barcode', product.product_id)" target="_blank" class="flex-1 bg-gray-100 hover:bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300 text-[10px] font-bold py-1.5 rounded text-center transition-colors">PDF</a>
                                    <a :href="'data:image/png;base64,' + barcodePNG" download="barcode.png" class="flex-1 bg-blue-50 hover:bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-400 text-[10px] font-bold py-1.5 rounded text-center flex items-center justify-center gap-1 transition-colors"><DownloadCloud :size="12"/> PNG</a>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="flex items-center gap-1.5 mb-3 text-gray-500 dark:text-gray-400">
                                <Store :size="16" />
                                <span class="text-[11px] font-bold uppercase tracking-widest">Data Gudang / Cabang Saat Ini</span>
                            </div>
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                                <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-100 dark:border-gray-700">
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Harga Beli</p>
                                    <p class="text-lg font-bold text-gray-700 dark:text-gray-300">{{ formatCurrency(product.purchase_price) }}</p>
                                </div>
                                <div class="p-4 bg-green-50 dark:bg-green-900/10 rounded-lg border border-green-100 dark:border-green-900/30">
                                    <p class="text-[10px] font-bold text-green-600 dark:text-green-500 uppercase tracking-widest mb-1">Harga Jual</p>
                                    <p class="text-lg font-black text-green-700 dark:text-green-400">{{ formatCurrency(product.selling_price) }}</p>
                                </div>
                                <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-100 dark:border-gray-700">
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">HPP Aktual</p>
                                    <p class="text-lg font-bold text-blue-600 dark:text-blue-400">{{ formatCurrency(product.average_cost) }}</p>
                                </div>
                                <div class="p-4 rounded-lg border shadow-sm" :class="product.stock_quantity <= (product.reorder_point ?? 5) ? 'bg-red-50 border-red-200 dark:bg-red-900/20 dark:border-red-800' : 'bg-gray-50 border-gray-100 dark:bg-gray-800/50 dark:border-gray-700'">
                                    <p class="text-[10px] font-bold uppercase tracking-widest mb-1 flex items-center gap-1" :class="product.stock_quantity <= (product.reorder_point ?? 5) ? 'text-red-600 dark:text-red-400' : 'text-gray-400'">
                                        Stok Fisik
                                        <span v-if="product.stock_quantity <= (product.reorder_point ?? 5)" class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
                                    </p>
                                    <p class="text-lg font-black" :class="product.stock_quantity <= (product.reorder_point ?? 5) ? 'text-red-700 dark:text-red-400' : 'text-gray-900 dark:text-white'">
                                        {{ product.stock_quantity }} <span class="text-xs font-medium opacity-70">{{ product.unit?.name }}</span>
                                    </p>
                                    <p v-if="product.stock_quantity <= (product.reorder_point ?? 5)" class="text-[10px] text-red-500 dark:text-red-400 mt-1 font-semibold">⚠ Di bawah Reorder Point</p>
                                </div>
                                <div class="p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-100 dark:border-gray-700">
                                    <p class="text-[10px] font-bold text-gray-400 uppercase tracking-widest mb-1">Reorder Point (Min. Stok)</p>
                                    <p class="text-lg font-black text-gray-900 dark:text-white">
                                        {{ product.reorder_point ?? 0 }} <span class="text-xs font-medium opacity-70">{{ product.unit?.name }}</span>
                                    </p>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </CardWrapper>

            <CardWrapper class="p-6">
                <div class="flex items-center gap-2 mb-6">
                    <ActivityIcon class="text-blue-500" :size="20"/>
                    <h3 class="text-base font-bold text-gray-800 dark:text-gray-200">Analisis Kinerja Global Produk</h3>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 flex items-start gap-4 shadow-sm">
                        <div class="w-10 h-10 rounded-lg bg-teal-50 text-teal-600 flex items-center justify-center shrink-0 dark:bg-teal-900/30 dark:text-teal-400"><Package :size="20"/></div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest">Total Terjual</p>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white mt-1">{{ totalSold }} <span class="text-xs font-medium">{{ product.unit?.name }}</span></h3>
                        </div>
                    </div>
                    
                    <div class="p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 flex items-start gap-4 shadow-sm">
                        <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center shrink-0 dark:bg-blue-900/30 dark:text-blue-400"><DollarSign :size="20"/></div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest">Pendapatan Kotor</p>
                            <h3 class="text-lg font-bold text-gray-900 dark:text-white mt-1">{{ formatCurrency(totalRevenue) }}</h3>
                        </div>
                    </div>

                    <div class="p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 flex items-start gap-4 shadow-sm">
                        <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0" :class="marginPerUnit > 0 ? 'bg-green-50 text-green-600 dark:bg-green-900/30 dark:text-green-400' : 'bg-red-50 text-red-600 dark:bg-red-900/30 dark:text-red-400'">
                            <component :is="marginPerUnit > 0 ? TrendingUp : TrendingDown" :size="20" />
                        </div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest">Margin per Unit</p>
                            <h3 class="text-lg font-bold mt-1" :class="marginPerUnit > 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'">{{ formatCurrency(marginPerUnit) }}</h3>
                            <span class="text-[10px] font-bold text-gray-400">Margin: {{ marginPercentage.toFixed(1) }}%</span>
                        </div>
                    </div>

                    <div class="p-4 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 flex items-start gap-4 shadow-sm">
                        <div class="w-10 h-10 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0 dark:bg-indigo-900/30 dark:text-indigo-400"><ActivityIcon :size="20"/></div>
                        <div>
                            <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest">Potensi Laba (Sisa Stok)</p>
                            <h3 class="text-lg font-bold text-indigo-600 dark:text-indigo-400 mt-1">{{ formatCurrency(potentialProfit) }}</h3>
                        </div>
                    </div>
                </div>
            </CardWrapper>

            <!-- === SECTION: PEMASOK TERDAFTAR === -->
            <CardWrapper class="p-6">
                <TabProductSuppliers
                    :product="product"
                    :all-suppliers="allSuppliers"
                />
            </CardWrapper>

            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                
                <div class="xl:col-span-2 space-y-6">
                    <CardWrapper class="p-6">
                        <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider mb-4 border-b pb-2 dark:border-gray-700">Spesifikasi & Deskripsi</h3>
                        <div class="prose dark:prose-invert max-w-none text-gray-600 dark:text-gray-400 text-sm leading-relaxed p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-100 dark:border-gray-700 whitespace-pre-wrap">
                            {{ product.description || 'Tidak ada keterangan tertulis mengenai produk ini.' }}
                        </div>
                    </CardWrapper>

                    <CardWrapper class="p-6">
                        <div class="flex items-center gap-2 mb-4 border-b pb-2 dark:border-gray-700">
                            <ClipboardCheck class="text-orange-500" :size="20" />
                            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider">Riwayat Stok Opname Terakhir</h3>
                        </div>
                        
                        <DataTable :value="product.stock_opname_items.slice(0, 5)" dataKey="id" :paginator="false" class="text-sm border rounded-lg overflow-hidden dark:border-gray-700">
                            <Column header="Tanggal">
                                <template #body="{ data }">{{ formatDate(data.opname?.opname_date).split(',')[0] }}</template>
                            </Column>
                            <Column header="Petugas">
                                <template #body="{ data }">{{ data.opname?.user?.full_name || 'Sistem' }}</template>
                            </Column>
                            <Column header="Stok Sistem" align="center">
                                <template #body="{ data }"><span class="text-gray-500">{{ data.system_qty }}</span></template>
                            </Column>
                            <Column header="Fisik Riil" align="center">
                                <template #body="{ data }"><span class="font-bold">{{ data.physical_qty }}</span></template>
                            </Column>
                            <Column header="Selisih" align="center">
                                <template #body="{ data }">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold" 
                                        :class="data.difference < 0 ? 'text-red-600 bg-red-50' : (data.difference > 0 ? 'text-green-600 bg-green-50' : 'text-gray-500 bg-gray-50')">
                                        {{ data.difference > 0 ? '+' : '' }}{{ data.difference }}
                                    </span>
                                </template>
                            </Column>
                            <template #empty>
                                <div class="text-center py-6 text-gray-400 italic text-xs">Produk ini belum pernah di-opname (dicocokkan stok fisik).</div>
                            </template>
                        </DataTable>
                    </CardWrapper>
                </div>

                <div class="xl:col-span-1">
                    <CardWrapper class="p-6 h-full flex flex-col">
                        <div class="flex items-center gap-2 mb-4 border-b pb-2 dark:border-gray-700 shrink-0">
                            <History class="text-purple-500" :size="20" />
                            <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider">Log Aktivitas Produk</h3>
                        </div>
                        
                        <div class="flex-1 overflow-y-auto pr-2 custom-scrollbar" style="max-height: 500px;">
                            <ActivityTimeline v-if="formattedActivities.length > 0" :events="formattedActivities" />
                            <div v-else class="text-center text-gray-400 dark:text-gray-600 mt-10">
                                <History :size="48" class="mx-auto mb-2 opacity-30" />
                                <span class="text-xs italic">Belum ada catatan aktivitas.</span>
                            </div>
                        </div>
                    </CardWrapper>
                </div>

            </div>
        </div>

        <!-- Archive Confirmation BottomSheet -->
        <BottomSheet :show="showArchiveModal" header="Konfirmasi Arsip" maxWidth="32rem" @close="showArchiveModal = false">
            <p class="text-slate-600 dark:text-slate-400 text-sm">
                Apakah Anda yakin ingin mengarsipkan produk <strong>"{{ product.product_name }}"</strong>? Produk akan disembunyikan dari katalog utama dan pencarian POS.
            </p>
            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showArchiveModal = false" :disabled="isArchiving" />
                    <PrimaryButton label="Arsipkan" @click="executeArchive" severity="warn" :loading="isArchiving" />
                </div>
            </template>
        </BottomSheet>

        <!-- Force Delete Confirmation BottomSheet -->
        <BottomSheet :show="showForceDeleteModal" header="Hapus Permanen" maxWidth="32rem" @close="showForceDeleteModal = false">
            <p class="text-slate-600 dark:text-slate-400 text-sm">
                Apakah Anda yakin ingin menghapus secara permanen produk <strong>"{{ product.product_name }}"</strong> beserta seluruh riwayat gambarnya? Tindakan ini bersifat ireversibel.
            </p>
            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showForceDeleteModal = false" :disabled="isForceDeleting" />
                    <PrimaryButton label="Hapus Permanen" @click="executeForceDelete" severity="danger" :loading="isForceDeleting" />
                </div>
            </template>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

