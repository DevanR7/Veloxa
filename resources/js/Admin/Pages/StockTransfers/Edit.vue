<script setup>
import { computed, watch } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import Badge from '@/Components/Badge.vue';

import InputNumber from 'primevue/inputnumber';
import { Truck, Plus, Trash2, ArrowRightLeft, FileText, Package, AlertCircle } from 'lucide-vue-next';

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
    origin_branch_id: props.transfer.origin_branch_id === null ? 'hq' : props.transfer.origin_branch_id,
    destination_branch_id: props.transfer.destination_branch_id === null ? 'hq' : props.transfer.destination_branch_id,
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
        { label: props.hqBranch ? props.hqBranch.name : 'Kantor Pusat (Gudang Utama HQ)', value: 'hq' },
        ...props.branches.map(b => ({ label: b.name, value: b.id }))
    ];
});

// Format Opsi Cabang Tujuan (Exclude Gudang Asal)
const destinationBranchOptions = computed(() => {
    return originBranchOptions.value.filter(b => b.value !== form.origin_branch_id);
});

// Watch Origin Branch to reload products
watch(() => form.origin_branch_id, (newVal) => {
    if (props.isGlobalUser) {
        router.reload({
            data: { branch_id: newVal || '' },
            only: ['products'],
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                form.items.forEach((item, index) => {
                    if (item.product_id) onProductSelect(index);
                });
            }
        });
    }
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
    form.items = [{ product_id: null, quantity: 1, available_stock: 0, unit: '' }];
    toast.add({
        severity: 'info',
        summary: 'Gudang Asal Diubah',
        detail: 'Rincian barang telah dikosongkan untuk menyesuaikan ketersediaan stok.',
        life: 4000
    });
};

const submit = () => {
    if (form.items.some(i => !i.product_id)) {
        toast.add({
            severity: 'warn',
            summary: 'Data Belum Lengkap',
            detail: 'Mohon pilih komoditas barang pada setiap baris.',
            life: 4000
        });
        return;
    }
    if (form.origin_branch_id === form.destination_branch_id) {
        toast.add({
            severity: 'error',
            summary: 'Rute Tidak Valid',
            detail: 'Gudang asal dan gudang tujuan tidak boleh sama.',
            life: 4000
        });
        return;
    }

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
        origin_branch_id: data.origin_branch_id === 'hq' ? null : data.origin_branch_id,
        destination_branch_id: data.destination_branch_id === 'hq' ? null : data.destination_branch_id,
        transfer_date: parseDate(data.transfer_date)
    })).put(route('admin.stock-transfers.update', props.transfer.transfer_id));
};
</script>

<template>
    <Head :title="`Edit Mutasi: ${transfer.transfer_number}`" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Edit Draf Mutasi" 
            :subtitle="`Perbarui rencana mutasi stok #${transfer.transfer_number} sebelum dikirim.`"
        >
            <BackButton :href="route('admin.stock-transfers.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-20 w-full space-y-6">
            
            <!-- HEADER DOKUMEN MUTASI CARD -->
            <CardWrapper>
                <CardSection title="Header Dokumen Mutasi" :icon="FileText">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
                        <div class="md:col-span-1">
                            <DateInput 
                                v-model="form.transfer_date" 
                                label="Tanggal Berangkat *" 
                                required 
                                :errorMessage="form.errors.transfer_date" 
                            />
                        </div>
                        <div class="md:col-span-3 grid grid-cols-1 md:grid-cols-2 gap-5">
                            <SelectInput 
                                v-model="form.origin_branch_id" 
                                label="Gudang Asal (Pengirim) *" 
                                :options="originBranchOptions" 
                                @update:modelValue="handleOriginChange" 
                                required 
                                :disabled="!isGlobalUser" 
                                :errorMessage="form.errors.origin_branch_id" 
                            />
                            <SelectInput 
                                v-model="form.destination_branch_id" 
                                label="Gudang Tujuan (Penerima) *" 
                                :options="destinationBranchOptions" 
                                required 
                                filter 
                                :errorMessage="form.errors.destination_branch_id" 
                            />
                        </div>
                        <div class="md:col-span-4 pt-1">
                            <TextInput 
                                v-model="form.notes" 
                                label="Keterangan / Nama Supir Pengirim" 
                                placeholder="Contoh: Dikirim via Pickup L300 Nopol B 1234 CD, Pengirim Bp. Agus..." 
                                :errorMessage="form.errors.notes" 
                            />
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- RINCIAN BARANG LINES CARD -->
            <CardWrapper>
                <div class="p-4 border-b border-gray-200/90 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <Package :size="18" class="text-sky-500" />
                        <h3 class="font-bold text-gray-800 dark:text-gray-200 text-sm">Rincian Komoditas Barang (Lines)</h3>
                    </div>
                    <PrimaryButton 
                        type="button" 
                        @click="addRow" 
                        :icon="Plus" 
                        label="Tambah Baris Barang" 
                        class="!py-1.5 !px-3 text-xs" 
                    />
                </div>

                <ResponsiveTable :items="form.items">
                    <!-- VIEW DESKTOP -->
                    <template #desktop>
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="text-[11px] uppercase font-bold text-gray-600 dark:text-gray-300 bg-gray-50 dark:bg-gray-800/60 border-b border-gray-200/90 dark:border-gray-700/80">
                                <tr>
                                    <th class="p-3 border-r dark:border-gray-700 w-12 text-center">#</th>
                                    <th class="p-3 border-r dark:border-gray-700">Kode & Nama Produk</th>
                                    <th class="p-3 border-r dark:border-gray-700 w-44 text-center">Stok Gudang Asal</th>
                                    <th class="p-3 border-r dark:border-gray-700 w-44 text-center">Kuantitas Mutasi *</th>
                                    <th class="p-3 w-14 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200/90 dark:divide-gray-800">
                                <tr v-for="(item, index) in form.items" :key="index" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                    <td class="p-3 border-r dark:border-gray-800 text-center font-mono text-gray-500 font-medium">{{ index + 1 }}</td>
                                    <td class="p-2 border-r dark:border-gray-800 bg-white dark:bg-gray-900">
                                        <SelectInput 
                                            v-model="item.product_id" 
                                            :options="productOptions" 
                                            @update:modelValue="onProductSelect(index)" 
                                            filter 
                                            required 
                                            placeholder="Pilih Produk / Barang..." 
                                            class="w-full text-xs" 
                                        />
                                    </td>
                                    <td class="p-3 border-r dark:border-gray-800 text-center bg-gray-50/40 dark:bg-gray-900/40">
                                        <span v-if="item.product_id" class="text-xs font-mono font-bold px-2 py-0.5 rounded-md inline-block" :class="item.available_stock > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300 border border-rose-200/60 dark:border-rose-800'">
                                            {{ item.available_stock }} {{ item.unit }}
                                        </span>
                                        <span v-else class="text-xs text-gray-400 font-mono">—</span>
                                    </td>
                                    <td class="p-2 border-r dark:border-gray-800 bg-white dark:bg-gray-900">
                                        <InputNumber 
                                            v-model="item.quantity" 
                                            :min="0.01" 
                                            :max="item.available_stock" 
                                            fluid 
                                            required 
                                            :disabled="!item.product_id" 
                                            :pt="{ pcInputText: { root: { class: '!text-center !font-bold !text-sky-700 dark:!text-sky-400 !py-1.5 !text-xs !font-mono' } } }" 
                                        />
                                    </td>
                                    <td class="p-2 text-center bg-white dark:bg-gray-900">
                                        <button 
                                            type="button" 
                                            @click="removeRow(index)" 
                                            :disabled="form.items.length <= 1" 
                                            class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-rose-950/30 rounded-md disabled:opacity-30 transition-colors mx-auto block"
                                            title="Hapus Baris"
                                        >
                                            <Trash2 :size="16"/>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </template>

                    <!-- VIEW MOBILE -->
                    <template #mobile="{ item, index }">
                        <div class="p-4 space-y-3 bg-white dark:bg-gray-900 border-b border-gray-200/90 dark:border-gray-800">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-gray-700 dark:text-gray-300">Baris Barang #{{ index + 1 }}</span>
                                <button type="button" @click="removeRow(index)" :disabled="form.items.length <= 1" class="p-1 text-rose-500 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-rose-950/30 rounded-md disabled:opacity-30 transition-colors">
                                    <Trash2 :size="16"/>
                                </button>
                            </div>
                            <SelectInput v-model="item.product_id" :options="productOptions" @update:modelValue="onProductSelect(index)" filter required label="Produk / Komoditas *" placeholder="Pilih Produk..." class="w-full text-xs" />
                            <div class="grid grid-cols-2 gap-3 items-end">
                                <div>
                                    <span class="text-[10px] text-gray-500 font-bold uppercase tracking-wider block mb-1">Stok Gudang Asal</span>
                                    <span v-if="item.product_id" class="text-xs font-mono font-bold px-2 py-1 rounded-md inline-block" :class="item.available_stock > 0 ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-300 border border-emerald-200/60 dark:border-emerald-800' : 'bg-rose-50 text-rose-700 dark:bg-rose-950/40 dark:text-rose-300 border border-rose-200/60 dark:border-rose-800'">
                                        {{ item.available_stock }} {{ item.unit }}
                                    </span>
                                    <span v-else class="text-xs text-gray-400 font-mono">—</span>
                                </div>
                                <div>
                                    <label class="text-[10px] text-gray-500 font-bold uppercase tracking-wider block mb-1">Qty Mutasi *</label>
                                    <InputNumber v-model="item.quantity" :min="0.01" :max="item.available_stock" fluid required :disabled="!item.product_id" :pt="{ pcInputText: { root: { class: '!text-center !font-bold !text-sky-700 dark:!text-sky-400 !py-1 !text-xs !font-mono' } } }" />
                                </div>
                            </div>
                        </div>
                    </template>
                </ResponsiveTable>
            </CardWrapper>

            <!-- ACTION BUTTONS BAR -->
            <FloatingFormActions
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan Draf"
                :cancelHref="route('admin.stock-transfers.index')"
                cancelLabel="Batal"
            />
        </form>
    </AuthenticatedLayout>
</template>