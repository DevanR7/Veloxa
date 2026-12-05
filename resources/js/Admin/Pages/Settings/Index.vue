<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';

import { 
    Building, 
    FileText, 
    BookOpen, 
    Edit, 
    User, 
    Mail, 
    Phone, 
    FileBadge, 
    MapPin, 
    Layers, 
    Globe, 
    CheckCircle2, 
    AlertCircle, 
    Package, 
    ShoppingCart, 
    Boxes, 
    Wallet, 
    Info,
    ArrowRight,
    Image as ImageIcon
} from 'lucide-vue-next';

const props = defineProps({
    settings: {
        type: Object,
        default: () => ({})
    },
    accountsMap: {
        type: Object,
        default: () => ({})
    },
    stats: {
        type: Object,
        default: () => ({
            total_coa_params: 21,
            configured_coa_count: 0,
            is_fully_configured: false
        })
    }
});

const getAccountDisplay = (accountId) => {
    if (!accountId) return null;
    const found = props.accountsMap?.[accountId];
    if (found) {
        return found.full_label || `${found.number} - ${found.name}`;
    }
    return `ID #${accountId}`;
};
</script>

<template>
    <Head title="Konfigurasi Sistem" />

    <AuthenticatedLayout>
        <!-- PageHeader tanpa tombol Buka Panduan sesuai preferensi user -->
        <PageHeader 
            title="Konfigurasi Sistem" 
            subtitle="Ringkasan profil resmi perusahaan, format penomoran dokumen, dan parameter integrasi akuntansi ERP."
        >
            <Link :href="route('admin.settings.edit')">
                <PrimaryButton :icon="Edit" label="Ubah Konfigurasi" />
            </Link>
        </PageHeader>

        <!-- TOP METRIC CARDS -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-6">
            <!-- Metric 1: Entitas Perusahaan -->
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-4 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-lg bg-skybrand-50 dark:bg-skybrand-950/40 text-skybrand-600 dark:text-skybrand-400 flex items-center justify-center shrink-0">
                    <Building :size="22" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">Badan Usaha & Pemilik</p>
                    <h4 class="text-sm font-bold text-gray-900 dark:text-white truncate">
                        {{ settings.company_name || 'Belum diatur' }}
                    </h4>
                    <p class="text-xs text-gray-500 truncate">
                        {{ settings.company_owner ? 'Pimpinan: ' + settings.company_owner : 'Direktur / Pemilik' }}
                    </p>
                </div>
            </div>

            <!-- Metric 2: Versi Sistem & HQ -->
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-4 shadow-xs flex items-center gap-3.5">
                <div class="w-11 h-11 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center shrink-0">
                    <Layers :size="22" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">Arsitektur & Kode Pusat</p>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-bold text-gray-900 dark:text-white">v{{ settings.system_version || '1.0.0' }}</span>
                        <span class="px-2 py-0.5 rounded bg-slate-100 dark:bg-gray-800 text-[11px] font-mono font-bold text-slate-700 dark:text-slate-300">
                            {{ settings.hq_code_alias || 'HQ' }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 truncate">
                        Judul Dok: {{ settings.default_invoice_document_title || 'INVOICE' }}
                    </p>
                </div>
            </div>

            <!-- Metric 3: Integrasi Auto-Journal COA -->
            <div class="bg-white dark:bg-gray-900 border border-gray-200 dark:border-gray-800 rounded-lg p-4 shadow-xs flex items-center gap-3.5 sm:col-span-2 lg:col-span-1">
                <div 
                    class="w-11 h-11 rounded-lg flex items-center justify-center shrink-0"
                    :class="stats?.is_fully_configured ? 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400' : 'bg-amber-50 dark:bg-amber-950/40 text-amber-600 dark:text-amber-400'"
                >
                    <BookOpen :size="22" />
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-gray-400 dark:text-gray-500">Integrasi Akun ERP (COA)</p>
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-bold text-gray-900 dark:text-white">
                            {{ stats?.configured_coa_count || 0 }} / {{ stats?.total_coa_params || 21 }} Akun
                        </span>
                        <span 
                            class="px-2 py-0.2 rounded text-[10px] font-bold"
                            :class="stats?.is_fully_configured ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300'"
                        >
                            {{ stats?.is_fully_configured ? 'Lengkap' : 'Perlu Dicek' }}
                        </span>
                    </div>
                    <p class="text-xs text-gray-500 truncate">
                        {{ stats?.is_fully_configured ? 'Jurnal otomatis beroperasi penuh' : 'Beberapa transaksi manual fallback' }}
                    </p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 w-full">
            
            <!-- KOLOM KIRI: Profil Perusahaan & Format Dokumen -->
            <div class="space-y-6">
                
                <!-- KARTU 1: PROFIL PERUSAHAAN -->
                <CardWrapper>
                    <CardSection title="Profil Resmi Perusahaan" :icon="Building">
                        <dl class="divide-y divide-gray-150 dark:divide-gray-800 text-sm">
                            <div class="py-2.5 flex items-start justify-between gap-4">
                                <dt class="text-gray-500 dark:text-gray-400 flex items-center gap-2 shrink-0">
                                    <Building :size="15" class="text-gray-400" />
                                    <span>Nama Perusahaan</span>
                                </dt>
                                <dd class="font-bold text-gray-900 dark:text-white text-right">{{ settings.company_name || '-' }}</dd>
                            </div>

                            <div class="py-2.5 flex items-start justify-between gap-4">
                                <dt class="text-gray-500 dark:text-gray-400 flex items-center gap-2 shrink-0">
                                    <User :size="15" class="text-gray-400" />
                                    <span>Pemilik / Direktur</span>
                                </dt>
                                <dd class="font-medium text-gray-900 dark:text-gray-100 text-right">{{ settings.company_owner || '-' }}</dd>
                            </div>

                            <div class="py-2.5 flex items-start justify-between gap-4">
                                <dt class="text-gray-500 dark:text-gray-400 flex items-center gap-2 shrink-0">
                                    <Mail :size="15" class="text-gray-400" />
                                    <span>Email Resmi</span>
                                </dt>
                                <dd class="font-medium text-gray-900 dark:text-gray-100 text-right">{{ settings.company_email || '-' }}</dd>
                            </div>

                            <div class="py-2.5 flex items-start justify-between gap-4">
                                <dt class="text-gray-500 dark:text-gray-400 flex items-center gap-2 shrink-0">
                                    <Phone :size="15" class="text-gray-400" />
                                    <span>Nomor Telepon</span>
                                </dt>
                                <dd class="font-mono text-gray-900 dark:text-gray-100 text-right">{{ settings.company_phone || '-' }}</dd>
                            </div>

                            <div class="py-2.5 flex items-start justify-between gap-4">
                                <dt class="text-gray-500 dark:text-gray-400 flex items-center gap-2 shrink-0">
                                    <FileBadge :size="15" class="text-gray-400" />
                                    <span>Nomor NPWP</span>
                                </dt>
                                <dd class="font-mono font-semibold text-gray-900 dark:text-gray-100 text-right">{{ settings.company_npwp || '-' }}</dd>
                            </div>

                            <div class="py-2.5 flex items-start justify-between gap-4">
                                <dt class="text-gray-500 dark:text-gray-400 flex items-center gap-2 shrink-0">
                                    <MapPin :size="15" class="text-gray-400" />
                                    <span>Kota & Wilayah</span>
                                </dt>
                                <dd class="font-medium text-gray-900 dark:text-gray-100 text-right">{{ settings.company_city_province || '-' }}</dd>
                            </div>

                            <div class="py-2.5 flex flex-col gap-1">
                                <dt class="text-gray-500 dark:text-gray-400 flex items-center gap-2">
                                    <MapPin :size="15" class="text-gray-400" />
                                    <span>Alamat Fisik Lengkap</span>
                                </dt>
                                <dd class="font-medium text-gray-800 dark:text-gray-200 leading-relaxed bg-gray-50 dark:bg-gray-800/40 p-2.5 rounded-md border border-gray-150 dark:border-gray-800 mt-1">
                                    {{ settings.company_address || '-' }}
                                </dd>
                            </div>
                        </dl>
                    </CardSection>
                </CardWrapper>

                <!-- KARTU 1B: ASET VISUAL & IDENTITAS BRANDING -->
                <CardWrapper>
                    <CardSection title="Aset Visual & Identitas Branding" :icon="ImageIcon">
                        <div class="space-y-4">
                            <!-- Grid 2 Mode Logo -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <!-- Mode 1: Logo Icon (1:1) -->
                                <div class="bg-gray-50 dark:bg-gray-800/40 rounded-lg p-3.5 border border-gray-200 dark:border-gray-800 flex flex-col items-center text-center">
                                    <div class="w-16 h-16 rounded-lg bg-slate-900 border border-slate-700/80 p-2 flex items-center justify-center shadow-inner mb-2.5">
                                        <img 
                                            :src="settings.company_logo_icon_url || '/images/TDS-favicon.png'" 
                                            alt="Logo Icon" 
                                            class="w-full h-full object-contain"
                                        />
                                    </div>
                                    <span class="text-xs font-bold text-gray-900 dark:text-white">Logo Icon (1:1)</span>
                                    <span class="text-[11px] text-gray-500 mt-0.5">Favicon & Mini Sidebar</span>
                                    <div class="mt-2">
                                        <span 
                                            v-if="settings.company_logo_icon_url"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300"
                                        >
                                            <CheckCircle2 :size="11" /> Kustom Aktif
                                        </span>
                                        <span 
                                            v-else
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300"
                                        >
                                            Default Sistem
                                        </span>
                                    </div>
                                </div>

                                <!-- Mode 2: Logo Utama (Horizontal) -->
                                <div class="bg-gray-50 dark:bg-gray-800/40 rounded-lg p-3.5 border border-gray-200 dark:border-gray-800 flex flex-col items-center text-center">
                                    <div class="w-full max-w-[180px] h-16 rounded-lg bg-slate-900 border border-slate-700/80 p-2 flex items-center justify-center shadow-inner mb-2.5">
                                        <img 
                                            :src="settings.company_logo_full_url || '/images/TDS-side-text.png'" 
                                            alt="Logo Utama" 
                                            class="w-full h-full object-contain"
                                        />
                                    </div>
                                    <span class="text-xs font-bold text-gray-900 dark:text-white">Logo Utama (Horizontal)</span>
                                    <span class="text-[11px] text-gray-500 mt-0.5">Login, Web, Kop Dokumen & Email</span>
                                    <div class="mt-2">
                                        <span 
                                            v-if="settings.company_logo_full_url"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300"
                                        >
                                            <CheckCircle2 :size="11" /> Kustom Aktif
                                        </span>
                                        <span 
                                            v-else
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] font-bold bg-gray-200 text-gray-700 dark:bg-gray-700 dark:text-gray-300"
                                        >
                                            Default Sistem
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Edukasi Smart Fallback -->
                            <div class="p-2.5 rounded-md bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/50 flex items-start gap-2 text-xs text-sky-800 dark:text-sky-300">
                                <Info :size="15" class="shrink-0 mt-0.5 text-sky-600 dark:text-sky-400" />
                                <p class="leading-relaxed">
                                    Didukung fitur <strong>Smart Fallback</strong>. Jika logo kustom tidak diunggah, sistem otomatis menggunakan logo standar resmi TDS sehingga antarmuka tetap konsisten dan bebas galat gambar.
                                </p>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- KARTU 2: FORMAT PENOMORAN DOKUMEN & SISTEM -->
                <CardWrapper>
                    <CardSection title="Format Penomoran Dokumen (Prefix)" :icon="FileText">
                        <div class="space-y-4 text-xs">
                            
                            <!-- Penjualan & Distribusi -->
                            <div>
                                <div class="flex items-center gap-1.5 font-bold text-gray-700 dark:text-gray-300 mb-2">
                                    <Package :size="14" class="text-skybrand-500" />
                                    <span>Penjualan & Pengiriman</span>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Invoice:</span>
                                        <span class="font-mono font-bold text-skybrand-600 dark:text-skybrand-400">{{ settings.prefix_invoice || 'INV' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Sales Order:</span>
                                        <span class="font-mono font-bold text-skybrand-600 dark:text-skybrand-400">{{ settings.prefix_so || 'SO' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Quotation:</span>
                                        <span class="font-mono font-bold text-skybrand-600 dark:text-skybrand-400">{{ settings.prefix_sq || 'SQ' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Surat Jalan (DO):</span>
                                        <span class="font-mono font-bold text-skybrand-600 dark:text-skybrand-400">{{ settings.prefix_do || 'SJ' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Sales Return:</span>
                                        <span class="font-mono font-bold text-skybrand-600 dark:text-skybrand-400">{{ settings.prefix_sr || 'SR' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Kwitansi (Receipt):</span>
                                        <span class="font-mono font-bold text-skybrand-600 dark:text-skybrand-400">{{ settings.prefix_receipt || 'RCP' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Bulk Sls Payment:</span>
                                        <span class="font-mono font-bold text-skybrand-600 dark:text-skybrand-400">{{ settings.prefix_bulk_sls || 'BIP' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Order Change Req:</span>
                                        <span class="font-mono font-bold text-skybrand-600 dark:text-skybrand-400">{{ settings.prefix_ocr || 'OCR' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Invoice Adjust.:</span>
                                        <span class="font-mono font-bold text-skybrand-600 dark:text-skybrand-400">{{ settings.prefix_iadj || 'ADJ-INV' }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Pembelian & Pengadaan -->
                            <div class="pt-2 border-t border-gray-150 dark:border-gray-800">
                                <div class="flex items-center gap-1.5 font-bold text-gray-700 dark:text-gray-300 mb-2">
                                    <ShoppingCart :size="14" class="text-amber-500" />
                                    <span>Pembelian & Pengadaan</span>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Purchase Order:</span>
                                        <span class="font-mono font-bold text-amber-600 dark:text-amber-400">{{ settings.prefix_po || 'PO' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Purchase Req.:</span>
                                        <span class="font-mono font-bold text-amber-600 dark:text-amber-400">{{ settings.prefix_pr || 'PR' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Penerimaan (GRN):</span>
                                        <span class="font-mono font-bold text-amber-600 dark:text-amber-400">{{ settings.prefix_grn || 'GRN' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">PO Payment:</span>
                                        <span class="font-mono font-bold text-amber-600 dark:text-amber-400">{{ settings.prefix_receipt_po || 'PPO' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Bulk PO Payment:</span>
                                        <span class="font-mono font-bold text-amber-600 dark:text-amber-400">{{ settings.prefix_bulk_po || 'BPP' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">PO Adjustment:</span>
                                        <span class="font-mono font-bold text-amber-600 dark:text-amber-400">{{ settings.prefix_padj || 'ADJ-PO' }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Gudang, Produksi & Proyek -->
                            <div class="pt-2 border-t border-gray-150 dark:border-gray-800">
                                <div class="flex items-center gap-1.5 font-bold text-gray-700 dark:text-gray-300 mb-2">
                                    <Boxes :size="14" class="text-indigo-500" />
                                    <span>Inventori, Manufaktur & Proyek</span>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Stock Transfer:</span>
                                        <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ settings.prefix_stf || 'STF' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Stock Opname:</span>
                                        <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ settings.prefix_sop || 'SOP' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Internal Transfer:</span>
                                        <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ settings.prefix_itf || 'ITF' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Bill of Material:</span>
                                        <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ settings.prefix_bom || 'BOM' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Prod. Order:</span>
                                        <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ settings.prefix_mpo || 'MPO' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Project:</span>
                                        <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ settings.prefix_prj || 'PRJ' }}</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Keuangan, Akuntansi & SDM -->
                            <div class="pt-2 border-t border-gray-150 dark:border-gray-800">
                                <div class="flex items-center gap-1.5 font-bold text-gray-700 dark:text-gray-300 mb-2">
                                    <Wallet :size="14" class="text-emerald-500" />
                                    <span>Keuangan, Akuntansi & SDM</span>
                                </div>
                                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Expense:</span>
                                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ settings.prefix_exp || 'EXP' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Loan:</span>
                                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ settings.prefix_loan || 'LOAN' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Loan Payment:</span>
                                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ settings.prefix_lpay || 'LPAY' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Manual Journal:</span>
                                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ settings.prefix_jum || 'JUM' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Fixed Asset:</span>
                                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ settings.prefix_fa || 'FA' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Payroll:</span>
                                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ settings.prefix_pay || 'PAY' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Reimbursement:</span>
                                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ settings.prefix_reim || 'REIM' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Leave Request:</span>
                                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ settings.prefix_lrq || 'LRQ' }}</span>
                                    </div>
                                    <div class="p-2 rounded bg-gray-50 dark:bg-gray-800/50 border border-gray-150 dark:border-gray-800 flex justify-between items-center">
                                        <span class="text-gray-500">Overtime Req.:</span>
                                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400">{{ settings.prefix_otr || 'OTR' }}</span>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </CardSection>
                </CardWrapper>

            </div>

            <!-- KOLOM KANAN: Pemetaan Akun Akuntansi Default (COA) -->
            <div class="space-y-6">
                
                <CardWrapper>
                    <CardSection title="Default Akun Akuntansi (COA & Auto-Journal)" :icon="BookOpen">
                        
                        <!-- Callout info auto-journal -->
                        <div class="p-3 bg-skybrand-50/70 border border-skybrand-200/60 rounded-lg mb-5 dark:bg-skybrand-950/30 dark:border-skybrand-900/40 text-xs text-skybrand-800 dark:text-skybrand-300 leading-relaxed flex items-start gap-2.5">
                            <Info :size="16" class="text-skybrand-600 dark:text-skybrand-400 shrink-0 mt-0.5" />
                            <div>
                                <p class="font-bold mb-0.5">Otomatisasi Jurnal Keuangan ERP:</p>
                                <p>Sistem TDS membuat jurnal umum secara otomatis pada setiap transaksi. Akun yang telah dipetakan di bawah ini menjadi acuan jurnal tanpa perlu entri manual.</p>
                            </div>
                        </div>

                        <!-- CLUSTER 1: OPERASIONAL UTAMA -->
                        <div class="mb-5">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-2 pb-1 border-b border-gray-150 dark:border-gray-800">
                                1. Akun Transaksi Utama
                            </h4>
                            <dl class="divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Piutang Usaha (AR)</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_ar)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_ar) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Hutang Usaha (AP)</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_ap)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_ap) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Persediaan Barang (Inventory)</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_inventory)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_inventory) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Pendapatan Penjualan</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_sales_revenue)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_sales_revenue) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Harga Pokok Penjualan (HPP / COGS)</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_cogs)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_cogs) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <!-- CLUSTER 2: RETUR & UANG MUKA -->
                        <div class="mb-5">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-2 pb-1 border-b border-gray-150 dark:border-gray-800">
                                2. Retur & Uang Muka (Deposit)
                            </h4>
                            <dl class="divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Retur Penjualan</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_invoice_return)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_invoice_return) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Retur Pembelian</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_purchase_return)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_purchase_return) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Titipan Klien (Uang Muka Penjualan)</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_client_deposit)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_client_deposit) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Uang Muka Supplier</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_supplier_deposit)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_supplier_deposit) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <!-- CLUSTER 3: PAJAK & PENYESUAIAN -->
                        <div class="mb-5">
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-2 pb-1 border-b border-gray-150 dark:border-gray-800">
                                3. Pajak (PPN PKP) & Penyesuaian
                            </h4>
                            <dl class="divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">PPN Masukan (VAT In - PKP)</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_vat_in)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_vat_in) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">PPN Keluaran (VAT Out - PKP)</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_vat_out)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_vat_out) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Penyesuaian Persediaan (Inventory Adj.)</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_inventory_adjustment)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_inventory_adjustment) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Titipan Payment Gateway</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_gateway)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_gateway) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <!-- CLUSTER 4: EKUITAS, PENGGAJIAN & LAIN-LAIN -->
                        <div>
                            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-400 dark:text-gray-500 mb-2 pb-1 border-b border-gray-150 dark:border-gray-800">
                                4. Ekuitas, Penggajian & Lain-lain
                            </h4>
                            <dl class="divide-y divide-gray-100 dark:divide-gray-800 text-xs">
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Laba Ditahan (Retained Earnings)</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_retained_earnings)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_retained_earnings) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Selisih Pembulatan (Rounding)</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_rounding_difference)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_rounding_difference) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Pendapatan Lain-lain</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_other_income)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_other_income) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Laba/Rugi Pelepasan Aset</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_asset_disposal_gain_loss)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_asset_disposal_gain_loss) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Laba/Rugi Selisih Kurs (Forex)</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_forex_gain_loss)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_forex_gain_loss) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                                <div class="py-2.5 flex items-center justify-between gap-3">
                                    <dt class="text-gray-600 dark:text-gray-300">Beban Gaji Karyawan</dt>
                                    <dd>
                                        <span v-if="getAccountDisplay(settings.acct_default_salary_expense)" class="font-mono text-indigo-600 dark:text-indigo-400 font-semibold">
                                            {{ getAccountDisplay(settings.acct_default_salary_expense) }}
                                        </span>
                                        <span v-else class="px-2 py-0.5 bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400 rounded text-[10px] font-bold">
                                            Belum diatur
                                        </span>
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        <div class="mt-6 pt-4 border-t border-gray-150 dark:border-gray-800 text-center">
                            <Link 
                                :href="route('admin.settings.edit')" 
                                class="inline-flex items-center gap-1.5 text-xs font-bold text-skybrand-600 hover:text-skybrand-700 dark:text-skybrand-400 dark:hover:text-skybrand-300 transition-colors"
                            >
                                <span>Ubah Pemetaan Akun & Konfigurasi Lengkap</span>
                                <ArrowRight :size="14" />
                            </Link>
                        </div>

                    </CardSection>
                </CardWrapper>

            </div>

        </div>
    </AuthenticatedLayout>
</template>

