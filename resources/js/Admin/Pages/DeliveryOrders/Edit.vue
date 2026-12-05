<script setup>
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { computed } from 'vue';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';

import { Plus, Trash2, Truck, Package, User, FileText, Save, Send, FileSignature, Lock } from 'lucide-vue-next';

const props = defineProps({
    deliveryOrder: Object,
    clients: Array,
    products: Array,
    availableInvoices: Array,
    shippingProviders: Array,
});

const shippingProviderOptions = computed(() => {
    const opts = [{ label: '-- Tanpa / Internal Kurir --', value: '' }];
    (props.shippingProviders || []).forEach(p => {
        opts.push({
            label: p.provider_name,
            value: p.shipping_provider_id
        });
    });
    return opts;
});

const availableInvoiceOptions = computed(() => {
    return props.availableInvoices.map(i => ({
        label: `${i.invoice_number} (${i.client?.client_name || 'Klien ID: ' + i.client_id})`,
        value: i.invoice_id
    }));
});

const form = useForm({
    client_id: props.deliveryOrder.client_id,
    invoice_id: props.deliveryOrder.invoice_id || '',
    delivery_date: props.deliveryOrder.delivery_date,
    driver_name: props.deliveryOrder.driver_name || '',
    license_plate: props.deliveryOrder.license_plate || '',
    shipping_provider_id: props.deliveryOrder.shipping_provider_id || '',
    courier_code: props.deliveryOrder.courier_code || '',
    courier_service: props.deliveryOrder.courier_service || '',
    tracking_number: props.deliveryOrder.tracking_number || '',
    shipping_cost: props.deliveryOrder.shipping_cost || 0,
    notes: props.deliveryOrder.notes || '',
    cuts_stock: props.deliveryOrder.cuts_stock !== undefined ? props.deliveryOrder.cuts_stock : true,
    action: 'draft',
    items: props.deliveryOrder.items ? props.deliveryOrder.items.map(i => ({ 
        product_id: i.product_id, 
        quantity: i.quantity, 
        unit_name: i.unit_name,
        remarks: i.remarks || ''
    })) : [{ product_id: '', quantity: 1, unit_name: 'Pcs', remarks: '' }]
});

const addItem = () => form.items.push({ product_id: '', quantity: 1, unit_name: 'Pcs', remarks: '' });
const removeItem = (index) => {
    if (form.items.length > 1) {
        form.items.splice(index, 1);
    }
};

const onProductSelect = (index, productId) => {
    const selectedProd = props.products.find(p => p.product_id == productId);
    if (selectedProd && selectedProd.unit) {
        form.items[index].unit_name = selectedProd.unit.name;
    }
};

const fetchInvoiceData = (invoiceId) => {
    if (invoiceId) {
        router.visit(route('admin.delivery-orders.edit', { id: props.deliveryOrder.delivery_order_id, invoice_id: invoiceId }), { preserveState: false });
    } else {
        router.visit(route('admin.delivery-orders.edit', props.deliveryOrder.delivery_order_id), { preserveState: false });
    }
};

const submit = (actionType) => {
    form.action = actionType;
    form.put(route('admin.delivery-orders.update', props.deliveryOrder.delivery_order_id));
};
</script>

<template>
    <Head :title="`Edit Surat Jalan ${deliveryOrder.delivery_order_number}`" />
    <AuthenticatedLayout>
        <PageHeader :title="`Edit Surat Jalan: ${deliveryOrder.delivery_order_number}`" subtitle="Perbarui draft dokumen pengiriman.">
            <BackButton :href="route('admin.delivery-orders.show', deliveryOrder.delivery_order_id)" />
        </PageHeader>

        <form @submit.prevent="submit('draft')" class="w-full space-y-6 pb-24">
            <!-- CARD 1: Kredensial & Informasi Pengiriman (1 Card, 2 Wrapper Groups) -->
            <CardWrapper>
                <CardSection title="Informasi & Kredensial Pengiriman" :icon="FileText">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 items-start">
                        
                        <!-- Group 1: Kredensial Pengiriman -->
                        <div class="space-y-4 bg-slate-50/70 dark:bg-slate-800/40 p-4 rounded-xl border border-slate-200/80 dark:border-slate-700/60 shadow-xs">
                            <div class="flex items-center gap-2 pb-2.5 border-b border-slate-200 dark:border-slate-700">
                                <FileText :size="16" class="text-indigo-500 dark:text-indigo-400" />
                                <h5 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Kredensial Pengiriman</h5>
                            </div>
                            
                            <SelectInput 
                                v-model="form.invoice_id" 
                                label="Referensi Faktur Invoice (Opsional)" 
                                :options="availableInvoiceOptions" 
                                @change="fetchInvoiceData(form.invoice_id)"
                                :disabled="!!deliveryOrder.invoice"
                            />
                            
                            <SelectInput 
                                v-model="form.client_id" 
                                label="Klien Tujuan *" 
                                :options="clients.map(c => ({label: c.client_name, value: c.client_id}))" 
                                required 
                                :disabled="!!deliveryOrder.invoice" 
                            />
                            
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <DateInput 
                                    v-model="form.delivery_date" 
                                    label="Tanggal Pengiriman *" 
                                    required 
                                />
                                <div class="flex items-center pt-2 sm:pt-6">
                                    <CheckboxInput
                                        v-model="form.cuts_stock"
                                        label="Potong Stok Inventori"
                                        :disabled="!!form.invoice_id"
                                        class="mt-1"
                                    />
                                    <div class="text-[10px] text-slate-500 ml-2 mt-1">(Centang untuk mengurangi stok)</div>
                                </div>
                            </div>
                        </div>

                        <!-- Group 2: Informasi Armada & Logistik -->
                        <div class="space-y-4 bg-slate-50/70 dark:bg-slate-800/40 p-4 rounded-xl border border-slate-200/80 dark:border-slate-700/60 shadow-xs">
                            <div class="flex items-center gap-2 pb-2.5 border-b border-slate-200 dark:border-slate-700">
                                <Truck :size="16" class="text-blue-500 dark:text-blue-400" />
                                <h5 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Informasi Armada & Logistik</h5>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <TextInput 
                                    v-model="form.driver_name" 
                                    label="Nama Supir / Pengirim" 
                                    placeholder="Contoh: Pak Budi"
                                    :leftIcon="User"
                                />

                                <TextInput 
                                    v-model="form.license_plate" 
                                    label="Plat Nomor Kendaraan" 
                                    placeholder="Contoh: B 1234 XYZ"
                                    :leftIcon="FileSignature"
                                />
                            </div>

                            <SelectInput 
                                v-model="form.shipping_provider_id" 
                                label="Metode / Provider Pengiriman" 
                                :options="shippingProviderOptions" 
                            />

                            <div v-if="form.shipping_provider_id" class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 bg-slate-100/70 dark:bg-slate-800/80 rounded-lg border border-slate-200 dark:border-slate-700">
                                <TextInput 
                                    v-model="form.courier_code" 
                                    label="Kode Kurir" 
                                    placeholder="Contoh: jne, jnt, pos"
                                />
                                <TextInput 
                                    v-model="form.courier_service" 
                                    label="Layanan Kurir" 
                                    placeholder="Contoh: REG, OKE, YES"
                                />
                                <TextInput 
                                    v-model="form.tracking_number" 
                                    label="Nomor Resi / AWB" 
                                    placeholder="Nomor resi pengiriman"
                                />
                                <TextInput 
                                    v-model.number="form.shipping_cost" 
                                    type="number"
                                    label="Ongkos Kirim (Rp)" 
                                    placeholder="0"
                                    min="0"
                                />
                            </div>

                            <TextareaInput 
                                v-model="form.notes" 
                                label="Catatan & Instruksi Khusus" 
                                placeholder="Keterangan tambahan pengiriman..."
                                :rows="3"
                            />
                        </div>

                    </div>
                </CardSection>
            </CardWrapper>

            <!-- CARD 2: Daftar Barang Pengiriman (Full Width) -->
            <CardWrapper>
                <CardSection title="Daftar Barang Pengiriman" :icon="Package">
                    <div v-if="!!form.invoice_id" class="mb-4 p-3.5 rounded-xl bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 flex items-center gap-2.5 text-xs font-medium text-blue-700 dark:text-blue-300">
                        <Lock :size="16" class="shrink-0 text-blue-600 dark:text-blue-400" />
                        <span>Rincian item barang dikunci otomatis berdasarkan Faktur Invoice yang dipilih.</span>
                    </div>

                    <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-lg mb-4">
                        <table class="w-full text-left text-sm whitespace-nowrap">
                            <thead class="bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs uppercase font-bold">
                                <tr>
                                    <th class="p-3 w-10 text-center">#</th>
                                    <th class="p-3 min-w-[250px]">Produk *</th>
                                    <th class="p-3 w-32 text-center">Qty *</th>
                                    <th class="p-3 w-28 text-center">Unit</th>
                                    <th class="p-3 min-w-[200px]">Keterangan</th>
                                    <th v-if="!form.invoice_id" class="p-3 w-12 text-center"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                <tr v-for="(item, index) in form.items" :key="index" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30">
                                    <td class="p-3 text-center text-xs font-bold text-slate-400">{{ index + 1 }}</td>
                                    <td class="p-3">
                                        <SelectInput 
                                            v-model="item.product_id" 
                                            :options="products.map(p => ({label: `${p.product_code ? p.product_code + ' - ' : ''}${p.product_name}`, value: p.product_id}))" 
                                            required 
                                            :disabled="!!form.invoice_id"
                                            @change="onProductSelect(index, item.product_id)"
                                        />
                                    </td>
                                    <td class="p-3">
                                        <TextInput v-model="item.quantity" type="number" step="0.01" class="text-center font-bold" required :disabled="!!form.invoice_id" />
                                    </td>
                                    <td class="p-3">
                                        <TextInput v-model="item.unit_name" class="text-center" placeholder="Pcs" :disabled="!!form.invoice_id" />
                                    </td>
                                    <td class="p-3">
                                        <TextInput v-model="item.remarks" placeholder="Catatan per baris..." :disabled="!!form.invoice_id" />
                                    </td>
                                    <td v-if="!form.invoice_id" class="p-3 text-center">
                                        <TableActionButton
                                            :icon="Trash2"
                                            @click="removeItem(index)"
                                            title="Hapus Baris"
                                            severity="danger"
                                            :disabled="form.items.length <= 1"
                                            :class="{'opacity-30 cursor-not-allowed': form.items.length <= 1}"
                                        />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <SecondaryButton v-if="!form.invoice_id" type="button" @click="addItem" :icon="Plus" label="Tambah Baris Barang" />
                </CardSection>
            </CardWrapper>

            <!-- Floating Actions -->
            <FloatingFormActions 
                :cancelHref="route('admin.delivery-orders.show', deliveryOrder.delivery_order_id)"
                saveLabel="Simpan Perubahan"
                :isProcessing="form.processing"
                @cancel="router.get(route('admin.delivery-orders.show', deliveryOrder.delivery_order_id))"
            />
        </form>
    </AuthenticatedLayout>
</template>