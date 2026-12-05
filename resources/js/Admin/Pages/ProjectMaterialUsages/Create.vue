<script setup>
import { ref, computed } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import Badge from '@/Components/Badge.vue';

import { 
    Boxes, 
    ArrowLeft, 
    Save, 
    Plus, 
    Trash2, 
    Briefcase, 
    FileText,
    Calendar,
    AlertCircle,
    Info
} from 'lucide-vue-next';

const props = defineProps({
    projects: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
});

const projectOptions = computed(() => [
    { label: '-- Pilih Proyek Kerja --', value: '' },
    ...props.projects.map(p => ({
        label: `${p.project_number} - ${p.name}`,
        value: p.project_id
    }))
]);

const productOptions = computed(() => [
    { label: '-- Pilih Material / Barang Gudang --', value: '' },
    ...props.products.map(p => ({
        label: `${p.product_code} - ${p.product_name} (Stok: ${p.available_stock} ${p.unit_name} | HPP: Rp ${Number(p.buy_price).toLocaleString('id-ID')})`,
        value: p.product_id
    }))
]);

const statusOptions = [
    { label: 'Terposting Langsung (Potong Stok Sekarang)', value: 'posted' },
    { label: 'Draf (SOP Draft Numbering - Belum Potong Stok)', value: 'draft' },
];

const form = useForm({
    project_id: '',
    usage_date: new Date().toISOString().split('T')[0],
    status: 'posted',
    notes: '',
    items: [],
});

const selectedProduct = ref('');
const quantity = ref(1);

const selectedProductDetail = computed(() => {
    return props.products.find(p => p.product_id === Number(selectedProduct.value) || p.product_id === selectedProduct.value) || null;
});

const addProduct = () => {
    if (!selectedProduct.value || quantity.value <= 0) return;
    
    const product = selectedProductDetail.value;
    if (!product) return;

    // Check if quantity exceeds available stock when posting directly
    if (form.status === 'posted' && quantity.value > product.available_stock) {
        alert(`Kuantitas melebihi stok yang tersedia (${product.available_stock} ${product.unit_name}).`);
        return;
    }
    
    // Check if product already exists in items
    const existingIndex = form.items.findIndex(item => item.product_id === product.product_id);
    if (existingIndex !== -1) {
        const newQty = form.items[existingIndex].quantity + Number(quantity.value);
        if (form.status === 'posted' && newQty > product.available_stock) {
            alert(`Total kuantitas (${newQty}) melebihi stok yang tersedia (${product.available_stock} ${product.unit_name}).`);
            return;
        }
        form.items[existingIndex].quantity = newQty;
        form.items[existingIndex].subtotal = Math.round((newQty * form.items[existingIndex].unit_cost) * 100) / 100;
    } else {
        form.items.push({
            product_id: product.product_id,
            product_code: product.product_code,
            product_name: product.product_name,
            available_stock: product.available_stock,
            unit_name: product.unit_name,
            quantity: Number(quantity.value),
            unit_cost: Number(product.buy_price) || 0,
            subtotal: Number(quantity.value) * (Number(product.buy_price) || 0),
        });
    }
    
    selectedProduct.value = '';
    quantity.value = 1;
};

const updateItemQuantity = (item, newQty) => {
    item.quantity = Number(newQty) || 0;
    item.subtotal = item.quantity * item.unit_cost;
};

const removeItem = (index) => {
    form.items.splice(index, 1);
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const totalCost = computed(() => {
    return form.items.reduce((sum, item) => sum + (item.quantity * item.unit_cost), 0);
});

const submit = () => {
    if (form.processing) return;
    if (form.items.length === 0) {
        alert('Tambahkan minimal 1 material/barang.');
        return;
    }
    form.post(route('admin.project-material-usages.store'));
};
</script>

<template>
    <Head title="Catat Pemakaian Material Proyek" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Catat Pemakaian Material Proyek" 
            subtitle="Alokasikan pengeluaran material dari persediaan gudang langsung ke proyek kerja yang sedang berjalan."
        >
            <Link :href="route('admin.project-material-usages.index')">
                <SecondaryButton :icon="ArrowLeft" label="Kembali ke Daftar" />
            </Link>
        </PageHeader>

        <form @submit.prevent="submit" class="max-w-5xl mx-auto space-y-6">
            <!-- NOTIFIKASI ERROR JIKA ADA -->
            <div v-if="form.errors.error" class="p-4 bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 rounded-lg flex items-center gap-3 text-rose-700 dark:text-rose-300 text-xs">
                <AlertCircle :size="18" class="shrink-0" />
                <span>{{ form.errors.error }}</span>
            </div>

            <!-- KARTU 1: INFORMASI DOKUMEN PMU -->
            <CardWrapper>
                <CardHeader 
                    title="Informasi Dokumen Pemakaian (PMU)" 
                    description="Identitas proyek tujuan, tanggal transaksi, dan status pemrosesan dokumen."
                    :icon="FileText"
                />

                <div class="p-6 space-y-4">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Proyek Kerja -->
                        <SelectInput 
                            v-model="form.project_id" 
                            label="Proyek Tujuan" 
                            :options="projectOptions" 
                            :errorMessage="form.errors.project_id" 
                            required 
                        />

                        <!-- Tanggal Pemakaian -->
                        <DateInput 
                            v-model="form.usage_date" 
                            label="Tanggal Pemakaian Material" 
                            :errorMessage="form.errors.usage_date" 
                            required 
                        />
                    </div>

                    <!-- Status Pemrosesan -->
                    <div>
                        <SelectInput 
                            v-model="form.status" 
                            label="Status Dokumen" 
                            :options="statusOptions" 
                            :errorMessage="form.errors.status" 
                            required 
                        />
                        <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-1">
                            *Jika memilih 'Draf', dokumen disimpan dengan nomor sementara draf dan stok belum terpotong sampai dokumen diposting.
                        </p>
                    </div>

                    <!-- Catatan -->
                    <TextareaInput 
                        v-model="form.notes" 
                        label="Catatan Tambahan" 
                        placeholder="Contoh: Pemakaian pipa dan kabel untuk instalasi lantai 2..." 
                        :rows="2" 
                        :errorMessage="form.errors.notes" 
                    />
                </div>
            </CardWrapper>

            <!-- KARTU 2: RINCIAN MATERIAL & STOK GUDANG -->
            <CardWrapper>
                <CardHeader 
                    title="Material & Komponen yang Digunakan" 
                    description="Pilih material persediaan gudang yang diambil dan tentukan kuantitas yang dibutuhkan."
                    :icon="Boxes"
                />

                <div class="p-6 space-y-6">
                    <!-- INPUT SELECTOR ROW -->
                    <div class="p-4 bg-gray-50/80 dark:bg-gray-800/40 rounded-lg border border-gray-200 dark:border-gray-700 flex flex-col md:flex-row gap-3 items-end">
                        <div class="flex-1 w-full">
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                Pilih Material / Barang Gudang
                            </label>
                            <SelectInput 
                                v-model="selectedProduct" 
                                :options="productOptions" 
                                class="w-full" 
                            />
                        </div>

                        <div class="w-full md:w-36">
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                Kuantitas
                            </label>
                            <TextInput 
                                v-model="quantity" 
                                type="number" 
                                step="0.01" 
                                min="0.01" 
                                placeholder="1" 
                                class="w-full" 
                            />
                        </div>

                        <button 
                            type="button" 
                            @click="addProduct" 
                            :disabled="!selectedProduct || quantity <= 0"
                            class="px-4 py-2.5 bg-sky-600 hover:bg-sky-700 text-white text-xs font-semibold rounded-md shadow-xs transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-1.5 shrink-0 w-full md:w-auto h-[38px]"
                        >
                            <Plus :size="16" />
                            <span>Tambah Item</span>
                        </button>
                    </div>

                    <!-- TABEL ITEMS PMU -->
                    <div class="overflow-x-auto rounded-md border border-gray-200 dark:border-gray-800">
                        <table class="w-full text-xs text-left">
                            <thead class="text-[11px] text-gray-700 dark:text-gray-300 uppercase bg-gray-50 dark:bg-gray-800/60 border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="px-4 py-3">Material / Komponen</th>
                                    <th class="px-4 py-3 text-center">Stok Tersedia</th>
                                    <th class="px-4 py-3 text-right">Kuantitas</th>
                                    <th class="px-4 py-3 text-right">HPP Satuan</th>
                                    <th class="px-4 py-3 text-right">Subtotal HPP</th>
                                    <th class="px-4 py-3 text-center w-14">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                <tr v-for="(item, index) in form.items" :key="index" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                    <td class="px-4 py-2.5">
                                        <span class="font-mono font-bold text-sky-600 dark:text-sky-400 block">{{ item.product_code }}</span>
                                        <span class="text-gray-900 dark:text-white font-medium">{{ item.product_name }}</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-center font-mono">
                                        <span :class="item.quantity > item.available_stock ? 'text-rose-600 font-bold' : 'text-gray-600 dark:text-gray-400'">
                                            {{ item.available_stock }} {{ item.unit_name }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right">
                                        <div class="inline-flex items-center gap-1 justify-end">
                                            <input 
                                                type="number" 
                                                :value="item.quantity" 
                                                @input="updateItemQuantity(item, $event.target.value)"
                                                step="0.01" 
                                                min="0.01" 
                                                class="w-20 text-right text-xs rounded-md border border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-white p-1 focus:ring-1 focus:ring-sky-500 focus:outline-none font-mono"
                                            />
                                            <span class="text-[11px] text-gray-500">{{ item.unit_name }}</span>
                                        </div>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono text-gray-600 dark:text-gray-400">
                                        {{ formatCurrency(item.unit_cost) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-mono font-bold text-gray-900 dark:text-white">
                                        {{ formatCurrency(item.subtotal) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-center">
                                        <button 
                                            type="button" 
                                            @click="removeItem(index)" 
                                            class="text-rose-500 hover:text-rose-700 p-1 rounded transition-colors"
                                            title="Hapus Material"
                                        >
                                            <Trash2 :size="15" />
                                        </button>
                                    </td>
                                </tr>
                                <tr v-if="form.items.length === 0">
                                    <td colspan="6" class="px-4 py-8 text-center text-gray-400">
                                        Belum ada material yang ditambahkan ke daftar pemakaian ini.
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot v-if="form.items.length > 0">
                                <tr class="bg-gray-50 dark:bg-gray-800/80 font-bold border-t border-gray-200 dark:border-gray-700">
                                    <td colspan="4" class="px-4 py-3 text-right text-gray-700 dark:text-gray-300">
                                        Total Estimasi Pemakaian (HPP):
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono text-base text-sky-600 dark:text-sky-400">
                                        {{ formatCurrency(totalCost) }}
                                    </td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </CardWrapper>

            <!-- ACTION BUTTONS -->
            <div class="flex items-center justify-end gap-3 pt-2">
                <Link :href="route('admin.project-material-usages.index')">
                    <SecondaryButton label="Batal" :disabled="form.processing" />
                </Link>
                <PrimaryButton 
                    type="submit" 
                    :icon="Save" 
                    :label="form.processing ? 'Menyimpan...' : 'Simpan Pemakaian Material'" 
                    :disabled="form.processing || form.items.length === 0" 
                />
            </div>
        </form>
    </AuthenticatedLayout>
</template>
