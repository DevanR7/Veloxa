<script setup>
import { Head } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import BackButton from '@/Components/UI/BackButton.vue';

import { ClipboardCheck, Store, Calendar, User, Sigma, DownloadCloud, AlertTriangle, Info } from 'lucide-vue-next';

const props = defineProps({
    stockOpname: Object
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

// Memfilter hanya item yang ada perbedaan stok agar tabel tidak penuh dengan data yang sama
const discrepancyItems = props.stockOpname.items.filter(i => Math.abs(i.difference) > 0);
</script>

<template>
    <Head :title="`Detail Opname ${stockOpname.opname_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Lembar Opname: ${stockOpname.opname_number}`" subtitle="Rincian penyesuaian stok dan nilai jurnal akuntansi yang tercipta.">
            <BackButton :href="route('admin.stock-opnames.index')" label="Kembali ke Riwayat" />
        </PageHeader>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            
            <div class="lg:col-span-1 space-y-6">
                
                <div class="p-4 bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-xl flex items-start gap-3 shadow-sm">
                    <Info class="text-blue-500 shrink-0 mt-0.5" :size="20" />
                    <div>
                        <h4 class="text-sm font-bold text-blue-800 dark:text-blue-400">Informasi Jurnal Otomatis</h4>
                        <p class="text-xs text-blue-700 dark:text-blue-300 mt-1 leading-relaxed">
                            Pencatatan opname ini telah mengunci (lock) data persediaan. Selisih lebih akan dicatat sebagai pendapatan lain-lain, sedangkan selisih kurang akan dibebankan sebagai kerugian selisih stok sesuai metode <strong>Average Cost</strong> saat opname dilakukan.
                        </p>
                    </div>
                </div>
                <CardWrapper class="p-6">
                    <div class="flex items-center gap-2 mb-6 border-b pb-3 dark:border-gray-700">
                        <ClipboardCheck class="text-blue-500" :size="20"/>
                        <h3 class="font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider text-sm">Header Dokumen</h3>
                    </div>

                    <div class="space-y-5 text-sm">
                        <div class="flex items-start gap-3">
                            <Calendar class="text-gray-400 mt-0.5" :size="16" />
                            <div>
                                <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-0.5">Tanggal Pelaksanaan</p>
                                <p class="font-semibold text-gray-900 dark:text-white">{{ formatDate(stockOpname.opname_date) }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <Store class="text-gray-400 mt-0.5" :size="16" />
                            <div>
                                <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-0.5">Lokasi Gudang</p>
                                <p class="font-semibold text-gray-900 dark:text-white">{{ stockOpname.branch?.name || 'Kantor Pusat (HQ)' }}</p>
                            </div>
                        </div>
                        <div class="flex items-start gap-3">
                            <User class="text-gray-400 mt-0.5" :size="16" />
                            <div>
                                <p class="text-[10px] font-bold text-gray-500 uppercase tracking-widest mb-0.5">Petugas Input</p>
                                <p class="font-semibold text-gray-900 dark:text-white">{{ stockOpname.user?.full_name || 'Sistem' }}</p>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <CardWrapper class="p-6" :class="stockOpname.total_adjustment_value === 0 ? 'bg-gray-50 dark:bg-gray-800/50' : (stockOpname.total_adjustment_value > 0 ? 'bg-green-50 border-green-200 dark:bg-green-900/10' : 'bg-red-50 border-red-200 dark:bg-red-900/10')">
                    <div class="flex items-center gap-2 mb-2">
                        <Sigma :size="20" :class="stockOpname.total_adjustment_value === 0 ? 'text-gray-500' : (stockOpname.total_adjustment_value > 0 ? 'text-green-500' : 'text-red-500')" />
                        <h3 class="font-bold uppercase tracking-wider text-sm" :class="stockOpname.total_adjustment_value === 0 ? 'text-gray-700 dark:text-gray-300' : (stockOpname.total_adjustment_value > 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400')">
                            Nilai Penyesuaian (Jurnal)
                        </h3>
                    </div>
                    <p class="text-3xl font-black mt-2" :class="stockOpname.total_adjustment_value === 0 ? 'text-gray-900 dark:text-white' : (stockOpname.total_adjustment_value > 0 ? 'text-green-700 dark:text-green-500' : 'text-red-700 dark:text-red-500')">
                        {{ formatCurrency(Math.abs(stockOpname.total_adjustment_value)) }}
                    </p>
                    <p class="text-xs font-semibold mt-2 px-2 py-1 rounded w-fit uppercase" :class="stockOpname.total_adjustment_value === 0 ? 'bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300' : (stockOpname.total_adjustment_value > 0 ? 'bg-green-200 text-green-800 dark:bg-green-900/50 dark:text-green-300' : 'bg-red-200 text-red-800 dark:bg-red-900/50 dark:text-red-300')">
                        {{ stockOpname.total_adjustment_value === 0 ? 'Balance' : (stockOpname.total_adjustment_value > 0 ? 'SURPLUS / GAIN' : 'DEFISIT / LOSS') }}
                    </p>
                </CardWrapper>

                <div v-if="stockOpname.notes" class="p-4 bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-800 rounded-xl">
                    <p class="text-xs font-bold text-yellow-700 dark:text-yellow-500 uppercase tracking-widest mb-1 flex items-center gap-1.5"><AlertTriangle :size="14" /> Catatan Auditor</p>
                    <p class="text-sm text-yellow-800 dark:text-yellow-400 leading-relaxed">{{ stockOpname.notes }}</p>
                </div>
            </div>

            <div class="lg:col-span-2">
                <CardWrapper class="p-6 h-full">
                    <div class="flex items-center justify-between mb-4 border-b pb-3 dark:border-gray-700">
                        <h3 class="font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider text-sm flex items-center gap-2">
                            <AlertTriangle class="text-orange-500" :size="18" /> Rincian Ketidaksesuaian Fisik (Discrepancy)
                        </h3>
                    </div>

                    <div v-if="discrepancyItems.length === 0" class="flex flex-col items-center justify-center py-16 text-center border border-dashed rounded-xl border-green-300 bg-green-50 dark:bg-green-900/10 dark:border-green-800">
                        <ClipboardCheck :size="48" class="text-green-400 mb-3" />
                        <h4 class="font-bold text-green-700 dark:text-green-400">Pengecekan Sempurna!</h4>
                        <p class="text-sm text-green-600 dark:text-green-500 mt-1">Tidak ditemukan selisih barang pada proses opname ini.</p>
                    </div>

                    <DataTable v-else :value="discrepancyItems" dataKey="opname_item_id" :paginator="false" class="text-sm">
                        <Column header="Produk">
                            <template #body="{ data }">
                                <div class="flex flex-col gap-0.5">
                                    <span class="font-bold text-gray-900 dark:text-gray-100">{{ data.product?.product_name }}</span>
                                    <span class="text-[10px] font-mono text-gray-500">{{ data.product?.product_code }}</span>
                                </div>
                            </template>
                        </Column>
                        <Column header="Sistem" align="center">
                            <template #body="{ data }"><span class="text-gray-500 font-medium">{{ data.system_qty }}</span></template>
                        </Column>
                        <Column header="Fisik" align="center">
                            <template #body="{ data }"><span class="font-bold text-gray-900 dark:text-white">{{ data.physical_qty }}</span></template>
                        </Column>
                        <Column header="Selisih Qty" align="center">
                            <template #body="{ data }">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-[11px] font-bold" :class="data.difference < 0 ? 'text-red-600 bg-red-50' : 'text-green-600 bg-green-50'">
                                    {{ data.difference > 0 ? '+' : '' }}{{ data.difference }} {{ data.product?.unit?.name }}
                                </span>
                            </template>
                        </Column>
                        <Column header="HPP/Unit" align="right">
                            <template #body="{ data }"><span class="text-gray-500 text-[11px]">{{ formatCurrency(data.cost_per_unit) }}</span></template>
                        </Column>
                        <Column header="Nilai Selisih" align="right">
                            <template #body="{ data }">
                                <span class="font-bold" :class="data.adjustment_value < 0 ? 'text-red-600' : 'text-green-600'">
                                    {{ data.adjustment_value > 0 ? '+' : '' }}{{ formatCurrency(data.adjustment_value) }}
                                </span>
                            </template>
                        </Column>
                    </DataTable>

                </CardWrapper>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
