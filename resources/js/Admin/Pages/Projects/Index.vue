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
    projects: Object,
    filters: Object,
});
</script>

<template>
    <Head title="Manajemen Proyek" />
    <AuthenticatedLayout>
        <PageHeader 
            title="Proyek & Job Order" 
            subtitle="Kelola dan pantau proyek kerja, estimasi anggaran, dan status pelaksanaan."
        >
            <Link :href="route('admin.projects.create')">
                <PrimaryButton :icon="Plus" label="Tambah Proyek Baru" />
            </Link>
        </PageHeader>

        <div class="space-y-6">
            <div class="bg-white dark:bg-gray-900 overflow-hidden shadow-sm rounded-lg border border-gray-150 dark:border-gray-800">
                <div class="p-6 text-gray-900 dark:text-gray-100 overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-xs text-gray-700 dark:text-gray-300 uppercase bg-gray-50 dark:bg-gray-800 border-b dark:border-gray-700">
                            <tr>
                                <th class="px-4 py-3">No. Proyek</th>
                                <th class="px-4 py-3">Nama Proyek</th>
                                <th class="px-4 py-3">Klien</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Estimasi Budget</th>
                                <th class="px-4 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="project in projects.data" :key="project.project_id" class="hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ project.project_number }}</td>
                                <td class="px-4 py-3">{{ project.name }}</td>
                                <td class="px-4 py-3">{{ project.client?.client_name || project.client?.name }}</td>
                                <td class="px-4 py-3">
                                    <Badge :type="project.status === 'active' ? 'success' : 'default'">{{ project.status }}</Badge>
                                </td>
                                <td class="px-4 py-3 text-right">{{ formatCurrency(project.estimated_budget) }}</td>
                                <td class="px-4 py-3 text-center space-x-2">
                                    <Link :href="route('admin.projects.show', project.project_id)" class="text-blue-600 dark:text-blue-400 hover:underline">Detail P&L</Link>
                                </td>
                            </tr>
                            <tr v-if="projects.data.length === 0">
                                <td colspan="6" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">Belum ada proyek.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
