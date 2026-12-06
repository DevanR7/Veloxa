<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import { CheckCircle, ArrowLeft, Calendar, Building2, FileText, Image } from 'lucide-vue-next';

const props = defineProps({
    bulkPayment: Object,
    invoices: Array
});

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
        <Head :title="`Detail Pembayaran Batch #${bulkPayment?.payment_number}`" />

        <!-- Header -->
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 mb-1">
                    <Link :href="route('client.bulk-payments.index')" class="text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                        <ArrowLeft class="w-5 h-5" />
                    </Link>
                    <h1 class="text-2xl font-bold text-gray-800 dark:text-white flex items-center gap-2">
                        <CheckCircle class="w-6 h-6 text-primary-600" />
                        Pembayaran Batch {{ bulkPayment?.payment_number }}
                    </h1>
                </div>
                <p class="text-gray-500 text-sm pl-7">Rincian faktur yang dibayar dalam transaksi ini.</p>
            </div>

            <div>
                <span 
                    class="px-3 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider"
                    :class="getStatusBadge(bulkPayment?.status).color"
                >
                    {{ getStatusBadge(bulkPayment?.status).label }}
                </span>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Information Card -->
                <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 p-6">
                    <h3 class="font-bold text-gray-800 dark:text-gray-100 text-sm mb-4 pb-2 border-b border-gray-100 dark:border-zinc-800 flex items-center gap-2">
                        <Calendar class="w-4 h-4 text-primary-600" />
                        Informasi Pembayaran Batch
                    </h3>

                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4 text-sm">
                        <div>
                            <p class="text-xs text-gray-500 mb-0.5">No. Batch</p>
                            <p class="font-semibold text-gray-900 dark:text-white">{{ bulkPayment?.payment_number }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-0.5">Tgl Pembayaran</p>
                            <p class="font-semibold text-gray-900 dark:text-white">
                                {{ new Date(bulkPayment?.payment_date).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' }) }}
                            </p>
                        </div>
                        <div>
                            <p class="text-xs text-gray-500 mb-0.5">Metode Pembayaran</p>
                            <p class="font-semibold text-gray-900 dark:text-white">
                                {{ bulkPayment?.payment_method?.name || 'Transfer Bank' }}
                            </p>
                        </div>
                        <div v-if="bulkPayment?.reference_number">
                            <p class="text-xs text-gray-500 mb-0.5">No. Referensi Bank</p>
                            <p class="font-semibold text-gray-900 dark:text-white">{{ bulkPayment.reference_number }}</p>
                        </div>
                        <div v-if="bulkPayment?.company_bank_account">
                            <p class="text-xs text-gray-500 mb-0.5">Bank Tujuan</p>
                            <p class="font-semibold text-gray-900 dark:text-white">
                                {{ bulkPayment.company_bank_account.bank_name }} - {{ bulkPayment.company_bank_account.account_number }}
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Invoices Covered Table -->
                <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 p-6">
                    <h3 class="font-bold text-gray-800 dark:text-gray-100 text-sm mb-4 pb-2 border-b border-gray-100 dark:border-zinc-800 flex items-center gap-2">
                        <FileText class="w-4 h-4 text-primary-600" />
                        Daftar Invoice yang Dibayar
                    </h3>

                    <div class="overflow-x-auto border border-gray-200 dark:border-zinc-800 rounded-lg">
                        <table class="w-full text-left text-sm">
                            <thead class="bg-gray-50 dark:bg-zinc-800/80 text-gray-600 dark:text-gray-400 font-semibold border-b border-gray-200 dark:border-zinc-800">
                                <tr>
                                    <th class="py-3 px-4">No. Invoice</th>
                                    <th class="py-3 px-4">Tgl Order</th>
                                    <th class="py-3 px-4 text-right">Total Faktur</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 dark:divide-zinc-800">
                                <tr v-for="inv in invoices" :key="inv.invoice_id" class="hover:bg-gray-50/50 dark:hover:bg-zinc-800/30">
                                    <td class="py-3 px-4 font-semibold text-primary-600 dark:text-primary-400">
                                        <Link :href="route('client.invoices.show', inv.invoice_id)" class="hover:underline">
                                            {{ inv.invoice_number }}
                                        </Link>
                                    </td>
                                    <td class="py-3 px-4 text-gray-600 dark:text-gray-300">
                                        {{ new Date(inv.order_date).toLocaleDateString('id-ID', { year: 'numeric', month: 'short', day: 'numeric' }) }}
                                    </td>
                                    <td class="py-3 px-4 text-right font-bold text-gray-900 dark:text-white">
                                        {{ formatCurrency(inv.total_amount) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Proof of Payment Image -->
                <div v-if="bulkPayment?.proof_of_payment_path" class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 p-6">
                    <h3 class="font-bold text-gray-800 dark:text-gray-100 text-sm mb-3 flex items-center gap-2">
                        <Image class="w-4 h-4 text-primary-600" />
                        Bukti Pembayaran
                    </h3>
                    <div class="max-w-md rounded-lg overflow-hidden border border-gray-200 dark:border-zinc-700">
                        <img :src="`/private-files/${bulkPayment.proof_of_payment_path}`" alt="Bukti Pembayaran" class="w-full object-cover" />
                    </div>
                </div>

            </div>

            <div class="lg:col-span-1 space-y-6">
                <div class="bg-white dark:bg-zinc-900 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 p-6">
                    <h3 class="font-bold text-gray-800 dark:text-gray-100 text-sm mb-4 pb-2 border-b border-gray-100 dark:border-zinc-800">
                        Total Transaksi
                    </h3>

                    <div class="space-y-3">
                        <div class="flex justify-between text-sm text-gray-600 dark:text-gray-400">
                            <span>Jumlah Faktur</span>
                            <span class="font-semibold text-gray-900 dark:text-white">{{ invoices?.length || 0 }} Faktur</span>
                        </div>
                        <hr class="border-gray-100 dark:border-zinc-800 my-2" />
                        <div class="flex justify-between text-base font-bold text-gray-900 dark:text-white">
                            <span>Total Pembayaran</span>
                            <span class="text-primary-600 dark:text-primary-400">{{ formatCurrency(bulkPayment?.total_amount) }}</span>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </AuthenticatedLayout>
</template>
