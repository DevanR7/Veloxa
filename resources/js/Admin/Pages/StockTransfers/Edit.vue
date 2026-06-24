<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';

import InputNumber from 'primevue/inputnumber';
import { Save, Truck, Plus, Trash2, MapPin, ArrowRightLeft, Calendar, FileText, Package, AlertCircle, ArrowRight, ArrowDown } from 'lucide-vue-next';

const props = defineProps({
    transfer: Object,
    branches: Array,
    hqBranch: Object,
    products: Array,
    isGlobalUser: Boolean,
    userBranchId: [Number, String]
});

const toast = useToast();

const form = useForm({
    transfer_date: new Date(props.transfer.transfer_date),
    origin_branch_id: props.transfer.origin_branch_id,
    destination_branch_id: props.transfer.destination_branch_id,
    notes: props.transfer.notes || '',
    items: props.transfer.items.map(i => {
        const prod = props.products.find(p => p.id === i.product_id);
        return {
            product_id: i.product_id,
            quantity: Number(i.quantity),
            available_stock: prod ? prod.stock : 0,
            unit: prod ? prod.unit : ''
        };
    })
});

// Format Opsi Cabang Asal
const originBranchOptions = computed(() => {
    return [
        { label: props.hqBranch ? props.hqBranch.name : 'Kantor Pusat (Gudang Utama HQ)', value: null },
        ...props.branches.map(b => ({ label: b.name, value: b.id }))
    ];
});

// Format Opsi Cabang Tujuan (Exclude Gudang Asal)
const destinationBranchOptions = computed(() => {
    return originBranchOptions.value.filter(b => b.value !== form.origin_branch_id);
});

const productOptions = computed(() => props.products.map(p => ({
    label: `[${p.code || '-'}] ${p.name} (Stok: ${p.stock} ${p.unit})`,
    value: p.id
})));

const addRow = () => form.items.push({ product_id: null, quantity: 1, available_stock: 0, unit: '' });
const removeRow = (idx) => form.items.splice(idx, 1);

const onProductSelect = (index) => {
    const prodId = form.items[index].product_id;
    const prod = props.products.find(p => p.id === prodId);
    if (prod) {
        form.items[index].available_stock = prod.stock;
        form.items[index].unit = prod.unit;
    }
};

const handleOriginChange = () => {
    // Kosongkan rincian barang ketika gudang asal diubah karena stok ketersediaan juga berbeda
    form.items = [{ product_id: null, quantity: 1, available_stock: 0, unit: '' }];
    toast.add({
        severity: 'info',
        summary: 'Gudang Asal Diubah',
        detail: 'Rincian barang telah dikosongkan untuk menyesuaikan ketersediaan stok.',
        life: 5000
    });
};

const submit = () => {
    if (form.items.some(i => !i.product_id)) {
        toast.add({
            severity: 'warn',
            summary: 'Data Belum Lengkap',
            detail: 'Mohon pilih komoditas barang.',
            life: 5000
        });
        return;
    }
    if (form.origin_branch_id === form.destination_branch_id) {
        toast.add({
            severity: 'error',
            summary: 'Rute Tidak Valid',
            detail: 'Gudang asal dan tujuan tidak boleh sama.',
            life: 5000
        });
        return;
    }

    // Validasi stok di frontend (Meskipun di backend dilindungi lagi)
    const outOfStock = form.items.find(i => i.quantity > i.available_stock);
    if (outOfStock) {
        toast.add({
            severity: 'error',
            summary: 'Stok Tidak Mencukupi',
            detail: `Stok tidak cukup! Anda mencoba mengirim ${outOfStock.quantity} unit, sedangkan sisa stok hanya ${outOfStock.available_stock} unit.`,
            life: 5000
        });
        return;
    }

    const parseDate = (dObj) => {
        if (!dObj) return null;
        const d = new Date(dObj);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    form.transform((data) => ({
        ...data,
        transfer_date: parseDate(data.transfer_date)
    })).put(route('admin.stock-transfers.update', props.transfer.transfer_id));
};
</script>

<template>
    <Head :title="`Edit Mutasi: ${transfer.transfer_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Edit Draf Mutasi: ${transfer.transfer_number}`" subtitle="Perbarui rencana mutasi stok Anda sebelum dikirim.">
            <BackButton :href="route('admin.stock-transfers.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="space-y-4 pb-20 max-w-6xl mx-auto">
            <!-- HEADER DOKUMEN -->
            <CardWrapper class="p-4">
                <div class="flex items-center gap-2 mb-3 pb-2 border-b border-gray-100 dark:border-gray-800">
                    <FileText :size="16" class="text-gray-500 dark:text-gray-400" />
                    <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200">Header Dokumen Mutasi</h3>
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="md:col-span-1">
                        <DateInput v-model="form.transfer_date" label="Tgl. Berangkat *" required :errorMessage="form.errors.transfer_date" />
                    </div>
                    <div class="md:col-span-3 grid grid-cols-1 md:grid-cols-2 gap-4">
                        <SelectInput v-model="form.origin_branch_id" label="Gudang Asal (Pengirim) *" :options="originBranchOptions" @update:modelValue="handleOriginChange" required :disabled="!isGlobalUser" :errorMessage="form.errors.origin_branch_id" />
                        <SelectInput v-model="form.destination_branch_id" label="Gudang Tujuan (Penerima) *" :options="destinationBranchOptions" required filter :errorMessage="form.errors.destination_branch_id" />
                    </div>
                    <div class="md:col-span-4 mt-1">
                        <TextInput v-model="form.notes" label="Keterangan / Nama Supir Pengirim" placeholder="Cth: Dikirim via Pickup L300 Nopol B 1234 CD..." :errorMessage="form.errors.notes" />
                    </div>
                </div>
            </CardWrapper>

            <!-- MUATAN BARANG -->
            <CardWrapper class="p-0 border border-gray-200 dark:border-gray-700 shadow-sm overflow-hidden">
                <div class="p-3 border-b border-gray-200 dark:border-gray-700 bg-gray-100/80 dark:bg-gray-800/80 flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <Package :size="16" class="text-indigo-600 dark:text-indigo-400" />
                        <h3 class="text-sm font-bold text-gray-800 dark:text-gray-200">Rincian Barang (Lines)</h3>
                    </div>
                    <PrimaryButton type="button" @click="addRow" :icon="Plus" label="Tambah Baris" class="!py-1 !px-2.5 text-[11px]" />
                </div>
                
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm border-collapse">
                        <thead class="text-xs text-gray-700 bg-gray-50 dark:bg-gray-800/50 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="p-2 border-r dark:border-gray-700 w-10 text-center font-semibold">#</th>
                                <th class="p-2 border-r dark:border-gray-700 font-semibold">Kode & Nama Produk</th>
                                <th class="p-2 border-r dark:border-gray-700 w-40 text-center font-semibold">Stok Gudang</th>
                                <th class="p-2 border-r dark:border-gray-700 w-40 text-center font-semibold">Qty Mutasi</th>
                                <th class="p-2 w-12 text-center font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            <tr v-for="(item, index) in form.items" :key="index" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                <td class="p-2 border-r dark:border-gray-700 text-center text-xs text-gray-500 font-medium">{{ index + 1 }}</td>
                                <td class="p-1.5 border-r dark:border-gray-700 bg-white dark:bg-gray-900/50">
                                    <SelectInput v-model="item.product_id" :options="productOptions" @update:modelValue="onProductSelect(index)" filter required placeholder="Pilih Produk..." class="w-full" />
                                </td>
                                <td class="p-2 border-r dark:border-gray-700 text-center bg-gray-50/30 dark:bg-gray-900/20">
                                    <span v-if="item.product_id" class="text-[11px] font-mono font-bold px-2 py-0.5 rounded" :class="item.available_stock > 0 ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20 dark:text-emerald-400' : 'bg-red-50 text-red-600 dark:bg-red-900/20 dark:text-red-400'">
                                        {{ item.available_stock }} {{ item.unit }}
                                    </span>
                                    <span v-else class="text-[10px] text-gray-400">-</span>
                                </td>
                                <td class="p-1.5 border-r dark:border-gray-700 bg-white dark:bg-gray-900/50">
                                    <InputNumber v-model="item.quantity" :min="0.01" :max="item.available_stock" fluid required :disabled="!item.product_id" :pt="{ pcInputText: { root: { class: '!text-center !font-bold !text-indigo-600 !py-1.5 !text-sm' } } }" />
                                </td>
                                <td class="p-1.5 text-center bg-white dark:bg-gray-900/50">
                                    <button type="button" @click="removeRow(index)" :disabled="form.items.length <= 1" class="p-1.5 text-red-500 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20 rounded disabled:opacity-30 transition-colors mx-auto block">
                                        <Trash2 :size="14"/>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </CardWrapper>

            <!-- ACTION BUTTONS BAR -->
            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t shadow-2xl flex justify-end gap-3">
                <BackButton :href="route('admin.stock-transfers.index')" label="Batal" />
                <PrimaryButton type="submit" :icon="Save" label="Simpan Perubahan Draf" :isLoading="form.processing" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md" />
            </div>
        </form>
    </AuthenticatedLayout>
</template>