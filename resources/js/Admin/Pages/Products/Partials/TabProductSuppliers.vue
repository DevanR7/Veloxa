<script setup>
import { ref, computed } from 'vue';
import { router } from '@inertiajs/vue3';
import { useConfirm } from 'primevue/useconfirm';

import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import ProductSupplierModal from './ProductSupplierModal.vue';

import {
    Truck, Plus, Star, Shield, ShieldOff, Trash2,
    Edit2, CheckCircle, XCircle, AlertTriangle, Tag, Clock
} from 'lucide-vue-next';

const props = defineProps({
    product: Object,
    allSuppliers: Array,
});

const confirm = useConfirm();
const showModal = ref(false);
const editingLink = ref(null);

// ID supplier yang sudah terdaftar (untuk filter dropdown di modal)
const registeredSupplierIds = computed(() =>
    (props.product.supplier_links || []).map(link => link.supplier_id)
);

const formatCurrency = (val) => {
    if (!val && val !== 0) return '—';
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val);
};

const openAdd = () => {
    editingLink.value = null;
    showModal.value = true;
};

const openEdit = (link) => {
    editingLink.value = { ...link };
    showModal.value = true;
};

const onModalClose = () => {
    showModal.value = false;
    editingLink.value = null;
};

const setPrimary = (link) => {
    router.post(
        route('admin.products.suppliers.set-primary', {
            product: props.product.product_id,
            productSupplier: link.id,
        }),
        {},
        { preserveScroll: true }
    );
};

const confirmDelete = (link) => {
    confirm.require({
        message: `Hapus ${link.supplier?.supplier_name} dari katalog pemasok produk ini?`,
        header: 'Konfirmasi Hapus',
        icon: 'pi pi-exclamation-triangle',
        acceptClass: 'p-button-danger',
        accept: () => {
            router.delete(
                route('admin.products.suppliers.destroy', {
                    product: props.product.product_id,
                    productSupplier: link.id,
                }),
                { preserveScroll: true }
            );
        }
    });
};
</script>

<template>
    <div class="space-y-4">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2">
                <Truck class="text-indigo-500" :size="18" />
                <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200 uppercase tracking-wider">
                    Daftar Pemasok Terdaftar
                </h3>
                <span class="ml-1 px-2 py-0.5 rounded-full text-xs font-bold bg-indigo-100 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300">
                    {{ (product.supplier_links || []).length }} Supplier
                </span>
            </div>
            <PrimaryButton
                @click="openAdd"
                :icon="Plus"
                label="Tambah Pemasok"
                class="!py-1.5 !text-xs h-8"
            />
        </div>

        <!-- Empty State -->
        <div v-if="!product.supplier_links || product.supplier_links.length === 0"
            class="flex flex-col items-center justify-center py-16 text-center text-gray-400 dark:text-gray-600 bg-gray-50 dark:bg-gray-800/30 rounded-lg border border-dashed border-gray-200 dark:border-gray-700">
            <Truck :size="48" class="mb-3 opacity-30" />
            <p class="text-sm font-medium">Belum ada supplier terdaftar</p>
            <p class="text-xs mt-1 opacity-70">Klik "Tambah Pemasok" untuk mendaftarkan pemasok pertama produk ini.</p>
        </div>

        <!-- Supplier Cards -->
        <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div
                v-for="link in product.supplier_links"
                :key="link.id"
                class="relative rounded-lg border transition-all duration-200"
                :class="link.is_primary
                    ? 'border-indigo-300 bg-indigo-50/50 dark:border-indigo-700 dark:bg-indigo-900/10 shadow-md shadow-indigo-100/50 dark:shadow-none'
                    : 'border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800/50 hover:shadow-sm'"
            >
                <!-- Primary Badge -->
                <div v-if="link.is_primary"
                    class="absolute -top-2 left-4 flex items-center gap-1 px-2.5 py-0.5 bg-indigo-600 text-white text-[10px] font-bold uppercase tracking-widest rounded-full shadow">
                    <Star :size="9" fill="currentColor" />
                    Supplier Utama
                </div>

                <div class="p-5">
                    <!-- Header Supplier -->
                    <div class="flex items-start justify-between gap-3 mb-4">
                        <div class="flex-1">
                            <p class="font-bold text-gray-900 dark:text-white text-sm leading-tight">
                                {{ link.supplier?.supplier_name }}
                            </p>
                            <p v-if="link.supplier?.supplier_code" class="text-[11px] text-gray-400 font-mono mt-0.5">
                                {{ link.supplier.supplier_code }}
                            </p>
                        </div>

                        <!-- Status Badge -->
                        <span class="flex items-center gap-1 px-2 py-1 rounded-lg text-[10px] font-bold uppercase tracking-wider shrink-0"
                            :class="link.is_active
                                ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
                                : 'bg-gray-100 text-gray-500 dark:bg-gray-700 dark:text-gray-400'">
                            <component :is="link.is_active ? CheckCircle : XCircle" :size="10" />
                            {{ link.is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <!-- Detail Info Grid -->
                    <div class="grid grid-cols-2 gap-3 mb-4">
                        <!-- Harga Beli -->
                        <div class="bg-white dark:bg-gray-800 rounded-lg p-3 border border-gray-100 dark:border-gray-700">
                            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1">Harga Beli Std</p>
                            <p class="text-sm font-bold text-gray-800 dark:text-gray-200">{{ formatCurrency(link.purchase_price) }}</p>
                        </div>

                        <!-- Pajak -->
                        <div class="rounded-lg p-3 border"
                            :class="link.is_taxable
                                ? 'bg-orange-50 border-orange-200 dark:bg-orange-900/20 dark:border-orange-800'
                                : 'bg-gray-50 border-gray-100 dark:bg-gray-800 dark:border-gray-700'">
                            <p class="text-[10px] font-bold uppercase tracking-wider mb-1"
                                :class="link.is_taxable ? 'text-orange-500' : 'text-gray-400'">
                                Status Pajak PPN
                            </p>
                            <div class="flex items-center gap-1">
                                <component :is="link.is_taxable ? AlertTriangle : Shield" :size="12"
                                    :class="link.is_taxable ? 'text-orange-500' : 'text-gray-400'" />
                                <span class="text-xs font-bold"
                                    :class="link.is_taxable ? 'text-orange-600 dark:text-orange-400' : 'text-gray-500 dark:text-gray-400'">
                                    {{ link.is_taxable ? 'Kena PPN' : 'Bebas PPN' }}
                                </span>
                            </div>
                        </div>

                        <!-- MOQ -->
                        <div class="bg-white dark:bg-gray-800 rounded-lg p-3 border border-gray-100 dark:border-gray-700">
                            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1 flex items-center gap-1">
                                <Tag :size="9" /> Min. Order
                            </p>
                            <p class="text-sm font-bold text-gray-800 dark:text-gray-200">
                                {{ link.minimum_order_qty ? link.minimum_order_qty + ' unit' : '—' }}
                            </p>
                        </div>

                        <!-- Lead Time -->
                        <div class="bg-white dark:bg-gray-800 rounded-lg p-3 border border-gray-100 dark:border-gray-700">
                            <p class="text-[10px] text-gray-400 font-bold uppercase tracking-wider mb-1 flex items-center gap-1">
                                <Clock :size="9" /> Lead Time
                            </p>
                            <p class="text-sm font-bold text-gray-800 dark:text-gray-200">
                                {{ link.lead_time_days !== null ? link.lead_time_days + ' hari' : '—' }}
                            </p>
                        </div>
                    </div>

                    <!-- SKU Supplier -->
                    <div v-if="link.supplier_product_code || link.supplier_product_name"
                        class="mb-4 px-3 py-2 bg-gray-50 dark:bg-gray-700/50 rounded-lg border border-gray-100 dark:border-gray-700">
                        <p v-if="link.supplier_product_code" class="text-[11px] text-gray-500">
                            SKU Supplier: <span class="font-mono font-bold text-gray-700 dark:text-gray-300">{{ link.supplier_product_code }}</span>
                        </p>
                        <p v-if="link.supplier_product_name" class="text-[11px] text-gray-500 mt-0.5">
                            Nama di Supplier: <span class="font-semibold text-gray-700 dark:text-gray-300">{{ link.supplier_product_name }}</span>
                        </p>
                    </div>

                    <!-- Catatan -->
                    <p v-if="link.notes" class="text-xs text-gray-500 italic mb-4 line-clamp-2">
                        "{{ link.notes }}"
                    </p>

                    <!-- Action Buttons -->
                    <div class="flex items-center gap-2 pt-3 border-t border-gray-100 dark:border-gray-700">
                        <button
                            v-if="!link.is_primary"
                            @click="setPrimary(link)"
                            class="flex-1 flex items-center justify-center gap-1.5 text-xs font-bold py-1.5 px-3 rounded-lg border border-indigo-200 bg-indigo-50 text-indigo-600 hover:bg-indigo-100 dark:border-indigo-800 dark:bg-indigo-900/20 dark:text-indigo-400 dark:hover:bg-indigo-900/40 transition-colors"
                        >
                            <Star :size="11" />
                            Jadikan Utama
                        </button>

                        <button
                            @click="openEdit(link)"
                            class="flex items-center gap-1 text-xs font-bold py-1.5 px-3 rounded-lg border border-gray-200 bg-white text-gray-600 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600 transition-colors"
                        >
                            <Edit2 :size="11" />
                            Edit
                        </button>

                        <button
                            v-if="!link.is_primary"
                            @click="confirmDelete(link)"
                            class="flex items-center gap-1 text-xs font-bold py-1.5 px-3 rounded-lg border border-red-100 bg-red-50 text-red-500 hover:bg-red-100 dark:border-red-900/50 dark:bg-red-900/20 dark:text-red-400 dark:hover:bg-red-900/30 transition-colors"
                        >
                            <Trash2 :size="11" />
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah/Edit -->
    <ProductSupplierModal
        v-if="showModal"
        :product="product"
        :editing-link="editingLink"
        :all-suppliers="allSuppliers"
        :registered-supplier-ids="registeredSupplierIds"
        @close="onModalClose"
    />
</template>

