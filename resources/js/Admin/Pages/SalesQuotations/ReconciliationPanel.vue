<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import { 
    Calculator, Send, Plus, Trash2, ArrowRightLeft, FileText, CheckCircle
} from 'lucide-vue-next';

const props = defineProps({
    quotation: Object,
    revisionData: Object,
});

const emit = defineEmits(['cancel']);

// Inisialisasi form berdasarkan usulan revisi klien
// Karena usulan revisi SQ tidak memiliki 'action', kita anggap item yang ada di revisionData.items adalah keranjang final
const initialItems = props.revisionData?.items?.map(item => ({
    id: `item-${Date.now()}-${Math.random().toString(36).substring(2, 9)}`,
    product_id: item.product_id,
    product_name: item.product_name || item.product?.product_name || 'Produk ID ' + item.product_id,
    quantity: parseFloat(item.quantity) || 1,
    unit_name: item.unit_name || item.product?.unit?.name || 'Unit',
    price_per_unit: parseFloat(item.price_per_unit) || 0,
    discounts: item.discounts || [],
})) || [];

const form = useForm({
    admin_notes: '',
    items: initialItems,
    reconciled_subtotal: 0,
    reconciled_discount_percentage: 0,
    reconciled_discount_amount: 0,
    reconciled_total: 0,
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

// Hitung subtotal tiap item dan subtotal keseluruhan
const calculatedItems = computed(() => {
    let subtotal = 0;
    const items = form.items.map(item => {
        const qty = parseFloat(item.quantity) || 0;
        const price = parseFloat(item.price_per_unit) || 0;
        let itemSubtotal = qty * price;

        // Diskon item sederhana (persentase tunggal jika ada)
        let discPercent = 0;
        if (item.discounts && item.discounts.length > 0) {
            const d = item.discounts[0];
            if (d.type === 'percentage') {
                discPercent = parseFloat(d.value) || 0;
            }
        }
        if (discPercent > 0) {
            itemSubtotal -= itemSubtotal * (discPercent / 100);
        }

        subtotal += itemSubtotal;
        
        return {
            ...item,
            calculated_subtotal: itemSubtotal,
            discount_percent: discPercent
        };
    });

    return { items, subtotal };
});

const globalDiscountAmount = computed(() => {
    const subtotal = calculatedItems.value.subtotal;
    const pct = parseFloat(form.reconciled_discount_percentage) || 0;
    return subtotal * (pct / 100);
});

const finalTotal = computed(() => {
    return Math.max(0, calculatedItems.value.subtotal - globalDiscountAmount.value);
});

const submitReconciliation = () => {
    // Siapkan data sebelum dikirim
    form.reconciled_subtotal = calculatedItems.value.subtotal;
    form.reconciled_discount_amount = globalDiscountAmount.value;
    form.reconciled_total = finalTotal.value;
    
    // Perbarui field subtotal pada item
    form.items = calculatedItems.value.items.map(i => ({
        ...i,
        subtotal: i.calculated_subtotal,
        discounts: i.discount_percent > 0 ? [{ type: 'percentage', value: i.discount_percent }] : []
    }));

    form.post(route('admin.sales-quotations.reconcile-revision', props.quotation.quotation_id), {
        preserveScroll: true,
        onSuccess: () => {
            emit('cancel'); // Tutup panel setelah berhasil
        }
    });
};

const updateItemDiscount = (index, percent) => {
    form.items[index].discounts = percent > 0 ? [{ type: 'percentage', value: parseFloat(percent) }] : [];
};

</script>

<template>
    <div class="space-y-6">
        <CardWrapper class="border-2 border-indigo-200 dark:border-indigo-800/60 shadow-lg relative overflow-hidden">
            <div class="absolute top-0 left-0 w-full h-1 bg-indigo-500"></div>
            
            <CardSection title="Formulir Rekonsiliasi Penawaran (Counter-Proposal)" :icon="ArrowRightLeft">
                <template #description>
                    Sesuaikan rincian harga, kuantitas, atau item untuk diajukan kembali ke Klien.
                </template>

                <div class="space-y-6">
                    <!-- Tabel Edit Item -->
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                        <table class="w-full text-left text-sm text-gray-600 min-w-[800px]">
                            <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase tracking-wider text-gray-500 border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="p-3 w-10 text-center">No</th>
                                    <th class="p-3">Produk</th>
                                    <th class="p-3 text-center w-32">Kuantitas</th>
                                    <th class="p-3 text-right w-40">Harga Satuan (Rp)</th>
                                    <th class="p-3 text-center w-32">Diskon (%)</th>
                                    <th class="p-3 text-right w-40">Subtotal Baru</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                <tr v-for="(item, index) in calculatedItems.items" :key="item.id">
                                    <td class="p-3 text-center font-medium">{{ index + 1 }}</td>
                                    <td class="p-3 font-bold text-gray-900 dark:text-white">{{ item.product_name }}</td>
                                    <td class="p-3 text-center">
                                        <div class="flex items-center gap-1 bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-700 rounded-md overflow-hidden focus-within:ring-1 focus-within:ring-indigo-500">
                                            <input 
                                                type="number" 
                                                v-model="form.items[index].quantity" 
                                                step="0.01" min="0.01"
                                                class="w-full text-center border-none p-1.5 text-sm focus:ring-0 bg-transparent"
                                            />
                                        </div>
                                    </td>
                                    <td class="p-3">
                                        <div class="flex items-center bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-700 rounded-md overflow-hidden focus-within:ring-1 focus-within:ring-indigo-500">
                                            <input 
                                                type="number" 
                                                v-model="form.items[index].price_per_unit" 
                                                min="0" step="1000"
                                                class="w-full text-right font-mono border-none p-1.5 text-sm focus:ring-0 bg-transparent"
                                            />
                                        </div>
                                    </td>
                                    <td class="p-3 text-center">
                                        <div class="flex items-center bg-white dark:bg-gray-900 border border-gray-300 dark:border-gray-700 rounded-md overflow-hidden focus-within:ring-1 focus-within:ring-indigo-500">
                                            <input 
                                                type="number" 
                                                :value="item.discount_percent"
                                                @input="e => updateItemDiscount(index, e.target.value)"
                                                min="0" max="100" step="0.5"
                                                class="w-full text-center border-none p-1.5 text-sm focus:ring-0 bg-transparent text-emerald-600 font-bold"
                                            />
                                        </div>
                                    </td>
                                    <td class="p-3 text-right font-black font-mono text-gray-900 dark:text-white bg-indigo-50/30 dark:bg-indigo-900/10">
                                        {{ formatCurrency(item.calculated_subtotal) }}
                                    </td>
                                </tr>
                                <tr v-if="form.items.length === 0">
                                    <td colspan="6" class="p-6 text-center text-gray-400 italic">Tidak ada item dalam keranjang rekonsiliasi.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Ringkasan Final -->
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <div>
                            <TextareaInput 
                                v-model="form.admin_notes" 
                                label="Catatan ke Klien (Counter-Proposal)" 
                                placeholder="Jelaskan penyesuaian yang Anda berikan..." 
                                :rows="4" 
                            />
                        </div>

                        <div class="p-4 bg-gray-50/70 dark:bg-gray-800/40 rounded-xl border border-gray-200 dark:border-gray-700 space-y-3">
                            <h4 class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-2 mb-2">
                                <Calculator size="18"/> Simulasi Total Counter-Proposal
                            </h4>
                            
                            <div class="flex justify-between items-center pb-2 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-gray-600 dark:text-gray-400 text-sm">Total Subtotal Item</span>
                                <span class="font-mono font-bold">{{ formatCurrency(calculatedItems.subtotal) }}</span>
                            </div>

                            <div class="flex justify-between items-center py-2">
                                <span class="text-gray-600 dark:text-gray-400 text-sm">Diskon Global (%)</span>
                                <div class="w-24">
                                    <TextInput 
                                        type="number" 
                                        v-model="form.reconciled_discount_percentage" 
                                        min="0" max="100" step="0.1"
                                        class="!py-1 !text-center text-rose-600 font-bold"
                                    />
                                </div>
                            </div>
                            
                            <div class="flex justify-between items-center text-sm text-rose-500 pb-2 border-b border-gray-200 dark:border-gray-700" v-if="globalDiscountAmount > 0">
                                <span>Potongan Diskon Global</span>
                                <span class="font-mono font-bold">- {{ formatCurrency(globalDiscountAmount) }}</span>
                            </div>

                            <div class="flex justify-between items-center pt-2">
                                <span class="font-black text-gray-900 dark:text-white">TOTAL (Sebelum PPN)</span>
                                <span class="text-xl font-black font-mono text-indigo-600 dark:text-indigo-400">{{ formatCurrency(finalTotal) }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <template #footer>
                    <div class="flex justify-end gap-3 w-full border-t border-gray-150 dark:border-gray-800 pt-4">
                        <SecondaryButton label="Batal" @click="emit('cancel')" />
                        <PrimaryButton 
                            @click="submitReconciliation" 
                            :isLoading="form.processing"
                            :disabled="form.items.length === 0"
                            :icon="Send"
                            label="Kirim Counter-Proposal ke Klien"
                            class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md font-bold"
                        />
                    </div>
                </template>
            </CardSection>
        </CardWrapper>
    </div>
</template>
