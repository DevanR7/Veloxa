<script setup>
import { ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';
import { useConfirm } from "primevue/useconfirm";

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import Modal from '@/Components/UI/Modal.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import Column from 'primevue/column';

import { Search, Calculator, FileText, Trash2, CheckCircle2, RotateCcw, ArrowRightLeft, Plus, AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    adjustments: Object,
    invoices: Array,
    isCancelledTab: Boolean
});

const confirm = useConfirm();

const search = ref(new URLSearchParams(window.location.search).get('search') || '');
const filterMethod = ref(new URLSearchParams(window.location.search).get('filter_method') || null);
const activeTab = ref(props.isCancelledTab ? 'cancelled' : 'active');

const tabOptions = [
    { label: 'Penyesuaian Aktif', value: 'active', icon: CheckCircle2 },
    { label: 'Dibatalkan / Undo', value: 'cancelled', icon: RotateCcw },
];

const methodOptions = [
    { label: 'Semua Metode', value: null },
    { label: 'Koreksi Finansial (Manual)', value: 'manual' },
    { label: 'Revisi Rincian Item (Otomatis)', value: 'auto' },
];

watch([search, filterMethod, activeTab], throttle(([s, fm, tab]) => {
    router.get(route('admin.invoice-adjustments.index'), {
        search: s, 
        filter_method: fm,
        status: tab === 'cancelled' ? 'cancelled' : 'active'
    }, { preserveState: true, replace: true });
}, 300));

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const deleteAdjustment = (id) => {
    confirm.require({
        message: 'Apakah Anda yakin ingin membatalkan (Undo) nota penyesuaian ini? Sistem akan mengembalikan saldo, stok, dan tagihan faktur ke kondisi sebelum penyesuaian ini dibuat.',
        header: 'Konfirmasi Undo Penyesuaian',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => router.delete(route('admin.invoice-adjustments.destroy', id), { preserveScroll: true })
    });
};
const isCreateModalOpen = ref(false);
const formSelect = ref({
    invoice_id: null,
    type: 'manual'
});

const proceedToCreate = () => {
    if (!formSelect.value.invoice_id) return alert("Pilih Invoice terlebih dahulu!");
    
    if (formSelect.value.type === 'manual') {
        router.get(route('admin.invoice-adjustments.create.manual', formSelect.value.invoice_id));
    } else {
        router.get(route('admin.invoice-adjustments.create.auto', formSelect.value.invoice_id));
    }
};
</script>

<template>
    <Head title="Riwayat Penyesuaian Faktur" />

    <AuthenticatedLayout>
        <PageHeader title="Penyesuaian Faktur (Adjustments)" subtitle="Pusat kendali revisi dokumen, Debit Note, dan Credit Note piutang klien.">
            <PrimaryButton :icon="Plus" label="Buat Penyesuaian" @click="isCreateModalOpen = true" />
        </PageHeader>

        <div class="bg-white dark:bg-gray-900 rounded-lg shadow-sm border border-gray-100 dark:border-gray-800">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex flex-col gap-4 rounded-t-2xl">
                <div class="flex justify-between items-center">
                    <TabSwitcher v-model="activeTab" :options="tabOptions" />
                    <span class="text-xs text-gray-500 hidden sm:block">{{ adjustments.total }} nota ditemukan</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <TextInput v-model="search" :leftIcon="Search" placeholder="Cari No. Faktur, Klien, Alasan..." class="lg:col-span-2" />
                    <SelectInput v-model="filterMethod" :options="methodOptions" :filter="false" placeholder="Filter Metode" class="lg:col-span-2" />
                </div>
            </div>

            <ResponsiveTable :items="adjustments.data">
                <template #desktop>
                    <DataTable :value="adjustments.data" dataKey="adjustment_id" :paginator="false" hoverableRows>
                        <Column field="adjustment_date" header="Tgl. Nota" sortable>
                            <template #body="{ data }">
                                <span class="font-mono text-sm text-gray-700 dark:text-gray-300">{{ formatDate(data.adjustment_date) }}</span>
                            </template>
                        </Column>
                        
                        <Column header="Faktur Referensi" sortable>
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5" :class="{ 'opacity-50': isCancelledTab }">
                                    <Link :href="route('admin.invoices.show', data.invoice_id)" class="font-bold text-blue-600 hover:underline font-mono text-sm">{{ data.invoice?.invoice_number }}</Link>
                                    <span class="text-[11px] text-gray-500">{{ data.invoice?.client?.client_name }}</span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Jenis Penyesuaian" align="center">
                            <template #body="{ data }">
                                <div class="flex flex-col items-center gap-1">
                                    <span class="text-[10px] font-bold uppercase tracking-wider px-2 py-0.5 rounded border" :class="data.type === 'debit_note' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-red-50 text-red-700 border-red-200'">
                                        {{ data.type.replace('_', ' ') }}
                                    </span>
                                    <span class="text-[9px] text-gray-500 font-mono flex items-center gap-1">
                                        <component :is="data.is_calculation_adjustment ? FileText : Calculator" :size="10" />
                                        {{ data.is_calculation_adjustment ? 'MANUAL' : 'SISTEM (AUTO)' }}
                                    </span>
                                </div>
                            </template>
                        </Column>

                        <Column header="Alasan / Deskripsi">
                            <template #body="{ data }">
                                <span class="text-xs text-gray-600 dark:text-gray-400 max-w-xs truncate block" :title="data.reason">{{ data.reason }}</span>
                            </template>
                        </Column>

                        <Column header="Nilai Koreksi" align="right" sortable field="amount">
                            <template #body="{ data }">
                                <span class="font-black text-base font-mono" :class="data.type === 'debit_note' ? 'text-blue-600' : 'text-red-600'">
                                    {{ data.type === 'debit_note' ? '+' : '-' }} {{ formatCurrency(data.amount) }}
                                </span>
                            </template>
                        </Column>

                        <Column v-if="!isCancelledTab" header="Aksi" style="width: 5rem" alignFrozen="right" frozen>
                            <template #body="{ data }">
                                <div class="flex items-center justify-end pr-2">
                                    <TableActionButton :icon="RotateCcw" severity="danger" title="Undo / Batalkan Koreksi Ini" @click="deleteAdjustment(data.adjustment_id)" />
                                </div>
                            </template>
                        </Column>
                    </DataTable>
                </template>
            </ResponsiveTable>
            <DataTablePaginator :totalRecords="adjustments.total" :rows="adjustments.per_page" :first="(adjustments.current_page - 1) * adjustments.per_page" @page="(e) => router.get(route('admin.invoice-adjustments.index', { ...route().params, page: e.page + 1, per_page: e.rows }), {}, { preserveState: true, preserveScroll: true })" />
        </div>
        <Modal :show="isCreateModalOpen" header="Pilih Target Penyesuaian" @close="isCreateModalOpen = false" maxWidth="lg">
            <div class="p-6 space-y-6">
                <SelectInput 
                    label="Pilih Invoice *" 
                    v-model="formSelect.invoice_id" 
                    :options="invoices" 
                    optionLabel="invoice_number" 
                    optionValue="invoice_id" 
                    placeholder="Ketik Nomor Invoice..." 
                    filter
                >
                    <template #option="slotProps">
                        {{ slotProps.option.invoice_number }} - {{ slotProps.option.client?.client_name }}
                    </template>
                </SelectInput>

                <div class="space-y-2 border-t border-gray-100 dark:border-gray-800 pt-4">
                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300 block mb-2">Tujuan Penyesuaian *</label>
                    
                    <label class="flex items-start gap-3 p-3 rounded-lg border cursor-pointer transition-colors" :class="formSelect.type === 'manual' ? 'border-blue-500 bg-blue-50 dark:bg-blue-900/20' : 'border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800'">
                        <input type="radio" v-model="formSelect.type" value="manual" class="mt-1 w-4 h-4 text-blue-600 focus:ring-blue-500 border-gray-300">
                        <div>
                            <p class="font-bold text-sm text-gray-900 dark:text-white flex items-center gap-1.5"><Calculator :size="16"/> Nota Keuangan Murni</p>
                            <p class="text-xs text-gray-500 mt-1">Gunakan ini untuk menambah atau memotong piutang susulan, <strong>tanpa mengubah kuantitas fisik persediaan</strong>.</p>
                        </div>
                    </label>

                    <label class="flex items-start gap-3 p-3 rounded-lg border cursor-pointer transition-colors" :class="formSelect.type === 'auto' ? 'border-amber-500 bg-amber-50 dark:bg-amber-900/20' : 'border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800'">
                        <input type="radio" v-model="formSelect.type" value="auto" class="mt-1 w-4 h-4 text-amber-600 focus:ring-amber-500 border-gray-300">
                        <div>
                            <p class="font-bold text-sm text-gray-900 dark:text-white flex items-center gap-1.5"><AlertTriangle :size="16"/> Revisi Kesalahan Input (Human Error)</p>
                            <p class="text-xs text-gray-500 mt-1">Gunakan ini jika Anda salah mengetik jumlah qty, salah isi harga jual, atau salah pilih produk. Sistem akan otomatis <strong>mengembalikan/memperbaiki stok dan jurnal akuntansi terkait</strong>.</p>
                        </div>
                    </label>
                </div>

                <div class="flex justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="isCreateModalOpen = false" />
                    <PrimaryButton label="Lanjutkan" @click="proceedToCreate" />
                </div>
            </div>
        </Modal>
    </AuthenticatedLayout>
</template>
