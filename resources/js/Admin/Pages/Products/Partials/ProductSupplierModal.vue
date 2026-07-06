<script setup>
import { ref, computed, watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

import Modal from '@/Components/UI/Modal.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';

import { Truck, Tag, DollarSign, Clock, Package, AlertTriangle, FileText, Star } from 'lucide-vue-next';

const props = defineProps({
    product: Object,
    editingLink: Object,         // null = mode tambah baru
    allSuppliers: Array,
    registeredSupplierIds: Array,
});

const emit = defineEmits(['close']);

const isEditMode = computed(() => !!props.editingLink);

// Filter supplier yang belum terdaftar (untuk mode tambah)
const availableSuppliers = computed(() => {
    if (isEditMode.value) return props.allSuppliers;
    return props.allSuppliers.filter(
        s => !props.registeredSupplierIds.includes(s.supplier_id)
    );
});

const form = useForm({
    supplier_id: null,
    is_primary: false,
    is_taxable: false,
    is_active: true,
    supplier_product_code: '',
    supplier_product_name: '',
    purchase_price: null,
    minimum_order_qty: null,
    lead_time_days: null,
    notes: '',
});

// Isi form jika mode edit
watch(() => props.editingLink, (link) => {
    if (link) {
        form.supplier_id = link.supplier_id;
        form.is_primary = link.is_primary ?? false;
        form.is_taxable = link.is_taxable ?? false;
        form.is_active = link.is_active ?? true;
        form.supplier_product_code = link.supplier_product_code ?? '';
        form.supplier_product_name = link.supplier_product_name ?? '';
        form.purchase_price = link.purchase_price ?? null;
        form.minimum_order_qty = link.minimum_order_qty ?? null;
        form.lead_time_days = link.lead_time_days ?? null;
        form.notes = link.notes ?? '';
    } else {
        form.reset();
        form.is_active = true;
    }
}, { immediate: true });

const submit = () => {
    if (isEditMode.value) {
        form.put(
            route('admin.products.suppliers.update', {
                product: props.product.product_id,
                productSupplier: props.editingLink.id,
            }),
            {
                preserveScroll: true,
                onSuccess: () => emit('close'),
            }
        );
    } else {
        form.post(
            route('admin.products.suppliers.store', {
                product: props.product.product_id,
            }),
            {
                preserveScroll: true,
                onSuccess: () => emit('close'),
            }
        );
    }
};
</script>

<template>
    <Modal :show="true" @close="$emit('close')" maxWidth="2xl">
        <div class="p-6">
            <!-- Header -->
            <div class="flex items-center gap-3 mb-6">
                <div class="w-10 h-10 rounded-lg bg-indigo-100 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                    <Truck :size="20" />
                </div>
                <div>
                    <h2 class="text-lg font-bold text-gray-900 dark:text-white">
                        {{ isEditMode ? 'Edit Data Pemasok' : 'Tambah Pemasok Baru' }}
                    </h2>
                    <p class="text-xs text-gray-500 dark:text-gray-400">
                        Produk: <span class="font-semibold">{{ product.product_name }}</span>
                    </p>
                </div>
            </div>

            <form @submit.prevent="submit" class="space-y-5">

                <!-- Pilih Supplier (hanya saat tambah baru) -->
                <SelectInput
                    v-if="!isEditMode"
                    label="Supplier"
                    v-model="form.supplier_id"
                    :options="availableSuppliers.map(s => ({ value: s.supplier_id, label: s.supplier_name + (s.supplier_code ? ` (${s.supplier_code})` : '') }))"
                    placeholder="Pilih supplier..."
                    :errorMessage="form.errors.supplier_id"
                    required
                />

                <!-- Info Supplier (saat edit, tampilkan nama) -->
                <div v-else class="px-4 py-3 rounded-lg bg-indigo-50 dark:bg-indigo-900/20 border border-indigo-200 dark:border-indigo-800">
                    <p class="text-xs text-indigo-500 dark:text-indigo-400 font-semibold uppercase tracking-wider mb-1">Supplier</p>
                    <p class="font-bold text-indigo-800 dark:text-indigo-200">{{ editingLink?.supplier?.supplier_name }}</p>
                </div>

                <!-- Flags Bisnis Penting -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 p-4 bg-gray-50 dark:bg-gray-800/50 rounded-lg border border-gray-200 dark:border-gray-700">
                    <div>
                        <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2 flex items-center gap-1">
                            <AlertTriangle :size="11" class="text-orange-400" />
                            Status Pajak PPN
                        </p>
                        <CheckboxInput
                            v-model="form.is_taxable"
                            label="Kena PPN di setiap PO"
                            :error="form.errors.is_taxable"
                        />
                        <p class="text-[10px] text-gray-400 mt-1">
                            Centang jika supplier ini mengenakan PPN pada setiap nota/PO.
                        </p>
                    </div>

                    <div>
                        <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2 flex items-center gap-1">
                            <Star :size="11" class="text-indigo-400" />
                            Supplier Utama
                        </p>
                        <CheckboxInput
                            v-model="form.is_primary"
                            label="Jadikan supplier utama"
                            :error="form.errors.is_primary"
                        />
                        <p class="text-[10px] text-gray-400 mt-1">
                            Supplier utama akan menjadi default saat membuat PO.
                        </p>
                    </div>

                    <div>
                        <p class="text-[11px] font-bold text-gray-500 uppercase tracking-wider mb-2 flex items-center gap-1">
                            <Package :size="11" class="text-green-400" />
                            Status Aktif
                        </p>
                        <CheckboxInput
                            v-model="form.is_active"
                            label="Supplier ini aktif"
                            :error="form.errors.is_active"
                        />
                        <p class="text-[10px] text-gray-400 mt-1">
                            Nonaktifkan jika hubungan dagang sedang ditangguhkan.
                        </p>
                    </div>
                </div>

                <!-- Data Harga & Logistik -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <CurrencyInput
                        label="Harga Beli Standar"
                        :leftIcon="DollarSign"
                        v-model="form.purchase_price"
                        placeholder="0"
                        :error="form.errors.purchase_price"
                    />
                    <TextInput
                        label="Min. Order Qty (MOQ)"
                        :leftIcon="Package"
                        v-model="form.minimum_order_qty"
                        type="number"
                        min="0"
                        placeholder="cth: 10"
                        :error="form.errors.minimum_order_qty"
                    />
                    <TextInput
                        label="Lead Time (hari)"
                        :leftIcon="Clock"
                        v-model="form.lead_time_days"
                        type="number"
                        min="0"
                        placeholder="cth: 3"
                        :error="form.errors.lead_time_days"
                    />
                </div>

                <!-- Identitas Produk di Supplier -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <TextInput
                        label="Kode SKU di Supplier"
                        :leftIcon="Tag"
                        v-model="form.supplier_product_code"
                        placeholder="Kode produk versi supplier"
                        :error="form.errors.supplier_product_code"
                    />
                    <TextInput
                        label="Nama Produk di Supplier"
                        :leftIcon="Package"
                        v-model="form.supplier_product_name"
                        placeholder="Nama produk versi supplier"
                        :error="form.errors.supplier_product_name"
                    />
                </div>

                <!-- Catatan -->
                <div>
                    <label class="block text-xs font-bold text-gray-600 dark:text-gray-400 uppercase tracking-wider mb-1.5">
                        Catatan
                    </label>
                    <div class="relative">
                        <FileText class="absolute left-3 top-3 text-gray-400" :size="15" />
                        <textarea
                            v-model="form.notes"
                            rows="2"
                            placeholder="Catatan khusus mengenai pemasok ini (opsional)..."
                            class="w-full pl-9 pr-4 py-2.5 text-sm border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-800 text-gray-900 dark:text-gray-100 focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none"
                        ></textarea>
                    </div>
                </div>

                <!-- Actions -->
                <div class="flex justify-end gap-3 pt-2 border-t border-gray-100 dark:border-gray-700">
                    <SecondaryButton type="button" label="Batal" @click="$emit('close')" />
                    <PrimaryButton
                        type="submit"
                        :label="isEditMode ? 'Simpan Perubahan' : 'Tambah Pemasok'"
                        :disabled="form.processing"
                        :isLoading="form.processing"
                    />
                </div>
            </form>
        </div>
    </Modal>
</template>

