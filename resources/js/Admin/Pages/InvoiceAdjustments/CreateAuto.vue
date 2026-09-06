<script setup>
import { ref, computed, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';

import InputNumber from 'primevue/inputnumber';
import Divider from 'primevue/divider';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import { 
    Save, AlertTriangle, Calculator, Package, Plus, Trash2, Settings2, Truck,
    FileText, ChevronDown, ChevronUp, MinusCircle, Contact, User, MapPin, Mail, Receipt, Wallet, CreditCard, Zap, Users, Calendar
} from 'lucide-vue-next';

const props = defineProps({
    invoice: Object,
    products: Array,
    taxes: Array,
    clients: Array,
    salesUsers: Array,
    currencies: Array
});

const toast = useToast();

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

const initialProducts = props.invoice.items.map(item => ({
    product_id: item.product_id,
    quantity: parseFloat(item.quantity),
    price_per_unit: parseFloat(item.price_per_unit),
    discounts: item.discounts ? [...item.discounts] : [], 
    selected: false
}));

const initialCosts = props.invoice.additional_costs ? props.invoice.additional_costs.map(c => ({
    description: c.description, amount: parseFloat(c.amount)
})) : [];

const form = useForm({
    client_id: props.invoice.client_id,
    order_date: new Date(props.invoice.order_date),
    due_date: new Date(props.invoice.due_date),
    employee_id_sales: props.invoice.employee_id_sales,
    serving_employee_id: props.invoice.serving_employee_id,
    primary_commission_percentage: props.invoice.primary_commission_percentage ?? 100,
    serving_commission_percentage: props.invoice.serving_commission_percentage ?? 0,
    total_coly: props.invoice.total_coly || 1,

    products: initialProducts,
    additional_costs: initialCosts,

    discount_percentage: props.invoice.discount_percentage ? parseFloat(props.invoice.discount_percentage) : null,
    discount_amount: props.invoice.discount_amount ? parseFloat(props.invoice.discount_amount) : null,

    apply_disc_fee: props.invoice.apply_disc_fee,
    disc_fee_percent: props.invoice.disc_fee_percent ? parseFloat(props.invoice.disc_fee_percent) : null,
    disc_fee_amount: props.invoice.disc_fee_amount ? parseFloat(props.invoice.disc_fee_amount) : null,
    
    apply_rounding_discount: props.invoice.apply_rounding_discount,
    rounding_discount_amount: props.invoice.rounding_discount_amount ? parseFloat(props.invoice.rounding_discount_amount) : null,
    
    use_custom_dpp_factor: props.invoice.use_custom_dpp_factor,
    custom_dpp_factor: props.invoice.custom_dpp_factor ? parseFloat(props.invoice.custom_dpp_factor) : (11/12),
    
    tax_id: props.invoice.tax_id || null,
    currency_code: props.invoice.currency_code || 'IDR',
    exchange_rate: props.invoice.exchange_rate || 1,
    
    notes: '',
    document_notes: props.invoice.notes || ''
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
            if (item.price_per_unit > 0) {
                const baseIdr = item.price_per_unit * oldRate;
                item.price_per_unit = parseFloat((baseIdr / newRate).toFixed(6));
            }
        });
    }
});

const clientOptions = computed(() => props.clients.map(c => ({ label: c.client_name, value: c.client_id })));
const salesOptions = computed(() => [
    { label: '— Sistem Default —', value: null },
    ...props.salesUsers.map(s => ({ label: s.full_name, value: s.user_id }))
]);
const productOptions = computed(() => props.products.map(p => ({ label: `[${p.product_code || '-'}] ${p.product_name} (${p.unit ? p.unit.name : '-'})`, value: p.product_id })));
const taxOptions = computed(() => props.taxes.map(t => ({ label: `${t.name} (${t.rate}%)`, value: t.id })));
const currencyOptions = computed(() => props.currencies.map(c => ({ label: `${c.code} - ${c.name}`, value: c.code })));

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

const addRow = () => form.products.push({ product_id: null, quantity: 1, price_per_unit: 0, discounts: [], selected: false });
const removeRow = (idx) => form.products.splice(idx, 1);
const addCost = () => form.additional_costs.push({ description: '', amount: 0 });
const removeCost = (idx) => form.additional_costs.splice(idx, 1);

const addDiscount = (idx) => form.products[idx].discounts.push(0);
const removeDiscount = (idx, dIdx) => form.products[idx].discounts.splice(dIdx, 1);


const selectAllItems = ref(false);
const bulkDiscountInput = ref('');
const toggleSelectAll = () => form.products.forEach(item => item.selected = selectAllItems.value);
const applyBulkDiscount = () => {
    if (!bulkDiscountInput.value) return;
    const hasSelected = form.products.some(item => item.selected);
    if (!hasSelected) {
        toast.add({ severity: 'warn', summary: 'Peringatan', detail: 'Silakan centang/pilih produk yang ingin diberi diskon terlebih dahulu.', life: 3000 });
        return;
    }
    const parsedDiscounts = String(bulkDiscountInput.value).split('+').map(d => parseFloat(d.trim())).filter(d => !isNaN(d) && d > 0);
    form.products.forEach(item => {
        if (item.selected) item.discounts = [...parsedDiscounts];
    });
    bulkDiscountInput.value = '';
    selectAllItems.value = false;
    form.products.forEach(item => item.selected = false);
};

const onProductSelect = (index) => {
    const prodId = form.products[index].product_id;
    if (!prodId) return;
    const prod = props.products.find(p => String(p.product_id) === String(prodId));
    if (prod) {
        const basePrice = parseFloat(prod.selling_price) || 0;
        form.products[index].price_per_unit = parseFloat((basePrice / (form.exchange_rate || 1)).toFixed(6));
    }
};

const getProductUnit = (prodId) => {
    if (!prodId) return '';
    const prod = props.products.find(p => String(p.product_id) === String(prodId));
    return prod && prod.unit ? prod.unit.name : '';
};

const getItemFinalPrice = (item) => {
    let price = item.price_per_unit || 0;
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
    const baseAfterGlobal = Math.max(0, calcSubtotalProducts.value - calcDiscountAmount.value);
    if (form.disc_fee_percent > 0) return roundCurrency(baseAfterGlobal * (form.disc_fee_percent / 100));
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

const calcGrandTotalBaru = computed(() => calcTaxableBase.value + calcTaxAmount.value + calcAdditionalCostsTotal.value);
const diffAmount = computed(() => calcGrandTotalBaru.value - parseFloat(props.invoice.total_amount));
const baseDiffAmount = computed(() => {
    const oldBase = parseFloat(props.invoice.total_amount) * parseFloat(props.invoice.exchange_rate || 1);
    const newBase = calcGrandTotalBaru.value * parseFloat(form.exchange_rate || 1);
    return newBase - oldBase;
});
const hasHeaderChanges = computed(() => {
    const formatDt = d => {
        if (!d) return null;
        const dt = new Date(d);
        return `${dt.getFullYear()}-${String(dt.getMonth() + 1).padStart(2, '0')}-${String(dt.getDate()).padStart(2, '0')}`;
    };
    return String(form.client_id || '') !== String(props.invoice.client_id || '') || 
           String(form.employee_id_sales || '') !== String(props.invoice.employee_id_sales || '') || 
           String(form.serving_employee_id || '') !== String(props.invoice.serving_employee_id || '') ||
           Math.abs(parseFloat(form.primary_commission_percentage || 100) - parseFloat(props.invoice.primary_commission_percentage || 100)) > 0.01 ||
           Math.abs(parseFloat(form.serving_commission_percentage || 0) - parseFloat(props.invoice.serving_commission_percentage || 0)) > 0.01 ||
           formatDt(form.order_date) !== formatDt(props.invoice.order_date) || 
           formatDt(form.due_date) !== formatDt(props.invoice.due_date) || 
           parseInt(form.total_coly || 1) !== parseInt(props.invoice.total_coly || 1) ||
           (form.document_notes || '').trim() !== (props.invoice.notes || '').trim();
});

const hasItemChanges = computed(() => {
    const initialItems = props.invoice.items || [];
    if (form.products.length !== initialItems.length) return true;
    for (let i = 0; i < form.products.length; i++) {
        const cur = form.products[i];
        const init = initialItems[i];
        if (!init) return true;
        if (String(cur.product_id || '') !== String(init.product_id || '')) return true;
        if (Math.abs(parseFloat(cur.quantity || 0) - parseFloat(init.quantity || 0)) > 0.0001) return true;
        if (Math.abs(parseFloat(cur.price_per_unit || 0) - parseFloat(init.price_per_unit || 0)) > 0.01) return true;
        
        const curDisc = (cur.discounts || []).map(d => parseFloat(d) || 0).filter(d => d > 0);
        const initDisc = (init.discounts || []).map(d => parseFloat(d) || 0).filter(d => d > 0);
        if (curDisc.length !== initDisc.length) return true;
        if (curDisc.some((v, idx) => Math.abs(v - initDisc[idx]) > 0.01)) return true;
    }
    return false;
});

const hasOptionsChanges = computed(() => {
    const initialCosts = props.invoice.additional_costs || [];
    const costChanged = form.additional_costs.length !== initialCosts.length ||
        form.additional_costs.some((c, idx) => {
            const init = initialCosts[idx];
            return !init || (c.description || '').trim() !== (init.description || '').trim() || Math.abs(parseFloat(c.amount || 0) - parseFloat(init.amount || 0)) > 0.01;
        });

    const dppFactorChanged = Boolean(form.use_custom_dpp_factor) !== Boolean(props.invoice.use_custom_dpp_factor) ||
        (Boolean(form.use_custom_dpp_factor) && Math.abs(parseFloat(form.custom_dpp_factor || 0) - parseFloat(props.invoice.custom_dpp_factor || (11/12))) > 0.0001);

    return String(form.tax_id || '') !== String(props.invoice.tax_id || '') ||
           Math.abs(parseFloat(form.discount_percentage || 0) - parseFloat(props.invoice.discount_percentage || 0)) > 0.01 ||
           Math.abs(parseFloat(form.discount_amount || 0) - parseFloat(props.invoice.discount_amount || 0)) > 0.01 ||
           Boolean(form.apply_disc_fee) !== Boolean(props.invoice.apply_disc_fee) ||
           (Boolean(form.apply_disc_fee) && Math.abs(parseFloat(form.disc_fee_percent || 0) - parseFloat(props.invoice.disc_fee_percent || 0)) > 0.01) ||
           (Boolean(form.apply_disc_fee) && Math.abs(parseFloat(form.disc_fee_amount || 0) - parseFloat(props.invoice.disc_fee_amount || 0)) > 0.01) ||
           Boolean(form.apply_rounding_discount) !== Boolean(props.invoice.apply_rounding_discount) ||
           (Boolean(form.apply_rounding_discount) && Math.abs(parseFloat(form.rounding_discount_amount || 0) - parseFloat(props.invoice.rounding_discount_amount || 0)) > 0.01) ||
           dppFactorChanged ||
           costChanged;
});

const hasAnyChanges = computed(() => {
    return Math.abs(baseDiffAmount.value) >= 1 || hasHeaderChanges.value || hasItemChanges.value || hasOptionsChanges.value;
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
const showAdvanced = ref(false);

const showConfirmModal = ref(false);
const modalNotesError = ref('');

const openConfirmModal = () => {
    form.clearErrors();
    let hasError = false;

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
        toast.add({ severity: 'warn', summary: 'Peringatan', detail: 'Silakan lengkapi data barang yang bertanda merah.', life: 4000 });
        return;
    }

    if (!hasAnyChanges.value) {
        toast.add({ severity: 'warn', summary: 'Peringatan', detail: 'Tidak ada perubahan selisih atau atribut pada faktur. Koreksi dibatalkan.', life: 4000 });
        return;
    }

    modalNotesError.value = '';
    showConfirmModal.value = true;
};

const executeSubmit = () => {
    modalNotesError.value = '';
    if (!form.notes || !form.notes.trim()) {
        modalNotesError.value = 'Alasan revisi / penyesuaian dokumen wajib diisi.';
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
    })).post(route('admin.invoice-adjustments.store.auto', props.invoice.invoice_id), {
        onSuccess: () => {
            showConfirmModal.value = false;
        }
    });
};
</script>

<template>
    <Head :title="`Revisi Sistem: ${invoice.invoice_number}`" />

    <AuthenticatedLayout>
        <PageHeader title="Revisi Sistem & Rincian Item (Auto Adjustment)" subtitle="Ubah kuantitas, harga, atau atribut dokumen. Sistem otomatis menghitung selisih dan membuat Nota Penyesuaian.">
            <BackButton :href="route('admin.invoices.show', invoice.invoice_id)" />
        </PageHeader>

        <div class="bg-amber-50 dark:bg-amber-900/20 border-l-4 border-amber-500 p-4 rounded-r-xl mb-6 shadow-sm flex items-start gap-3">
            <AlertTriangle class="text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
            <div>
                <h4 class="font-bold text-amber-800 dark:text-amber-300">Mode Rekonsiliasi Otomatis Aktif</h4>
                <p class="text-sm text-amber-700 dark:text-amber-400 mt-0.5 leading-relaxed">
                    Perubahan yang Anda lakukan di bawah ini <strong>tidak akan menimpa</strong> total finansial dokumen asli secara diam-diam. Sistem akan mendeteksi selisih akhir, dan secara otomatis menerbitkan Debit/Credit Note sebagai jejak audit akuntansi yang sah.
                </p>
            </div>
        </div>

        <form @submit.prevent="openConfirmModal" class="w-full space-y-6">

            <!-- BAGIAN KREDENSIAL PENAGIHAN SAMA DENGAN EDIT.VUE -->
            <CardWrapper>
                <CardSection title="Kredensial Penagihan" :icon="FileText">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
                        
                        <!-- Sub-Section 1: Pelanggan -->
                        <div class="space-y-3.5 bg-gray-50/70 dark:bg-gray-800/40 p-4 rounded-xl border border-gray-200/80 dark:border-gray-700/60 shadow-xs">
                            <div class="flex items-center gap-2 pb-2.5 border-b border-gray-200 dark:border-gray-700">
                                <User :size="16" class="text-indigo-500 dark:text-indigo-400" />
                                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Pelanggan</h5>
                            </div>
                            <SelectInput 
                                v-model="form.client_id" 
                                :options="clientOptions" 
                                label="Pelanggan (Terkunci)" 
                                required 
                                disabled
                                placeholder="Pilih Pelanggan..." 
                                :errorMessage="form.errors.client_id"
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
                <CardSection title="Rincian Item Penyesuaian" :icon="Package">
                    
                    <!-- Bulk Discount Section -->
                    <div class="flex flex-col sm:flex-row items-center gap-3 mb-4 bg-white dark:bg-gray-800 p-3 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm">
                        <span class="text-[11px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 flex items-center gap-1 w-full sm:w-auto">
                            <Zap class="text-blue-500" :size="14" /> Bulk Diskon Bertingkat:
                        </span>
                        <div class="flex gap-2 w-full sm:w-auto">
                            <TextInput v-model="bulkDiscountInput" placeholder="Cth: 10+5" class="w-full sm:w-32" />
                            <SecondaryButton type="button" @click="applyBulkDiscount" label="Terapkan" class="shrink-0" title="Centang barang yang ingin didiskon" />
                        </div>
                    </div>

                    <!-- Desktop View (hidden on mobile) -->
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg custom-scrollbar hidden md:block">
                        <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400">
                            <thead class="text-[11px] text-gray-700 uppercase bg-gray-100 dark:bg-gray-800 dark:text-gray-300 whitespace-nowrap">
                                <tr>
                                    <th class="px-3 py-3 border-b dark:border-gray-700 w-10 text-center">
                                        <input type="checkbox" v-model="selectAllItems" @change="toggleSelectAll" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                                    </th>
                                    <th class="px-3 py-3 border-b dark:border-gray-700 min-w-[280px]">Pilih Produk</th>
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
                                    </td>
                                    <td class="px-3 py-3 bg-gray-50/30 dark:bg-gray-800/10 border-x border-gray-100 dark:border-gray-800">
                                        <div class="flex flex-col gap-1 items-center">
                                            <InputNumber v-model="item.quantity" :min="0.01" fluid :maxFractionDigits="2" :pt="{ pcInputText: { root: { class: '!text-center' } } }" />
                                            <span v-if="getProductUnit(item.product_id)" class="text-[10px] font-bold text-gray-500 bg-gray-200/70 dark:bg-gray-700 px-1.5 py-0.5 rounded">{{ getProductUnit(item.product_id) }}</span>
                                        </div>
                                        <span v-if="form.errors[`products.${index}.quantity`]" class="text-xs text-red-500 mt-1 block">{{ form.errors[`products.${index}.quantity`] }}</span>
                                    </td>
                                    <td class="px-3 py-3">
                                        <CurrencyInput v-model="item.price_per_unit" />
                                    </td>
                                    <td class="px-3 py-3">
                                        <div class="flex flex-wrap gap-1.5 items-center">
                                            <div v-for="(disc, dIdx) in item.discounts" :key="dIdx" class="flex items-center gap-0.5 bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
                                                <InputNumber v-model="item.discounts[dIdx]" :min="0" :max="100" suffix="%" :minFractionDigits="0" :maxFractionDigits="2" :pt="{ pcInputText: { root: { class: '!w-16 !text-xs !py-1.5 !px-2 !text-center' } } }" />
                                                <button type="button" @click="removeDiscount(index, dIdx)" class="p-1 text-red-400 hover:text-red-600 transition-colors pr-1.5"><MinusCircle :size="14" /></button>
                                            </div>
                                            <button type="button" @click="addDiscount(index)" class="h-8 px-2 text-[10px] font-bold text-blue-600 border border-dashed border-blue-300 rounded-lg"><Plus :size="10" class="inline" /> Disc</button>
                                        </div>
                                        <p v-if="item.discounts && item.discounts.length > 0" class="text-[10px] text-gray-500 mt-1.5 font-semibold">Netto: {{ formatCurrency(getItemFinalPrice(item)) }}/unit</p>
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
                                    <td colspan="5" class="px-3 py-3 text-right text-sm text-gray-700 dark:text-gray-300 uppercase tracking-wider">Subtotal Penyesuaian Barang</td>
                                    <td class="px-3 py-3 text-right text-sm text-blue-600 dark:text-blue-400 whitespace-nowrap">{{ formatCurrency(calcSubtotalProducts) }}</td>
                                    <td></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile View (hidden on desktop) -->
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
                                        <label class="text-[10px] font-bold text-gray-500 uppercase mb-1 block">Harga Jual</label>
                                        <CurrencyInput v-model="item.price_per_unit" />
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
                                    <p v-if="item.discounts && item.discounts.length > 0" class="text-[10px] text-blue-500 mt-2 font-bold">Harga Netto: {{ formatCurrency(getItemFinalPrice(item)) }}</p>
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
                
                <div class="space-y-6">
                    <CardWrapper>
                        <div class="p-4 border-b border-gray-100 dark:border-gray-800 flex justify-between items-center bg-gray-50/50 dark:bg-gray-800/30">
                            <h3 class="font-bold flex items-center gap-2 text-gray-700 dark:text-gray-300"><Truck :size="18" class="text-indigo-500" /> Biaya Tambahan Baru</h3>
                            <button type="button" @click="addCost" class="text-xs font-bold text-blue-600 dark:text-blue-400 bg-blue-50 dark:bg-blue-900/30 px-3 py-1.5 rounded-lg hover:bg-blue-100 dark:hover:bg-blue-900/50 transition-colors flex items-center gap-1">
                                <Plus :size="14" /> Tambah
                            </button>
                        </div>
                        <div class="p-4 space-y-4">
                            <div v-for="(cost, cIdx) in form.additional_costs" :key="cIdx" class="flex gap-4 items-start bg-white dark:bg-gray-900 p-3 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm">
                                <div class="flex-1 space-y-1">
                                    <label class="text-[10px] font-bold text-gray-500 uppercase tracking-wider block">Keterangan Biaya</label>
                                    <TextInput v-model="cost.description" placeholder="Cth: Ongkir" class="w-full" />
                                </div>
                                <div class="w-1/3 space-y-1">
                                    <label class="text-[10px] font-bold text-gray-500 uppercase tracking-wider block">Nominal</label>
                                    <CurrencyInput v-model="cost.amount" class="w-full" />
                                </div>
                                <button type="button" @click="removeCost(cIdx)" class="text-red-500 hover:text-red-700 mt-6 p-2 bg-red-50 dark:bg-red-900/30 rounded-lg transition-colors">
                                    <Trash2 :size="18" />
                                </button>
                            </div>
                            <div v-if="form.additional_costs.length === 0" class="text-center py-6 text-gray-400 dark:text-gray-500 text-sm italic">
                                Belum ada biaya tambahan (opsional)
                            </div>
                        </div>
                    </CardWrapper>

                    <CardWrapper>
                        <div class="p-4"><TextareaInput v-model="form.document_notes" label="Catatan Dokumen Faktur (Dicetak di PDF)" :rows="3" /></div>
                    </CardWrapper>
                </div>

                <!-- KALKULATOR TAX SAMA SEPERTI EDIT.VUE -->
                <CardWrapper class="sticky top-6 border-t-4 border-t-indigo-500 shadow-xl">
                    <div class="p-4">
                        <h3 class="font-black text-lg mb-3 text-gray-900 border-b pb-2">Kalkulasi Tagihan (Adjustment)</h3>
                        
                        <div class="space-y-2.5 text-sm text-gray-600 dark:text-gray-400">
                            <div class="flex justify-between">
                                <span>Subtotal Items ({{ form.products.length }} baris)</span>
                                <span class="font-semibold text-gray-900 dark:text-white">{{ formatCurrency(calcSubtotalProducts) }}</span>
                            </div>

                            <div class="flex flex-col gap-1.5">
                                <CheckboxInput v-model="form.apply_disc_fee" label="Terapkan Diskon Dokumen" />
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

                            <div class="flex flex-col gap-1.5">
                                <CheckboxInput v-model="form.apply_rounding_discount" label="Terapkan Pembulatan Harga" />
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

                            <Divider class="!my-1.5" />

                            <div class="flex justify-between text-sm">
                                <span class="text-gray-500">Nilai Bersih (Taxable Base)</span>
                                <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(calcTaxableBase) }}</span>
                            </div>

                            <div class="space-y-2 pt-1.5">
                                <SelectInput 
                                    v-model="form.tax_id" 
                                    :options="taxOptions" 
                                    placeholder="Tanpa Pajak / Non-PKP" 
                                    :errorMessage="form.errors.tax_id" 
                                />
                                
                                <div v-if="form.tax_id" class="mt-2 p-3 bg-gray-50/50 dark:bg-gray-800/30 border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
                                    <div class="flex justify-between text-sm mb-2">
                                        <span class="text-gray-500">DPP</span>
                                        <span class="font-bold text-gray-900 dark:text-white">{{ formatCurrency(calcDpp) }}</span>
                                    </div>
                                    
                                    <div class="flex flex-col gap-1 mb-2 pl-3 border-l-2 border-indigo-200 dark:border-indigo-800">
                                        <CheckboxInput v-model="form.use_custom_dpp_factor" label="Override Faktor DPP (Cth: 11/12)" class="!text-xs" />
                                        <div v-if="form.use_custom_dpp_factor" class="flex gap-2 items-center mt-1">
                                            <TextInput v-model="customDppFactorStr" placeholder="11/12 atau desimal" class="!font-mono !text-xs w-2/3" />
                                            <span class="text-[10px] text-gray-500 font-mono italic">={{ Number(form.custom_dpp_factor).toFixed(4) }}</span>
                                        </div>
                                    </div>

                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-500">Pajak Keluaran (PPN)</span>
                                        <span class="font-bold text-indigo-600 dark:text-indigo-400">+ {{ formatCurrency(calcTaxAmount) }}</span>
                                    </div>
                                </div>
                            </div>

                            <div v-if="calcAdditionalCostsTotal > 0" class="flex justify-between text-sm pt-1.5">
                                <span class="text-gray-500">Biaya Tambahan</span>
                                <span class="font-bold text-blue-600 dark:text-blue-400">+ {{ formatCurrency(calcAdditionalCostsTotal) }}</span>
                            </div>

                            <Divider class="!my-1.5" />

                            <div class="flex justify-between text-sm mb-3">
                                <span>Tagihan Lama</span>
                                <span class="font-bold font-mono line-through opacity-60">{{ formatCurrencyCode(invoice.total_amount * (invoice.exchange_rate || 1), 'IDR') }}</span>
                            </div>

                            <div class="flex justify-between text-indigo-800 font-black bg-indigo-100 p-3 rounded shadow-inner">
                                <span>Proyeksi Tagihan Baru</span>
                                <span class="font-mono text-xl">{{ formatCurrencyCode(calcGrandTotalBaru * (form.exchange_rate || 1), 'IDR') }}</span>
                            </div>
                        </div>

                        <div class="p-3 mt-4 rounded-lg border text-center" :class="baseDiffAmount > 0 ? 'bg-blue-50 border-blue-200 text-blue-800' : (baseDiffAmount < 0 ? 'bg-red-50 border-red-200 text-red-800' : (hasAnyChanges ? 'bg-indigo-50 border-indigo-200 text-indigo-800' : 'bg-gray-100 border-gray-300 text-gray-500'))">
                            <p class="text-[10px] font-bold uppercase tracking-widest mb-1">Tindakan Otomatis Sistem:</p>
                            <div v-if="Math.abs(baseDiffAmount) < 1">
                                <span class="font-black text-sm" :class="hasAnyChanges ? 'text-indigo-700 dark:text-indigo-300' : 'text-gray-500'">
                                    {{ hasAnyChanges ? 'PENYESUAIAN ATRIBUT / CATATAN' : 'TIDAK ADA PERUBAHAN' }}
                                </span>
                                <p class="text-[10px] mt-0.5">{{ hasAnyChanges ? 'Menyimpan perubahan atribut/catatan faktur.' : 'Data faktur belum ada yang diubah.' }}</p>
                            </div>
                            <div v-else>
                                <span class="text-xl font-black font-mono tracking-tighter">{{ formatCurrencyCode(Math.abs(baseDiffAmount), 'IDR') }}</span>
                                <p class="text-xs font-bold mt-1">
                                    ➔ Menerbitkan <strong class="uppercase">{{ baseDiffAmount > 0 ? 'DEBIT NOTE (+)' : 'CREDIT NOTE (-)' }}</strong>
                                </p>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-gray-100 flex justify-end">
                            <PrimaryButton type="button" @click="openConfirmModal" :icon="Save" label="Eksekusi Rekonsiliasi" :isLoading="form.processing" :disabled="!hasAnyChanges" class="w-full justify-center py-2 text-sm !bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md" />
                        </div>
                    </div>
                </CardWrapper>

            </div>
        </form>

        <!-- BOTTOM SHEET MODAL POPUP ALASAN PENYESUAIAN / REVISI -->
        <BottomSheet :show="showConfirmModal" header="Konfirmasi & Alasan Penyesuaian" maxWidth="32rem" @close="showConfirmModal = false">
            <div class="space-y-4 pt-1">
                <div class="p-3 rounded-lg border text-xs leading-relaxed" :class="baseDiffAmount > 0 ? 'bg-blue-50 border-blue-200 text-blue-800' : (baseDiffAmount < 0 ? 'bg-red-50 border-red-200 text-red-800' : 'bg-indigo-50 border-indigo-200 text-indigo-800')">
                    <p class="font-bold flex items-center gap-1.5 mb-1">
                        <AlertTriangle :size="14" /> Tindakan Rekonsiliasi:
                    </p>
                    <span v-if="baseDiffAmount > 0">
                        Sistem akan menerbitkan <strong>DEBIT NOTE (+)</strong> senilai <strong>{{ formatCurrencyCode(Math.abs(baseDiffAmount), 'IDR') }}</strong>.
                    </span>
                    <span v-else-if="baseDiffAmount < 0">
                        Sistem akan menerbitkan <strong>CREDIT NOTE (-)</strong> senilai <strong>{{ formatCurrencyCode(Math.abs(baseDiffAmount), 'IDR') }}</strong>.
                    </span>
                    <span v-else>
                        Perubahan atribut / catatan faktur akan disimpan sebagai riwayat revisi tanpa penerbitan nota selisih finansial.
                    </span>
                </div>

                <div>
                    <TextareaInput 
                        v-model="form.notes" 
                        label="Alasan Revisi / Penyesuaian Dokumen *" 
                        required 
                        :rows="3" 
                        placeholder="Tuliskan alasan penyesuaian/revisi dokumen ini (Cth: Pengurangan qty karena barang rusak, revisi sales, koreksi catatan faktur, dll)..." 
                        :errorMessage="modalNotesError || form.errors.notes" 
                    />
                    <p class="text-[11px] text-gray-500 mt-1 italic">
                        * Catatan alasan ini wajib diisi dan akan dicatat permanen pada Log Activity & Timeline Dokumen.
                    </p>
                </div>

                <div class="flex justify-end gap-2 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showConfirmModal = false" :disabled="form.processing" />
                    <PrimaryButton 
                        label="Konfirmasi & Eksekusi" 
                        :icon="Save" 
                        :isLoading="form.processing" 
                        @click="executeSubmit" 
                        class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
