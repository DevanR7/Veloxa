<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '../Layouts/AuthenticatedLayout.vue';
import { LayoutDashboard } from 'lucide-vue-next';

defineProps({
    client: Object,
    invoicesForCard: Array,
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Dashboard Klien" />

        <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-800 dark:text-white flex items-center gap-2">
                    <LayoutDashboard class="w-6 h-6 text-blue-600" />
                    Dashboard Klien
                </h1>
                <p class="text-gray-500 text-sm mt-1">Ringkasan aktivitas pesanan dan tagihan Anda.</p>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-100 dark:border-gray-700 p-6 flex items-center justify-center min-h-[300px]">
            <div class="text-center">
                <div class="w-16 h-16 bg-blue-100 dark:bg-blue-900/50 rounded-full flex items-center justify-center mx-auto mb-4">
                    <LayoutDashboard class="w-8 h-8 text-blue-600 dark:text-blue-400" />
                </div>
                <h2 class="text-lg font-semibold text-gray-800 dark:text-gray-100">Selamat Datang di Portal Klien B2B</h2>
                <p class="text-gray-500 mt-2 max-w-md mx-auto">Kami sedang dalam tahap transisi sistem ke platform baru. Beberapa fitur sedang dikembangkan.</p>
            </div>
        </div>

    </AuthenticatedLayout>
</template>

