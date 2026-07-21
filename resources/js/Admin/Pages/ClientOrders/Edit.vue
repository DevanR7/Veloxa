<script setup>
import { computed, ref, watch } from 'vue';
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
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

import InputNumber from 'primevue/inputnumber';
import { FileText, ShoppingBag, Plus, Trash2, Save, Calculator, Contact, User, MapPin, CreditCard } from 'lucide-vue-next';

const props = defineProps({
    order: Object,
    clients: Array,
    products: Array,
    salesUsers: Array
});

const { hasRole } = usePermissions();
const page = usePage();
const isSales = hasRole('sales');

const form = useForm({
    client_id: props.order.client_id,
    order_date: new Date(props.order.order_date),
    sales_id: isSales ? page.props.auth.user.employee_id : props.order.employee_id_sales,
    notes: props.order.notes || '',
    products: props.order.items.map(item => ({
        product_id: item.product_id,
        quantity: parseFloat(item.quantity),
        selling_price: parseFloat(item.price_per_unit) || 0,
        unit_name: item.product?.unit?.name || 'Pcs'
    }))
});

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
const productOptions = computed(() => props.products.map(p => ({ label: `[${p.product_code || '-'}] ${p.product_name}`, value: p.product_id })));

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
        
        const res = await axios.get(route('admin.client-orders.predict-number', {
            order_date: dateStr,
            sales_id: form.sales_id || ''
        }));
        predictedOrderNumber.value = res.data.predicted_number;
    } catch (e) {
        predictedOrderNumber.value = 'Gagal memprediksi nomor';
    }
};

watch(() => [form.order_date, form.sales_id], () => {
    predictNumber();
}, { immediate: true });

const addRow = () => form.products.push({ product_id: null, quantity: 1, selling_price: 0, unit_name: 'Pcs' });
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
    }
};

const getRowSubtotal = (item) => {
    return (item.quantity || 0) * (item.selling_price || 0);
};

const totalAmount = computed(() => {
    return form.products.reduce((sum, item) => sum + getRowSubtotal(item), 0);
});

const selectedClient = computed(() => {
    if (!form.client_id) return null;
    return props.clients.find(c => c.client_id === form.client_id);
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const submit = () => {
    if (form.products.some(p => !p.product_id)) return alert("Mohon pilih katalog item produk dengan lengkap.");
    
    const parseDate = (dObj) => {
        if (!dObj) return null;
        const d = new Date(dObj);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    form.transform(data => ({
        ...data,
        order_date: parseDate(data.order_date),
        products: data.products.map(p => ({ product_id: p.product_id, quantity: p.quantity, selling_price: p.selling_price }))
    })).put(route('admin.client-orders.update', props.order.order_id));
};
</script>

<template>
    <Head :title="`Ubah SO: ${order.order_number}`" />

    <AuthenticatedLayout>
        <PageHeader title="Perubahan Berkas Client Order" :subtitle="`Perbarui draf detail transaksi untuk berkas ${order.order_number}`">
            <BackButton :href="route('admin.client-orders.show', order.order_id)" />
        </PageHeader>

        <form @submit.prevent="submit" class="space-y-6 pb-28">
            <!-- FULL WIDTH: Section Informasi Pemesan & Waktu -->
            <CardWrapper>
                <CardSection title="Informasi Pemesan & Waktu" :icon="FileText">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
                        <SelectInput v-model="form.client_id" :options="clientOptions" label="Nama Pelanggan / Klien *" required placeholder="Pilih Pelanggan..." :errorMessage="form.errors.client_id" />
                        <DateInput v-model="form.order_date" label="Tanggal Transaksi *" required :errorMessage="form.errors.order_date" />
                        <SelectInput v-model="form.sales_id" :options="salesOptions" label="Petugas Sales Lapangan" placeholder="Isi jika lewat tim sales..." :errorMessage="form.errors.sales_id" :disabled="isSales" />
                        <div>
                            <label class="block text-sm font-semibold text-gray-700 dark:text-gray-300 mb-1.5">No. Dokumen (Prediksi)</label>
                            <div class="w-full h-10 px-3 py-2 border rounded-lg bg-gray-100 dark:bg-gray-800 border-gray-200 dark:border-gray-700 text-gray-500 font-mono text-sm flex items-center" :class="{ 'text-blue-600 dark:text-blue-400 font-bold': predictedOrderNumber !== order.order_number }">
                                {{ predictedOrderNumber }}
                            </div>
                        </div>
                    </div>
                </CardSection>

                <!-- Panel Info Detail Pelanggan yang terpilih (Sangat membantu untuk sales keliling mengonfirmasi PIC & Alamat) -->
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

            <!-- FULL WIDTH: Section Rincian Item Barang -->
            <CardWrapper>
                <CardSection title="Daftar Pembelian Item" :icon="ShoppingBag">
                    
                    <!-- DESKTOP VIEW: Tampilan Tabel Standar (Lebar & Luas) -->
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg hidden md:block">
                        <table class="w-full text-left text-sm text-gray-600">
                            <thead class="bg-gray-50 dark:bg-gray-800 text-[11px] uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="p-3 w-12 text-center">#</th>
                                    <th class="p-3">Nama Item Produk</th>
                                    <th class="p-3 text-center w-48">Kuantitas</th>
                                    <th class="p-3 text-right w-48">Harga Jual (Rp)</th>
                                    <th class="p-3 text-right w-44 font-bold text-gray-900 dark:text-white">Subtotal</th>
                                    <th class="p-3 w-16"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, idx) in form.products" :key="idx" class="align-middle">
                                    <td class="p-3 text-center text-sm font-bold text-gray-400">
                                        {{ idx + 1 }}
                                    </td>
                                    <td class="p-3">
                                        <SelectInput v-model="item.product_id" :options="productOptions" placeholder="Cari item di gudang..." @update:modelValue="onProductSelect(idx)" :errorMessage="form.errors[`products.${idx}.product_id`]" />
                                    </td>
                                    <td class="p-3 bg-gray-50/50 dark:bg-gray-800/10 w-48">
                                        <div class="flex items-center gap-2">
                                            <InputNumber v-model="item.quantity" :min="0.01" fluid class="h-10 flex-1" :maxFractionDigits="2" :invalid="!!form.errors[`products.${idx}.quantity`]" />
                                            <span class="text-sm font-bold text-gray-500 w-10 shrink-0">{{ item.unit_name || '-' }}</span>
                                        </div>
                                    </td>
                                    <td class="p-3 text-right w-48">
                                        <InputNumber v-model="item.selling_price" :min="0" fluid class="h-10 text-right font-mono" :invalid="!!form.errors[`products.${idx}.selling_price`]" />
                                    </td>
                                    <td class="p-3 text-right font-black font-mono text-gray-900 dark:text-white">
                                        {{ formatCurrency(getRowSubtotal(item)) }}
                                    </td>
                                    <td class="p-3 text-center">
                                        <TableActionButton :icon="Trash2" severity="danger" @click="removeRow(idx)" :disabled="form.products.length === 1" />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- MOBILE VIEW: Tampilan Card Bertumpuk (Sangat Ergonomis untuk HP / Tablet Sales Keliling) -->
                    <div class="space-y-4 md:hidden">
                        <div v-for="(item, idx) in form.products" :key="idx" class="p-4 border border-gray-200 dark:border-gray-700 rounded-lg bg-gray-50 dark:bg-gray-800/30 overflow-hidden w-full relative">
                            <div class="flex justify-between items-center mb-3">
                                <span class="text-xs font-bold text-gray-400 uppercase tracking-widest">Item #{{ idx + 1 }}</span>
                                <button type="button" @click="removeRow(idx)" :disabled="form.products.length === 1" class="text-red-500 p-1.5 bg-red-50 dark:bg-red-900/30 rounded-lg hover:bg-red-100 disabled:opacity-30">
                                    <Trash2 :size="16" />
                                </button>
                            </div>
                            <div class="space-y-4">
                                <div>
                                    <label class="text-[10px] font-bold text-gray-400 uppercase mb-1 block">Pilih Item Katalog</label>
                                    <SelectInput v-model="item.product_id" :options="productOptions" placeholder="Pilih katalog item..." @update:modelValue="onProductSelect(idx)" :errorMessage="form.errors[`products.${idx}.product_id`]" />
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 items-start">
                                    <div>
                                        <label class="text-[10px] font-bold text-gray-400 uppercase mb-1 block">Kuantitas</label>
                                        <div class="flex items-center gap-2">
                                            <InputNumber v-model="item.quantity" :min="0.01" :maxFractionDigits="2" fluid class="h-10 flex-1" :invalid="!!form.errors[`products.${idx}.quantity`]" />
                                            <span class="text-sm font-bold text-gray-500 w-10 shrink-0">{{ item.unit_name || '-' }}</span>
                                        </div>
                                    </div>
                                    <div>
                                        <label class="text-[10px] font-bold text-gray-400 uppercase mb-1 block">Harga Jual (Rp)</label>
                                        <InputNumber v-model="item.selling_price" :min="0" fluid class="h-10 font-mono" :invalid="!!form.errors[`products.${idx}.selling_price`]" />
                                    </div>
                                </div>
                                <div class="pt-3 border-t border-gray-200 dark:border-gray-700 flex justify-between items-center">
                                    <span class="text-xs font-bold text-gray-500 uppercase">Subtotal</span>
                                    <span class="text-base font-black text-gray-900 dark:text-white font-mono">{{ formatCurrency(getRowSubtotal(item)) }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <SecondaryButton :icon="Plus" label="Tambah Baris Item" @click="addRow" type="button" class="!border-dashed w-full md:w-auto justify-center" />
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- BOTTOM GRID: 2 Kolom untuk Catatan Tambahan (Kiri) dan Kalkulasi Pembayaran (Kanan) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Catatan Tambahan -->
                <CardWrapper class="h-full flex flex-col">
                    <CardSection title="Memo & Petunjuk Khusus" :icon="FileText" class="flex-1 flex flex-col">
                        <TextareaInput v-model="form.notes" placeholder="Tulis instruksi pengiriman / memo di sini..." :rows="6" :errorMessage="form.errors.notes" class="flex-1" />
                    </CardSection>
                </CardWrapper>

                <!-- Kalkulasi / Ringkasan Harga -->
                <CardWrapper class="h-full">
                    <CardSection title="Kalkulasi Akhir Pesanan" :icon="Calculator" class="bg-gray-50/50 dark:bg-gray-800/30">
                        <div class="space-y-4">
                            <div class="flex justify-between items-center text-sm text-gray-600 dark:text-gray-400">
                                <span>Total Item Diinput</span>
                                <span class="font-bold text-gray-800 dark:text-gray-200">{{ form.products.length }} baris</span>
                            </div>
                            
                            <div class="border-t border-gray-200 dark:border-gray-700 pt-4 flex justify-between items-center">
                                <span class="text-base font-black text-gray-900 dark:text-white uppercase tracking-widest">Grand Total</span>
                                <span class="text-3xl font-black text-blue-600 dark:text-blue-500 font-mono">{{ formatCurrency(totalAmount) }}</span>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan"
                :cancelHref="route('admin.client-orders.show', order.order_id)"
            />
        </form>
    </AuthenticatedLayout>
</template>

