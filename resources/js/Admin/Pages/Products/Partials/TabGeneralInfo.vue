<script setup>
import { ref, watch } from 'vue';
import { useToast } from 'primevue/usetoast';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import { generateSmartSKU } from '@/Utils/skuGenerator';
import { 
    Package, 
    Sparkles, 
    Layers, 
    Building2, 
    Tags, 
    Scale, 
    Warehouse,
    AlertCircle 
} from 'lucide-vue-next';

const props = defineProps({
    form: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    brands: { type: Array, default: () => [] },
    units: { type: Array, default: () => [] },
    suppliers: { type: Array, default: () => [] },
    isEdit: { type: Boolean, default: false }
});

const toast = useToast();

// ============================================================================
// LOGIKA SMART SKU GENERATOR
// ============================================================================
const skuModes = ['formatted', 'compact', 'hybrid', 'unique'];
const currentModeIndex = ref(0);

const generateSKU = () => {
    if (!props.form.product_name) {
        toast.add({ severity: 'warn', summary: 'Nama Kosong', detail: 'Isi nama produk dahulu untuk generate SKU.', life: 3000 });
        return;
    }

    const mode = skuModes[currentModeIndex.value % skuModes.length];
    currentModeIndex.value++;

    const selectedCategory = props.categories?.find(c => c.value == props.form.category_id)?.label || '';
    const selectedBrand = props.brands?.find(b => b.value == props.form.brand_id)?.label || '';

    props.form.product_code = generateSmartSKU(props.form.product_name, {
        categoryName: selectedCategory,
        brandName: selectedBrand,
        mode: mode
    });

    const modeLabels = {
        formatted: 'Slug Presisi (Nama & Spec Utuh)',
        compact: 'Singkatan Industri (ADP/BRG/MSN + Spec)',
        hybrid: 'Hybrid Kategori/Brand + Spec',
        unique: 'Kode Barcode Unik (Suffix Angka)'
    };

    toast.add({ 
        severity: 'success', 
        summary: 'SKU Presisi Berhasil', 
        detail: `Pola: ${modeLabels[mode]}. Klik AUTO SKU lagi untuk variasi pola lain!`, 
        life: 2800 
    });
};

// ============================================================================
// LOGIKA SLUG URL MARKETPLACE
// ============================================================================
const isCustomSlug = ref(false);

const generateSlugFromName = () => {
    if (props.form.product_name) {
        props.form.slug = props.form.product_name
            .toLowerCase()
            .trim()
            .replace(/[^a-z0-9\s-]/g, '')
            .replace(/[\s-]+/g, '-');
    }
};

watch(() => props.form.product_name, (newName) => {
    if (!isCustomSlug.value && newName) {
        generateSlugFromName();
    }
});
</script>

<template>
    <div class="space-y-6">
        <!-- CARD 1: IDENTITAS & KLASIFIKASI -->
        <CardWrapper>
            <CardSection title="Identitas & Klasifikasi Barang" :icon="Package">
                <div class="space-y-5">
                    
                    <!-- Nama Produk -->
                    <div>
                        <TextInput 
                            label="Nama Produk Master" 
                            v-model="form.product_name" 
                            placeholder="Contoh: ADAPTOR BOR MT2-MT3" 
                            :errorMessage="form.errors.product_name" 
                            required
                        />
                    </div>

                    <!-- Slug URL Marketplace -->
                    <div class="flex flex-col gap-1.5">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300 flex items-center justify-between">
                            <span>Slug URL Marketplace</span>
                            <span class="text-xs text-gray-400 font-normal italic">(Otomatis terisi dari Nama Produk / Bisa di-custom)</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <div class="relative flex-1 flex items-center">
                                <span class="absolute left-3 font-mono text-xs font-bold text-gray-400 select-none">/</span>
                                <input 
                                    type="text" 
                                    v-model="form.slug" 
                                    @input="isCustomSlug = true"
                                    class="w-full pl-7 pr-4 py-2 border border-gray-250 dark:border-gray-800 rounded-md dark:bg-gray-900 text-gray-900 dark:text-white font-mono text-xs focus:ring-1 focus:ring-sky-500"
                                    placeholder="adaptor-bor-mt2-mt3" 
                                />
                            </div>
                            <button 
                                type="button"
                                @click="generateSlugFromName"
                                class="px-3 py-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-gray-700 dark:text-gray-200 rounded-md font-bold text-xs flex items-center gap-1.5 border border-slate-250 dark:border-slate-700 transition-colors shrink-0"
                                title="Format ulang Slug dari Nama Produk"
                            >
                                <Sparkles :size="14" class="text-amber-500" />
                                <span>AUTO SLUG</span>
                            </button>
                        </div>
                        <p v-if="form.errors.slug" class="text-xs text-rose-600 dark:text-rose-400 mt-0.5 flex items-center gap-1">
                            <AlertCircle :size="13" /> {{ form.errors.slug }}
                        </p>
                    </div>

                    <!-- SKU Barcode Generator -->
                    <div class="flex flex-col gap-1.5">
                        <label class="text-sm font-medium text-gray-700 dark:text-gray-300 flex items-center justify-between">
                            <span>Kode SKU / Barcode *</span>
                            <span class="text-xs text-gray-400 font-normal italic">(Klik AUTO SKU untuk variasi singkatan industri)</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <TextInput 
                                v-model="form.product_code" 
                                placeholder="Contoh: ADP-BOR-MT2-MT3" 
                                :errorMessage="form.errors.product_code" 
                                class="flex-1 font-mono uppercase font-bold"
                            />
                            <button 
                                type="button"
                                @click="generateSKU"
                                class="px-3 py-2.5 bg-sky-50 hover:bg-sky-100 dark:bg-sky-950/60 dark:hover:bg-sky-900/60 text-sky-700 dark:text-sky-300 rounded-md font-bold text-xs flex items-center gap-1.5 border border-sky-200 dark:border-sky-800 transition-colors shrink-0"
                                title="Generate SKU Otomatis Berdasarkan Nama & Kategori"
                            >
                                <Sparkles :size="15" class="text-sky-600 dark:text-sky-400" />
                                <span>AUTO SKU</span>
                            </button>
                        </div>
                    </div>

                    <!-- Grid Klasifikasi (Kategori, Brand, Unit, Supplier) -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 pt-3 border-t border-gray-150 dark:border-gray-800">
                        <div>
                            <SelectInput 
                                label="Kategori Produk" 
                                v-model="form.category_id" 
                                :options="categories" 
                                placeholder="Pilih Kategori..." 
                                :errorMessage="form.errors.category_id" 
                            />
                        </div>

                        <div>
                            <SelectInput 
                                label="Merek / Brand" 
                                v-model="form.brand_id" 
                                :options="brands" 
                                placeholder="Pilih Merek..." 
                                :errorMessage="form.errors.brand_id" 
                            />
                        </div>

                        <div>
                            <SelectInput 
                                label="Satuan Ukur (Unit) *" 
                                v-model="form.unit_id" 
                                :options="units" 
                                placeholder="Pilih Satuan (Pcs, Box, Kg)..." 
                                :errorMessage="form.errors.unit_id" 
                                required
                            />
                        </div>

                        <div>
                            <SelectInput 
                                label="Pemasok Utama (Supplier) *" 
                                v-model="form.supplier_id" 
                                :options="suppliers" 
                                placeholder="Pilih Pemasok Utama..." 
                                :errorMessage="form.errors.supplier_id" 
                                required
                            />
                        </div>
                    </div>

                </div>
            </CardSection>
        </CardWrapper>

        <!-- CARD 2: KONTROL STOK GUDANG -->
        <CardWrapper>
            <CardSection title="Parameter Stok & Titik Pesan Ulang" :icon="Warehouse">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                    <!-- Stok Awal (Hanya pada mode Create) -->
                    <div v-if="!isEdit">
                        <TextInput 
                            label="Stok Fisik Awal Gudang" 
                            type="number" 
                            v-model.number="form.stock_quantity" 
                            placeholder="0" 
                            :errorMessage="form.errors.stock_quantity" 
                        />
                        <p class="text-[11px] text-gray-400 mt-1">
                            *Stok fisik awal akan langsung dicatat ke cabang aktif saat produk dibuat.
                        </p>
                    </div>

                    <!-- Titik Pesan Ulang (Reorder Point) -->
                    <div>
                        <TextInput 
                            label="Titik Pesan Ulang (Minimum Reorder Point)" 
                            type="number" 
                            v-model.number="form.reorder_point" 
                            placeholder="0" 
                            :errorMessage="form.errors.reorder_point" 
                        />
                        <p class="text-[11px] text-gray-400 mt-1">
                            *Sistem akan menandai status "Stok Menipis" saat stok gudang berada di bawah angka ini.
                        </p>
                    </div>
                </div>
            </CardSection>
        </CardWrapper>
    </div>
</template>
