<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';
import { useToast } from 'primevue/usetoast';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import FolderTabCounter from '@/Components/UI/FolderTabCounter.vue';
import Badge from '@/Components/Badge.vue';

// Import Partials untuk Tab Konten
import TabInvoices from './Partials/TabInvoices.vue';
import TabLedger from './Partials/TabLedger.vue';
import TabReturns from './Partials/TabReturns.vue';
import TabAdjustments from './Partials/TabAdjustments.vue';
import ClientRefundModal from './Partials/ClientRefundModal.vue';

// Icons
import { 
    User, MapPin, Phone, Mail, 
    Wallet, CreditCard, Receipt, Activity,
    ArrowRightLeft, FileText, Loader2, Edit, Undo2, Lock, Trash2, 
    RotateCcw, Copy, ExternalLink, ShieldCheck, CheckCircle2, AlertTriangle, Building2
} from 'lucide-vue-next';

const props = defineProps({
    client: Object,
    companyBankAccounts: {
        type: Array,
        default: () => []
    },
    clientUsers: {
        type: Array,
        default: () => []
    }
});

const isRefundModalOpen = ref(false);
const toast = useToast();

const copyToClipboard = (text, type = 'Teks') => {
    if (!text || text === 'Tidak ada email' || text === 'Tanpa PIC') return;
    navigator.clipboard.writeText(text).then(() => {
        toast.add({ severity: 'success', summary: 'Berhasil Disalin', detail: `${type} telah disalin ke clipboard.`, life: 3000 });
    }).catch(() => {
        toast.add({ severity: 'error', summary: 'Gagal', detail: 'Browser Anda tidak mendukung fitur copy.', life: 3000 });
    });
};

const getWaLink = (phone) => {
    if (!phone) return '#';
    let clean = phone.replace(/\D/g, '');
    if (clean.startsWith('0')) {
        clean = '62' + clean.substring(1);
    }
    return `https://wa.me/${clean}`;
};

// Formatters
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

// Action Menu Items (Pemisahan Tanggung Jawab Aksi - design.md Poin 6)
const actionMenuItems = computed(() => {
    const items = [];
    if (!props.client.deleted_at) {
        items.push({
            label: 'Edit Profil',
            icon: Edit,
            command: () => router.get(route('admin.clients.edit', props.client.client_id))
        });
        items.push({
            label: 'Nonaktifkan / Arsipkan Klien',
            icon: Trash2,
            class: 'text-red-600 dark:text-red-400',
            command: () => disableClient()
        });
    } else {
        items.push({
            label: 'Pulihkan Klien',
            icon: RotateCcw,
            class: 'text-emerald-600 dark:text-emerald-400',
            command: () => restoreClient()
        });
    }
    return items;
});

// Semantic Confirmation BottomSheet State (design.md Poin 7)
const confirmState = ref({
    show: false,
    type: 'danger', // 'danger' | 'warning' | 'success'
    title: '',
    subtitle: '',
    description: '',
    confirmButtonText: 'Ya, Lanjutkan',
    isLoading: false,
    onConfirm: null,
});

const openSemanticConfirm = ({ type = 'danger', title, subtitle, description, confirmButtonText, onConfirm }) => {
    confirmState.value = {
        show: true,
        type,
        title,
        subtitle: subtitle || (type === 'danger' ? 'Tindakan ini berisiko atau mengubah status secara kritis.' : 'Silakan konfirmasi tindakan berikut.'),
        description,
        confirmButtonText: confirmButtonText || (type === 'danger' ? 'Ya, Lanjutkan' : 'Ya, Setujui'),
        isLoading: false,
        onConfirm
    };
};

const handleSemanticConfirm = () => {
    if (confirmState.value.onConfirm) {
        confirmState.value.isLoading = true;
        confirmState.value.onConfirm(() => {
            confirmState.value.isLoading = false;
            confirmState.value.show = false;
        });
    } else {
        confirmState.value.show = false;
    }
};

const disableClient = () => {
    openSemanticConfirm({
        type: 'danger',
        title: 'Nonaktifkan / Arsipkan Klien?',
        subtitle: 'Klien tidak akan dapat melakukan pesanan baru',
        description: `Apakah Anda yakin ingin menonaktifkan klien "${props.client.client_name}"? Klien ini akan diarsipkan dari daftar klien aktif.`,
        confirmButtonText: 'Ya, Arsipkan Klien',
        onConfirm: (done) => {
            router.delete(route('admin.clients.destroy', props.client.client_id), {
                preserveScroll: true,
                onFinish: done
            });
        }
    });
};

const restoreClient = () => {
    openSemanticConfirm({
        type: 'success',
        title: 'Pulihkan Klien dari Arsip?',
        subtitle: 'Data klien akan kembali aktif di sistem',
        description: `Apakah Anda yakin ingin memulihkan kembali data klien "${props.client.client_name}"?`,
        confirmButtonText: 'Ya, Pulihkan Klien',
        onConfirm: (done) => {
            router.patch(route('admin.clients.restore', props.client.client_id), {}, {
                preserveScroll: true,
                onFinish: done
            });
        }
    });
};

// ==========================================
// LAZY LOAD TABS LOGIC (Caching per-tab)
// ==========================================
const activeTab = ref('invoices');
const tabData = ref({});
const isLoadingTab = ref(false);

const tabOptions = computed(() => [
    { label: 'Faktur (Invoices)', value: 'invoices', icon: Receipt },
    { label: 'Buku Besar (Ledger)', value: 'ledger', icon: Activity },
    { label: 'Retur Penjualan', value: 'returns', icon: ArrowRightLeft },
    { label: 'Penyesuaian (Adj)', value: 'adjustments', icon: FileText },
]);

const activeTabDocLabel = computed(() => {
    switch (activeTab.value) {
        case 'invoices': return 'Faktur';
        case 'ledger': return 'Mutasi';
        case 'returns': return 'Retur';
        case 'adjustments': return 'Catatan';
        default: return 'Dokumen';
    }
});

const fetchTabContent = async (tabName, page = 1, perPage = 10) => {
    isLoadingTab.value = true;
    try {
        const response = await axios.get(route('admin.clients.tab-content', props.client.client_id), {
            params: { tab: tabName, page: page, per_page: perPage }
        });
        tabData.value[tabName] = response.data;
    } catch (error) {
        console.error("Gagal memuat data tab:", error);
    } finally {
        isLoadingTab.value = false;
    }
};

onMounted(() => fetchTabContent(activeTab.value));
watch(activeTab, (newTab) => {
    if (!tabData.value[newTab]) fetchTabContent(newTab);
});

// Helper Paginasi AJAX
const onPageChange = (event) => {
    fetchTabContent(activeTab.value, event.page + 1, event.rows);
};

// Status Piutang
const piutangStatus = computed(() => {
    if (!props.client.has_credit_limit) return 'safe';
    const rasio = props.client.current_piutang / props.client.credit_limit;
    if (rasio > 1) return 'danger';
    if (rasio > 0.8) return 'warning';
    return 'safe';
});

const getInitials = (name) => {
    if (!name) return '?';
    const words = name.trim().split(/\s+/);
    if (words.length >= 2) {
        return (words[0][0] + words[1][0]).toUpperCase();
    }
    return name.charAt(0).toUpperCase();
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    const d = new Date(dateStr);
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'long', year: 'numeric' });
};
</script>

<template>
    <Head :title="`Dasbor Klien: ${client.client_name}`" />

    <AuthenticatedLayout>
        <PageHeader title="Pusat Informasi Klien" subtitle="Pantau profil, saldo deposit, limit piutang, dan riwayat transaksi klien.">
            <BackButton :href="route('admin.clients.index')" />
            <ActionMenu :items="actionMenuItems" label="Opsi" />
        </PageHeader>

        <!-- BAGIAN ATAS: DASHBOARD INFORMASI -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">

            <!-- KOLOM KIRI: Profil & Kontak -->
            <CardWrapper class="xl:col-span-2 p-0 overflow-hidden flex flex-col">
                <div class="bg-gray-50/70 dark:bg-gray-800/40 p-6 border-b border-gray-150 dark:border-gray-800 flex flex-col sm:flex-row gap-5 items-start">
                    <div v-if="!client.avatar_url" class="w-16 h-16 rounded-md bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center font-bold text-xl select-none shadow-2xs shrink-0">
                        {{ getInitials(client.client_name) }}
                    </div>
                    <img v-else :src="client.avatar_url" class="w-16 h-16 rounded-md border border-gray-200 dark:border-gray-700 shadow-2xs object-cover shrink-0" @error="client.avatar_url = null" />
                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-1 group">
                            <h2 class="text-xl sm:text-2xl font-bold text-gray-900 dark:text-white tracking-tight">{{ client.client_name }}</h2>
                            <button @click="copyToClipboard(client.client_name, 'Nama Klien')" class="opacity-0 group-hover:opacity-100 text-gray-400 hover:text-blue-600 transition-opacity" title="Salin Nama Klien"><Copy :size="16" /></button>
                            
                            <Badge v-if="!client.is_approved" variant="warning">Menunggu Approval</Badge>
                            <Badge v-else-if="client.is_locked" variant="danger"><Lock :size="10" class="inline mr-1"/> Dibekukan</Badge>
                            <Badge v-else variant="info"><ShieldCheck :size="10" class="inline mr-1"/> Portal Aktif</Badge>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-400 flex items-center gap-1.5 mt-2">
                            <MapPin :size="14" class="text-gray-400 shrink-0"/> {{ client.address || 'Alamat fisik belum diatur.' }}
                        </p>
                        <div class="flex flex-wrap items-center gap-2 mt-3">
                            <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 border border-blue-200/70 dark:border-blue-800/40">
                                🏢 Cabang: {{ client.branch ? client.branch.name : 'Belum Ditugaskan' }}
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300 border border-indigo-200/70 dark:border-indigo-800/40">
                                👤 Sales PIC: {{ client.salesperson ? (client.salesperson.first_name + ' ' + client.salesperson.last_name) : 'Tanpa Sales PIC' }}
                            </span>
                            <span v-if="client.nik" class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-md bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 border border-gray-200 dark:border-gray-700 font-mono">
                                🪪 NIK: {{ client.nik }}
                            </span>
                            <span v-if="client.npwp" class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-md bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-300 border border-gray-200 dark:border-gray-700 font-mono">
                                🏢 NPWP: {{ client.npwp }}
                            </span>
                        </div>
                    </div>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-gray-150 dark:divide-gray-800">
                    <div class="p-5 flex flex-col gap-2 hover:bg-gray-50/50 dark:hover:bg-gray-800/20 transition-colors">
                        <span class="text-[10px] font-semibold text-gray-400 uppercase tracking-widest flex items-center gap-1.5"><User :size="12" class="text-blue-500"/> Penanggung Jawab</span>
                        <div>
                            <div class="group flex items-center gap-2">
                                <span class="font-bold text-gray-900 dark:text-gray-100 text-sm block">{{ client.person_in_charge || 'Tanpa PIC' }}</span>
                                <button v-if="client.person_in_charge" @click="copyToClipboard(client.person_in_charge, 'Nama PIC')" class="opacity-0 group-hover:opacity-100 text-gray-400 hover:text-blue-600 transition-opacity" title="Salin PIC"><Copy :size="13" /></button>
                            </div>
                            <div v-if="client.phone_numbers && client.phone_numbers.length" class="flex flex-wrap gap-1.5 mt-1.5">
                                <div v-for="(phone, index) in client.phone_numbers" :key="index" class="text-xs text-gray-700 dark:text-gray-300 font-semibold inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-gray-100 dark:bg-gray-800 font-mono border border-gray-200/80 dark:border-gray-700">
                                    <Phone :size="11" class="text-gray-500" />
                                    <span>{{ phone }}</span>
                                    <div class="flex items-center gap-1 ml-1 border-l border-gray-300 dark:border-gray-600 pl-1">
                                        <a :href="getWaLink(phone)" target="_blank" title="Chat via WhatsApp" class="text-emerald-600 hover:text-emerald-700"><ExternalLink :size="11" /></a>
                                        <button @click="copyToClipboard(phone, 'Nomor Telepon')" class="text-blue-500 hover:text-blue-600" title="Salin Nomor"><Copy :size="11" /></button>
                                    </div>
                                </div>
                            </div>
                            <span v-else class="text-xs text-gray-400 mt-1 block">-</span>
                        </div>
                    </div>
                    <div class="p-5 flex flex-col gap-2 hover:bg-gray-50/50 dark:hover:bg-gray-800/20 transition-colors">
                        <span class="text-[10px] font-semibold text-gray-400 uppercase tracking-widest flex items-center gap-1.5"><Mail :size="12" class="text-indigo-500"/> Email Portal</span>
                        <div>
                            <div class="group flex items-start gap-2 justify-between">
                                <span class="font-bold font-mono text-gray-900 dark:text-gray-100 text-sm block break-all">{{ client.email || 'Tidak ada email' }}</span>
                                <button v-if="client.email" @click="copyToClipboard(client.email, 'Email')" class="shrink-0 opacity-0 group-hover:opacity-100 text-gray-400 hover:text-blue-600 transition-opacity mt-0.5" title="Salin Email"><Copy :size="13" /></button>
                            </div>
                            <span class="text-[10px] text-gray-400 mt-1 block">Akun email login utama portal</span>
                        </div>
                    </div>
                    <div class="p-5 flex flex-col gap-2 hover:bg-gray-50/50 dark:hover:bg-gray-800/20 transition-colors">
                        <span class="text-[10px] font-semibold text-gray-400 uppercase tracking-widest flex items-center gap-1.5"><CreditCard :size="12" class="text-emerald-500"/> Plafon Kredit</span>
                        <div>
                            <span v-if="client.has_credit_limit" class="font-bold text-gray-900 dark:text-gray-100 text-base font-mono block">{{ formatCurrency(client.credit_limit) }}</span>
                            <Badge v-else variant="success">Bebas (Unlimited)</Badge>
                            <span class="text-[10px] text-gray-400 mt-1 block">Batas maksimal piutang berjalan</span>
                        </div>
                    </div>
                </div>

                <!-- BOTTOM METADATA BAR -->
                <div class="bg-gray-50/50 dark:bg-gray-800/20 px-6 py-2.5 border-t border-gray-150 dark:border-gray-800 flex flex-col sm:flex-row justify-between items-center gap-2 text-[11px] text-gray-400 dark:text-gray-500 mt-auto">
                    <span>Pendaftaran Klien: <strong class="text-gray-600 dark:text-gray-300 font-mono">{{ formatDate(client.created_at) }}</strong></span>
                    <span>Terakhir Diperbarui: <strong class="text-gray-600 dark:text-gray-300 font-mono">{{ formatDate(client.updated_at) }}</strong></span>
                </div>
            </CardWrapper>

            <!-- KOLOM KANAN: KPI Cards (Piutang & Deposit) -->
            <div class="space-y-6">
                <!-- Piutang Berjalan -->
                <CardWrapper class="p-5 border-gray-200/90 dark:border-gray-800 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2 text-rose-700 dark:text-rose-400 font-semibold mb-1 text-xs uppercase tracking-wider">
                            <Wallet :size="14" /> Piutang Berjalan (Unpaid)
                        </div>
                        <h3 class="text-2xl sm:text-3xl font-bold font-mono text-rose-600 dark:text-rose-400">{{ formatCurrency(client.current_piutang) }}</h3>
                    </div>
                    <div class="mt-4 pt-4 border-t border-gray-150 dark:border-gray-800">
                        <div v-if="client.has_credit_limit">
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-gray-600 dark:text-gray-400 font-mono">Limit: <strong>{{ formatCurrency(client.credit_limit) }}</strong></span>
                                <span class="font-bold font-mono" :class="piutangStatus === 'danger' ? 'text-red-600' : (piutangStatus === 'warning' ? 'text-amber-600' : 'text-emerald-600')">
                                    {{ Math.round((client.current_piutang / client.credit_limit) * 100) }}% Terpakai
                                </span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-1.5 mt-2">
                                <div class="h-1.5 rounded-full transition-all duration-500" :class="piutangStatus === 'danger' ? 'bg-red-500' : (piutangStatus === 'warning' ? 'bg-amber-400' : 'bg-emerald-500')" :style="`width: ${Math.min((client.current_piutang / client.credit_limit) * 100, 100)}%`"></div>
                            </div>
                        </div>
                        <div v-else class="text-xs text-emerald-600 dark:text-emerald-400 font-semibold">
                            Klien Tanpa Batas Plafon (Unlimited)
                        </div>
                    </div>
                </CardWrapper>

                <!-- Saldo Deposit -->
                <CardWrapper class="p-5 border-gray-200/90 dark:border-gray-800 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2 text-emerald-700 dark:text-emerald-400 font-semibold mb-1 text-xs uppercase tracking-wider">
                            <CreditCard :size="14"/> Saldo Deposit (Overpayment)
                        </div>
                        <h3 class="text-2xl sm:text-3xl font-bold font-mono text-emerald-600 dark:text-emerald-400">{{ formatCurrency(client.balance) }}</h3>
                        
                        <div v-if="client.pending_balance > 0" class="mt-2 bg-amber-50/70 dark:bg-amber-950/30 p-2 rounded-md border border-amber-200/70 dark:border-amber-800/40 flex justify-between items-center">
                            <div class="flex items-center gap-1.5 text-amber-700 dark:text-amber-400 text-[10px] font-bold uppercase tracking-wider">
                                <Lock :size="11" /> Saldo Tertahan
                            </div>
                            <span class="text-xs font-bold font-mono text-amber-800 dark:text-amber-300">{{ formatCurrency(client.pending_balance) }}</span>
                        </div>
                    </div>
                    
                    <div class="mt-4 pt-4 border-t border-gray-150 dark:border-gray-800">
                        <PrimaryButton 
                            v-if="client.balance > 0"
                            label="Tarik Tunai Deposit" 
                            :icon="Undo2" 
                            severity="success"
                            @click="isRefundModalOpen = true"
                            class="w-full justify-center !py-2.5 shadow-2xs"
                        />
                        <p v-else class="text-[11px] text-center text-gray-500 dark:text-gray-400 italic">
                            Saldo deposit menampung kelebihan bayar atau pengembalian retur barang.
                        </p>
                    </div>
                </CardWrapper>
            </div>
        </div>

        <!-- DAFTAR AKUN AKSES PORTAL -->
        <CardWrapper class="mb-6 p-0 overflow-hidden border border-gray-200/90 dark:border-gray-800">
            <div class="bg-gray-50/70 dark:bg-gray-800/40 border-b border-gray-200/90 dark:border-gray-800 p-4 px-6 flex justify-between items-center">
                <div class="flex items-center gap-2">
                    <User class="w-4 h-4 text-blue-600 dark:text-blue-400" />
                    <h3 class="font-bold text-gray-900 dark:text-white uppercase tracking-wider text-xs">Akun Portal Terhubung</h3>
                </div>
            </div>
            <div class="p-0 overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="uppercase tracking-wider border-b border-gray-200/90 dark:border-gray-800 text-[11px] bg-gray-50/50 dark:bg-gray-800/30 text-gray-500 font-semibold">
                        <tr>
                            <th scope="col" class="px-6 py-3">Nama Pengguna</th>
                            <th scope="col" class="px-6 py-3">Email Login</th>
                            <th scope="col" class="px-6 py-3 text-center">Status</th>
                            <th scope="col" class="px-6 py-3 text-right">Terdaftar Sejak</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                        <tr v-for="user in clientUsers" :key="user.client_user_id" class="hover:bg-gray-50/50 dark:hover:bg-gray-800/20 transition-colors">
                            <td class="px-6 py-3">
                                <div class="flex items-center gap-3">
                                    <div class="w-7 h-7 rounded-full bg-blue-100 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 flex items-center justify-center font-bold text-xs">
                                        {{ getInitials(user.name) }}
                                    </div>
                                    <span class="font-bold text-gray-900 dark:text-gray-100">{{ user.name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-400 font-mono text-xs">
                                {{ user.email }}
                            </td>
                            <td class="px-6 py-3 text-center">
                                <Badge v-if="user.is_locked" variant="danger"><Lock :size="10" class="inline mr-1"/> Dibekukan</Badge>
                                <Badge v-else variant="success"><ShieldCheck :size="10" class="inline mr-1"/> Aktif</Badge>
                            </td>
                            <td class="px-6 py-3 text-gray-500 text-xs font-mono text-right">
                                {{ formatDate(user.created_at) }}
                            </td>
                        </tr>
                        <tr v-if="clientUsers.length === 0">
                            <td colspan="4" class="px-6 py-8 text-center text-gray-400 dark:text-gray-500 text-sm italic">
                                Tidak ada akun portal yang terhubung ke perusahaan ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </CardWrapper>

        <!-- BAGIAN BAWAH: TABEL DINAMIS (AJAX) DENGAN FOLDERTABCOUNTER -->
        <!-- Jendolan Folder Tab: Indikator Data Transaksi (design.md Poin 8) -->
        <FolderTabCounter 
            :current="tabData[activeTab]?.data?.length || 0" 
            :total="tabData[activeTab]?.total || 0" 
            :label="activeTabDocLabel" 
        />

        <div class="bg-white dark:bg-gray-900 rounded-b-md rounded-tl-md rounded-tr-none border border-gray-200/90 dark:border-gray-800 shadow-xs relative">
            <div class="p-4 border-b border-gray-200 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex justify-start rounded-tl-md">
                <TabSwitcher v-model="activeTab" :options="tabOptions" />
            </div>
            
            <div class="p-0">
                <!-- Loading State -->
                <div v-if="isLoadingTab" class="flex flex-col items-center justify-center py-16 text-gray-400">
                    <Loader2 class="animate-spin mb-3 w-8 h-8 text-blue-500" />
                    <p class="text-sm font-medium">Memuat data sinkronisasi...</p>
                </div>

                <div v-else class="p-6 space-y-6">
                    <!-- TAB 1: INVOICES -->
                    <div v-if="activeTab === 'invoices' && tabData.invoices">
                        <TabInvoices :data="tabData.invoices.data" />
                    </div>

                    <!-- TAB 2: LEDGER -->
                    <div v-else-if="activeTab === 'ledger' && tabData.ledger">
                        <TabLedger :data="tabData.ledger.data" />
                    </div>

                    <!-- TAB 3: RETURNS -->
                    <div v-else-if="activeTab === 'returns' && tabData.returns">
                        <TabReturns :data="tabData.returns.data" />
                    </div>

                    <!-- TAB 4: ADJUSTMENTS -->
                    <div v-else-if="activeTab === 'adjustments' && tabData.adjustments">
                        <TabAdjustments :data="tabData.adjustments.data" />
                    </div>

                    <!-- AJAX PAGINATION CONTROLS -->
                    <DataTablePaginator
                        v-if="tabData[activeTab] && tabData[activeTab].total > 0"
                        :totalRecords="tabData[activeTab].total"
                        :rows="tabData[activeTab].per_page"
                        :first="(tabData[activeTab].current_page - 1) * tabData[activeTab].per_page"
                        :rowsPerPageOptions="[10]"
                        @page="onPageChange"
                    />
                </div>
            </div>
        </div>

        <!-- GLOBAL REFUND MODAL -->
        <ClientRefundModal 
            v-model:show="isRefundModalOpen"
            :clientId="client.client_id" 
            :availableBalance="client.balance"
            :companyBankAccounts="companyBankAccounts"
            @success="() => router.reload()"
        />

        <!-- Semantic Confirmation BottomSheet (Standard Modern Classic ERP - design.md Poin 7) -->
        <BottomSheet 
            :show="confirmState.show" 
            :header="confirmState.title" 
            maxWidth="32rem" 
            @close="confirmState.show = false"
        >
            <div class="p-6 space-y-4">
                <div 
                    class="flex items-center gap-3"
                    :class="{
                        'text-red-600 dark:text-red-400': confirmState.type === 'danger',
                        'text-amber-600 dark:text-amber-400': confirmState.type === 'warning',
                        'text-emerald-600 dark:text-emerald-400': confirmState.type === 'success'
                    }"
                >
                    <div 
                        class="w-10 h-10 rounded-full flex items-center justify-center shrink-0"
                        :class="{
                            'bg-red-100 dark:bg-red-900/30': confirmState.type === 'danger',
                            'bg-amber-100 dark:bg-amber-900/30': confirmState.type === 'warning',
                            'bg-emerald-100 dark:bg-emerald-900/30': confirmState.type === 'success'
                        }"
                    >
                        <Trash2 v-if="confirmState.type === 'danger'" :size="20" />
                        <AlertTriangle v-else-if="confirmState.type === 'warning'" :size="20" />
                        <CheckCircle2 v-else :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 dark:text-white">{{ confirmState.title }}</h4>
                        <p class="text-xs text-gray-500">{{ confirmState.subtitle }}</p>
                    </div>
                </div>

                <p class="text-xs text-gray-600 dark:text-gray-300 leading-relaxed">
                    {{ confirmState.description }}
                </p>

                <div class="flex justify-end gap-3 pt-3 border-t border-gray-150 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="confirmState.show = false" :disabled="confirmState.isLoading" />
                    <PrimaryButton 
                        :label="confirmState.confirmButtonText" 
                        @click="handleSemanticConfirm" 
                        :severity="confirmState.type === 'danger' ? 'danger' : (confirmState.type === 'warning' ? 'warn' : 'success')" 
                        :loading="confirmState.isLoading" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>
