<script setup>
import { computed, watch } from 'vue';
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

import { Save, Plus, Trash2, Scale, AlertTriangle, CheckCircle2, Lock } from 'lucide-vue-next';
import { useToast } from 'primevue/usetoast';

const props = defineProps({ 
    manualJournal: Object,
    accounts: Array 
});

const form = useForm({
    entry_date: props.manualJournal.entry_date ? new Date(props.manualJournal.entry_date) : new Date(),
    description: props.manualJournal.description || '',
    entries: props.manualJournal.entries && props.manualJournal.entries.length > 0 
        ? props.manualJournal.entries.map(e => ({
            account_id: e.chart_of_account_id,
            description: e.description || '',
            debit: e.debit || 0,
            credit: e.credit || 0
          }))
        : [
            { account_id: null, description: '', debit: 0, credit: 0 },
            { account_id: null, description: '', debit: 0, credit: 0 }
          ]
});

const accountOptions = computed(() => props.accounts.map(acc => ({
    label: `${acc.account_number} - ${acc.account_name}`,
    value: acc.account_id
})));

// --- LOGIKA MESIN PENYEIMBANG (BALANCER) ---
const addRow = () => {
    if (props.manualJournal.is_locked) return;
    form.entries.push({ account_id: null, description: '', debit: 0, credit: 0 });
};

const removeRow = (idx) => {
    if (props.manualJournal.is_locked) return;
    form.entries.splice(idx, 1);
};

// Otomatis menolkan lawan arus jika salah satu diisi
const onDebitChange = (idx) => { 
    if (form.entries[idx].debit > 0) form.entries[idx].credit = 0; 
};
const onCreditChange = (idx) => { 
    if (form.entries[idx].credit > 0) form.entries[idx].debit = 0; 
};

const totalDebit = computed(() => form.entries.reduce((sum, e) => sum + (parseFloat(e.debit) || 0), 0));
const totalCredit = computed(() => form.entries.reduce((sum, e) => sum + (parseFloat(e.credit) || 0), 0));
const outOfBalance = computed(() => Math.abs(totalDebit.value - totalCredit.value));
const isBalanced = computed(() => totalDebit.value > 0 && outOfBalance.value === 0);

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const toast = useToast();

const submit = () => {
    if (props.manualJournal.is_locked) {
        toast.add({
            severity: 'error',
            summary: 'Gagal Menyimpan',
            detail: 'Jurnal ini terkunci (read-only) dan tidak dapat diubah.',
            life: 5000
        });
        return;
    }
    if (!isBalanced.value) {
        toast.add({
            severity: 'error',
            summary: 'Jurnal Tidak Seimbang',
            detail: 'Jurnal tidak seimbang (Unbalanced)! Pastikan Total Debit sama dengan Total Kredit.',
            life: 5000
        });
        return;
    }
    if (form.entries.some(e => !e.account_id)) {
        toast.add({
            severity: 'error',
            summary: 'Akun Belum Lengkap',
            detail: 'Pastikan semua baris memiliki Akun COA yang terpilih.',
            life: 5000
        });
        return;
    }

    const parseDate = (d) => {
        if (!d) return null;
        const dateObj = (d instanceof Date) ? d : new Date(d);
        return `${dateObj.getFullYear()}-${String(dateObj.getMonth() + 1).padStart(2, '0')}-${String(dateObj.getDate()).padStart(2, '0')}`;
    };

    form.transform(data => ({ ...data, entry_date: parseDate(data.entry_date) }))
        .put(route('admin.manual-journals.update', props.manualJournal.journal_id));
};
</script>

<template>
    <Head :title="`Edit Jurnal: ${manualJournal.journal_number}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Edit Jurnal Manual: ${manualJournal.journal_number}`" subtitle="Ubah entri akuntansi ganda untuk penyesuaian dan koreksi buku besar.">
            <BackButton :href="route('admin.manual-journals.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="space-y-6 pb-20">
            <!-- Lock Warning Banner -->
            <CardWrapper v-if="manualJournal.is_locked" class="p-4 bg-amber-50 border border-amber-200 text-amber-700 rounded-lg dark:bg-amber-950/30 dark:border-amber-900 dark:text-amber-400">
                <div class="flex items-center gap-3">
                    <Lock :size="20" class="shrink-0" />
                    <div>
                        <p class="font-bold text-sm">Jurnal Terkunci (Mode Baca Saja)</p>
                        <p class="text-xs mt-0.5">Jurnal ini sudah terkunci dan tidak dapat diedit karena: <strong>{{ manualJournal.lock_reason }}</strong></p>
                    </div>
                </div>
            </CardWrapper>

            <CardWrapper class="p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <DateInput v-model="form.entry_date" label="Tanggal Pembukuan *" required :errorMessage="form.errors.entry_date" :disabled="manualJournal.is_locked" />
                    <TextareaInput v-model="form.description" label="Keterangan Umum Transaksi *" placeholder="Cth: Penyesuaian biaya sewa dibayar dimuka bulan berjalan..." required :rows="2" class="md:col-span-2" :errorMessage="form.errors.description" :disabled="manualJournal.is_locked" />
                </div>
            </CardWrapper>

            <CardWrapper>
                <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/30 flex justify-between items-center">
                    <h3 class="font-bold text-gray-700 dark:text-gray-300 flex items-center gap-2"><Scale :size="18"/> Detail Jurnal Double-Entry</h3>
                    <PrimaryButton v-if="!manualJournal.is_locked" type="button" @click="addRow" :icon="Plus" label="Tambah Baris" class="!py-1.5 !px-3 text-xs" />
                </div>
                
                <div class="p-6 overflow-x-auto">
                    <table class="w-full text-left text-sm whitespace-nowrap min-w-[800px]">
                        <thead class="text-[10px] text-gray-500 uppercase tracking-widest bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                            <tr>
                                <th class="p-3 w-80">Akun Buku Besar (COA)</th>
                                <th class="p-3">Catatan Baris (Opsional)</th>
                                <th class="p-3 w-40 text-right text-blue-600">Debit (Rp)</th>
                                <th class="p-3 w-40 text-right text-red-600">Kredit (Rp)</th>
                                <th class="p-3 w-12 text-center"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                            <tr v-for="(entry, index) in form.entries" :key="index">
                                <td class="p-2">
                                    <SelectInput 
                                        v-model="entry.account_id" 
                                        :options="accountOptions" 
                                        filter 
                                        required 
                                        placeholder="Pilih Akun..." 
                                        :errorMessage="form.errors[`entries.${index}.account_id`]"
                                        :disabled="manualJournal.is_locked"
                                    />
                                </td>
                                <td class="p-2">
                                    <TextInput 
                                        v-model="entry.description" 
                                        placeholder="Catatan spesifik..." 
                                        :errorMessage="form.errors[`entries.${index}.description`]"
                                        :disabled="manualJournal.is_locked"
                                    />
                                </td>
                                <td class="p-2">
                                    <CurrencyInput 
                                        v-model="entry.debit" 
                                        @update:modelValue="onDebitChange(index)" 
                                        class="!text-right text-blue-600 font-bold bg-blue-50/30" 
                                        :errorMessage="form.errors[`entries.${index}.debit`]"
                                        :disabled="manualJournal.is_locked"
                                    />
                                </td>
                                <td class="p-2">
                                    <CurrencyInput 
                                        v-model="entry.credit" 
                                        @update:modelValue="onCreditChange(index)" 
                                        class="!text-right text-red-600 font-bold bg-red-50/30" 
                                        :errorMessage="form.errors[`entries.${index}.credit`]"
                                        :disabled="manualJournal.is_locked"
                                    />
                                </td>
                                <td class="p-2 text-center">
                                    <button 
                                        type="button" 
                                        @click="removeRow(index)" 
                                        :disabled="manualJournal.is_locked || form.entries.length <= 2" 
                                        class="p-2 text-red-500 hover:text-red-700 disabled:opacity-30 disabled:cursor-not-allowed transition-colors"
                                    >
                                        <Trash2 :size="16"/>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot class="border-t-2 border-gray-200 dark:border-gray-700">
                            <tr class="font-black text-base font-mono">
                                <td colspan="2" class="p-3 text-right text-gray-500 text-sm font-sans uppercase">Total Keseluruhan</td>
                                <td class="p-3 text-right text-blue-600">{{ formatCurrency(totalDebit) }}</td>
                                <td class="p-3 text-right text-red-600">{{ formatCurrency(totalCredit) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div class="p-4 bg-gray-50 border-t border-gray-200 dark:bg-gray-800/80 dark:border-gray-700">
                    <div v-if="!isBalanced" class="flex items-center gap-3 p-3 bg-red-50 border border-red-200 text-red-700 rounded-lg dark:bg-red-950/30 dark:border-red-900 dark:text-red-400">
                        <AlertTriangle :size="20" class="shrink-0" />
                        <div>
                            <p class="font-bold text-sm">Jurnal Belum Seimbang (Unbalanced)!</p>
                            <p class="text-xs mt-0.5">Terdapat selisih sebesar <strong>{{ formatCurrency(outOfBalance) }}</strong> antara lajur Debit dan Kredit. Jurnal tidak dapat disimpan.</p>
                        </div>
                    </div>
                    <div v-else class="flex items-center gap-3 p-3 bg-green-50 border border-green-200 text-green-700 rounded-lg dark:bg-green-950/30 dark:border-green-900 dark:text-green-400">
                        <CheckCircle2 :size="20" class="shrink-0" />
                        <div>
                            <p class="font-bold text-sm">Jurnal Seimbang (Balanced)</p>
                            <p class="text-xs mt-0.5">Lajur Debit dan Kredit telah sesuai. Siap untuk diposting ke Buku Besar.</p>
                        </div>
                    </div>
                </div>
            </CardWrapper>

            <div class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t shadow-2xl flex justify-end gap-3">
                <BackButton :href="route('admin.manual-journals.index')" label="Batal" />
                <PrimaryButton 
                    v-if="!manualJournal.is_locked"
                    type="submit" 
                    :icon="Save" 
                    label="Simpan Perubahan" 
                    :isLoading="form.processing" 
                    :disabled="!isBalanced" 
                    class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 shadow-md" 
                />
            </div>
        </form>
    </AuthenticatedLayout>
</template>
