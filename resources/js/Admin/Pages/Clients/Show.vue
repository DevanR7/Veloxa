<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { useConfirm } from "primevue/useconfirm";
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
    ArrowRightLeft, FileText, Loader2, Edit, Undo2, Lock, Trash2, RotateCcw, Copy, ExternalLink, ShieldCheck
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

// ==========================================
// LAZY LOAD TABS LOGIC (Caching per-tab)
// ==========================================
const activeTab = ref('invoices');
const tabData = ref({});
const isLoadingTab = ref(false);
const confirm = useConfirm();

const actionMenuItems = computed(() => {
    const items = [];
    if (!props.client.deleted_at) {
        items.push({
            label: 'Edit Profil',
            icon: Edit,
            command: () => router.get(route('admin.clients.edit', props.client.client_id))
        });
        items.push({
            label: 'Nonaktifkan Klien',
            icon: Trash2,
            class: 'text-red-600 dark:text-red-400',
            command: () => disableClient()
        });
    } else {
        items.push({
            label: 'Pulihkan Klien',
            icon: RotateCcw,
            class: 'text-green-600 dark:text-green-400',
            command: () => restoreClient()
        });
    }
    return items;
});

// BottomSheet Confirmation Modal State
const showConfirmModal = ref(false);
const confirmTitle = ref('');
const confirmMessage = ref('');
const confirmActionType = ref('danger'); // 'danger' | 'warning' | 'success'
const confirmActionHandler = ref(null);

const openConfirm = ({ title, message, type = 'danger', onConfirm }) => {
    confirmTitle.value = title;
    confirmMessage.value = message;
    confirmActionType.value = type;
    confirmActionHandler.value = onConfirm;
    showConfirmModal.value = true;
};

const handleConfirm = () => {
    if (confirmActionHandler.value) {
        confirmActionHandler.value();
    }
    showConfirmModal.value = false;
};

const disableClient = () => {
    openConfirm({
        title: 'Nonaktifkan Klien',
        message: `Apakah Anda yakin ingin menonaktifkan/mengarsipkan klien ${props.client.client_name}? Klien tidak akan dapat melakukan pesanan baru.`,
        type: 'danger',
        onConfirm: () => router.delete(route('admin.clients.destroy', props.client.client_id))
    });
};

const restoreClient = () => {
    openConfirm({
        title: 'Pulihkan Klien',
        message: `Apakah Anda yakin ingin memulihkan kembali data klien ${props.client.client_name}?`,
        type: 'success',
        onConfirm: () => router.patch(route('admin.clients.restore', props.client.client_id))
    });
};

const tabOptions = computed(() => [
    { label: 'Faktur (Invoices)', value: 'invoices', icon: Receipt },
    { label: 'Buku Besar (Ledger)', value: 'ledger', icon: Activity },
    { label: 'Retur Penjualan', value: 'returns', icon: ArrowRightLeft },
    { label: 'Penyesuaian (Adj)', value: 'adjustments', icon: FileText },
]);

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
                <div class="bg-gray-50 dark:bg-gray-800/50 p-6 border-b border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row gap-5 items-start">
                    <div v-if="!client.avatar_url" class="w-16 h-16 rounded-lg bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center font-black text-xl select-none shadow-sm border border-blue-400 shrink-0">
                        {{ getInitials(client.client_name) }}
                    </div>
                    <img v-else :src="client.avatar_url" class="w-16 h-16 rounded-lg border border-gray-200 shadow-sm object-cover shrink-0" @error="client.avatar_url = null" />
                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-1 group">
                            <h2 class="text-2xl font-black text-gray-900 dark:text-white uppercase tracking-tight">{{ client.client_name }}</h2>
                            <button @click="copyToClipboard(client.client_name, 'Nama Klien')" class="opacity-0 group-hover:opacity-100 text-gray-400 hover:text-blue-500 transition-opacity" title="Salin Nama Klien"><Copy :size="18" /></button>
                            <span class="text-xs px-2 py-0.5 rounded-full font-bold uppercase tracking-wider" :class="client.is_approved ? (client.is_locked ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' : 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400') : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400'">
                                {{ !client.is_approved ? 'Unapproved' : (client.is_locked ? 'Locked' : 'Active') }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-400 flex items-center gap-1.5 mt-2">
                            <MapPin :size="14" class="text-gray-400"/> {{ client.address || 'Alamat fisik belum diatur.' }}
                        </p>
                        <div class="flex flex-wrap items-center gap-2 mt-3">
                            <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-md bg-blue-50 text-blue-700 dark:bg-blue-900/40 dark:text-blue-300 border border-blue-200 dark:border-blue-800/40">
                                🏢 Cabang: {{ client.branch ? client.branch.name : 'Belum Ditugaskan' }}
                            </span>
                            <span class="inline-flex items-center gap-1 text-xs font-semibold px-2.5 py-1 rounded-md bg-indigo-50 text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300 border border-indigo-200 dark:border-indigo-800/40">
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
                
                <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 dark:divide-gray-800">
                    <div class="p-6 flex flex-col gap-2 hover:bg-gray-50/50 dark:hover:bg-gray-800/20 transition-colors duration-200">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest flex items-center gap-1.5"><User :size="12" class="text-blue-500"/> Penanggung Jawab</span>
                        <div>
                            <div class="group flex items-center gap-2">
                                <span class="font-extrabold text-gray-900 dark:text-gray-100 text-base block">{{ client.person_in_charge || 'Tanpa PIC' }}</span>
                                <button v-if="client.person_in_charge" @click="copyToClipboard(client.person_in_charge, 'Nama Penanggung Jawab')" class="opacity-0 group-hover:opacity-100 text-gray-400 hover:text-blue-500 transition-opacity" title="Salin Nama PIC"><Copy :size="14" /></button>
                            </div>
                            <div v-if="client.phone_numbers && client.phone_numbers.length" class="flex flex-wrap gap-1.5 mt-1">
                                <div v-for="(phone, index) in client.phone_numbers" :key="index" class="text-xs text-gray-600 dark:text-gray-400 font-semibold inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-gray-100 dark:bg-gray-850 font-mono shadow-xs border border-gray-200 dark:border-gray-700 transition-colors hover:bg-gray-200 dark:hover:bg-gray-800">
                                    <Phone :size="11" class="text-gray-500" />
                                    <span>{{ phone }}</span>
                                    <div class="flex items-center gap-1.5 ml-1 border-l border-gray-300 dark:border-gray-600 pl-1.5">
                                        <a :href="getWaLink(phone)" target="_blank" title="Chat via WhatsApp" class="text-green-500 hover:text-green-600"><ExternalLink :size="12" /></a>
                                        <button @click="copyToClipboard(phone, 'Nomor Telepon')" class="text-blue-500 hover:text-blue-600" title="Salin Nomor"><Copy :size="12" /></button>
                                    </div>
                                </div>
                            </div>
                            <span v-else class="text-xs text-gray-600 dark:text-gray-400 font-semibold mt-1 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-gray-100 dark:bg-gray-850 font-mono shadow-xs"><Phone :size="11" />-</span>
                        </div>
                    </div>
                    <div class="p-6 flex flex-col gap-2 hover:bg-gray-50/50 dark:hover:bg-gray-800/20 transition-colors duration-200">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest flex items-center gap-1.5"><Mail :size="12" class="text-indigo-500"/> Email Portal</span>
                        <div>
                            <div class="group flex items-start gap-2 justify-between">
                                <span class="font-extrabold text-gray-900 dark:text-gray-100 text-base block break-all">{{ client.email || 'Tidak ada email' }}</span>
                                <button v-if="client.email" @click="copyToClipboard(client.email, 'Email')" class="shrink-0 opacity-0 group-hover:opacity-100 text-gray-400 hover:text-blue-500 transition-opacity mt-1" title="Salin Email"><Copy :size="14" /></button>
                            </div>
                            <span class="text-[10px] text-gray-500 font-medium block mt-1">Digunakan sebagai email login portal</span>
                        </div>
                    </div>
                    <div class="p-6 flex flex-col gap-2 hover:bg-gray-50/50 dark:hover:bg-gray-800/20 transition-colors duration-200">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest flex items-center gap-1.5"><CreditCard :size="12" class="text-emerald-500"/> Plafon Kredit</span>
                        <div>
                            <span v-if="client.has_credit_limit" class="font-black text-gray-900 dark:text-gray-100 text-lg font-mono block">{{ formatCurrency(client.credit_limit) }}</span>
                            <span v-else class="text-xs text-emerald-600 dark:text-emerald-400 font-black uppercase block py-1">Unlimited (Bebas)</span>
                            <span class="text-[10px] text-gray-500 font-medium block mt-1">Batas maksimal piutang berjalan</span>
                        </div>
                    </div>
                </div>

                <!-- BOTTOM METADATA BAR -->
                <div class="bg-gray-50/30 dark:bg-gray-800/10 px-6 py-3 border-t border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row justify-between items-center gap-2 text-[10px] text-gray-400 dark:text-gray-500 mt-auto">
                    <span class="flex items-center gap-1">Pendaftaran Klien: <strong class="text-gray-500 dark:text-gray-400 font-bold">{{ formatDate(client.created_at) }}</strong></span>
                    <span class="flex items-center gap-1">Terakhir Diperbarui: <strong class="text-gray-500 dark:text-gray-400 font-bold">{{ formatDate(client.updated_at) }}</strong></span>
                </div>
            </CardWrapper>

            <!-- KOLOM KANAN: KPI Cards (Piutang & Deposit) -->
            <div class="space-y-6">
                <!-- Piutang Berjalan -->
                <CardWrapper class="p-6 bg-gradient-to-br from-red-50 to-orange-50 dark:from-red-900/20 dark:to-orange-900/10 border-red-200 dark:border-red-800 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2 text-red-800 dark:text-red-500 font-bold mb-1 text-xs uppercase tracking-wider">
                            <Wallet :size="14" /> Piutang Berjalan (Unpaid)
                        </div>
                        <h3 class="text-3xl font-black font-mono text-red-600 dark:text-red-400">{{ formatCurrency(client.current_piutang) }}</h3>
                    </div>
                    <div class="mt-4 pt-4 border-t border-red-200/50 dark:border-red-800/50">
                        <div v-if="client.has_credit_limit">
                            <div class="flex justify-between text-xs mb-1">
                                <span class="text-gray-600 dark:text-gray-400">Limit: <strong>{{ formatCurrency(client.credit_limit) }}</strong></span>
                                <span class="font-bold" :class="piutangStatus === 'danger' ? 'text-red-600' : (piutangStatus === 'warning' ? 'text-amber-600' : 'text-green-600')">
                                    {{ Math.round((client.current_piutang / client.credit_limit) * 100) }}% Terpakai
                                </span>
                            </div>
                            <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-1.5 mt-2">
                                <div class="h-1.5 rounded-full transition-all duration-500" :class="piutangStatus === 'danger' ? 'bg-red-500' : (piutangStatus === 'warning' ? 'bg-amber-400' : 'bg-green-500')" :style="`width: ${Math.min((client.current_piutang / client.credit_limit) * 100, 100)}%`"></div>
                            </div>
                        </div>
                        <div v-else class="text-xs text-green-600 font-bold uppercase dark:text-green-400">
                            Klien Tanpa Limit Kredit (Unlimited)
                        </div>
                    </div>
                </CardWrapper>

                <!-- Saldo Deposit -->
                <CardWrapper class="p-6 bg-gradient-to-br from-green-50 to-emerald-50 dark:from-green-900/20 dark:to-emerald-900/10 border-green-200 dark:border-green-800 flex flex-col justify-between">
                    <div>
                        <div class="flex items-center gap-2 text-green-800 dark:text-green-500 font-bold mb-1 text-xs uppercase tracking-wider">
                            <CreditCard :size="14"/> Saldo Deposit (Overpayment)
                        </div>
                        <h3 class="text-3xl font-black font-mono text-green-600 dark:text-green-400">{{ formatCurrency(client.balance) }}</h3>
                        
                        <div v-if="client.pending_balance > 0" class="mt-2 bg-white/60 dark:bg-gray-800/60 p-2 rounded-lg border border-green-200 dark:border-green-800 flex justify-between items-center shadow-xs">
                            <div class="flex items-center gap-1.5 text-gray-500 text-[10px] font-bold uppercase tracking-wider">
                                <Lock :size="12" /> Saldo Tertahan
                            </div>
                            <span class="text-xs font-bold text-gray-700 dark:text-gray-300">{{ formatCurrency(client.pending_balance) }}</span>
                        </div>
                    </div>
                    
                    <div class="mt-4 pt-4 border-t border-green-200/50 dark:border-green-800/50">
                        <PrimaryButton 
                            v-if="client.balance > 0"
                            label="Tarik Tunai Deposit" 
                            :icon="Undo2" 
                            @click="isRefundModalOpen = true"
                            class="w-full justify-center !py-2.5 !bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-sm"
                        />
                        <p v-else class="text-[10px] text-center text-green-700/60 dark:text-green-500/60 italic leading-tight">
                            Deposit berguna menampung uang kelebihan bayar atau pengembalian dana akibat retur fisik.
                        </p>
                    </div>
                </CardWrapper>
            </div>
        </div> <!-- End Top Grid -->

        <!-- DAFTAR AKUN AKSES PORTAL -->
        <CardWrapper class="mb-6 p-0 overflow-hidden border border-gray-100 dark:border-gray-800">
            <div class="bg-white dark:bg-gray-900 border-b border-gray-100 dark:border-gray-800 p-4 px-6 flex justify-between items-center">
                <div class="flex items-center gap-2">
                    <User class="w-5 h-5 text-blue-500" />
                    <h3 class="font-bold text-gray-900 dark:text-white uppercase tracking-tight text-sm">Akun Portal Terhubung</h3>
                </div>
            </div>
            <div class="p-0 overflow-x-auto">
                <table class="w-full text-left text-sm whitespace-nowrap">
                    <thead class="uppercase tracking-wider border-b border-gray-100 dark:border-gray-800 text-[10px] bg-gray-50/50 dark:bg-gray-800/30 text-gray-500 font-bold">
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
                                    <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400 flex items-center justify-center font-bold text-xs">
                                        {{ getInitials(user.name) }}
                                    </div>
                                    <span class="font-bold text-gray-900 dark:text-gray-100">{{ user.name }}</span>
                                </div>
                            </td>
                            <td class="px-6 py-3 text-gray-600 dark:text-gray-400 font-medium">
                                {{ user.email }}
                            </td>
                            <td class="px-6 py-3 text-center">
                                <span v-if="user.is_locked" class="text-[10px] bg-red-100 text-red-600 px-2 py-0.5 rounded font-bold uppercase"><Lock :size="10" class="inline mr-0.5"/> Dibekukan</span>
                                <span v-else class="text-[10px] bg-green-100 text-green-600 px-2 py-0.5 rounded font-bold uppercase"><ShieldCheck :size="10" class="inline mr-0.5"/> Aktif</span>
                            </td>
                            <td class="px-6 py-3 text-gray-500 text-xs text-right">
                                {{ formatDate(user.created_at) }}
                            </td>
                        </tr>
                        <tr v-if="clientUsers.length === 0">
                            <td colspan="4" class="px-6 py-8 text-center text-gray-500 text-sm">
                                Tidak ada akun portal yang terhubung ke perusahaan ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </CardWrapper>

        <!-- BAGIAN BAWAH: TABEL DINAMIS (AJAX) -->
        <CardWrapper class="overflow-hidden">
            <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex justify-start">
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
        </CardWrapper>

        <!-- GLOBAL REFUND MODAL -->
        <ClientRefundModal 
            v-model:show="isRefundModalOpen"
            :clientId="client.client_id" 
            :availableBalance="client.balance"
            :companyBankAccounts="companyBankAccounts"
            @success="() => router.reload()"
        />

        <!-- BottomSheet Modal Konfirmasi Aksi (Desktop Modal / Mobile Bottom Sheet) -->
        <BottomSheet :show="showConfirmModal" :header="confirmTitle" maxWidth="28rem" @close="showConfirmModal = false">
            <div class="space-y-4 pt-1">
                <p class="text-sm text-gray-600 dark:text-gray-300 leading-relaxed">{{ confirmMessage }}</p>
                <div class="flex items-center justify-end gap-3 pt-3 border-t border-gray-100 dark:border-gray-800">
                    <SecondaryButton label="Batal" @click="showConfirmModal = false" class="!text-xs" />
                    <PrimaryButton 
                        :label="confirmTitle.includes('Nonaktifkan') ? 'Ya, Lanjutkan' : 'Ya, Pulihkan'" 
                        @click="handleConfirm" 
                        :class="confirmActionType === 'danger' ? '!bg-red-600 hover:!bg-red-700 !border-red-600' : ''"
                        class="!text-xs" 
                    />
                </div>
            </div>
        </BottomSheet>

    </AuthenticatedLayout>
</template>

