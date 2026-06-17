<script setup>
import { ref, onMounted, watch, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import axios from 'axios';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';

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
    ArrowRightLeft, FileText, Loader2, Edit, Undo2, Lock
} from 'lucide-vue-next';

const props = defineProps({
    client: Object,
    companyBankAccounts: {
        type: Array,
        default: () => []
    }
});

const isRefundModalOpen = ref(false);

// Formatters
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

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

const fetchTabContent = async (tabName, page = 1) => {
    isLoadingTab.value = true;
    try {
        const response = await axios.get(route('admin.clients.tab-content', props.client.client_id), {
            params: { tab: tabName, page: page }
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
    fetchTabContent(activeTab.value, event.page + 1);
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
        </PageHeader>

        <!-- BAGIAN ATAS: DASHBOARD INFORMASI -->
        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 mb-6">

            <!-- KOLOM KIRI: Profil & Kontak -->
            <CardWrapper class="xl:col-span-2 p-0 overflow-hidden flex flex-col">
                <div class="bg-gray-50 dark:bg-gray-800/50 p-6 border-b border-gray-100 dark:border-gray-800 flex flex-col sm:flex-row gap-5 items-start">
                    <div v-if="!client.avatar_url" class="w-16 h-16 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center font-black text-xl select-none shadow-sm border border-blue-400 shrink-0">
                        {{ getInitials(client.client_name) }}
                    </div>
                    <img v-else :src="client.avatar_url" class="w-16 h-16 rounded-2xl border border-gray-200 shadow-sm object-cover shrink-0" @error="client.avatar_url = null" />
                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2 mb-1">
                            <h2 class="text-2xl font-black text-gray-900 dark:text-white uppercase tracking-tight">{{ client.client_name }}</h2>
                            <span class="text-xs px-2 py-0.5 rounded-full font-bold uppercase tracking-wider" :class="client.is_approved ? (client.is_locked ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' : 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400') : 'bg-amber-100 text-amber-700 dark:bg-amber-900/30 dark:text-amber-400'">
                                {{ !client.is_approved ? 'Unapproved' : (client.is_locked ? 'Locked' : 'Active') }}
                            </span>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-400 flex items-center gap-1.5 mt-2">
                            <MapPin :size="14" class="text-gray-400"/> {{ client.address || 'Alamat fisik belum diatur.' }}
                        </p>
                    </div>
                    <Link :href="route('admin.clients.edit', client.client_id)" class="shrink-0">
                        <PrimaryButton :icon="Edit" label="Edit Profil" class="!bg-white !text-gray-700 !border-gray-200 hover:!bg-gray-50 dark:!bg-gray-800 dark:!text-gray-300 dark:!border-gray-700" />
                    </Link>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-3 divide-y sm:divide-y-0 sm:divide-x divide-gray-100 dark:divide-gray-800">
                    <div class="p-6 flex flex-col gap-2 hover:bg-gray-50/50 dark:hover:bg-gray-800/20 transition-colors duration-200">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest flex items-center gap-1.5"><User :size="12" class="text-blue-500"/> Penanggung Jawab</span>
                        <div>
                            <span class="font-extrabold text-gray-900 dark:text-gray-100 text-base block">{{ client.person_in_charge || 'Tanpa PIC' }}</span>
                            <div v-if="client.phone_numbers && client.phone_numbers.length" class="flex flex-wrap gap-1 mt-1">
                                <span v-for="(phone, index) in client.phone_numbers" :key="index" class="text-xs text-gray-600 dark:text-gray-400 font-semibold inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-gray-100 dark:bg-gray-850 font-mono shadow-xs">
                                    <Phone :size="11" />{{ phone }}
                                </span>
                            </div>
                            <span v-else class="text-xs text-gray-600 dark:text-gray-400 font-semibold mt-1 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-gray-100 dark:bg-gray-850 font-mono shadow-xs"><Phone :size="11" />-</span>
                        </div>
                    </div>
                    <div class="p-6 flex flex-col gap-2 hover:bg-gray-50/50 dark:hover:bg-gray-800/20 transition-colors duration-200">
                        <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest flex items-center gap-1.5"><Mail :size="12" class="text-indigo-500"/> Email Portal</span>
                        <div>
                            <span class="font-extrabold text-gray-900 dark:text-gray-100 text-base block truncate" :title="client.email">{{ client.email || 'Tidak ada email' }}</span>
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
        </div>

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

    </AuthenticatedLayout>
</template>
