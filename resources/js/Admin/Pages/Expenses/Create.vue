<script setup>
import { computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';

import { Save, ReceiptText, Zap } from 'lucide-vue-next';

const props = defineProps({ expenseAccounts: Array, cashAccounts: Array, costCenters: Array });

const form = useForm({
    expense_date: new Date(), amount: 0, description: '', reference_number: '',
    chart_of_account_id: null, cash_bank_account_id: null, cost_center_id: null,
    attachment: null
});

const formattedExpenseAccounts = computed(() => props.expenseAccounts.map(acc => ({ label: `${acc.account_number} - ${acc.account_name}`, value: acc.account_id })));
const formattedCashAccounts = computed(() => props.cashAccounts.map(acc => ({ label: `${acc.account_number} - ${acc.account_name}`, value: acc.account_id })));
const formattedCostCenters = computed(() => props.costCenters.map(cc => ({ label: `${cc.code} - ${cc.name}`, value: cc.id })));

const submit = () => {
    if (form.amount <= 0) return alert("Nominal pengeluaran harus lebih dari Rp 0.");
    const parseDate = (dObj) => `${dObj.getFullYear()}-${String(dObj.getMonth() + 1).padStart(2, '0')}-${String(dObj.getDate()).padStart(2, '0')}`;
    form.transform((data) => ({ ...data, expense_date: parseDate(data.expense_date) })).post(route('admin.expenses.store'));
};
</script>

<template>
    <Head title="Catat Pengeluaran Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Pencatatan Biaya (Expense)" subtitle="Bukukan pengeluaran operasional harian perusahaan.">
            <BackButton :href="route('admin.expenses.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="pb-20">
            <CardWrapper class="p-6 border-t-4 border-t-red-500 max-w-5xl mx-auto shadow-sm">
                
                <div class="grid grid-cols-1 md:grid-cols-12 gap-5 mb-6">
                    <div class="md:col-span-5">
                        <CurrencyInput v-model="form.amount" label="Nominal Biaya Keluar (Rp) *" required class="text-2xl !text-red-600 font-black" />
                    </div>
                    <div class="md:col-span-3">
                        <DateInput v-model="form.expense_date" label="Tanggal Dokumen *" required />
                    </div>
                    <div class="md:col-span-4">
                        <TextInput v-model="form.reference_number" label="Nomor Referensi Struk" placeholder="Opsional (Cth: INV-123)" />
                    </div>
                    <div class="md:col-span-12">
                        <TextareaInput v-model="form.description" label="Keterangan Pengeluaran / Memo *" placeholder="Cth: Pembayaran tagihan listrik kantor pusat bulan berjalan..." required :rows="2" />
                    </div>
                </div>

                <div class="border-t border-gray-100 dark:border-gray-800 my-6"></div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-5">
                    <div class="space-y-5">
                        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-widest flex items-center gap-1"><ReceiptText :size="14"/> Pemetaan Akuntansi</h3>
                        <SelectInput v-model="form.chart_of_account_id" :options="formattedExpenseAccounts" label="Kategori Biaya (Akun Beban) *" required filter />
                        <SelectInput v-model="form.cash_bank_account_id" :options="formattedCashAccounts" label="Sumber Dana (Kas/Bank Keluar) *" required filter />
                        <SelectInput v-model="form.cost_center_id" :options="formattedCostCenters" label="Pusat Biaya (Cost Center)" filter placeholder="Alokasikan ke divisi..." />
                    </div>
                    
                    <div class="space-y-5">
                        <h3 class="text-xs font-bold text-gray-500 uppercase tracking-widest flex items-center gap-1"><ReceiptText :size="14"/> Lampiran Pendukung</h3>
                        <ImageCropperInput v-model="form.attachment" label="Unggah Foto Struk/Nota Fisik (Opsional)" />
                    </div>
                </div>

            </CardWrapper>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t shadow-2xl flex justify-between items-center px-8">
                <div class="flex items-center gap-2 text-xs font-bold" :class="$can('edit-expenses') ? 'text-emerald-600' : 'text-amber-600'">
                    <Zap :size="16"/> 
                    <span v-if="$can('edit-expenses')">Mode Auto-Approve Aktif (Langsung Lunas)</span>
                    <span v-else>Masuk Draf (Butuh Persetujuan Manajer)</span>
                </div>
                
                <div class="flex gap-3">
                    <BackButton :href="route('admin.expenses.index')" label="Batal" />
                    <PrimaryButton v-if="$can('edit-expenses')" type="submit" :icon="Save" label="Posting Langsung" :isLoading="form.processing" class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600" />
                    <PrimaryButton v-else type="submit" :icon="Save" label="Simpan ke Draf" :isLoading="form.processing" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600" />
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>