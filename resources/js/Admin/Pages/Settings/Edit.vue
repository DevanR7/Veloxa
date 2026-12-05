<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';

import { 
    Save, 
    Building, 
    FileText, 
    BookOpen, 
    User, 
    Mail, 
    Phone, 
    FileBadge, 
    MapPin, 
    Layers, 
    Globe, 
    Package, 
    ShoppingCart, 
    Boxes, 
    Wallet, 
    Info,
    Image as ImageIcon
} from 'lucide-vue-next';

const props = defineProps({
    settings: {
        type: Object,
        default: () => ({})
    },
    allAccounts: {
        type: Array,
        default: () => []
    }
});

const form = useForm({
    // Profil Perusahaan
    company_name: props.settings.company_name || '',
    company_owner: props.settings.company_owner || '',
    company_email: props.settings.company_email || '',
    company_phone: props.settings.company_phone || '',
    company_npwp: props.settings.company_npwp || '',
    company_address: props.settings.company_address || '',
    company_city_province: props.settings.company_city_province || '',
    
    // Sistem & Format Dokumen
    system_version: props.settings.system_version || '1.0.0',
    hq_code_alias: props.settings.hq_code_alias || 'HQ',
    default_invoice_document_title: props.settings.default_invoice_document_title || 'INVOICE',

    // Prefiks Penjualan & Distribusi
    prefix_invoice: props.settings.prefix_invoice || 'INV',
    prefix_so: props.settings.prefix_so || 'SO',
    prefix_sq: props.settings.prefix_sq || 'SQ',
    prefix_do: props.settings.prefix_do || 'SJ',
    prefix_sr: props.settings.prefix_sr || 'SR',
    prefix_receipt: props.settings.prefix_receipt || 'RCP',
    prefix_bulk_sls: props.settings.prefix_bulk_sls || 'BIP',
    prefix_ocr: props.settings.prefix_ocr || 'OCR',
    prefix_iadj: props.settings.prefix_iadj || 'ADJ-INV',

    // Prefiks Pembelian & Pengadaan
    prefix_po: props.settings.prefix_po || 'PO',
    prefix_pr: props.settings.prefix_pr || 'PR',
    prefix_grn: props.settings.prefix_grn || 'GRN',
    prefix_receipt_po: props.settings.prefix_receipt_po || 'PPO',
    prefix_bulk_po: props.settings.prefix_bulk_po || 'BPP',
    prefix_padj: props.settings.prefix_padj || 'ADJ-PO',

    // Prefiks Gudang, Manufaktur & Proyek
    prefix_stf: props.settings.prefix_stf || 'STF',
    prefix_sop: props.settings.prefix_sop || 'SOP',
    prefix_itf: props.settings.prefix_itf || 'ITF',
    prefix_bom: props.settings.prefix_bom || 'BOM',
    prefix_mpo: props.settings.prefix_mpo || 'MPO',
    prefix_prj: props.settings.prefix_prj || 'PRJ',
    prefix_pmu: props.settings.prefix_pmu || 'PMU',

    // Prefiks Keuangan, Akuntansi & SDM
    prefix_exp: props.settings.prefix_exp || 'EXP',
    prefix_loan: props.settings.prefix_loan || 'LOAN',
    prefix_lpay: props.settings.prefix_lpay || 'LPAY',
    prefix_eq: props.settings.prefix_eq || 'EQ',
    prefix_rec: props.settings.prefix_rec || 'REC',
    prefix_jum: props.settings.prefix_jum || 'JUM',
    prefix_fa: props.settings.prefix_fa || 'FA',
    prefix_reim: props.settings.prefix_reim || 'REIM',
    prefix_ctr: props.settings.prefix_ctr || 'CTR',
    prefix_pay: props.settings.prefix_pay || 'PAY',
    prefix_lrq: props.settings.prefix_lrq || 'LRQ',
    prefix_otr: props.settings.prefix_otr || 'OTR',

    // Pemetaan Akun Default (COA)
    acct_default_ar: props.settings.acct_default_ar ? String(props.settings.acct_default_ar) : null,
    acct_default_ap: props.settings.acct_default_ap ? String(props.settings.acct_default_ap) : null,
    acct_default_inventory: props.settings.acct_default_inventory ? String(props.settings.acct_default_inventory) : null,
    acct_default_sales_revenue: props.settings.acct_default_sales_revenue ? String(props.settings.acct_default_sales_revenue) : null,
    acct_default_cogs: props.settings.acct_default_cogs ? String(props.settings.acct_default_cogs) : null,
    acct_default_invoice_return: props.settings.acct_default_invoice_return ? String(props.settings.acct_default_invoice_return) : null,
    acct_default_purchase_return: props.settings.acct_default_purchase_return ? String(props.settings.acct_default_purchase_return) : null,
    acct_default_client_deposit: props.settings.acct_default_client_deposit ? String(props.settings.acct_default_client_deposit) : null,
    acct_default_supplier_deposit: props.settings.acct_default_supplier_deposit ? String(props.settings.acct_default_supplier_deposit) : null,
    acct_default_gateway: props.settings.acct_default_gateway ? String(props.settings.acct_default_gateway) : null,
    acct_default_inventory_adjustment: props.settings.acct_default_inventory_adjustment ? String(props.settings.acct_default_inventory_adjustment) : null,
    acct_default_retained_earnings: props.settings.acct_default_retained_earnings ? String(props.settings.acct_default_retained_earnings) : null,
    acct_default_rounding_difference: props.settings.acct_default_rounding_difference ? String(props.settings.acct_default_rounding_difference) : null,
    acct_default_vat_in: props.settings.acct_default_vat_in ? String(props.settings.acct_default_vat_in) : null,
    acct_default_vat_out: props.settings.acct_default_vat_out ? String(props.settings.acct_default_vat_out) : null,
    acct_default_other_income: props.settings.acct_default_other_income ? String(props.settings.acct_default_other_income) : null,
    acct_default_asset_disposal_gain_loss: props.settings.acct_default_asset_disposal_gain_loss ? String(props.settings.acct_default_asset_disposal_gain_loss) : null,
    acct_default_forex_gain_loss: props.settings.acct_default_forex_gain_loss ? String(props.settings.acct_default_forex_gain_loss) : null,
    acct_default_salary_expense: props.settings.acct_default_salary_expense ? String(props.settings.acct_default_salary_expense) : null,
    acct_default_salary_payable: props.settings.acct_default_salary_payable ? String(props.settings.acct_default_salary_payable) : null,
    acct_default_reimbursement_payable: props.settings.acct_default_reimbursement_payable ? String(props.settings.acct_default_reimbursement_payable) : null,

    // Aset Visual & Branding Perusahaan
    company_logo_icon: null,
    company_logo_full: null,
    remove_company_logo_icon: false,
    remove_company_logo_full: false,
});

const handleRemoveLogoIcon = () => {
    form.company_logo_icon = null;
    form.remove_company_logo_icon = true;
};

const handleRemoveLogoFull = () => {
    form.company_logo_full = null;
    form.remove_company_logo_full = true;
};

const submit = () => {
    form.post(route('admin.settings.update'), {
        forceFormData: true,
        preserveScroll: true
    });
};
</script>

<template>
    <Head title="Edit Konfigurasi Sistem" />

    <AuthenticatedLayout>
        <PageHeader 
            title="Edit Konfigurasi Sistem" 
            subtitle="Perbarui profil resmi badan usaha, format penomoran dokumen otomatis, dan integrasi pemetaan akun akuntansi ERP."
        >
            <BackButton :href="route('admin.settings.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-10">
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
                
                <!-- KOLOM KIRI: Profil Perusahaan & Format Dokumen -->
                <div class="space-y-6">
                    
                    <!-- KARTU 1: PROFIL RESMI PERUSAHAAN -->
                    <CardWrapper>
                        <CardSection title="Profil Resmi Perusahaan" :icon="Building">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <TextInput 
                                    label="Nama Perusahaan" 
                                    v-model="form.company_name" 
                                    required 
                                    leftIcon="Building"
                                    placeholder="Contoh: PT Trois Dinamika Sentosa"
                                    :errorMessage="form.errors.company_name" 
                                    class="sm:col-span-2" 
                                />
                                <TextInput 
                                    label="Pemilik / Direktur Utama" 
                                    v-model="form.company_owner" 
                                    required 
                                    leftIcon="User"
                                    placeholder="Nama pimpinan / owner"
                                    :errorMessage="form.errors.company_owner" 
                                />
                                <TextInput 
                                    label="Email Resmi Perusahaan" 
                                    type="email" 
                                    v-model="form.company_email" 
                                    leftIcon="Mail"
                                    placeholder="info@perusahaan.com"
                                    :errorMessage="form.errors.company_email" 
                                />
                                <TextInput 
                                    label="Nomor Telepon Kantor" 
                                    v-model="form.company_phone" 
                                    leftIcon="Phone"
                                    placeholder="021-xxxx / 081-xxxx" 
                                    :errorMessage="form.errors.company_phone" 
                                />
                                <TextInput 
                                    label="Nomor Pokok Wajib Pajak (NPWP)" 
                                    v-model="form.company_npwp" 
                                    leftIcon="FileBadge"
                                    placeholder="00.000.000.0-000.000" 
                                    :errorMessage="form.errors.company_npwp" 
                                />
                                <TextInput 
                                    label="Kota & Provinsi" 
                                    v-model="form.company_city_province" 
                                    leftIcon="MapPin"
                                    placeholder="Contoh: Semarang, Jawa Tengah" 
                                    class="sm:col-span-2" 
                                    :errorMessage="form.errors.company_city_province" 
                                />
                                <TextareaInput 
                                    label="Alamat Fisik Lengkap" 
                                    v-model="form.company_address" 
                                    placeholder="Jalan, gedung, nomor, kecamatan, kode pos"
                                    :rows="3" 
                                    class="sm:col-span-2" 
                                    :errorMessage="form.errors.company_address" 
                                />
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- KARTU 1B: ASET VISUAL & LOGO PERUSAHAAN (DUAL-MODE) -->
                    <CardWrapper>
                        <CardSection title="Aset Visual & Logo Perusahaan" :icon="ImageIcon">
                            <div class="space-y-5">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                                    
                                    <!-- Slot 1: Logo Icon (1:1 Bujur Sangkar) -->
                                    <div class="space-y-2">
                                        <div class="flex items-center justify-between">
                                            <label class="text-xs font-bold text-gray-700 dark:text-gray-300">
                                                Logo Simbol / Icon (1:1)
                                            </label>
                                            <span 
                                                v-if="props.settings.company_logo_icon_url && !form.remove_company_logo_icon" 
                                                class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400"
                                            >
                                                Kustom Tersimpan
                                            </span>
                                        </div>

                                        <ImageCropperInput 
                                            v-model="form.company_logo_icon"
                                            :currentImageUrl="props.settings.company_logo_icon_url"
                                            label="Pilih Logo Icon (1:1)"
                                            :errorMessage="form.errors.company_logo_icon"
                                            shape="square"
                                            :cropperAspectRatio="1"
                                            previewContainerClass="w-full h-36 bg-slate-900/90 rounded-lg p-3 flex items-center justify-center border border-slate-700/80"
                                            previewObjectFit="contain"
                                            outputFormat="png"
                                            @remove="handleRemoveLogoIcon"
                                        />

                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-tight">
                                            Rasio 1:1. Digunakan untuk favicon tab browser, avatar sistem, dan sidebar saat mengecil. Disarankan PNG transparan.
                                        </p>
                                    </div>

                                    <!-- Slot 2: Logo Utama (Horizontal / Landscape) -->
                                    <div class="space-y-2">
                                        <div class="flex items-center justify-between">
                                            <label class="text-xs font-bold text-gray-700 dark:text-gray-300">
                                                Logo Utama (Horizontal)
                                            </label>
                                            <span 
                                                v-if="props.settings.company_logo_full_url && !form.remove_company_logo_full" 
                                                class="text-[10px] font-semibold text-emerald-600 dark:text-emerald-400"
                                            >
                                                Kustom Tersimpan
                                            </span>
                                        </div>

                                        <ImageCropperInput 
                                            v-model="form.company_logo_full"
                                            :currentImageUrl="props.settings.company_logo_full_url"
                                            label="Pilih Logo Utama (Horizontal)"
                                            :errorMessage="form.errors.company_logo_full"
                                            shape="square"
                                            :cropperAspectRatio="NaN"
                                            previewContainerClass="w-full h-36 bg-slate-900/90 rounded-lg p-3 flex items-center justify-center border border-slate-700/80"
                                            previewObjectFit="contain"
                                            outputFormat="png"
                                            @remove="handleRemoveLogoFull"
                                        />

                                        <p class="text-[11px] text-gray-500 dark:text-gray-400 leading-tight">
                                            Rasio memanjang (horizontal). Digunakan untuk banner halaman login, header/footer web publik, kop faktur & email.
                                        </p>
                                    </div>
                                </div>

                                <!-- Notifikasi Pengaman Smart Fallback -->
                                <div class="p-2.5 rounded-md bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/50 flex items-start gap-2 text-xs text-sky-800 dark:text-sky-300">
                                    <Info :size="15" class="shrink-0 mt-0.5 text-sky-600 dark:text-sky-400" />
                                    <p class="leading-relaxed">
                                        <strong>Proteksi Smart Fallback:</strong> Jika Anda belum mengunggah logo kustom atau menekan tombol hapus, sistem akan otomatis mengembalikan logo ke aset standar bawaan TDS.
                                    </p>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- KARTU 2: FORMAT DOKUMEN & PENOMORAN (PREFIX) -->
                    <CardWrapper>
                        <CardSection title="Parameter Sistem & Penomoran Dokumen" :icon="FileText">
                            
                            <!-- Pengaturan Umum Dokumen -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pb-5 border-b border-gray-150 dark:border-gray-800">
                                <TextInput 
                                    label="Versi Sistem" 
                                    v-model="form.system_version" 
                                    leftIcon="Layers"
                                    placeholder="Contoh: 2.5.8"
                                    helpText="Label versi antarmuka dan laporan" 
                                    :errorMessage="form.errors.system_version" 
                                />
                                <TextInput 
                                    label="Alias Kode Kantor Pusat (HQ)" 
                                    v-model="form.hq_code_alias" 
                                    leftIcon="Globe"
                                    placeholder="Contoh: HQ" 
                                    helpText="Digunakan pada pembeda cabang"
                                    :errorMessage="form.errors.hq_code_alias" 
                                />
                                <TextInput 
                                    label="Judul Default Dokumen Penagihan" 
                                    v-model="form.default_invoice_document_title" 
                                    leftIcon="FileText"
                                    placeholder="Contoh: INVOICE / NOTA PENJUALAN" 
                                    helpText="Judul cetak default dokumen invoice klien" 
                                    class="sm:col-span-2" 
                                    :errorMessage="form.errors.default_invoice_document_title" 
                                />
                            </div>

                            <!-- Cluster 1: Penjualan & Distribusi -->
                            <div class="pt-5 space-y-3">
                                <div class="flex items-center gap-2">
                                    <Package :size="16" class="text-skybrand-500" />
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                        Prefix Penjualan & Distribusi
                                    </h4>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <TextInput label="Invoice" v-model="form.prefix_invoice" placeholder="INV" :errorMessage="form.errors.prefix_invoice" />
                                    <TextInput label="Sales Order (SO)" v-model="form.prefix_so" placeholder="SO" :errorMessage="form.errors.prefix_so" />
                                    <TextInput label="Quotation (SQ)" v-model="form.prefix_sq" placeholder="SQ" :errorMessage="form.errors.prefix_sq" />
                                    <TextInput label="Surat Jalan (DO)" v-model="form.prefix_do" placeholder="SJ" :errorMessage="form.errors.prefix_do" />
                                    <TextInput label="Sales Return" v-model="form.prefix_sr" placeholder="SR" :errorMessage="form.errors.prefix_sr" />
                                    <TextInput label="Kwitansi (Receipt)" v-model="form.prefix_receipt" placeholder="RCP" :errorMessage="form.errors.prefix_receipt" />
                                    <TextInput label="Bulk Sales Pay" v-model="form.prefix_bulk_sls" placeholder="BIP" :errorMessage="form.errors.prefix_bulk_sls" />
                                    <TextInput label="Order Change Req" v-model="form.prefix_ocr" placeholder="OCR" :errorMessage="form.errors.prefix_ocr" />
                                    <TextInput label="Invoice Adjust." v-model="form.prefix_iadj" placeholder="ADJ-INV" :errorMessage="form.errors.prefix_iadj" />
                                </div>
                            </div>

                            <!-- Cluster 2: Pembelian & Pengadaan -->
                            <div class="pt-5 border-t border-gray-150 dark:border-gray-800 space-y-3">
                                <div class="flex items-center gap-2">
                                    <ShoppingCart :size="16" class="text-amber-500" />
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                        Prefix Pembelian & Pengadaan
                                    </h4>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <TextInput label="Purchase Order" v-model="form.prefix_po" placeholder="PO" :errorMessage="form.errors.prefix_po" />
                                    <TextInput label="Purchase Req." v-model="form.prefix_pr" placeholder="PR" :errorMessage="form.errors.prefix_pr" />
                                    <TextInput label="Penerimaan (GRN)" v-model="form.prefix_grn" placeholder="GRN" :errorMessage="form.errors.prefix_grn" />
                                    <TextInput label="PO Payment" v-model="form.prefix_receipt_po" placeholder="PPO" :errorMessage="form.errors.prefix_receipt_po" />
                                    <TextInput label="Bulk PO Payment" v-model="form.prefix_bulk_po" placeholder="BPP" :errorMessage="form.errors.prefix_bulk_po" />
                                    <TextInput label="PO Adjustment" v-model="form.prefix_padj" placeholder="ADJ-PO" :errorMessage="form.errors.prefix_padj" />
                                </div>
                            </div>

                            <!-- Cluster 3: Gudang, Manufaktur & Proyek -->
                            <div class="pt-5 border-t border-gray-150 dark:border-gray-800 space-y-3">
                                <div class="flex items-center gap-2">
                                    <Boxes :size="16" class="text-indigo-500" />
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                        Prefix Inventori, Manufaktur & Proyek
                                    </h4>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <TextInput label="Stock Transfer" v-model="form.prefix_stf" placeholder="STF" :errorMessage="form.errors.prefix_stf" />
                                    <TextInput label="Stock Opname" v-model="form.prefix_sop" placeholder="SOP" :errorMessage="form.errors.prefix_sop" />
                                    <TextInput label="Internal Transfer" v-model="form.prefix_itf" placeholder="ITF" :errorMessage="form.errors.prefix_itf" />
                                    <TextInput label="Bill of Material" v-model="form.prefix_bom" placeholder="BOM" :errorMessage="form.errors.prefix_bom" />
                                    <TextInput label="Prod. Order" v-model="form.prefix_mpo" placeholder="MPO" :errorMessage="form.errors.prefix_mpo" />
                                    <TextInput label="Project" v-model="form.prefix_prj" placeholder="PRJ" :errorMessage="form.errors.prefix_prj" />
                                    <TextInput label="Proj. Material Use" v-model="form.prefix_pmu" placeholder="PMU" :errorMessage="form.errors.prefix_pmu" />
                                </div>
                            </div>

                            <!-- Cluster 4: Keuangan, Akuntansi & SDM -->
                            <div class="pt-5 border-t border-gray-150 dark:border-gray-800 space-y-3">
                                <div class="flex items-center gap-2">
                                    <Wallet :size="16" class="text-emerald-500" />
                                    <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                        Prefix Keuangan, Akuntansi & SDM
                                    </h4>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <TextInput label="Expense" v-model="form.prefix_exp" placeholder="EXP" :errorMessage="form.errors.prefix_exp" />
                                    <TextInput label="Loan" v-model="form.prefix_loan" placeholder="LOAN" :errorMessage="form.errors.prefix_loan" />
                                    <TextInput label="Loan Payment" v-model="form.prefix_lpay" placeholder="LPAY" :errorMessage="form.errors.prefix_lpay" />
                                    <TextInput label="Equity Trans." v-model="form.prefix_eq" placeholder="EQ" :errorMessage="form.errors.prefix_eq" />
                                    <TextInput label="Bank Reconcile" v-model="form.prefix_rec" placeholder="REC" :errorMessage="form.errors.prefix_rec" />
                                    <TextInput label="Manual Journal" v-model="form.prefix_jum" placeholder="JUM" :errorMessage="form.errors.prefix_jum" />
                                    <TextInput label="Fixed Asset" v-model="form.prefix_fa" placeholder="FA" :errorMessage="form.errors.prefix_fa" />
                                    <TextInput label="Reimbursement" v-model="form.prefix_reim" placeholder="REIM" :errorMessage="form.errors.prefix_reim" />
                                    <TextInput label="Kontrak Kerja" v-model="form.prefix_ctr" placeholder="CTR" :errorMessage="form.errors.prefix_ctr" />
                                    <TextInput label="Payroll" v-model="form.prefix_pay" placeholder="PAY" :errorMessage="form.errors.prefix_pay" />
                                    <TextInput label="Cuti (Leave)" v-model="form.prefix_lrq" placeholder="LRQ" :errorMessage="form.errors.prefix_lrq" />
                                    <TextInput label="Lembur (Overtime)" v-model="form.prefix_otr" placeholder="OTR" :errorMessage="form.errors.prefix_otr" />
                                </div>
                            </div>

                        </CardSection>
                    </CardWrapper>
                </div>

                <!-- KOLOM KANAN: Pemetaan Akun Default (COA) -->
                <div class="space-y-6">
                    <CardWrapper>
                        <CardSection title="Pemetaan Akun Default (COA Auto-Journal)" :icon="BookOpen">
                            
                            <!-- Callout info auto-journal -->
                            <div class="p-3.5 bg-indigo-50 border border-indigo-100 rounded-lg mb-6 dark:bg-indigo-950/30 dark:border-indigo-900/50 flex items-start gap-2.5">
                                <Info :size="18" class="text-indigo-600 dark:text-indigo-400 shrink-0 mt-0.5" />
                                <p class="text-xs text-indigo-700 dark:text-indigo-300 leading-relaxed">
                                    Sistem ERP akan melakukan penjurnalan otomatis (*Auto-Journaling*) berdasarkan akun yang dipilih di bawah ini. Anda dapat mengosongkan jika belum ingin diintegrasikan.
                                </p>
                            </div>

                            <div class="space-y-6">
                                <!-- CLUSTER 1: TRANSAKSI UTAMA OPERASIONAL -->
                                <div class="space-y-3.5">
                                    <div class="pb-1 border-b border-gray-150 dark:border-gray-800">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                            1. Akun Transaksi Utama Operasional
                                        </h4>
                                        <p class="text-[11px] text-gray-500">Acuan mutasi piutang, hutang dagang, persediaan, penjualan, dan HPP</p>
                                    </div>
                                    <SelectInput 
                                        label="Akun Piutang Usaha (AR)" 
                                        v-model="form.acct_default_ar" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun piutang usaha..." 
                                        :errorMessage="form.errors.acct_default_ar" 
                                    />
                                    <SelectInput 
                                        label="Akun Hutang Usaha (AP)" 
                                        v-model="form.acct_default_ap" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun hutang usaha..." 
                                        :errorMessage="form.errors.acct_default_ap" 
                                    />
                                    <SelectInput 
                                        label="Akun Persediaan Barang (Inventory)" 
                                        v-model="form.acct_default_inventory" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun aset persediaan..." 
                                        :errorMessage="form.errors.acct_default_inventory" 
                                    />
                                    <SelectInput 
                                        label="Akun Pendapatan Penjualan" 
                                        v-model="form.acct_default_sales_revenue" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun omset penjualan..." 
                                        :errorMessage="form.errors.acct_default_sales_revenue" 
                                    />
                                    <SelectInput 
                                        label="Akun Harga Pokok Penjualan (HPP / COGS)" 
                                        v-model="form.acct_default_cogs" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun beban pokok..." 
                                        :errorMessage="form.errors.acct_default_cogs" 
                                    />
                                </div>

                                <!-- CLUSTER 2: RETUR & TITIPAN / UANG MUKA -->
                                <div class="space-y-3.5 pt-4 border-t border-gray-150 dark:border-gray-800">
                                    <div class="pb-1 border-b border-gray-150 dark:border-gray-800">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                            2. Retur & Uang Muka (Deposit)
                                        </h4>
                                        <p class="text-[11px] text-gray-500">Penampungan transaksi retur jual/beli dan kelebihan bayar/deposit</p>
                                    </div>
                                    <SelectInput 
                                        label="Akun Retur Penjualan" 
                                        v-model="form.acct_default_invoice_return" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun retur penjualan..." 
                                        :errorMessage="form.errors.acct_default_invoice_return" 
                                    />
                                    <SelectInput 
                                        label="Akun Retur Pembelian" 
                                        v-model="form.acct_default_purchase_return" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun retur pembelian..." 
                                        :errorMessage="form.errors.acct_default_purchase_return" 
                                    />
                                    <SelectInput 
                                        label="Akun Titipan Klien (Uang Muka Penjualan)" 
                                        v-model="form.acct_default_client_deposit" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun kewajiban deposit klien..." 
                                        :errorMessage="form.errors.acct_default_client_deposit" 
                                    />
                                    <SelectInput 
                                        label="Akun Uang Muka Supplier" 
                                        v-model="form.acct_default_supplier_deposit" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun deposit supplier..." 
                                        :errorMessage="form.errors.acct_default_supplier_deposit" 
                                    />
                                </div>

                                <!-- CLUSTER 3: PAJAK & PENYESUAIAN -->
                                <div class="space-y-3.5 pt-4 border-t border-gray-150 dark:border-gray-800">
                                    <div class="pb-1 border-b border-gray-150 dark:border-gray-800">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                            3. Pajak (PPN PKP) & Penyesuaian
                                        </h4>
                                        <p class="text-[11px] text-gray-500">Pajak faktur standar PKP, selisih stock opname, dan kliring gateway</p>
                                    </div>
                                    <SelectInput 
                                        label="Akun PPN Masukan (VAT In - Standar PKP)" 
                                        v-model="form.acct_default_vat_in" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun PPN Masukan..." 
                                        :errorMessage="form.errors.acct_default_vat_in" 
                                    />
                                    <SelectInput 
                                        label="Akun PPN Keluaran (VAT Out - Standar PKP)" 
                                        v-model="form.acct_default_vat_out" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun PPN Keluaran..." 
                                        :errorMessage="form.errors.acct_default_vat_out" 
                                    />
                                    <SelectInput 
                                        label="Akun Penyesuaian Persediaan (Inventory Adj.)" 
                                        v-model="form.acct_default_inventory_adjustment" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun selisih opname persediaan..." 
                                        :errorMessage="form.errors.acct_default_inventory_adjustment" 
                                    />
                                    <SelectInput 
                                        label="Akun Titipan Payment Gateway (Midtrans/Moota)" 
                                        v-model="form.acct_default_gateway" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun kliring payment gateway..." 
                                        :errorMessage="form.errors.acct_default_gateway" 
                                    />
                                </div>

                                <!-- CLUSTER 4: EKUITAS, PENGGAJIAN & SELISIH KURS -->
                                <div class="space-y-3.5 pt-4 border-t border-gray-150 dark:border-gray-800">
                                    <div class="pb-1 border-b border-gray-150 dark:border-gray-800">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-gray-700 dark:text-gray-300">
                                            4. Ekuitas, Penggajian & Lain-lain
                                        </h4>
                                        <p class="text-[11px] text-gray-500">Laba ditahan, pembulatan faktur, penggajian, dan rugi laba kurs</p>
                                    </div>
                                    <SelectInput 
                                        label="Akun Laba Ditahan (Retained Earnings)" 
                                        v-model="form.acct_default_retained_earnings" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun ekuitas laba ditahan..." 
                                        :errorMessage="form.errors.acct_default_retained_earnings" 
                                    />
                                    <SelectInput 
                                        label="Akun Selisih Pembulatan (Rounding Difference)" 
                                        v-model="form.acct_default_rounding_difference" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun pembulatan tagihan..." 
                                        :errorMessage="form.errors.acct_default_rounding_difference" 
                                    />
                                    <SelectInput 
                                        label="Akun Pendapatan Lain-lain / Biaya Tambahan" 
                                        v-model="form.acct_default_other_income" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun pendapatan lain-lain..." 
                                        :errorMessage="form.errors.acct_default_other_income" 
                                    />
                                    <SelectInput 
                                        label="Akun Laba/Rugi Pelepasan Aset (Disposal)" 
                                        v-model="form.acct_default_asset_disposal_gain_loss" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun disposal aset tetap..." 
                                        :errorMessage="form.errors.acct_default_asset_disposal_gain_loss" 
                                    />
                                    <SelectInput 
                                        label="Akun Laba/Rugi Selisih Kurs (Forex)" 
                                        v-model="form.acct_default_forex_gain_loss" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun selisih kurs..." 
                                        :errorMessage="form.errors.acct_default_forex_gain_loss" 
                                    />
                                    <SelectInput 
                                        label="Akun Beban Gaji Karyawan (Salary Expense)" 
                                        v-model="form.acct_default_salary_expense" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun beban gaji..." 
                                        :errorMessage="form.errors.acct_default_salary_expense" 
                                    />
                                    <SelectInput 
                                        label="Akun Hutang Gaji Karyawan (Salary Payable)" 
                                        v-model="form.acct_default_salary_payable" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun hutang gaji..." 
                                        :errorMessage="form.errors.acct_default_salary_payable" 
                                    />
                                    <SelectInput 
                                        label="Akun Hutang Reimbursement Karyawan" 
                                        v-model="form.acct_default_reimbursement_payable" 
                                        :options="allAccounts" 
                                        placeholder="Pilih akun hutang reimburse..." 
                                        :errorMessage="form.errors.acct_default_reimbursement_payable" 
                                    />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

            </div>

            <!-- FLOATING ACTIONS BAR (Rule 2 & 4 design.md) -->
            <FloatingFormActions 
                :cancelHref="route('admin.settings.index')"
                cancelLabel="Batal"
                saveLabel="Simpan Konfigurasi Sistem"
                :saveIcon="Save"
                :isProcessing="form.processing"
                :disabled="form.processing"
            />
        </form>
    </AuthenticatedLayout>
</template>

