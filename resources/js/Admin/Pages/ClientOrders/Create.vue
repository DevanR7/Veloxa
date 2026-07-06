<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useDraft } from '@/Composables/useDraft';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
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

import InputNumber from 'primevue/inputnumber';
import { FileText, ShoppingBag, Plus, Trash2, Save, Calculator, Contact, User, MapPin, CreditCard } from 'lucide-vue-next';

const props = defineProps({
    clients: Array,
    products: Array,
    salesUsers: Array
});

const { hasRole } = usePermissions();
const page = usePage();
const isSales = hasRole('sales');

const form = useForm({
    client_id: null,
    order_date: new Date(),
    sales_id: isSales ? page.props.auth.user.employee_id : null,
    notes: '',
    products: [{ product_id: null, quantity: 1, selling_price: 0, unit_name: 'Pcs' }]
});

// Composable Draft Global untuk travelling sales agar data tidak hilang di jalan
const { lastSaved, hasDraftLoaded, clearDraftAndReload, clearDraft } = useDraft('so_create_draft_v1', form);

// Double check if draft loaded but we need to enforce the sales_id for sales role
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
        products: data.products.map(p => ({ product_id: p.product_id, quantity: p.quantity }))
    })).post(route('admin.client-orders.store'), {
        onSuccess: () => {
            clearDraft();
            form.reset();
        }
    });
};
</script>

<template>
    <Head title="Buat Client Order" />

    <AuthenticatedLayout>
        <PageHeader title="Penerbitan Client Order" subtitle="Catat janji pemesanan barang dari klien resmi perusahaan.">
            <BackButton :href="route('admin.client-orders.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="space-y-6">
            <!-- FULL WIDTH: Section Informasi Pemesan & Waktu -->
            <CardWrapper>
                <CardSection title="Informasi Pemesan & Waktu" :icon="FileText">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        <SelectInput v-model="form.client_id" :options="clientOptions" label="Nama Pelanggan / Klien *" required placeholder="Pilih Pelanggan..." :errorMessage="form.errors.client_id" />
                        <DateInput v-model="form.order_date" label="Tanggal Transaksi *" required :errorMessage="form.errors.order_date" />
                        <SelectInput v-model="form.sales_id" :options="salesOptions" label="Petugas Sales Lapangan" placeholder="Isi jika lewat tim sales..." :errorMessage="form.errors.sales_id" :disabled="isSales" />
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

            <!-- FULL WIDTH: Section Rincian Item Barang (Memberi ruang yang lebar untuk dropdown & subtotal tanpa berdesakan) -->
            <CardWrapper>
                <CardSection title="Daftar Pembelian Item" :icon="ShoppingBag">
                    
                    <!-- DESKTOP VIEW: Tampilan Tabel Standar (Lebar & Luas) -->
                    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg hidden md:block">
                        <table class="w-full text-left text-sm text-gray-600">
                            <thead class="bg-gray-50 dark:bg-gray-800 text-[11px] uppercase tracking-wider text-gray-500">
                                <tr>
                                    <th class="p-3">Nama Item Produk</th>
                                    <th class="p-3 text-center w-36">Kuantitas</th>
                                    <th class="p-3 text-right w-44">Harga Katalog</th>
                                    <th class="p-3 text-right w-44">Subtotal</th>
                                    <th class="p-3 w-16"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, idx) in form.products" :key="idx" class="align-middle">
                                    <td class="p-3">
                                        <SelectInput v-model="item.product_id" :options="productOptions" placeholder="Cari item di gudang..." @update:modelValue="onProductSelect(idx)" :errorMessage="form.errors[`products.${idx}.product_id`]" />
                                    </td>
                                    <td class="p-3 bg-gray-50/50 dark:bg-gray-800/10 w-36">
                                        <InputNumber v-model="item.quantity" :min="0.01" fluid class="h-10" :maxFractionDigits="2" :suffix="item.unit_name ? ` ${item.unit_name}` : ''" :invalid="!!form.errors[`products.${idx}.quantity`]" />
                                    </td>
                                    <td class="p-3 text-right font-medium font-mono">
                                        {{ formatCurrency(item.selling_price) }}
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
                                <div class="grid grid-cols-2 gap-3 items-center">
                                    <div>
                                        <label class="text-[10px] font-bold text-gray-400 uppercase mb-1 block">Kuantitas</label>
                                        <InputNumber v-model="item.quantity" :min="0.01" :maxFractionDigits="2" fluid class="h-10" :suffix="item.unit_name ? ` ${item.unit_name}` : ''" :invalid="!!form.errors[`products.${idx}.quantity`]" />
                                    </div>
                                    <div class="text-right">
                                        <label class="text-[10px] font-bold text-gray-400 uppercase mb-1 block">Harga Katalog</label>
                                        <div class="font-mono text-sm font-semibold text-gray-700 dark:text-gray-300 mt-2">
                                            {{ formatCurrency(item.selling_price) }}
                                        </div>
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

            <!-- Footer Bar Aksi yang Mengapung (Sangat Premium & Mudah Diakses di Layar Mobile) -->
            <!-- Spacer to prevent content from being hidden behind sticky footer -->
            <div class="h-10"></div>

            <!-- Footer Bar Aksi yang Mengapung (Sangat Premium & Mudah Diakses di Layar Mobile) -->
            <div class="sticky bottom-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border border-gray-200 dark:border-gray-700 rounded-lg shadow-[0_-8px_30px_rgba(0,0,0,0.12)] dark:shadow-[0_-8px_30px_rgba(0,0,0,0.4)] flex flex-col md:flex-row justify-between items-center gap-4 transition-all">
                <div class="flex items-center gap-3 w-full md:w-auto justify-center md:justify-start">
                    <span v-if="lastSaved" class="text-[10px] text-gray-400 italic">Autosave: {{ lastSaved }}</span>
                    <button v-if="hasDraftLoaded" type="button" @click="clearDraftAndReload" class="text-[10px] text-red-500 font-bold underline hover:text-red-700">
                        Reset Form
                    </button>
                </div>
                <div class="flex items-center gap-3 w-full md:w-auto">
                    <BackButton :href="route('admin.client-orders.index')" label="Batal" class="flex-1 md:flex-none justify-center" />
                    <PrimaryButton type="submit" :icon="Save" label="Simpan Berkas SO" :isLoading="form.processing" class="flex-1 md:flex-none justify-center" />
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>

