<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Badge from 'primevue/badge';
import TableActionButton from '@/Components/UI/TableActionButton.vue';

const props = defineProps({
    ranges: Array
});

const toast = useToast();
const form = useForm({});

const deleteRange = (id) => {
    if (confirm('Are you sure you want to delete this range?')) {
        form.delete(route('admin.efaktur-ranges.destroy', id), {
            preserveScroll: true,
            onSuccess: () => {
                toast.add({ severity: 'success', summary: 'Success', detail: 'Range deleted successfully', life: 3000 });
            },
            onError: () => {
                toast.add({ severity: 'error', summary: 'Error', detail: 'Failed to delete range', life: 3000 });
            }
        });
    }
};

const columns = [
    { field: 'prefix', header: 'Prefix' },
    { field: 'start_number', header: 'Start Number' },
    { field: 'end_number', header: 'End Number' },
    { field: 'current_number', header: 'Current Number' },
    { field: 'issue_date', header: 'Issue Date' },
    { field: 'is_active', header: 'Status' }
];
</script>

<template>
    <Head title="e-Faktur NSFP Ranges" />

    <AuthenticatedLayout>
        <PageHeader title="e-Faktur NSFP Ranges" subtitle="Manage Nomor Seri Faktur Pajak ranges from DJP.">
            <template #actions>
                <Link :href="route('admin.efaktur-ranges.create')">
                    <PrimaryButton icon="pi pi-plus">Add NSFP Range</PrimaryButton>
                </Link>
            </template>
        </PageHeader>

        <CardWrapper>
            <DataTable :data="ranges" :columns="columns">
                <template #cell-is_active="{ row }">
                    <Badge :value="row.is_active ? 'Active' : 'Inactive'" :severity="row.is_active ? 'success' : 'secondary'" />
                </template>
                <template #actions="{ row }">
                    <div class="flex items-center gap-2">
                        <Link :href="route('admin.efaktur-ranges.edit', row.efaktur_range_id)">
                            <TableActionButton icon="pi pi-pencil" tooltip="Edit" />
                        </Link>
                        <TableActionButton icon="pi pi-trash" tooltip="Delete" @click="deleteRange(row.efaktur_range_id)" class="text-red-600 hover:text-red-700 hover:bg-red-50" />
                    </div>
                </template>
            </DataTable>
        </CardWrapper>
    </AuthenticatedLayout>
</template>
