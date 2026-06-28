<script setup>
import { ref, watch, computed } from 'vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';

import { LineChart, Filter, Save, Building2 } from 'lucide-vue-next';

const props = defineProps({
    accounts: Array,
    budgets: Object,
    filters: Object,
    branches: Array,
});

const toast = useToast();

const MONTHS = [
    { value: 1, label: 'Januari' }, { value: 2, label: 'Februari' }, { value: 3, label: 'Maret' },
    { value: 4, label: 'April' }, { value: 5, label: 'Mei' }, { value: 6, label: 'Juni' },
    { value: 7, label: 'Juli' }, { value: 8, label: 'Agustus' }, { value: 9, label: 'September' },
    { value: 10, label: 'Oktober' }, { value: 11, label: 'November' }, { value: 12, label: 'Desember' },
];

const currentYear = new Date().getFullYear();
const years = Array.from({ length: 6 }, (_, i) => ({ value: currentYear - 2 + i, label: String(currentYear - 2 + i) }));

const selectedYear = ref(props.filters?.year ?? currentYear);
const selectedMonth = ref(props.filters?.month ?? (new Date().getMonth() + 1));
const selectedBranch = ref(props.filters?.branch_id ?? null);

const branchOptions = computed(() => props.branches.map(b => ({ value: b.id, label: b.name })));

const applyFilter = () => {
    router.get(route('admin.budgets.index'), {
        year: selectedYear.value,
        month: selectedMonth.value,
        branch_id: selectedBranch.value,
    }, { preserveState: true, replace: true });
};

// Build the editable form — a map of account_id → amount
const budgetAmounts = ref({});
props.accounts.forEach(acc => {
    const existing = props.budgets?.[acc.account_id];
    budgetAmounts.value[acc.account_id] = existing ? parseFloat(existing.amount) : 0;
});

watch(() => props.budgets, (newBudgets) => {
    props.accounts.forEach(acc => {
        const existing = newBudgets?.[acc.account_id];
        budgetAmounts.value[acc.account_id] = existing ? parseFloat(existing.amount) : 0;
    });
}, { deep: true });

const totalBudget = computed(() => Object.values(budgetAmounts.value).reduce((s, v) => s + (parseFloat(v) || 0), 0));

const isSaving = ref(false);

const saveBudgets = () => {
    isSaving.value = true;
    const budgetsPayload = props.accounts.map(acc => ({
        chart_of_account_id: acc.account_id,
        amount: budgetAmounts.value[acc.account_id] ?? 0,
    }));

    router.post(route('admin.budgets.store'), {
        year: selectedYear.value,
        month: selectedMonth.value,
        branch_id: selectedBranch.value,
        budgets: budgetsPayload,
    }, {
        onSuccess: () => toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Anggaran berhasil disimpan.', life: 3000 }),
        onError: () => toast.add({ severity: 'error', summary: 'Gagal', detail: 'Terjadi kesalahan saat menyimpan.', life: 3000 }),
        onFinish: () => { isSaving.value = false; },
    });
};

const selectedMonthLabel = computed(() => MONTHS.find(m => m.value == selectedMonth.value)?.label ?? '');
</script>

<template>
    <Head title="Anggaran (Budgets)" />
    <AuthenticatedLayout>
        <template #header>
            <PageHeader title="Anggaran (Budgets)" subtitle="Rencanakan dan kendalikan pengeluaran per periode." :icon="LineChart" />
        </template>

        <div class="p-6 max-w-6xl mx-auto space-y-6">

            <!-- Filter Bar -->
            <CardWrapper>
                <CardSection title="Filter Periode & Cabang" :icon="Filter">
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
                        <SelectInput label="Tahun" v-model="selectedYear" :options="years" />
                        <SelectInput label="Bulan" v-model="selectedMonth" :options="MONTHS" />
                        <SelectInput label="Cabang" v-model="selectedBranch" :options="branchOptions" placeholder="Semua Cabang" />
                        <PrimaryButton @click="applyFilter" class="h-10">
                            <Filter :size="16" class="mr-2" /> Terapkan Filter
                        </PrimaryButton>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Budget Table -->
            <CardWrapper>
                <CardSection :title="`Tabel Anggaran — ${selectedMonthLabel} ${selectedYear}`" :icon="Building2">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b dark:border-gray-700">
                                    <th class="py-3 px-4 text-left font-semibold text-gray-600 dark:text-gray-400">Kode Akun</th>
                                    <th class="py-3 px-4 text-left font-semibold text-gray-600 dark:text-gray-400">Nama Akun (Beban)</th>
                                    <th class="py-3 px-4 text-right font-semibold text-gray-600 dark:text-gray-400 w-60">Nominal Anggaran (Rp)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-if="accounts.length === 0">
                                    <td colspan="3" class="py-12 text-center text-gray-400 dark:text-gray-500">
                                        Tidak ada akun bertipe Beban. Tambahkan akun di Chart of Accounts terlebih dahulu.
                                    </td>
                                </tr>
                                <tr v-for="acc in accounts" :key="acc.account_id" class="border-b dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="py-3 px-4 font-mono text-gray-500 dark:text-gray-400">{{ acc.account_number }}</td>
                                    <td class="py-3 px-4 font-medium text-gray-800 dark:text-gray-200">{{ acc.account_name }}</td>
                                    <td class="py-3 px-4">
                                        <CurrencyInput 
                                            v-model="budgetAmounts[acc.account_id]" 
                                            class="text-right"
                                            placeholder="0"
                                        />
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot v-if="accounts.length > 0">
                                <tr class="bg-gray-50 dark:bg-gray-800/60 font-bold">
                                    <td colspan="2" class="py-4 px-4 text-right text-gray-700 dark:text-gray-200">TOTAL ANGGARAN</td>
                                    <td class="py-4 px-4 text-right text-blue-600 dark:text-blue-400 text-base">
                                        Rp {{ totalBudget.toLocaleString('id-ID') }}
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="flex justify-end mt-6 pt-4 border-t dark:border-gray-700">
                        <PrimaryButton @click="saveBudgets" :disabled="isSaving">
                            <Save :size="16" class="mr-2" />
                            {{ isSaving ? 'Menyimpan...' : 'Simpan Anggaran' }}
                        </PrimaryButton>
                    </div>
                </CardSection>
            </CardWrapper>

        </div>
    </AuthenticatedLayout>
</template>
