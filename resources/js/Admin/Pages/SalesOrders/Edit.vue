<script setup>
import { computed, ref, watch, nextTick } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import axios from 'axios';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import ToggleSwitch from 'primevue/toggleswitch';
import InputNumber from 'primevue/inputnumber';
import Popover from 'primevue/popover';
import { FileText, ShoppingBag, Plus, Trash2, Tag, Receipt, Save, Contact, User, MapPin, CreditCard, Calendar, Users } from 'lucide-vue-next';

const props = defineProps({
    order: Object,
    clients: Array,
    products: Array,
    salesUsers: Array
});

const discountTypeOptions = [
    { label: '%', value: 'percentage' },
    { label: 'Rp', value: 'fixed' }
];

const { hasRole } = usePermissions();
const page = usePage();
const isSales = hasRole('sales');

const getCleanNotes = (notesStr) => {
    if (!notesStr) return '';
    return notesStr.split('\n')
        .filter(line => !line.trim().startsWith('[Sistem:'))
        .join('\n')
        .trim();
};

const form = useForm({
    client_id: props.order.client_id,
    order_date: new Date(props.order.order_date),
    due_date: props.order.due_date ? new Date(props.order.due_date) : null,
    sales_id: isSales ? page.props.auth.user.employee_id : props.order.employee_id_sales,
    serving_employee_id: props.order.serving_employee_id,
    primary_commission_percentage: props.order.primary_commission_percentage ?? 100,
    serving_commission_percentage: props.order.serving_commission_percentage ?? 0,
    notes: getCleanNotes(props.order.notes),
    
    // Header Discounts & Fees
    subtotal: parseFloat(props.order.subtotal) || 0,
    discount_percentage: parseFloat(props.order.discount_percentage) || 0,
    discount_amount: parseFloat(props.order.discount_amount) || 0,
    apply_disc_fee: Boolean(props.order.apply_disc_fee),
    disc_fee_percent: parseFloat(props.order.disc_fee_percent) || null,
    disc_fee_amount: parseFloat(props.order.disc_fee_amount) || null,
    apply_rounding_discount: Boolean(props.order.apply_rounding_discount),
    rounding_discount_amount: parseFloat(props.order.rounding_discount_amount) || null,
    use_custom_dpp_factor: Boolean(props.order.use_custom_dpp_factor),
    custom_dpp_factor: parseFloat(props.order.custom_dpp_factor) || null,
    taxable_amount: parseFloat(props.order.taxable_amount) || null,
    dpp: parseFloat(props.order.dpp) || null,
    ppn: parseFloat(props.order.ppn) || null,
    total_amount: parseFloat(props.order.total_amount) || 0,
    products: props.order.items.map(item => ({
        product_id: item.product_id,
        quantity: parseFloat(item.quantity),
        selling_price: parseFloat(item.price_per_unit) || 0,
        unit_name: item.product?.unit?.name || 'Pcs',
        discounts: item.discounts ? [...item.discounts] : [],
        subtotal: parseFloat(item.subtotal) || 0
    }))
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

const parseDate = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const submitOrder = (isDraft = false) => {
    if (!isDraft && form.products.some(p => !p.product_id)) {
        return alert("Mohon pilih katalog item produk dengan lengkap.");
    }

    const productsToSend = isDraft 
        ? form.products.filter(p => p.product_id !== null && p.product_id !== '') 
        : form.products;

    form.transform(data => ({
        ...data,
        products: productsToSend,
        is_draft: isDraft,
        order_date: parseDate(data.order_date),
        due_date: parseDate(data.due_date)
    })).put(route('admin.sales-orders.update', props.order.order_id));
};

watch(() => form.sales_id, (newVal) => {
    if (isSales && newVal !== page.props.auth.user.employee_id) {
        form.sales_id = page.props.auth.user.employee_id;
    }
}, { immediate: true });

const clientOptions = computed(() => props.clients.map(c => ({ label: c.client_name, value: c.client_id })));
const salesOptions = computed(() => {
    const list = props.salesUsers.map(s => ({ label: `${s.first_name} ${s.last_name || ''}`.trim(), value: s.id }));
    const currentUser = page.props.auth.user;
    if (isSales && currentUser && currentUser.employee_id && !list.some(s => s.value === currentUser.employee_id)) {
        list.push({ label: currentUser.full_name, value: currentUser.employee_id });
    }
    return list;
});
const productOptions = computed(() => props.products.map(p => ({ label: `[${p.product_code || '-'}] ${p.product_name} (Stok: ${parseFloat(p.stock_quantity||0).toFixed(2)})`, value: p.product_id })));

const predictedOrderNumber = ref(props.order.order_number);

const predictNumber = async () => {
    try {
        const dObj = form.order_date;
        const parseDate = (dObj) => {
            if (!dObj) return null;
            const d = new Date(dObj);
            return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
        };
        const dateStr = parseDate(dObj);
        
        const oldOrderDate = new Date(props.order.order_date);
        const oldDateStr = parseDate(oldOrderDate);
        
        // Only predict if date or sales changes
        if (dateStr === oldDateStr && form.sales_id == props.order.employee_id_sales) {
            predictedOrderNumber.value = props.order.order_number;
            return;
        }
        
        const res = await axios.get(route('admin.sales-orders.predict-number', {
            order_date: dateStr,
            sales_id: form.sales_id || ''
        }));
        predictedOrderNumber.value = res.data.predicted_number;
    } catch (e) {
        predictedOrderNumber.value = 'Gagal memprediksi nomor';
    }
};

watch(() => [form.order_date, form.sales_id], () => { predictNumber(); }, { immediate: true });

const addRow = () => form.products.push({ product_id: null, quantity: 1, selling_price: 0, unit_name: 'Pcs', discounts: [], subtotal: 0 });
const removeRow = (idx) => form.products.splice(idx, 1);

const onProductSelect = (idx) => {
    const selectedId = form.products[idx].product_id;
    if (!selectedId) {
        form.products[idx].selling_price = 0;
        form.products[idx].unit_name = 'Pcs';
        return;
    }
    const prod = props.products.find(p => p.product_id === selectedId);
    if (prod) {
        form.products[idx].selling_price = parseFloat(prod.selling_price) || 0;
        form.products[idx].unit_name = prod.unit?.name || 'Pcs';
        form.products[idx].discounts = [];
    }
};

const calcItemDiscount = (item) => {
    const baseTotal = (item.quantity || 0) * (item.selling_price || 0);
    let runningPrice = baseTotal;
    if (item.discounts && item.discounts.length > 0) {
        item.discounts.forEach(d => {
            const val = parseFloat(d.value) || 0;
            if (val > 0) {
                if (d.type === 'percentage') {
                    const discAmt = runningPrice * (val / 100);
                    runningPrice -= discAmt;
                } else {
                    runningPrice -= val;
                }
            }
        });
    }
    return baseTotal - Math.max(0, runningPrice);
};

const getRowSubtotal = (item) => {
    const baseTotal = (item.quantity || 0) * (item.selling_price || 0);
    const disc = calcItemDiscount(item);
    const finalSub = baseTotal - disc;
    item.subtotal = finalSub;
    return finalSub;
};

const addDiscount = (idx) => {
    form.products[idx].discounts.push({ type: 'percentage', value: 0 });
};
const removeDiscount = (idx, dIdx) => {
    form.products[idx].discounts.splice(dIdx, 1);
};

// Calculations
watch(() => [form.products, form.discount_percentage, form.discount_amount, form.apply_disc_fee, form.disc_fee_percent, form.disc_fee_amount, form.apply_rounding_discount, form.rounding_discount_amount], () => {
    
    // Subtotal from items
    let rawSubtotal = 0;
    form.products.forEach(p => { rawSubtotal += getRowSubtotal(p); });
    form.subtotal = rawSubtotal;

    // Header Discount 1
    if (form.discount_percentage > 0) {
        form.discount_amount = rawSubtotal * (form.discount_percentage / 100);
    }
    let afterDisc1 = rawSubtotal - (form.discount_amount || 0);

    // Header Disc Fee
    if (form.apply_disc_fee) {
        if (form.disc_fee_percent > 0) {
            form.disc_fee_amount = afterDisc1 * (form.disc_fee_percent / 100);
        }
        afterDisc1 -= (form.disc_fee_amount || 0);
    }

    // Rounding
    if (form.apply_rounding_discount) {
        afterDisc1 -= (form.rounding_discount_amount || 0);
    }

    form.total_amount = afterDisc1;

}, { deep: true, immediate: true });


const selectedClient = computed(() => {
    if (!form.client_id) return null;
    return props.clients.find(c => c.client_id === form.client_id);
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

</script>

<template>
    <Head :title="`Edit Client Order ${props.order.order_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Edit Client Order ${props.order.order_number}`" subtitle="Ubah detail pesanan jika ada perubahan.">
            <BackButton :href="route('admin.sales-orders.index')" />
        </PageHeader>

        <form @submit.prevent="submitOrder(false)" class="space-y-6">
            <CardWrapper>
                <CardSection title="Informasi Pemesan & Waktu" :icon="FileText">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
                        
                        <!-- Sub-Section 1: Pelanggan & Dokumen -->
                        <div class="space-y-3.5 bg-gray-50/70 dark:bg-gray-800/40 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs">
                            <div class="flex items-center gap-2 pb-2.5 border-b border-gray-200 dark:border-gray-700">
                                <User :size="16" class="text-indigo-500 dark:text-indigo-400" />
                                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Pelanggan & Dokumen</h5>
                            </div>
                            <SelectInput v-model="form.client_id" :options="clientOptions" label="Nama Pelanggan / Klien *" required placeholder="Pilih Pelanggan..." :errorMessage="form.errors.client_id" />
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">No. Dokumen (Prediksi)</label>
                                <div class="w-full h-10 px-3 py-2 border rounded-lg bg-gray-100 dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-500 font-mono text-sm flex items-center">
                                    {{ predictedOrderNumber }}
                                </div>
                            </div>
                        </div>

                        <!-- Sub-Section 2: Waktu Transaksi -->
                        <div class="space-y-3.5 bg-gray-50/70 dark:bg-gray-800/40 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs">
                            <div class="flex items-center gap-2 pb-2.5 border-b border-gray-200 dark:border-gray-700">
                                <Calendar :size="16" class="text-blue-500 dark:text-blue-400" />
                                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Waktu Transaksi</h5>
                            </div>
                            <DateInput v-model="form.order_date" label="Tanggal Transaksi *" required :errorMessage="form.errors.order_date" />
                            <DateInput v-model="form.due_date" label="Jatuh Tempo (Opsional)" :errorMessage="form.errors.due_date" />
                        </div>

                        <!-- Sub-Section 3: Tim Sales & Pembagian Komisi -->
                        <div class="space-y-3.5 bg-gray-50/70 dark:bg-gray-800/40 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs">
                            <div class="flex items-center gap-2 pb-2.5 border-b border-gray-200 dark:border-gray-700">
                                <Users :size="16" class="text-emerald-500 dark:text-emerald-400" />
                                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Tim Sales & Komisi</h5>
                            </div>
                            <div class="grid grid-cols-3 gap-2.5 items-start">
                                <div class="col-span-2">
                                    <SelectInput v-model="form.sales_id" :options="salesOptions" label="Sales Utama" placeholder="Sistem Default" :errorMessage="form.errors.sales_id" :disabled="isSales" />
                                </div>
                                <div class="col-span-1">
                                    <TextInput type="number" v-model="form.primary_commission_percentage" label="Komisi (%)" min="0" max="100" placeholder="100" :errorMessage="form.errors.primary_commission_percentage" />
                                </div>
                            </div>
                            <div class="grid grid-cols-3 gap-2.5 items-start">
                                <div class="col-span-2">
                                    <SelectInput v-model="form.serving_employee_id" :options="salesOptions" label="Sales Melayani" placeholder="Pilih Sales..." :errorMessage="form.errors.serving_employee_id" />
                                </div>
                                <div class="col-span-1">
                                    <TextInput type="number" v-model="form.serving_commission_percentage" label="Komisi (%)" min="0" max="100" placeholder="0" :errorMessage="form.errors.serving_commission_percentage" />
                                </div>
                            </div>
                        </div>

                    </div>
                </CardSection>

                <div v-if="selectedClient" class="p-6 bg-white dark:bg-gray-900 border-t border-gray-200 dark:border-gray-800 rounded-b-xl">
                    <div class="p-4 bg-blue-50 dark:bg-blue-900/10 rounded-lg border border-blue-200 dark:border-blue-800 shadow-sm text-sm">
                        <p class="text-blue-600 dark:text-blue-400 text-[10px] font-bold uppercase tracking-widest mb-3 flex items-center gap-1.5 animate-pulse">
                            <Contact :size="14" /> Informasi Pelanggan / Klien
                        </p>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <p class="font-medium text-gray-800 dark:text-gray-200 flex items-start gap-2">
                                <User class="text-gray-400 shrink-0" :size="18" /> 
                                <span>{{ selectedClient.person_in_charge || 'Tidak ada PIC' }} <br><span class="text-gray-500 text-xs">{{ selectedClient.phone_number || '-' }}</span></span>
                            </p>
                            <p class="text-gray-600 dark:text-gray-400 flex items-start gap-2 text-xs leading-snug">
                                <MapPin class="text-gray-400 shrink-0" :size="18" /> 
                                <span>{{ selectedClient.address || 'Alamat belum diatur' }}</span>
                            </p>
                            <p class="text-gray-600 dark:text-gray-400 flex items-start gap-2 text-xs leading-snug">
                                <CreditCard class="text-gray-400 shrink-0" :size="18" /> 
                                <span>
                                    Batas Kredit: <br>
                                    <strong class="text-gray-800 dark:text-gray-200 font-mono text-sm">
                                        {{ selectedClient.has_credit_limit ? formatCurrency(selectedClient.credit_limit) : 'Tanpa Batasan' }}
                                    </strong>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </CardWrapper>

            <CardWrapper>
                <CardSection title="Daftar Pembelian Item" :icon="ShoppingBag">
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg hidden md:block">
                        <table class="w-full text-left text-sm text-gray-600 table-fixed">
                            <thead class="bg-gray-50 dark:bg-gray-800 text-[11px] uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="p-3 pl-4 w-12 text-center">#</th>
                                    <th class="p-3 w-auto">Nama Item Produk</th>
                                    <th class="p-3 text-center w-36">Kuantitas</th>
                                    <th class="p-3 text-right w-44">Harga Jual (Rp)</th>
                                    <th class="p-3 text-center w-56">Diskon</th>
                                    <th class="p-3 text-right w-40">Subtotal</th>
                                    <th class="p-3 pr-6 w-20 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, idx) in form.products" :key="idx" class="align-middle hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="p-3 text-center text-sm font-bold text-gray-400">
                                        {{ idx + 1 }}
                                    </td>
                                    <td class="p-3">
                                        <SelectInput v-model="item.product_id" :options="productOptions" placeholder="Cari item..." @update:modelValue="onProductSelect(idx)" :errorMessage="form.errors[`products.${idx}.product_id`]" />
                                    </td>
                                    <td class="p-3">
                                        <div class="flex items-center gap-1.5">
                                            <InputNumber v-model="item.quantity" :min="0.01" fluid class="w-full font-mono text-center" :maxFractionDigits="2" :invalid="!!form.errors[`products.${idx}.quantity`]" />
                                            <span class="text-xs font-bold text-gray-500 uppercase shrink-0 min-w-[32px]">{{ item.unit_name || 'Pcs' }}</span>
                                        </div>
                                    </td>
                                    <td class="p-3 text-right">
                                        <CurrencyInput v-model="item.selling_price" :errorMessage="form.errors[`products.${idx}.selling_price`]" />
                                    </td>
                                    <td class="p-3 text-center">
                                        <div class="space-y-2">
                                            <div v-for="(d, dIdx) in item.discounts" :key="dIdx" class="flex items-center gap-2">
                                                <SelectInput v-model="d.type" :options="discountTypeOptions" :filter="false" :showClear="false" class="!w-20 shrink-0 text-xs" />
                                                <InputNumber v-model="d.value" :min="0" fluid class="flex-1 text-xs text-right" />
                                                <button type="button" @click="removeDiscount(idx, dIdx)" class="text-red-400 hover:text-red-600 p-1 shrink-0"><Trash2 size="16"/></button>
                                            </div>
                                            <button type="button" @click="addDiscount(idx)" class="text-xs text-blue-600 hover:text-blue-800 flex items-center justify-center w-full gap-1 p-1 border border-dashed border-blue-300 rounded bg-blue-50/50">
                                                <Plus size="12" /> Tambah Diskon
                                            </button>
                                        </div>
                                    </td>
                                    <td class="p-3 text-right font-black font-mono text-gray-900 dark:text-white">
                                        {{ formatCurrency(getRowSubtotal(item)) }}
                                    </td>
                                    <td class="p-3 pr-6 text-center">
                                        <TableActionButton :icon="Trash2" severity="danger" @click="removeRow(idx)" :disabled="form.products.length === 1" />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View (Tampil di HP saat < md) -->
                    <div class="block md:hidden space-y-4">
                        <div v-for="(item, idx) in form.products" :key="idx" class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50/50 dark:bg-gray-800/10 space-y-3">
                            <div class="flex justify-between items-center border-b border-gray-200 dark:border-gray-700 pb-2">
                                <span class="text-xs font-bold text-gray-400 uppercase">Item #{{ idx + 1 }}</span>
                                <TableActionButton :icon="Trash2" severity="danger" @click="removeRow(idx)" :disabled="form.products.length === 1" />
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Item Produk *</label>
                                <SelectInput v-model="item.product_id" :options="productOptions" placeholder="Cari item..." @update:modelValue="onProductSelect(idx)" :errorMessage="form.errors[`products.${idx}.product_id`]" />
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kuantitas</label>
                                    <div class="flex items-center gap-1.5">
                                        <InputNumber v-model="item.quantity" :min="0.01" fluid class="w-full font-mono text-center" :maxFractionDigits="2" :invalid="!!form.errors[`products.${idx}.quantity`]" />
                                        <span class="text-xs font-bold text-gray-500 uppercase shrink-0 min-w-[32px]">{{ item.unit_name || 'Pcs' }}</span>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Harga Jual</label>
                                    <CurrencyInput v-model="item.selling_price" :errorMessage="form.errors[`products.${idx}.selling_price`]" />
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Diskon</label>
                                <div class="space-y-2">
                                    <div v-for="(d, dIdx) in item.discounts" :key="dIdx" class="flex items-center gap-2">
                                        <SelectInput v-model="d.type" :options="discountTypeOptions" :filter="false" :showClear="false" class="!w-20 shrink-0 text-xs" />
                                        <InputNumber v-model="d.value" :min="0" fluid class="flex-1 text-xs text-right" />
                                        <button type="button" @click="removeDiscount(idx, dIdx)" class="text-red-400 hover:text-red-600 p-1"><Trash2 size="16"/></button>
                                    </div>
                                    <button type="button" @click="addDiscount(idx)" class="text-xs text-blue-600 hover:text-blue-800 flex items-center justify-center w-full gap-1 p-1 border border-dashed border-blue-300 rounded bg-blue-50/50">
                                        <Plus size="12" /> Tambah Diskon
                                    </button>
                                </div>
                            </div>
                            <div class="pt-2 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center font-bold">
                                <span class="text-xs text-gray-500 uppercase">Subtotal</span>
                                <span class="text-sm text-gray-900 dark:text-white font-mono">{{ formatCurrency(getRowSubtotal(item)) }}</span>
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 flex justify-between">
                        <SecondaryButton type="button" label="Tambah Baris" :icon="Plus" @click="addRow" />
                    </div>

                    <!-- RINGKASAN TOTAL TRANSAKSI -->
                    <div class="mt-8 flex flex-col md:flex-row justify-between items-start gap-8 bg-gray-50/50 dark:bg-gray-900/20 p-6 rounded-md border border-gray-200 dark:border-gray-800 shadow-2xs">
                        <div class="w-full md:w-1/2">
                            <TextareaInput v-model="form.notes" label="Catatan Penjualan" placeholder="Catatan internal atau khusus untuk klien..." rows="4" :errorMessage="form.errors.notes" />
                        </div>
                        <div class="w-full md:w-1/3 min-w-[300px]">
                            <div class="flex items-center gap-2 mb-4 text-gray-800 dark:text-gray-200">
                                <Receipt class="w-5 h-5 text-emerald-500" />
                                <h3 class="font-bold">Ringkasan Biaya</h3>
                            </div>
                            <div class="space-y-4">
                                <div class="flex justify-between items-center text-sm font-medium text-gray-600 dark:text-gray-400">
                                    <span>Subtotal Item</span>
                                    <span class="font-mono font-bold text-gray-900 dark:text-white">{{ formatCurrency(form.subtotal) }}</span>
                                </div>
                                
                                <div class="space-y-1.5 pt-1 border-t border-gray-100 dark:border-gray-800">
                                    <div class="flex justify-between text-xs font-semibold text-gray-600 dark:text-gray-400">
                                        <span>Diskon Global</span>
                                        <span v-if="form.discount_amount > 0" class="text-indigo-600 dark:text-indigo-400 font-mono">- {{ formatCurrency(form.discount_amount) }}</span>
                                    </div>
                                    <div class="grid grid-cols-5 gap-2">
                                        <div class="col-span-2">
                                            <InputNumber v-model="form.discount_percentage" :min="0" :max="100" fluid suffix="%" class="w-full text-right font-mono text-sm" />
                                        </div>
                                        <div class="col-span-3">
                                            <CurrencyInput v-model="form.discount_amount" />
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-800">
                                    <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Terapkan Potongan Khusus?</label>
                                    <ToggleSwitch v-model="form.apply_disc_fee" />
                                </div>
                                
                                <div v-if="form.apply_disc_fee" class="space-y-1.5 pl-3 border-l-2 border-indigo-300 dark:border-indigo-700 mt-1">
                                    <div class="flex justify-between text-xs font-semibold text-gray-600 dark:text-gray-400">
                                        <span>Potongan Khusus</span>
                                        <span v-if="form.disc_fee_amount > 0" class="text-indigo-600 dark:text-indigo-400 font-mono">- {{ formatCurrency(form.disc_fee_amount) }}</span>
                                    </div>
                                    <div class="grid grid-cols-5 gap-2">
                                        <div class="col-span-2">
                                            <InputNumber v-model="form.disc_fee_percent" :min="0" :max="100" fluid suffix="%" class="w-full text-right font-mono text-sm" />
                                        </div>
                                        <div class="col-span-3">
                                            <CurrencyInput v-model="form.disc_fee_amount" />
                                        </div>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-800">
                                    <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Terapkan Pembulatan?</label>
                                    <ToggleSwitch v-model="form.apply_rounding_discount" />
                                </div>
                                <div v-if="form.apply_rounding_discount" class="pl-3 border-l-2 border-orange-300 dark:border-orange-700 mt-1 flex justify-between items-center gap-3">
                                    <span class="text-xs font-semibold text-gray-600 dark:text-gray-400 shrink-0">Pembulatan (-)</span>
                                    <CurrencyInput v-model="form.rounding_discount_amount" />
                                </div>

                                <div class="pt-4 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
                                    <span class="font-bold text-gray-800 dark:text-gray-200">TOTAL KESELURUHAN</span>
                                    <span class="text-xl font-black font-mono text-emerald-600 dark:text-emerald-400">{{ formatCurrency(form.total_amount) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>

            <FloatingFormActions 
                :cancelHref="route('admin.sales-orders.index')" 
                saveLabel="Simpan Perubahan Sales Order" 
                :isProcessing="form.processing"
            >
                <template #prefix>
                    <SecondaryButton 
                        type="button" 
                        label="Simpan Draf" 
                        :icon="Save" 
                        :disabled="form.processing"
                        @click="submitOrder(true)" 
                        class="w-full sm:w-auto justify-center !border-purple-300 !text-purple-700 hover:!bg-purple-50 dark:!border-purple-800 dark:!text-purple-300 dark:hover:!bg-purple-950/30" 
                    />
                </template>
            </FloatingFormActions>
        </form>
    </AuthenticatedLayout>
</template>
