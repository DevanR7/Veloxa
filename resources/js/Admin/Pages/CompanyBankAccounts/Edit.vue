<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

import { 
    Landmark, CreditCard, User, Building2, BookOpen, 
    Settings2, HelpCircle, Info
} from 'lucide-vue-next';

const props = defineProps({
    account: Object,
    assetAccounts: Array,
    branches: Array
});

const branchOptions = [
    { label: '-- Kantor Pusat (HQ) --', value: null },
    ...props.branches
];

const form = useForm({
    branch_id: props.account.branch_id,
    bank_name: props.account.bank_name,
    account_name: props.account.account_name,
    account_number: props.account.account_number,
    chart_of_account_id: props.account.chart_of_account_id,
    is_active: !!props.account.is_active,
    show_in_invoice: !!props.account.show_in_invoice,
    show_in_purchase_order: !!props.account.show_in_purchase_order,
    show_in_pdf: !!props.account.show_in_pdf,
    show_in_client_portal: !!props.account.show_in_client_portal,
    show_in_web: !!props.account.show_in_web,
});

const submit = () => form.put(route('admin.company-bank-accounts.update', props.account.company_bank_account_id));
</script>

<template>
    <Head title="Edit Rekening Bank" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Rekening" subtitle="Perbarui nomor rekening, integrasi akuntansi, atau pengaturan visibilitas.">
            <BackButton :href="route('admin.company-bank-accounts.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-16 space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                
                <!-- KOLOM KIRI: Form Utama (lg:col-span-8) -->
                <div class="lg:col-span-8 space-y-6">
                    <!-- Card 1: Informasi Dasar Bank -->
                    <CardWrapper>
                        <CardSection title="Informasi Rekening Bank" :icon="Landmark">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2">
                                    <TextInput 
                                        label="Nama Bank *" 
                                        v-model="form.bank_name" 
                                        :leftIcon="Landmark"
                                        placeholder="Contoh: BCA, Mandiri, BNI, BRI, Bank Permata..." 
                                        required 
                                        :errorMessage="form.errors.bank_name" 
                                    />
                                </div>

                                <div class="md:col-span-1">
                                    <TextInput 
                                        label="Nomor Rekening *" 
                                        v-model="form.account_number" 
                                        :leftIcon="CreditCard"
                                        placeholder="Ketik nomor rekening bank" 
                                        required
                                        :errorMessage="form.errors.account_number" 
                                    />
                                </div>

                                <div class="md:col-span-1">
                                    <TextInput 
                                        label="Nama Pemilik Rekening (A/N) *" 
                                        v-model="form.account_name" 
                                        :leftIcon="User"
                                        placeholder="Atas nama pemilik rekening" 
                                        required 
                                        :errorMessage="form.errors.account_name" 
                                    />
                                </div>

                                <div class="md:col-span-2">
                                    <SelectInput 
                                        label="Dialokasikan ke Unit / Cabang" 
                                        v-model="form.branch_id" 
                                        :options="branchOptions" 
                                        :errorMessage="form.errors.branch_id" 
                                    />
                                    <p class="text-[11px] text-slate-500 mt-1.5 leading-relaxed">
                                        Pilih <strong>Kantor Pusat (HQ)</strong> agar rekening dapat diakses lintas cabang atau pilih cabang tertentu untuk pembatasan wilayah.
                                    </p>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- Card 2: Integrasi Akuntansi (COA) -->
                    <CardWrapper>
                        <CardSection title="Integrasi Akuntansi & Buku Besar" :icon="BookOpen">
                            <div class="space-y-4">
                                <SelectInput 
                                    label="Akun Buku Besar (COA Aset Kas/Bank) *" 
                                    v-model="form.chart_of_account_id" 
                                    :options="assetAccounts" 
                                    placeholder="Pilih akun aset kas / setara kas..." 
                                    required 
                                    :errorMessage="form.errors.chart_of_account_id" 
                                />

                                <div class="p-3 bg-sky-50 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/60 rounded-md flex items-start gap-2.5 text-xs text-sky-700 dark:text-sky-300">
                                    <Info :size="16" class="shrink-0 mt-0.5 text-sky-600 dark:text-sky-400" />
                                    <div class="leading-relaxed">
                                        Setiap transaksi penerimaan kas, pembayaran faktur, atau transfer internal yang melibatkan rekening ini akan otomatis memposting jurnal double-entry ke akun COA yang dipilih.
                                    </div>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <!-- KOLOM KANAN: Visibilitas & Panduan (lg:col-span-4) -->
                <div class="lg:col-span-4 space-y-6">
                    <!-- Card 3: Visibilitas & Saluran Distribusi -->
                    <CardWrapper>
                        <CardSection title="Visibilitas & Saluran" :icon="Settings2">
                            <div class="space-y-3.5">
                                <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-100 dark:border-slate-800 space-y-1.5">
                                    <CheckboxInput 
                                        label="Status Rekening Aktif" 
                                        v-model="form.is_active" 
                                    />
                                    <p class="text-[11px] text-slate-500 pl-6 leading-relaxed">
                                        Rekening aktif dapat dipilih untuk transaksi operasional harian.
                                    </p>
                                </div>

                                <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-100 dark:border-slate-800 space-y-1.5">
                                    <CheckboxInput 
                                        label="Tampilkan di Invoice Penjualan" 
                                        v-model="form.show_in_invoice" 
                                    />
                                    <p class="text-[11px] text-slate-500 pl-6 leading-relaxed">
                                        Pilihan rekening tujuan pembayaran pada faktur penjualan internal/kasir.
                                    </p>
                                </div>

                                <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-100 dark:border-slate-800 space-y-1.5">
                                    <CheckboxInput 
                                        label="Tampilkan di Purchase Order" 
                                        v-model="form.show_in_purchase_order" 
                                    />
                                    <p class="text-[11px] text-slate-500 pl-6 leading-relaxed">
                                        Pilihan rekening sumber dana saat pembayaran ke pemasok (supplier).
                                    </p>
                                </div>

                                <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-100 dark:border-slate-800 space-y-1.5">
                                    <CheckboxInput 
                                        label="Tampilkan di PDF Ekspor" 
                                        v-model="form.show_in_pdf" 
                                    />
                                    <p class="text-[11px] text-slate-500 pl-6 leading-relaxed">
                                        Nomor rekening tercetak pada lampiran berkas PDF invoice resmi.
                                    </p>
                                </div>

                                <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-100 dark:border-slate-800 space-y-1.5">
                                    <CheckboxInput 
                                        label="Tampilkan di Portal Klien (B2B)" 
                                        v-model="form.show_in_client_portal" 
                                    />
                                    <p class="text-[11px] text-slate-500 pl-6 leading-relaxed">
                                        Dapat dilihat oleh pelanggan terdaftar di Portal Klien B2B.
                                    </p>
                                </div>

                                <div class="p-3 bg-sky-50/50 dark:bg-sky-950/20 rounded-md border border-sky-200/80 dark:border-sky-800/60 space-y-1.5">
                                    <CheckboxInput 
                                        label="Tersedia di Web / Marketplace" 
                                        v-model="form.show_in_web" 
                                    />
                                    <p class="text-[11px] text-sky-700 dark:text-sky-300 pl-6 leading-relaxed">
                                        Ditampilkan sebagai rekening penerimaan transfer bank saat checkout pesanan di katalog website/marketplace publik.
                                    </p>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- Card 4: Panduan Rekening Bank -->
                    <CardWrapper>
                        <CardSection title="Panduan Rekening Bank" :icon="HelpCircle">
                            <div class="space-y-3 text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                                <div class="p-2.5 bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-800 rounded-md">
                                    <strong class="text-slate-800 dark:text-slate-200 block mb-0.5">Pemisahan Kanal B2B vs Retail</strong>
                                    Aktifkan kanal Web/Marketplace hanya pada rekening yang disiapkan menerima pembayaran e-commerce/retail publik.
                                </div>

                                <div class="p-2.5 bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-800 rounded-md">
                                    <strong class="text-slate-800 dark:text-slate-200 block mb-0.5">Rekonsiliasi Bank</strong>
                                    Mutasi pada rekening ini akan otomatis masuk ke daftar antrean rekonsiliasi bank untuk pencocokan rekening koran.
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

            </div>

            <!-- Floating Form Actions (Standar design.md) -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan"
                :cancelHref="route('admin.company-bank-accounts.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>

