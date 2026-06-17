<script setup>
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';

import { Save, ClipboardCheck, Search, Package, AlertCircle } from 'lucide-vue-next';

const props = defineProps({
    products: Array
});

const form = useForm({
    opname_date: new Date(),
    notes: '',
    products: props.products.map(p => ({
        product_id: p.id,
        name: p.name,
        code: p.code,
        unit: p.unit,
        system_qty: p.stock,
        physical_qty: p.stock 
    }))
});

const searchQuery = ref('');

const filteredProducts = computed(() => {
    if (!searchQuery.value) return form.products;
    const q = searchQuery.value.toLowerCase();
    return form.products.filter(p => p.name.toLowerCase().includes(q) || p.code.toLowerCase().includes(q));
});

const submit = () => {
    // Cegat dan ubah objek Date JavaScript menjadi string YYYY-MM-DD murni sesuai waktu lokal
    // untuk menghindari zona waktu (UTC) bergeser mundur/maju saat dikirim ke Laravel.
    const d = new Date(form.opname_date);
    const yyyy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    const localDateStr = `${yyyy}-${mm}-${dd}`;

    // Gunakan fungsi transform() bawaan Inertia untuk menimpa data tepat sebelum dikirim
    form.transform((data) => ({
        ...data,
        opname_date: localDateStr
    })).post(route('admin.stock-opnames.store'));
};
</script>

<template>
    <Head title="Buat Stock Opname" />

    <AuthenticatedLayout>
        <PageHeader title="Input Stock Opname" subtitle="Cocokkan jumlah fisik barang di gudang dengan catatan sistem.">
            <BackButton :href="route('admin.stock-opnames.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-20">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                
                <div class="lg:col-span-1 space-y-6">
                    <CardWrapper>
                        <CardSection title="Detail Dokumen" :icon="ClipboardCheck">
                            <div class="space-y-4">
                                <DateInput label="Tanggal Opname" v-model="form.opname_date" required :errorMessage="form.errors.opname_date" />
                                <TextareaInput label="Catatan / Keterangan" v-model="form.notes" :rows="4" placeholder="Misal: Pengecekan rutin akhir bulan..." :errorMessage="form.errors.notes" />
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-2xl border border-blue-100 dark:border-blue-800 text-blue-800 dark:text-blue-300 text-xs leading-relaxed flex items-start gap-3">
                        <AlertCircle :size="18" class="shrink-0 mt-0.5" />
                        <div>
                            <strong>Panduan:</strong>
                            <p class="mt-1">Kolom "Fisik" sudah terisi nilai sistem secara otomatis. Anda hanya perlu mengubah angka pada barang yang memiliki selisih.</p>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <CardWrapper>
                        
                        <CardSection title="Daftar Persediaan Fisik" :icon="Package">
                            
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4 mt-2">
                                <p class="text-xs text-gray-500 hidden sm:block">Filter barang di tabel untuk mempercepat input.</p>
                                <div class="w-full sm:w-64">
                                    <TextInput v-model="searchQuery" :leftIcon="Search" placeholder="Cari nama barang/SKU..." class="!text-xs" />
                                </div>
                            </div>

                            <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-xl custom-scrollbar">
                                <table class="w-full text-left text-sm text-gray-600 dark:text-gray-400">
                                    <thead class="text-xs text-gray-700 uppercase bg-gray-100 dark:bg-gray-800 dark:text-gray-300 whitespace-nowrap">
                                        <tr>
                                            <th class="px-4 py-3 border-b dark:border-gray-700">Kode SKU</th>
                                            <th class="px-4 py-3 border-b dark:border-gray-700">Nama Produk</th>
                                            <th class="px-4 py-3 border-b dark:border-gray-700 text-center w-32">Stok Sistem</th>
                                            <th class="px-4 py-3 border-b dark:border-gray-700 text-center w-40">Stok Fisik <span class="text-red-500">*</span></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                        <tr v-for="(item, index) in filteredProducts" :key="item.product_id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                            <td class="px-4 py-3 font-mono text-xs font-bold whitespace-nowrap">{{ item.code }}</td>
                                            <td class="px-4 py-3 font-semibold text-gray-900 dark:text-gray-200">{{ item.name }}</td>
                                            <td class="px-4 py-3 text-center bg-gray-50/50 dark:bg-gray-800/30 font-medium">
                                                {{ item.system_qty }} <span class="text-[10px] text-gray-400">{{ item.unit }}</span>
                                            </td>
                                            <td class="px-4 py-3 text-center">
                                                <input 
                                                    type="number" 
                                                    step="0.01" 
                                                    min="0"
                                                    v-model="item.physical_qty" 
                                                    class="w-full text-center px-2 py-1.5 text-sm font-bold border rounded-lg focus:ring-2 focus:ring-blue-500 outline-none transition-colors"
                                                    :class="item.physical_qty != item.system_qty ? 'border-orange-400 bg-orange-50 text-orange-700 dark:bg-orange-900/30 dark:border-orange-800 dark:text-orange-400' : 'border-gray-300 bg-white text-gray-900 dark:border-gray-600 dark:bg-gray-900 dark:text-white'"
                                                >
                                            </td>
                                        </tr>
                                        <tr v-if="filteredProducts.length === 0">
                                            <td colspan="4" class="px-4 py-8 text-center text-gray-500 italic">Tidak ada barang yang cocok dengan pencarian.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </CardSection>

                        <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex justify-end gap-3 rounded-b-2xl border-t border-gray-100 dark:border-gray-800">
                            <BackButton label="Batal" :href="route('admin.stock-opnames.index')" />
                            <PrimaryButton type="submit" label="Simpan Eksekusi Opname" :icon="Save" :isLoading="form.processing" />
                        </div>
                    </CardWrapper>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
