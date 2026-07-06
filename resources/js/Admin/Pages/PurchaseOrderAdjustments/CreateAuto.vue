<script setup>
import { ref, computed, watch } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';

// Layout & UI Components
// IMPORT MODAL
import Modal from '@/Components/UI/Modal.vue';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';

// Form Components
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';

import InputNumber from 'primevue/inputnumber';
import Divider from 'primevue/divider';

import {
    Save, Package, FileText, Calculator, Truck, Landmark,
    Plus, Trash2, AlertCircle, CircleDollarSign,
    ChevronDown, ChevronUp, Settings2, MinusCircle,
    Contact, User, MapPin, CreditCard, Zap, AlertTriangle, Store
} from 'lucide-vue-next';

const props = defineProps({
    purchaseOrder: Object,
    suppliers: Array,
    products: Array,
    users: Array,
    taxes: Array,
    currencies: Array
});

// Helper: Konversi Desimal ke Pecahan untuk DPP Custom
const decimalToFraction = (decimalValue) => {
    if (!decimalValue) return '';
    const dec = parseFloat(decimalValue);
    if (isNaN(dec)) return decimalValue;
    
    const tolerance = 1.0E-6;
    let h1 = 1, h2 = 0, k1 = 0, k2 = 1;
    let b = dec;
    
    do {
        let a = Math.floor(b);
        let aux = h1; h1 = a * h1 + h2; h2 = aux;
        aux = k1; k1 = a * k1 + k2; k2 = aux;
        b = 1 / (b - a);
    } while (Math.abs(dec - h1 / k1) > tolerance);

    if (k1 > 1 && k1 <= 1000) {
        return `${h1}/${k1}`;
    }
    return dec.toString();
};

const form = useForm({
    supplier_id: props.purchaseOrder.supplier_id,
    supplier_invoice_number: props.purchaseOrder.supplier_invoice_number || '',
    order_date: new Date(props.purchaseOrder.order_date),
    due_date: props.purchaseOrder.due_date ? new Date(props.purchaseOrder.due_date) : null,
    requester_employee_id: props.purchaseOrder.requester_employee_id,
    notes: '', // Wajib diisi untuk alasan revisi
    products: props.purchaseOrder.items.map(item => ({
        product_id: item.product_id,
        quantity: item.quantity,
        price_per_unit: item.price_per_unit,
        discounts: item.discounts.map(d => d.percentage),
        update_master_price: false,
        selected: false
    })),
    // Additional costs dipertahankan untuk referensi UI
    additional_costs: (props.purchaseOrder.additionalCosts || props.purchaseOrder.additional_costs) ? (props.purchaseOrder.additionalCosts || props.purchaseOrder.additional_costs).map(cost => ({
        description: cost.description,
        amount: cost.amount
    })) : [],
    apply_disc_fee: props.purchaseOrder.apply_disc_fee === 1 || props.purchaseOrder.apply_disc_fee === true,
    disc_fee_percent: props.purchaseOrder.disc_fee_percent ? parseFloat(props.purchaseOrder.disc_fee_percent) : null,
    disc_fee_amount: props.purchaseOrder.disc_fee_amount ? parseFloat(props.purchaseOrder.disc_fee_amount) : null,
    apply_rounding_discount: props.purchaseOrder.apply_rounding_discount === 1 || props.purchaseOrder.apply_rounding_discount === true,
    rounding_discount_amount: props.purchaseOrder.rounding_discount_amount ? parseFloat(props.purchaseOrder.rounding_discount_amount) : null,
    use_custom_dpp_factor: props.purchaseOrder.use_custom_dpp_factor === 1 || props.purchaseOrder.use_custom_dpp_factor === true,
    custom_dpp_factor: props.purchaseOrder.custom_dpp_factor ? parseFloat(props.purchaseOrder.custom_dpp_factor) : (11/12),
    tax_id: props.purchaseOrder.tax_id,
    currency_code: props.purchaseOrder.currency_code || 'IDR',
    exchange_rate: props.purchaseOrder.exchange_rate || 1,
    document_notes: props.purchaseOrder.notes || '',
});

// Mesin Pemecah Pecahan DPP
const customDppFactorStr = ref(decimalToFraction(props.purchaseOrder.custom_dpp_factor) || '11/12');

watch(customDppFactorStr, (val) => {
    if (!val) return;
    let parsedVal = 0;
    if (val.includes('/')) {
        const parts = val.split('/');
        const num = parseFloat(parts[0]);
        const den = parseFloat(parts[1]);
        if (!isNaN(num) && !isNaN(den) && den !== 0) {
            parsedVal = num / den;
        }
    } else {
        parsedVal = parseFloat(val.replace(',', '.'));
    }
    
    if (!isNaN(parsedVal)) {
        form.custom_dpp_factor = parsedVal;
    }
}, { immediate: true });

const selectedSupplier = computed(() => {
    return props.purchaseOrder.supplier; // Supplier dikunci pada mode revisi
});

const supplierOptions = computed(() => props.suppliers ? props.suppliers.map(s => ({ label: `[${s.supplier_code}] ${s.supplier_name}`, value: s.supplier_id })) : []);

const productOptions = computed(() =>
    props.products.map(p => ({ label: `[${p.product_code || '-'}] ${p.product_name}`, value: p.product_id }))
);

const userOptions = computed(() => [
    { label: '— Sistem Default —', value: null },
    ...props.users.map(u => ({ label: u.full_name, value: u.user_id }))
]);

const taxOptions = computed(() => [
    { label: '— Tanpa Pajak (Non-PKP) —', value: null },
    ...props.taxes.map(t => ({ label: `${t.name} (${t.rate}%)`, value: t.id }))
]);

const currencyOptions = computed(() => props.currencies ? props.currencies.map(c => ({ label: `${c.code} - ${c.name}`, value: c.code })) : []);

const addProduct = () => {
    form.products.push({
        product_id: null, quantity: 1, price_per_unit: 0, discounts: [], update_master_price: false, selected: false
    });
};

const removeProduct = (index) => form.products.splice(index, 1);
const addDiscount = (productIndex) => form.products[productIndex].discounts.push(0);
const removeDiscount = (productIndex, discountIndex) => form.products[productIndex].discounts.splice(discountIndex, 1);

const onProductSelect = (index) => {
    const selectedId = form.products[index].product_id;
    if (!selectedId) return;
    const product = props.products.find(p => p.product_id === selectedId);
    if (product) {
        const basePrice = product.purchase_price || product.stocks?.[0]?.purchase_price || 0;
        form.products[index].price_per_unit = parseFloat((basePrice / (form.exchange_rate || 1)).toFixed(6));
    }
};

const addAdditionalCost = () => form.additional_costs.push({ description: '', amount: 0 });
const removeAdditionalCost = (index) => form.additional_costs.splice(index, 1);

// Bulk Discount Pintar
const selectAllItems = ref(false);
const bulkDiscountInput = ref('');

const toggleSelectAll = () => {
    form.products.forEach(item => item.selected = selectAllItems.value);
};

const applyBulkDiscount = () => {
    if (!bulkDiscountInput.value) return;
    
    const hasSelected = form.products.some(item => item.selected);
    const parsedDiscounts = String(bulkDiscountInput.value).split('+').map(d => parseFloat(d.trim())).filter(d => !isNaN(d) && d > 0);
    
    form.products.forEach(item => {
        if (!hasSelected || item.selected) {
            item.discounts = [...parsedDiscounts];
        }
    });

    bulkDiscountInput.value = '';
    selectAllItems.value = false;
    form.products.forEach(item => item.selected = false);
};

// Kalkulator
const showAdvanced = ref(false);

const getItemFinalPrice = (item) => {
    let price = item.price_per_unit || 0;
    if (item.discounts && item.discounts.length > 0) {
        item.discounts.forEach(disc => {
            if (disc > 0) price *= (1 - disc / 100);
        });
    }
    return price;
};

const roundCurrency = (val) => {
    return form.currency_code === 'IDR' ? Math.round(val) : Number(parseFloat(val).toFixed(2));
};

const getItemSubtotal = (item) => roundCurrency((item.quantity || 0) * getItemFinalPrice(item));

const calcSubtotal = computed(() => roundCurrency(form.products.reduce((sum, item) => sum + getItemSubtotal(item), 0)));
const calcAdditionalCostsTotal = computed(() => roundCurrency(form.additional_costs.reduce((sum, c) => sum + (c.amount || 0), 0)));

const calcDiscFeeAmount = computed(() => {
    if (!form.apply_disc_fee) return 0;
    if (form.disc_fee_percent > 0) return roundCurrency(calcSubtotal.value * (form.disc_fee_percent / 100));
    return roundCurrency(form.disc_fee_amount || 0);
});

const calcRoundingDiscount = computed(() => form.apply_rounding_discount ? roundCurrency(form.rounding_discount_amount || 0) : 0);
const calcTaxableBase = computed(() => Math.max(0, calcSubtotal.value - calcDiscFeeAmount.value - calcRoundingDiscount.value));

const selectedTaxRate = computed(() => {
    if (!form.tax_id) return 0;
    const tax = props.taxes.find(t => t.id === form.tax_id);
    return tax ? parseFloat(tax.rate) : 0;
});

const calcDpp = computed(() => {
    if (form.use_custom_dpp_factor && form.custom_dpp_factor > 0) {
        return roundCurrency(calcTaxableBase.value * form.custom_dpp_factor);
    }
    return calcTaxableBase.value;
});

const calcPpn = computed(() => roundCurrency(calcDpp.value * (selectedTaxRate.value / 100)));
const calcGrandTotal = computed(() => calcTaxableBase.value + calcPpn.value + calcAdditionalCostsTotal.value);

// Kalkulator Delta (Selisih Revision)
const diffAmount = computed(() => {
    return calcGrandTotal.value - props.purchaseOrder.grand_total;
});
const baseDiffAmount = computed(() => {
    const oldBase = props.purchaseOrder.grand_total * (props.purchaseOrder.exchange_rate || 1);
    const newBase = calcGrandTotal.value * (form.exchange_rate || 1);
    return newBase - oldBase;
});

watch(() => form.currency_code, (newVal) => {
    if (newVal === 'IDR') {
        form.exchange_rate = 1;
    } else {
        const curr = props.currencies?.find(c => c.code === newVal);
        if (curr) {
            form.exchange_rate = parseFloat(curr.exchange_rate) || 1;
        }
    }
});

watch(() => form.exchange_rate, (newRate, oldRate) => {
    if (!newRate || !oldRate || newRate === oldRate) return;
    if (form.products) {
        form.products.forEach(item => {
            if (item.price_per_unit > 0) {
                const baseIdr = item.price_per_unit * oldRate;
                item.price_per_unit = parseFloat((baseIdr / newRate).toFixed(6));
            }
        });
    }
});



const formatCurrencyCode = (val, currencyCode = 'IDR') => {
    const isBase = currencyCode === 'IDR';
    return new Intl.NumberFormat('id-ID', { 
        style: 'currency', 
        currency: currencyCode, 
        minimumFractionDigits: isBase ? 0 : 2,
        maximumFractionDigits: isBase ? 0 : 2
    }).format(val || 0);
};
const formatCurrency = (val) => formatCurrencyCode(val, form.currency_code || 'IDR');

const showConfirmModal = ref(false);

const requestSubmit = () => {
    form.clearErrors();
    let hasError = false;

    if (form.products.length === 0 || !form.products.some(p => p.product_id)) {
        alert('Mohon tambahkan minimal 1 barang pada pesanan.');
        hasError = true;
    }
    
    if (!form.notes || form.notes.length < 5) {
        form.setError('notes', 'Alasan Revisi / Koreksi wajib diisi minimal 5 karakter!');
        hasError = true;
    }

    if (hasError) return;

    showConfirmModal.value = true;
};

const confirmSubmit = () => {
    showConfirmModal.value = false;
    
    const toLocalDate = (dateVal) => {
        if (!dateVal) return null;
        const d = new Date(dateVal);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    form.transform((data) => ({
        ...data,
        order_date: toLocalDate(data.order_date),
        due_date: toLocalDate(data.due_date),
        products: data.products.filter(p => p.product_id) 
    })).post(route('admin.purchase-order-adjustments.store.auto', props.purchaseOrder.po_id));
};
</script>

<template>
    <Head :title="`Revisi PO: ${purchaseOrder.po_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Revisi Dokumen & Fisik: ${purchaseOrder.po_number}`" subtitle="Koreksi data fisik untuk menyesuaikan ulang stok persediaan dan jurnal akuntansi.">
            <BackButton :href="route('admin.purchase-order-adjustments.index')" />
        </PageHeader>

        <div class="bg-amber-50 dark:bg-amber-900/20 border-l-4 border-amber-500 p-4 rounded-r-xl mb-6 shadow-sm flex items-start gap-3">
            <AlertTriangle class="text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
            <div>
                <h4 class="font-bold text-amber-800 dark:text-amber-300">Peringatan Mode Revisi Otomatis</h4>
                <p class="text-xs text-amber-700 dark:text-amber-400 mt-0.5 leading-relaxed">
                    Anda sedang mengubah sejarah dokumen (Human Error Correction). Mengubah jumlah barang akan menarik ulang stok fisik dari gudang, dan mengubah harga akan menghitung ulang HPP (Landed Cost). Pastikan alasan revisi Anda dapat dipertanggungjawabkan kepada auditor.
                </p>
            </div>
        </div>

        <form @submit.prevent="requestSubmit" class="w-full pb-20 space-y-6">

            <CardWrapper>
                <CardSection title="Informasi Dokumen & Revisi" :icon="FileText">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 items-start">
                        <SelectInput v-model="form.supplier_id" :options="supplierOptions" label="Vendor (Terkunci)" required disabled />
                        <TextInput v-model="form.supplier_invoice_number" label="No. Faktur / Nota Vendor" placeholder="Cth: E5703" :errorMessage="form.errors.supplier_invoice_number" />
                        <DateInput v-model="form.order_date" label="Tanggal Pesan *" required :errorMessage="form.errors.order_date" />
                        <DateInput v-model="form.due_date" label="Jatuh Tempo" :errorMessage="form.errors.due_date" />
                        <SelectInput v-model="form.requester_employee_id" :options="userOptions" label="Diminta Oleh" placeholder="Sistem Default" :errorMessage="form.errors.requester_employee_id" />
                        <div class="grid grid-cols-2 gap-2 col-span-1 lg:col-span-2">
                            <SelectInput 
                                v-model="form.currency_code" 
                                :options="currencyOptions" 
                                label="Mata Uang *" 
                                required 
                                :errorMessage="form.errors.currency_code" 
                            />
                            <TextInput 
                                type="number" 
                                step="0.000001" 
                                v-model="form.exchange_rate" 
                                label="Kurs Mata Uang" 
                                required 
                                :errorMessage="form.errors.exchange_rate" 
                            />
                        </div>
                    </div>
                </CardSection>

                <div v-if="selectedSupplier" class="p-6 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 rounded-b-xl">
                    <div class="p-4 bg-purple-50 dark:bg-purple-900/10 rounded-lg border border-purple-200 dark:border-purple-800 shadow-sm text-sm">
                        <p class="text-purple-600 dark:text-purple-400 text-[10px] font-bold uppercase tracking-widest mb-3 flex items-center gap-1.5">
                            <Contact :size="14" /> Info Vendor (Terkunci)
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <p class="font-bold text-gray-800 dark:text-gray-200 flex items-start gap-2">
                                <Store class="text-gray-400 shrink-0" :size="18" /> 
                                <span>{{ selectedSupplier.supplier_name }} <br><span class="text-gray-500 text-xs font-mono">{{ selectedSupplier.supplier_code }}</span></span>
                            </p>
                            <p class="font-medium text-gray-800 dark:text-gray-200 flex items-start gap-2">
                                <User class="text-gray-400 shrink-0" :size="18" /> 
                                <span>{{ selectedSupplier.person_in_charge || 'Tidak ada PIC' }} <br><span class="text-gray-500 text-xs">{{ selectedSupplier.phone_number || '-' }}</span></span>
                            </p>
                            <p class="text-gray-600 dark:text-gray-400 flex items-start gap-2 text-xs leading-snug">
                                <CreditCard class="text-gray-400 shrink-0" :size="18" /> 
                                <span class="font-mono mt-0.5">NPWP: {{ selectedSupplier.npwp || '-' }}</span>
                            </p>
                            <p class="text-gray-600 dark:text-gray-400 flex items-start gap-2 text-xs leading-snug border-l-2 border-purple-200 dark:border-purple-800 pl-3">
                                <Landmark class="text-gray-400 shrink-0" :size="18" /> 
                                <span>{{ selectedSupplier.bank_name || 'Bank -' }} <br><span class="font-mono">{{ selectedSupplier.account_number || '-' }}</span></span>
                            </p>
                        </div>
                    </div>
                </div>
            </CardWrapper>

            <CardWrapper>
                <CardSection title="Rincian Item Barang" :icon="Package">
                    
                    <div class="flex flex-col sm:flex-row items-center gap-3 mb-4 bg-white dark:bg-gray-800 p-3 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 flex items-center gap-1 w-full sm:w-auto">
                            <Zap class="text-blue-500" :size="14" /> Bulk Diskon Bertingkat:
                        </span>
                        <div class="flex gap-2 w-full sm:w-auto">
                            <TextInput v-model="bulkDiscountInput" placeholder="Cth: 10+5" class="w-full sm:w-32" />
                            <SecondaryButton type="button" @click="applyBulkDiscount" label="Terapkan" class="shrink-0" title="Terapkan ke yang dicentang (atau Semua jika tidak ada yang dicentang)" />
                        </div>
                    </div>

                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg custom-scrollbar hidden md:block">
                        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400">
                            <thead class="text-[11px] text-gray-700 uppercase bg-gray-100 dark:bg-gray-800 dark:text-gray-300 whitespace-nowrap">
                                <tr>
                                    <th class="px-3 py-3 border-b dark:border-gray-700 w-10 text-center">
                                        <input type="checkbox" v-model="selectAllItems" @change="toggleSelectAll" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    </th>
                                    <th class="px-3 py-3 border-b dark:border-gray-700 min-w-[280px]">Pilih Produk</th>
                                    <th class="px-3 py-3 border-b dark:border-gray-700 text-center w-32">Kuantitas</th>
                                    <th class="px-3 py-3 border-b dark:border-gray-700 w-44">Harga / Unit</th>
                                    <th class="px-3 py-3 border-b dark:border-gray-700 min-w-[200px]">Diskon Bertingkat</th>
                                    <th class="px-3 py-3 border-b dark:border-gray-700 text-right w-40">Subtotal</th>
                                    <th class="px-3 py-3 border-b dark:border-gray-700 text-center w-16"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, index) in form.products" :key="index" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30 transition-colors align-top">
                                    <td class="px-3 py-4 text-center">
                                        <input type="checkbox" v-model="item.selected" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    </td>
                                    <td class="px-3 py-3 max-w-[280px]">
                                        <SelectInput
                                            v-model="item.product_id"
                                            :options="productOptions"
                                            placeholder="Cari katalog..."
                                            @update:modelValue="onProductSelect(index)"
                                            :errorMessage="form.errors[`products.${index}.product_id`]"
                                            :pt="{ label: { class: 'truncate whitespace-nowrap' } }"
                                        />
                                        <div class="mt-2 pl-1">
                                            <CheckboxInput v-model="item.update_master_price" label="Update Harga Modal" />
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 bg-gray-50/30 dark:bg-gray-800/10 border-x border-gray-100 dark:border-gray-800">
                                        <InputNumber v-model="item.quantity" :min="0" :minFractionDigits="0" :maxFractionDigits="2" fluid placeholder="0"
                                            :invalid="!!form.errors[`products.${index}.quantity`]"
                                            :pt="{ pcInputText: { root: { class: '!text-center' } } }" />
                                    </td>
                                    <td class="px-3 py-3">
                                        <CurrencyInput v-model="item.price_per_unit" :errorMessage="form.errors[`products.${index}.price_per_unit`]" />
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="flex flex-wrap gap-1.5 items-center">
                                            <div v-for="(disc, dIdx) in item.discounts" :key="dIdx" class="flex items-center gap-0.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
                                                <InputNumber v-model="item.discounts[dIdx]" :min="0" :max="100" suffix="%" :minFractionDigits="0" :maxFractionDigits="2"
                                                    :pt="{ pcInputText: { root: { class: '!w-16 !text-xs !py-1.5 !px-2 !text-center' } } }" />
                                                <button type="button" @click="removeDiscount(index, dIdx)" class="p-1 text-red-400 hover:text-red-600 transition-colors pr-1.5">
                                                    <MinusCircle :size="14" />
                                                </button>
                                            </div>
                                            <button type="button" @click="addDiscount(index)" class="h-8 px-2 text-[10px] font-bold text-blue-600 hover:text-blue-800 border border-dashed border-blue-300 rounded-lg flex items-center gap-1 transition-colors">
                                                <Plus :size="10" /> Disc
                                            </button>
                                        </div>
                                        <p v-if="item.discounts.length > 0" class="text-[10px] text-blue-500 mt-1.5 font-semibold">
                                            Netto: {{ formatCurrency(getItemFinalPrice(item)) }}/unit
                                        </p>
                                    </td>
                                    <td class="px-3 py-4 text-right">
                                        <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(getItemSubtotal(item)) }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <TableActionButton :icon="Trash2" severity="danger" @click="removeProduct(index)" title="Hapus Baris" />
                                    </td>
                                </tr>

                                <tr v-if="form.products.length === 0">
                                    <td colspan="7" class="py-12 text-center opacity-50">
                                        <Package :size="48" class="mx-auto mb-3 text-gray-400" />
                                        <p class="text-sm font-bold text-gray-600">Form Kosong</p>
                                    </td>
                                </tr>

                                <tr v-if="form.products.length > 0" class="bg-gray-50 dark:bg-gray-800/50 font-bold">
                                    <td colspan="5" class="px-3 py-3 text-right text-sm text-gray-700 dark:text-gray-300 uppercase tracking-wider">Subtotal Pembelian</td>
                                    <td class="px-3 py-3 text-right text-sm text-blue-600 dark:text-blue-400 whitespace-nowrap">{{ formatCurrency(calcSubtotal) }}</td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="space-y-4 md:hidden mt-4">
                        <div v-for="(item, index) in form.products" :key="index" class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50 dark:bg-gray-800/30 overflow-hidden w-full">
                            
                            <div class="flex justify-between items-center mb-3">
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" v-model="item.selected" class="rounded border-gray-300 text-blue-600">
                                    <span class="text-xs font-bold text-gray-500 uppercase tracking-widest">Item #{{ index + 1 }}</span>
                                </div>
                                <button type="button" @click="removeProduct(index)" class="text-red-500 p-1 bg-red-50 dark:bg-red-900/30 rounded-lg"><Trash2 :size="16"/></button>
                            </div>
                            
                            <div class="space-y-4">
                                <div class="w-full min-w-0">
                                    <SelectInput 
                                        v-model="item.product_id" 
                                        :options="productOptions" 
                                        placeholder="Cari..." 
                                        @update:modelValue="onProductSelect(index)" 
                                        :pt="{ label: { class: 'truncate whitespace-nowrap' } }"
                                    />
                                </div>
                                
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="text-[10px] font-bold text-gray-500 uppercase mb-1 block">Qty</label>
                                        <InputNumber v-model="item.quantity" :min="0" fluid :pt="{ pcInputText: { root: { class: '!text-center' } } }" />
                                    </div>
                                    <div>
                                        <label class="text-[10px] font-bold text-gray-500 uppercase mb-1 block">Harga/Unit</label>
                                        <InputNumber v-model="item.price_per_unit" mode="decimal" locale="id-ID" fluid />
                                    </div>
                                </div>
                                
                                <div class="bg-white dark:bg-gray-900 p-2.5 rounded-lg border border-gray-200 dark:border-gray-700">
                                    <div class="flex justify-between items-center mb-2">
                                        <span class="text-[10px] font-bold text-gray-500">DISKON BERTINGKAT</span>
                                        <button type="button" @click="addDiscount(index)" class="text-[10px] text-blue-600 font-bold flex items-center"><Plus :size="12"/> Tambah</button>
                                    </div>
                                    <div class="flex flex-wrap gap-2">
                                        <div v-for="(disc, dIdx) in item.discounts" :key="dIdx" class="flex items-center gap-0.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
                                            <InputNumber v-model="item.discounts[dIdx]" :min="0" :max="100" suffix="%" :minFractionDigits="0" :maxFractionDigits="2" :pt="{ pcInputText: { root: { class: '!w-16 !text-xs !py-1.5 !px-2 !text-center' } } }"/>
                                            <button type="button" @click="removeDiscount(index, dIdx)" class="p-1 text-red-400 hover:text-red-600 transition-colors pr-1.5"><MinusCircle :size="14"/></button>
                                        </div>
                                    </div>
                                    <p v-if="item.discounts.length > 0" class="text-[10px] text-blue-500 mt-2 font-bold">Harga Netto: {{ formatCurrency(getItemFinalPrice(item)) }}</p>
                                </div>

                                <div class="pt-3 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center font-bold">
                                    <span class="text-xs text-gray-500 uppercase">Subtotal</span>
                                    <span class="text-lg text-gray-900 dark:text-white">{{ formatCurrency(getItemSubtotal(item)) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-start">
                        <SecondaryButton :icon="Plus" label="Tambah Baris Produk" @click="addProduct" type="button" class="!border-dashed !border-gray-300 dark:!border-gray-600 hover:!border-blue-400 hover:!text-blue-600" />
                    </div>

                </CardSection>
            </CardWrapper>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                
                <div class="space-y-6 flex flex-col">
                    <CardWrapper>
                        <CardSection>
                            <template #title>
                                <div class="flex items-center justify-between w-full">
                                    <h3 class="font-semibold text-gray-700 dark:text-gray-300 flex items-center gap-2">
                                        <Truck :size="18" class="text-gray-400" /> Biaya Tambahan
                                    </h3>
                                    <button type="button" @click="addAdditionalCost" class="text-[11px] font-bold text-blue-600 hover:text-blue-800 bg-blue-50 px-2 py-1 rounded border border-blue-200 flex items-center gap-1 dark:bg-blue-900/30 dark:border-blue-800 dark:text-blue-400 transition-colors">
                                        <Plus :size="12" /> Tambah
                                    </button>
                                </div>
                            </template>
                            <div v-if="form.additional_costs.length === 0" class="text-center py-6 text-xs text-gray-400 italic bg-gray-50 dark:bg-gray-800/30 rounded-lg border border-dashed border-gray-200 dark:border-gray-700">
                                Belum ada biaya tambahan. Klik tombol "Tambah" di atas untuk menambah ongkir/lainnya.
                            </div>
                            <div v-else class="space-y-3">
                                <div v-for="(cost, cIdx) in form.additional_costs" :key="cIdx" class="flex items-start gap-3">
                                    <div class="flex-1">
                                        <TextInput v-model="cost.description" placeholder="Deskripsi (Cth: Ongkir)" :errorMessage="form.errors[`additional_costs.${cIdx}.description`]" />
                                    </div>
                                    <div class="w-1/2 sm:w-2/5">
                                        <CurrencyInput v-model="cost.amount" placeholder="0" :errorMessage="form.errors[`additional_costs.${cIdx}.amount`]" />
                                    </div>
                                    <TableActionButton :icon="MinusCircle" severity="danger" @click="removeAdditionalCost(cIdx)" class="mt-0.5 shrink-0" />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Catatan Dokumen PO (Dicetak di PDF)" :icon="FileText">
                            <TextareaInput 
                                v-model="form.document_notes" 
                                placeholder="Masukkan catatan atau keterangan tambahan untuk dicetak pada dokumen Purchase Order..." 
                                :rows="3" 
                                :errorMessage="form.errors.document_notes" 
                            />
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper class="flex-1 flex flex-col">
                        <CardSection title="Alasan Revisi / Koreksi (Wajib)" :icon="FileText" class="flex-1 flex flex-col">
                            <TextareaInput 
                                v-model="form.notes" 
                                placeholder="Contoh: Koreksi typo kuantitas input dari 10 menjadi 8..." 
                                class="flex-1" 
                                :rows="4" 
                                :errorMessage="form.errors.notes" 
                                required
                            />
                            <p class="text-[10px] text-gray-500 mt-2">Alasan ini akan tercatat permanen di Buku Besar (Ledger) Akuntansi sebagai Jurnal Adjustment.</p>
                        </CardSection>
                    </CardWrapper>
                </div>

                <CardWrapper class="h-fit">
                    <CardSection title="Kalkulasi Akhir Revisi" :icon="Calculator" class="bg-gray-50/50 dark:bg-gray-800/30">
                        <div class="space-y-4">
                            
                            <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400">
                                <span>Subtotal Items ({{ form.products.length }} baris)</span>
                                <span class="font-semibold text-gray-900 dark:text-white">{{ formatCurrency(calcSubtotal) }}</span>
                            </div>

                            <Divider class="!my-2" />

                            <div class="flex flex-col gap-2">
                                <CheckboxInput v-model="form.apply_disc_fee" label="Terapkan Diskon / Potongan Dokumen" />
                                <div v-if="form.apply_disc_fee" class="flex items-center gap-3 pl-6 border-l-2 border-red-200 dark:border-red-800">
                                    <div class="w-1/3">
                                        <InputNumber v-model="form.disc_fee_percent" :min="0" :max="100" suffix=" %" :minFractionDigits="0" :maxFractionDigits="2" placeholder="0%" fluid />
                                    </div>
                                    <span class="text-xs text-gray-400 font-bold">ATAU</span>
                                    <div class="flex-1">
                                        <CurrencyInput v-model="form.disc_fee_amount" />
                                    </div>
                                </div>
                                <div v-if="calcDiscFeeAmount > 0" class="flex justify-end text-sm text-red-500 font-bold">
                                    - {{ formatCurrency(calcDiscFeeAmount) }}
                                </div>
                            </div>

                            <div class="flex flex-col gap-2">
                                <CheckboxInput v-model="form.apply_rounding_discount" label="Terapkan Pembulatan Harga" />
                                <div v-if="form.apply_rounding_discount" class="flex items-center justify-end pl-6 border-l-2 border-orange-200 dark:border-orange-800">
                                    <div class="w-1/2">
                                        <CurrencyInput v-model="form.rounding_discount_amount" />
                                    </div>
                                </div>
                                <div v-if="calcRoundingDiscount > 0" class="flex justify-end text-sm text-red-500 font-bold">
                                    - {{ formatCurrency(calcRoundingDiscount) }}
                                </div>
                            </div>

                            <Divider class="!my-2" />

                            <div class="flex justify-between text-sm">
                                <span class="text-gray-500">Nilai Bersih (Taxable Base)</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(calcTaxableBase) }}</span>
                            </div>

                            <div class="space-y-3 pt-2">
                                <SelectInput v-model="form.tax_id" :options="taxOptions" placeholder="-- Set Pajak --" :errorMessage="form.errors.tax_id" />
                                
                                <div v-if="form.tax_id" class="p-3 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg">
                                    <div class="flex justify-between text-sm mb-3">
                                        <span class="text-gray-500">DPP</span>
                                        <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(calcDpp) }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-500">PPN ({{ selectedTaxRate }}%)</span>
                                        <span class="font-bold text-indigo-600 dark:text-indigo-400">+ {{ formatCurrency(calcPpn) }}</span>
                                    </div>
                                    
                                    <div class="mt-3 pt-3 border-t border-dashed border-gray-200 dark:border-gray-700">
                                        <button type="button" @click="showAdvanced = !showAdvanced" class="flex items-center gap-1 text-[10px] font-bold text-blue-600 uppercase tracking-wider mb-2">
                                            <Settings2 :size="12" /> Atur Rasio DPP <ChevronDown v-if="!showAdvanced" :size="12" /> <ChevronUp v-else :size="12"/>
                                        </button>
                                        <div v-if="showAdvanced">
                                            <CheckboxInput v-model="form.use_custom_dpp_factor" label="Override Faktor DPP (Cth: 11/12)" class="mb-2" />
                                            
                                            <div v-if="form.use_custom_dpp_factor" class="flex flex-col gap-1 mt-2">
                                                <TextInput v-model="customDppFactorStr" placeholder="Ketik pecahan (11/12) atau desimal" class="!font-mono !text-sm" />
                                                <div class="text-[10px] text-gray-500 font-mono italic text-right">
                                                    Nilai Desimal Disimpan: <strong class="text-blue-600 dark:text-blue-400">{{ Number(form.custom_dpp_factor).toFixed(8) }}</strong>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-if="calcAdditionalCostsTotal > 0" class="flex justify-between text-sm pt-2">
                                <span class="text-gray-500">Biaya Tambahan</span>
                                <span class="font-bold text-blue-600 dark:text-blue-400">+ {{ formatCurrency(calcAdditionalCostsTotal) }}</span>
                            </div>

                        </div>
                    </CardSection>

                    <div class="p-6 bg-white dark:bg-gray-900 border-t-2 border-gray-900 dark:border-gray-500 rounded-b-xl space-y-4">
                        <div class="flex justify-between items-center">
                            <span class="text-base font-black text-gray-900 dark:text-white uppercase tracking-widest">Grand Total (Valas)</span>
                            <span class="text-3xl font-black text-blue-600 dark:text-blue-500">{{ formatCurrency(calcGrandTotal) }}</span>
                        </div>
                        <div class="flex justify-between items-center mt-2 mb-4 border-b border-gray-200 dark:border-gray-700 pb-3">
                            <span class="text-xs font-bold text-gray-500 uppercase">Grand Total (IDR / Base)</span>
                            <span class="text-lg font-bold text-gray-700 dark:text-gray-300">{{ formatCurrencyCode(calcGrandTotal * (form.exchange_rate || 1), 'IDR') }}</span>
                        </div>
                        
                        <div class="p-3 rounded-lg border flex items-center justify-between text-xs" :class="baseDiffAmount === 0 ? 'bg-gray-50 border-gray-200' : (baseDiffAmount > 0 ? 'bg-red-50 border-red-200 text-red-700' : 'bg-green-50 border-green-200 text-green-700')">
                            <span class="font-bold uppercase tracking-wider">Nilai Selisih (Delta IDR)</span>
                            <span class="font-black text-sm">{{ baseDiffAmount > 0 ? '+' : (baseDiffAmount < 0 ? '-' : '') }} {{ formatCurrencyCode(Math.abs(baseDiffAmount), 'IDR') }}</span>
                        </div>
                        <p v-if="baseDiffAmount > 0" class="text-[9px] text-red-500 mt-1 italic text-center">Revisi akan MENAMBAH sisa hutang.</p>
                        <p v-else-if="baseDiffAmount < 0" class="text-[9px] text-green-500 mt-1 italic text-center">Revisi akan MEMOTONG sisa hutang.</p>
                    </div>
                </CardWrapper>

            </div>

            <div class="mt-4 border-t border-gray-200 dark:border-gray-700 flex flex-col md:flex-row justify-between items-center bg-gray-50/50 dark:bg-gray-800/20 p-6 rounded-lg gap-4">
                <div class="w-full md:w-auto"></div>
                <div class="flex items-center gap-3 w-full md:w-auto">
                    <PrimaryButton type="submit" :icon="Save" label="Simpan Revisi Auto" :isLoading="form.processing" :disabled="calcGrandTotal <= 0 || form.products.length === 0" class="w-full md:w-auto justify-center !bg-amber-600 hover:!bg-amber-700 !border-amber-600" />
                </div>
            </div>

        </form>

        <!-- MODAL KONFIRMASI KOREKSI -->
        <Modal :show="showConfirmModal" header="Konfirmasi Koreksi Otomatis" maxWidth="36rem" @close="showConfirmModal = false">
            <div class="space-y-4 text-sm text-gray-600 dark:text-gray-400">
                <div class="bg-amber-50 dark:bg-amber-900/20 border-l-4 border-amber-500 p-4 rounded-r-xl shadow-sm flex items-start gap-3">
                    <AlertTriangle class="text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
                    <div>
                        <h4 class="font-bold text-amber-800 dark:text-amber-300">Peringatan Audit Akuntansi</h4>
                        <p class="text-xs text-amber-700 dark:text-amber-400 mt-0.5 leading-relaxed">
                            Koreksi otomatis akan memposting jurnal penyesuaian baru ke Buku Besar dan menyelaraskan stok barang secara real-time. Tindakan ini permanen.
                        </p>
                    </div>
                </div>

                <div class="space-y-2.5 border border-gray-200 dark:border-gray-700 p-4 rounded-lg bg-gray-50/50 dark:bg-gray-800/20">
                    <div class="flex justify-between">
                        <span>Tagihan Sebelum (IDR):</span>
                        <span class="font-semibold text-gray-900 dark:text-white">{{ formatCurrencyCode(purchaseOrder.grand_total * (purchaseOrder.exchange_rate || 1), 'IDR') }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span>Tagihan Setelah (IDR):</span>
                        <span class="font-black text-blue-600 dark:text-blue-400">{{ formatCurrencyCode(calcGrandTotal * (form.exchange_rate || 1), 'IDR') }}</span>
                    </div>
                    <div class="flex justify-between border-t border-dashed border-gray-200 dark:border-gray-700 pt-2 font-bold">
                        <span>Selisih (Delta IDR):</span>
                        <span :class="baseDiffAmount > 0 ? 'text-red-600 dark:text-red-400' : (baseDiffAmount < 0 ? 'text-green-600 dark:text-green-400' : 'text-gray-600')">
                            {{ baseDiffAmount > 0 ? '+' : (baseDiffAmount < 0 ? '-' : '') }} {{ formatCurrencyCode(Math.abs(baseDiffAmount), 'IDR') }}
                        </span>
                    </div>
                </div>

                <div class="space-y-1">
                    <label class="font-bold text-xs uppercase text-gray-500 tracking-wider">Alasan Revisi / Koreksi:</label>
                    <p class="p-3 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg italic text-gray-800 dark:text-gray-200 whitespace-pre-wrap leading-relaxed">
                        {{ form.notes || '-' }}
                    </p>
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showConfirmModal = false" />
                    <PrimaryButton 
                        label="Ya, Simpan Koreksi" 
                        :isLoading="form.processing" 
                        @click="confirmSubmit" 
                        class="!bg-amber-600 hover:!bg-amber-700 !border-amber-600 justify-center animate-pulse"
                    />
                </div>
            </template>
        </Modal>

    </AuthenticatedLayout>
</template>

