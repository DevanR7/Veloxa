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
    closedYears: Array,
});

const form = ref({
    year: props.availableYears.length ? props.availableYears[0] : new Date().getFullYear(),
});

const isProcessing = ref(false);
const showConfirmation = ref(false);
const confirmationText = ref('');
const requiredConfirmationText = computed(() => `TUTUP BUKU ${form.value.year}`);

const canSubmit = computed(() => {
    return confirmationText.value === requiredConfirmationText.value;
});

const yearOptions = computed(() => {
    return props.availableYears.map(y => ({
        label: props.closedYears.includes(y) ? `${y} (Sudah Ditutup)` : String(y),
        value: y,
        disabled: props.closedYears.includes(y)
    }));
});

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
            title="Tutup Buku Tahunan" 
            subtitle="Proses penguncian saldo laba/rugi ke Laba Ditahan (Retained Earnings) pada akhir tahun periode." 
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
                                    <li>Mengunci dan membekukan (freeze) seluruh transaksi Jurnal, Invoice, dan Purchase Order pada tahun tersebut.</li>
                                    <li>Anda tidak akan dapat menambah, mengubah, atau menghapus transaksi apapun pada tahun yang sudah ditutup.</li>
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
                        <div class="max-w-xl">
                            <SelectInput 
                                label="Pilih Tahun untuk Ditutup" 
                                v-model="form.year" 
                                :options="yearOptions" 
                                class="w-full" 
                                helper="Hanya tahun buku yang masih aktif (berjalan) yang dapat dipilih."
                            />
                        </div>
                        
                        <div v-if="!showConfirmation" class="max-w-xl border-t border-gray-100 dark:border-gray-800 pt-6">
                            <button 
                                @click="showConfirmation = true" 
                                type="button" 
                                :disabled="props.closedYears.includes(form.year)"
                                class="flex items-center justify-center gap-2 w-full px-4 py-3.5 bg-gray-900 hover:bg-black dark:bg-gray-100 dark:hover:bg-white text-white dark:text-gray-900 font-bold rounded-lg transition-all disabled:opacity-50 disabled:cursor-not-allowed shadow-md hover:shadow-lg hover:-translate-y-0.5">
                                <Lock :size="18" />
                                Mulai Proses Tutup Buku {{ form.year }}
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
                    <CardHeader title="Status Tahun Buku" description="Daftar histori tahun buku.">
                        <template #icon><CalendarCheck :size="20" class="text-indigo-500" /></template>
                    </CardHeader>
                    
                    <div class="p-5 space-y-3">
                        <div 
                            v-for="year in availableYears" 
                            :key="year" 
                            class="flex items-center justify-between p-3.5 rounded-lg border transition-colors"
                            :class="closedYears.includes(year) 
                                ? 'bg-gray-50 dark:bg-gray-800/40 border-gray-200 dark:border-gray-700 opacity-75' 
                                : 'bg-white dark:bg-gray-900 border-indigo-200 dark:border-indigo-900/50 shadow-sm'"
                        >
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-lg flex items-center justify-center font-bold font-mono text-sm"
                                     :class="closedYears.includes(year) ? 'bg-gray-200 text-gray-600 dark:bg-gray-700 dark:text-gray-400' : 'bg-indigo-100 text-indigo-700 dark:bg-indigo-900/50 dark:text-indigo-300'">
                                    {{ year }}
                                </div>
                            </div>
                            <div class="flex items-center gap-1.5" :class="closedYears.includes(year) ? 'text-gray-500' : 'text-green-600 dark:text-green-500'">
                                <CheckCircle :size="18" v-if="closedYears.includes(year)" />
                                <div v-else class="relative flex h-3 w-3 mr-1">
                                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                                  <span class="relative inline-flex rounded-full h-3 w-3 bg-green-500"></span>
                                </div>
                                <span class="text-sm font-bold uppercase tracking-wider">{{ closedYears.includes(year) ? 'Terkunci' : 'Aktif' }}</span>
                            </div>
                        </div>
                    </div>
                </CardWrapper>
            </div>

        </div>
    </AuthenticatedLayout>
</template>

