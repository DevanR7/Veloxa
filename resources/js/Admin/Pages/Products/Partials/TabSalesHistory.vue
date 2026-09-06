<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import { 
    Receipt, 
    ClipboardCheck, 
    FileText 
} from 'lucide-vue-next';

const props = defineProps({
    product: { type: Object, required: true }
});

const activeSubTab = ref('invoices');
const subTabOptions = [
    { value: 'invoices', label: 'Riwayat Faktur Penjualan (Invoices)' },
    { value: 'opname', label: 'Riwayat Pemeriksaan Fisik (Opname)' },
    { value: 'description', label: 'Deskripsi & Catatan Tambahan' }
];

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { 
    style: 'currency', 
    currency: 'IDR', 
    minimumFractionDigits: 0 
}).format(val || 0);

const formatDate = (dateStr) => {
    if (!dateStr) return '—';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};
</script>

<template>
    <CardWrapper class="overflow-hidden">
        <div class="p-4 bg-gray-50/70 dark:bg-gray-800/40 border-b border-gray-200 dark:border-gray-800">
            <TabSwitcher v-model="activeSubTab" :options="subTabOptions" />
        </div>

        <div class="p-6">
            
            <!-- TAB 1: RIWAYAT PENJUALAN FAKTUR -->
            <div v-if="activeSubTab === 'invoices'" class="space-y-4">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider flex items-center gap-1.5">
                        <Receipt :size="15" class="text-sky-500" />
                        Riwayat Transaksi Penjualan Barang
                    </h4>
                    <span class="text-xs text-gray-400 font-mono">Total Transaksi: {{ product.invoice_items?.length || 0 }}</span>
                </div>

                <DataTable 
                    :value="product.invoice_items || []" 
                    dataKey="id" 
                    :paginator="product.invoice_items && product.invoice_items.length > 10" 
                    :rows="10"
                    class="text-sm border rounded-lg overflow-hidden dark:border-gray-700"
                >
                    <Column header="No. Faktur">
                        <template #body="{ data }">
                            <Link 
                                v-if="data.invoice" 
                                :href="route('admin.invoices.show', data.invoice_id)" 
                                class="font-mono font-bold text-sky-600 hover:text-sky-700 dark:text-sky-400"
                            >
                                {{ data.invoice.invoice_number || `#INV-${data.invoice_id}` }}
                            </Link>
                            <span v-else class="text-gray-400 font-mono">#INV-{{ data.invoice_id }}</span>
                        </template>
                    </Column>

                    <Column header="Pelanggan / Klien">
                        <template #body="{ data }">
                            <span class="text-xs font-semibold text-gray-800 dark:text-gray-200">
                                {{ data.invoice?.client?.client_name || data.invoice?.customer_name || 'Pelanggan Umum' }}
                            </span>
                        </template>
                    </Column>

                    <Column header="Tanggal Transaksi">
                        <template #body="{ data }">
                            <span class="font-mono text-xs text-gray-500">
                                {{ formatDate(data.invoice?.invoice_date || data.created_at) }}
                            </span>
                        </template>
                    </Column>

                    <Column header="Jumlah (Qty)" align="center">
                        <template #body="{ data }">
                            <span class="font-mono font-bold text-xs text-gray-900 dark:text-white">
                                {{ data.quantity }} {{ product.unit?.name || 'unit' }}
                            </span>
                        </template>
                    </Column>

                    <Column header="Harga Satuan" align="right">
                        <template #body="{ data }">
                            <span class="font-mono text-xs text-gray-600 dark:text-gray-300">
                                {{ formatCurrency(data.unit_price) }}
                            </span>
                        </template>
                    </Column>

                    <Column header="Subtotal" align="right">
                        <template #body="{ data }">
                            <span class="font-mono font-bold text-xs text-emerald-600 dark:text-emerald-400">
                                {{ formatCurrency(data.subtotal) }}
                            </span>
                        </template>
                    </Column>

                    <template #empty>
                        <div class="py-8 text-center text-xs text-gray-400">
                            Belum ada riwayat transaksi penjualan untuk produk ini.
                        </div>
                    </template>
                </DataTable>
            </div>

            <!-- TAB 2: RIWAYAT STOK OPNAME -->
            <div v-else-if="activeSubTab === 'opname'" class="space-y-4">
                <div class="flex items-center justify-between">
                    <h4 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider flex items-center gap-1.5">
                        <ClipboardCheck :size="15" class="text-indigo-500" />
                        Riwayat Hasil Pemeriksaan Fisik (Opname)
                    </h4>
                </div>
                
                <DataTable 
                    :value="product.stock_opname_items || []" 
                    dataKey="id" 
                    :paginator="product.stock_opname_items && product.stock_opname_items.length > 10" 
                    :rows="10"
                    class="text-sm border rounded-lg overflow-hidden dark:border-gray-700"
                >
                    <Column header="Tanggal Dokumen">
                        <template #body="{ data }">
                            <span class="font-mono text-xs">{{ formatDate(data.opname?.opname_date).split(',')[0] }}</span>
                        </template>
                    </Column>

                    <Column header="Petugas Pemeriksa">
                        <template #body="{ data }">
                            <span class="text-xs text-gray-700 dark:text-gray-300">{{ data.opname?.user?.full_name || 'Sistem' }}</span>
                        </template>
                    </Column>

                    <Column header="Stok Sistem" align="center">
                        <template #body="{ data }">
                            <span class="text-gray-500 font-mono text-xs">{{ data.system_qty }}</span>
                        </template>
                    </Column>

                    <Column header="Fisik Riil" align="center">
                        <template #body="{ data }">
                            <span class="font-bold font-mono text-xs text-gray-900 dark:text-white">{{ data.physical_qty }}</span>
                        </template>
                    </Column>

                    <Column header="Selisih (Variance)" align="center">
                        <template #body="{ data }">
                            <span 
                                class="font-mono font-bold text-xs px-2 py-0.5 rounded"
                                :class="data.difference_qty < 0 ? 'bg-rose-50 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400' : (data.difference_qty > 0 ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-950/40 dark:text-emerald-400' : 'text-gray-400')"
                            >
                                {{ data.difference_qty > 0 ? `+${data.difference_qty}` : data.difference_qty }}
                            </span>
                        </template>
                    </Column>

                    <Column header="Catatan / Alasan">
                        <template #body="{ data }">
                            <span class="text-xs text-gray-500 italic">{{ data.reason || '—' }}</span>
                        </template>
                    </Column>

                    <template #empty>
                        <div class="py-8 text-center text-xs text-gray-400">
                            Belum ada riwayat stock opname untuk produk ini.
                        </div>
                    </template>
                </DataTable>
            </div>

            <!-- TAB 3: DESKRIPSI & SPESIFIKASI TAMBAHAN -->
            <div v-else-if="activeSubTab === 'description'" class="space-y-4">
                <h4 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-wider flex items-center gap-1.5">
                    <FileText :size="15" class="text-gray-500" />
                    Keterangan Tertulis Produk
                </h4>
                <div class="prose dark:prose-invert max-w-none text-gray-600 dark:text-gray-400 text-sm leading-relaxed p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700 whitespace-pre-wrap">
                    {{ product.description || 'Tidak ada catatan atau keterangan deskripsi tambahan mengenai produk ini.' }}
                </div>
            </div>

        </div>
    </CardWrapper>
</template>
