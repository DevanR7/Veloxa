<script setup>
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    projects: Array,
    products: Array,
});

const form = useForm({
    project_id: '',
    usage_date: new Date().toISOString().split('T')[0],
    notes: '',
    items: [],
});

const selectedProduct = ref('');
const quantity = ref(1);

const addProduct = () => {
    if (!selectedProduct.value || quantity.value <= 0) return;
    
    const product = props.products.find(p => p.product_id === selectedProduct.value);
    if (!product) return;
    
    // Check if product already exists in items
    const existingIndex = form.items.findIndex(item => item.product_id === product.product_id);
    if (existingIndex !== -1) {
        form.items[existingIndex].quantity += Number(quantity.value);
    } else {
        form.items.push({
            product_id: product.product_id,
            product_name: product.product_name,
            quantity: Number(quantity.value),
            unit_cost: product.buy_price || 0,
        });
    }
    
    selectedProduct.value = '';
    quantity.value = 1;
};

const removeItem = (index) => {
    form.items.splice(index, 1);
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(value || 0);
};

const totalCost = computed(() => {
    return form.items.reduce((sum, item) => sum + (item.quantity * item.unit_cost), 0);
});

const submit = () => {
    if (form.items.length === 0) {
        alert('Tambahkan minimal 1 material/barang.');
        return;
    }
    form.post(route('admin.project-material-usages.store'));
};
</script>

<template>
    <Head title="Input Pemakaian Material Proyek" />
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Input Pemakaian Material Proyek</h2>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <form @submit.prevent="submit" class="space-y-6">
                    <div class="bg-white p-6 rounded-lg shadow-sm">
                        <h3 class="text-lg font-medium mb-4">Informasi Dokumen</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Proyek <span class="text-red-500">*</span></label>
                                <select v-model="form.project_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm" required>
                                    <option value="" disabled>Pilih Proyek...</option>
                                    <option v-for="p in projects" :key="p.project_id" :value="p.project_id">
                                        {{ p.project_number }} - {{ p.name }}
                                    </option>
                                </select>
                                <p v-if="form.errors.project_id" class="mt-1 text-sm text-red-600">{{ form.errors.project_id }}</p>
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-gray-700">Tanggal Pemakaian <span class="text-red-500">*</span></label>
                                <input type="date" v-model="form.usage_date" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm" required>
                                <p v-if="form.errors.usage_date" class="mt-1 text-sm text-red-600">{{ form.errors.usage_date }}</p>
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-sm font-medium text-gray-700">Catatan Tambahan</label>
                                <textarea v-model="form.notes" rows="2" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm" placeholder="Opsional..."></textarea>
                                <p v-if="form.errors.notes" class="mt-1 text-sm text-red-600">{{ form.errors.notes }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white p-6 rounded-lg shadow-sm">
                        <h3 class="text-lg font-medium mb-4">Material / Barang yang Digunakan</h3>
                        
                        <div class="flex items-end gap-4 mb-6 bg-gray-50 p-4 rounded-md border border-gray-200">
                            <div class="flex-1">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Pilih Material/Barang</label>
                                <select v-model="selectedProduct" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                                    <option value="" disabled>Pilih Barang (Hanya Barang Dagangan/Material)...</option>
                                    <option v-for="p in products" :key="p.product_id" :value="p.product_id">
                                        {{ p.product_code }} - {{ p.product_name }} (HPP: {{ formatCurrency(p.buy_price) }})
                                    </option>
                                </select>
                            </div>
                            <div class="w-32">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Kuantitas</label>
                                <input type="number" v-model="quantity" step="0.01" min="0.01" class="block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm">
                            </div>
                            <button type="button" @click="addProduct" class="px-4 py-2 bg-gray-800 text-white text-sm font-medium rounded-md hover:bg-gray-700 h-[38px]">
                                Tambah
                            </button>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left">
                                <thead class="text-xs text-gray-700 uppercase bg-gray-100 border-b">
                                    <tr>
                                        <th class="px-4 py-3 w-1/2">Material/Barang</th>
                                        <th class="px-4 py-3 text-right">Kuantitas</th>
                                        <th class="px-4 py-3 text-right">HPP Satuan</th>
                                        <th class="px-4 py-3 text-right">Subtotal HPP</th>
                                        <th class="px-4 py-3 w-16"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(item, index) in form.items" :key="index" class="border-b">
                                        <td class="px-4 py-3 font-medium">{{ item.product_name }}</td>
                                        <td class="px-4 py-3 text-right">
                                            <input type="number" v-model="item.quantity" step="0.01" min="0.01" class="w-24 text-right rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 sm:text-sm inline-block">
                                        </td>
                                        <td class="px-4 py-3 text-right text-gray-500">{{ formatCurrency(item.unit_cost) }}</td>
                                        <td class="px-4 py-3 text-right font-medium">{{ formatCurrency(item.quantity * item.unit_cost) }}</td>
                                        <td class="px-4 py-3 text-center">
                                            <button type="button" @click="removeItem(index)" class="text-red-500 hover:text-red-700 p-1">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr v-if="form.items.length === 0">
                                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">Belum ada barang yang ditambahkan.</td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr class="bg-gray-50 font-bold">
                                        <td colspan="3" class="px-4 py-3 text-right">Total Estimasi Pemakaian (HPP):</td>
                                        <td class="px-4 py-3 text-right text-lg text-blue-700">{{ formatCurrency(totalCost) }}</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                    
                    <div class="flex justify-end gap-3 mt-6">
                        <Link :href="route('admin.project-material-usages.index')" class="px-4 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50">
                            Batal
                        </Link>
                        <button type="submit" class="px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700" :disabled="form.processing">
                            {{ form.processing ? 'Menyimpan...' : 'Simpan & Posting' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
