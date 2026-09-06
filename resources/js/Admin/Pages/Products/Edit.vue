<script setup>
import { ref } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import TabGeneralInfo from './Partials/TabGeneralInfo.vue';
import TabFinancialPricing from './Partials/TabFinancialPricing.vue';
import TabMarketplaceGallery from './Partials/TabMarketplaceGallery.vue';
import TabShippingStatus from './Partials/TabShippingStatus.vue';
import { 
    Package, 
    Coins, 
    Globe, 
    Truck, 
    Save, 
    ArrowLeft,
    Eye 
} from 'lucide-vue-next';

const props = defineProps({
    product: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    brands: { type: Array, default: () => [] },
    units: { type: Array, default: () => [] },
    suppliers: { type: Array, default: () => [] }
});

const toast = useToast();
const activeTab = ref('info');

const form = useForm({
    _method: 'PUT',
    supplier_id: props.product.supplier_id,
    product_code: props.product.product_code || '',
    product_name: props.product.product_name || '',
    slug: props.product.slug || '',
    category_id: props.product.category_id,
    brand_id: props.product.brand_id,
    purchase_price: props.product.purchase_price ?? 0,
    selling_price: props.product.selling_price ?? 0,
    unit_id: props.product.unit_id,
    reorder_point: props.product.reorder_point ?? 5,
    description: props.product.description || '',
    image: null,
    gallery: [],
    is_active: Boolean(props.product.is_active),
    is_published_web: Boolean(props.product.is_published_web),
    is_featured: Boolean(props.product.is_featured),
    rating_avg: props.product.rating_avg !== null && props.product.rating_avg !== undefined ? Number(props.product.rating_avg) : 0,
    rating_count: props.product.rating_count !== null && props.product.rating_count !== undefined ? Number(props.product.rating_count) : 0,
    weight_gram: props.product.weight_gram ?? 0,
    length_cm: props.product.length_cm ?? 0,
    width_cm: props.product.width_cm ?? 0,
    height_cm: props.product.height_cm ?? 0,
});

// Mapping field error ke Tab yang sesuai
const tabFields = {
    info: ['product_name', 'product_code', 'slug', 'category_id', 'brand_id', 'unit_id', 'supplier_id', 'reorder_point'],
    financial: ['purchase_price', 'selling_price'],
    marketplace: ['description', 'image', 'gallery', 'is_published_web', 'is_featured', 'rating_avg', 'rating_count'],
    shipping: ['weight_gram', 'length_cm', 'width_cm', 'height_cm', 'is_active']
};

const getTabErrorCount = (tabKey) => {
    const fields = tabFields[tabKey] || [];
    return fields.reduce((count, field) => {
        return count + (form.errors[field] ? 1 : 0);
    }, 0);
};

const submit = () => {
    form.post(route('admin.products.update', props.product.product_id), {
        preserveScroll: true,
        onError: (errors) => {
            for (const [tabKey, fields] of Object.entries(tabFields)) {
                if (fields.some(f => errors[f])) {
                    activeTab.value = tabKey;
                    break;
                }
            }
            toast.add({
                severity: 'error',
                summary: 'Validasi Gagal',
                detail: 'Mohon periksa kembali kolom yang bertanda merah.',
                life: 3500
            });
        }
    });
};

const deleteExistingImage = (image) => {
    if (!confirm('Hapus foto galeri ini secara permanen?')) return;
    
    router.delete(route('admin.products.images.destroy', image.id), {
        preserveScroll: true,
        onSuccess: () => {
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Foto galeri dihapus.', life: 2500 });
        }
    });
};

const setPrimaryExistingImage = (image) => {
    router.post(route('admin.products.images.primary', image.id), {}, {
        preserveScroll: true,
        onSuccess: () => {
            toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Foto utama produk diperbarui.', life: 2500 });
        }
    });
};
</script>

<template>
    <Head :title="`Edit: ${product.product_name}`" />

    <AuthenticatedLayout>
        <div class="space-y-6 pb-20">
            
            <!-- PAGE HEADER -->
            <PageHeader 
                :title="`Edit: ${product.product_name}`" 
                :subtitle="`Perbarui data produk master (SKU: ${product.product_code}).`"
            >
                <BackButton :href="route('admin.products.show', product.product_id)" />
            </PageHeader>

            <!-- SEGMENTED TAB NAVIGATION -->
            <div class="flex items-center gap-2 overflow-x-auto p-1.5 bg-slate-100 dark:bg-slate-900 rounded-xl border border-slate-200 dark:border-slate-800 shadow-xs sticky top-16 z-10 backdrop-blur-md">
                
                <button 
                    type="button" 
                    @click="activeTab = 'info'" 
                    class="flex-1 min-w-[140px] px-4 py-2.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-2 select-none"
                    :class="activeTab === 'info' ? 'bg-white dark:bg-gray-800 text-sky-600 dark:text-sky-400 shadow-xs border border-slate-200 dark:border-gray-700' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                >
                    <Package :size="16" />
                    <span>Informasi & Klasifikasi</span>
                    <span v-if="getTabErrorCount('info') > 0" class="px-1.5 py-0.2 rounded-full text-[10px] bg-rose-600 text-white font-mono font-bold">
                        {{ getTabErrorCount('info') }}
                    </span>
                </button>

                <button 
                    type="button" 
                    @click="activeTab = 'financial'" 
                    class="flex-1 min-w-[140px] px-4 py-2.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-2 select-none"
                    :class="activeTab === 'financial' ? 'bg-white dark:bg-gray-800 text-sky-600 dark:text-sky-400 shadow-xs border border-slate-200 dark:border-gray-700' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                >
                    <Coins :size="16" />
                    <span>Finansial & Margin</span>
                    <span v-if="getTabErrorCount('financial') > 0" class="px-1.5 py-0.2 rounded-full text-[10px] bg-rose-600 text-white font-mono font-bold">
                        {{ getTabErrorCount('financial') }}
                    </span>
                </button>

                <button 
                    type="button" 
                    @click="activeTab = 'marketplace'" 
                    class="flex-1 min-w-[140px] px-4 py-2.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-2 select-none"
                    :class="activeTab === 'marketplace' ? 'bg-white dark:bg-gray-800 text-sky-600 dark:text-sky-400 shadow-xs border border-slate-200 dark:border-gray-700' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                >
                    <Globe :size="16" />
                    <span>Marketplace & Galeri</span>
                    <span v-if="getTabErrorCount('marketplace') > 0" class="px-1.5 py-0.2 rounded-full text-[10px] bg-rose-600 text-white font-mono font-bold">
                        {{ getTabErrorCount('marketplace') }}
                    </span>
                </button>

                <button 
                    type="button" 
                    @click="activeTab = 'shipping'" 
                    class="flex-1 min-w-[140px] px-4 py-2.5 rounded-lg text-xs font-bold transition-all flex items-center justify-center gap-2 select-none"
                    :class="activeTab === 'shipping' ? 'bg-white dark:bg-gray-800 text-sky-600 dark:text-sky-400 shadow-xs border border-slate-200 dark:border-gray-700' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                >
                    <Truck :size="16" />
                    <span>Ekspedisi & Status</span>
                    <span v-if="getTabErrorCount('shipping') > 0" class="px-1.5 py-0.2 rounded-full text-[10px] bg-rose-600 text-white font-mono font-bold">
                        {{ getTabErrorCount('shipping') }}
                    </span>
                </button>

            </div>

            <!-- FORM CONTENT AREA -->
            <form @submit.prevent="submit">
                <div v-show="activeTab === 'info'">
                    <TabGeneralInfo 
                        :form="form" 
                        :categories="categories" 
                        :brands="brands" 
                        :units="units" 
                        :suppliers="suppliers" 
                        :isEdit="true"
                    />
                </div>

                <div v-show="activeTab === 'financial'">
                    <TabFinancialPricing 
                        :form="form" 
                        :isEdit="true"
                    />
                </div>

                <div v-show="activeTab === 'marketplace'">
                    <TabMarketplaceGallery 
                        :form="form" 
                        :existingImages="product.images || []"
                        @delete-existing="deleteExistingImage"
                        @set-primary-existing="setPrimaryExistingImage"
                    />
                </div>

                <div v-show="activeTab === 'shipping'">
                    <TabShippingStatus 
                        :form="form" 
                    />
                </div>

                <!-- FLOATING FORM ACTIONS (STICKY FOOTER) -->
                <FloatingFormActions
                    :loading="form.processing"
                    :disabled="form.processing"
                    submit-label="Perbarui Master Produk"
                    @cancel="router.visit(route('admin.products.show', product.product_id))"
                />
            </form>

        </div>
    </AuthenticatedLayout>
</template>
