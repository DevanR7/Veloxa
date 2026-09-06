<script setup>
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, Link } from '@inertiajs/vue3';

const props = defineProps({
    project: Object,
    clients: Array,
    managers: Array,
});

const form = useForm({
    name: props.project.name || '',
    client_id: props.project.client_id || '',
    manager_id: props.project.manager_id || '',
    start_date: props.project.start_date ? props.project.start_date.split('T')[0] : '',
    end_date: props.project.end_date ? props.project.end_date.split('T')[0] : '',
    estimated_budget: props.project.estimated_budget || 0,
    estimated_revenue: props.project.estimated_revenue || 0,
    status: props.project.status || 'draft',
    description: props.project.description || '',
});

const submit = () => {
    form.put(route('admin.projects.update', props.project.project_id));
};
</script>

<template>
    <Head :title="`Edit Proyek: ${project.name}`" />
    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center gap-4">
                <Link :href="route('admin.projects.show', project.project_id)" class="text-gray-500 hover:text-gray-700">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" /></svg>
                </Link>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">Edit Proyek: {{ project.project_number }}</h2>
            </div>
        </template>
        <div class="py-6 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow sm:rounded-lg">
                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium">Nama Proyek *</label>
                        <input v-model="form.name" type="text" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required />
                        <p v-if="form.errors.name" class="text-red-500 text-xs mt-1">{{ form.errors.name }}</p>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium">Klien *</label>
                            <select v-model="form.client_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                                <option value="">-- Pilih Klien --</option>
                                <option v-for="c in clients" :value="c.client_id">{{ c.client_name }}</option>
                            </select>
                            <p v-if="form.errors.client_id" class="text-red-500 text-xs mt-1">{{ form.errors.client_id }}</p>
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Manajer Proyek</label>
                            <select v-model="form.manager_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                                <option value="">-- Tidak Ada --</option>
                                <option v-for="m in managers" :value="m.id">{{ m.first_name }} {{ m.last_name }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium">Tanggal Mulai *</label>
                            <input v-model="form.start_date" type="date" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required />
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Tanggal Selesai (Estimasi)</label>
                            <input v-model="form.end_date" type="date" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" />
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium">Estimasi Budget Biaya</label>
                            <input v-model="form.estimated_budget" type="number" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium">Estimasi Pendapatan</label>
                            <input v-model="form.estimated_revenue" type="number" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Status *</label>
                        <select v-model="form.status" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" required>
                            <option value="draft">Draft</option>
                            <option value="active">Aktif</option>
                            <option value="on_hold">Ditangguhkan</option>
                            <option value="completed">Selesai</option>
                            <option value="cancelled">Dibatalkan</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium">Deskripsi / Lingkup Pekerjaan</label>
                        <textarea v-model="form.description" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" placeholder="Opsional..."></textarea>
                    </div>
                    <div class="pt-4 flex justify-end gap-3">
                        <Link :href="route('admin.projects.show', project.project_id)" class="px-4 py-2 border border-gray-300 rounded-md text-sm hover:bg-gray-50">Batal</Link>
                        <button type="submit" :disabled="form.processing" class="px-4 py-2 bg-blue-600 text-white rounded-md hover:bg-blue-700">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
