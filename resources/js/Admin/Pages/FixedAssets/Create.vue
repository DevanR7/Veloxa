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
    assetAccounts: Array,
    cashAccounts: Array,
    contraAssetAccounts: Array,
    expenseAccounts: Array,
});

const form = useForm({
    asset_name: '',
    description: '',
    purchase_date: new Date(),
    purchase_cost: 0,
    salvage_value: 0,
    useful_life_months: 12, // Default 1 Tahun
    depreciation_method: 'straight_line',
    fixed_asset_account_id: null,
    cash_bank_account_id: null,
    accumulated_depreciation_account_id: null,
    depreciation_expense_account_id: null,
    is_migrated: false,
    accumulated_depreciation_at_migration: 0,
    action: 'draft'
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
    })).post(route('admin.fixed-assets.store'));
};
</script>

<template>
    <Head title="Registrasi Aset Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Beli / Catat Aset Tetap Baru" subtitle="Masukkan rincian aset dan petakan akun buku besar (COA) untuk jurnal otomatis.">
            <BackButton :href="route('admin.fixed-assets.index')" />
        </PageHeader>

        <form @submit.prevent="submit('active')" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            
            <div class="lg:col-span-7 space-y-6">
                <CardWrapper>
                    <CardSection title="Informasi Fisik & Perolehan" :icon="Building2">
                        <div class="space-y-4">
                            <TextInput v-model="form.asset_name" label="Nama / Tipe Aset *" placeholder="Cth: Toyota Avanza 2024 / MacBook Pro M3..." required :errorMessage="form.errors.asset_name" />
                            
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <DateInput v-model="form.purchase_date" label="Tanggal Pembelian *" required :errorMessage="form.errors.purchase_date" />
                                <CurrencyInput v-model="form.purchase_cost" label="Harga Beli (Rp) *" required :errorMessage="form.errors.purchase_cost" />
                            </div>
                            
                            <TextareaInput v-model="form.description" label="Deskripsi / Nomor Seri" placeholder="Spesifikasi, Plat Nomor, dll..." :rows="3" :errorMessage="form.errors.description" />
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
                        
                        <div v-if="form.salvage_value >= form.purchase_cost && form.purchase_cost > 0" class="mt-3 flex gap-2 text-[10px] text-red-600 bg-red-50 p-2 rounded border border-red-200">
                            <AlertTriangle :size="14" class="shrink-0" />
                            Peringatan: Nilai sisa (residu) tidak boleh lebih besar atau sama dengan harga perolehan.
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
                                <SelectInput v-model="form.fixed_asset_account_id" :options="formattedAssetAccounts" placeholder="Pilih Akun Aset..." required :filter="true" :errorMessage="form.errors.fixed_asset_account_id" />
                            </div>

                            <div v-if="!form.is_migrated" class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                                <label class="text-[10px] font-bold uppercase tracking-widest text-red-600">Akun Kas/Bank Keluar (Kredit) *</label>
                                <SelectInput v-model="form.cash_bank_account_id" :options="formattedCashAccounts" placeholder="Pilih Kas/Bank Pembayar..." :required="!form.is_migrated" :filter="true" :errorMessage="form.errors.cash_bank_account_id" />
                            </div>

                            <div v-if="!form.is_migrated" class="w-full border-t border-dashed border-indigo-200 dark:border-indigo-800 my-2"></div>

                            <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                                <label class="text-[10px] font-bold uppercase tracking-widest text-amber-600">Akun Beban Penyusutan *</label>
                                <p class="text-[9px] text-gray-500 mb-1 leading-none">Akan di-Debit saat proses penyusutan bulanan.</p>
                                <SelectInput v-model="form.depreciation_expense_account_id" :options="formattedExpenseAccounts" placeholder="Pilih Akun Beban..." required :filter="true" :errorMessage="form.errors.depreciation_expense_account_id" />
                            </div>

                            <div class="p-3 bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 shadow-sm space-y-1">
                                <label class="text-[10px] font-bold uppercase tracking-widest text-blue-600">Akun Akumulasi Penyusutan *</label>
                                <p class="text-[9px] text-gray-500 mb-1 leading-none">Akan di-Kredit saat proses penyusutan bulanan.</p>
                                <SelectInput v-model="form.accumulated_depreciation_account_id" :options="formattedContraAccounts" placeholder="Pilih Akun Akumulasi (Kontra Aset)..." required :filter="true" :errorMessage="form.errors.accumulated_depreciation_account_id" />
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <div class="flex flex-col sm:flex-row justify-end gap-3 pt-4">
                    <button type="button" @click="submit('draft')" :disabled="form.processing" class="w-full sm:w-auto px-6 py-3 rounded-lg font-bold text-gray-700 dark:text-gray-200 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-700 shadow-sm transition-all focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        Simpan Draft
                    </button>
                    <PrimaryButton type="submit" :icon="Save" label="Simpan & Post (Aktif)" :isLoading="form.processing" class="w-full sm:w-auto justify-center py-3 !bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md" />
                </div>
            </div>
            
        </form>
    </AuthenticatedLayout>
</template>