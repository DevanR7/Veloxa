<script setup>
import { watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import InputNumber from 'primevue/inputnumber';

// Lucide
import { 
    Receipt, 
    Info, 
    HelpCircle, 
    ArrowUpRight, 
    ArrowDownRight, 
    ShieldCheck, 
    CheckCircle2, 
    BookOpen 
} from 'lucide-vue-next';

const form = useForm({
    name: '',
    rate: null,
    tax_type: 'ppn',
    is_withholding: false,
    is_active: true,
});

const taxTypes = [
    { value: 'ppn', label: 'PPN (Pajak Pertambahan Nilai)' },
    { value: 'pph_21', label: 'PPh Pasal 21 (Tenaga Kerja / Perorangan)' },
    { value: 'pph_23', label: 'PPh Pasal 23 (Jasa Badan / Modal)' },
    { value: 'pph_4_2', label: 'PPh Pasal 4 ayat 2 (PPh Final)' },
];

// Asistensi otomatis: Jika memilih PPh (Withholding), centang otomatis is_withholding
watch(() => form.tax_type, (newType) => {
    if (newType === 'ppn') {
        form.is_withholding = false;
        if (form.rate === null) form.rate = 12;
    } else if (['pph_21', 'pph_23', 'pph_4_2'].includes(newType)) {
        form.is_withholding = true;
        if (newType === 'pph_23' && form.rate === null) form.rate = 2;
        if (newType === 'pph_4_2' && form.rate === null) form.rate = 10;
    }
});

const submit = () => {
    form.post(route('admin.taxes.store'));
};
</script>

<template>
    <Head title="Tambah Pajak Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Tambah Pajak" subtitle="Buat konfigurasi tarif pajak baru untuk transaksi sistem.">
            <BackButton :href="route('admin.taxes.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start pb-20">
            <!-- Left Column: Form Utama (2 Cols) -->
            <div class="lg:col-span-2 space-y-6">
                <CardWrapper>
                    <CardSection title="Informasi Pajak" :icon="Receipt">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            
                            <TextInput 
                                label="Nama Pajak" 
                                v-model="form.name" 
                                :leftIcon="Receipt"
                                placeholder="Contoh: PPN 12% atau PPh 23 Jasa (2%)" 
                                required
                                :errorMessage="form.errors.name"
                            />
                            
                            <SelectInput
                                label="Jenis Pajak"
                                v-model="form.tax_type"
                                :options="taxTypes"
                                :errorMessage="form.errors.tax_type"
                                :showClear="false"
                                required
                            />

                            <div class="flex flex-col gap-1.5 w-full text-left">
                                <label class="text-xs font-semibold text-gray-700 dark:text-gray-300">
                                    Besaran Tarif (%) <span class="text-red-500">*</span>
                                </label>
                                <InputNumber 
                                    v-model="form.rate" 
                                    inputId="rate" 
                                    suffix=" %" 
                                    mode="decimal" 
                                    :minFractionDigits="0" 
                                    :maxFractionDigits="2" 
                                    placeholder="Contoh: 12" 
                                    fluid
                                    :invalid="!!form.errors.rate"
                                />
                                <small v-if="form.errors.rate" class="text-red-500 flex items-center gap-1 mt-0.5 text-xs">
                                    {{ form.errors.rate }}
                                </small>
                            </div>

                            <div class="md:col-span-2 pt-2 border-t border-gray-150 dark:border-gray-800 flex flex-col gap-4">
                                <div class="p-3.5 rounded-md border" :class="form.is_withholding ? 'bg-amber-50/60 dark:bg-amber-950/20 border-amber-200 dark:border-amber-800/60' : 'bg-gray-50/60 dark:bg-gray-800/40 border-gray-200 dark:border-gray-700'">
                                    <CheckboxInput 
                                        v-model="form.is_withholding" 
                                        id="is_withholding" 
                                        label="Withholding Tax (Pajak Potong Pungut)" 
                                    />
                                    <p class="text-[11.5px] text-gray-600 dark:text-gray-300 mt-1 pl-6 leading-relaxed">
                                        <template v-if="form.is_withholding">
                                            <span class="font-semibold text-amber-700 dark:text-amber-400">Aktif sebagai Pajak Potong Pungut:</span> Nilai pajak ini akan <strong class="font-semibold">mengurangi kas yang ditransfer</strong> dari/ke rekanan. Rekanan melunasi selisihnya dengan memberikan/menerima <strong class="font-semibold">Bukti Potong (Bupot)</strong> resmi.
                                        </template>
                                        <template v-else>
                                            <span class="font-semibold text-skybrand-700 dark:text-skybrand-400">Pajak Reguler (Penambah Beban):</span> Nilai pajak ini akan <strong class="font-semibold">menambah total tagihan</strong> yang wajib dibayar pelanggan (seperti PPN 11%/12%).
                                        </template>
                                    </p>
                                </div>

                                <div>
                                    <CheckboxInput 
                                        label="Aktifkan Tarif Pajak Ini" 
                                        v-model="form.is_active" 
                                        :errorMessage="form.errors.is_active" 
                                    />
                                    <p class="text-[11px] text-gray-500 dark:text-gray-400 mt-0.5 pl-6 leading-relaxed">
                                        Tarif pajak aktif akan langsung dapat dipilih pada pembuatan pesanan (Sales Order), tagihan (Invoice), dan pesanan pembelian (Purchase Order).
                                    </p>
                                </div>
                            </div>

                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- Right Column: Kartu Panduan & Help Center Lengkap (1 Col) -->
            <div class="lg:col-span-1 space-y-4">
                
                <!-- Card 1: Perbedaan Pungut vs Tambah Tagihan -->
                <CardWrapper>
                    <CardSection title="Mekanisme Pajak di ERP" :icon="HelpCircle">
                        <div class="space-y-3 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                            <div class="p-2.5 bg-sky-50/70 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/60 rounded-md">
                                <div class="flex items-center gap-1.5 font-bold text-sky-800 dark:text-sky-300 mb-1">
                                    <ArrowUpRight :size="15" class="text-sky-600 dark:text-sky-400" />
                                    <span>Pajak Reguler (PPN)</span>
                                </div>
                                <p class="text-[11px] leading-relaxed">
                                    <strong>Sifat Menambah:</strong> Tagihan = Subtotal + PPN. Kas yang dibayarkan pembeli bertambah penuh dan disetor perusahaan ke kas negara (e-Faktur).
                                </p>
                            </div>

                            <div class="p-2.5 bg-amber-50/70 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/60 rounded-md">
                                <div class="flex items-center gap-1.5 font-bold text-amber-800 dark:text-amber-300 mb-1">
                                    <ArrowDownRight :size="15" class="text-amber-600 dark:text-amber-400" />
                                    <span>Withholding Tax (PPh Potong Pungut)</span>
                                </div>
                                <p class="text-[11px] leading-relaxed">
                                    <strong>Sifat Memotong:</strong> Kas Diterima/Dibayar = Tagihan - Potongan PPh. Selisih dipotong di muka dan disetor ke negara disertai penerbitan <strong>Bukti Potong (Bupot)</strong>.
                                </p>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Card 2: Panduan 4 Jenis Pajak di Indonesia -->
                <CardWrapper>
                    <CardSection title="Kamus Jenis Pajak" :icon="BookOpen">
                        <div class="space-y-2.5 text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                            <div class="border-b border-gray-150 dark:border-gray-800 pb-2">
                                <span class="font-bold text-skybrand-600 dark:text-skybrand-400 block">1. PPN (Pajak Pertambahan Nilai)</span>
                                <p class="text-[11px] mt-0.5 text-gray-500 dark:text-gray-400">
                                    Tarif umum 11% / 12%. Dikenakan atas penyerahan barang/jasa komersial. <em>Non-withholding</em> (tidak dicentang).
                                </p>
                            </div>

                            <div class="border-b border-gray-150 dark:border-gray-800 pb-2">
                                <span class="font-bold text-amber-600 dark:text-amber-400 block">2. PPh 21 (Tenaga Kerja / Perorangan)</span>
                                <p class="text-[11px] mt-0.5 text-gray-500 dark:text-gray-400">
                                    Dipotong dari pembayaran imbalan jasa ahli, komisi sales lepas, atau upah Wajib Pajak Orang Pribadi. <em>Wajib Withholding</em>.
                                </p>
                            </div>

                            <div class="border-b border-gray-150 dark:border-gray-800 pb-2">
                                <span class="font-bold text-indigo-600 dark:text-indigo-400 block">3. PPh 23 (Jasa Badan & Sewa Alat)</span>
                                <p class="text-[11px] mt-0.5 text-gray-500 dark:text-gray-400">
                                    Tarif umum 2% untuk jasa teknik, manajemen, konsultan; 15% untuk dividen/bunga. Menjadi kredit pajak bagi pihak terpotong.
                                </p>
                            </div>

                            <div>
                                <span class="font-bold text-emerald-600 dark:text-emerald-400 block">4. PPh 4 ayat 2 (PPh Final)</span>
                                <p class="text-[11px] mt-0.5 text-gray-500 dark:text-gray-400">
                                    Pajak rampung seketika (sewa tanah/gedung 10%, jasa konstruksi 1.75%-4%). Tidak dapat dikreditkan di akhir tahun buku.
                                </p>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Card 3: Audit & Kepatuhan Keuangan -->
                <CardWrapper>
                    <div class="p-4 bg-gray-50/60 dark:bg-gray-800/40 rounded-md border border-gray-150 dark:border-gray-800 flex items-start gap-3">
                        <ShieldCheck :size="20" class="text-emerald-600 dark:text-emerald-400 shrink-0 mt-0.5" />
                        <div class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed space-y-1">
                            <span class="font-bold text-gray-800 dark:text-gray-100 block">Jejak Audit Terproteksi</span>
                            <p class="text-[11px]">
                                Tarif yang telah digunakan pada Invoice atau Purchase Order dilindungi sistem dari penghapusan permanen demi mematuhi undang-undang perpajakan.
                            </p>
                        </div>
                    </div>
                </CardWrapper>

            </div>

            <!-- Floating Form Actions Membentang Penuh -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Pajak"
                :cancelHref="route('admin.taxes.index')"
                class="lg:col-span-3 w-full"
            />
        </form>
    </AuthenticatedLayout>
</template>
