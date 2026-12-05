<script setup>
import { ref, computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import { Calculator, CheckCircle, Plus, X, ArrowRightLeft } from 'lucide-vue-next';

const props = defineProps({
    changeRequest: Object,
    products: Array,
});

const emit = defineEmits(['cancel']);

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const form = useForm({
    admin_notes: '',
    items: [],
    reconciled_subtotal: 0,
    reconciled_discount_percentage: 0,
    reconciled_discount_amount: 0,
    reconciled_total: 0
});

// Initialize items based on changeRequest and original order
const initForm = () => {
    const origItems = props.changeRequest?.order?.items || [];
    const itemMap = new Map();
    origItems.forEach(item => {
        itemMap.set(item.product_id, {
            product_id: item.product_id,
            product_name: item.product?.product_name,
            product_code: item.product?.product_code,
            unit_name: item.product?.unit?.name || 'Pcs',
            quantity: parseFloat(item.quantity || 0),
            price_per_unit: parseFloat(item.price_per_unit || 0),
            discounts: item.discounts ? [...item.discounts] : [],
            subtotal: parseFloat(item.subtotal || 0)
        });
    });

    (props.changeRequest?.items || []).forEach(reqItem => {
        if (reqItem.action === 'remove') {
            itemMap.delete(reqItem.product_id);
        } else {
            const prod = props.products?.find(p => p.product_id === reqItem.product_id);
            const currentItem = itemMap.get(reqItem.product_id);
            itemMap.set(reqItem.product_id, {
                product_id: reqItem.product_id,
                product_name: reqItem.product?.product_name || prod?.product_name,
                product_code: reqItem.product?.product_code || prod?.product_code,
                unit_name: reqItem.product?.unit?.name || prod?.unit?.name || 'Pcs',
                quantity: parseFloat(reqItem.requested_quantity || 0),
                price_per_unit: parseFloat(reqItem.price_per_unit || 0),
                discounts: currentItem?.discounts ? [...currentItem.discounts] : [],
                subtotal: parseFloat(reqItem.subtotal || 0)
            });
        }
    });

    form.items = Array.from(itemMap.values());
    form.reconciled_discount_percentage = parseFloat(props.changeRequest?.order?.discount_percentage || 0);
    form.reconciled_discount_amount = parseFloat(props.changeRequest?.order?.discount_amount || 0);
};

initForm();

// Calculations
const calcItemDiscount = (item) => {
    const baseTotal = (parseFloat(item.quantity) || 0) * (parseFloat(item.price_per_unit) || 0);
    let runningPrice = baseTotal;
    if (item.discounts && item.discounts.length > 0) {
        item.discounts.forEach(d => {
            const val = parseFloat(d.value) || 0;
            if (val > 0) {
                if (d.type === 'percentage') {
                    runningPrice -= runningPrice * (val / 100);
                } else {
                    runningPrice -= val;
                }
            }
        });
    }
    return baseTotal - Math.max(0, runningPrice);
};

const getRowSubtotal = (item) => {
    const baseTotal = (parseFloat(item.quantity) || 0) * (parseFloat(item.price_per_unit) || 0);
    const disc = calcItemDiscount(item);
    const finalSub = baseTotal - disc;
    item.subtotal = finalSub;
    return finalSub;
};

const addDiscount = (idx) => {
    if (!form.items[idx].discounts) form.items[idx].discounts = [];
    form.items[idx].discounts.push({ type: 'percentage', value: 0 });
};

const removeDiscount = (idx, dIdx) => {
    form.items[idx].discounts.splice(dIdx, 1);
};

watch(() => [form.items, form.reconciled_discount_percentage], () => {
    let rawSubtotal = 0;
    form.items.forEach(p => { rawSubtotal += getRowSubtotal(p); });
    form.reconciled_subtotal = rawSubtotal;

    if (form.reconciled_discount_percentage > 0) {
        form.reconciled_discount_amount = rawSubtotal * (form.reconciled_discount_percentage / 100);
    } else {
        form.reconciled_discount_amount = 0;
    }

    form.reconciled_total = rawSubtotal - form.reconciled_discount_amount;
}, { deep: true, immediate: true });

const submit = () => {
    if (form.processing) return;
    form.post(route('admin.order-change-requests.reconcile', props.changeRequest.request_id), {
        onSuccess: () => {
            emit('cancel');
        }
    });
};
</script>

<template>
    <div class="space-y-6 animate-in fade-in slide-in-from-bottom-4 duration-300">
        <div class="flex items-center justify-between border-b border-indigo-100 dark:border-indigo-900 pb-3">
            <h3 class="text-lg font-black text-indigo-900 dark:text-indigo-300 flex items-center gap-2">
                <ArrowRightLeft :size="20"/> Mode Rekonsiliasi (Counter-Proposal)
            </h3>
            <button @click="emit('cancel')" class="text-gray-500 hover:text-rose-500 transition-colors">
                <X :size="20"/>
            </button>
        </div>

        <div class="overflow-x-auto border border-indigo-200 dark:border-indigo-900/60 rounded-lg">
            <table class="w-full text-left text-sm min-w-[800px]">
                <thead class="bg-indigo-50 dark:bg-indigo-950/30 text-xs uppercase tracking-wider text-indigo-800 dark:text-indigo-300 border-b border-indigo-200 dark:border-indigo-900/60">
                    <tr>
                        <th class="p-3">Produk</th>
                        <th class="p-3 w-32 text-center">Qty</th>
                        <th class="p-3 w-40 text-right">Harga Satuan</th>
                        <th class="p-3 w-56 text-center">Diskon Item</th>
                        <th class="p-3 w-40 text-right font-bold">Subtotal</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                    <tr v-for="(item, idx) in form.items" :key="item.product_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/40">
                        <td class="p-3 align-top">
                            <div class="font-bold text-gray-900 dark:text-white text-sm">{{ item.product_name }}</div>
                            <div class="text-xs font-mono text-gray-500">{{ item.product_code || '-' }}</div>
                        </td>
                        <td class="p-3 align-top">
                            <div class="flex items-center gap-1">
                                <input type="number" step="0.01" min="0.01" v-model="item.quantity" class="w-full text-center text-sm font-mono p-1.5 border border-gray-300 dark:border-gray-700 rounded bg-white dark:bg-gray-900 focus:ring-indigo-500 focus:border-indigo-500"/>
                                <span class="text-xs font-bold text-gray-500">{{ item.unit_name }}</span>
                            </div>
                        </td>
                        <td class="p-3 align-top">
                            <input type="number" step="0.01" min="0" v-model="item.price_per_unit" class="w-full text-right text-sm font-mono p-1.5 border border-gray-300 dark:border-gray-700 rounded bg-white dark:bg-gray-900 focus:ring-indigo-500 focus:border-indigo-500"/>
                        </td>
                        <td class="p-3 align-top">
                            <div class="space-y-2">
                                <div v-for="(d, dIdx) in item.discounts" :key="dIdx" class="flex items-center gap-1">
                                    <input type="number" step="0.01" min="0" v-model="d.value" class="w-16 text-center text-xs font-mono p-1 border rounded" />
                                    <select v-model="d.type" class="w-16 text-xs p-1 border rounded text-center font-bold">
                                        <option value="percentage">%</option>
                                        <option value="nominal">Rp</option>
                                    </select>
                                    <button type="button" @click="removeDiscount(idx, dIdx)" class="text-rose-500 hover:bg-rose-50 p-1 rounded"><X size="14"/></button>
                                </div>
                                <button type="button" @click="addDiscount(idx)" class="w-full text-[10px] font-bold text-indigo-600 bg-indigo-50 border border-indigo-200 rounded py-1 flex items-center justify-center gap-1 hover:bg-indigo-100 transition-colors">
                                    <Plus size="12"/> Tambah Diskon
                                </button>
                            </div>
                        </td>
                        <td class="p-3 align-top text-right font-black font-mono text-gray-900 dark:text-white pt-5">
                            {{ formatCurrency(item.subtotal) }}
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="flex flex-col md:flex-row gap-6">
            <div class="flex-1 space-y-4">
                <TextareaInput 
                    v-model="form.admin_notes" 
                    label="Catatan & Alasan Rekonsiliasi untuk Klien" 
                    placeholder="Jelaskan penyesuaian yang Anda buat (contoh: harga disesuaikan karena diskon tidak berlaku untuk qty ini)..." 
                    :rows="4" 
                    required
                />
            </div>
            
            <div class="w-full md:w-1/3 bg-gray-50 dark:bg-gray-800/40 p-4 rounded-md border border-gray-200 dark:border-gray-700 shadow-2xs space-y-3">
                <h4 class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-2 mb-4 border-b border-gray-200 dark:border-gray-700 pb-2">
                    <Calculator size="18"/> Ringkasan Final
                </h4>
                
                <div class="flex justify-between items-center text-sm">
                    <span class="text-gray-600 dark:text-gray-400">Subtotal Item</span>
                    <span class="font-mono font-bold">{{ formatCurrency(form.reconciled_subtotal) }}</span>
                </div>
                
                <div class="flex justify-between items-center text-sm pt-2">
                    <span class="text-gray-600 dark:text-gray-400 flex flex-col">
                        Diskon Global (%)
                        <input type="number" step="0.01" min="0" max="100" v-model="form.reconciled_discount_percentage" class="w-20 mt-1 text-center text-xs font-mono p-1 border border-gray-300 dark:border-gray-700 rounded bg-white dark:bg-gray-900" />
                    </span>
                    <span class="font-mono text-rose-500 font-bold">- {{ formatCurrency(form.reconciled_discount_amount) }}</span>
                </div>

                <div class="pt-4 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
                    <span class="font-black text-gray-900 dark:text-white">TOTAL</span>
                    <span class="text-xl font-black font-mono text-indigo-600 dark:text-indigo-400">{{ formatCurrency(form.reconciled_total) }}</span>
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
            <SecondaryButton label="Batal" @click="emit('cancel')" />
            <PrimaryButton 
                label="Kirim Proposal ke Klien" 
                :icon="CheckCircle" 
                @click="submit" 
                :isLoading="form.processing" 
                class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600" 
            />
        </div>
    </div>
</template>
