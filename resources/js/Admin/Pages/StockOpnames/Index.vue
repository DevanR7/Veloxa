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
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import Modal from '@/Components/UI/Modal.vue';
import Column from 'primevue/column';

import { ClipboardCheck, Search, Plus, Eye, Trash2, DownloadCloud, Store, Filter } from 'lucide-vue-next';

const props = defineProps({
    opnames: Object,
    filters: Object,
    categories: Array, // Data filter dari Backend
    brands: Array,     // Data filter dari Backend
});

const confirm = useConfirm();
const search = ref(props.filters.search || '');

watch(search, throttle((value) => {
    router.get(route('admin.stock-opnames.index'), { search: value }, { preserveState: true, replace: true });
}, 300));

const onPageChange = (event) => {
    router.get(route('admin.stock-opnames.index'), { page: event.page + 1, per_page: event.rows, search: search.value }, { preserveState: true, preserveScroll: true });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const confirmDelete = (id) => {
    confirm.require({
        message: 'Batalkan Stock Opname ini? Tindakan ini akan mengembalikan stok fisik dan me-reversal jurnal akuntansi.',
        header: 'Konfirmasi Pembatalan',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.stock-opnames.destroy', id))
    });
};

// =======================================================
// LOGIKA FILTER PRINT (CYCLE COUNTING)
// =======================================================
const isPrintModalOpen = ref(false);
const printFilters = ref({
    category_id: null,
    brand_id: null
});

const openPrintModal = () => {
    isPrintModalOpen.value = true;
};

const executePrint = () => {
    // Bangun URL dengan parameter query
    let url = route('admin.stock-opnames.worksheet') + '?';
    if (printFilters.value.category_id) url += `category_id=${printFilters.value.category_id}&`;
    if (printFilters.value.brand_id) url += `brand_id=${printFilters.value.brand_id}&`;
    
    // Buka tab baru untuk print
    window.open(url, '_blank');
    isPrintModalOpen.value = false;
};
</script>

<template>
    <Head title="Riwayat Stock Opname" />

    <AuthenticatedLayout>
        <PageHeader title="Stock Opname" subtitle="Rekonsiliasi stok fisik gudang dengan pencatatan sistem (Audit Persediaan).">
            <SecondaryButton :icon="DownloadCloud" label="Cetak Lembar Kerja" @click="openPrintModal" />
            <Link :href="route('admin.stock-opnames.create')">
                <PrimaryButton :icon="Plus" label="Buat Opname Baru" />
            </Link>
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex rounded-t-2xl">
                <div class="w-full md:w-80">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari nomor referensi..." />
                </div>
            </div>

            <ResponsiveTable :items="opnames.data">
                <template #desktop>
                    <DataTable :value="opnames.data" dataKey="opname_id" :paginator="false" hoverableRows>
                        
                        <Column field="opname_number" header="Nomor Referensi & Tanggal" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1">
                                    <span class="font-bold font-mono tracking-wider text-gray-900 dark:text-white">{{ data.opname_number }}</span>
                                    <span class="text-xs text-gray-500">{{ formatDate(data.opname_date) }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="branch.name" header="Lokasi & Petugas" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-1 text-[11px]">
                                    <span class="flex items-center gap-1.5 font-semibold text-gray-700 dark:text-gray-300"><Store :size="12" class="text-indigo-500" /> {{ data.branch?.name || 'Kantor Pusat (HQ)' }}</span>
                                    <span class="text-gray-500">Oleh: {{ data.user?.full_name || 'Sistem' }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column field="total_adjustment_value" header="Status Jurnal Penyesuaian" sortable>
                            <template #body="{ data }">
                                <div class="flex items-center gap-2">
                                    <span v-if="data.total_adjustment_value === 0" class="px-2.5 py-1 rounded text-[10px] font-bold uppercase tracking-wider bg-gray-100 text-gray-600 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">Seimbang (Balance)</span>
                                    <span v-else-if="data.total_adjustment_value > 0" class="px-2.5 py-1 rounded text-[10px] font-bold uppercase tracking-wider bg-green-50 text-green-700 border border-green-200 dark:bg-green-900/30 dark:border-green-800">Surplus (Gain)</span>
                                    <span v-else class="px-2.5 py-1 rounded text-[10px] font-bold uppercase tracking-wider bg-red-50 text-red-700 border border-red-200 dark:bg-red-900/30 dark:border-red-800">Defisit (Loss)</span>
                                    
                                    <span v-if="data.total_adjustment_value !== 0" class="font-bold text-sm" :class="data.total_adjustment_value > 0 ? 'text-green-600' : 'text-red-600'">
                                        {{ formatCurrency(Math.abs(data.total_adjustment_value)) }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Aksi" :exportable="false" style="width: 8rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end gap-2 pr-2">
                                    <TableActionButton :icon="Eye" :href="route('admin.stock-opnames.show', data.opname_id)" title="Detail Opname" severity="info" />
                                    <TableActionButton :icon="Trash2" @click="confirmDelete(data.opname_id)" title="Batalkan/Reversal" severity="danger" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item: data }">
                    <div class="p-4 flex flex-col gap-3">
                        <div class="flex justify-between items-start">
                            <div class="flex flex-col gap-1">
                                <span class="font-bold font-mono tracking-wider text-gray-900 dark:text-white text-sm">{{ data.opname_number }}</span>
                                <span class="text-[10px] font-bold text-gray-500 uppercase">{{ formatDate(data.opname_date) }}</span>
                            </div>
                            <span v-if="data.total_adjustment_value === 0" class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-gray-100 text-gray-600">Balance</span>
                            <span v-else-if="data.total_adjustment_value > 0" class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-green-50 text-green-700">Gain</span>
                            <span v-else class="px-2 py-0.5 rounded text-[9px] font-bold uppercase bg-red-50 text-red-700">Loss</span>
                        </div>
                        
                        <div class="bg-gray-50 dark:bg-gray-800/50 p-3 rounded-lg border border-gray-100 dark:border-gray-700">
                            <div class="flex justify-between items-center text-xs">
                                <span class="text-gray-500">Cabang</span>
                                <span class="font-semibold text-gray-800 dark:text-gray-200">{{ data.branch?.name || 'HQ' }}</span>
                            </div>
                            <div v-if="data.total_adjustment_value !== 0" class="flex justify-between items-center text-xs mt-1 pt-1 border-t border-gray-200 dark:border-gray-700">
                                <span class="text-gray-500">Nilai Jurnal</span>
                                <span class="font-bold" :class="data.total_adjustment_value > 0 ? 'text-green-600' : 'text-red-600'">{{ formatCurrency(Math.abs(data.total_adjustment_value)) }}</span>
                            </div>
                        </div>

                        <div class="flex justify-end gap-2 pt-2 border-t border-gray-100 dark:border-gray-800 mt-1">
                            <SecondaryButton :icon="Eye" label="Detail" :href="route('admin.stock-opnames.show', data.opname_id)" class="!text-xs" />
                            <SecondaryButton :icon="Trash2" label="Batalkan" @click="confirmDelete(data.opname_id)" severity="danger" class="!text-xs" />
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator :totalRecords="opnames.total" :rows="opnames.per_page" :first="(opnames.current_page - 1) * opnames.per_page" @page="onPageChange" />
        </div>

        <Modal :show="isPrintModalOpen" header="Setup Cetak Lembar Kerja" maxWidth="2xl" @close="isPrintModalOpen = false">
            <div class="p-6">
                <div class="mb-5 flex items-start gap-3 p-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-800 rounded-lg text-blue-800 dark:text-blue-300">
                    <Filter class="shrink-0 mt-0.5" :size="20" />
                    <div>
                        <h4 class="font-bold text-sm">Metode Cycle Counting</h4>
                        <p class="text-xs mt-1">Pilih Kategori atau Merek tertentu jika Anda tidak ingin mencetak seluruh 6000+ barang sekaligus. Kosongkan semua opsi untuk mencetak seluruhnya.</p>
                    </div>
                </div>

                <div class="space-y-4">
                    <SelectInput 
                        label="Filter Kategori Produk" 
                        v-model="printFilters.category_id" 
                        :options="[{label: 'Semua Kategori', value: null}, ...categories]" 
                    />
                    <SelectInput 
                        label="Filter Merek (Brand)" 
                        v-model="printFilters.brand_id" 
                        :options="[{label: 'Semua Merek', value: null}, ...brands]" 
                    />
                </div>
            </div>
            
            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="isPrintModalOpen = false" />
                    <PrimaryButton :icon="DownloadCloud" label="Generate & Cetak" @click="executePrint" />
                </div>
            </template>
        </Modal>

    </AuthenticatedLayout>
</template>

