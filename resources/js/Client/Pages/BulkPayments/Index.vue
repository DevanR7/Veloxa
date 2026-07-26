<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import { CheckCircle, Eye, Search, CreditCard } from 'lucide-vue-next';

const props = defineProps({
    bulkPayments: Object,
    filters: Object
});

const search = ref(props.filters?.search || '');

const handleSearch = () => {
    router.get(route('client.bulk-payments.index'), {
        search: search.value
    }, { preserveState: true, replace: true });
};

const resetFilters = () => {
    search.value = '';
    handleSearch();
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'pending_verification':
            return { label: 'Menunggu Verifikasi', color: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300' };
        case 'pending_gateway':
            return { label: 'Menunggu Gateway', color: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300' };
        case 'approved':
        case 'completed':
            return { label: 'Berhasil / Lunas', color: 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' };
        case 'rejected':
        case 'failed':
            return { label: 'Ditolak / Gagal', color: 'bg-red-100 text-red-800 dark:bg-red-900/40 dark:text-red-300' };
        default:
            return { label: status, color: 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300' };
    }
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Riwayat Pembayaran Batch" />

        <!-- Header -->
        <div class="mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white flex items-center gap-2">
                    <CheckCircle class="w-6 h-6 text-primary-600" />
                    Riwayat Pembayaran Batch
                </h1>
                <p class="text-gray-500 text-sm mt-1">Daftar transaksi pembayaran massal yang pernah Anda kirimkan.</p>
            </div>

            <Link :href="route('client.invoices.bulkPay.create')">
                <button class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-4 rounded-md text-sm flex items-center gap-2 transition-colors">
                    <CreditCard class="w-4 h-4" />
                    Bayar Batch Baru
                </button>
            </Link>
        </div>

        <!-- Filter Bar -->
        <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 p-4 mb-6">
            <div class="flex flex-col sm:flex-row gap-3">
                <div class="relative flex-1">
                    <Search class="w-4 h-4 absolute left-3 top-3 text-gray-400" />
                    <input 
                        type="text" 
                        v-model="search" 
                        @keyup.enter="handleSearch"
                        placeholder="Cari Nomor Pembayaran (BULK-...)" 
                        class="w-full pl-9 pr-3 py-2 rounded-md border border-gray-300 dark:border-zinc-700 bg-white dark:bg-zinc-900 text-sm text-gray-900 dark:text-gray-100 focus:ring-primary-500 focus:border-primary-500"
                    />
                </div>

                <div class="flex gap-2">
                    <button 
                        @click="handleSearch" 
                        class="bg-primary-600 hover:bg-primary-700 text-white font-medium py-2 px-4 rounded-md text-sm transition-colors"
                    >
                        Cari
                    </button>
                    <button 
                        @click="resetFilters" 
                        class="px-4 py-2 border border-gray-300 dark:border-zinc-700 rounded-md text-sm text-gray-600 dark:text-gray-400 hover:bg-gray-50 dark:hover:bg-zinc-800 transition-colors"
                    >
                        Reset
                    </button>
                </div>
            </div>
        </div>

        <!-- Table -->
        <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-gray-50 dark:bg-zinc-800/80 text-gray-600 dark:text-gray-400 font-semibold border-b border-gray-200 dark:border-zinc-800">
                        <tr>
                            <th class="py-3 px-4">No. Pembayaran Batch</th>
                            <th class="py-3 px-4">Tanggal Pembayaran</th>
                            <th class="py-3 px-4">Metode</th>
                            <th class="py-3 px-4 text-center">Status</th>
                            <th class="py-3 px-4 text-right">Total Pembayaran</th>
                            <th class="py-3 px-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-zinc-800">
                        <tr v-if="!bulkPayments || !bulkPayments.data || bulkPayments.data.length === 0">
                            <td colspan="6" class="py-12 text-center text-gray-500 dark:text-gray-400">
                                Tidak ada riwayat pembayaran batch yang ditemukan.
                            </td>
                        </tr>
                        <tr 
                            v-for="bp in bulkPayments?.data" 
                            :key="bp.bulk_invoice_payment_id"
                            class="hover:bg-gray-50/50 dark:hover:bg-zinc-800/30 transition-colors"
                        >
                            <td class="py-3 px-4 font-semibold text-primary-600 dark:text-primary-400">
                                {{ bp.payment_number }}
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                {{ new Date(bp.payment_date).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' }) }}
                            </td>
                            <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                {{ bp.payment_method?.name || 'Transfer Bank' }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <span 
                                    class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold"
                                    :class="getStatusBadge(bp.status).color"
                                >
                                    {{ getStatusBadge(bp.status).label }}
                                </span>
                            </td>
                            <td class="py-3 px-4 text-right font-bold text-gray-900 dark:text-white">
                                {{ formatCurrency(bp.total_amount) }}
                            </td>
                            <td class="py-3 px-4 text-center">
                                <Link 
                                    :href="route('client.bulk-payments.show', bp.bulk_invoice_payment_id)"
                                    class="inline-flex items-center gap-1 text-xs text-primary-600 hover:text-primary-700 font-medium py-1 px-2 rounded hover:bg-primary-50 dark:hover:bg-primary-950/40 transition-colors"
                                >
                                    <Eye class="w-3.5 h-3.5" /> Detail
                                </Link>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div v-if="bulkPayments?.links && bulkPayments.links.length > 3" class="p-4 border-t border-gray-100 dark:border-zinc-800 flex justify-end gap-1">
                <template v-for="(link, i) in bulkPayments.links" :key="i">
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
