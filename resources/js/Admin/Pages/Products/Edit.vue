<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import ScannerModal from '@/Components/UI/ScannerModal.vue';

import { 
    Save, Package, Image as ImageIcon, Sparkles, ScanLine, 
    Tag, Truck, Layers, Coins, Info, Camera
} from 'lucide-vue-next';

const props = defineProps({
    product: Object,
    categories: Array,
    brands: Array,
    units: Array,
    suppliers: Array
});

const toast = useToast();

const form = useForm({
    _method: 'PUT', // <-- WAJIB KARENA ADA UPLOAD FILE
    product_name: props.product.product_name,
    product_code: props.product.product_code,
    category_id: props.product.category_id,
    brand_id: props.product.brand_id,
    supplier_id: props.product.supplier_id,
    unit_id: props.product.unit_id,
    purchase_price: props.product.purchase_price,
    selling_price: props.product.selling_price,
    description: props.product.description || '',
    is_active: props.product.is_active === 1 || props.product.is_active === true,
    reorder_point: props.product.reorder_point || 0,
    image: null,
});

// ============================================================================
// LOGIKA PINTAR SKU GENERATOR
// ============================================================================
const generateSKU = () => {
    if (!form.product_name) {
        toast.add({ severity: 'warn', summary: 'Nama Kosong', detail: 'Isi nama produk dahulu untuk generate SKU.', life: 3000 });
        return;
    }
    
    let prefix = '';
    // Pisahkan nama produk berdasarkan spasi
    const words = form.product_name.trim().split(/\s+/);

    if (words.length > 1) {
        // Jika lebih dari 1 kata: Ambil huruf pertama dari tiap kata (maksimal 4 huruf)
        prefix = words.map(w => w.charAt(0).replace(/[^a-zA-Z0-9]/g, '')).join('').substring(0, 4).toUpperCase();
    } else {
        // Jika hanya 1 kata: Ambil 3 huruf pertama
        const cleanName = form.product_name.replace(/[^a-zA-Z0-9]/g, '').toUpperCase();
        prefix = cleanName.length >= 3 ? cleanName.substring(0, 3) : cleanName.padEnd(3, 'X');
    }
    
    // Generate angka acak 4 digit
    const randomNum = Math.floor(1000 + Math.random() * 9000);
    
    // Format akhir tanpa embel-embel "PRD"
    form.product_code = `${prefix}-${randomNum}`;
    
    toast.add({ severity: 'success', summary: 'SKU Berhasil', detail: 'Kode produk otomatis telah dibuat.', life: 2000 });
};

// ============================================================================
// LOGIKA SCANNER (USB & KAMERA)
// ============================================================================
const handleUSBScanner = (e) => {
    // USB Scanner biasanya mengirimkan teks diikuti tombol 'Enter'
    // Kita cegah form agar tidak auto-submit saat scanner menekan Enter
    e.preventDefault();
    toast.add({ severity: 'info', summary: 'Barcode Terdeteksi', detail: 'Input scanner berhasil ditangkap.', life: 2000 });
};

const isScannerOpen = ref(false);

const openCameraScanner = () => {
    isScannerOpen.value = true;
};

const handleBarcodeScanned = (decodedText) => {
    form.product_code = decodedText;
    toast.add({ severity: 'success', summary: 'Scan Berhasil', detail: `Barcode ${decodedText} tertangkap kamera.`, life: 3000 });
};

const submit = () => {
    form.post(route('admin.products.update', props.product.product_id), {
        onSuccess: () => toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Data produk berhasil diperbarui.', life: 3000 }),
    });
};
</script>

<template>
    <Head :title="`Edit Produk: ${product.product_name}`" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Master Produk" subtitle="Perbarui identitas, klasifikasi, harga, dan visual produk.">
            <BackButton :href="route('admin.products.show', product.product_id)" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-20">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                <div class="lg:col-span-2 space-y-8">
                    
                    <CardWrapper>
                        <CardSection title="Identitas & Klasifikasi" :icon="Package">
                            <div class="space-y-6">
                                <TextInput 
                                    label="Nama Produk" 
                                    v-model="form.product_name" 
                                    placeholder="Contoh: Oli Mesin Shell Helix 1L" 
                                    required 
                                    :errorMessage="form.errors.product_name" 
                                />

                                <div class="relative">
                                    <label class="block mb-1.5 text-sm font-medium text-gray-700 dark:text-gray-300">
                                        Kode SKU / Barcode <span class="text-red-500">*</span>
                                    </label>
                                    
                                    <div class="flex shadow-sm rounded-lg overflow-hidden border border-gray-300 dark:border-gray-700 focus-within:ring-2 focus-within:ring-blue-500/20 focus-within:border-blue-500 transition-colors bg-white dark:bg-gray-900">
                                        
                                        <button type="button" @click="openCameraScanner" class="bg-gray-50 dark:bg-gray-800 px-3.5 flex items-center justify-center text-gray-500 hover:text-blue-600 transition-colors border-r border-gray-300 dark:border-gray-700" title="Scan via Kamera">
                                            <Camera :size="18" />
                                        </button>
                                        
                                        <input 
                                            type="text" 
                                            v-model="form.product_code"
                                            @keydown.enter="handleUSBScanner"
                                            class="w-full p-2.5 text-sm font-mono font-bold bg-transparent text-gray-900 dark:text-white border-none focus:ring-0 placeholder-gray-400"
                                            placeholder="Tembak scanner atau ketik..."
                                            required
                                        />

                                        <button type="button" @click="generateSKU" class="bg-blue-50 dark:bg-blue-900/30 px-4 flex items-center justify-center gap-1.5 text-blue-700 dark:text-blue-400 font-bold text-xs hover:bg-blue-100 transition-colors border-l border-gray-300 dark:border-gray-700">
                                            <Sparkles :size="14" /> AUTO
                                        </button>
                                    </div>
                                    
                                    <div v-if="form.errors.product_code" class="text-red-500 text-xs mt-1">{{ form.errors.product_code }}</div>
                                    <p class="text-[11px] text-gray-500 mt-1.5 flex items-center gap-1">
                                        <Info :size="12" /> Gunakan scanner USB atau klik tombol Kamera/Auto.
                                    </p>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                    <SelectInput label="Kategori Produk" v-model="form.category_id" :options="categories" placeholder="Pilih Kategori" :errorMessage="form.errors.category_id" />
                                    <SelectInput label="Merek / Brand" v-model="form.brand_id" :options="brands" placeholder="Pilih Merek" :errorMessage="form.errors.brand_id" />
                                    <SelectInput label="Satuan Fisik" v-model="form.unit_id" :options="units" required placeholder="Contoh: Pcs, Box, Liter" :errorMessage="form.errors.unit_id" />
                                    <SelectInput label="Supplier Utama" v-model="form.supplier_id" :options="suppliers" required placeholder="Asal pengadaan barang" :errorMessage="form.errors.supplier_id" />
                                </div>

                                <TextareaInput label="Spesifikasi & Keterangan Tambahan" v-model="form.description" :rows="3" placeholder="Warna, ukuran, material, atau catatan internal lainnya..." />
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Finansial, Harga Jual & Inventaris" :icon="Coins">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                                <CurrencyInput label="Harga Modal (Beli)" v-model="form.purchase_price" :errorMessage="form.errors.purchase_price" />
                                <CurrencyInput label="Harga Jual" v-model="form.selling_price" :errorMessage="form.errors.selling_price" />
                                
                                <div class="flex flex-col gap-1.5">
                                    <label class="text-sm font-medium text-gray-700 dark:text-gray-300">Minimum Stok (Reorder Point)</label>
                                    <div class="relative flex items-center">
                                        <Info :size="18" class="absolute left-3 text-gray-400" />
                                        <input 
                                            type="number" 
                                            step="0.01" 
                                            v-model="form.reorder_point"
                                            class="w-full pl-10 pr-4 py-2 border rounded-lg dark:bg-gray-900 dark:border-gray-700 font-bold"
                                            placeholder="0.00"
                                        />
                                    </div>
                                    <p class="text-[10px] text-gray-400 mt-1 italic">*Batas stok minimum untuk peringatan pemesanan ulang.</p>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                </div>

                <div class="lg:col-span-1 space-y-8">
                    
                    <CardWrapper>
                        <CardSection title="Visual & Status" :icon="ImageIcon">
                            <div class="space-y-8">
                                <ImageCropperInput 
                                    v-model="form.image" 
                                    label="Foto Barang" 
                                    :errorMessage="form.errors.image" 
                                    :currentImageUrl="product.image_path ? '/storage/' + product.image_path : null"
                                />

                                <div class="p-4 bg-gray-50 dark:bg-zinc-800 rounded-2xl border border-gray-200 dark:border-zinc-700 shadow-inner">
                                    <h5 class="text-xs font-bold text-gray-500 uppercase tracking-widest mb-4">Pengaturan Status</h5>
                                    <CheckboxInput label="Produk Aktif Dijual" v-model="form.is_active" />
                                    <p class="text-[11px] text-gray-500 mt-2 leading-relaxed">
                                        Produk nonaktif tidak akan muncul di POS kasir atau katalog klien.
                                    </p>
                                </div>
                            </div>
                        </CardSection>

                        <div class="p-6 bg-gray-50 dark:bg-zinc-800/50 flex flex-col gap-3 rounded-b-2xl border-t border-gray-100 dark:border-zinc-800">
                            <PrimaryButton 
                                type="submit" 
                                label="Simpan Perubahan" 
                                :icon="Save" 
                                :isLoading="form.processing" 
                                class="w-full justify-center py-3 text-base shadow-lg shadow-blue-500/20" 
                            />
                            <BackButton label="Batalkan" :href="route('admin.products.show', product.product_id)" class="w-full" />
                        </div>
                    </CardWrapper>

                    <div class="p-5 bg-indigo-50 dark:bg-indigo-900/20 rounded-2xl border border-indigo-100 dark:border-indigo-800 flex items-start gap-4">
                        <Info class="text-indigo-500 shrink-0" :size="20" />
                        <div>
                            <p class="text-xs font-bold text-indigo-700 dark:text-indigo-400 uppercase tracking-wide">Tips SKU</p>
                            <p class="text-[11px] text-indigo-600 dark:text-indigo-300 mt-1 leading-relaxed">
                                Gunakan <strong>Auto SKU</strong> untuk kecepatan input, atau tembak kode barcode fisik produk menggunakan scanner untuk sinkronisasi gudang yang lebih akurat.
                            </p>
                        </div>
                    </div>

                </div>

            </div>
        </form>

        <ScannerModal 
            v-model:show="isScannerOpen" 
            @scanned="handleBarcodeScanned" 
        />
    </AuthenticatedLayout>
</template>
