<script setup>
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import { Head, Link } from '@inertiajs/vue3';
import Badge from '@/Components/Badge.vue';
import { Plus } from 'lucide-vue-next';

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(value || 0);
};

const formatDate = (dateString) => {
    if (!dateString) return '-';
    return new Date(dateString).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' });
};

defineProps({
    usages: Object,
});
</script>

<template>
    <Head title="Pemakaian Material Proyek" />
    <AuthenticatedLayout>
        <PageHeader 
            title="Pemakaian Material Proyek" 
            subtitle="Pencatatan konsumsi bahan baku dan pembebanan biaya material ke proyek kerja."
        >
            <Link :href="route('admin.project-material-usages.create')">
                <PrimaryButton :icon="Plus" label="Input Pemakaian" />
            </Link>
        </PageHeader>

        <div class="space-y-6">
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-sm rounded-lg border border-gray-150 dark:border-gray-800">
                <div class="p-6 text-gray-900 dark:text-gray-100 overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-700 dark:text-gray-300 uppercase bg-gray-50 dark:bg-gray-800 border-b dark:border-gray-700">
                            <tr>
                                <th class="px-4 py-3">No. PMU</th>
                                <th class="px-4 py-3">Proyek</th>
                                <th class="px-4 py-3">Tanggal</th>
                                <th class="px-4 py-3">Total Biaya (HPP)</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="usage in usages.data" :key="usage.project_material_usage_id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ usage.usage_number }}</td>
                                <td class="px-4 py-3">{{ usage.project?.name }}</td>
                                <td class="px-4 py-3">{{ formatDate(usage.usage_date) }}</td>
                                <td class="px-4 py-3">{{ formatCurrency(usage.total_cost) }}</td>
                                <td class="px-4 py-3">
                                    <Badge :type="usage.status === 'posted' ? 'success' : 'default'">{{ usage.status }}</Badge>
                                </td>
                            </tr>
                            <tr v-if="usages.data.length === 0">
                                <td colspan="5" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">Belum ada data pemakaian material proyek.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
