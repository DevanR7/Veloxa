<script setup>
import { ref, computed, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';

// Layout & UI Components
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

// Form Components
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';

import MultiSelectInput from '@/Components/Form/MultiSelectInput.vue';

import InputNumber from 'primevue/inputnumber';
import Divider from 'primevue/divider';

import {
    Save, Package, FileText, Calculator, Truck, Plus, Trash2, 
    AlertCircle, ChevronDown, ChevronUp, Settings2, MinusCircle,
    Contact, User, MapPin, Mail, Zap, Receipt, Wallet, CreditCard
} from 'lucide-vue-next';

const props = defineProps({
    clients: Array,
    products: Array,
    taxes: Array,
    salesUsers: Array,
    currencies: Array,
    order: Object // Jika diconvert dari Sales Order
});

const toast = useToast();

// Helper Tanggal Bawaan
const today = new Date();
const defaultDueDate = new Date();
defaultDueDate.setDate(today.getDate() + 30);

// Helper Desimal ke Pecahan (Untuk UI DPP)
const decimalToFraction = (decimalValue) => {
    if (!decimalValue) return '';
    const dec = parseFloat(decimalValue);
    if (isNaN(dec)) return decimalValue;
    const tolerance = 1.0E-6;
    let h1 = 1, h2 = 0, k1 = 0, k2 = 1, b = dec;
    do {
        let a = Math.floor(b);
        let aux = h1; h1 = a * h1 + h2; h2 = aux;
        aux = k1; k1 = a * k1 + k2; k2 = aux;
        b = 1 / (b - a);
    } while (Math.abs(dec - h1 / k1) > tolerance);
    return (k1 > 1 && k1 <= 1000) ? `${h1}/${k1}` : dec.toString();
};

const initialProducts = props.order ? props.order.items.map(item => {
    let mappedDiscounts = [];
    let runningPrice = parseFloat(item.price_per_unit || 0);

    if (item.discounts && Array.isArray(item.discounts)) {
        item.discounts.forEach(d => {
            if (typeof d === 'object' && d !== null) {
                let val = parseFloat(d.value || 0);
                if (val > 0) {
                    if (d.type === 'fixed') {
                        // Konversi nominal fixed ke persentase berdasarkan harga berjalan
                        if (runningPrice > 0) {
                            let pct = (val / runningPrice) * 100;
                            mappedDiscounts.push(pct);
                            runningPrice -= val; // update running price
                        }
                    } else {
                        mappedDiscounts.push(val);
                        runningPrice -= runningPrice * (val / 100);
                    }
                }
            } else {
                let val = parseFloat(d || 0);
                if (val > 0) {
                    mappedDiscounts.push(val);
                    runningPrice -= runningPrice * (val / 100);
                }
            }
        });
    }
    return {
        product_id: item.product_id,
        quantity: parseFloat(item.quantity),
        custom_price: parseFloat(item.price_per_unit),
        discounts: mappedDiscounts,
        update_master_price: false,
        selected: false
    };
}) : [{ product_id: null, quantity: 1, custom_price: 0, discounts: [], update_master_price: false, selected: false }];

const getCleanNotes = (raw) => {
    if (!raw) return '';
    return raw
        .split('\n')
        .filter(line => !line.trim().startsWith('[Sistem:'))
        .join('\n')
        .trim();
};

const form = useForm({
    client_order_id: props.order ? props.order.order_id : null,
    client_id: props.order ? props.order.client_id : null,
    order_date: props.order ? new Date(props.order.order_date) : today,
    due_date: defaultDueDate,
    employee_id_sales: props.order ? props.order.employee_id_sales : null,
    total_coly: 1,
    notes: props.order ? (getCleanNotes(props.order.notes) ? `Berdasarkan SO #${props.order.order_number}:\n${getCleanNotes(props.order.notes)}` : `Berdasarkan SO #${props.order.order_number}`) : '',
    products: initialProducts,
    additional_costs: [],
    
    discount_percentage: props.order && props.order.discount_percentage ? parseFloat(props.order.discount_percentage) : null,
    discount_amount: props.order && props.order.discount_amount ? parseFloat(props.order.discount_amount) : null,
    
    apply_disc_fee: props.order ? Boolean(props.order.apply_disc_fee) : false,
    disc_fee_percent: props.order && props.order.disc_fee_percent ? parseFloat(props.order.disc_fee_percent) : null,
    disc_fee_amount: props.order && props.order.disc_fee_amount ? parseFloat(props.order.disc_fee_amount) : null,
    apply_rounding_discount: props.order ? Boolean(props.order.apply_rounding_discount) : false,
    rounding_discount_amount: props.order && props.order.rounding_discount_amount ? parseFloat(props.order.rounding_discount_amount) : null,
    use_custom_dpp_factor: props.order ? Boolean(props.order.use_custom_dpp_factor) : false,
    custom_dpp_factor: props.order && props.order.custom_dpp_factor ? parseFloat(props.order.custom_dpp_factor) : (11/12),
    tax_id: null,
    currency_code: 'IDR',
    exchange_rate: 1
});



const customDppFactorStr = ref(decimalToFraction(form.custom_dpp_factor));
watch(customDppFactorStr, (val) => {
    if (!val) return;
    let parsedVal = 0;
    if (val.includes('/')) {
        const parts = val.split('/');
        parsedVal = parseFloat(parts[0]) / parseFloat(parts[1]);
    } else {
        parsedVal = parseFloat(val.replace(',', '.'));
    }
    if (!isNaN(parsedVal)) form.custom_dpp_factor = parsedVal;
}, { immediate: true });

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
            if (item.custom_price > 0) {
                const baseIdr = item.custom_price * oldRate;
                item.custom_price = parseFloat((baseIdr / newRate).toFixed(6));
            }
        });
    }
});

const clientOptions = computed(() => props.clients.map(c => ({ label: c.client_name, value: c.client_id })));
const salesOptions = computed(() => [
    { label: '— Sistem Default —', value: null },
    ...props.salesUsers.map(s => ({ label: `${s.first_name} ${s.last_name || ''}`.trim(), value: s.id }))
]);
const productOptions = computed(() => props.products.map(p => ({ label: `[${p.product_code || '-'}] ${p.product_name}`, value: p.product_id })));
const taxOptions = computed(() => props.taxes.map(t => ({ label: `${t.name} (${t.rate}%)`, value: t.id })));
const currencyOptions = computed(() => props.currencies ? props.currencies.map(c => ({ label: `${c.code} - ${c.name}`, value: c.code })) : []);

// =======================================================
// IDENTITAS KLIEN (Ditampilkan saat Dropdown Terpilih)
// =======================================================
const selectedClient = computed(() => {
    if (!form.client_id) return null;
    return props.clients.find(c => String(c.client_id) === String(form.client_id));
});

const getClientPhone = (client) => {
    if (client.phone_numbers && Array.isArray(client.phone_numbers) && client.phone_numbers.length > 0) {
        return client.phone_numbers.join(', ');
    }
    return client.phone_number || '-';
};

// =======================================================
// MANAJEMEN ITEM & HARGA
// =======================================================
const addRow = () => form.products.push({ product_id: null, quantity: 1, custom_price: 0, discounts: [], update_master_price: false, selected: false });
const removeRow = (idx) => form.products.splice(idx, 1);
const addDiscount = (idx) => form.products[idx].discounts.push(0);
const removeDiscount = (idx, dIdx) => form.products[idx].discounts.splice(dIdx, 1);

const onProductSelect = (index) => {
    const prodId = form.products[index].product_id;
    if (!prodId) return;
    const prod = props.products.find(p => p.product_id === prodId);
    if (prod) {
        const basePrice = parseFloat(prod.selling_price) || 0;
        form.products[index].custom_price = parseFloat((basePrice / (form.exchange_rate || 1)).toFixed(6));
    }
};

const selectAllItems = ref(false);
const bulkDiscountInput = ref('');
const toggleSelectAll = () => form.products.forEach(item => item.selected = selectAllItems.value);
const applyBulkDiscount = () => {
    if (!bulkDiscountInput.value) return;
    const hasSelected = form.products.some(item => item.selected);
    const parsedDiscounts = String(bulkDiscountInput.value).split('+').map(d => parseFloat(d.trim())).filter(d => !isNaN(d) && d > 0);
    form.products.forEach(item => {
        if (!hasSelected || item.selected) item.discounts = [...parsedDiscounts];
    });
    bulkDiscountInput.value = '';
    selectAllItems.value = false;
    form.products.forEach(item => item.selected = false);
};

// =======================================================
// KALKULATOR REAL-TIME
// =======================================================
const addAdditionalCost = () => form.additional_costs.push({ description: '', amount: 0 });
const removeAdditionalCost = (index) => form.additional_costs.splice(index, 1);

const getItemFinalPrice = (item) => {
    let price = item.custom_price || 0;
    if (item.discounts && item.discounts.length > 0) {
        item.discounts.forEach(disc => { if (disc > 0) price *= (1 - disc / 100); });
    }
    return price;
};

const roundCurrency = (val) => {
    return form.currency_code === 'IDR' ? Math.round(val) : Number(parseFloat(val).toFixed(2));
};

const getRowSubtotal = (item) => roundCurrency((item.quantity || 0) * getItemFinalPrice(item));
const calcSubtotalProducts = computed(() => roundCurrency(form.products.reduce((sum, item) => sum + getRowSubtotal(item), 0)));
const calcAdditionalCostsTotal = computed(() => roundCurrency(form.additional_costs.reduce((sum, c) => sum + (parseFloat(c.amount) || 0), 0)));

const calcDiscountAmount = computed(() => {
    if (form.discount_percentage > 0) return roundCurrency(calcSubtotalProducts.value * (form.discount_percentage / 100));
    return roundCurrency(form.discount_amount || 0);
});

const calcDiscFeeAmount = computed(() => {
    if (!form.apply_disc_fee) return 0;
    if (form.disc_fee_percent > 0) {
        // Diskon khusus dihitung dari subtotal SETELAH dikurangi diskon global
        const baseAfterGlobalDisc = calcSubtotalProducts.value - calcDiscountAmount.value;
        return roundCurrency(baseAfterGlobalDisc * (form.disc_fee_percent / 100));
    }
    return roundCurrency(form.disc_fee_amount || 0);
});

const calcRoundingDiscount = computed(() => form.apply_rounding_discount ? roundCurrency(form.rounding_discount_amount || 0) : 0);
const calcTaxableBase = computed(() => Math.max(0, calcSubtotalProducts.value - calcDiscountAmount.value - calcDiscFeeAmount.value - calcRoundingDiscount.value));

const calcDpp = computed(() => {
    if (form.use_custom_dpp_factor && form.custom_dpp_factor > 0) {
        return roundCurrency(calcTaxableBase.value * form.custom_dpp_factor);
    }
    return calcTaxableBase.value;
});

const calcTaxAmount = computed(() => {
    if (form.tax_id) {
        const tax = props.taxes.find(t => t.id === form.tax_id);
        if (tax) return roundCurrency(calcDpp.value * (parseFloat(tax.rate) / 100));
    }
    return 0;
});

const calcGrandTotal = computed(() => calcTaxableBase.value + calcTaxAmount.value + calcAdditionalCostsTotal.value);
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
const showAdvanced = ref(false);

const submit = () => {
    form.clearErrors();
    let hasError = false;

    if (!form.client_id) {
        form.setError('client_id', 'Pelanggan (Klien) wajib dipilih.');
        hasError = true;
    }

    form.products.forEach((p, index) => {
        if (!p.product_id) {
            form.setError(`products.${index}.product_id`, 'Katalog produk wajib dipilih.');
            hasError = true;
        }
        if (parseFloat(p.quantity) <= 0 || !p.quantity) {
            form.setError(`products.${index}.quantity`, 'Kuantitas tidak boleh 0.');
            hasError = true;
        }
    });

    if (hasError) {
        toast.add({ severity: 'warn', summary: 'Peringatan', detail: 'Silakan lengkapi data formulir yang bertanda merah.', life: 4000 });
        return;
    }

    const parseDate = (dObj) => {
        if (!dObj) return null;
        const d = new Date(dObj);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    form.transform(data => ({
        ...data,
        order_date: parseDate(data.order_date),
        due_date: parseDate(data.due_date),
        products: data.products.filter(p => p.product_id)
    })).post(route('admin.invoices.store'), {
        onSuccess: () => {
            clearDraft();
            form.reset();
        }
    });
};
</script>

<template>
    <Head title="Terbitkan Faktur Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Penerbitan Faktur (Invoice)" :subtitle="order ? `Konversi dokumen penagihan dari Client Order #${order.order_number}` : 'Buat tagihan piutang dan keluarkan stok untuk penjualan reguler.'">
            <BackButton :href="order ? route('admin.client-orders.show', order.order_id) : route('admin.invoices.index')" />
        </PageHeader>

        <div v-if="order" class="bg-blue-50 dark:bg-blue-900/20 border-l-4 border-blue-500 p-4 rounded-r-xl mb-6 shadow-sm flex items-start gap-3">
            <Receipt class="text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" />
            <div>
                <h4 class="font-bold text-blue-800 dark:text-blue-300">Mode Tarik Data SO</h4>
                <p class="text-xs text-blue-700 dark:text-blue-400 mt-0.5 leading-relaxed">
                    Klien dan rincian barang telah ditarik otomatis dari SO <span class="font-mono font-bold">{{ order.order_number }}</span>. Silakan periksa kembali diskon dan pajak sebelum menyimpan faktur.
                </p>
            </div>
        </div>

        <form @submit.prevent="submit" class="w-full space-y-6">

            <CardWrapper>
                <CardSection title="Kredensial Penagihan & Mata Uang" :icon="FileText">
                    <div class="grid grid-cols-1 lg:grid-cols-4 gap-4 items-start">
                        <SelectInput 
                            v-model="form.client_id" 
                            :options="clientOptions" 
                            label="Pelanggan (Klien)" 
                            required 
                            placeholder="Pilih Pelanggan..." 
                            :disabled="!!order" 
                            :errorMessage="form.errors.client_id"
                        />
                        <SelectInput 
                            v-model="form.employee_id_sales" 
                            :options="salesOptions" 
                            label="Sales Lapangan" 
                            placeholder="Sistem Default" 
                            :errorMessage="form.errors.employee_id_sales" 
                        />
                        <DateInput 
                            v-model="form.order_date" 
                            label="Tanggal Faktur" 
                            required 
                            :errorMessage="form.errors.order_date" 
                        />
                        <DateInput 
                            v-model="form.due_date" 
                            label="Jatuh Tempo" 
                            required 
                            :errorMessage="form.errors.due_date" 
                        />
                        <TextInput 
                            type="number" 
                            v-model="form.total_coly" 
                            label="Jumlah Koli" 
                            min="0" 
                            placeholder="1" 
                            required 
                            :errorMessage="form.errors.total_coly" 
                        />
                        <SelectInput 
                            v-model="form.currency_code" 
                            :options="currencyOptions" 
                            label="Mata Uang" 
                            required 
                            placeholder="Pilih Mata Uang" 
                            :errorMessage="form.errors.currency_code"
                        />
                        <TextInput 
                            type="number" 
                            v-model="form.exchange_rate" 
                            label="Kurs (Nilai Tukar)" 
                            min="0.000001" 
                            step="0.000001"
                            required 
                            :disabled="form.currency_code === 'IDR'"
                            :errorMessage="form.errors.exchange_rate" 
                        />
                    </div>
                </CardSection>

                <div v-if="selectedClient" class="p-6 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 rounded-b-xl transition-all duration-300">
                    <div class="p-4 bg-indigo-50 dark:bg-indigo-900/10 rounded-lg border border-indigo-200 dark:border-indigo-800 shadow-sm text-sm flex items-start gap-4">
                        <img :src="selectedClient.avatar_url" alt="Avatar" class="w-14 h-14 rounded-full border border-indigo-200 shrink-0 object-cover bg-white" />
                        
                        <div class="flex-1">
                            <div class="flex flex-col mb-3">
                                <p class="text-indigo-600 dark:text-indigo-400 text-[10px] font-bold uppercase tracking-widest flex items-center gap-1.5 mb-1">
                                    <Contact :size="14" /> Profil Pelanggan & Status Piutang
                                </p>
                                <h4 class="text-lg font-black text-gray-900 dark:text-white tracking-wide">{{ selectedClient.client_name }}</h4>
                            </div>
                            
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                <p class="font-medium text-gray-800 dark:text-gray-200 flex items-start gap-2">
                                    <User class="text-gray-400 shrink-0" :size="18" /> 
                                    <span>{{ selectedClient.person_in_charge || 'PIC Belum Diatur' }} <br>
                                    <span class="text-gray-500 text-xs">{{ getClientPhone(selectedClient) }}</span></span>
                                </p>
                                <p class="text-gray-600 dark:text-gray-400 flex items-start gap-2 text-xs leading-snug">
                                    <Mail class="text-gray-400 shrink-0" :size="18" /> 
                                    <span class="mt-0.5">{{ selectedClient.email || '-' }}</span>
                                </p>
                                <p class="text-gray-600 dark:text-gray-400 flex items-start gap-2 text-xs leading-snug">
                                    <MapPin class="text-gray-400 shrink-0" :size="18" /> 
                                    <span>{{ selectedClient.address || 'Alamat tidak diatur' }}</span>
                                </p>
                                
                                <div class="border-l-2 border-indigo-200 dark:border-indigo-800 pl-3">
                                    <p class="text-gray-600 dark:text-gray-400 flex items-start gap-2 text-xs leading-snug mb-1">
                                        <Wallet class="text-gray-400 shrink-0" :size="16" /> 
                                        <span>Saldo Deposit: <strong class="text-green-600 font-mono">{{ formatCurrency(selectedClient.balance || 0) }}</strong></span>
                                    </p>
                                    <p class="text-gray-600 dark:text-gray-400 flex items-start gap-2 text-xs leading-snug">
                                        <CreditCard class="text-gray-400 shrink-0" :size="16" /> 
                                        <span v-if="selectedClient.has_credit_limit">Plafon: <strong class="text-gray-800 dark:text-white font-mono">{{ formatCurrency(selectedClient.credit_limit) }}</strong></span>
                                        <span v-else class="text-emerald-600 font-bold uppercase">Tanpa Limit</span>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </CardWrapper>

            <CardWrapper>
                <CardSection title="Rincian Item Penjualan" :icon="Package">
                    
                    <div class="flex flex-col sm:flex-row items-center gap-3 mb-4 bg-white dark:bg-gray-800 p-3 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 flex items-center gap-1 w-full sm:w-auto">
                            <Zap class="text-blue-500" :size="14" /> Bulk Diskon Bertingkat:
                        </span>
                        <div class="flex gap-2 w-full sm:w-auto">
                            <TextInput v-model="bulkDiscountInput" placeholder="Cth: 10+5" class="w-full sm:w-32" />
                            <SecondaryButton type="button" @click="applyBulkDiscount" label="Terapkan" class="shrink-0" title="Centang barang yang ingin didiskon" />
                        </div>
                    </div>

                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg custom-scrollbar hidden md:block">
                        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400">
                            <thead class="text-[11px] text-gray-700 uppercase bg-gray-100 dark:bg-gray-800 dark:text-gray-300 whitespace-nowrap">
                                <tr>
                                    <th class="px-3 py-3 border-b dark:border-gray-700 w-10 text-center">
                                        <input type="checkbox" v-model="selectAllItems" @change="toggleSelectAll" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    </th>
                                    <th class="px-3 py-3 border-b dark:border-gray-700 min-w-[280px]">Pilih Produk Keluar</th>
                                    <th class="px-3 py-3 border-b dark:border-gray-700 text-center w-32">Kuantitas</th>
                                    <th class="px-3 py-3 border-b dark:border-gray-700 w-44">Harga Jual / Unit</th>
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
                                        <SelectInput v-model="item.product_id" :options="productOptions" placeholder="Cari katalog..." @update:modelValue="onProductSelect(index)" :pt="{ label: { class: 'truncate whitespace-nowrap' } }" :errorMessage="form.errors[`products.${index}.product_id`]" />
                                        <div class="mt-2 pl-1">
                                            <CheckboxInput v-model="item.update_master_price" label="Simpan Harga Jual Baru" labelClass="!text-[10px]" />
                                        </div>
                                    </td>
                                    <td class="px-3 py-3 bg-gray-50/30 dark:bg-gray-800/10 border-x border-gray-100 dark:border-gray-800">
                                        <InputNumber v-model="item.quantity" :min="0.01" fluid :maxFractionDigits="2" :pt="{ pcInputText: { root: { class: '!text-center' } } }" />
                                        <span v-if="form.errors[`products.${index}.quantity`]" class="text-xs text-red-500 mt-1 block">{{ form.errors[`products.${index}.quantity`] }}</span>
                                    </td>
                                    <td class="px-3 py-3">
                                        <CurrencyInput v-model="item.custom_price" />
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="flex flex-wrap gap-1.5 items-center">
                                            <div v-for="(disc, dIdx) in item.discounts" :key="dIdx" class="flex items-center gap-0.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
                                                <InputNumber v-model="item.discounts[dIdx]" :min="0" :max="100" suffix="%" :minFractionDigits="0" :maxFractionDigits="2" :pt="{ pcInputText: { root: { class: '!w-16 !text-xs !py-1.5 !px-2 !text-center' } } }" />
                                                <button type="button" @click="removeDiscount(index, dIdx)" class="p-1 text-red-400 hover:text-red-600 transition-colors pr-1.5"><MinusCircle :size="14" /></button>
                                            </div>
                                            <button type="button" @click="addDiscount(index)" class="h-8 px-2 text-[10px] font-bold text-blue-600 border border-dashed border-blue-300 rounded-lg"><Plus :size="10" class="inline" /> Disc</button>
                                        </div>
                                        <p v-if="item.discounts.length > 0" class="text-[10px] text-gray-500 mt-1.5 font-semibold">Netto: {{ formatCurrency(getItemFinalPrice(item)) }}/unit</p>
                                    </td>
                                    <td class="px-3 py-4 text-right">
                                        <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(getRowSubtotal(item)) }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <TableActionButton :icon="Trash2" severity="danger" @click="removeRow(index)" :disabled="form.products.length === 1" />
                                    </td>
                                </tr>
                                <tr v-if="form.products.length === 0">
                                    <td colspan="7" class="py-12 text-center opacity-50">
                                        <Package :size="48" class="mx-auto mb-3 text-gray-400" />
                                        <p class="text-sm font-bold text-gray-600">Form Kosong</p>
                                    </td>
                                </tr>
                                <tr v-if="form.products.length > 0" class="bg-gray-50 dark:bg-gray-800/50 font-bold">
                                    <td colspan="5" class="px-3 py-3 text-right text-sm text-gray-700 dark:text-gray-300 uppercase tracking-wider">Subtotal Penjualan</td>
                                    <td class="px-3 py-3 text-right text-sm text-blue-600 dark:text-blue-400 whitespace-nowrap">{{ formatCurrency(calcSubtotalProducts) }}</td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="space-y-4 md:hidden mt-4">
                        <div v-for="(item, index) in form.products" :key="index" class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50 dark:bg-gray-800/30 w-full">
                            <div class="flex justify-between items-center mb-3">
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" v-model="item.selected" class="rounded border-gray-300 text-blue-600">
                                    <span class="text-xs font-bold text-gray-500 uppercase tracking-widest">Item #{{ index + 1 }}</span>
                                </div>
                                <button type="button" @click="removeRow(index)" :disabled="form.products.length === 1" class="text-red-500 p-1 bg-red-50 dark:bg-red-900/30 rounded-lg disabled:opacity-50"><Trash2 :size="16"/></button>
                            </div>
                            <div class="space-y-4">
                                <SelectInput v-model="item.product_id" :options="productOptions" placeholder="Cari..." @update:modelValue="onProductSelect(index)" :pt="{ label: { class: 'truncate whitespace-nowrap' } }" :errorMessage="form.errors[`products.${index}.product_id`]" />
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="text-[10px] font-bold text-gray-500 uppercase mb-1 block">Qty</label>
                                        <InputNumber v-model="item.quantity" fluid :pt="{ pcInputText: { root: { class: '!text-center' } } }" />
                                        <span v-if="form.errors[`products.${index}.quantity`]" class="text-xs text-red-500 mt-1 block">{{ form.errors[`products.${index}.quantity`] }}</span>
                                    </div>
                                    <div>
                                        <label class="text-[10px] font-bold text-gray-500 uppercase mb-1 block">Harga/Unit</label>
                                        <CurrencyInput v-model="item.custom_price" />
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
                                    <span class="text-lg text-gray-900 dark:text-white">{{ formatCurrency(getRowSubtotal(item)) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex justify-start">
                        <SecondaryButton :icon="Plus" label="Tambah Baris Produk" @click="addRow" type="button" class="!border-dashed !border-gray-300 dark:!border-gray-600 hover:!border-blue-400 hover:!text-blue-600" />
                    </div>
                </CardSection>
            </CardWrapper>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                
                <div class="space-y-6 flex flex-col">
                    <CardWrapper>
                        <CardSection>
                            <template #title>
                                <div class="flex items-center justify-between w-full">
                                    <h3 class="font-semibold text-gray-700 dark:text-gray-300 flex items-center gap-2"><Truck :size="18" class="text-gray-400" /> Biaya Tambahan</h3>
                                    <button type="button" @click="addAdditionalCost" class="text-[11px] font-bold text-blue-600 hover:text-blue-800 bg-blue-50 px-2 py-1 rounded border border-blue-200 flex items-center gap-1 dark:bg-blue-900/30 dark:border-blue-800"><Plus :size="12" /> Tambah</button>
                                </div>
                            </template>
                            <div class="space-y-3">
                                <div v-for="(cost, cIdx) in form.additional_costs" :key="cIdx" class="flex items-start gap-3">
                                    <div class="flex-1">
                                        <TextInput v-model="cost.description" placeholder="Deskripsi (Cth: Ongkir)" required />
                                    </div>
                                    <div class="w-1/2 sm:w-2/5">
                                        <CurrencyInput v-model="cost.amount" placeholder="0" required />
                                    </div>
                                    <TableActionButton :icon="MinusCircle" severity="danger" @click="removeAdditionalCost(cIdx)" class="mt-0.5 shrink-0" />
                                </div>
                                <div v-if="form.additional_costs.length === 0" class="text-center py-2 text-xs text-gray-400 italic">Tidak ada biaya tambahan.</div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper class="flex-1 flex flex-col">
                        <CardSection title="Catatan & Instruksi (Tampil di PDF)" :icon="FileText" class="flex-1 flex flex-col">
                            <TextareaInput v-model="form.notes" placeholder="Misal: Harap dikemas dengan kayu, transfer ke rekening BCA..." class="flex-1" :rows="4" :errorMessage="form.errors.notes" />
                        </CardSection>
                    </CardWrapper>
                </div>

                <CardWrapper class="h-fit border-t-4 border-t-indigo-500 shadow-lg">
                    <CardSection title="Kalkulasi Akhir Tagihan" :icon="Calculator" class="bg-gray-50/50 dark:bg-gray-800/30">
                        <div class="space-y-4">
                            
                            <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400">
                                <span>Subtotal Items ({{ form.products.length }} baris)</span>
                                <span class="font-semibold text-gray-900 dark:text-white">{{ formatCurrency(calcSubtotalProducts) }}</span>
                            </div>

                            <div class="flex flex-col gap-2 mt-2">
                                <label class="text-sm font-semibold text-gray-700 dark:text-gray-300">Diskon Global</label>
                                <div class="flex items-center gap-3 pl-6 border-l-2 border-indigo-200 dark:border-indigo-800">
                                    <div class="w-1/3">
                                        <InputNumber v-model="form.discount_percentage" :min="0" :max="100" suffix=" %" :minFractionDigits="0" :maxFractionDigits="2" placeholder="0%" fluid />
                                    </div>
                                    <span class="text-xs text-gray-400 font-bold">ATAU</span>
                                    <div class="flex-1">
                                        <CurrencyInput v-model="form.discount_amount" />
                                    </div>
                                </div>
                                <div v-if="calcDiscountAmount > 0" class="flex justify-end text-sm text-indigo-500 font-bold">
                                    - {{ formatCurrency(calcDiscountAmount) }}
                                </div>
                            </div>

                            <Divider class="!my-2" />

                            <div class="flex flex-col gap-2">
                                <CheckboxInput v-model="form.apply_disc_fee" label="Terapkan Potongan Khusus" />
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

                            <div class="pt-2">
                                <SelectInput 
                                    v-model="form.tax_id" 
                                    :options="taxOptions" 
                                    placeholder="Tanpa Pajak / Non-PKP" 
                                    label="Pengenaan PPN (Opsional)" 
                                    :errorMessage="form.errors.tax_id" 
                                />
                                
                                <div v-if="form.tax_id" class="mt-3 p-3 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg">
                                    <div class="flex justify-between text-sm mb-3">
                                        <span class="text-gray-500">DPP</span>
                                        <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(calcDpp) }}</span>
                                    </div>
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-500">Pajak Keluaran (PPN)</span>
                                        <span class="font-bold text-indigo-600 dark:text-indigo-400">+ {{ formatCurrency(calcTaxAmount) }}</span>
                                    </div>
                                    
                                    <div class="mt-3 pt-3 border-t border-dashed border-gray-200 dark:border-gray-700">
                                        <button type="button" @click="showAdvanced = !showAdvanced" class="flex items-center gap-1 text-[10px] font-bold text-blue-600 uppercase tracking-wider mb-2">
                                            <Settings2 :size="12" /> Atur Rasio DPP <ChevronDown v-if="!showAdvanced" :size="12" /> <ChevronUp v-else :size="12"/>
                                        </button>
                                        <div v-if="showAdvanced">
                                            <CheckboxInput v-model="form.use_custom_dpp_factor" label="Override Faktor (Cth: 11/12)" class="mb-2" />
                                            <div v-if="form.use_custom_dpp_factor" class="flex flex-col gap-1 mt-2">
                                                <TextInput v-model="customDppFactorStr" placeholder="11/12 atau desimal" class="!font-mono !text-sm" />
                                                <div class="text-[10px] text-gray-500 font-mono italic text-right">Desimal: <strong class="text-blue-600">{{ Number(form.custom_dpp_factor).toFixed(8) }}</strong></div>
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

                    <div class="p-6 bg-white dark:bg-gray-900 border-t-2 border-gray-900 dark:border-gray-500 rounded-b-xl flex flex-col justify-center">
                        <div class="flex justify-between items-center">
                            <span class="text-base font-black text-gray-900 dark:text-white uppercase tracking-widest">Grand Total</span>
                            <span class="text-3xl font-black text-blue-600 dark:text-blue-500">{{ formatCurrency(calcGrandTotal) }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm font-bold mt-2 pt-2 border-t border-gray-200 dark:border-gray-700 text-gray-500">
                            <span>Grand Total (IDR Base)</span>
                            <span>{{ formatCurrencyCode(calcGrandTotal * (form.exchange_rate || 1), 'IDR') }}</span>
                        </div>
                    </div>
                </CardWrapper>

            </div>

            <!-- Spacer to prevent content from being hidden behind sticky footer -->
            <div class="h-10"></div>

            <FloatingFormActions 
                :cancelHref="order ? route('admin.client-orders.show', order.order_id) : route('admin.invoices.index')" 
                saveLabel="Simpan Draf Invoice" 
                :isProcessing="form.processing"
            />

        </form>
    </AuthenticatedLayout>
</template>

