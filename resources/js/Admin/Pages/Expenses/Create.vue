<script setup>
import { computed } from 'vue';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import { useDraft } from '@/Composables/useDraft';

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
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue'; // <-- IMPOR KOMPONEN ANDA

import { Save, ReceiptText, Tag, Banknote, Building2, Clock, CheckCircle2, Paperclip, Send } from 'lucide-vue-next';

const props = defineProps({
    expenseAccounts: Array,
    cashAccounts: Array,
    costCenters: Array,
    employees: Array,
    projects: Array
});

const canBypass = computed(() => {
    const user = usePage().props.auth.user;
    return user?.isGlobal || user?.permissions?.includes('edit-expenses');
});

const form = useForm({
    expense_date: new Date().toISOString().split('T')[0],
    amount: 0,
    description: '',
    chart_of_account_id: null,
    cash_bank_account_id: null,
    cost_center_id: null,
    reference_number: '',
    employee_id: usePage().props.auth.user.employee_id || null,
    project_id: null,
    attachment: null, // Akan otomatis diisi objek File (Blob) dari Cropper
    submit_action: 'draft'
});

const { lastSaved, clearDraft } = useDraft('expense_create_form', form);

const submit = (actionType) => {
    form.submit_action = actionType;
    form.post(route('admin.expenses.store'), {
        onSuccess: () => clearDraft()
    });
};
</script>

<template>
    <Head title="Catat Pengeluaran" />
    <AuthenticatedLayout>
        <PageHeader title="Pencatatan Pengeluaran Operasional" subtitle="Pencatatan beban/biaya operasional dengan alur klasik ERP.">
            <BackButton :href="route('admin.expenses.index')" />
        </PageHeader>

        <form @submit.prevent="submit('draft')" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start pb-24 text-sm">
            
            <div class="lg:col-span-8 space-y-6">
                <CardWrapper class="p-5 border-t-4 border-t-red-500">
                    <h3 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-4 flex items-center gap-2">
                        <ReceiptText :size="16" class="text-red-500"/> Rincian Pengeluaran Dana
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <DateInput v-model="form.expense_date" label="Tanggal Pengeluaran *" required :errorMessage="form.errors.expense_date" />
                        <TextInput v-model="form.reference_number" label="Nomor Referensi Struk/Nota" placeholder="Cth: INV-PLN-99" :leftIcon="Tag" :errorMessage="form.errors.reference_number" />
                        <div class="sm:col-span-2">
                            <SelectInput v-model="form.employee_id" :options="employees.map(e => ({ value: e.id, label: `${e.first_name} ${e.last_name || ''}`.trim() }))" label="Karyawan Pengaju (Claimant)" placeholder="Pilih Karyawan..." filter :errorMessage="form.errors.employee_id" />
                        </div>
                        <div class="sm:col-span-2">
                            <CurrencyInput v-model="form.amount" label="Nominal Pengeluaran *" required :errorMessage="form.errors.amount" class="!text-xl font-bold text-gray-900" />
                        </div>
                        <TextareaInput v-model="form.description" label="Deskripsi Penggunaan Dana *" placeholder="Jelaskan secara mendetail peruntukan biaya..." required :rows="2" class="sm:col-span-2" :errorMessage="form.errors.description" />
                    </div>
                </CardWrapper>

                <CardWrapper class="p-5 border-t-4 border-t-blue-500">
                    <h3 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-4 flex items-center gap-2">
                        <Building2 :size="16" class="text-blue-500"/> Alokasi Akun & Cost Center
                    </h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-gray-50/50 dark:bg-gray-800/20 p-4 rounded-lg border border-gray-100 dark:border-gray-800">
                        <SelectInput v-model="form.cash_bank_account_id" :options="cashAccounts.map(c => ({ value: c.account_id, label: `[${c.account_number}] ${c.account_name}` }))" label="Kredit Akun (Sumber Dana) *" required filter :errorMessage="form.errors.cash_bank_account_id" />
                        <SelectInput v-model="form.chart_of_account_id" :options="expenseAccounts.map(e => ({ value: e.account_id, label: `[${e.account_number}] ${e.account_name}` }))" label="Debit Akun (Pos Beban) *" required filter :errorMessage="form.errors.chart_of_account_id" />
                        <div class="sm:col-span-1 border-t border-gray-100 dark:border-gray-800 pt-3">
                            <SelectInput v-model="form.cost_center_id" :options="costCenters.map(cc => ({ value: cc.id, label: `[${cc.code}] ${cc.name}` }))" label="Cost Center / Departemen" filter :errorMessage="form.errors.cost_center_id" />
                        </div>
                        <div class="sm:col-span-1 border-t border-gray-100 dark:border-gray-800 pt-3">
                            <SelectInput v-model="form.project_id" :options="projects.map(p => ({ value: p.project_id, label: `${p.project_number} - ${p.name}` }))" label="Proyek (Opsional)" filter :errorMessage="form.errors.project_id" />
                        </div>
                    </div>
                </CardWrapper>

                <CardWrapper class="p-5">
                    <h3 class="text-xs font-bold text-gray-700 dark:text-gray-300 uppercase tracking-widest mb-4 flex items-center gap-2">
                        <Paperclip :size="16" class="text-gray-400" /> Nota Fisik / Lampiran Bukti
                    </h3>
                    
                    <ImageCropperInput 
                        v-model="form.attachment" 
                        label="Unggah Nota (JPG/PNG)" 
                        :errorMessage="form.errors.attachment" 
                        shape="square"
                    />
                </CardWrapper>
            </div>

            <div class="lg:col-span-4 sticky top-6 space-y-6">
                <CardWrapper class="bg-red-50/40 dark:bg-red-900/10 border border-red-100 dark:border-red-900/30">
                    <div class="p-5 space-y-4">
                        <h4 class="font-black text-red-700 dark:text-red-400 flex items-center gap-1.5 uppercase tracking-wider text-xs"><Banknote :size="16" /> Entri Buku Besar (ERP)</h4>
                        <div class="bg-white dark:bg-gray-900 p-4 rounded-lg border border-red-100 dark:border-red-900/40 shadow-sm">
                            <span class="text-[10px] text-gray-400 font-bold uppercase tracking-wider block mb-1">Total Pengeluaran Kas</span>
                            <div class="text-2xl font-black font-mono text-red-600 dark:text-red-400 tracking-tight">
                                {{ new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(form.amount || 0) }}
                            </div>
                        </div>
                        <div class="p-3 bg-white/60 dark:bg-gray-900/40 rounded-lg text-[10px] font-mono leading-relaxed text-red-800 dark:text-red-300 border border-red-100/50">
                            [D] Akun Beban Operasional<br>
                            [K] Saldo Kas & Bank Berkurang
                        </div>
                    </div>
                </CardWrapper>
                <div class="text-xs text-gray-500 flex items-center gap-2 p-3 bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-lg shadow-sm">
                    <CheckCircle2 :size="16" class="text-green-500 shrink-0"/> Penomoran Gapless otomatis dihasilkan berdasarkan tanggal.
                </div>
            </div>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t border-gray-200 dark:border-gray-800 shadow-md flex items-center justify-between">
                <div class="text-[11px] text-gray-400 flex items-center gap-1.5 font-medium ml-4">
                    <Clock :size="13" /> {{ lastSaved ? `Draft tersimpan: ${lastSaved}` : 'Merekam form...' }}
                </div>
                <div class="flex gap-2 mr-2">
                    <BackButton :href="route('admin.expenses.index')" label="Batal" class="hidden sm:block" />
                    <PrimaryButton type="button" @click="submit('draft')" :icon="Save" label="Simpan Draf" :isLoading="form.processing && form.submit_action === 'draft'" class="!bg-gray-600 hover:!bg-gray-700" />
                    <PrimaryButton v-if="canBypass" type="button" @click="submit('posting')" :icon="Send" label="Posting Jurnal" :isLoading="form.processing && form.submit_action === 'posting'" class="!bg-indigo-600 hover:!bg-indigo-700 shadow-md" />
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>
