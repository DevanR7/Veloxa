<script setup>
import { computed, ref } from 'vue';
import { router, useForm } from '@inertiajs/vue3';
import { ArrowRightLeft, Plus, Eye, XCircle, CheckCircle2, Package, Trash2 } from 'lucide-vue-next';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';

const props = defineProps({
    invoice: Object,
    tabData: Array,
    isLoading: Boolean,
});

const formatCurrency = (val, currency = 'IDR') => new Intl.NumberFormat('id-ID', { style: 'currency', currency, minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });

const canCreateReturn = computed(() => {
    return props.invoice?.status !== 'draft' && props.invoice?.status !== 'cancelled';
});

const createReturn = () => {
    router.get(route('admin.invoice-returns.create', { invoice_id: props.invoice.invoice_id }));
};

const viewDetail = (item) => {
    router.get(route('admin.invoice-returns.show', item.return_id));
};

const cancelForm = useForm({
    cancel_reason: ''
});
const isCancelModalVisible = ref(false);
const returnToCancel = ref(null);

const cancelReturn = (id) => {
    returnToCancel.value = id;
    cancelForm.reset();
    isCancelModalVisible.value = true;
};

const submitCancel = () => {
    if (!returnToCancel.value) return;
    cancelForm.delete(route('admin.invoice-returns.destroy', returnToCancel.value), {
        preserveScroll: true,
        onSuccess: () => {
            isCancelModalVisible.value = false;
            returnToCancel.value = null;
        }
    });
};
</script>

<template>
    <div class="space-y-4">
        <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-4 mb-4">
            <div>
                <h4 class="font-bold text-slate-900 dark:text-white text-sm">Daftar Retur Penjualan</h4>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">Barang yang dikembalikan oleh klien karena rusak, cacat, atau tidak sesuai.</p>
            </div>
            
            <div v-if="canCreateReturn" class="shrink-0">
                <PrimaryButton 
                    :icon="Plus" 
                    label="Catat Retur Baru" 
                    class="!text-xs !py-1.5 !bg-rose-600 hover:!bg-rose-700 !border-rose-600 justify-center shadow-xs" 
                    @click="createReturn"
                />
            </div>
        </div>

        <div v-if="tabData.length === 0 && !isLoading" class="text-center py-10 text-slate-400 dark:text-slate-500 text-xs italic border border-dashed rounded-xl dark:border-slate-800">
            <ArrowRightLeft :size="40" class="mx-auto mb-2 opacity-20" />
            <p>Tidak ada rekaman retur penjualan untuk faktur ini.</p>
        </div>
        <div v-else class="space-y-4">
            <div v-for="item in tabData" :key="item.return_id" class="flex flex-col bg-white dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs transition-all overflow-hidden" :class="{ 'opacity-60 bg-slate-50/80 dark:bg-slate-900/40 border-slate-300 dark:border-slate-800': item.deleted_at || item.status === 'cancelled' }">
                <!-- Header Card -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between p-4 gap-4 border-b border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-850/40">
                    <div class="flex items-center gap-3.5 flex-1">
                        <div class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0" :class="(item.deleted_at || item.status === 'cancelled') ? 'bg-slate-200 text-slate-500 dark:bg-slate-800 dark:text-slate-400' : 'bg-rose-100/70 text-rose-600 dark:bg-rose-950/40 dark:text-rose-400 border border-rose-200/50 dark:border-rose-900/40'">
                            <Trash2 v-if="item.deleted_at" :size="18" />
                            <XCircle v-else-if="item.status === 'cancelled'" :size="18" />
                            <ArrowRightLeft v-else :size="18" />
                        </div>
                        <div class="flex flex-col gap-1 w-full">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="font-black text-base text-slate-900 dark:text-white font-mono" :class="{ 'line-through text-slate-400 dark:text-slate-500': item.deleted_at || item.status === 'cancelled' }">{{ formatCurrency(item.total_amount, props.invoice?.currency_code) }}</span>
                                <span class="text-[9px] bg-indigo-50 text-indigo-700 border border-indigo-200 px-2 py-0.5 rounded font-bold uppercase dark:bg-indigo-950/50 dark:border-indigo-800 dark:text-indigo-400">{{ item.return_handling_type === 'deduct_invoice' ? 'Potong Tagihan' : 'Deposit Klien' }}</span>
                                <span v-if="item.deleted_at" class="text-[9px] bg-slate-200 text-slate-700 px-2 py-0.5 rounded font-bold uppercase border border-slate-400 dark:bg-slate-800 dark:text-slate-400 dark:border-slate-700">Sampah (Deleted)</span>
                                <span v-else-if="item.status === 'draft'" class="text-[9px] bg-slate-100 text-slate-700 px-2 py-0.5 rounded font-bold uppercase border border-slate-300 dark:bg-slate-800 dark:text-slate-300 dark:border-slate-700">Draft</span>
                                <span v-else-if="item.status === 'approved'" class="text-[9px] bg-sky-50 text-sky-700 px-2 py-0.5 rounded font-bold uppercase border border-sky-200 dark:bg-sky-950/50 dark:border-sky-800 dark:text-sky-400">Disetujui</span>
                                <span v-else-if="item.status === 'posted'" class="text-[9px] bg-emerald-50 text-emerald-700 px-2 py-0.5 rounded font-bold uppercase border border-emerald-200 dark:bg-emerald-950/50 dark:border-emerald-800 dark:text-emerald-400"><CheckCircle2 :size="10" class="inline mr-0.5"/>Diposting</span>
                                <span v-else-if="item.status === 'cancelled'" class="text-[9px] bg-rose-50 text-rose-700 px-2 py-0.5 rounded font-bold uppercase border border-rose-200 dark:bg-rose-950/50 dark:border-rose-800 dark:text-rose-400">Dibatalkan (Void)</span>
                            </div>
                            <span class="text-xs text-slate-500 dark:text-slate-400">
                                Tanggal: <strong>{{ formatDate(item.return_date) }}</strong> &bull; No: <span class="font-mono text-slate-600 dark:text-slate-300 font-bold">{{ item.return_number }}</span>
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 sm:shrink-0 w-full sm:w-auto pt-2 sm:pt-0 justify-end border-t sm:border-t-0 border-slate-100 dark:border-slate-800">
                        <template v-if="!item.deleted_at">
                            <TableActionButton 
                                v-if="['draft', 'approved'].includes(item.status)"
                                :icon="XCircle" 
                                @click="cancelReturn(item.return_id)" 
                                title="Hapus Retur (Draft/Approved)" 
                                severity="danger" 
                            />
                            <TableActionButton 
                                v-if="item.status === 'posted'"
                                :icon="XCircle" 
                                @click="cancelReturn(item.return_id)" 
                                title="Batalkan (Void) Retur" 
                                severity="danger" 
                            />
                        </template>
                        <TableActionButton 
                            :icon="Eye" 
                            @click="viewDetail(item)"
                            title="Lihat Detail Retur" 
                            severity="secondary" 
                        />
                    </div>
                </div>

                <!-- Items Details -->
                <div class="p-4">
                    <h5 class="text-[10px] font-bold text-slate-400 dark:text-slate-500 mb-2.5 flex items-center gap-1.5 uppercase tracking-widest"><Package :size="13" /> Detail Barang Diretur</h5>
                    <div v-if="item.items && item.items.length > 0" class="space-y-2">
                        <div v-for="retItem in item.items" :key="retItem.item_id" class="flex justify-between items-center text-xs border-b border-slate-100 dark:border-slate-800/60 pb-2 last:border-0 last:pb-0">
                            <div>
                                <span class="font-bold text-slate-800 dark:text-slate-200" :class="{ 'line-through text-slate-400 dark:text-slate-500': item.deleted_at || item.status === 'cancelled' }">{{ retItem.product?.product_name || 'Produk' }}</span>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 font-mono">
                                    {{ retItem.quantity }} x {{ formatCurrency(retItem.price_per_unit, props.invoice?.currency_code) }}
                                </div>
                            </div>
                            <span class="font-mono font-bold text-slate-900 dark:text-white" :class="{ 'line-through text-slate-400 dark:text-slate-500': item.deleted_at || item.status === 'cancelled' }">{{ formatCurrency(retItem.subtotal, props.invoice?.currency_code) }}</span>
                        </div>
                    </div>
                    <div v-else class="text-xs text-slate-400 italic">
                        Detail barang tidak tersedia.
                    </div>
                </div>
            </div>
        </div>

        <!-- Cancellation Confirmation Drawer / Modal -->
        <BottomSheet :show="isCancelModalVisible" header="Batalkan Retur Penjualan" maxWidth="30rem" @close="isCancelModalVisible = false">
            <div class="space-y-4">
                <div class="flex items-center gap-3 text-rose-600 dark:text-rose-400">
                    <XCircle class="w-7 h-7 shrink-0" />
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Tindakan ini akan membatalkan retur, menarik kembali stok yang sudah ditambah, dan membalikkan (reverse) jurnal akuntansi terkait.
                    </p>
                </div>

                <form @submit.prevent="submitCancel" id="cancel-tab-form">
                    <TextareaInput 
                        v-model="cancelForm.cancel_reason" 
                        label="Alasan Pembatalan *" 
                        placeholder="Contoh: Salah input barang retur, salah invoice..." 
                        :rows="3"
                        :errorMessage="cancelForm.errors.cancel_reason"
                        required
                    />
                </form>
            </div>

            <template #footer>
                <SecondaryButton type="button" @click="isCancelModalVisible = false" label="Batal" />
                <PrimaryButton 
                    type="submit" 
                    form="cancel-tab-form"
                    label="Konfirmasi Batal" 
                    :icon="XCircle"
                    :isLoading="cancelForm.processing"
                    class="!bg-rose-600 hover:!bg-rose-700 !border-rose-600"
                />
            </template>
        </BottomSheet>
    </div>
</template>


