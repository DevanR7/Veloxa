<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import axios from 'axios';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import ToggleSwitch from 'primevue/toggleswitch';
import InputNumber from 'primevue/inputnumber';
import { 
    FileText, 
    ShoppingBag, 
    Plus, 
    Trash2, 
    Receipt, 
    Contact, 
    User, 
    MapPin, 
    CreditCard, 
    Calendar,
    FileSignature,
    MessageSquare
} from 'lucide-vue-next';

const props = defineProps({
    quotation: {
        type: Object,
        required: true
    },
    clients: {
        type: Array,
        default: () => []
    },
    products: {
        type: Array,
        default: () => []
    }
});

const discountTypeOptions = [
    { label: '%', value: 'percentage' },
    { label: 'Rp', value: 'fixed' }
];

const getCleanNotes = (notesStr) => {
    if (!notesStr) return '';
    return notesStr.split('\n')
        .filter(line => !line.trim().startsWith('[Sistem:'))
        .join('\n')
        .trim();
};

const form = useForm({
    client_id: props.quotation.client_id,
    quotation_date: new Date(props.quotation.quotation_date),
    valid_until: props.quotation.valid_until ? new Date(props.quotation.valid_until) : null,
    notes: getCleanNotes(props.quotation.notes),
    terms_conditions: props.quotation.terms_conditions || "1. Penawaran berlaku selama 14 hari sejak tanggal diterbitkan.\n2. Harga sudah termasuk pajak (jika ada) dan belum termasuk ongkos kirim (kecuali disepakati lain).\n3. Pengiriman dilakukan setelah konfirmasi pesanan (Sales Order) disetujui.",
    
    // Header Discounts & Financials
    subtotal: parseFloat(props.quotation.subtotal) || 0,
    discount_percentage: parseFloat(props.quotation.discount_percentage) || 0,
    discount_amount: parseFloat(props.quotation.discount_amount) || 0,
    apply_disc_fee: Boolean(props.quotation.apply_disc_fee),
    disc_fee_percent: parseFloat(props.quotation.disc_fee_percent) || null,
    disc_fee_amount: parseFloat(props.quotation.disc_fee_amount) || null,
    apply_rounding_discount: Boolean(props.quotation.apply_rounding_discount),
    rounding_discount_amount: parseFloat(props.quotation.rounding_discount_amount) || null,
    use_custom_dpp_factor: Boolean(props.quotation.use_custom_dpp_factor),
    custom_dpp_factor: parseFloat(props.quotation.custom_dpp_factor) || null,
    taxable_amount: parseFloat(props.quotation.taxable_amount) || null,
    dpp: parseFloat(props.quotation.dpp) || null,
    ppn: parseFloat(props.quotation.ppn) || null,
    total_amount: parseFloat(props.quotation.total_amount) || 0,

    items: (props.quotation.items || []).map(item => ({
        product_id: item.product_id,
        description: item.description || item.product?.product_name || '',
        quantity: parseFloat(item.quantity) || 1,
        selling_price: parseFloat(item.price_per_unit) || 0,
        unit_name: item.product?.unit?.name || 'Pcs',
        discounts: item.discounts ? [...item.discounts] : [],
        subtotal: parseFloat(item.subtotal) || 0
    }))
});

const clientOptions = computed(() => (props.clients || []).map(c => ({ label: c.client_name, value: c.client_id })));
const productOptions = computed(() => (props.products || []).map(p => ({ 
    label: `[${p.product_code || '-'}] ${p.product_name}`, 
    value: p.product_id 
})));

const parseDate = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    return isNaN(d.getTime()) ? null : `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const predictedQuotationNumber = ref(props.quotation.quotation_number);

const isDatePeriodChanged = computed(() => {
    if (!form.quotation_date) return false;
    const oldD = new Date(props.quotation.quotation_date);
    const newD = new Date(form.quotation_date);
    if (isNaN(oldD.getTime()) || isNaN(newD.getTime())) return false;
    return oldD.getFullYear() !== newD.getFullYear() || oldD.getMonth() !== newD.getMonth();
});

const displayQuotationNumber = computed(() => {
    if (isDatePeriodChanged.value) {
        return predictedQuotationNumber.value;
    }
    return props.quotation.quotation_number;
});

const predictNumber = async () => {
    if (!isDatePeriodChanged.value) {
        predictedQuotationNumber.value = props.quotation.quotation_number;
        return;
    }
    try {
        const dateStr = parseDate(form.quotation_date);
        const res = await axios.get(route('admin.sales-quotations.predict-number', {
            quotation_date: dateStr,
            client_id: form.client_id || ''
        }));
        predictedQuotationNumber.value = res.data.predicted_number;
    } catch (e) {
        // fallback
    }
};

watch(() => [form.quotation_date, form.client_id], () => { 
    predictNumber(); 
});

const addRow = () => form.items.push({ product_id: null, description: '', quantity: 1, selling_price: 0, unit_name: 'Pcs', discounts: [], subtotal: 0 });
const removeRow = (idx) => form.items.splice(idx, 1);

const onProductSelect = (idx) => {
    const selectedId = form.items[idx].product_id;
    if (!selectedId) {
        form.items[idx].selling_price = 0;
        form.items[idx].unit_name = 'Pcs';
        form.items[idx].description = '';
        return;
    }
    const prod = (props.products || []).find(p => p.product_id === selectedId);
    if (prod) {
        form.items[idx].selling_price = parseFloat(prod.selling_price) || 0;
        form.items[idx].unit_name = prod.unit?.name || 'Pcs';
        form.items[idx].description = prod.product_name || '';
        form.items[idx].discounts = [];
    }
};

const calcItemDiscount = (item) => {
    const baseTotal = (parseFloat(item.quantity) || 0) * (parseFloat(item.selling_price) || 0);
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
    const baseTotal = (parseFloat(item.quantity) || 0) * (parseFloat(item.selling_price) || 0);
    const disc = calcItemDiscount(item);
    const finalSub = Math.max(0, baseTotal - disc);
    item.subtotal = finalSub;
    return finalSub;
};

const addDiscount = (idx) => {
    form.items[idx].discounts.push({ type: 'percentage', value: 0 });
};
const removeDiscount = (idx, dIdx) => {
    form.items[idx].discounts.splice(dIdx, 1);
};

// Calculations
watch(() => [
    form.items, 
    form.discount_percentage, 
    form.discount_amount, 
    form.apply_disc_fee, 
    form.disc_fee_percent, 
    form.disc_fee_amount, 
    form.apply_rounding_discount, 
    form.rounding_discount_amount
], () => {
    let rawSubtotal = 0;
    form.items.forEach(p => { rawSubtotal += getRowSubtotal(p); });
    form.subtotal = rawSubtotal;

    if (form.discount_percentage > 0) {
        form.discount_amount = rawSubtotal * (form.discount_percentage / 100);
    }
    let afterDisc1 = rawSubtotal - (parseFloat(form.discount_amount) || 0);

    if (form.apply_disc_fee) {
        if (form.disc_fee_percent > 0) {
            form.disc_fee_amount = afterDisc1 * (form.disc_fee_percent / 100);
        }
        afterDisc1 -= (parseFloat(form.disc_fee_amount) || 0);
    }

    if (form.apply_rounding_discount) {
        afterDisc1 -= (parseFloat(form.rounding_discount_amount) || 0);
    }

    form.taxable_amount = Math.max(0, afterDisc1);
    form.total_amount = Math.max(0, afterDisc1);
}, { deep: true, immediate: true });

const selectedClient = computed(() => {
    if (!form.client_id) return null;
    return (props.clients || []).find(c => c.client_id === form.client_id);
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

// REVISION & REJECTION LOGIC FROM CLIENT
const latestRevisionLog = computed(() => {
    if (!['revision_requested', 'rejected'].includes(props.quotation?.status) || !props.quotation?.logs) return null;
    return [...props.quotation.logs].reverse().find(log => ['revision_requested', 'rejected'].includes(log.action));
});

const revisionPayload = computed(() => {
    if (!latestRevisionLog.value) return null;
    return latestRevisionLog.value.payload || latestRevisionLog.value.details;
});

const getProposedItem = (productId) => {
    if (!revisionPayload.value) return null;
    const payloadItems = Array.isArray(revisionPayload.value) ? revisionPayload.value : (revisionPayload.value.items || revisionPayload.value.proposed_items || []);
    return payloadItems.find(pItem => pItem.product_id === productId) || null;
};

const applyRevisionData = () => {
    if (!revisionPayload.value) return;
    
    const payloadItems = Array.isArray(revisionPayload.value) ? revisionPayload.value : (revisionPayload.value.items || []);
    const newItems = payloadItems.map(pItem => {
        const prod = (props.products || []).find(p => p.product_id === pItem.product_id);
        return {
            product_id: pItem.product_id,
            description: pItem.description || (prod ? prod.product_name : ''),
            quantity: Number(pItem.quantity) || 1,
            unit_name: prod ? (prod.unit?.name || 'Pcs') : 'Pcs',
            selling_price: Number(pItem.price_per_unit || pItem.unit_price) || 0,
            discounts: pItem.discounts ? [...pItem.discounts] : [],
            subtotal: Number(pItem.subtotal) || 0
        };
    });
    
    if (newItems.length > 0) {
        form.items = newItems;
    }
};

const submit = () => {
    const validItems = form.items.filter(p => p.product_id !== null && p.product_id !== '');
    if (validItems.length === 0) {
        alert('Mohon pilih minimal 1 item produk untuk penawaran harga.');
        return;
    }

    form.transform(data => ({
        ...data,
        items: validItems,
        quotation_date: parseDate(data.quotation_date),
        valid_until: parseDate(data.valid_until),
    })).put(route('admin.sales-quotations.update', props.quotation.quotation_id));
};
</script>

<template>
    <Head :title="`Ubah Penawaran: ${props.quotation.quotation_number}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="`Ubah Penawaran Harga: ${props.quotation.quotation_number}`" 
            subtitle="Perbarui kuantitas, harga satuan, skema diskon bertingkat, atau syarat komersial penawaran ini."
        >
            <BackButton :href="route('admin.sales-quotations.show', props.quotation.quotation_id)" label="Kembali ke Detail" />
        </PageHeader>

        <form @submit.prevent="submit" class="space-y-6 pb-24">
            
            <!-- BANNER CATATAN REVISI KLIEN JIKA ADA -->
            <div 
                v-if="props.quotation?.client_note" 
                class="bg-amber-50/95 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/80 rounded-md p-4 sm:p-5 flex items-start gap-3.5 shadow-2xs"
            >
                <div class="p-2.5 bg-amber-100 dark:bg-amber-900/60 text-amber-700 dark:text-amber-300 rounded-md shrink-0">
                    <MessageSquare class="w-5 h-5" />
                </div>
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-amber-900 dark:text-amber-200">
                            Catatan & Permintaan Revisi dari Klien:
                        </h4>
                        <span v-if="props.quotation.status === 'revision_requested'" class="text-[10px] bg-amber-200 dark:bg-amber-800/80 text-amber-900 dark:text-amber-100 font-bold px-2 py-0.5 rounded-full">
                            Perlu Penyesuaian
                        </span>
                    </div>
                    <p class="mt-1.5 text-sm font-medium text-amber-800 dark:text-amber-100/90 whitespace-pre-wrap leading-relaxed">
                        "{{ props.quotation.client_note }}"
                    </p>
                    
                    <!-- REVISION ITEMS ALERT -->
                    <div v-if="revisionPayload" class="mt-4 pt-3 border-t border-amber-200 dark:border-amber-800/50">
                        <p class="text-xs text-amber-800 dark:text-amber-200 font-medium mb-3">
                            Klien juga menyertakan usulan harga / kuantitas / diskon baru pada item produk.
                        </p>
                        <SecondaryButton 
                            label="Terapkan Usulan Harga Klien" 
                            size="sm"
                            @click="applyRevisionData"
                            class="!text-amber-700 hover:!bg-amber-200"
                        />
                    </div>
                </div>
            </div>

            <!-- 1. INFORMASI PEMESAN & WAKTU -->
            <CardWrapper>
                <CardSection title="Informasi Pemesan & Waktu" :icon="FileText">
                    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">
                        
                        <!-- Sub-Section 1: Pelanggan & Dokumen -->
                        <div class="space-y-3.5 bg-gray-50/70 dark:bg-gray-800/40 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs">
                            <div class="flex items-center gap-2 pb-2.5 border-b border-gray-200 dark:border-gray-700">
                                <User :size="16" class="text-indigo-500 dark:text-indigo-400" />
                                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Pelanggan & Dokumen</h5>
                            </div>
                            <SelectInput 
                                v-model="form.client_id" 
                                :options="clientOptions" 
                                label="Nama Pelanggan / Klien *" 
                                required 
                                placeholder="Pilih Pelanggan..." 
                                :errorMessage="form.errors.client_id" 
                            />
                            <div>
                                <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">No. Dokumen</label>
                                <div class="w-full h-10 px-3 py-2 border rounded-lg bg-gray-100 dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-700 dark:text-gray-300 font-mono text-sm flex items-center justify-between font-bold">
                                    <span>{{ displayQuotationNumber }}</span>
                                    <span v-if="isDatePeriodChanged" class="text-[10px] bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300 px-2 py-0.5 rounded font-sans font-semibold border border-amber-200 dark:border-amber-800">
                                        Periode Berubah
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Sub-Section 2: Waktu Penawaran -->
                        <div class="space-y-3.5 bg-gray-50/70 dark:bg-gray-800/40 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs">
                            <div class="flex items-center gap-2 pb-2.5 border-b border-gray-200 dark:border-gray-700">
                                <Calendar :size="16" class="text-blue-500 dark:text-blue-400" />
                                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Masa Berlaku</h5>
                            </div>
                            <DateInput 
                                v-model="form.quotation_date" 
                                label="Tanggal Penawaran *" 
                                required 
                                :errorMessage="form.errors.quotation_date" 
                            />
                            <DateInput 
                                v-model="form.valid_until" 
                                label="Berlaku Sampai (Valid Until)" 
                                :errorMessage="form.errors.valid_until" 
                            />
                        </div>

                        <!-- Sub-Section 3: Syarat & Ketentuan Singkat -->
                        <div class="space-y-3.5 bg-gray-50/70 dark:bg-gray-800/40 p-4 rounded-md border border-gray-200/80 dark:border-gray-700/60 shadow-2xs">
                            <div class="flex items-center gap-2 pb-2.5 border-b border-gray-200 dark:border-gray-700">
                                <FileSignature :size="16" class="text-emerald-500 dark:text-emerald-400" />
                                <h5 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">Ketentuan Penawaran</h5>
                            </div>
                            <TextareaInput 
                                v-model="form.terms_conditions" 
                                label="Syarat & Ketentuan" 
                                rows="3" 
                                placeholder="Syarat pembayaran, garansi, pengiriman..." 
                                :errorMessage="form.errors.terms_conditions" 
                            />
                        </div>

                    </div>
                </CardSection>

                <!-- CLIENT INFO CARD IF SELECTED -->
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
                                    Email Klien: <br>
                                    <strong class="text-gray-800 dark:text-gray-200 font-mono text-xs">
                                        {{ selectedClient.email || '-' }}
                                    </strong>
                                </span>
                            </p>
                        </div>
                    </div>
                </div>
            </CardWrapper>

            <!-- 2. DAFTAR ITEM PRODUK -->
            <CardWrapper>
                <CardSection title="Daftar Item Penawaran" :icon="ShoppingBag">
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg hidden md:block">
                        <table class="w-full text-left text-sm text-gray-600 table-fixed">
                            <thead class="bg-gray-50 dark:bg-gray-800 text-[11px] uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="p-3 pl-4 w-12 text-center">#</th>
                                    <th class="p-3 w-auto">Nama Item Produk</th>
                                    <th class="p-3 text-center w-36">Kuantitas</th>
                                    <th class="p-3 text-right w-44">Harga Satuan (Rp)</th>
                                    <th class="p-3 text-center w-56">Diskon Berlapis</th>
                                    <th class="p-3 text-right w-40">Subtotal</th>
                                    <th class="p-3 pr-6 w-20 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, idx) in form.items" :key="idx" class="align-middle hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="p-3 text-center text-sm font-bold text-gray-400">
                                        {{ idx + 1 }}
                                    </td>
                                    <td class="p-3">
                                        <div class="space-y-1.5">
                                            <SelectInput 
                                                v-model="item.product_id" 
                                                :options="productOptions" 
                                                placeholder="Cari item produk..." 
                                                @update:modelValue="onProductSelect(idx)" 
                                                :errorMessage="form.errors[`items.${idx}.product_id`]" 
                                            />
                                            <TextInput 
                                                v-model="item.description" 
                                                placeholder="Catatan / deskripsi tambahan item (opsional)..." 
                                                class="!text-xs" 
                                                :errorMessage="form.errors[`items.${idx}.description`]"
                                            />
                                        </div>
                                    </td>
                                    <td class="p-3">
                                        <div class="flex items-center gap-1.5">
                                            <InputNumber 
                                                v-model="item.quantity" 
                                                :min="0.01" 
                                                fluid 
                                                class="w-full font-mono text-center" 
                                                :maxFractionDigits="2" 
                                                :invalid="!!form.errors[`items.${idx}.quantity`]" 
                                            />
                                            <span class="text-xs font-bold text-gray-500 uppercase shrink-0 min-w-[32px]">{{ item.unit_name || 'Pcs' }}</span>
                                        </div>
                                        <div class="mt-1.5 text-center" v-if="getProposedItem(item.product_id)?.quantity !== undefined && getProposedItem(item.product_id)?.quantity != item.quantity">
                                            <span class="inline-block bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 text-[10px] px-1.5 py-0.5 rounded border border-amber-200 dark:border-amber-800/50">
                                                Usulan: <span class="line-through opacity-70">{{ item.quantity }}</span> &rarr; <span class="font-bold">{{ getProposedItem(item.product_id).quantity }}</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="p-3 text-right">
                                        <CurrencyInput 
                                            v-model="item.selling_price" 
                                            :errorMessage="form.errors[`items.${idx}.selling_price`]" 
                                        />
                                        <div class="mt-1.5" v-if="(getProposedItem(item.product_id)?.price_per_unit !== undefined || getProposedItem(item.product_id)?.unit_price !== undefined) && (getProposedItem(item.product_id)?.price_per_unit || getProposedItem(item.product_id)?.unit_price) != item.selling_price">
                                            <span class="inline-block bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 text-[10px] px-1.5 py-0.5 rounded border border-amber-200 dark:border-amber-800/50">
                                                Usulan: <span class="line-through opacity-70">{{ formatCurrency(item.selling_price) }}</span> &rarr; <span class="font-bold">{{ formatCurrency(getProposedItem(item.product_id)?.price_per_unit || getProposedItem(item.product_id)?.unit_price) }}</span>
                                            </span>
                                        </div>
                                    </td>
                                    <td class="p-3 text-center">
                                        <div class="space-y-2">
                                            <div v-for="(d, dIdx) in item.discounts" :key="dIdx" class="flex items-center gap-2">
                                                <SelectInput 
                                                    v-model="d.type" 
                                                    :options="discountTypeOptions" 
                                                    :filter="false" 
                                                    :showClear="false" 
                                                    class="!w-20 shrink-0 text-xs" 
                                                />
                                                <InputNumber 
                                                    v-model="d.value" 
                                                    :min="0" 
                                                    fluid 
                                                    class="flex-1 text-xs text-right" 
                                                />
                                                <button type="button" @click="removeDiscount(idx, dIdx)" class="text-red-400 hover:text-red-600 p-1 shrink-0">
                                                    <Trash2 size="16"/>
                                                </button>
                                            </div>
                                            <button 
                                                type="button" 
                                                @click="addDiscount(idx)" 
                                                class="text-xs text-indigo-600 hover:text-indigo-800 flex items-center justify-center w-full gap-1 p-1 border border-dashed border-indigo-300 rounded bg-indigo-50/50"
                                            >
                                                <Plus size="12" /> Tambah Layer Diskon
                                            </button>
                                        </div>
                                    </td>
                                    <td class="p-3 text-right font-black font-mono text-gray-900 dark:text-white">
                                        {{ formatCurrency(getRowSubtotal(item)) }}
                                    </td>
                                    <td class="p-3 pr-6 text-center">
                                        <TableActionButton :icon="Trash2" severity="danger" @click="removeRow(idx)" :disabled="form.items.length === 1" />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Mobile Card View -->
                    <div class="block md:hidden space-y-4">
                        <div v-for="(item, idx) in form.items" :key="idx" class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50/50 dark:bg-gray-800/10 space-y-3">
                            <div class="flex justify-between items-center border-b border-gray-200 dark:border-gray-700 pb-2">
                                <span class="text-xs font-bold text-gray-400 uppercase">Item #{{ idx + 1 }}</span>
                                <TableActionButton :icon="Trash2" severity="danger" @click="removeRow(idx)" :disabled="form.items.length === 1" />
                            </div>
                            <div class="space-y-2">
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300">Item Produk *</label>
                                <SelectInput v-model="item.product_id" :options="productOptions" placeholder="Cari item..." @update:modelValue="onProductSelect(idx)" :errorMessage="form.errors[`items.${idx}.product_id`]" />
                                <TextInput v-model="item.description" placeholder="Catatan / deskripsi tambahan item (opsional)..." class="!text-xs" :errorMessage="form.errors[`items.${idx}.description`]" />
                            </div>
                            <div class="grid grid-cols-2 gap-3">
                                <div class="flex-1">
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Kuantitas</label>
                                    <div class="flex items-center gap-1.5">
                                        <InputNumber v-model="item.quantity" :min="0.01" fluid class="w-full font-mono text-center" :maxFractionDigits="2" :invalid="!!form.errors[`items.${idx}.quantity`]" />
                                        <span class="text-xs font-bold text-gray-500 uppercase shrink-0 min-w-[32px]">{{ item.unit_name || 'Pcs' }}</span>
                                    </div>
                                    <div class="mt-1.5" v-if="getProposedItem(item.product_id)?.quantity !== undefined && getProposedItem(item.product_id)?.quantity != item.quantity">
                                        <span class="inline-block bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 text-[10px] px-1.5 py-0.5 rounded border border-amber-200 dark:border-amber-800/50">
                                            Usulan: <span class="line-through opacity-70">{{ item.quantity }}</span> &rarr; <span class="font-bold">{{ getProposedItem(item.product_id).quantity }}</span>
                                        </span>
                                    </div>
                                </div>
                                <div class="flex-1">
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Harga Satuan</label>
                                    <CurrencyInput v-model="item.selling_price" :errorMessage="form.errors[`items.${idx}.selling_price`]" />
                                    <div class="mt-1.5" v-if="(getProposedItem(item.product_id)?.price_per_unit !== undefined || getProposedItem(item.product_id)?.unit_price !== undefined) && (getProposedItem(item.product_id)?.price_per_unit || getProposedItem(item.product_id)?.unit_price) != item.selling_price">
                                        <span class="inline-block bg-amber-50 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 text-[10px] px-1.5 py-0.5 rounded border border-amber-200 dark:border-amber-800/50">
                                            Usulan: <span class="line-through opacity-70">{{ formatCurrency(item.selling_price) }}</span> &rarr; <span class="font-bold">{{ formatCurrency(getProposedItem(item.product_id)?.price_per_unit || getProposedItem(item.product_id)?.unit_price) }}</span>
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">Diskon Berlapis</label>
                                <div class="space-y-2">
                                    <div v-for="(d, dIdx) in item.discounts" :key="dIdx" class="flex items-center gap-2">
                                        <SelectInput v-model="d.type" :options="discountTypeOptions" :filter="false" :showClear="false" class="!w-20 shrink-0 text-xs" />
                                        <InputNumber v-model="d.value" :min="0" fluid class="flex-1 text-xs text-right" />
                                        <button type="button" @click="removeDiscount(idx, dIdx)" class="text-red-400 hover:text-red-600 p-1 shrink-0"><Trash2 size="16"/></button>
                                    </div>
                                    <button type="button" @click="addDiscount(idx)" class="text-xs text-indigo-600 hover:text-indigo-800 flex items-center justify-center w-full gap-1 p-1 border border-dashed border-indigo-300 rounded bg-indigo-50/50">
                                        <Plus size="12" /> Tambah Layer Diskon
                                    </button>
                                </div>
                            </div>
                            <div class="flex justify-between items-center pt-2 border-t border-gray-200 dark:border-gray-700">
                                <span class="text-xs font-bold text-gray-500 uppercase">Subtotal</span>
                                <span class="font-black font-mono text-gray-900 dark:text-white">{{ formatCurrency(getRowSubtotal(item)) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="button" @click="addRow" class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-semibold text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/40 hover:bg-indigo-100 rounded-lg transition-colors border border-indigo-200 dark:border-indigo-800">
                            <Plus :size="14" /> Tambah Baris Item
                        </button>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- 3. CATATAN & RINGKASAN BIAYA -->
            <CardWrapper>
                <CardSection title="Kalkulasi Komersial & Catatan" :icon="Receipt">
                    <div class="flex flex-col md:flex-row gap-8 justify-between">
                        <div class="w-full md:w-1/2">
                            <TextareaInput 
                                v-model="form.notes" 
                                label="Catatan Tambahan Penawaran" 
                                placeholder="Catatan opsional yang akan tertera di surat penawaran harga..." 
                                rows="5" 
                                :errorMessage="form.errors.notes" 
                            />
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
                                
                                <!-- Diskon Global Header -->
                                <div class="space-y-1.5 pt-1 border-t border-gray-100 dark:border-gray-800">
                                    <div class="flex justify-between text-xs font-semibold text-gray-600 dark:text-gray-400">
                                        <span>Diskon Dokumen (Global)</span>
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

                                <!-- Potongan Khusus / Fee -->
                                <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-800">
                                    <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Terapkan Potongan Tambahan?</label>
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

                                <!-- Pembulatan -->
                                <div class="flex items-center justify-between pt-2 border-t border-gray-100 dark:border-gray-800">
                                    <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">Terapkan Pembulatan?</label>
                                    <ToggleSwitch v-model="form.apply_rounding_discount" />
                                </div>
                                <div v-if="form.apply_rounding_discount" class="pl-3 border-l-2 border-orange-300 dark:border-orange-700 mt-1 flex justify-between items-center gap-3">
                                    <span class="text-xs font-semibold text-gray-600 dark:text-gray-400 shrink-0">Pembulatan (-)</span>
                                    <CurrencyInput v-model="form.rounding_discount_amount" />
                                </div>

                                <!-- Total Akhir -->
                                <div class="pt-4 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
                                    <span class="font-bold text-gray-800 dark:text-gray-200">TOTAL PENAWARAN</span>
                                    <span class="text-xl font-black font-mono text-emerald-600 dark:text-emerald-400">{{ formatCurrency(form.total_amount) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>

            <FloatingFormActions 
                :cancelHref="route('admin.sales-quotations.show', props.quotation.quotation_id)" 
                saveLabel="Simpan Perubahan Penawaran" 
                :isProcessing="form.processing"
            />
        </form>
    </AuthenticatedLayout>
</template>
