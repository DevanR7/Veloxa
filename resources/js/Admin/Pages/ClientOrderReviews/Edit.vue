<script setup>
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import { 
    ShoppingCart, Plus, Trash2, Package, 
    AlertCircle, FileText, DollarSign, FileEdit
} from 'lucide-vue-next';

const props = defineProps({
    products: {
        type: Array,
        default: () => []
    },
    order: {
        type: Object,
        required: true
    }
});

const getCleanNotes = (rawNotes) => {
    if (!rawNotes) return '';
    const systemRegex = /\[Sistem:([\s\S]*?)\]/g;
    return rawNotes.replace(systemRegex, '').trim();
};

const form = useForm({
    document_notes: getCleanNotes(props.order?.notes), // Actual order notes
    revision_notes: '', // Notes for Admin to add revision instructions
    products: props.order?.items ? props.order.items.map(item => ({
        product_id: item.product_id,
        product_code: item.product?.product_code,
        product_name: item.product?.product_name,
        unit_name: item.product?.unit?.name || 'Unit',
        quantity: parseFloat(item.quantity),
        price_per_unit: parseFloat(item.price_per_unit),
        stock_quantity: props.products.find(p => p.product_id === item.product_id)?.stock_quantity || 0
    })) : []
});

// Selected product for dropdown addition
const selectedProductId = ref(null);
const selectedQty = ref(1);
const selectedProductError = ref('');

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const productOptions = computed(() => {
    return props.products.map(p => ({
        label: `${p.product_name} (Stok: ${p.stock_quantity} ${p.unit_name}) - ${formatCurrency(p.selling_price)}`,
        value: p.product_id
    }));
});

const selectedProductObj = computed(() => {
    if (!selectedProductId.value) return null;
    return props.products.find(p => p.product_id === Number(selectedProductId.value));
});

// Add product to table
const addProductItem = () => {
    selectedProductError.value = '';

    if (!selectedProductId.value) {
        selectedProductError.value = 'Silakan pilih produk terlebih dahulu.';
        return;
    }

    const prod = selectedProductObj.value;
    if (!prod) return;

    const qty = Number(selectedQty.value);
    if (!qty || qty <= 0) {
        selectedProductError.value = 'Jumlah kuantitas harus lebih dari 0.';
        return;
    }

    if (qty > prod.stock_quantity) {
        selectedProductError.value = `Jumlah melebihi stok yang tersedia (${prod.stock_quantity} ${prod.unit_name}).`;
        return;
    }

    // Check if already in order items
    const existingIndex = form.products.findIndex(item => item.product_id === prod.product_id);
    if (existingIndex !== -1) {
        const newQty = form.products[existingIndex].quantity + qty;
        if (newQty > prod.stock_quantity) {
            selectedProductError.value = `Total kuantitas melebihi stok (${prod.stock_quantity} ${prod.unit_name}).`;
            return;
        }
        form.products[existingIndex].quantity = newQty;
    } else {
        form.products.push({
            product_id: prod.product_id,
            product_code: prod.product_code,
            product_name: prod.product_name,
            unit_name: prod.unit_name,
            quantity: qty,
            price_per_unit: prod.selling_price,
            stock_quantity: prod.stock_quantity
        });
    }

    // Reset selection
    selectedProductId.value = null;
    selectedQty.value = 1;
};

// Remove item from order
const removeProductItem = (index) => {
    form.products.splice(index, 1);
};

// Calculate total amount
const grandTotal = computed(() => {
    return form.products.reduce((sum, item) => {
        return sum + (Number(item.quantity || 0) * Number(item.price_per_unit || 0));
    }, 0);
});

// Calculate total items count
const totalItemsCount = computed(() => form.products.length);

// Calculate total units quantity
const totalUnitsQty = computed(() => {
    return form.products.reduce((sum, item) => sum + (Number(item.quantity || 0)), 0);
});

// Submit form
const submit = () => {
    if (form.processing) return;
    form.put(route('admin.client-order-reviews.update', props.order.order_id), {
        preserveScroll: true
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Edit Revisi SO: ${order.order_number}`" />

        <!-- Header Utama ERP (Title di Kiri, Kembali di Kanan) -->
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <FileEdit class="w-6 h-6 text-primary-600" />
                    Edit Item & Ajukan Revisi Pesanan Klien
                </h1>
                <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Ubah produk dan kuantitas, kemudian ajukan revisi ini ke klien untuk disetujui.</p>
            </div>

            <div class="shrink-0">
                <BackButton :href="route('admin.client-order-reviews.show', order.order_id)" />
            </div>
        </div>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Main Content (2 Columns) -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Section Pemilihan & Daftar Produk Pesanan -->
                <CardWrapper>
                    <CardHeader 
                        title="Daftar Produk Pesanan" 
                        description="Pilih produk katalog di bawah untuk menambahkan atau merubah item pesanan"
                    >
                        <template #icon>
                            <Package class="w-5 h-5 text-primary-600" />
                        </template>
                    </CardHeader>

                    <CardSection>
                        <div class="space-y-5">
                            <!-- Product Selector Tool -->
                            <div class="p-4 bg-gray-50 dark:bg-gray-800/40 rounded-md border border-gray-200 dark:border-gray-700/60 shadow-2xs">
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-end">
                                    
                                    <div class="sm:col-span-7">
                                        <SelectInput 
                                            v-model="selectedProductId"
                                            label="Pilih Produk Katalog"
                                            :options="productOptions"
                                            optionLabel="label"
                                            optionValue="value"
                                            placeholder="-- Pilih Produk --"
                                            :filter="true"
                                            :showClear="true"
                                        />
                                    </div>

                                    <div class="sm:col-span-3">
                                        <TextInput 
                                            v-model.number="selectedQty"
                                            label="Kuantitas"
                                            type="number"
                                            min="0.01"
                                            step="any"
                                        />
                                    </div>

                                    <div class="sm:col-span-2">
                                        <PrimaryButton 
                                            type="button" 
                                            label="Tambah"
                                            :icon="Plus"
                                            @click="addProductItem" 
                                            class="w-full justify-center py-2 text-sm"
                                        />
                                    </div>
                                </div>

                                <p v-if="selectedProductError" class="text-xs text-red-500 mt-2 font-medium">
                                    {{ selectedProductError }}
                                </p>
                            </div>

                            <!-- Responsive Table & DataTable -->
                            <div class="overflow-hidden border border-gray-200 dark:border-gray-800 rounded-md shadow-2xs">
                                <ResponsiveTable :items="form.products">
                                    <!-- Desktop View: PrimeVue DataTable -->
                                    <template #desktop>
                                        <DataTable :value="form.products" :paginator="false" hoverableRows dataKey="product_id">
                                            <Column header="#" style="width: 3.5rem" class="text-center" headerClass="justify-center">
                                                <template #body="{ index }">
                                                    <span class="text-xs text-gray-500 font-medium">{{ index + 1 }}</span>
                                                </template>
                                            </Column>

                                            <Column field="product_name" header="Produk">
                                                <template #body="{ data }">
                                                    <div class="font-semibold text-gray-900 dark:text-white">
                                                        {{ data.product_name }}
                                                    </div>
                                                    <div class="text-xs text-gray-400 dark:text-gray-500 font-mono">
                                                        {{ data.product_code || 'Kode N/A' }} &bull; Max Stok: {{ data.stock_quantity }} {{ data.unit_name }}
                                                    </div>
                                                </template>
                                            </Column>

                                            <Column field="price_per_unit" header="Harga Satuan" class="text-right" headerClass="justify-end">
                                                <template #body="{ data }">
                                                    <span class="font-mono text-gray-700 dark:text-gray-300">
                                                        {{ formatCurrency(data.price_per_unit) }}
                                                    </span>
                                                </template>
                                            </Column>

                                            <Column field="quantity" header="Kuantitas" class="text-center" headerClass="justify-center" style="width: 8rem">
                                                <template #body="{ data }">
                                                    <div class="flex items-center justify-center gap-1">
                                                        <input 
                                                            type="number" 
                                                            v-model.number="data.quantity" 
                                                            min="0.01" 
                                                            step="any"
                                                            class="w-20 text-center rounded border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 text-xs py-1 px-1.5 focus:ring-primary-500 focus:border-primary-500"
                                                        />
                                                        <span class="text-xs text-gray-500 font-medium">{{ data.unit_name }}</span>
                                                    </div>
                                                </template>
                                            </Column>

                                            <Column field="subtotal" header="Subtotal" class="text-right" headerClass="justify-end">
                                                <template #body="{ data }">
                                                    <span class="font-mono font-bold text-gray-900 dark:text-white">
                                                        {{ formatCurrency(Number(data.quantity || 0) * Number(data.price_per_unit || 0)) }}
                                                    </span>
                                                </template>
                                            </Column>

                                            <Column header="Aksi" class="text-center" headerClass="justify-center" style="width: 4rem">
                                                <template #body="{ index }">
                                                    <TableActionButton 
                                                        :icon="Trash2" 
                                                        title="Hapus Item"
                                                        severity="danger" 
                                                        @click="removeProductItem(index)"
                                                    />
                                                </template>
                                            </Column>
                                        </DataTable>
                                    </template>

                                    <!-- Mobile Card View -->
                                    <template #mobile="{ item, index }">
                                        <div class="p-4 space-y-2 border-b border-gray-150 dark:border-gray-800 last:border-0">
                                            <div class="flex justify-between items-start gap-2">
                                                <div>
                                                    <span class="text-xs text-gray-400 font-mono">#{{ index + 1 }}</span>
                                                    <p class="font-semibold text-sm text-gray-900 dark:text-white">
                                                        {{ item.product_name }}
                                                    </p>
                                                    <p class="text-xs text-gray-400 font-mono">
                                                        {{ item.product_code }} &bull; Max Stok: {{ item.stock_quantity }} {{ item.unit_name }}
                                                    </p>
                                                </div>
                                                <TableActionButton 
                                                    :icon="Trash2" 
                                                    title="Hapus Item"
                                                    severity="danger" 
                                                    @click="removeProductItem(index)"
                                                />
                                            </div>
                                            <div class="flex justify-between items-center text-xs pt-2 border-t border-dashed border-gray-150 dark:border-gray-800">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-gray-500">Qty:</span>
                                                    <input 
                                                        type="number" 
                                                        v-model.number="item.quantity" 
                                                        min="0.01" 
                                                        step="any"
                                                        class="w-16 text-center rounded border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-xs py-0.5 px-1"
                                                    />
                                                    <span class="text-gray-500">{{ item.unit_name }}</span>
                                                </div>
                                                <span class="font-mono font-bold text-gray-900 dark:text-white text-sm">
                                                    {{ formatCurrency(Number(item.quantity || 0) * Number(item.price_per_unit || 0)) }}
                                                </span>
                                            </div>
                                        </div>
                                    </template>

                                    <!-- Empty State -->
                                    <template #empty>
                                        <div class="text-center py-8 text-gray-400 dark:text-gray-500">
                                            <Package class="w-8 h-8 mx-auto mb-2 opacity-50" />
                                            <p class="text-sm font-medium">Belum ada produk yang ditambahkan ke dalam daftar pesanan.</p>
                                        </div>
                                    </template>
                                </ResponsiveTable>
                            </div>

                            <p v-if="form.errors.products" class="text-xs text-red-500 font-medium">
                                {{ form.errors.products }}
                            </p>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Section Catatan Tambahan -->
                <CardWrapper>
                    <CardHeader 
                        title="Catatan Dokumen Pesanan" 
                        description="Ubah catatan instruksi pengiriman atau pesan dari klien pada dokumen ini"
                    >
                        <template #icon>
                            <FileText class="w-5 h-5 text-indigo-600" />
                        </template>
                    </CardHeader>

                    <CardSection>
                        <TextareaInput 
                            v-model="form.document_notes"
                            placeholder="Catatan pada dokumen pesanan..."
                            :errorMessage="form.errors.document_notes"
                            rows="2"
                        />
                    </CardSection>
                </CardWrapper>

                <CardWrapper>
                    <CardHeader 
                        title="Instruksi & Catatan Revisi" 
                        description="Berikan penjelasan kepada Klien mengenai alasan Anda merubah item pesanannya"
                    >
                        <template #icon>
                            <FileText class="w-5 h-5 text-primary-600" />
                        </template>
                    </CardHeader>

                    <CardSection>
                        <TextareaInput 
                            v-model="form.revision_notes"
                            placeholder="Contoh: Stok produk A sedang kosong sehingga dihapus dari pesanan, mohon konfirmasi revisi ini..."
                            :errorMessage="form.errors.revision_notes"
                            rows="3"
                        />
                    </CardSection>
                </CardWrapper>

            </div>

            <!-- Sidebar Column (1 Column) -->
            <div class="lg:col-span-1 space-y-6">
                
                <!-- Ringkasan Pesanan Card -->
                <CardWrapper class="sticky top-6">
                    <CardHeader 
                        title="Ringkasan Pesanan" 
                        description="Rincian total nilai dan estimasi pesanan"
                    >
                        <template #icon>
                            <DollarSign class="w-5 h-5 text-primary-600" />
                        </template>
                    </CardHeader>

                    <CardSection>
                        <div class="space-y-5">
                            <div class="space-y-3">
                                <div class="flex justify-between text-xs text-gray-600 dark:text-gray-400">
                                    <span>Total Varian Produk</span>
                                    <span class="font-semibold text-gray-900 dark:text-white">{{ totalItemsCount }} Jenis Produk</span>
                                </div>
                                <div class="flex justify-between text-xs text-gray-600 dark:text-gray-400">
                                    <span>Total Kuantitas Barang</span>
                                    <span class="font-semibold text-gray-900 dark:text-white font-mono">{{ totalUnitsQty }} Unit</span>
                                </div>
                                <div class="pt-3 border-t border-gray-150 dark:border-gray-800 flex justify-between items-baseline">
                                    <span class="text-xs uppercase tracking-wider font-bold text-gray-700 dark:text-gray-300">Estimasi Total</span>
                                    <span class="text-xl font-bold font-mono text-primary-600 dark:text-primary-400">
                                        {{ formatCurrency(grandTotal) }}
                                    </span>
                                </div>
                            </div>

                            <!-- Alert Info -->
                            <div class="bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-900/60 rounded-md p-3.5 text-xs text-indigo-800 dark:text-indigo-300">
                                <div class="flex items-start gap-2.5">
                                    <AlertCircle class="w-4 h-4 shrink-0 text-indigo-600 dark:text-indigo-400 mt-0.5" />
                                    <div class="space-y-1">
                                        <p class="font-semibold text-indigo-900 dark:text-indigo-200">Menunggu Approval Klien</p>
                                        <p class="text-[11px] leading-relaxed text-indigo-700 dark:text-indigo-300">
                                            Pesanan yang diubah akan berstatus <strong>Menunggu Revisi Klien</strong>. Klien akan meninjau perubahan Anda melalui Portal mereka dan menyetujui ulang pesanan.
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <PrimaryButton 
                                type="submit" 
                                label="Simpan & Ajukan Revisi" 
                                :icon="ShoppingCart"
                                :isLoading="form.processing"
                                :disabled="form.processing || form.products.length === 0"
                                class="w-full justify-center py-2.5 !bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600"
                            />
                        </div>
                    </CardSection>
                </CardWrapper>

            </div>

        </form>

    </AuthenticatedLayout>
</template>
