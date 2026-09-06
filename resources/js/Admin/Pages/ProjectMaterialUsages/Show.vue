<script setup>
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import Badge from '@/Components/Badge.vue';

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(value || 0);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' });
};

defineProps({
    usage: Object,
});
</script>

<template>
    <Head :title="`Pemakaian Material: ${usage.usage_number}`" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link :href="route('admin.project-material-usages.index')" class="text-gray-500 hover:text-gray-700">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Detail Pemakaian Material</h2>
                <Badge :type="usage.status === 'posted' ? 'success' : 'default'">{{ usage.status }}</Badge>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6">
                        <h3 class="text-lg font-medium mb-4 pb-2 border-b">Informasi Pemakaian</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-y-4 gap-x-8">
                            <div>
                                <p class="text-sm text-gray-500">Nomor PMU</p>
                                <p class="font-medium text-gray-900">{{ usage.usage_number }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Proyek</p>
                                <p class="font-medium text-gray-900">
                                    <Link :href="route('admin.projects.show', usage.project_id)" class="text-blue-600 hover:underline">
                                        {{ usage.project?.project_number }} - {{ usage.project?.name }}
                                    </Link>
                                </p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Tanggal Pemakaian</p>
                                <p class="font-medium text-gray-900">{{ formatDate(usage.usage_date) }}</p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-500">Dicatat Oleh</p>
                                <p class="font-medium text-gray-900">{{ usage.issuer?.full_name || 'System' }}</p>
                            </div>
                            <div class="md:col-span-2" v-if="usage.notes">
                                <p class="text-sm text-gray-500">Catatan</p>
                                <p class="text-gray-900 bg-gray-50 p-3 rounded-md mt-1">{{ usage.notes }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 overflow-x-auto">
                        <h3 class="text-lg font-medium mb-4 pb-2 border-b">Rincian Material/Barang</h3>
                        <table class="w-full text-sm text-left">
                            <thead class="text-xs text-gray-700 uppercase bg-gray-50 border-b">
                                <tr>
                                    <th class="px-4 py-3">No</th>
                                    <th class="px-4 py-3">Material/Barang</th>
                                    <th class="px-4 py-3 text-right">Kuantitas</th>
                                    <th class="px-4 py-3 text-right">HPP Satuan</th>
                                    <th class="px-4 py-3 text-right">Subtotal HPP</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, idx) in usage.items" :key="item.item_id" class="border-b">
                                    <td class="px-4 py-3 text-gray-500">{{ idx + 1 }}</td>
                                    <td class="px-4 py-3 font-medium">
                                        {{ item.product?.product_code }} - {{ item.product?.product_name }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-medium">
                                        {{ Number(item.quantity).toLocaleString('id-ID') }} {{ item.unit?.short_name }}
                                    </td>
                                    <td class="px-4 py-3 text-right text-gray-600">{{ formatCurrency(item.unit_cost) }}</td>
                                    <td class="px-4 py-3 text-right font-medium">{{ formatCurrency(item.subtotal) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="bg-gray-50 font-bold text-gray-900 border-t-2 border-gray-200">
                                    <td colspan="4" class="px-4 py-3 text-right">Total Biaya Pemakaian:</td>
                                    <td class="px-4 py-3 text-right text-lg text-blue-700">{{ formatCurrency(usage.total_cost) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
