<script setup>
import { ref, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import throttle from 'lodash/throttle';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import Badge from '@/Components/Badge.vue';
import ImageLightboxModal from '@/Components/UI/ImageLightboxModal.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import Column from 'primevue/column';

import { 
    MessageSquareQuote, 
    Search, 
    Trash2, 
    Eye, 
    EyeOff, 
    Star, 
    Image as ImageIcon,
    Plus,
    Pencil,
    CheckCircle2,
    Clock,
    Sparkles,
    UserCheck,
    Building2,
    Package,
    ShieldAlert
} from 'lucide-vue-next';

const props = defineProps({ 
    reviews: Object, 
    counts: Object,
    products: Array,
    filters: { type: Object, default: () => ({}) } 
});

const search = ref(props.filters.search || '');
const status = ref(props.filters.status || 'all');
const rating = ref(props.filters.rating || '');
const productId = ref(props.filters.product_id || '');

const showLightboxModal = ref(false);
const previewImages = ref([]);
const previewTitle = ref('');

const showDeleteModal = ref(false);
const selectedReview = ref(null);
const isDeleting = ref(false);

const showReviewDetailModal = ref(false);

const statusTabs = computed(() => [
    { label: 'Semua Ulasan', value: 'all', count: props.counts?.all || 0 },
    { label: 'Ditampilkan', value: 'visible', count: props.counts?.visible || 0 },
    { label: 'Disembunyikan', value: 'hidden', count: props.counts?.hidden || 0 },
]);

const ratingOptions = [
    { label: 'Semua Skor Bintang', value: '' },
    { label: '⭐⭐⭐⭐⭐ 5 Bintang', value: '5' },
    { label: '⭐⭐⭐⭐ 4 Bintang', value: '4' },
    { label: '⭐⭐⭐ 3 Bintang', value: '3' },
    { label: '⭐⭐ 2 Bintang', value: '2' },
    { label: '⭐ 1 Bintang', value: '1' },
];

const productOptions = computed(() => [
    { label: 'Semua Produk', value: '' },
    ...(props.products || []).map(p => ({
        label: p.product_name,
        value: p.product_id
    }))
]);

const applyFilters = throttle(() => {
    router.get(route('admin.product-reviews.index'), {
        search: search.value || undefined,
        status: status.value !== 'all' ? status.value : undefined,
        rating: rating.value || undefined,
        product_id: productId.value || undefined,
    }, { 
        preserveState: true, 
        preserveScroll: true,
        replace: true 
    });
}, 350);

watch([search, rating, productId], () => applyFilters());

const onTabChange = (val) => {
    status.value = val;
    router.get(route('admin.product-reviews.index'), { 
        status: val !== 'all' ? val : undefined,
        search: search.value || undefined,
        rating: rating.value || undefined,
        product_id: productId.value || undefined,
    }, { preserveState: true, preserveScroll: true });
};

const onPageChange = (event) => {
    router.get(route('admin.product-reviews.index'), {
        page: event.page + 1,
        per_page: event.rows,
        status: status.value !== 'all' ? status.value : undefined,
        search: search.value || undefined,
        rating: rating.value || undefined,
        product_id: productId.value || undefined,
    }, { preserveState: true, preserveScroll: true });
};

const confirmDelete = (review) => {
    selectedReview.value = review;
    showDeleteModal.value = true;
};

const executeDelete = () => {
    if (!selectedReview.value) return;
    isDeleting.value = true;
    router.delete(route('admin.product-reviews.destroy', selectedReview.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            showDeleteModal.value = false;
            selectedReview.value = null;
        },
        onFinish: () => { isDeleting.value = false; }
    });
};

const toggleVisibility = (review) => {
    router.patch(route('admin.product-reviews.toggle-visibility', review.id), {}, { preserveScroll: true });
};

const viewReview = (review) => {
    selectedReview.value = review;
    showReviewDetailModal.value = true;
};

const openImagePreview = (review) => {
    if (review.image_path) {
        previewImages.value = [review.image_path];
        previewTitle.value = `Foto Ulasan oleh ${review.reviewer_name}`;
        showLightboxModal.value = true;
    }
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    });
};

const getTruncatedComment = (comment, maxLength = 50) => {
    if (!comment || !comment.trim()) return 'Tidak ada teks ulasan.';
    const clean = comment.trim();
    if (clean.length <= maxLength) return `"${clean}"`;
    return `"${clean.slice(0, maxLength)}..."`;
};
</script>

<template>
    <Head title="Ulasan Produk" />

    <AuthenticatedLayout>
        <PageHeader
            title="Ulasan Produk"
            subtitle="Kelola umpan balik, rating kepuasan pelanggan, dan moderasi visibilitas katalog produk."
        >
            <Link v-if="$can('create-product-reviews')" :href="route('admin.product-reviews.create')">
                <PrimaryButton :icon="Plus" label="Tambah Ulasan Manual" />
            </Link>
        </PageHeader>

        <div class="space-y-6">
            <!-- 4 SUMMARY METRIC CARDS (ERP ANALYTICS - RULE 10 DESIGN.MD) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-4">
                
                <!-- Total Ulasan -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Total Ulasan</p>
                        <p class="text-2xl font-bold font-mono text-gray-900 dark:text-white">{{ counts?.all || 0 }}</p>
                        <p class="text-[11px] text-gray-400">Semua riwayat masuk</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-100 dark:border-sky-900/50 flex items-center justify-center shrink-0">
                        <MessageSquareQuote :size="20" />
                    </div>
                </div>

                <!-- Rata-rata Skor Bintang -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Rata-rata Rating</p>
                        <div class="flex items-center gap-1.5">
                            <p class="text-2xl font-bold font-mono text-amber-500">{{ (counts?.avg_rating || 0).toFixed(1) }}</p>
                            <span class="text-xs text-gray-400 font-mono">/ 5.0</span>
                        </div>
                        <div class="flex text-amber-400">
                            <Star v-for="i in 5" :key="i" class="w-3 h-3" :class="i <= Math.round(counts?.avg_rating || 0) ? 'fill-current' : 'text-gray-200 dark:text-gray-700'" />
                        </div>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-900/50 flex items-center justify-center shrink-0">
                        <Sparkles :size="20" />
                    </div>
                </div>

                <!-- Ulasan Ditampilkan (Publik) -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Ditampilkan Publik</p>
                        <p class="text-2xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ counts?.visible || 0 }}</p>
                        <p class="text-[11px] text-emerald-600 dark:text-emerald-400 font-medium">Aktif di etalase</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-900/50 flex items-center justify-center shrink-0">
                        <CheckCircle2 :size="20" />
                    </div>
                </div>

                <!-- Ulasan Disembunyikan (Moderasi) -->
                <div class="p-4 bg-white dark:bg-gray-900 rounded-md border border-gray-200/90 dark:border-gray-800 shadow-2xs flex items-center justify-between">
                    <div class="space-y-1">
                        <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Disembunyikan</p>
                        <p class="text-2xl font-bold font-mono text-amber-600 dark:text-amber-400">{{ counts?.hidden || 0 }}</p>
                        <p class="text-[11px] text-amber-600 dark:text-amber-400 font-medium">Perlu dimoderasi</p>
                    </div>
                    <div class="w-10 h-10 rounded-md bg-amber-50 dark:bg-amber-950/50 text-amber-600 dark:text-amber-400 border border-amber-100 dark:border-amber-900/50 flex items-center justify-center shrink-0">
                        <EyeOff :size="20" />
                    </div>
                </div>

            </div>

            <!-- TABEL DENGAN FOLDER TAB COUNTER -->
            <div>
                <!-- JENDOLAN FOLDER TAB: INDIKATOR DATA (RULE 8 DESIGN.MD) -->
                <FolderTabCounter 
                    v-if="reviews"
                    :current="reviews.data?.length || 0" 
                    :total="reviews.total || 0" 
                    label="Ulasan" 
                />

                <!-- TABEL WRAPPER MODERN CLASSIC ERP -->
                <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border border-gray-200/90 dark:border-gray-800 shadow-xs relative">
                
                <!-- TOOLBAR DUA BARIS (RULE 4 DESIGN.MD) -->
                <!-- Baris 1: TabSwitcher (Filter Status Global) -->
                <div class="p-4 bg-gray-50/50 dark:bg-gray-800/30 rounded-tl-md flex items-center justify-between flex-wrap gap-3">
                    <TabSwitcher 
                        v-model="status" 
                        :options="statusTabs" 
                        @update:modelValue="onTabChange" 
                    />
                </div>

                <!-- Baris 2: Filter Dinamis Cepat (Dipisahkan Divider Border) -->
                <div class="p-4 border-t border-gray-200/90 dark:border-gray-800 bg-white dark:bg-gray-900">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 items-center">
                        <div>
                            <TextInput 
                                v-model="search" 
                                :leftIcon="Search" 
                                placeholder="Cari nama pengulas, komentar, atau produk..." 
                            />
                        </div>
                        <div>
                            <SelectInput 
                                v-model="rating" 
                                :options="ratingOptions" 
                                :filter="false" 
                            />
                        </div>
                        <div>
                            <SelectInput 
                                v-model="productId" 
                                :options="productOptions" 
                                placeholder="Filter Produk..." 
                            />
                        </div>
                    </div>
                </div>

                <!-- RESPONSIVE DATA TABLE -->
                <ResponsiveTable :items="reviews.data">
                    <template #desktop>
                        <DataTable :value="reviews.data" dataKey="id" :paginator="false" hoverableRows class="w-full">
                            
                            <!-- Pengulas & Identitas -->
                            <Column field="reviewer_name" header="Pengulas & Tanggal" style="width: 24%">
                                <template #body="{ data }">
                                    <div class="flex items-start gap-3 py-1">
                                        <div class="w-9 h-9 rounded-full bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-200/80 dark:border-sky-800/80 flex items-center justify-center font-bold text-xs shrink-0 mt-0.5 shadow-xs">
                                            {{ (data.reviewer_name || 'U').charAt(0).toUpperCase() }}
                                        </div>
                                        <div class="flex flex-col min-w-0">
                                            <span class="font-bold text-gray-900 dark:text-white text-sm truncate leading-snug" :title="data.reviewer_name">
                                                {{ data.reviewer_name }}
                                            </span>
                                            <span v-if="data.client" class="text-xs text-sky-600 dark:text-sky-400 font-medium inline-flex items-center gap-1 truncate leading-tight mt-0.5" :title="data.client.client_name">
                                                <Building2 :size="12" class="shrink-0 text-sky-500" />
                                                <span class="truncate">{{ data.client.client_name }}</span>
                                            </span>
                                            <span v-else class="text-[11px] text-gray-400 dark:text-gray-500 italic leading-tight mt-0.5">
                                                Tamu / Pengulas Umum
                                            </span>
                                            <span class="text-[11px] text-gray-400 dark:text-gray-500 font-mono mt-1">
                                                {{ formatDate(data.created_at) }}
                                            </span>
                                        </div>
                                    </div>
                                </template>
                            </Column>

                            <!-- Produk Master -->
                            <Column field="product.product_name" header="Produk Yang Diulas" style="width: 22%">
                                <template #body="{ data }">
                                    <div class="flex items-center gap-2">
                                        <Package :size="15" class="text-gray-400 shrink-0" />
                                        <Link 
                                            v-if="data.product" 
                                            :href="route('admin.products.index', { search: data.product.product_name })" 
                                            class="text-sm font-semibold text-sky-600 hover:text-sky-700 dark:text-sky-400 dark:hover:text-sky-300 truncate hover:underline"
                                            :title="data.product.product_name"
                                        >
                                            {{ data.product.product_name }}
                                        </Link>
                                        <span v-else class="text-xs text-gray-400 italic">Produk telah dihapus</span>
                                    </div>
                                </template>
                            </Column>

                            <!-- Rating Penilaian -->
                            <Column header="Rating" style="width: 14%" align="center">
                                <template #body="{ data }">
                                    <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-amber-50 dark:bg-amber-950/40 border border-amber-200/60 dark:border-amber-900/40">
                                        <div class="flex text-amber-500">
                                            <Star v-for="i in 5" :key="i" class="w-3.5 h-3.5" :class="i <= data.rating ? 'fill-current' : 'text-gray-300 dark:text-gray-700'" />
                                        </div>
                                        <span class="font-black text-amber-700 dark:text-amber-300 text-xs font-mono">{{ data.rating }}.0</span>
                                    </div>
                                </template>
                            </Column>

                            <!-- Komentar & Media Lampiran -->
                            <Column header="Isi Ulasan & Media" style="width: 22%">
                                <template #body="{ data }">
                                    <div class="flex items-center justify-between gap-2.5">
                                        <p 
                                            class="text-xs text-gray-600 dark:text-gray-300 italic truncate cursor-pointer hover:text-sky-600 dark:hover:text-sky-400 transition-colors"
                                            :title="data.comment || 'Tidak ada teks ulasan.'"
                                            @click="viewReview(data)"
                                        >
                                            {{ getTruncatedComment(data.comment, 45) }}
                                        </p>
                                        <button 
                                            v-if="data.image_path" 
                                            @click="openImagePreview(data)" 
                                            class="shrink-0 relative w-9 h-9 rounded-md border border-gray-200 dark:border-gray-700 overflow-hidden group focus:outline-none hover:ring-2 hover:ring-sky-500 shadow-xs"
                                            title="Lihat Foto Lampiran"
                                        >
                                            <img :src="data.image_path" alt="Lampiran" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-200" />
                                            <div class="absolute inset-0 bg-slate-900/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                                <ImageIcon class="w-4 h-4 text-white" />
                                            </div>
                                        </button>
                                    </div>
                                </template>
                            </Column>

                            <!-- Status Visibilitas -->
                            <Column header="Status" style="width: 10%" align="center">
                                <template #body="{ data }">
                                    <Badge v-if="data.is_visible" variant="success">Ditampilkan</Badge>
                                    <Badge v-else variant="warning">Disembunyikan</Badge>
                                </template>
                            </Column>

                            <!-- Aksi (Frozen right) -->
                            <Column header="Aksi" style="width: 6rem" alignFrozen="right" frozen>
                                <template #body="{ data }">
                                    <div class="flex items-center justify-end gap-1.5 pr-2">
                                        <TableActionButton 
                                            :icon="Eye" 
                                            title="Lihat Detail Ulasan" 
                                            severity="info" 
                                            @click="viewReview(data)" 
                                        />
                                        
                                        <TableActionButton 
                                            v-if="$can('edit-product-reviews')"
                                            :icon="data.is_visible ? EyeOff : CheckCircle2" 
                                            :title="data.is_visible ? 'Sembunyikan dari Publik' : 'Tampilkan ke Publik'" 
                                            :severity="data.is_visible ? 'warn' : 'success'" 
                                            @click="toggleVisibility(data)" 
                                        />
                                        
                                        <TableActionButton 
                                            v-if="$can('edit-product-reviews')"
                                            :icon="Pencil" 
                                            :href="route('admin.product-reviews.edit', data.id)" 
                                            title="Edit Ulasan" 
                                            severity="secondary" 
                                        />
                                        
                                        <TableActionButton 
                                            v-if="$can('delete-product-reviews')"
                                            :icon="Trash2" 
                                            title="Hapus Ulasan" 
                                            severity="danger" 
                                            @click="confirmDelete(data)" 
                                        />
                                    </div>
                                </template>
                            </Column>
                        </DataTable>
                    </template>

                    <!-- MOBILE CARD LIST -->
                    <template #mobile="{ item }">
                        <div class="p-4 flex flex-col gap-3">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-start gap-3">
                                    <div class="w-9 h-9 rounded-full bg-sky-50 dark:bg-sky-950/50 text-sky-600 dark:text-sky-400 border border-sky-200/80 dark:border-sky-800/80 flex items-center justify-center font-bold text-xs shrink-0 mt-0.5">
                                        {{ (item.reviewer_name || 'U').charAt(0).toUpperCase() }}
                                    </div>
                                    <div class="flex flex-col min-w-0">
                                        <span class="font-bold text-gray-900 dark:text-white text-sm truncate leading-snug">{{ item.reviewer_name }}</span>
                                        <span v-if="item.client" class="text-xs text-sky-600 dark:text-sky-400 font-medium inline-flex items-center gap-1 truncate mt-0.5">
                                            <Building2 :size="12" class="shrink-0" />
                                            <span class="truncate">{{ item.client.client_name }}</span>
                                        </span>
                                        <span v-else class="text-[11px] text-gray-400 italic mt-0.5">Tamu / Pengulas Umum</span>
                                        <span class="text-[11px] text-gray-400 font-mono mt-1">{{ formatDate(item.created_at) }}</span>
                                    </div>
                                </div>
                                <Badge v-if="item.is_visible" variant="success">Ditampilkan</Badge>
                                <Badge v-else variant="warning">Disembunyikan</Badge>
                            </div>

                            <div class="flex items-center justify-between py-1 bg-slate-50 dark:bg-slate-800/50 px-2.5 rounded border border-slate-150 dark:border-slate-800 text-xs">
                                <span class="font-semibold text-gray-700 dark:text-gray-300 truncate max-w-[200px]">
                                    {{ item.product?.product_name || 'Produk' }}
                                </span>
                                <div class="flex items-center gap-1 text-amber-500 font-mono font-bold">
                                    <Star class="w-3.5 h-3.5 fill-current" />
                                    <span>{{ item.rating }}.0</span>
                                </div>
                            </div>

                            <p 
                                class="text-xs text-gray-600 dark:text-gray-400 italic cursor-pointer hover:text-sky-600 transition-colors"
                                @click="viewReview(item)"
                            >
                                {{ getTruncatedComment(item.comment, 75) }}
                            </p>

                            <div v-if="item.image_path" class="flex items-center gap-2">
                                <button @click="openImagePreview(item)" class="text-xs font-semibold text-sky-600 dark:text-sky-400 flex items-center gap-1 hover:underline">
                                    <ImageIcon :size="14" /> Lihat Foto Ulasan
                                </button>
                            </div>

                            <div class="flex justify-end gap-1.5 pt-2 border-t border-gray-150 dark:border-gray-800">
                                <SecondaryButton :icon="Eye" label="Detail" @click="viewReview(item)" class="!text-xs" />
                                <SecondaryButton 
                                    v-if="$can('edit-product-reviews')" 
                                    :icon="item.is_visible ? EyeOff : CheckCircle2" 
                                    :label="item.is_visible ? 'Sembunyikan' : 'Tampilkan'" 
                                    @click="toggleVisibility(item)" 
                                    :severity="item.is_visible ? 'warn' : 'success'" 
                                    class="!text-xs" 
                                />
                                <SecondaryButton 
                                    v-if="$can('edit-product-reviews')" 
                                    :icon="Pencil" 
                                    label="Edit" 
                                    :href="route('admin.product-reviews.edit', item.id)" 
                                    class="!text-xs" 
                                />
                                <SecondaryButton 
                                    v-if="$can('delete-product-reviews')" 
                                    :icon="Trash2" 
                                    label="Hapus" 
                                    @click="confirmDelete(item)" 
                                    severity="danger" 
                                    class="!text-xs" 
                                />
                            </div>
                        </div>
                    </template>
                </ResponsiveTable>

                <!-- PAGINATOR -->
                <DataTablePaginator 
                    :totalRecords="reviews.total" 
                    :rows="reviews.per_page" 
                    :first="(reviews.current_page - 1) * reviews.per_page" 
                    @page="onPageChange" 
                />
            </div>
            </div>

        </div>

        <!-- DETAIL REVIEW BOTTOM SHEET / MODAL -->
        <BottomSheet 
            :show="showReviewDetailModal" 
            header="Rincian Ulasan Pelanggan" 
            maxWidth="38rem"
            @close="showReviewDetailModal = false"
        >
            <div v-if="selectedReview" class="p-6 space-y-6">
                <!-- Header Profil Pengulas -->
                <div class="flex items-center justify-between gap-4 pb-4 border-b border-gray-200/90 dark:border-gray-800">
                    <div class="flex items-center gap-3">
                        <div class="w-12 h-12 rounded-full bg-sky-50 text-sky-600 dark:bg-sky-950/50 dark:text-sky-400 border border-sky-200 dark:border-sky-800 flex items-center justify-center text-lg font-black">
                            {{ (selectedReview.reviewer_name || 'U').charAt(0).toUpperCase() }}
                        </div>
                        <div>
                            <h4 class="text-base font-bold text-gray-900 dark:text-white">{{ selectedReview.reviewer_name }}</h4>
                            <p class="text-xs text-gray-500">
                                {{ selectedReview.client ? `Klien Terdaftar: ${selectedReview.client.client_name}` : 'Tamu / Umum (Manual)' }}
                            </p>
                        </div>
                    </div>

                    <div class="text-right">
                        <div class="flex items-center justify-end text-amber-500 gap-0.5">
                            <Star v-for="i in 5" :key="i" class="w-4 h-4" :class="i <= selectedReview.rating ? 'fill-current' : 'text-gray-300 dark:text-gray-700'" />
                        </div>
                        <span class="text-xs font-mono text-gray-400">{{ formatDate(selectedReview.created_at) }}</span>
                    </div>
                </div>

                <!-- Info Produk -->
                <div class="p-3.5 bg-slate-50 dark:bg-slate-800/60 rounded-md border border-slate-200 dark:border-slate-700/60 space-y-1">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-gray-400">Produk Yang Diulas</span>
                    <p class="text-sm font-bold text-gray-900 dark:text-white">
                        {{ selectedReview.product?.product_name || 'Produk tidak diketahui' }}
                    </p>
                </div>

                <!-- Isi Ulasan -->
                <div class="space-y-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Isi Komentar</span>
                    <div class="p-4 rounded-md bg-gray-50 dark:bg-gray-800/40 border border-gray-200 dark:border-gray-700/60 text-sm text-gray-800 dark:text-gray-200 leading-relaxed italic">
                        "{{ selectedReview.comment || 'Tidak ada teks ulasan yang disertakan oleh pelanggan.' }}"
                    </div>
                </div>

                <!-- Foto Lampiran -->
                <div v-if="selectedReview.image_path" class="space-y-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-gray-500">Foto Lampiran Ulasan</span>
                    <div>
                        <button 
                            @click="openImagePreview(selectedReview)" 
                            class="relative block w-40 h-40 rounded-md border border-gray-200 dark:border-gray-700 overflow-hidden group cursor-zoom-in shadow-sm hover:ring-2 hover:ring-sky-500"
                        >
                            <img :src="selectedReview.image_path" alt="Foto Ulasan" class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-200" />
                            <div class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">
                                <ImageIcon class="w-6 h-6 text-white" />
                            </div>
                        </button>
                    </div>
                </div>

                <!-- Visibilitas Toggle Action -->
                <div class="p-4 bg-slate-50/80 dark:bg-slate-800/40 rounded-md border border-slate-200 dark:border-slate-800 flex items-center justify-between gap-4">
                    <div class="space-y-0.5">
                        <p class="text-xs font-bold text-gray-900 dark:text-white">Status Visibilitas Publik</p>
                        <p class="text-[11px] text-gray-500">
                            {{ selectedReview.is_visible ? 'Ulasan saat ini aktif & terlihat oleh publik di katalog.' : 'Ulasan saat ini disembunyikan dari publik.' }}
                        </p>
                    </div>
                    <Badge v-if="selectedReview.is_visible" variant="success">Ditampilkan</Badge>
                    <Badge v-else variant="warning">Disembunyikan</Badge>
                </div>

                <!-- Footer Aksi -->
                <div class="flex items-center justify-end gap-3 pt-4 border-t border-gray-200/90 dark:border-gray-800">
                    <SecondaryButton label="Tutup" @click="showReviewDetailModal = false" />
                    <PrimaryButton 
                        v-if="$can('edit-product-reviews')" 
                        :icon="selectedReview.is_visible ? EyeOff : CheckCircle2" 
                        :label="selectedReview.is_visible ? 'Sembunyikan Ulasan' : 'Tampilkan Ulasan'" 
                        :severity="selectedReview.is_visible ? 'warn' : 'success'" 
                        @click="() => { toggleVisibility(selectedReview); selectedReview.is_visible = !selectedReview.is_visible; }" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- DELETE CONFIRMATION BOTTOM SHEET / MODAL (RULE 7 DESIGN.MD) -->
        <BottomSheet 
            :show="showDeleteModal" 
            header="Konfirmasi Hapus Ulasan" 
            maxWidth="30rem"
            @close="showDeleteModal = false"
        >
            <div class="p-6 space-y-4">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-full bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                        <Trash2 :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">Hapus Ulasan Secara Permanen?</h4>
                        <p class="text-xs text-gray-500">Tindakan ini permanen dan tidak dapat dibatalkan.</p>
                    </div>
                </div>

                <div class="p-3 bg-slate-50 dark:bg-slate-800/60 rounded-md border border-slate-200 dark:border-slate-700/60 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    Ulasan dari <strong class="text-gray-900 dark:text-white">"{{ selectedReview?.reviewer_name }}"</strong> untuk produk <strong class="text-gray-900 dark:text-white">"{{ selectedReview?.product?.product_name }}"</strong> beserta foto lampirannya akan dihapus dari sistem. Rata-rata rating produk akan dihitung ulang secara otomatis.
                </div>

                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" :disabled="isDeleting" @click="showDeleteModal = false" />
                    <PrimaryButton 
                        label="Ya, Hapus Permanen" 
                        severity="danger" 
                        :disabled="isDeleting"
                        :loading="isDeleting"
                        @click="executeDelete" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- IMAGE LIGHTBOX MODAL -->
        <ImageLightboxModal
            :show="showLightboxModal"
            :images="previewImages"
            :title="previewTitle"
            @close="showLightboxModal = false"
        />

    </AuthenticatedLayout>
</template>
