<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import StockOpnamesHelp from '@/Admin/Components/UI/HelpPartials/StockOpnamesHelp.vue';

import { ClipboardCheck, Filter, HelpCircle } from 'lucide-vue-next';

const props = defineProps({
    categories: Array,
    brands: Array,
    branches: Array,
    defaultBranchId: [Number, String]
});

const form = useForm({
    branch_id: props.defaultBranchId || null,
    opname_date: new Date(),
    notes: '',
    category_id: null,
    brand_id: null
});

const submit = () => {
    const d = new Date(form.opname_date);
    const yyyy = d.getFullYear();
    const mm = String(d.getMonth() + 1).padStart(2, '0');
    const dd = String(d.getDate()).padStart(2, '0');
    const localDateStr = `${yyyy}-${mm}-${dd}`;

    form.transform((data) => ({
        ...data,
        opname_date: localDateStr
    })).post(route('admin.stock-opnames.store'));
};
</script>

<template>
    <Head title="Mulai Stock Opname" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Mulai Stock Opname Baru" 
            subtitle="Inisiasi dokumen draft, tentukan cakupan barang (Cycle Counting), dan bekukan stok (Stock Freeze)."
        >
            <BackButton :href="route('admin.stock-opnames.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-24">
            <!-- 2-Column Split Layout Sesuai design.md -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 max-w-6xl mx-auto">
                
                <!-- Left Side: Main Form Cards (lg:col-span-2) -->
                <div class="lg:col-span-2 space-y-6">
                    <CardWrapper>
                        <CardSection title="Detail Dokumen Opname" :icon="ClipboardCheck">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <SelectInput 
                                    v-if="branches && branches.length > 0"
                                    label="Lokasi Gudang / Cabang *" 
                                    v-model="form.branch_id" 
                                    :options="branches" 
                                    required
                                    placeholder="Pilih Gudang / Cabang..."
                                    :errorMessage="form.errors.branch_id" 
                                />
                                <DateInput 
                                    label="Tanggal Opname *" 
                                    v-model="form.opname_date" 
                                    required 
                                    :errorMessage="form.errors.opname_date" 
                                />
                                <div class="md:col-span-2">
                                    <TextareaInput 
                                        label="Catatan / Keterangan Auditor" 
                                        v-model="form.notes" 
                                        :rows="3" 
                                        placeholder="Cth: Pengecekan rutin akhir bulan gudang utama..." 
                                        :errorMessage="form.errors.notes" 
                                    />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Filter Area & Cycle Counting" :icon="Filter">
                            <p class="text-xs text-slate-500 dark:text-slate-400 mb-4 leading-relaxed">
                                Anda dapat membatasi opname hanya pada kategori atau merek tertentu (Cycle Counting). Kosongkan kedua filter jika ingin mengopname seluruh barang gudang.
                            </p>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <SelectInput 
                                    label="Kategori Produk (Opsional)" 
                                    v-model="form.category_id" 
                                    :options="[{label: 'Semua Kategori', value: null}, ...categories]" 
                                    :errorMessage="form.errors.category_id"
                                />
                                <SelectInput 
                                    label="Merek / Brand (Opsional)" 
                                    v-model="form.brand_id" 
                                    :options="[{label: 'Semua Merek', value: null}, ...brands]" 
                                    :errorMessage="form.errors.brand_id"
                                />
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <!-- Right Side: Integrated Help Partial Component (lg:col-span-1) -->
                <div class="lg:col-span-1 space-y-6">
                    <CardWrapper class="p-5">
                        <div class="flex items-center gap-2 mb-4 border-b border-slate-100 dark:border-slate-800 pb-2.5">
                            <HelpCircle :size="18" class="text-sky-500 shrink-0" />
                            <h3 class="font-bold text-xs uppercase tracking-wider text-slate-800 dark:text-slate-200">Panduan & Efek Stock Freeze</h3>
                        </div>
                        <StockOpnamesHelp />
                    </CardWrapper>
                </div>
            </div>

            <!-- Sticky Bottom Action Bar (Hanya Simpan Draf & Batal) -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Draf & Bekukan Stok"
                :cancelHref="route('admin.stock-opnames.index')"
                cancelLabel="Batal"
            />
        </form>
    </AuthenticatedLayout>
</template>
