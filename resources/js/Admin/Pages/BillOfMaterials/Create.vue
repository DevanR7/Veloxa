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
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import InputNumber from 'primevue/inputnumber';

import { 
    FileSpreadsheet, 
    Plus, 
    Trash2, 
    Boxes, 
    Layers,
    FileText
} from 'lucide-vue-next';

const props = defineProps({
    products: Array,
    units: Array,
    branches: Array,
});

const toast = useToast();

const form = useForm({
    bom_date: new Date(),
    name: '',
    product_id: null,
    branch_id: null,
    notes: '',
    status: 'draft',
    items: [
        { product_id: null, quantity: 1, unit_id: null }
    ]
});

const isCustomizedName = ref(false);

// Auto-sync Nama Formula BOM saat produk jadi target dipilih atau berganti
watch(() => form.product_id, (newProductId) => {
    if (!newProductId) {
        if (!isCustomizedName.value) {
            form.name = '';
        }
        return;
    }
    const selected = (props.products || []).find(p => p.product_id === newProductId);
    if (selected) {
        // Update instan jika belum dikustomisasi manual, kosong, atau masih berformat default
        if (!isCustomizedName.value || !form.name || form.name.startsWith('Formula BOM - ')) {
            form.name = `Formula BOM - ${selected.product_name}`;
        }
    }
});

const onNameInput = () => {
    // Jika input dikosongkan, reset flag kustomisasi agar kembali auto-sync saat ganti produk
    isCustomizedName.value = form.name.trim().length > 0;
};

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
        { label: 'Semua Cabang (Global)', value: null },
        ...(props.branches || []).map(b => ({ label: b.name, value: b.id }))
    ];
});

const onComponentProductChange = (index) => {
    const prodId = form.items[index].product_id;
    const selected = props.products.find(p => p.product_id === prodId);
    if (selected && selected.unit_id) {
        form.items[index].unit_id = selected.unit_id;
    }
};

const addRow = () => {
    form.items.push({ product_id: null, quantity: 1, unit_id: null });
};

const removeRow = (index) => {
    if (form.items.length <= 1) {
        toast.add({
            severity: 'warn',
            summary: 'Peringatan',
            detail: 'Formula BOM harus memiliki minimal 1 item bahan baku komponen.',
            life: 3000
        });
        return;
    }
    form.items.splice(index, 1);
};

const submit = () => {
    if (!form.product_id) {
        toast.add({
            severity: 'error',
            summary: 'Validasi Gagal',
            detail: 'Silakan pilih produk jadi yang dihasilkan oleh BOM ini.',
            life: 4000
        });
        return;
    }

    if (!form.name.trim()) {
        toast.add({
            severity: 'error',
            summary: 'Validasi Gagal',
            detail: 'Nama formula BOM wajib diisi.',
            life: 4000
        });
        return;
    }

    const invalidItems = form.items.some(item => !item.product_id || !item.quantity || !item.unit_id);
    if (invalidItems) {
        toast.add({
            severity: 'error',
            summary: 'Validasi Gagal',
            detail: 'Mohon lengkapi produk bahan, kuantitas, dan satuan pada seluruh baris komponen.',
            life: 4000
        });
        return;
    }

    const parseDate = (dObj) => {
        if (!dObj) return null;
        const d = new Date(dObj);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    form.transform((data) => ({
        ...data,
        bom_date: parseDate(data.bom_date)
    })).post(route('admin.bill-of-materials.store'), {
        preserveScroll: true
    });
};
</script>

<template>
    <Head title="Buat Bill of Material (BOM) Baru" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Buat Bill of Material (BOM) Baru" 
            subtitle="Tentukan formula komposisi bahan baku yang diperlukan untuk menghasilkan satu satuan produk jadi."
        >
            <BackButton :href="route('admin.bill-of-materials.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-20 w-full space-y-6">
            
            <!-- SECTION 1: INFORMASI UTAMA FORMULA BOM -->
            <CardWrapper>
                <CardSection title="Informasi Utama Formula BOM" :icon="Layers">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        
                        <!-- Tanggal Dokumen -->
                        <div>
                            <DateInput 
                                v-model="form.bom_date" 
                                label="Tanggal Dokumen *" 
                                placeholder="Pilih Tanggal Dokumen..."
                                required 
                                :errorMessage="form.errors.bom_date" 
                            />
                            <p class="text-[11px] text-gray-500 mt-1">Mempengaruhi penomoran dokumen otomatis (contoh: BOM/HQ/YYYY/MM/XXXX).</p>
                        </div>

                        <!-- Cabang / Lokasi Pabrik -->
                        <div>
                            <SelectInput 
                                v-model="form.branch_id" 
                                :options="branchOptions" 
                                label="Cabang / Lokasi Khusus" 
                                placeholder="Pilih Cabang (Opsional)..." 
                                :errorMessage="form.errors.branch_id"
                            />
                            <p class="text-[11px] text-gray-500 mt-1">Pilih cabang jika formula ini spesifik lokasi tertentu, atau biarkan Global.</p>
                        </div>

                        <!-- Produk Jadi Target -->
                        <div class="md:col-span-2">
                            <SelectInput 
                                v-model="form.product_id" 
                                :options="productOptions" 
                                label="Produk Jadi yang Dihasilkan *" 
                                placeholder="Pilih Produk Jadi..." 
                                :errorMessage="form.errors.product_id"
                                filter 
                                required
                            />
                            <p class="text-[11px] text-gray-500 mt-1">Produk hasil akhir yang akan bertambah stoknya saat proses produksi diselesaikan.</p>
                        </div>

                        <!-- Nama BOM -->
                        <div class="md:col-span-2">
                            <TextInput 
                                v-model="form.name" 
                                label="Nama Formula BOM *" 
                                placeholder="Contoh: Formula Standar Sabun Cuci 1L" 
                                required
                                :errorMessage="form.errors.name"
                                @input="onNameInput"
                            />
                            <p class="text-[11px] text-gray-500 mt-1">Otomatis terisi sesuai produk jadi yang dipilih, namun Anda tetap dapat mengubahnya secara manual.</p>
                        </div>



                        <!-- Catatan Instruksi Kerja -->
                        <div class="md:col-span-2">
                            <TextareaInput 
                                v-model="form.notes" 
                                label="Catatan & Instruksi Racikan (Opsional)" 
                                placeholder="Instruksi takaran khusus, urutan pencampuran, atau catatan teknis..." 
                                :rows="3"
                                :errorMessage="form.errors.notes" 
                            />
                        </div>

                    </div>
                </CardSection>
            </CardWrapper>

            <!-- SECTION 2: KOMPONEN BAHAN BAKU (LINES) -->
            <CardWrapper>
                <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex justify-between items-center">
                    <div class="flex items-center gap-2">
                        <Boxes :size="18" class="text-sky-500" />
                        <div>
                            <h3 class="font-bold text-gray-800 dark:text-gray-200 text-sm">Daftar Bahan Baku & Komponen (Raw Materials)</h3>
                            <p class="text-[11px] text-gray-500">Komposisi bahan baku yang dikonsumsi per 1 unit kuantitas produk jadi.</p>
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
                                    <th class="p-3 border-r dark:border-gray-700 w-44 text-center">Kuantitas Pemakaian *</th>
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
                                            v-model="item.quantity" 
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
                                    <label class="text-[10px] text-gray-500 font-bold uppercase tracking-wider block mb-1">Kuantitas *</label>
                                    <InputNumber 
                                        v-model="item.quantity" 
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
                saveLabel="Simpan Draf Formula BOM"
                :cancelHref="route('admin.bill-of-materials.index')"
                cancelLabel="Batal"
            />
        </form>
    </AuthenticatedLayout>
</template>
