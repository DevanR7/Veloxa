<script setup>
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import {
    FileEdit, Trash2, Send, Package, FileText, Plus, X,
    Calculator, TrendingDown, ArrowUpRight, FileWarning,
    User, Calendar, ShieldCheck, CheckCircle2, Clock,
    AlertTriangle, Search, Info, Building2
} from 'lucide-vue-next';

const props = defineProps({
    order: Object,
    products: Array
});

// Initialize form items with product details and price snapshot
const initialItems = (props.order?.items || []).map(item => {
    const qty = Number(item.quantity || 0);
    const itemSubtotal = Number(item.subtotal || 0);
    const rawPrice = item.price_per_unit ?? item.price ?? item.unit_price ?? item.selling_price ?? item.product?.selling_price;
    const price = rawPrice != null && Number(rawPrice) > 0 
        ? Number(rawPrice) 
        : (qty > 0 && itemSubtotal > 0 ? itemSubtotal / qty : 0);
    const origSubtotal = itemSubtotal > 0 ? itemSubtotal : qty * price;

    return {
        product_id: item.product_id,
        product_code: item.product?.product_code || '-',
        product_name: item.product?.product_name || 'Produk',
        unit_name: item.product?.unit?.name || 'Unit',
        price: price,
        original_quantity: qty,
        original_subtotal: origSubtotal,
        quantity: qty,
        action: 'none' // 'none', 'update_qty', 'remove'
    };
});

const form = useForm({
    request_type: 'cancel', // 'cancel' or 'modify'
    client_notes: '',
    items: initialItems
});

const searchQuery = ref('');
const selectedNewProduct = ref('');
const newProductQuantity = ref(1);

const actionOptions = [
    { label: 'Tetap (Tidak Berubah)', value: 'none' },
    { label: 'Ubah Kuantitas', value: 'update_qty' },
    { label: 'Hapus Item Ini', value: 'remove' }
];

const backRoute = props.order?.order_source === 'sales' ? 'client.sales-orders.show' : 'client.client-orders.show';
const storeRoute = props.order?.order_source === 'sales' ? 'client.sales-orders.requestChange.store' : 'client.client-orders.requestChange.store';

const handleItemAction = (item, action) => {
    item.action = action;
    if (action === 'remove') {
        item.quantity = 0;
    } else if (action === 'none') {
        item.quantity = item.original_quantity;
    }
};

const availableProducts = computed(() => {
    return (props.products || []).filter(p => !form.items.some(i => i.product_id === p.product_id));
});

const filteredItems = computed(() => {
    if (!searchQuery.value.trim()) return form.items;
    const query = searchQuery.value.toLowerCase();
    return form.items.filter(i => 
        i.product_name.toLowerCase().includes(query) || 
        (i.product_code && i.product_code.toLowerCase().includes(query))
    );
});

const addNewItem = () => {
    if (!selectedNewProduct.value || newProductQuantity.value <= 0) return;
    
    const product = props.products.find(p => p.product_id === selectedNewProduct.value);
    if (product) {
        const price = Number(product.selling_price ?? product.price ?? product.unit_price ?? 0);
        const unitName = product.unit_name || product.unit?.name || 'Unit';
        form.items.push({
            product_id: product.product_id,
            product_code: product.product_code || '-',
            product_name: product.product_name,
            unit_name: unitName,
            price: price,
            original_quantity: 0,
            original_subtotal: 0,
            quantity: Number(newProductQuantity.value),
            action: 'add'
        });
        
        selectedNewProduct.value = '';
        newProductQuantity.value = 1;
    }
};

const removeItem = (index) => {
    form.items.splice(index, 1);
};

// Financial & Item Stats Calculations
const originalTotal = computed(() => {
    return form.items.reduce((sum, item) => sum + (item.original_quantity * item.price), 0) || Number(props.order?.total_amount || 0);
});

const newEstimatedTotal = computed(() => {
    if (form.request_type === 'cancel') return 0;
    return form.items.reduce((sum, item) => {
        if (item.action === 'remove') return sum;
        const qty = item.action === 'none' ? item.original_quantity : Number(item.quantity || 0);
        return sum + (qty * item.price);
    }, 0);
});

const financialDiff = computed(() => {
    return newEstimatedTotal.value - originalTotal.value;
});

const financialDiffPercent = computed(() => {
    if (originalTotal.value === 0) return 0;
    return (financialDiff.value / originalTotal.value) * 100;
});

const itemStats = computed(() => {
    const unchanged = form.items.filter(i => i.action === 'none').length;
    const modified = form.items.filter(i => i.action === 'update_qty').length;
    const removed = form.items.filter(i => i.action === 'remove').length;
    const added = form.items.filter(i => i.action === 'add').length;
    return { unchanged, modified, removed, added };
});

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'long', year: 'numeric' });
};

const submit = () => {
    const backupItems = [...form.items];
    if (form.request_type === 'cancel') {
        form.items = [];
    } else {
        const activeItems = form.items.filter(i => i.action !== 'none');
        if (activeItems.length === 0) {
            form.errors.items = 'Silakan pilih setidaknya satu aksi perubahan (Ubah Kuantitas, Tambah Baru, atau Hapus Item).';
            return;
        }
        form.items = activeItems;
    }

    form.post(route(storeRoute, props.order.order_id), {
        preserveScroll: true,
        onError: () => {
            form.items = backupItems;
        }
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Pengajuan Perubahan #${order?.order_number}`" />

        <!-- Header Utama ERP -->
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-2xl font-bold text-gray-900 dark:text-white">
                        Pengajuan Perubahan Pesanan
                    </h1>
                    <span class="font-mono text-lg font-bold text-primary-600 dark:text-primary-400 bg-primary-50 dark:bg-primary-950/50 px-2.5 py-0.5 rounded-md border border-primary-200 dark:border-primary-800">
                        {{ order?.order_number }}
                    </span>
                    <span 
                        class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase border shadow-2xs"
                        :class="order?.order_source === 'sales'
                            ? 'bg-purple-50 text-purple-700 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800/60'
                            : 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/60'"
                    >
                        {{ order?.order_source === 'sales' ? 'Sales Rep' : 'Online Mandiri' }}
                    </span>
                </div>
                <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">
                    Ajukan permohonan pembatalan atau penyesuaian item & kuantitas pesanan ke tim admin.
                </p>
            </div>

            <div class="shrink-0">
                <BackButton :href="route(backRoute, order?.order_id)" />
            </div>
        </div>

        <form @submit.prevent="submit">
            <!-- 2-Column Split ERP Grid Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-20">

                <!-- ================================================================= -->
                <!-- KOLOM UTAMA (LEFT: lg:col-span-2) -->
                <!-- ================================================================= -->
                <div class="lg:col-span-2 space-y-6">
                    
                    <!-- CARD 1: Jenis Permintaan Perubahan -->
                    <CardWrapper>
                        <CardHeader 
                            title="Jenis Permintaan Perubahan" 
                            description="Pilih jenis permohonan yang ingin diajukan ke tim peninjau ERP"
                        >
                            <template #icon>
                                <FileEdit class="w-5 h-5 text-primary-600" />
                            </template>
                        </CardHeader>

                        <CardSection>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <label 
                                    class="p-4 rounded-xl border cursor-pointer transition-all flex items-start gap-3 relative overflow-hidden"
                                    :class="form.request_type === 'cancel' 
                                        ? 'border-rose-500 bg-rose-50/40 dark:bg-rose-950/30 ring-2 ring-rose-500/20' 
                                        : 'border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/40'"
                                >
                                    <input type="radio" v-model="form.request_type" value="cancel" class="mt-1 text-rose-600 focus:ring-rose-500" />
                                    <div>
                                        <span class="font-bold text-sm text-gray-900 dark:text-white flex items-center gap-1.5">
                                            <Trash2 class="w-4 h-4 text-rose-500" />
                                            Pembatalan Pesanan Total
                                        </span>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">
                                            Mengajukan pembatalan menyeluruh atas pesanan ini. Seluruh item akan dinonaktifkan.
                                        </p>
                                    </div>
                                </label>

                                <label 
                                    class="p-4 rounded-xl border cursor-pointer transition-all flex items-start gap-3 relative overflow-hidden"
                                    :class="form.request_type === 'modify' 
                                        ? 'border-primary-500 bg-primary-50/40 dark:bg-primary-950/30 ring-2 ring-primary-500/20' 
                                        : 'border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/40'"
                                >
                                    <input type="radio" v-model="form.request_type" value="modify" class="mt-1 text-primary-600 focus:ring-primary-500" />
                                    <div>
                                        <span class="font-bold text-sm text-gray-900 dark:text-white flex items-center gap-1.5">
                                            <FileEdit class="w-4 h-4 text-primary-600" />
                                            Penyesuaian Item & Qty
                                        </span>
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">
                                            Ubah kuantitas, hapus item tertentu, atau tambahkan produk baru ke pesanan ini.
                                        </p>
                                    </div>
                                </label>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- CARD 2: Penyesuaian Item Pesanan (if request_type === 'modify') -->
                    <CardWrapper v-if="form.request_type === 'modify'">
                        <CardHeader 
                            title="Rincian Penyesuaian Item Pesanan" 
                            description="Tentukan aksi perubahan kuantitas, hapus produk, atau tambah produk baru"
                        >
                            <template #icon>
                                <Package class="w-5 h-5 text-primary-600" />
                            </template>
                            <template #action v-if="form.items.length > 3">
                                <div class="w-48 sm:w-56">
                                    <TextInput 
                                        v-model="searchQuery" 
                                        placeholder="Cari item..." 
                                        leftIcon="search" 
                                        class="text-xs"
                                    />
                                </div>
                            </template>
                        </CardHeader>

                        <CardSection class="space-y-4">
                            <!-- List Item Ergonomis ERP Klasik (Struktur Baris Menurun) -->
                            <div class="divide-y divide-gray-150 dark:divide-gray-800 border border-gray-200 dark:border-gray-800 rounded-xl overflow-hidden bg-white dark:bg-gray-900">
                                <div 
                                    v-for="(item, index) in filteredItems" 
                                    :key="item.product_id"
                                    class="p-4 transition-colors hover:bg-gray-50/50 dark:hover:bg-gray-800/30 space-y-3"
                                    :class="{
                                        'bg-emerald-50/30 dark:bg-emerald-950/10': item.action === 'add',
                                        'bg-rose-50/30 dark:bg-rose-950/10': item.action === 'remove',
                                        'bg-amber-50/20 dark:bg-amber-950/10': item.action === 'update_qty'
                                    }"
                                >
                                    <!-- BARIS ATAS: Nama Produk Panjang & Subtotal -->
                                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                                        <div class="space-y-1 pr-2">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <!-- Badge Status -->
                                                <span v-if="item.action === 'add'" class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 border border-emerald-200 dark:bg-emerald-950 dark:text-emerald-300">
                                                    + Tambah Baru
                                                </span>
                                                <span v-else-if="item.action === 'remove'" class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-rose-100 text-rose-800 border border-rose-200 dark:bg-rose-950 dark:text-rose-300">
                                                    - Dihapus
                                                </span>
                                                <span v-else-if="item.action === 'update_qty'" class="px-2 py-0.5 rounded text-[10px] font-black uppercase bg-amber-100 text-amber-800 border border-amber-200 dark:bg-amber-950 dark:text-amber-300">
                                                    ~ Ubah Qty
                                                </span>
                                                <span v-else class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-gray-100 text-gray-600 border border-gray-200 dark:bg-gray-800 dark:text-gray-400">
                                                    Tetap
                                                </span>

                                                <h4 class="font-bold text-sm text-gray-900 dark:text-white leading-snug">
                                                    {{ item.product_name }}
                                                </h4>
                                            </div>
                                            
                                            <div class="text-xs font-mono text-gray-400 flex items-center gap-2 flex-wrap">
                                                <span>Kode: {{ item.product_code }}</span>
                                                <span>•</span>
                                                <span>Satuan: {{ item.unit_name }}</span>
                                                <span>•</span>
                                                <span>Harga Satuan: <strong class="text-gray-700 dark:text-gray-300 font-semibold">{{ formatCurrency(item.price) }}</strong></span>
                                            </div>
                                        </div>

                                        <!-- Subtotal Ringkas -->
                                        <div class="sm:text-right shrink-0">
                                            <span class="text-[10px] font-bold uppercase tracking-wider text-gray-400 block">Subtotal Baru</span>
                                            <span 
                                                class="font-mono font-bold text-sm"
                                                :class="{
                                                    'text-gray-400 line-through': item.action === 'remove',
                                                    'text-emerald-600 dark:text-emerald-400': item.action === 'add',
                                                    'text-blue-600 dark:text-blue-400': item.action === 'update_qty',
                                                    'text-gray-900 dark:text-white': item.action === 'none'
                                                }"
                                            >
                                                {{ formatCurrency(item.action === 'remove' ? 0 : (item.action === 'none' ? item.original_subtotal : (item.quantity * item.price))) }}
                                            </span>
                                        </div>
                                    </div>

                                    <!-- BARIS BAWAH: Kontrol Penyesuaian Ergonomis -->
                                    <div class="pt-2.5 border-t border-dashed border-gray-200 dark:border-gray-800 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                                        <div class="flex items-center gap-4 text-xs font-mono">
                                            <span class="text-gray-500">Qty Asli: <strong class="text-gray-900 dark:text-white">{{ item.action === 'add' ? '-' : item.original_quantity }}</strong></span>
                                            <span class="text-gray-300 dark:text-gray-700">|</span>
                                            <span class="text-gray-500">Subtotal Asli: <strong class="text-gray-900 dark:text-white">{{ item.action === 'add' ? '-' : formatCurrency(item.original_subtotal) }}</strong></span>
                                        </div>

                                        <div class="flex items-center gap-2.5">
                                            <template v-if="item.action === 'add'">
                                                <span class="text-xs text-gray-500 font-semibold">Set Qty Baru:</span>
                                                <TextInput 
                                                    type="number" 
                                                    v-model.number="item.quantity" 
                                                    min="0.01" 
                                                    step="any"
                                                    class="w-28 text-center font-mono text-xs"
                                                />
                                                <button type="button" @click="removeItem(form.items.indexOf(item))" class="p-2 text-rose-500 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg transition-colors" title="Batal Tambah">
                                                    <X class="w-4 h-4" />
                                                </button>
                                            </template>
                                            <template v-else>
                                                <SelectInput 
                                                    :modelValue="item.action" 
                                                    @update:modelValue="val => handleItemAction(item, val)"
                                                    :options="actionOptions"
                                                    optionLabel="label"
                                                    optionValue="value"
                                                    :filter="false"
                                                    :showClear="false"
                                                    class="w-48 text-xs"
                                                />

                                                <TextInput 
                                                    v-if="item.action === 'update_qty'"
                                                    type="number" 
                                                    v-model.number="item.quantity" 
                                                    min="0.01" 
                                                    step="any"
                                                    placeholder="Qty Baru"
                                                    class="w-28 text-center font-mono text-xs"
                                                />
                                            </template>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Toolbar Tambah Produk Baru -->
                            <div class="p-4 bg-gray-50/70 dark:bg-gray-900/40 border border-gray-200 dark:border-gray-800 rounded-xl flex flex-col sm:flex-row items-end gap-3">
                                <div class="flex-1 w-full">
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                        Tambah Jenis Produk Baru ke Pesanan Ini:
                                    </label>
                                    <SelectInput
                                        v-model="selectedNewProduct"
                                        :options="availableProducts"
                                        optionLabel="product_name"
                                        optionValue="product_id"
                                        placeholder="Pilih produk yang ingin ditambahkan..."
                                        :filter="true"
                                        class="text-xs"
                                    />
                                </div>
                                <div class="w-full sm:w-28">
                                    <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                        Jumlah (Qty):
                                    </label>
                                    <TextInput
                                        v-model.number="newProductQuantity"
                                        type="number"
                                        min="0.01"
                                        step="any"
                                        placeholder="Qty"
                                        @keyup.enter="addNewItem"
                                        class="text-xs text-center font-mono"
                                    />
                                </div>
                                <PrimaryButton 
                                    type="button" 
                                    @click="addNewItem" 
                                    :disabled="!selectedNewProduct || newProductQuantity <= 0"
                                    label="Tambah Produk" 
                                    :icon="Plus" 
                                    class="w-full sm:w-auto shrink-0" 
                                />
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- CARD 3: Alasan / Catatan Pengajuan -->
                    <CardWrapper>
                        <CardHeader 
                            title="Alasan / Catatan Pengajuan" 
                            description="Jelaskan alasan pengajuan pembatalan atau perubahan ini agar dapat ditinjau oleh tim admin ERP"
                        >
                            <template #icon>
                                <FileText class="w-5 h-5 text-primary-600" />
                            </template>
                        </CardHeader>

                        <CardSection>
                            <TextareaInput 
                                v-model="form.client_notes"
                                placeholder="Jelaskan secara rinci alasan pengajuan perubahan (misal: penyesuaian kuantitas proyek, perubahan spesifikasi, atau kesalahan order)..."
                                :errorMessage="form.errors.client_notes"
                                required
                                rows="3"
                            />
                        </CardSection>
                    </CardWrapper>

                </div>

                <!-- ================================================================= -->
                <!-- KOLOM SIDEBAR (RIGHT: lg:col-span-1) -->
                <!-- ================================================================= -->
                <div class="space-y-6">

                    <!-- SIDEBAR CARD 1: Live Financial Impact Calculator -->
                    <CardWrapper>
                        <CardHeader 
                            title="Kalkulator Dampak Finansial" 
                            description="Estimasi selisih nilai transaksi realtime"
                        >
                            <template #icon>
                                <Calculator class="w-5 h-5 text-primary-600" />
                            </template>
                        </CardHeader>

                        <CardSection class="space-y-4">
                            <!-- Box Utama Selisih -->
                            <div 
                                class="p-4 rounded-xl border flex items-start justify-between"
                                :class="form.request_type === 'cancel'
                                    ? 'bg-rose-50/80 border-rose-200 dark:bg-rose-950/30 dark:border-rose-900/60'
                                    : (financialDiff < 0 
                                        ? 'bg-emerald-50/80 border-emerald-200 dark:bg-emerald-950/30 dark:border-emerald-900/60'
                                        : (financialDiff > 0 
                                            ? 'bg-amber-50/80 border-amber-200 dark:bg-amber-950/30 dark:border-amber-900/60'
                                            : 'bg-gray-50 dark:bg-gray-800/60 border-gray-200 dark:border-gray-700'))"
                            >
                                <div class="pr-2">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-gray-500 dark:text-gray-400 block mb-1">
                                        Proyeksi Selisih Tagihan
                                    </span>
                                    <div class="flex items-baseline gap-2 flex-wrap">
                                        <h3 
                                            class="text-xl font-black font-mono"
                                            :class="form.request_type === 'cancel' 
                                                ? 'text-rose-600 dark:text-rose-400' 
                                                : (financialDiff < 0 ? 'text-emerald-600 dark:text-emerald-400' : (financialDiff > 0 ? 'text-amber-600 dark:text-amber-400' : 'text-gray-700 dark:text-gray-300'))"
                                        >
                                            {{ financialDiff > 0 ? '+' : '' }}{{ formatCurrency(financialDiff) }}
                                        </h3>
                                    </div>
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                                        <template v-if="form.request_type === 'cancel'">
                                            Pembatalan total pesanan (Nilai menjadi Rp 0).
                                        </template>
                                        <template v-else-if="financialDiff < 0">
                                            Penghematan/Penurunan tagihan sebesar {{ Math.abs(financialDiffPercent).toFixed(1) }}%.
                                        </template>
                                        <template v-else-if="financialDiff > 0">
                                            Penambahan nilai tagihan sebesar +{{ financialDiffPercent.toFixed(1) }}%.
                                        </template>
                                        <template v-else>
                                            Belum ada perubahan nilai finansial.
                                        </template>
                                    </p>
                                </div>
                                <div 
                                    class="p-2.5 rounded-lg shrink-0"
                                    :class="form.request_type === 'cancel'
                                        ? 'bg-rose-100 text-rose-600 dark:bg-rose-900/50'
                                        : (financialDiff < 0 ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-900/50' : (financialDiff > 0 ? 'bg-amber-100 text-amber-600 dark:bg-amber-900/50' : 'bg-gray-200 text-gray-500 dark:bg-gray-700'))"
                                >
                                    <FileWarning v-if="form.request_type === 'cancel'" :size="20" />
                                    <TrendingDown v-else-if="financialDiff < 0" :size="20" />
                                    <ArrowUpRight v-else-if="financialDiff > 0" :size="20" />
                                    <Calculator v-else :size="20" />
                                </div>
                            </div>

                            <!-- Rincian Pembanding Subtotal -->
                            <div class="space-y-2 pt-1 text-xs">
                                <div class="flex justify-between items-center py-1.5 border-b border-gray-100 dark:border-gray-800">
                                    <span class="text-gray-500 dark:text-gray-400">Total Nilai Semula:</span>
                                    <span class="font-mono font-bold text-gray-900 dark:text-white">
                                        {{ formatCurrency(originalTotal) }}
                                    </span>
                                </div>

                                <div class="flex justify-between items-center py-1.5 border-b border-gray-100 dark:border-gray-800">
                                    <span class="text-gray-500 dark:text-gray-400">Estimasi Total Baru:</span>
                                    <span class="font-mono font-bold text-primary-600 dark:text-primary-400">
                                        {{ formatCurrency(newEstimatedTotal) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Item Change Summary breakdown (if modify) -->
                            <div v-if="form.request_type === 'modify'" class="pt-2">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-gray-400 block mb-2">
                                    Statistik Perubahan Item:
                                </span>
                                <div class="grid grid-cols-2 gap-2 text-center text-xs">
                                    <div class="p-2 bg-gray-50 dark:bg-gray-800/60 rounded-lg border border-gray-150 dark:border-gray-800">
                                        <span class="text-gray-400 block text-[10px]">Tetap</span>
                                        <span class="font-bold text-gray-700 dark:text-gray-300 font-mono">{{ itemStats.unchanged }} item</span>
                                    </div>
                                    <div class="p-2 bg-blue-50/60 dark:bg-blue-950/30 rounded-lg border border-blue-100 dark:border-blue-900/40">
                                        <span class="text-blue-600 dark:text-blue-400 block text-[10px]">Diubah Qty</span>
                                        <span class="font-bold text-blue-700 dark:text-blue-300 font-mono">{{ itemStats.modified }} item</span>
                                    </div>
                                    <div class="p-2 bg-rose-50/60 dark:bg-rose-950/30 rounded-lg border border-rose-100 dark:border-rose-900/40">
                                        <span class="text-rose-600 dark:text-rose-400 block text-[10px]">Dihapus</span>
                                        <span class="font-bold text-rose-700 dark:text-rose-300 font-mono">{{ itemStats.removed }} item</span>
                                    </div>
                                    <div class="p-2 bg-emerald-50/60 dark:bg-emerald-950/30 rounded-lg border border-emerald-100 dark:border-emerald-900/40">
                                        <span class="text-emerald-600 dark:text-emerald-400 block text-[10px]">Tambah Baru</span>
                                        <span class="font-bold text-emerald-700 dark:text-emerald-300 font-mono">{{ itemStats.added }} item</span>
                                    </div>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- SIDEBAR CARD 2: Informasi Dokumen & Sales Rep -->
                    <CardWrapper>
                        <CardHeader 
                            title="Context Dokumen & Kontak" 
                            description="Identitas transaksi yang sedang diajukan"
                        >
                            <template #icon>
                                <Info class="w-5 h-5 text-primary-600" />
                            </template>
                        </CardHeader>

                        <CardSection class="space-y-3 text-xs">
                            <div class="flex items-start gap-2.5">
                                <Calendar class="w-4 h-4 text-gray-400 shrink-0 mt-0.5" />
                                <div>
                                    <span class="text-gray-400 block text-[10px]">Tanggal Dokumen Masuk:</span>
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">
                                        {{ formatDate(order?.order_date) }}
                                    </span>
                                </div>
                            </div>

                            <div v-if="order?.salesperson" class="flex items-start gap-2.5 pt-2 border-t border-gray-100 dark:border-gray-800">
                                <User class="w-4 h-4 text-purple-500 shrink-0 mt-0.5" />
                                <div>
                                    <span class="text-gray-400 block text-[10px]">Sales Representative Penanggung Jawab:</span>
                                    <span class="font-bold text-purple-700 dark:text-purple-300">
                                        {{ order.salesperson.name || order.salesperson.username || 'Tim Sales ERP' }}
                                    </span>
                                </div>
                            </div>

                            <div v-if="order?.client" class="flex items-start gap-2.5 pt-2 border-t border-gray-100 dark:border-gray-800">
                                <Building2 class="w-4 h-4 text-blue-500 shrink-0 mt-0.5" />
                                <div>
                                    <span class="text-gray-400 block text-[10px]">Klien Pembeli:</span>
                                    <span class="font-semibold text-gray-800 dark:text-gray-200">
                                        {{ order.client.name || order.client.company_name }}
                                    </span>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- SIDEBAR CARD 3: Prosedur & Syarat Ketentuan -->
                    <CardWrapper class="bg-primary-50/30 dark:bg-primary-950/20 border-primary-150 dark:border-primary-900/40">
                        <CardHeader 
                            title="Panduan Prosedur ERP" 
                            description="Ketentuan peninjauan permohonan perubahan"
                        >
                            <template #icon>
                                <ShieldCheck class="w-5 h-5 text-primary-600" />
                            </template>
                        </CardHeader>

                        <CardSection class="space-y-2.5 text-xs text-gray-600 dark:text-gray-400">
                            <div class="flex items-start gap-2">
                                <Clock class="w-4 h-4 text-primary-600 shrink-0 mt-0.5" />
                                <span>Peninjauan dilakukan oleh Tim Admin dalam <strong>1x24 jam kerja</strong>.</span>
                            </div>
                            <div class="flex items-start gap-2">
                                <CheckCircle2 class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" />
                                <span>Jika disetujui, kuantitas dan tagihan Sales Order (SO) akan diperbarui secara otomatis.</span>
                            </div>
                            <div class="flex items-start gap-2">
                                <AlertTriangle class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" />
                                <span>Pesanan yang sudah dalam status <strong>Processing / Completed</strong> tidak dapat diajukan perubahan.</span>
                            </div>
                        </CardSection>
                    </CardWrapper>

                </div>

            </div>

            <!-- Floating Form Action Bar (Full Width at Bottom) -->
            <FloatingFormActions 
                :cancelHref="route(backRoute, order?.order_id)" 
                saveLabel="Kirim Pengajuan Perubahan" 
                cancelLabel="Batal"
                :isProcessing="form.processing"
            />
        </form>

    </AuthenticatedLayout>
</template>
