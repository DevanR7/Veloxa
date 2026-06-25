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

import { Save, ReceiptText, Zap, CheckCircle2, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({ 
    expenseAccounts: Array, 
    cashAccounts: Array, 
    costCenters: Array 
});

const form = useForm({
    expense_date: new Date(), 
    amount: 0, 
    description: '', 
    reference_number: '',
    chart_of_account_id: null, 
    cash_bank_account_id: null, 
    cost_center_id: null,
    attachment: null,
    submit_action: 'draft' // Parameter instruksi mode penyimpanan
});

const formattedExpenseAccounts = computed(() => props.expenseAccounts.map(acc => ({ label: `${acc.account_number} - ${acc.account_name}`, value: acc.account_id })));
const formattedCashAccounts = computed(() => props.cashAccounts.map(acc => ({ label: `${acc.account_number} - ${acc.account_name}`, value: acc.account_id })));
const formattedCostCenters = computed(() => props.costCenters.map(cc => ({ label: `${cc.code} - ${cc.name}`, value: cc.id })));

const submit = (actionType = 'draft') => {
    if (form.amount <= 0) return alert("Nominal pengeluaran harus lebih dari Rp 0.");
    
    const parseDate = (dObj) => {
        if (!dObj) return '';
        const target = new Date(dObj);
        return `${target.getFullYear()}-${String(target.getMonth() + 1).padStart(2, '0')}-${String(target.getDate()).padStart(2, '0')}`;
    };

    form.transform((data) => ({ 
        ...data, 
        expense_date: parseDate(data.expense_date),
        submit_action: actionType // Sisipkan aksi tombol yang diklik
    })).post(route('admin.expenses.store'));
};
</script>

<template>
    <Head title="Catat Pengeluaran Baru" />

    <AuthenticatedLayout>
        <PageHeader title="Pencatatan Biaya (Expense)" subtitle="Bukukan pengeluaran operasional harian perusahaan.">
            <BackButton :href="route('admin.expenses.index')" />
        </PageHeader>

        <form @submit.prevent class="pb-20">
            <CardWrapper class="p-8 border-t-4 border-t-indigo-600 max-w-5xl mx-auto shadow-sm dark:bg-gray-900 bg-white">
                
                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 mb-8">
                    <div class="md:col-span-5 bg-red-50/50 dark:bg-red-900/10 p-4 rounded-xl border border-red-100 dark:border-red-900/30">
                        <CurrencyInput v-model="form.amount" label="Nominal Biaya Keluar (Rp) *" required class="text-3xl !text-red-600 font-black tracking-tight" :errorMessage="form.errors.amount" />
                    </div>
                    
                    <div class="md:col-span-7 grid grid-cols-1 md:grid-cols-2 gap-5">
                        <DateInput v-model="form.expense_date" label="Tanggal Dokumen *" required :errorMessage="form.errors.expense_date" />
                        <TextInput v-model="form.reference_number" label="Nomor Referensi Struk" placeholder="Opsional (Cth: INV-123)" :errorMessage="form.errors.reference_number" />
                        
                        <div class="md:col-span-2">
                            <TextareaInput v-model="form.description" label="Keterangan Pengeluaran / Memo *" placeholder="Cth: Pembayaran tagihan listrik kantor pusat bulan berjalan..." required :rows="2" :errorMessage="form.errors.description" />
                        </div>
                    </div>
                </div>

                <div class="border-t border-gray-100 dark:border-gray-800 my-8"></div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-8">
                    
                    <div class="space-y-6">
                        <div class="flex items-center gap-2 pb-2 border-b border-gray-100 dark:border-gray-800">
                            <ReceiptText :size="18" class="text-indigo-600 dark:text-indigo-400"/> 
                            <h3 class="text-sm font-black text-gray-800 dark:text-gray-200 uppercase tracking-widest">Pemetaan Akuntansi</h3>
                        </div>
                        
                        <SelectInput v-model="form.chart_of_account_id" :options="formattedExpenseAccounts" label="Debit: Kategori Biaya (Akun Beban) *" required filter :errorMessage="form.errors.chart_of_account_id" />
                        <SelectInput v-model="form.cash_bank_account_id" :options="formattedCashAccounts" label="Kredit: Sumber Dana (Kas/Bank) *" required filter :errorMessage="form.errors.cash_bank_account_id" />
                        
                        <div class="pt-2">
                            <SelectInput v-model="form.cost_center_id" :options="formattedCostCenters" label="Pusat Biaya (Cost Center)" filter placeholder="Opsional: Alokasikan ke divisi..." :errorMessage="form.errors.cost_center_id" />
                        </div>
                    </div>
                    
                    <div class="space-y-6">
                        <div class="flex items-center gap-2 pb-2 border-b border-gray-100 dark:border-gray-800">
                            <ReceiptText :size="18" class="text-indigo-600 dark:text-indigo-400"/> 
                            <h3 class="text-sm font-black text-gray-800 dark:text-gray-200 uppercase tracking-widest">Lampiran Pendukung</h3>
                        </div>
                        
                        <ImageCropperInput v-model="form.attachment" label="Unggah Foto Struk/Nota Fisik (Opsional)" />
                        <small v-if="form.errors.attachment" class="text-xs text-red-500 font-medium block mt-1">{{ form.errors.attachment }}</small>
                    </div>

                </div>

            </CardWrapper>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t shadow-2xl flex flex-col sm:flex-row justify-between items-center gap-4 px-8">
                
                <div class="flex items-center gap-2 text-xs font-bold" :class="$can('edit-expenses') ? 'text-emerald-600 dark:text-emerald-400' : 'text-amber-600 dark:text-amber-500'">
                    <ShieldCheck v-if="$can('edit-expenses')" :size="18" />
                    <Zap v-else :size="18" /> 
                    <span v-if="$can('edit-expenses')">Hak Akses Eksekutif: Bebas memilih Draf atau Posting Langsung.</span>
                    <span v-else>Hak Akses Standar: Dokumen akan masuk Draf untuk persetujuan.</span>
                </div>
                
                <div class="flex flex-wrap justify-end gap-3 w-full sm:w-auto">
                    <BackButton :href="route('admin.expenses.index')" label="Batal" class="mr-2" />
                    
                    <template v-if="$can('edit-expenses')">
                        <PrimaryButton type="button" :icon="Save" label="Simpan Draf" :isLoading="form.processing" @click="submit('draft')" outlined class="!text-indigo-700 !border-indigo-600 hover:!bg-indigo-50 dark:!text-indigo-400 dark:hover:!bg-indigo-900/30" />
                        <PrimaryButton type="button" :icon="CheckCircle2" label="Posting Langsung" :isLoading="form.processing" @click="submit('posting')" class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-md" />
                    </template>
                    
                    <template v-else>
                        <PrimaryButton type="button" :icon="Save" label="Simpan ke Draf" :isLoading="form.processing" @click="submit('draft')" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md" />
                    </template>
                </div>

            </div>
        </form>
    </AuthenticatedLayout>
</template>