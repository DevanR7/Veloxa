<script setup>
import { computed, ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import StatCard from '@/Components/Dashboard/StatCard.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';

// PrimeVue Data Table dengan Selection
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

import { Save, CheckCircle2, Search, ArrowDownRight, ArrowUpRight, AlertTriangle, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({ 
    bankReconciliation: Object,
    clearedEntries: Array,
    unreconciledEntries: Array,
    closingBalance: Number,
    statementBalance: Number,
    difference: Number,
    calcOpeningBalance: Number
});

const isReconciled = computed(() => props.bankReconciliation.status === 'reconciled');

// Gabungkan semua entries untuk ditampilkan di tabel
const allEntries = computed(() => {
    return [...props.clearedEntries, ...props.unreconciledEntries].sort((a, b) => new Date(a.entry_date) - new Date(b.entry_date));
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });

// ==========================================
// LOGIKA REAKTIF KALKULATOR (KERTAS KERJA)
// ==========================================
const form = useForm({
    cleared_entries: props.clearedEntries.map(e => e.ledger_id),
    action: 'save_draft'
});

// State untuk DataTable v-model selection
const selectedEntries = ref(allEntries.value.filter(e => form.cleared_entries.includes(e.ledger_id)));

// Sinkronisasi tabel ke form
watch(selectedEntries, (newSelection) => {
    form.cleared_entries = newSelection.map(e => e.ledger_id);
}, { deep: true });

// Live Calculation Computed
const liveClearedNet = computed(() => {
    return selectedEntries.value.reduce((sum, entry) => {
        return sum + (parseFloat(entry.debit) - parseFloat(entry.credit));
    }, 0);
});

const liveReconciledBalance = computed(() => parseFloat(props.calcOpeningBalance) + liveClearedNet.value);
const liveDifference = computed(() => parseFloat(props.statementBalance) - liveReconciledBalance.value);

const isBalanced = computed(() => Math.abs(liveDifference.value) < 0.01);

const submit = (actionType) => {
    form.action = actionType;
    form.put(route('admin.bank-reconciliations.update', props.bankReconciliation.reconciliation_id));
};
</script>

<template>
    <Head :title="`Kertas Kerja Rekonsiliasi`" />

    <AuthenticatedLayout>
        <PageHeader title="Kertas Kerja Rekonsiliasi" subtitle="Centang transaksi sistem yang sesuai dengan cetakan rekening koran fisik Anda.">
            <BackButton :href="route('admin.bank-reconciliations.index')" />
        </PageHeader>

        <div v-if="isReconciled" class="mb-6 bg-emerald-50 border border-emerald-200 p-4 rounded-xl flex items-start gap-3 shadow-sm dark:bg-emerald-900/20 dark:border-emerald-800">
            <ShieldCheck class="text-emerald-500 shrink-0 mt-0.5" :size="24" />
            <div>
                <h4 class="font-bold text-emerald-800 dark:text-emerald-400">Rekonsiliasi Selesai Tersinkronisasi</h4>
                <p class="text-sm text-emerald-600 dark:text-emerald-500 mt-0.5">Dokumen ini telah terkunci karena saldo sistem telah cocok dengan saldo rekening koran pada periode terkait.</p>
            </div>
        </div>
        <div v-else class="mb-6 bg-blue-50 border border-blue-200 p-4 rounded-xl flex items-start gap-3 shadow-sm dark:bg-blue-900/20 dark:border-blue-800">
            <Search class="text-blue-500 shrink-0 mt-0.5" :size="24" />
            <div>
                <h4 class="font-bold text-blue-800 dark:text-blue-400">Mode Draf Aktif</h4>
                <p class="text-sm text-blue-600 dark:text-blue-500 mt-0.5">Centang baris transaksi di bawah. Tombol Penyelesaian (*Selesaikan Rekonsiliasi*) baru akan menyala jika selisihnya tepat <strong>Rp 0</strong>.</p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
            <StatCard 
                title="Target: Saldo Fisik Bank" 
                :value="statementBalance" 
                :icon="CheckCircle2" 
                color="blue" 
                isCurrency 
                :trendUp="true"
            />
            <StatCard 
                title="Current: Saldo Terekonsiliasi" 
                :value="liveReconciledBalance" 
                :icon="Search" 
                color="purple" 
                isCurrency 
                :trendUp="true"
            />
            
            <div class="p-5 rounded-2xl shadow-sm border flex flex-col relative overflow-hidden transition-colors duration-300"
                :class="isBalanced ? 'bg-emerald-50 border-emerald-200 dark:bg-emerald-900/20 dark:border-emerald-800' : 'bg-rose-50 border-rose-200 dark:bg-rose-900/20 dark:border-rose-800'">
                <div class="flex items-start justify-between mb-4">
                    <div class="w-12 h-12 rounded-xl flex items-center justify-center transition-colors" 
                        :class="isBalanced ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-800 dark:text-emerald-400' : 'bg-rose-100 text-rose-600 dark:bg-rose-800 dark:text-rose-400'">
                        <CheckCircle2 v-if="isBalanced" :size="24" :stroke-width="2" />
                        <AlertTriangle v-else :size="24" :stroke-width="2" />
                    </div>
                </div>
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider mb-1" :class="isBalanced ? 'text-emerald-600 dark:text-emerald-500' : 'text-rose-600 dark:text-rose-500'">Selisih Nominal (Difference)</p>
                    <h3 class="text-2xl font-black tracking-tight" :class="isBalanced ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400'">
                        {{ formatCurrency(liveDifference) }}
                    </h3>
                </div>
            </div>
        </div>

        <div class="bg-white dark:bg-gray-900 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-800 overflow-hidden mb-24">
            <div class="px-5 py-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-900/50 flex justify-between items-center">
                <h3 class="font-bold text-gray-800 dark:text-gray-200">Riwayat Mutasi Buku Besar (Sistem)</h3>
                <span class="text-xs font-medium bg-gray-200 text-gray-700 px-2.5 py-1 rounded-md dark:bg-gray-800 dark:text-gray-400">
                    {{ selectedEntries.length }} / {{ allEntries.length }} Baris Tercentang
                </span>
            </div>

            <DataTable 
                v-model:selection="selectedEntries" 
                :value="allEntries" 
                dataKey="ledger_id" 
                :paginator="false" 
                stripedRows
                class="w-full text-sm"
                :pt="{ wrapper: { class: 'custom-scrollbar overflow-x-auto max-h-[600px]' } }"
            >
                <Column v-if="!isReconciled" selectionMode="multiple" headerStyle="width: 3rem"></Column>
                
                <Column v-else headerStyle="width: 3rem">
                    <template #body>
                        <CheckCircle2 :size="18" class="text-emerald-500 ml-2" />
                    </template>
                </Column>

                <Column field="entry_date" header="Tanggal" style="width: 15%">
                    <template #body="{ data }">
                        <span class="font-medium text-gray-700 dark:text-gray-300">{{ formatDate(data.entry_date) }}</span>
                    </template>
                </Column>

                <Column field="description" header="Keterangan & Referensi" style="width: 40%">
                    <template #body="{ data }">
                        <div class="flex flex-col gap-0.5">
                            <span class="font-semibold text-gray-900 dark:text-gray-100">{{ data.description }}</span>
                            <span class="text-xs text-gray-400 font-mono flex items-center gap-1">
                                <Search :size="12" /> Jurnal: {{ data.journal_group_id }}
                            </span>
                        </div>
                    </template>
                </Column>

                <Column field="debit" header="Uang Masuk (Debit)" align="right" style="width: 20%">
                    <template #body="{ data }">
                        <span v-if="data.debit > 0" class="font-mono font-bold text-emerald-600 dark:text-emerald-400 flex justify-end items-center gap-1.5">
                            <ArrowDownRight :size="14" /> {{ formatCurrency(data.debit) }}
                        </span>
                        <span v-else class="text-gray-300 dark:text-gray-600">-</span>
                    </template>
                </Column>

                <Column field="credit" header="Uang Keluar (Kredit)" align="right" style="width: 20%">
                    <template #body="{ data }">
                        <span v-if="data.credit > 0" class="font-mono font-bold text-rose-600 dark:text-rose-400 flex justify-end items-center gap-1.5">
                            <ArrowUpRight :size="14" /> {{ formatCurrency(data.credit) }}
                        </span>
                        <span v-else class="text-gray-300 dark:text-gray-600">-</span>
                    </template>
                </Column>
            </DataTable>
        </div>

        <div v-if="!isReconciled" class="fixed bottom-0 left-0 lg:left-64 right-0 z-40 p-4 bg-white/95 dark:bg-gray-900/95 backdrop-blur-md border-t border-gray-200 dark:border-gray-800 shadow-[0_-10px_40px_-15px_rgba(0,0,0,0.1)] flex justify-between items-center px-8 transition-all duration-300">
            <div class="hidden sm:flex items-center gap-2 text-xs font-bold text-gray-500">
                <span v-if="isBalanced" class="text-emerald-600 dark:text-emerald-400 flex items-center gap-1"><CheckCircle2 :size="16"/> Buku Telah Balance! (Siap Selesai)</span>
                <span v-else class="text-rose-500 dark:text-rose-400 flex items-center gap-1"><AlertTriangle :size="16"/> Selisih masih belum nol. Cek kembali centang transaksi.</span>
            </div>
            
            <div class="flex gap-3 items-center w-full sm:w-auto justify-end">
                <form @submit.prevent>
                    <PrimaryButton type="button" :icon="Save" label="Simpan Progres Draf" :isLoading="form.processing && form.action === 'save_draft'" @click="submit('save_draft')" outlined class="!text-indigo-700 !border-indigo-600 hover:!bg-indigo-50 dark:hover:!bg-indigo-950/30 mr-3" />
                    <PrimaryButton type="button" :icon="ShieldCheck" label="Selesaikan Rekonsiliasi" :isLoading="form.processing && form.action === 'reconcile'" @click="submit('reconcile')" :disabled="!isBalanced" class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-md disabled:opacity-50 disabled:cursor-not-allowed" />
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>
/* Mempercantik Scrollbar dalam Tabel Transaksi */
.custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
.custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
.custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 4px; }
.custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
.dark .custom-scrollbar::-webkit-scrollbar-thumb { background: #334155; }
.dark .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #475569; }
</style>