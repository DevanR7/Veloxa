<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import { FileText, Eye, Search, CreditCard, AlertCircle } from 'lucide-vue-next';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';

const props = defineProps({
    invoices: Object,
    uniqueOrderDates: Array,
    uniqueDueDates: Array,
    filters: Object
});

const search = ref(props.filters?.search || '');
const statusFilter = ref(props.filters?.status || '');

const handleSearch = () => {
    router.get(route('client.invoices.index'), {
        search: search.value,
        status: statusFilter.value
    }, { preserveState: true, replace: true });
};

const resetFilters = () => {
    search.value = '';
    statusFilter.value = '';
    handleSearch();
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const getStatusBadge = (status, dueDate) => {
    const isOverdue = dueDate && new Date(dueDate) < new Date() && status !== 'paid';
    if (isOverdue) {
        return { label: 'Jatuh Tempo', color: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300 border border-red-200 dark:border-red-800' };
    }
    switch (status) {
        case 'unpaid':
            return { label: 'Belum Dibayar', color: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' };
        case 'partially_paid':
            return { label: 'Dibayar Sebagian', color: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300' };
        case 'paid':
            return { label: 'Lunas', color: 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' };
        case 'pending_verification':
            return { label: 'Verifikasi Pembayaran', color: 'bg-purple-100 text-purple-800 dark:bg-purple-900/40 dark:text-purple-300' };
        case 'cancelled':
            return { label: 'Dibatalkan', color: 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300' };
        default:
            return { label: status, color: 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300' };
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Daftar Tagihan (Invoice)" />

        <!-- Header -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white flex items-center gap-2">
                    <FileText class="w-6 h-6 text-primary-600" />
                    Daftar Tagihan (Invoice)
                </h1>
                <p class="text-gray-500 text-sm mt-1">Kelola dan bayar tagihan faktur penjualan perusahaan Anda.</p>
            </div>
            
            <Link :href="route('client.invoices.bulkPay.create')">
                <PrimaryButton label="Bayar Sekaligus" :icon="CreditCard" />
            </Link>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 p-4 mb-6">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                
                <div class="relative sm:col-span-2">
                    <Search class="w-4 h-4 absolute left-3 top-3 text-gray-400" />
                    <input 
                        type="text" 
                        v-model="search" 
                        @keyup.enter="handleSearch"
                        placeholder="Cari Nomor Invoice..." 
                        class="w-full pl-9 pr-3 py-2 rounded-md border border-gray-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-sm text-gray-900 dark:text-gray-100 focus:ring-primary-500 focus:border-primary-500"
                    />
                </div>

                <div>
                    <select 
                        v-model="statusFilter" 
                        @change="handleSearch"
                        class="w-full py-2 px-3 rounded-md border border-gray-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-sm text-gray-900 dark:text-gray-100 focus:ring-primary-500 focus:border-primary-500"
                    >
                        <option value="">Semua Status</option>
                        <option value="unpaid">Belum Dibayar</option>
                        <option value="partially_paid">Dibayar Sebagian</option>
                        <option value="paid">Lunas</option>
                        <option value="pending_verification">Menunggu Verifikasi</option>
                    </select>
                </div>

                <div class="flex gap-2">
                    <button 
                        @click="handleSearch" 
                        class="flex-1 bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-3 rounded-md text-sm transition-colors"
                    >
                        Cari
                    </button>
                    <button 
                        @click="resetFilters" 
                        class="px-3 py-2 border border-gray-300 dark:border-zinc-700 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-zinc-800 transition-colors"
                    >
                        Reset
                    </button>
                </div>

            </div>
        </div>

        <!-- Invoices Table -->
        <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 dark:bg-zinc-800/80 text-gray-600 dark:text-gray-400 font-semibold border-b border-gray-200 dark:border-zinc-800">
                        <tr>
                            <th class="py-3 px-4">No. Invoice</th>
                            <th class="py-3 px-4">Tgl Order</th>
                            <th class="py-3 px-4">Jatuh Tempo</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Total Tagihan</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-zinc-800">
                        <tr v-if="!invoices || !invoices.data || invoices.data.length === 0">
                            <td colspan="6" class="py-12 text-center text-gray-500 dark:text-gray-400">
                                Tidak ada tagihan faktur yang ditemukan.
                            </td>
                        </tr>
                        <tr 
                            v-for="inv in invoices?.data" 
                            :key="inv.invoice_id"
                            class="hover:bg-gray-50/50 dark:hover:bg-zinc-800/30 transition-colors"
                        >
                            <td class="py-3 px-4 font-semibold text-primary-600 dark:text-primary-400">
                                {{ inv.invoice_number }}
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                {{ new Date(inv.order_date).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' }) }}
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                {{ new Date(inv.due_date).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' }) }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span 
                                    class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                    :class="getStatusBadge(inv.status, inv.due_date).color"
                                >
                                    {{ getStatusBadge(inv.status, inv.due_date).label }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-gray-900 dark:text-white">
                                {{ formatCurrency(inv.total_amount) }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <Link 
                                    :href="route('client.invoices.show', inv.invoice_id)"
                                    class="inline-flex items-center gap-1 text-xs text-primary-600 hover:text-primary-700 font-medium py-1 px-2 rounded hover:bg-primary-50 dark:hover:bg-primary-950/40 transition-colors"
                                >
                                    <Eye class="w-3.5 h-3.5" /> Detail & Bayar
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div v-if="invoices?.links && invoices.links.length > 3" class="p-4 border-t border-gray-100 dark:border-zinc-800 flex justify-end gap-1">
                <template v-for="(link, i) in invoices.links" :key="i">
                    <Link 
                        v-if="link.url"
                        :href="link.url"
                        v-html="link.label"
                        class="px-3 py-1 rounded text-xs font-medium border"
                        :class="link.active ? 'bg-primary-600 text-white border-primary-600' : 'border-gray-200 text-gray-600 hover:bg-gray-50 dark:border-zinc-700 dark:text-gray-400'"
                    />
                    <span 
                        v-else 
                        v-html="link.label" 
                        class="px-3 py-1 rounded text-xs font-medium border border-gray-100 text-gray-300 dark:border-zinc-800 dark:text-zinc-600"
                    />
                </template>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
