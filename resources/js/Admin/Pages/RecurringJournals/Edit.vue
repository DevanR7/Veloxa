<script setup>
import { ref, computed } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';

import { History, Plus, Trash2, Save, BookOpen } from 'lucide-vue-next';

const props = defineProps({ accounts: Array, journal: Object });
const toast = useToast();

const frequencyOptions = [
    { value: 'daily', label: 'Harian' },
    { value: 'weekly', label: 'Mingguan' },
    { value: 'monthly', label: 'Bulanan' },
    { value: 'yearly', label: 'Tahunan' },
];

const accountOptions = computed(() => (props.accounts ?? []).map(a => ({
    value: a.account_id,
    label: `[${a.account_number}] ${a.account_name}`,
})));

const form = useForm({
    name: props.journal.name || '',
    description: props.journal.description || '',
    frequency: props.journal.frequency || 'monthly',
    start_date: props.journal.start_date || '',
    end_date: props.journal.end_date || '',
    items: props.journal.items?.length ? props.journal.items.map(i => ({
        chart_of_account_id: i.chart_of_account_id,
        debit: i.debit,
        credit: i.credit,
        description: i.description || ''
    })) : [
        { chart_of_account_id: null, debit: 0, credit: 0, description: '' },
        { chart_of_account_id: null, debit: 0, credit: 0, description: '' },
    ],
});

const addRow = () => {
    form.items.push({ chart_of_account_id: null, debit: 0, credit: 0, description: '' });
};

const removeRow = (idx) => {
    if (form.items.length > 2) form.items.splice(idx, 1);
};

const totalDebit = computed(() => form.items.reduce((s, i) => s + (parseFloat(i.debit) || 0), 0));
const totalCredit = computed(() => form.items.reduce((s, i) => s + (parseFloat(i.credit) || 0), 0));
const isBalanced = computed(() => Math.abs(totalDebit.value - totalCredit.value) < 0.01);

const submit = () => {
    if (!isBalanced.value) {
        toast.add({ severity: 'warn', summary: 'Tidak Seimbang', detail: 'Total Debit dan Kredit harus seimbang.', life: 4000 });
        return;
    }
    form.put(route('admin.recurring-journals.update', props.journal.recurring_journal_id), {
        onSuccess: () => toast.add({ severity: 'success', summary: 'Berhasil', detail: 'Jadwal jurnal berhasil diperbarui.', life: 3000 }),
        onError: () => toast.add({ severity: 'error', summary: 'Gagal', detail: 'Periksa kembali inputan Anda.', life: 3000 }),
    });
};
</script>

<template>
    <Head title="Edit Jadwal Jurnal Berulang" />
    <AuthenticatedLayout>

            <PageHeader title="Edit Jadwal Jurnal Berulang" subtitle="Ubah pengaturan jadwal jurnal otomatis." :icon="History">
                <template #actions>
                    <BackButton :href="route('admin.recurring-journals.index')" />
                </template>
            </PageHeader>


        <div class="p-6 max-w-5xl mx-auto space-y-6">

            <!-- Header Info -->
            <CardWrapper>
                <CardSection title="Informasi Jadwal" :icon="BookOpen">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <TextInput label="Nama Jadwal" v-model="form.name" :errorMessage="form.errors.name" placeholder="contoh: Depresiasi Aset Bulanan" class="md:col-span-2" />
                        <TextareaInput label="Keterangan (Opsional)" v-model="form.description" :rows="2" placeholder="Catatan tambahan..." class="md:col-span-2" />
                        <SelectInput label="Frekuensi" v-model="form.frequency" :options="frequencyOptions" :errorMessage="form.errors.frequency" />
                        <DateInput label="Tanggal Mulai" v-model="form.start_date" :errorMessage="form.errors.start_date" />
                        <DateInput label="Tanggal Berakhir (Opsional)" v-model="form.end_date" :errorMessage="form.errors.end_date" />
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Journal Entries -->
            <CardWrapper>
                <CardSection title="Pemetaan Akun Jurnal" :icon="BookOpen">
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b dark:border-gray-700">
                                    <th class="py-2 px-3 text-left text-xs font-semibold text-gray-500 uppercase w-1/3">Akun</th>
                                    <th class="py-2 px-3 text-left text-xs font-semibold text-gray-500 uppercase">Keterangan Baris</th>
                                    <th class="py-2 px-3 text-right text-xs font-semibold text-gray-500 uppercase w-32">Debit (Rp)</th>
                                    <th class="py-2 px-3 text-right text-xs font-semibold text-gray-500 uppercase w-32">Kredit (Rp)</th>
                                    <th class="py-2 px-3 w-10"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(item, idx) in form.items" :key="idx" class="border-b dark:border-gray-800">
                                    <td class="py-2 px-3">
                                        <SelectInput v-model="item.chart_of_account_id" :options="accountOptions" placeholder="Pilih Akun" />
                                    </td>
                                    <td class="py-2 px-3">
                                        <TextInput v-model="item.description" placeholder="Opsional" />
                                    </td>
                                    <td class="py-2 px-3">
                                        <CurrencyInput v-model="item.debit" placeholder="0" />
                                    </td>
                                    <td class="py-2 px-3">
                                        <CurrencyInput v-model="item.credit" placeholder="0" />
                                    </td>
                                    <td class="py-2 px-3 text-center">
                                        <button @click="removeRow(idx)" :disabled="form.items.length <= 2" class="text-gray-400 hover:text-red-500 transition-colors disabled:opacity-30">
                                            <Trash2 :size="16" />
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="font-bold text-sm">
                                    <td colspan="2" class="py-3 px-3 text-right text-gray-600 dark:text-gray-300">TOTAL</td>
                                    <td class="py-3 px-3 text-right" :class="isBalanced ? 'text-emerald-600' : 'text-red-500'">
                                        Rp {{ totalDebit.toLocaleString('id-ID') }}
                                    </td>
                                    <td class="py-3 px-3 text-right" :class="isBalanced ? 'text-emerald-600' : 'text-red-500'">
                                        Rp {{ totalCredit.toLocaleString('id-ID') }}
                                    </td>
                                    <td></td>
                                </tr>
                                <tr v-if="!isBalanced && (totalDebit > 0 || totalCredit > 0)">
                                    <td colspan="5" class="pb-2 px-3">
                                        <p class="text-xs text-red-500 font-medium">⚠ Jurnal tidak seimbang. Selisih: Rp {{ Math.abs(totalDebit - totalCredit).toLocaleString('id-ID') }}</p>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div class="mt-4">
                        <button @click="addRow" class="flex items-center gap-2 text-sm text-blue-600 dark:text-blue-400 hover:text-blue-800 font-medium transition-colors">
                            <Plus :size="16" /> Tambah Baris Akun
                        </button>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Submit -->
            <div class="flex justify-end gap-3">
                <BackButton :href="route('admin.recurring-journals.index')" />
                <PrimaryButton 
                    @click="submit" 
                    :disabled="form.processing"
                    :label="form.processing ? 'Menyimpan...' : 'Simpan Jadwal'"
                    :icon="Save"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
