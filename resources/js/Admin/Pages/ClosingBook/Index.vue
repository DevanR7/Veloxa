<script setup>
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import { 
    AlertTriangle, Lock, ShieldAlert, CheckCircle, 
    CalendarCheck, AlertOctagon, Info 
} from 'lucide-vue-next';

const props = defineProps({
    availableYears: Array,
    availableYears: Array,
    closedPeriods: Array,
});

const form = ref({
    year: props.availableYears.length ? props.availableYears[0] : new Date().getFullYear(),
    month: new Date().getMonth() + 1,
});

const isProcessing = ref(false);
const showConfirmation = ref(false);
const confirmationText = ref('');
const requiredConfirmationText = computed(() => `TUTUP BUKU ${form.value.month}-${form.value.year}`);

const canSubmit = computed(() => {
    return confirmationText.value === requiredConfirmationText.value;
});

const getPaddedMonth = (m) => String(m).padStart(2, '0');

const isPeriodClosed = computed(() => {
    return props.closedPeriods.includes(`${getPaddedMonth(form.value.month)}-${form.value.year}`);
});

const yearOptions = computed(() => {
    return props.availableYears.map(y => ({
        label: String(y),
        value: y,
    }));
});

const monthOptions = [
    { label: '01 - Januari', value: 1 },
    { label: '02 - Februari', value: 2 },
    { label: '03 - Maret', value: 3 },
    { label: '04 - April', value: 4 },
    { label: '05 - Mei', value: 5 },
    { label: '06 - Juni', value: 6 },
    { label: '07 - Juli', value: 7 },
    { label: '08 - Agustus', value: 8 },
    { label: '09 - September', value: 9 },
    { label: '10 - Oktober', value: 10 },
    { label: '11 - November', value: 11 },
    { label: '12 - Desember', value: 12 },
];

const submitClosing = () => {
    if (!canSubmit.value) return;
    
    isProcessing.value = true;
    router.post(route('admin.closing-book.store'), form.value, {
        preserveScroll: true,
        onSuccess: () => {
            showConfirmation.value = false;
            confirmationText.value = '';
            isProcessing.value = false;
        },
        onError: () => {
            isProcessing.value = false;
        },
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};
</script>

<template>
    <Head title="Tutup Buku (Closing)" />
    <AuthenticatedLayout>
        <!-- Page Header -->
        <PageHeader 
            title="Tutup Buku Bulanan (Period Closing)" 
            subtitle="Proses penguncian saldo laba/rugi ke Laba Ditahan (Retained Earnings) pada akhir bulan periode." 
        />
        
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            
            <!-- Left Side: Form & Warning -->
            <div class="lg:col-span-2 space-y-6">
                
                <!-- Danger Warning Card -->
                <CardWrapper class="border-red-200 dark:border-red-900/50 overflow-hidden bg-red-50/50 dark:bg-red-900/10">
                    <div class="p-6 flex items-start gap-4">
                        <div class="p-3 bg-red-100 dark:bg-red-900/50 rounded-full shrink-0">
                            <AlertOctagon class="text-red-600 dark:text-red-400" :size="28" />
                        </div>
                        <div>
                            <h3 class="font-bold text-red-800 dark:text-red-400 text-xl tracking-tight mb-2">Peringatan Kritikal</h3>
                            <div class="text-sm text-red-700 dark:text-red-300 space-y-3 leading-relaxed">
                                <p>Proses Tutup Buku adalah operasi <strong class="uppercase font-bold underline decoration-red-400 decoration-wavy underline-offset-4">permanen</strong>. Sistem akan melakukan hal-hal berikut secara otomatis:</p>
                                <ul class="list-disc pl-5 space-y-1.5 font-medium">
                                    <li>Memindahkan seluruh saldo akun Laba/Rugi (Pendapatan, HPP, Beban) ke akun <strong class="bg-red-200 dark:bg-red-800/50 px-1 rounded">Laba Ditahan (Retained Earnings)</strong>.</li>
                                    <li>Mengunci dan membekukan (freeze) seluruh transaksi Jurnal, Invoice, dan Purchase Order pada bulan tersebut.</li>
                                    <li>Anda tidak akan dapat menambah, mengubah, atau menghapus transaksi apapun pada bulan yang sudah ditutup.</li>
                                </ul>
                                <div class="mt-4 p-3 bg-red-100 dark:bg-red-900/30 rounded-lg flex gap-2 items-start text-xs border border-red-200 dark:border-red-800">
                                    <Info :size="16" class="shrink-0 mt-0.5" />
                                    <p>Pastikan semua laporan keuangan telah diaudit, divalidasi, dan <strong>tidak ada</strong> dokumen berstatus "Draft" yang belum diselesaikan pada periode ini.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Execution Form -->
                <CardWrapper>
                    <CardHeader title="Eksekusi Tutup Buku" description="Pilih periode tahun buku yang ingin ditutup secara permanen.">
                        <template #icon><Lock :size="20" class="text-gray-700 dark:text-gray-300" /></template>
                    </CardHeader>

                    <div class="p-6 space-y-6">
                        <div class="grid grid-cols-2 gap-4 max-w-xl">
                            <SelectInput 
                                label="Pilih Bulan" 
                                v-model="form.month" 
                                :options="monthOptions" 
                                class="w-full" 
                            />
                            <SelectInput 
                                label="Pilih Tahun" 
                                v-model="form.year" 
                                :options="yearOptions" 
                                class="w-full" 
                            />
                        </div>
                        <div class="text-xs text-gray-500 max-w-xl">Hanya bulan yang masih aktif yang dapat ditutup.</div>
                        
                        <div v-if="!showConfirmation" class="max-w-xl border-t border-gray-100 dark:border-gray-800 pt-6">
                            <button 
                                @click="showConfirmation = true" 
                                type="button" 
                                :disabled="isPeriodClosed"
                                class="flex items-center justify-center gap-2 w-full px-4 py-3.5 bg-gray-900 hover:bg-black dark:bg-gray-100 dark:hover:bg-white text-white dark:text-gray-900 font-bold rounded-lg transition-all disabled:opacity-50 disabled:cursor-not-allowed shadow-md hover:shadow-lg hover:-translate-y-0.5">
                                <Lock :size="18" />
                                Mulai Proses Tutup Buku {{ getPaddedMonth(form.month) }}-{{ form.year }}
                            </button>
                        </div>
                        
                        <!-- 2FA / Confirmation Box -->
                        <div v-else class="max-w-xl bg-orange-50/50 dark:bg-orange-900/10 p-6 rounded-lg border-2 border-orange-200 dark:border-orange-800/50 animate-fade-in-up">
                            <div class="flex items-center gap-2 mb-4 text-orange-700 dark:text-orange-400">
                                <ShieldAlert :size="24" />
                                <span class="font-bold text-lg tracking-tight">Verifikasi Keamanan Tahap Akhir</span>
                            </div>
                            
                            <p class="text-sm text-gray-700 dark:text-gray-300 mb-5 leading-relaxed">
                                Tindakan ini <strong>tidak dapat dibatalkan atau dikembalikan</strong> (Irreversible). Untuk mengonfirmasi bahwa Anda sadar dengan apa yang Anda lakukan, silakan ketik persis kalimat berikut:
                                <br/>
                                <span class="inline-block mt-3 px-4 py-2 bg-white dark:bg-gray-900 rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-600 font-mono text-lg font-bold text-black dark:text-white select-all">
                                    {{ requiredConfirmationText }}
                                </span>
                            </p>
                            
                            <TextInput 
                                v-model="confirmationText" 
                                placeholder="Ketik disini..." 
                                class="w-full mb-6 font-mono text-center uppercase tracking-widest font-bold" 
                            />
                            
                            <div class="flex gap-3">
                                <SecondaryButton 
                                    label="Batalkan" 
                                    @click="showConfirmation = false; confirmationText = ''" 
                                    class="w-1/3"
                                />
                                <PrimaryButton 
                                    @click="submitClosing" 
                                    :disabled="!canSubmit || isProcessing" 
                                    :loading="isProcessing"
                                    class="flex-1 justify-center bg-red-600 hover:bg-red-700 border-red-600 focus:ring-red-500 text-white shadow-md"
                                    :label="isProcessing ? 'Memproses Tutup Buku...' : 'Konfirmasi & Kunci Permanen'"
                                />
                            </div>
                        </div>

                    </div>
                </CardWrapper>
            </div>

            <!-- Right Side: Status/History -->
            <div class="space-y-6">
                <CardWrapper>
                    <CardHeader title="Status Periode (Terbaru)" description="Daftar histori bulan buku yang telah ditutup.">
                        <template #icon><CalendarCheck :size="20" class="text-indigo-500" /></template>
                    </CardHeader>
                    
                    <div class="p-5 space-y-3">
                        <div v-if="closedPeriods.length === 0" class="text-sm text-gray-500 text-center py-4">Belum ada periode yang ditutup.</div>
                        <div 
                            v-for="period in closedPeriods.slice(0, 12)" 
                            :key="period" 
                            class="flex items-center justify-between p-3.5 rounded-lg border transition-colors bg-gray-50 dark:bg-gray-800/40 border-gray-200 dark:border-gray-700 opacity-75"
                        >
                            <div class="flex items-center gap-3">
                                <div class="w-16 h-10 rounded-lg flex items-center justify-center font-bold font-mono text-sm bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                    {{ period }}
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5 text-gray-500">
                                <CheckCircle :size="18" />
                                <span class="text-sm font-bold uppercase tracking-wider">Terkunci</span>
                            </div>
                        </div>
                    </div>
                </CardWrapper>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

