<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';

import { Save, Building2, Calculator, BookOpen, AlertTriangle, Clock } from 'lucide-vue-next';

const props = defineProps({
    fixedAsset: Object,
    assetAccounts: Array,
    cashAccounts: Array,
    contraAssetAccounts: Array,
    expenseAccounts: Array,
});

const form = useForm({
    asset_name: props.fixedAsset.asset_name,
    description: props.fixedAsset.description || '',
    purchase_date: new Date(props.fixedAsset.purchase_date),
    purchase_cost: parseFloat(props.fixedAsset.purchase_cost),
    salvage_value: parseFloat(props.fixedAsset.salvage_value),
    useful_life_months: props.fixedAsset.useful_life_months,
    depreciation_method: props.fixedAsset.depreciation_method,
    fixed_asset_account_id: props.fixedAsset.fixed_asset_account_id,
    cash_bank_account_id: props.fixedAsset.cash_bank_account_id,
    accumulated_depreciation_account_id: props.fixedAsset.accumulated_depreciation_account_id,
    depreciation_expense_account_id: props.fixedAsset.depreciation_expense_account_id,
    is_migrated: Boolean(props.fixedAsset.is_migrated),
    accumulated_depreciation_at_migration: props.fixedAsset.accumulated_depreciation_at_migration || 0,
    action: props.fixedAsset.status === 'draft' ? 'draft' : 'active'
});

const methodOptions = [
    { label: 'Garis Lurus (Straight Line)', value: 'straight_line' },
    { label: 'Saldo Menurun Ganda (Double Declining)', value: 'double_declining' },
];

const mapAccounts = (accounts) => accounts.map(acc => ({
    label: `${acc.account_number} - ${acc.account_name}`,
    value: acc.account_id
}));

const formattedAssetAccounts = computed(() => mapAccounts(props.assetAccounts));
const formattedCashAccounts = computed(() => mapAccounts(props.cashAccounts));
const formattedContraAccounts = computed(() => mapAccounts(props.contraAssetAccounts));
const formattedExpenseAccounts = computed(() => mapAccounts(props.expenseAccounts));

const submit = (actionType) => {
    form.action = actionType;

    const parseDate = (dObj) => {
        if (!dObj) return null;
        const d = new Date(dObj);
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    };

    form.transform((data) => ({
        ...data,
        purchase_date: parseDate(data.purchase_date)
    })).put(route('admin.fixed-assets.update', props.fixedAsset.asset_id));
};
</script>

<template>
    <Head :title="`Ubah Aset: ${fixedAsset.asset_name}`" />

    <AuthenticatedLayout>
        <PageHeader title="Ubah Data Aset Tetap" subtitle="Perbarui rincian fisik, parameter, atau pemetaan COA sebelum aset mulai disusutkan.">
            <BackButton :href="route('admin.fixed-assets.index')" />
        </PageHeader>

        <form @submit.prevent="submit('active')" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            <div class="lg:col-span-7 space-y-6">
                <CardWrapper>
                    <CardSection title="Informasi Fisik & Perolehan" :icon="Building2">
                        <div class="space-y-4">
                            <TextInput v-model="form.asset_name" label="Nama / Tipe Aset *" required :errorMessage="form.errors.asset_name" />
                            
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <DateInput v-model="form.purchase_date" label="Tanggal Pembelian *" required :errorMessage="form.errors.purchase_date" />
                                <CurrencyInput v-model="form.purchase_cost" label="Harga Beli (Rp) *" required :errorMessage="form.errors.purchase_cost" />
                            </div>
                            
                            <TextareaInput v-model="form.description" label="Deskripsi / Nomor Seri" :rows="3" :errorMessage="form.errors.description" />
                        </div>
                    </CardSection>
                </CardWrapper>

                <CardWrapper>
                    <CardSection title="Parameter Penyusutan (Depresiasi)" :icon="Calculator">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <SelectInput v-model="form.depreciation_method" :options="methodOptions" label="Metode Penyusutan *" required class="sm:col-span-2" />
                            <TextInput type="number" v-model="form.useful_life_months" label="Masa Pakai (Bulan) *" min="1" required suffix="Bulan" :errorMessage="form.errors.useful_life_months" />
                            <CurrencyInput v-model="form.salvage_value" label="Nilai Sisa / Residu (Rp) *" required :errorMessage="form.errors.salvage_value" />
                        </div>
                    </CardSection>
                </CardWrapper>

                <CardWrapper>
                    <CardSection title="Migrasi Aset Lama (Opsional)" :icon="Clock">
                        <div class="flex items-center gap-2 mb-4">
                            <input type="checkbox" id="is_migrated" v-model="form.is_migrated" class="w-4 h-4 rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" />
                            <label for="is_migrated" class="text-sm font-medium text-gray-700 dark:text-gray-300 cursor-pointer">
                                Aset ini adalah hasil migrasi dari sistem lama (Bukan pembelian baru).
                            </label>
                        </div>
                        <div v-if="form.is_migrated" class="p-4 bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 rounded-lg">
                            <p class="text-xs text-amber-700 dark:text-amber-400 mb-3 font-medium">Sistem tidak akan membuat Jurnal Pembelian baru karena saldo aset diasumsikan sudah dimasukkan lewat Saldo Awal (Opening Balance).</p>
                            <CurrencyInput v-model="form.accumulated_depreciation_at_migration" label="Total Akumulasi Penyusutan Berjalan (Sistem Lama)" :required="form.is_migrated" :errorMessage="form.errors.accumulated_depreciation_at_migration" />
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <div class="lg:col-span-5 space-y-6">
                <CardWrapper class="bg-indigo-50/30 dark:bg-indigo-900/10 border-indigo-100 dark:border-indigo-900/50">
                    <CardSection title="Pemetaan Akun Buku Besar (COA)" :icon="BookOpen">
                        <div class="space-y-4">
                            <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                                <label class="text-[10px] font-bold uppercase tracking-widest text-indigo-600">Akun Aset Tetap (Debit) *</label>
                                <SelectInput v-model="form.fixed_asset_account_id" :options="formattedAssetAccounts" required :filter="true" />
                            </div>

                            <div v-if="!form.is_migrated" class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                                <label class="text-[10px] font-bold uppercase tracking-widest text-red-600">Akun Kas/Bank Keluar (Kredit) *</label>
                                <SelectInput v-model="form.cash_bank_account_id" :options="formattedCashAccounts" :required="!form.is_migrated" :filter="true" />
                            </div>

                            <div v-if="!form.is_migrated" class="w-full border-t border-dashed border-indigo-200 dark:border-indigo-800 my-2"></div>

                            <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                                <label class="text-[10px] font-bold uppercase tracking-widest text-amber-600">Akun Beban Penyusutan *</label>
                                <SelectInput v-model="form.depreciation_expense_account_id" :options="formattedExpenseAccounts" required :filter="true" />
                            </div>

                            <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                                <label class="text-[10px] font-bold uppercase tracking-widest text-blue-600">Akun Akumulasi Penyusutan *</label>
                                <SelectInput v-model="form.accumulated_depreciation_account_id" :options="formattedContraAccounts" required :filter="true" />
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <div class="flex flex-col sm:flex-row justify-end gap-3 pt-4">
                    <button type="button" @click="submit('draft')" :disabled="form.processing" class="w-full sm:w-auto px-6 py-3 rounded-lg font-bold text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 shadow-sm transition-all focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        Simpan Draft
                    </button>
                    <PrimaryButton type="submit" :icon="Save" label="Perbarui & Aktifkan" :isLoading="form.processing" class="w-full sm:w-auto justify-center py-3 !bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md" />
                </div>
            </div>
            
        </form>
    </AuthenticatedLayout>
</template>