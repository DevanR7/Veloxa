<script setup>
import { ref, computed, watch, nextTick } from 'vue';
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
    Contact, User, MapPin, Mail, Zap, Receipt, Wallet, CreditCard,
    Calendar, Users, Sparkles
} from 'lucide-vue-next';

const props = defineProps({
    clients: Array,
    products: Array,
    taxes: Array,
    salesUsers: Array,
    currencies: Array,
    projects: Array,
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
    due_date: props.order && props.order.due_date ? new Date(props.order.due_date) : defaultDueDate,
    employee_id_sales: props.order ? props.order.employee_id_sales : null,
    serving_employee_id: props.order ? props.order.serving_employee_id : null,
    primary_commission_percentage: props.order ? (props.order.primary_commission_percentage || 100) : 100,
    serving_commission_percentage: props.order ? (props.order.serving_commission_percentage || 0) : 0,
    project_id: props.order ? props.order.project_id : null,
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
    withholding_tax_id: null,
    efaktur_number: null,
    currency_code: 'IDR',
    exchange_rate: 1
});

let isSyncingCommission = false;

watch(() => form.primary_commission_percentage, (newVal) => {
    if (isSyncingCommission) return;
    isSyncingCommission = true;
    const val = Math.min(100, Math.max(0, parseFloat(newVal) || 0));
    form.serving_commission_percentage = 100 - val;
    nextTick(() => { isSyncingCommission = false; });
});

watch(() => form.serving_commission_percentage, (newVal) => {
    if (isSyncingCommission) return;
    isSyncingCommission = true;
    const val = Math.min(100, Math.max(0, parseFloat(newVal) || 0));
    form.primary_commission_percentage = 100 - val;
    nextTick(() => { isSyncingCommission = false; });
});

watch(() => form.serving_employee_id, (newVal) => {
    if (!newVal) {
        form.primary_commission_percentage = 100;
        form.serving_commission_percentage = 0;
    }
});

const predictedNumber = ref('DRAFT-... (Sedang Memuat)');

const fetchPredictedNumber = () => {
    if (!form.order_date) return;
    const dateObj = new Date(form.order_date);
    const orderDateStr = `${dateObj.getFullYear()}-${String(dateObj.getMonth() + 1).padStart(2, '0')}-${String(dateObj.getDate()).padStart(2, '0')}`;
    
    axios.get(route('admin.invoices.predict-number'), {
        params: {
            order_date: orderDateStr,
            employee_id_sales: form.employee_id_sales,
            client_id: form.client_id,
            has_tax: !!form.tax_id,
            order_source: props.order ? (props.order.order_source || 'sales') : 'sales'
        }
    }).then(res => {
        predictedNumber.value = res.data.predicted_number;
    }).catch(() => {
        predictedNumber.value = 'Gagal memprediksi nomor faktur';
    });
};

watch(() => [form.order_date, form.employee_id_sales, form.client_id, form.tax_id], () => {
    fetchPredictedNumber();
}, { immediate: true });



const customDppFactorStr = ref(decimalToFraction(form.custom_dpp_factor));

watch(() => form.client_id, (newVal) => {
    if (newVal && !props.order) {
        const selectedClient = props.clients.find(c => c.client_id === newVal);
        if (selectedClient && selectedClient.employee_id_sales) {
            form.employee_id_sales = selectedClient.employee_id_sales;
        }
    }
});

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

const formatCurrencyCode = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const isConvertingCurrency = ref(false);

// watch(() => form.exchange_rate, (newRate, oldRate) => {
//     handleCurrencyChange(form.products, newRate, oldRate);
// });

const onCustomPriceChange = (item) => {
    // updateBaseIdrPrice(item, form.exchange_rate);
};

const getProductUnit = (prodId) => {
    if (!prodId) return '';
    const prod = props.products.find(p => String(p.product_id) === String(prodId));
    return prod && prod.unit ? prod.unit.name : '';
};

const clientOptions = computed(() => props.clients.map(c => ({ label: c.client_name, value: c.client_id })));
const salesOptions = computed(() => [
    { label: '— Sistem Default —', value: null },
    ...props.salesUsers.map(s => ({ label: `${s.first_name} ${s.last_name || ''}`.trim(), value: s.id }))
]);
const productOptions = computed(() => props.products.map(p => ({ label: `[${p.product_code || '-'}] ${p.product_name} (${p.unit ? p.unit.name : '-'})`, value: p.product_id })));
const taxOptions = computed(() => props.taxes.filter(t => !t.is_withholding).map(t => ({ label: `${t.name} (${t.rate}%)`, value: t.id })));
const withholdingTaxOptions = computed(() => props.taxes.filter(t => t.is_withholding).map(t => ({ label: `${t.name} (${t.rate}%)`, value: t.id })));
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
        form.products[index].base_idr_price = basePrice;
        form.products[index].custom_price = parseFloat((basePrice / (form.exchange_rate || 1)).toFixed(6));
    }
};

const selectAllItems = ref(false);
const bulkDiscountInput = ref('');
const toggleSelectAll = () => form.products.forEach(item => item.selected = selectAllItems.value);
const applyBulkDiscount = () => {
    if (!bulkDiscountInput.value) return;
    const hasSelected = form.products.some(item => item.selected);
    if (!hasSelected) {
        toast.add({
            severity: 'warn',
            summary: 'Pilih Produk',
            detail: 'Silakan centang/pilih produk yang ingin diberi diskon terlebih dahulu.',
            life: 3000
        });
        return;
    }
    const cleanedInput = String(bulkDiscountInput.value).replace(/,/g, '.');
    const parsedDiscounts = cleanedInput
        .split('+')
        .map(d => parseFloat(d.trim()))
        .filter(d => !isNaN(d) && d > 0);

    if (parsedDiscounts.length === 0) {
        toast.add({
            severity: 'warn',
            summary: 'Format Salah',
            detail: 'Gunakan format diskon valid (contoh: 10+5 atau 10.5+5).',
            life: 3000
        });
        return;
    }

    form.products.forEach(item => {
        if (item.selected) {
            item.discounts = [...parsedDiscounts];
        }
    });
    bulkDiscountInput.value = '';
    selectAllItems.value = false;
    form.products.forEach(item => item.selected = false);
    toast.add({
        severity: 'success',
        summary: 'Diskon Diterapkan',
        detail: 'Diskon bertingkat berhasil diterapkan pada produk terpilih.',
        life: 2500
    });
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

const calcRoundingDiscount = computed(() => form.apply_rounding_discount ? (parseFloat(form.rounding_discount_amount) || 0) : 0);

const autoRoundToNearestInteger = () => {
    const unroundedBase = calcSubtotalProducts.value - calcDiscountAmount.value - calcDiscFeeAmount.value;
    const unroundedTax = calcTaxAmount.value;
    const totalWithoutRounding = unroundedBase + unroundedTax + calcAdditionalCostsTotal.value;
    const roundedTarget = Math.round(totalWithoutRounding);
    const diff = totalWithoutRounding - roundedTarget;
    form.rounding_discount_amount = Number(diff.toFixed(2));
    form.apply_rounding_discount = true;
};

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

const formatCurrency = (val) => formatCurrencyCode(val, form.currency_code || 'IDR');
const showAdvanced = ref(false);

const submit = (action = 'submit') => {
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
        action: action,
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
            <BackButton :href="order ? route('admin.sales-orders.show', order.order_id) : route('admin.invoices.index')" />
        </PageHeader>

        <div class="bg-indigo-50 dark:bg-indigo-900/20 border-l-4 border-indigo-500 p-4 rounded-r-xl mb-4 shadow-sm flex items-start gap-3">
            <Receipt class="text-indigo-600 dark:text-indigo-400 shrink-0 mt-0.5" />
            <div>
                <h4 class="font-bold text-indigo-800 dark:text-indigo-300">Prediksi Nomor Faktur: <span class="font-mono text-indigo-900 dark:text-indigo-200">{{ predictedNumber }}</span></h4>
                <p class="text-xs text-indigo-700 dark:text-indigo-400 mt-0.5 leading-relaxed">
                    Nomor faktur akan di-generate setelah Anda memposting (konfirmasi) draf faktur ini di halaman detail.
                </p>
            </div>
        </div>

        <div v-if="order" class="bg-blue-50 dark:bg-blue-900/20 border-l-4 border-blue-500 p-4 rounded-r-xl mb-6 shadow-sm flex items-start gap-3">
            <Receipt class="text-blue-600 dark:text-blue-400 shrink-0 mt-0.5" />
            <div>
                <h4 class="font-bold text-blue-800 dark:text-blue-300">Mode Tarik Data SO</h4>
                <p class="text-xs text-blue-700 dark:text-blue-400 mt-0.5 leading-relaxed">
                    Klien dan rincian barang telah ditarik otomatis dari SO <span class="font-mono font-bold">{{ order.order_number }}</span>. Silakan periksa kembali diskon dan pajak sebelum menyimpan faktur.
                </p>
            </div>
        </div>

        <form @submit.prevent="submit('draft')" class="w-full space-y-6">

            <CardWrapper>
                <CardSection title="Kredensial Penagihan" :icon="FileText">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
                        
                        <!-- Sub-Section 1: Pelanggan & Proyek -->
                        <div class="space-y-3.5 bg-gray-50/70 dark:bg-gray-800/40 p-4 rounded-xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs">
                            <div class="flex items-center gap-2 pb-2.5 border-b border-gray-200 dark:border-gray-700">
                                <User :size="16" class="text-indigo-500 dark:text-indigo-400" />
                                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Pelanggan & Proyek</h5>
                            </div>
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
                                v-model="form.project_id" 
                                :options="projects.map(p => ({ value: p.project_id, label: `${p.project_number} - ${p.name}` }))" 
                                label="Proyek (Opsional)" 
                                placeholder="Pilih Proyek..." 
                                :disabled="!!order && !!form.project_id" 
                                :errorMessage="form.errors.project_id"
                            />
                        </div>

                        <!-- Sub-Section 2: Waktu & Tanggal -->
                        <div class="space-y-3.5 bg-gray-50/70 dark:bg-gray-800/40 p-4 rounded-xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs">
                            <div class="flex items-center gap-2 pb-2.5 border-b border-gray-200 dark:border-gray-700">
                                <Calendar :size="16" class="text-blue-500 dark:text-blue-400" />
                                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Waktu & Pengiriman</h5>
                            </div>
                            <div class="grid grid-cols-2 gap-3">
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
                            </div>
                            <TextInput 
                                type="number" 
                                v-model="form.total_coly" 
                                label="Jumlah Koli" 
                                min="0" 
                                placeholder="1" 
                                required 
                                :errorMessage="form.errors.total_coly" 
                            />
                        </div>

                        <!-- Sub-Section 3: Tim Sales & Pembagian Komisi -->
                        <div class="space-y-3.5 bg-gray-50/70 dark:bg-gray-800/40 p-4 rounded-xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs">
                            <div class="flex items-center gap-2 pb-2.5 border-b border-gray-200 dark:border-gray-700">
                                <Users :size="16" class="text-emerald-500 dark:text-emerald-400" />
                                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Tim Sales & Komisi</h5>
                            </div>
                            <div class="grid grid-cols-3 gap-2.5 items-start">
                                <div class="col-span-2">
                                    <SelectInput 
                                        v-model="form.employee_id_sales" 
                                        :options="salesOptions" 
                                        label="Sales Utama" 
                                        placeholder="Sistem Default" 
                                        :errorMessage="form.errors.employee_id_sales" 
                                    />
                                </div>
                                <div class="col-span-1">
                                    <TextInput 
                                        type="number" 
                                        v-model="form.primary_commission_percentage" 
                                        label="Komisi (%)" 
                                        min="0" 
                                        max="100" 
                                        placeholder="100" 
                                        :errorMessage="form.errors.primary_commission_percentage" 
                                    />
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-2.5 items-start">
                                <div class="col-span-2">
                                    <SelectInput 
                                        v-model="form.serving_employee_id" 
                                        :options="salesOptions" 
                                        label="Sales Melayani" 
                                        placeholder="Pilih Sales..." 
                                        :errorMessage="form.errors.serving_employee_id" 
                                    />
                                </div>
                                <div class="col-span-1">
                                    <TextInput 
                                        type="number" 
                                        v-model="form.serving_commission_percentage" 
                                        label="Komisi (%)" 
                                        min="0" 
                                        max="100" 
                                        placeholder="0" 
                                        :errorMessage="form.errors.serving_commission_percentage" 
                                    />
                                </div>
                            </div>
                        </div>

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
                        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            <TextInput v-model="bulkDiscountInput" placeholder="Cth: 10+5 atau 10.5+5" class="w-full sm:w-48" title="Gunakan titik (.) untuk desimal, cth: 10.5+5" />
                            <SecondaryButton type="button" @click="applyBulkDiscount" label="Terapkan" class="shrink-0" title="Centang barang yang ingin didiskon terlebih dahulu" />
                        </div>
                        <span class="text-[10px] text-gray-400 italic">*) Centang produk dahulu & gunakan titik (.) untuk desimal (Cth: 10.5+5)</span>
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
                                        <div class="flex flex-col gap-1 items-center">
                                            <InputNumber v-model="item.quantity" :min="0.01" fluid :maxFractionDigits="2" :pt="{ pcInputText: { root: { class: '!text-center' } } }" />
                                            <span v-if="getProductUnit(item.product_id)" class="text-[10px] font-bold text-gray-500 bg-gray-200/70 dark:bg-gray-700 px-1.5 py-0.5 rounded">{{ getProductUnit(item.product_id) }}</span>
                                        </div>
                                        <span v-if="form.errors[`products.${index}.quantity`]" class="text-xs text-red-500 mt-1 block">{{ form.errors[`products.${index}.quantity`] }}</span>
                                    </td>
                                    <td class="px-3 py-3">
                                        <CurrencyInput v-model="item.custom_price" @update:modelValue="onCustomPriceChange(item)" />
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
                                        <div class="flex flex-col gap-1 items-center">
                                            <InputNumber v-model="item.quantity" fluid :pt="{ pcInputText: { root: { class: '!text-center' } } }" />
                                            <span v-if="getProductUnit(item.product_id)" class="text-[10px] font-bold text-gray-500 bg-gray-200/70 dark:bg-gray-700 px-1.5 py-0.5 rounded">{{ getProductUnit(item.product_id) }}</span>
                                        </div>
                                        <span v-if="form.errors[`products.${index}.quantity`]" class="text-xs text-red-500 mt-1 block">{{ form.errors[`products.${index}.quantity`] }}</span>
                                    </div>
                                    <div>
                                        <label class="text-[10px] font-bold text-gray-500 uppercase mb-1 block">Harga/Unit</label>
                                        <CurrencyInput v-model="item.custom_price" @update:modelValue="onCustomPriceChange(item)" />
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

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                
                <div class="lg:col-span-6 space-y-6 flex flex-col">
                    <CardWrapper>
                        <CardSection>
                            <template #title>
                                <div class="flex items-center justify-between w-full">
                                    <h3 class="font-semibold text-gray-700 dark:text-gray-300 flex items-center gap-2"><Truck :size="18" class="text-gray-400" /> Biaya Tambahan</h3>
                                    <button type="button" @click="addAdditionalCost" class="text-[11px] font-bold text-blue-600 hover:text-blue-800 bg-blue-50 px-2 py-1 rounded border border-blue-200 flex items-center gap-1 dark:bg-blue-900/30 dark:border-blue-800"><Plus :size="12" /> Tambah</button>
                                </div>
                            </template>
                            <div class="space-y-2.5">
                                <div v-for="(cost, cIdx) in form.additional_costs" :key="cIdx" class="flex items-start gap-2">
                                    <div class="flex-1">
                                        <TextInput v-model="cost.description" placeholder="Deskripsi (Cth: Ongkir)" required class="!text-xs" />
                                    </div>
                                    <div class="w-1/2 sm:w-2/5">
                                        <CurrencyInput v-model="cost.amount" placeholder="0" required class="!text-xs" />
                                    </div>
                                    <TableActionButton :icon="MinusCircle" severity="danger" @click="removeAdditionalCost(cIdx)" class="mt-0.5 shrink-0" />
                                </div>
                                <div v-if="form.additional_costs.length === 0" class="text-center py-2 text-xs text-gray-400 italic">Tidak ada biaya tambahan.</div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper class="flex-1 flex flex-col">
                        <CardSection title="Catatan & Instruksi (Tampil di PDF)" :icon="FileText" class="flex-1 flex flex-col">
                            <TextareaInput v-model="form.notes" placeholder="Misal: Harap dikemas dengan kayu, transfer ke rekening BCA..." class="flex-1 !text-xs" :rows="4" :errorMessage="form.errors.notes" />
                        </CardSection>
                    </CardWrapper>
                </div>

                <CardWrapper class="lg:col-span-6 h-fit border-t-4 border-t-indigo-500 shadow-md">
                    <CardSection title="Kalkulasi Akhir Tagihan" :icon="Calculator" class="bg-gray-50/50 dark:bg-gray-800/30">
                        <div class="space-y-2.5">
                            
                            <div class="flex justify-between text-xs text-gray-600 dark:text-gray-400">
                                <span>Subtotal Items ({{ form.products.length }} baris)</span>
                                <span class="font-semibold text-gray-900 dark:text-white font-mono">{{ formatCurrency(calcSubtotalProducts) }}</span>
                            </div>

                            <div class="flex flex-col gap-1.5 pt-1 border-t border-gray-150 dark:border-gray-800">
                                <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Diskon Global</label>
                                <div class="flex items-center gap-2 pl-3 border-l-2 border-indigo-300 dark:border-indigo-800">
                                    <div class="w-28">
                                        <InputNumber v-model="form.discount_percentage" :min="0" :max="100" suffix=" %" :minFractionDigits="0" :maxFractionDigits="2" placeholder="0%" fluid class="p-inputtext-sm !text-xs" />
                                    </div>
                                    <span class="text-[10px] text-gray-400 font-bold">ATAU</span>
                                    <div class="flex-1">
                                        <CurrencyInput v-model="form.discount_amount" class="!text-xs" />
                                    </div>
                                </div>
                                <div v-if="calcDiscountAmount > 0" class="flex justify-end text-xs text-indigo-600 font-bold font-mono">
                                    - {{ formatCurrency(calcDiscountAmount) }}
                                </div>
                            </div>

                            <div class="flex flex-col gap-1.5 pt-1 border-t border-gray-150 dark:border-gray-800">
                                <CheckboxInput v-model="form.apply_disc_fee" label="Terapkan Potongan Khusus" class="!text-xs" />
                                <div v-if="form.apply_disc_fee" class="flex items-center gap-2 pl-3 border-l-2 border-red-300 dark:border-red-800">
                                    <div class="w-28">
                                        <InputNumber v-model="form.disc_fee_percent" :min="0" :max="100" suffix=" %" :minFractionDigits="0" :maxFractionDigits="2" placeholder="0%" fluid class="p-inputtext-sm !text-xs" />
                                    </div>
                                    <span class="text-[10px] text-gray-400 font-bold">ATAU</span>
                                    <div class="flex-1">
                                        <CurrencyInput v-model="form.disc_fee_amount" class="!text-xs" />
                                    </div>
                                </div>
                                <div v-if="calcDiscFeeAmount > 0" class="flex justify-end text-xs text-red-500 font-bold font-mono">
                                    - {{ formatCurrency(calcDiscFeeAmount) }}
                                </div>
                            </div>

                            <div class="flex flex-col gap-1.5 pt-1 border-t border-gray-150 dark:border-gray-800">
                                 <div class="flex items-center justify-between">
                                     <CheckboxInput v-model="form.apply_rounding_discount" label="Terapkan Pembulatan Harga" class="!text-xs" />
                                     <button 
                                         v-if="form.apply_rounding_discount" 
                                         type="button" 
                                         @click="autoRoundToNearestInteger" 
                                         class="text-[11px] text-sky-600 dark:text-sky-400 hover:text-sky-700 hover:underline flex items-center gap-1 font-semibold transition-colors"
                                     >
                                         <Sparkles class="w-3 h-3" /> Bulatkan Otomatis
                                     </button>
                                 </div>
                                 
                                 <div v-if="form.apply_rounding_discount" class="flex flex-col gap-1.5 pl-3 border-l-2 border-orange-300 dark:border-orange-800">
                                     <div class="flex items-center gap-2">
                                         <div class="flex-1">
                                             <CurrencyInput v-model="form.rounding_discount_amount" placeholder="Nominal (+/-)" class="!text-xs" />
                                         </div>
                                         <div class="flex gap-1 shrink-0">
                                             <button type="button" @click="form.rounding_discount_amount = -1" class="px-2 py-0.5 text-[11px] font-mono font-bold bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 rounded border border-gray-300 dark:border-gray-600" title="Tambah Rp 1 ke Total">+1</button>
                                             <button type="button" @click="form.rounding_discount_amount = 1" class="px-2 py-0.5 text-[11px] font-mono font-bold bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 rounded border border-gray-300 dark:border-gray-600" title="Kurangi Rp 1 dari Total">-1</button>
                                             <button type="button" @click="form.rounding_discount_amount = 0" class="px-2 py-0.5 text-[11px] font-mono font-bold bg-gray-100 hover:bg-gray-200 dark:bg-gray-800 dark:hover:bg-gray-700 text-gray-700 dark:text-gray-300 rounded border border-gray-300 dark:border-gray-600" title="Reset 0">0</button>
                                         </div>
                                     </div>
                                 </div>

                                 <div v-if="form.apply_rounding_discount && calcRoundingDiscount !== 0" class="flex justify-end text-xs font-bold font-mono" :class="calcRoundingDiscount > 0 ? 'text-red-500' : 'text-emerald-600 dark:text-emerald-400'">
                                     {{ calcRoundingDiscount > 0 ? '-' : '+' }} {{ formatCurrency(Math.abs(calcRoundingDiscount)) }}
                                 </div>
                             </div>

                            <div class="flex justify-between text-xs pt-1 border-t border-gray-150 dark:border-gray-800">
                                <span class="text-gray-500">Nilai Bersih (Taxable Base)</span>
                                <span class="font-bold text-gray-900 dark:text-white font-mono">{{ formatCurrency(calcTaxableBase) }}</span>
                            </div>

                            <div class="pt-1">
                                <SelectInput 
                                    v-model="form.tax_id" 
                                    :options="taxOptions" 
                                    placeholder="Tanpa Pajak / Non-PKP" 
                                    label="Pengenaan PPN (Opsional)" 
                                    class="!text-xs"
                                    :errorMessage="form.errors.tax_id" 
                                />
                                
                                <div v-if="form.tax_id" class="mt-2 p-2.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg space-y-1.5">
                                    <div class="flex justify-between text-xs">
                                        <span class="text-gray-500">DPP</span>
                                        <span class="font-bold text-gray-900 dark:text-white font-mono">{{ formatCurrency(calcDpp) }}</span>
                                    </div>
                                    <div class="flex justify-between text-xs">
                                        <span class="text-gray-500">Pajak Keluaran (PPN)</span>
                                        <span class="font-bold text-indigo-600 dark:text-indigo-400 font-mono">+ {{ formatCurrency(calcTaxAmount) }}</span>
                                    </div>
                                    
                                    <div class="pt-1.5 border-t border-dashed border-gray-200 dark:border-gray-700">
                                        <CheckboxInput v-model="form.use_custom_dpp_factor" label="Override Faktor DPP (Cth: 11/12)" class="mb-1 !text-xs" />
                                        <div v-if="form.use_custom_dpp_factor" class="flex flex-col gap-1 mt-1 bg-gray-50 dark:bg-gray-800 p-2 rounded border border-gray-200 dark:border-gray-700">
                                            <label class="text-[10px] font-bold text-gray-500 uppercase tracking-wider">Rasio / Faktor Desimal</label>
                                            <TextInput v-model="customDppFactorStr" placeholder="11/12 atau desimal" class="!font-mono !text-xs" />
                                            <div class="text-[10px] text-gray-500 font-mono italic text-right">Desimal: <strong class="text-blue-600">{{ Number(form.custom_dpp_factor).toFixed(8) }}</strong></div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div v-if="form.tax_id" class="pt-1">
                                <TextInput
                                    v-model="form.efaktur_number"
                                    label="Nomor Seri Faktur Pajak (NSFP)"
                                    placeholder="Contoh: 010.000-24.12345678"
                                    class="!text-xs"
                                    :errorMessage="form.errors.efaktur_number"
                                />
                            </div>

                            <div class="pt-1">
                                <SelectInput 
                                    v-model="form.withholding_tax_id" 
                                    :options="withholdingTaxOptions" 
                                    placeholder="Tanpa PPh" 
                                    label="Potong Pungut (PPh)" 
                                    class="!text-xs"
                                    :errorMessage="form.errors.withholding_tax_id" 
                                />
                            </div>

                            <div v-if="calcAdditionalCostsTotal > 0" class="flex justify-between text-xs pt-1 border-t border-gray-150 dark:border-gray-800">
                                <span class="text-gray-500">Biaya Tambahan</span>
                                <span class="font-bold text-blue-600 dark:text-blue-400 font-mono">+ {{ formatCurrency(calcAdditionalCostsTotal) }}</span>
                            </div>

                        </div>
                    </CardSection>

                    <div class="p-4 bg-white dark:bg-gray-900 border-t-2 border-gray-900 dark:border-gray-500 rounded-b-xl flex flex-col justify-center">
                        <div class="flex justify-between items-center">
                            <span class="text-xs font-black text-gray-900 dark:text-white uppercase tracking-widest">Grand Total</span>
                            <span class="text-2xl font-black text-blue-600 dark:text-blue-500 font-mono">{{ formatCurrency(calcGrandTotal) }}</span>
                        </div>
                        <div class="flex justify-between items-center text-xs font-bold mt-1.5 pt-1.5 border-t border-gray-200 dark:border-gray-700 text-gray-500 font-mono">
                            <span>Grand Total (IDR Base)</span>
                            <span>{{ formatCurrencyCode(calcGrandTotal * (form.exchange_rate || 1), 'IDR') }}</span>
                        </div>
                    </div>
                </CardWrapper>

            </div>

            <!-- Spacer to prevent content from being hidden behind sticky footer -->
            <div class="h-10"></div>

            <FloatingFormActions 
                :cancelHref="order ? route('admin.sales-orders.show', order.order_id) : route('admin.invoices.index')" 
                saveLabel="Simpan Faktur" 
                :isProcessing="form.processing"
            />

        </form>
    </AuthenticatedLayout>
</template>

