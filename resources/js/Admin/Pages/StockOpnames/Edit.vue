<script setup>
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

import { Save, CheckCircle, Search, Package, AlertCircle, Eye, EyeOff, Calendar, Store, User, Send } from 'lucide-vue-next';

const props = defineProps({
    stockOpname: Object,
    canApprove: Boolean
});

const form = useForm({
    action: 'submit_approval',
    items: props.stockOpname.items.map(i => ({
        opname_item_id: i.opname_item_id,
        product_id: i.product_id,
        name: i.product?.product_name,
        code: i.product?.product_code,
        unit: i.product?.unit?.name || 'Pcs',
        system_qty: i.system_qty,
        physical_qty: i.physical_qty !== null && i.physical_qty !== undefined ? i.physical_qty : '',
    }))
});

const searchQuery = ref('');
const isBlindCount = ref(false);
const showSubmitModal = ref(false);
const showDirectCompleteModal = ref(false);

const filteredProducts = computed(() => {
    if (!searchQuery.value) return form.items;
    const q = searchQuery.value.toLowerCase();
    return form.items.filter(p => p.name?.toLowerCase().includes(q) || p.code?.toLowerCase().includes(q));
});

const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

const prepareItems = () => {
    form.items.forEach(item => {
        if (item.physical_qty === '' || item.physical_qty === null) {
            item.physical_qty = 0;
        }
    });
};

const handleSaveDraft = () => {
    prepareItems();
    form.action = 'save_draft';
    form.put(route('admin.stock-opnames.update', props.stockOpname.opname_id));
};

const openSubmitModal = () => {
    prepareItems();
    showSubmitModal.value = true;
};

const executeSubmitApproval = () => {
    form.action = 'submit_approval';
    form.put(route('admin.stock-opnames.update', props.stockOpname.opname_id), {
        onSuccess: () => {
            showSubmitModal.value = false;
        }
    });
};

const openDirectCompleteModal = () => {
    prepareItems();
    showDirectCompleteModal.value = true;
};

const executeDirectComplete = () => {
    form.action = 'complete';
    form.put(route('admin.stock-opnames.update', props.stockOpname.opname_id), {
        onSuccess: () => {
            showDirectCompleteModal.value = false;
        }
    });
};
</script>

<template>
    <Head :title="`Input Fisik Opname ${stockOpname.opname_number}`" />

    <AuthenticatedLayout>
        <PageHeader title="Lembar Hitung Fisik (Worksheet)" :subtitle="`Dokumen Draft: ${stockOpname.opname_number}`">
            <BackButton :href="route('admin.stock-opnames.index')" label="Kembali" />
        </PageHeader>

        <form @submit.prevent="openSubmitModal" class="pb-24">
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                
                <!-- Sidebar Metadata Draft (lg:col-span-1) -->
                <div class="lg:col-span-1 space-y-4">
                    <CardWrapper class="p-5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-lg">
                        <h3 class="text-[11px] font-bold uppercase tracking-widest text-slate-400 mb-4 border-b border-slate-100 dark:border-slate-800 pb-2">Informasi Draft</h3>
                        
                        <div class="space-y-4 text-xs">
                            <div class="flex items-start gap-3">
                                <Calendar class="text-slate-400 mt-0.5" :size="16" />
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-0.5">Tanggal</p>
                                    <p class="font-semibold text-slate-900 dark:text-white">{{ formatDate(stockOpname.opname_date) }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <Store class="text-slate-400 mt-0.5" :size="16" />
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-0.5">Lokasi Gudang</p>
                                    <p class="font-semibold text-slate-900 dark:text-white">{{ stockOpname.branch?.name || 'Kantor Pusat (HQ)' }}</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-3">
                                <User class="text-slate-400 mt-0.5" :size="16" />
                                <div>
                                    <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-0.5">Dibuat Oleh</p>
                                    <p class="font-semibold text-slate-900 dark:text-white">{{ stockOpname.user?.full_name || 'Sistem' }}</p>
                                </div>
                            </div>
                        </div>
                    </CardWrapper>

                    <div class="p-4 bg-amber-50 dark:bg-amber-950/30 rounded-lg border border-amber-200 dark:border-amber-900/50 flex flex-col gap-2.5">
                        <div class="flex items-center gap-2 text-amber-700 dark:text-amber-400">
                            <AlertCircle :size="16" class="shrink-0" />
                            <h4 class="font-bold text-xs">Status: Stock Freeze Aktif</h4>
                        </div>
                        <p class="text-xs text-amber-800 dark:text-amber-300 leading-relaxed">
                            Mutasi stok barang ini dibekukan sementara. Setelah selesai dihitung, tekan <strong>Ajukan untuk Approval</strong> agar dapat ditinjau oleh Manajer/Admin.
                        </p>
                    </div>
                </div>

                <!-- Table Input Area (lg:col-span-3) -->
                <div class="lg:col-span-3">
                    <CardWrapper class="p-4 sm:p-5">
                        <CardSection title="Input Persediaan Fisik Gudang" :icon="Package">
                            
                            <!-- Toolbar & Search -->
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4 mt-1">
                                <div class="w-full sm:w-72">
                                    <TextInput v-model="searchQuery" :leftIcon="Search" placeholder="Cari SKU atau nama barang..." class="!text-xs" />
                                </div>
                                
                                <button 
                                    type="button" 
                                    @click="isBlindCount = !isBlindCount" 
                                    class="flex items-center gap-2 px-3 py-1.5 text-xs font-bold rounded-md transition-colors border"
                                    :class="isBlindCount 
                                        ? 'bg-sky-50 border-sky-300 text-sky-700 dark:bg-sky-950/40 dark:border-sky-800 dark:text-sky-400' 
                                        : 'bg-slate-100 border-slate-200 text-slate-600 dark:bg-slate-800 dark:border-slate-700 dark:text-slate-300 hover:bg-slate-200'"
                                >
                                    <EyeOff v-if="isBlindCount" :size="14" />
                                    <Eye v-else :size="14" />
                                    {{ isBlindCount ? 'Blind Count: Aktif (Stok Disembunyikan)' : 'Tampilkan Stok Sistem' }}
                                </button>
                            </div>

                            <!-- Physical Count Table -->
                            <div class="overflow-x-auto border border-slate-200 dark:border-slate-800 rounded-md">
                                <table class="w-full text-left text-xs text-slate-600 dark:text-slate-300">
                                    <thead class="text-[11px] uppercase font-bold text-slate-700 bg-slate-100 dark:bg-slate-800 dark:text-slate-300 border-b border-slate-200 dark:border-slate-700">
                                        <tr>
                                            <th class="px-4 py-3">Kode SKU</th>
                                            <th class="px-4 py-3">Nama Produk</th>
                                            <th v-if="!isBlindCount" class="px-4 py-3 text-center w-32 bg-slate-50 dark:bg-slate-800/80">Stok Sistem</th>
                                            <th class="px-4 py-3 text-center w-40">Stok Fisik <span class="text-red-500">*</span></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                        <tr v-for="item in filteredProducts" :key="item.opname_item_id" class="hover:bg-slate-50 dark:hover:bg-slate-850/50 transition-colors">
                                            <td class="px-4 py-3 font-mono text-xs font-bold whitespace-nowrap text-slate-800 dark:text-slate-200">{{ item.code }}</td>
                                            <td class="px-4 py-3 font-semibold text-slate-900 dark:text-slate-100">{{ item.name }}</td>
                                            
                                            <td v-if="!isBlindCount" class="px-4 py-3 text-center bg-slate-50/50 dark:bg-slate-800/30 font-mono font-medium">
                                                {{ item.system_qty }} <span class="text-[10px] text-slate-400 font-sans">{{ item.unit }}</span>
                                            </td>
                                            
                                            <td class="px-4 py-3 text-center">
                                                <input 
                                                    type="number" 
                                                    step="0.01" 
                                                    min="0"
                                                    v-model="item.physical_qty" 
                                                    class="w-full text-center px-2 py-1.5 text-xs font-mono font-bold border rounded-md focus:ring-2 focus:ring-sky-500 outline-none transition-colors"
                                                    :class="[
                                                        item.physical_qty === '' ? 'border-red-300 bg-red-50 dark:bg-red-950/20 dark:border-red-900 text-red-900 dark:text-red-300' : 'border-slate-300 bg-white dark:border-slate-700 dark:bg-slate-900 text-slate-900 dark:text-white',
                                                        !isBlindCount && item.physical_qty !== '' && Number(item.physical_qty) !== Number(item.system_qty) ? '!border-amber-400 !bg-amber-50 !text-amber-800 dark:!bg-amber-950/30 dark:!border-amber-800 dark:!text-amber-300' : ''
                                                    ]"
                                                    placeholder="0"
                                                >
                                            </td>
                                        </tr>
                                        <tr v-if="filteredProducts.length === 0">
                                            <td :colspan="isBlindCount ? 3 : 4" class="px-4 py-8 text-center text-slate-400 italic">Tidak ada barang yang cocok dengan kata kunci pencarian.</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>
            </div>

            <!-- Floating Form Actions Stick Bottom -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Ajukan untuk Approval"
                :cancelHref="route('admin.stock-opnames.index')"
                cancelLabel="Batal"
            >
                <template #prefix>
                    <SecondaryButton 
                        type="button" 
                        @click="handleSaveDraft" 
                        label="Simpan Progress" 
                        :icon="Save" 
                        :disabled="form.processing" 
                        class="w-full sm:w-auto justify-center" 
                    />
                    <PrimaryButton 
                        v-if="canApprove"
                        type="button" 
                        @click="openDirectCompleteModal" 
                        label="Direct Approve & Post" 
                        :icon="CheckCircle" 
                        :disabled="form.processing" 
                        class="w-full sm:w-auto justify-center !bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600" 
                    />
                </template>
            </FloatingFormActions>
        </form>

        <!-- Submit Approval Responsive BottomSheet -->
        <BottomSheet 
            :show="showSubmitModal" 
            header="Konfirmasi Pengajuan Approval" 
            maxWidth="32rem" 
            @close="showSubmitModal = false"
        >
            <div class="space-y-3 text-xs text-slate-600 dark:text-slate-400">
                <div class="flex items-start gap-3 p-3 bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-900/50 rounded-md text-sky-800 dark:text-sky-300">
                    <Send :size="18" class="shrink-0 mt-0.5" />
                    <p>
                        Pengajuan ini akan memperbarui angka hitung fisik dan mengubah status dokumen menjadi <strong>Pending Approval</strong> untuk diverifikasi Manajer.
                    </p>
                </div>
                <p>
                    Stok sistem dan Jurnal Akuntansi belum akan terpotong sampai Manajer memberikan persetujuan (Approve).
                </p>
            </div>

            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showSubmitModal = false" :disabled="form.processing" />
                    <PrimaryButton 
                        label="Kirim Pengajuan" 
                        @click="executeSubmitApproval" 
                        :icon="Send" 
                        :isLoading="form.processing" 
                    />
                </div>
            </template>
        </BottomSheet>

        <!-- Direct Complete Responsive BottomSheet (For Admins/Managers) -->
        <BottomSheet 
            :show="showDirectCompleteModal" 
            header="Direct Approve & Post Jurnal" 
            maxWidth="32rem" 
            @close="showDirectCompleteModal = false"
        >
            <div class="space-y-3 text-xs text-slate-600 dark:text-slate-400">
                <div class="flex items-start gap-3 p-3 bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900/50 rounded-md text-amber-800 dark:text-amber-300">
                    <AlertCircle :size="18" class="shrink-0 mt-0.5" />
                    <p>
                        Sebagai Administrator/Manajer, Anda akan langsung menyetujui, memperbarui stok fisik gudang, dan memposting <strong>Jurnal Akuntansi Persediaan</strong>.
                    </p>
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showDirectCompleteModal = false" :disabled="form.processing" />
                    <PrimaryButton 
                        label="Approve & Post Sekarang" 
                        @click="executeDirectComplete" 
                        :icon="CheckCircle" 
                        :isLoading="form.processing" 
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600" 
                    />
                </div>
            </template>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
