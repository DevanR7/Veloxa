<script setup>
import { ref, computed, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import InputNumber from 'primevue/inputnumber';

import { 
    ClipboardList, 
    Plus, 
    Trash2, 
    Boxes, 
    Sparkles,
    FileText 
} from 'lucide-vue-next';

const props = defineProps({
    order: Object,
    boms: Array,
    products: Array,
    branches: Array,
    units: Array,
});

const toast = useToast();

const form = useForm({
    po_number: props.order.po_number || '',
    branch_id: props.order.branch_id || null,
    bill_of_material_id: props.order.bill_of_material_id || null,
    product_id: props.order.product_id || null,
    quantity: Number(props.order.quantity) || 1,
    start_date: props.order.start_date ? new Date(props.order.start_date) : new Date(),
    completion_date: props.order.completion_date ? new Date(props.order.completion_date) : null,
    notes: props.order.notes || '',
    items: props.order.items && props.order.items.length > 0
        ? props.order.items.map(i => ({
            product_id: i.product_id,
            planned_quantity: Number(i.planned_quantity),
            unit_id: i.unit_id
        }))
        : [{ product_id: null, planned_quantity: 1, unit_id: null }]
});

const bomOptions = computed(() => {
    return [
        { label: '-- Tanpa BOM (Formula Manual) --', value: null },
        ...(props.boms || []).map(b => ({
            label: `${b.name} (${b.product?.product_name || 'Produk'})`,
            value: b.id
        }))
    ];
});

const productOptions = computed(() => {
    return (props.products || []).map(p => ({
        label: `[${p.product_code || '-'}] ${p.product_name}`,
        value: p.product_id,
        unit_id: p.unit_id
    }));
});

const unitOptions = computed(() => {
    return (props.units || []).map(u => ({
        label: u.name,
        value: u.unit_id
    }));
});

const branchOptions = computed(() => {
    return [
        { label: 'Kantor Pusat / Gudang Utama (HQ)', value: null },
        ...(props.branches || []).map(b => ({ label: b.name, value: b.id }))
    ];
});

// Auto-fill form when BOM is changed
const onBomChange = () => {
    if (!form.bill_of_material_id) return;
    
    const selectedBom = props.boms.find(b => b.id === form.bill_of_material_id);
    if (selectedBom) {
        form.product_id = selectedBom.product_id;
        if (selectedBom.branch_id) {
            form.branch_id = selectedBom.branch_id;
        }

        recalculateMaterialsFromBom(selectedBom);

        toast.add({
            severity: 'info',
            summary: 'BOM Dimuat',
            detail: `Formula BOM "${selectedBom.name}" diterapkan dengan ${selectedBom.items?.length || 0} bahan baku.`,
            life: 3000
        });
    }
};

const recalculateMaterialsFromBom = (bom) => {
    if (!bom || !bom.items || bom.items.length === 0) return;
    const factor = Number(form.quantity) || 1;
    form.items = bom.items.map(item => ({
        product_id: item.product_id,
        planned_quantity: Number((Number(item.quantity) * factor).toFixed(4)),
        unit_id: item.unit_id
    }));
};

// When target quantity changes and BOM is active, rescale raw materials
watch(() => form.quantity, (newQty) => {
    if (form.bill_of_material_id && newQty > 0) {
        const selectedBom = props.boms.find(b => b.id === form.bill_of_material_id);
        if (selectedBom) {
            recalculateMaterialsFromBom(selectedBom);
        }
    }
});

const onComponentProductChange = (index) => {
    const prodId = form.items[index].product_id;
    const selected = props.products.find(p => p.product_id === prodId);
    if (selected && selected.unit_id) {
        form.items[index].unit_id = selected.unit_id;
    }
};

const addRow = () => {
    form.items.push({ product_id: null, planned_quantity: 1, unit_id: null });
};

const removeRow = (index) => {
    if (form.items.length <= 1) {
        toast.add({
            severity: 'warn',
            summary: 'Peringatan',
            detail: 'Perintah Produksi harus memiliki minimal 1 item bahan baku.',
            life: 3000
        });
        return;
    }
    form.items.splice(index, 1);
};

const parseDate = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    if (isNaN(d.getTime())) return null;
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const submit = () => {
    if (!form.po_number.trim()) {
        toast.add({
            severity: 'error',
            summary: 'Validasi Gagal',
            detail: 'Nomor SPK Produksi wajib diisi.',
            life: 4000
        });
        return;
    }

    if (!form.product_id) {
        toast.add({
            severity: 'error',
            summary: 'Validasi Gagal',
            detail: 'Pilih produk jadi yang akan diproduksi.',
            life: 4000
        });
        return;
    }

    if (!form.quantity || Number(form.quantity) <= 0) {
        toast.add({
            severity: 'error',
            summary: 'Validasi Gagal',
            detail: 'Jumlah kuantitas target produksi harus lebih dari 0.',
            life: 4000
        });
        return;
    }

    const invalidItems = form.items.some(item => !item.product_id || !item.planned_quantity || !item.unit_id);
    if (invalidItems) {
        toast.add({
            severity: 'error',
            summary: 'Validasi Gagal',
            detail: 'Mohon lengkapi bahan baku, kuantitas rencana, dan satuan pada seluruh baris material.',
            life: 4000
        });
        return;
    }

    form.transform((data) => ({
        ...data,
        start_date: parseDate(data.start_date),
        completion_date: parseDate(data.completion_date)
    })).put(route('admin.production-orders.update', props.order.id), {
        preserveScroll: true
    });
};
</script>

<template>
    <Head :title="`Edit SPK: ${order.po_number}`" />

    <AuthenticatedLayout>
        <PageHeader 
            :title="`Edit SPK: ${order.po_number}`" 
            subtitle="Perbarui rincian Surat Perintah Kerja (SPK) produksi manufaktur dan alokasi bahan baku."
        >
            <BackButton :href="route('admin.production-orders.show', order.id)" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-20 w-full space-y-6">
            
            <!-- SECTION 1: INFORMASI UTAMA SPK -->
            <CardWrapper>
                <CardSection title="Informasi Utama Perintah Produksi (SPK)" :icon="FileText">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                        
                        <!-- Nomor PO / SPK -->
                        <div>
                            <TextInput 
                                v-model="form.po_number" 
                                label="Nomor SPK / PO Produksi *" 
                                placeholder="MPO-YYYYMM-XXXX" 
                                required
                                :errorMessage="form.errors.po_number"
                            />
                        </div>

                        <!-- Pilih Formula BOM -->
                        <div class="md:col-span-2">
                            <SelectInput 
                                v-model="form.bill_of_material_id" 
                                :options="bomOptions" 
                                label="Formula Bill of Material (BOM) Referensi" 
                                placeholder="Pilih BOM (Otomatis isi bahan)..." 
                                :errorMessage="form.errors.bill_of_material_id"
                                filter 
                                @update:modelValue="onBomChange"
                            />
                            <p class="text-[11px] text-purple-600 dark:text-purple-400 mt-1 flex items-center gap-1">
                                <Sparkles :size="12" /> Memilih BOM akan otomatis mengisi produk jadi dan mengalkulasi kebutuhan bahan baku.
                            </p>
                        </div>

                        <!-- Produk Jadi Target -->
                        <div class="md:col-span-2">
                            <SelectInput 
                                v-model="form.product_id" 
                                :options="productOptions" 
                                label="Produk Jadi yang Diproduksi *" 
                                placeholder="Pilih Produk Jadi..." 
                                :errorMessage="form.errors.product_id"
                                filter 
                                required
                            />
                        </div>

                        <!-- Kuantitas Target -->
                        <div>
                            <label class="block text-xs font-semibold text-gray-700 dark:text-gray-300 mb-1">
                                Target Kuantitas Produksi *
                            </label>
                            <InputNumber 
                                v-model="form.quantity" 
                                :min="0.0001" 
                                :minFractionDigits="0" 
                                :maxFractionDigits="4" 
                                fluid 
                                required 
                                :pt="{ pcInputText: { root: { class: '!font-bold !text-sky-700 dark:!text-sky-400 !py-2 !text-xs !font-mono' } } }" 
                            />
                            <p v-if="form.errors.quantity" class="text-xs text-rose-500 mt-1">{{ form.errors.quantity }}</p>
                        </div>

                        <!-- Cabang / Pabrik -->
                        <div>
                            <SelectInput 
                                v-model="form.branch_id" 
                                :options="branchOptions" 
                                label="Cabang / Lokasi Pabrik" 
                                placeholder="Pilih Cabang (Opsional)..." 
                                :errorMessage="form.errors.branch_id"
                            />
                        </div>

                        <!-- Tanggal Mulai Produksi -->
                        <div>
                            <DateInput 
                                v-model="form.start_date" 
                                label="Tanggal Mulai Produksi" 
                                :errorMessage="form.errors.start_date"
                            />
                        </div>

                        <!-- Tanggal Selesai Produksi -->
                        <div>
                            <DateInput 
                                v-model="form.completion_date" 
                                label="Target Selesai Produksi" 
                                :errorMessage="form.errors.completion_date"
                            />
                        </div>

                        <!-- Catatan SPK -->
                        <div class="md:col-span-3">
                            <TextareaInput 
                                v-model="form.notes" 
                                label="Instruksi Khusus / Catatan Produksi" 
                                placeholder="Tuliskan catatan kerja, batch number khusus, atau arahan mandor produksi..." 
                                :rows="3"
                                :errorMessage="form.errors.notes" 
                            />
                        </div>

                    </div>
                </CardSection>
            </CardWrapper>

            <!-- SECTION 2: ALOKASI BAHAN BAKU -->
            <CardWrapper>
                <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <Boxes :size="18" class="text-sky-500" />
                        <div>
                            <h3 class="font-bold text-gray-800 dark:text-gray-200 text-sm">Alokasi Kebutuhan Bahan Baku (Raw Material Planning)</h3>
                            <p class="text-[11px] text-gray-500">Rencana pemakaian bahan baku yang akan dikonsumsi dan dipotong dari stok saat proses produksi diselesaikan.</p>
                        </div>
                    </div>
                    <PrimaryButton 
                        type="button" 
                        @click="addRow" 
                        :icon="Plus" 
                        label="Tambah Bahan" 
                        class="!py-1.5 !px-3 text-xs" 
                    />
                </div>

                <ResponsiveTable :items="form.items">
                    <!-- VIEW DESKTOP -->
                    <template #desktop>
                        <table class="w-full text-left text-xs border-collapse">
                            <thead class="text-[11px] uppercase font-bold text-gray-600 dark:text-gray-300 bg-gray-50 dark:bg-gray-800/60 border-b border-gray-200 dark:border-gray-700">
                                <tr>
                                    <th class="p-3 border-r dark:border-gray-700 w-12 text-center">#</th>
                                    <th class="p-3 border-r dark:border-gray-700">Bahan Baku / Komponen *</th>
                                    <th class="p-3 border-r dark:border-gray-700 w-44 text-center">Kuantitas Rencana *</th>
                                    <th class="p-3 border-r dark:border-gray-700 w-44">Satuan *</th>
                                    <th class="p-3 w-14 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-800">
                                <tr v-for="(item, index) in form.items" :key="index" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/30">
                                    <td class="p-3 border-r dark:border-gray-800 text-center font-mono text-gray-500 font-medium">
                                        {{ index + 1 }}
                                    </td>
                                    <td class="p-2 border-r dark:border-gray-800 bg-white dark:bg-gray-900">
                                        <SelectInput 
                                            v-model="item.product_id" 
                                            :options="productOptions" 
                                            placeholder="Pilih Bahan Baku..." 
                                            filter 
                                            required 
                                            @update:modelValue="onComponentProductChange(index)"
                                            class="w-full text-xs" 
                                        />
                                    </td>
                                    <td class="p-2 border-r dark:border-gray-800 bg-white dark:bg-gray-900">
                                        <InputNumber 
                                            v-model="item.planned_quantity" 
                                            :min="0.0001" 
                                            :minFractionDigits="0" 
                                            :maxFractionDigits="4" 
                                            fluid 
                                            required 
                                            :pt="{ pcInputText: { root: { class: '!text-center !font-bold !text-sky-700 dark:!text-sky-400 !py-1.5 !text-xs !font-mono' } } }" 
                                        />
                                    </td>
                                    <td class="p-2 border-r dark:border-gray-800 bg-white dark:bg-gray-900">
                                        <SelectInput 
                                            v-model="item.unit_id" 
                                            :options="unitOptions" 
                                            placeholder="Pilih Satuan..." 
                                            required 
                                            class="w-full text-xs" 
                                        />
                                    </td>
                                    <td class="p-2 text-center bg-white dark:bg-gray-900">
                                        <button 
                                            type="button" 
                                            @click="removeRow(index)" 
                                            :disabled="form.items.length <= 1" 
                                            class="p-1.5 text-rose-500 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-rose-950/30 rounded-md disabled:opacity-30 transition-colors mx-auto block"
                                            title="Hapus Baris"
                                        >
                                            <Trash2 :size="16" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </template>

                    <!-- VIEW MOBILE -->
                    <template #mobile="{ item, index }">
                        <div class="p-4 space-y-3 bg-white dark:bg-gray-900 border-b border-gray-200 dark:border-gray-800">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-gray-700 dark:text-gray-300">Komponen Bahan #{{ index + 1 }}</span>
                                <button 
                                    type="button" 
                                    @click="removeRow(index)" 
                                    :disabled="form.items.length <= 1" 
                                    class="p-1 text-rose-500 hover:text-rose-700 hover:bg-rose-50 dark:hover:bg-rose-950/30 rounded disabled:opacity-30 transition-colors"
                                >
                                    <Trash2 :size="16" />
                                </button>
                            </div>
                            <SelectInput 
                                v-model="item.product_id" 
                                :options="productOptions" 
                                label="Bahan Baku / Komponen *" 
                                placeholder="Pilih Bahan..." 
                                filter 
                                required 
                                @update:modelValue="onComponentProductChange(index)"
                                class="w-full text-xs" 
                            />
                            <div class="grid grid-cols-2 gap-3 items-end">
                                <div>
                                    <label class="text-[10px] text-gray-500 font-bold uppercase tracking-wider block mb-1">Kuantitas Rencana *</label>
                                    <InputNumber 
                                        v-model="item.planned_quantity" 
                                        :min="0.0001" 
                                        :minFractionDigits="0" 
                                        :maxFractionDigits="4" 
                                        fluid 
                                        required 
                                        :pt="{ pcInputText: { root: { class: '!text-center !font-bold !text-sky-700 dark:!text-sky-400 !py-1 !text-xs !font-mono' } } }" 
                                    />
                                </div>
                                <div>
                                    <SelectInput 
                                        v-model="item.unit_id" 
                                        :options="unitOptions" 
                                        label="Satuan *" 
                                        placeholder="Satuan..." 
                                        required 
                                        class="w-full text-xs" 
                                    />
                                </div>
                            </div>
                        </div>
                    </template>
                </ResponsiveTable>
            </CardWrapper>

            <!-- FLOATING ACTIONS BAR -->
            <FloatingFormActions
                :isProcessing="form.processing"
                saveLabel="Perbarui SPK Produksi"
                :cancelHref="route('admin.production-orders.show', order.id)"
                cancelLabel="Batal"
            />
        </form>
    </AuthenticatedLayout>
</template>
