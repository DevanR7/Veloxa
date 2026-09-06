<script setup>
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import Badge from '@/Components/Badge.vue';

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(value || 0);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' });
};

defineProps({
    project: Object,
    metrics: Object,
});
</script>

<template>
    <Head :title="`Detail Proyek - ${project.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    Detail Proyek: {{ project.project_number }}
                </h2>
                <Badge :type="project.status === 'active' ? 'success' : 'default'">{{ project.status }}</Badge>
            </div>
        </template>

        <div class="py-6">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Info Section -->
                <div class="bg-white p-6 rounded-lg shadow grid grid-cols-2 gap-4">
                    <div>
                        <h3 class="text-sm text-gray-500">Nama Proyek</h3>
                        <p class="font-medium text-lg">{{ project.name }}</p>
                        
                        <h3 class="text-sm text-gray-500 mt-4">Klien</h3>
                        <p class="font-medium">{{ project.client?.client_name || project.client?.name }}</p>
                    </div>
                    <div>
                        <h3 class="text-sm text-gray-500">Timeline</h3>
                        <p class="font-medium">{{ formatDate(project.start_date) }} - {{ project.end_date ? formatDate(project.end_date) : 'Berjalan' }}</p>
                        
                        <h3 class="text-sm text-gray-500 mt-4">Manajer / PIC</h3>
                        <p class="font-medium">{{ project.manager ? `${project.manager.first_name} ${project.manager.last_name}` : '-' }}</p>
                    </div>
                </div>

                <!-- P&L Dashboard -->
                <h3 class="text-lg font-bold mt-6">Project Profitability (Real-time P&L)</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="bg-blue-50 p-6 rounded-lg border border-blue-100">
                        <h4 class="text-sm text-blue-700 font-semibold mb-1">Total Pendapatan (Invoices Paid)</h4>
                        <p class="text-2xl font-bold text-blue-900">{{ formatCurrency(metrics.totalRevenue) }}</p>
                    </div>
                    <div class="bg-red-50 p-6 rounded-lg border border-red-100">
                        <h4 class="text-sm text-red-700 font-semibold mb-1">Total Biaya & Pengeluaran</h4>
                        <p class="text-xl font-bold text-red-900">{{ formatCurrency(metrics.totalCost) }}</p>
                        <div class="mt-2 text-xs text-red-800 space-y-1">
                            <p>Kas Keluar/Expense: {{ formatCurrency(metrics.totalExpense) }}</p>
                            <p>Purchase Orders (PO): {{ formatCurrency(metrics.totalPO) }}</p>
                            <p>Material/Stok Keluar: {{ formatCurrency(metrics.totalMaterial) }}</p>
                        </div>
                    </div>
                    <div :class="['p-6 rounded-lg border', metrics.profit >= 0 ? 'bg-green-50 border-green-100' : 'bg-orange-50 border-orange-100']">
                        <h4 :class="['text-sm font-semibold mb-1', metrics.profit >= 0 ? 'text-green-700' : 'text-orange-700']">Laba / (Rugi) Bersih</h4>
                        <p :class="['text-3xl font-bold', metrics.profit >= 0 ? 'text-green-900' : 'text-orange-900']">{{ formatCurrency(metrics.profit) }}</p>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
