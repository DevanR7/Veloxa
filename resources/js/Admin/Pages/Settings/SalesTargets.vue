<script setup>
import { ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import Card from 'primevue/card';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Button from 'primevue/button';
import InputNumber from 'primevue/inputnumber';
import Dropdown from 'primevue/dropdown';
import Dialog from 'primevue/dialog';
import { useToast } from 'primevue/usetoast';

const props = defineProps({
    targets: Array,
    branches: Array,
    filters: Object,
});

const toast = useToast();
const isDialogVisible = ref(false);

const form = useForm({
    year: props.filters.year,
    month: new Date().getMonth() + 1,
    branch_id: props.filters.branch_id,
    target_amount: 0,
});

const filterForm = useForm({
    year: props.filters.year,
    branch_id: props.filters.branch_id,
});

const months = [
    { name: 'Januari', value: 1 }, { name: 'Februari', value: 2 },
    { name: 'Maret', value: 3 }, { name: 'April', value: 4 },
    { name: 'Mei', value: 5 }, { name: 'Juni', value: 6 },
    { name: 'Juli', value: 7 }, { name: 'Agustus', value: 8 },
    { name: 'September', value: 9 }, { name: 'Oktober', value: 10 },
    { name: 'November', value: 11 }, { name: 'Desember', value: 12 },
];

const openDialog = (target = null) => {
    if (target) {
        form.year = target.year;
        form.month = target.month;
        form.branch_id = target.branch_id;
        form.target_amount = parseFloat(target.target_amount);
    } else {
        form.reset();
        form.year = filterForm.year;
        form.branch_id = filterForm.branch_id;
    }
    isDialogVisible.value = true;
};

const saveTarget = () => {
    form.post(route('sales-targets.store'), {
        preserveScroll: true,
        onSuccess: () => {
            isDialogVisible.value = false;
            toast.add({ severity: 'success', summary: 'Success', detail: 'Sales target saved.', life: 3000 });
        }
    });
};

const formatCurrency = (value) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR' }).format(value);
};

const applyFilters = () => {
    filterForm.get(route('sales-targets.index'), { preserveState: true });
};
</script>

<template>
    <AuthenticatedLayout title="Target Penjualan">
        <div class="p-6">
            <div class="flex justify-between items-center mb-6">
                <div>
                    <h2 class="text-2xl font-bold text-slate-800 dark:text-slate-100">Target Penjualan</h2>
                    <p class="text-slate-500 dark:text-slate-400">Atur target bulanan per cabang.</p>
                </div>
                <Button label="Set Target" icon="pi pi-plus" @click="openDialog()" />
            </div>

            <Card class="mb-6">
                <template #content>
                    <div class="flex gap-4 items-end">
                        <div class="flex-1">
                            <label class="block text-sm font-medium mb-1">Tahun</label>
                            <InputNumber v-model="filterForm.year" :useGrouping="false" class="w-full" @blur="applyFilters" />
                        </div>
                        <div class="flex-1">
                            <label class="block text-sm font-medium mb-1">Cabang</label>
                            <Dropdown v-model="filterForm.branch_id" :options="branches" optionLabel="branch_name" optionValue="branch_id" placeholder="Semua Cabang (Global)" showClear class="w-full" @change="applyFilters" />
                        </div>
                    </div>
                </template>
            </Card>

            <Card>
                <template #content>
                    <DataTable :value="targets" stripedRows>
                        <Column field="month" header="Bulan">
                            <template #body="{ data }">
                                {{ months.find(m => m.value === data.month)?.name }}
                            </template>
                        </Column>
                        <Column field="branch" header="Cabang">
                            <template #body="{ data }">
                                {{ data.branch ? data.branch.branch_name : 'Global (Semua Cabang)' }}
                            </template>
                        </Column>
                        <Column field="target_amount" header="Target Amount">
                            <template #body="{ data }">
                                <span class="font-bold text-green-600 dark:text-green-400">{{ formatCurrency(data.target_amount) }}</span>
                            </template>
                        </Column>
                        <Column header="Aksi">
                            <template #body="{ data }">
                                <Button icon="pi pi-pencil" text rounded @click="openDialog(data)" />
                            </template>
                        </Column>
                        <template #empty>
                            <div class="text-center p-4">Belum ada data target untuk filter ini.</div>
                        </template>
                    </DataTable>
                </template>
            </Card>

            <Dialog v-model:visible="isDialogVisible" modal header="Set Target Penjualan" :style="{ width: '400px' }">
                <div class="flex flex-col gap-4 py-4">
                    <div>
                        <label class="block text-sm font-medium mb-1">Cabang</label>
                        <Dropdown v-model="form.branch_id" :options="branches" optionLabel="branch_name" optionValue="branch_id" placeholder="Semua Cabang (Global)" showClear class="w-full" />
                    </div>
                    <div class="flex gap-4">
                        <div class="flex-1">
                            <label class="block text-sm font-medium mb-1">Tahun</label>
                            <InputNumber v-model="form.year" :useGrouping="false" class="w-full" />
                        </div>
                        <div class="flex-1">
                            <label class="block text-sm font-medium mb-1">Bulan</label>
                            <Dropdown v-model="form.month" :options="months" optionLabel="name" optionValue="value" class="w-full" />
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium mb-1">Target Amount (Rp)</label>
                        <InputNumber v-model="form.target_amount" mode="currency" currency="IDR" locale="id-ID" class="w-full" />
                    </div>
                </div>
                <template #footer>
                    <Button label="Batal" icon="pi pi-times" text @click="isDialogVisible = false" />
                    <Button label="Simpan" icon="pi pi-check" @click="saveTarget" :loading="form.processing" />
                </template>
            </Dialog>
        </div>
    </AuthenticatedLayout>
</template>
