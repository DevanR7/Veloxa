<script setup>
import { computed } from 'vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import Badge from '@/Components/Badge.vue';
import { 
    User, 
    CreditCard, 
    Building2, 
    Briefcase, 
    AlertCircle, 
    FileText, 
    Clock, 
    ShieldCheck, 
    CheckCircle2,
    Receipt
} from 'lucide-vue-next';

const props = defineProps({
    selectedEmployee: {
        type: Object,
        default: null
    }
});

const employeePhoto = computed(() => {
    if (!props.selectedEmployee) return null;
    return props.selectedEmployee.photo_url || null;
});

const hasBankDetails = computed(() => {
    return Boolean(props.selectedEmployee?.bank_name && props.selectedEmployee?.bank_account_number);
});
</script>

<template>
    <div class="space-y-6">
        <!-- Card 1: Profil Pegawai Terpilih & Rekening Pencairan -->
        <CardWrapper>
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-2 text-slate-900 dark:text-white font-semibold text-base">
                    <User class="w-5 h-5 text-sky-600 dark:text-sky-400" />
                    <span>Rekening & Profil Pegawai</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Tujuan transfer pencairan dana klaim reimbursement pegawai.
                </p>
            </div>

            <div class="p-5 sm:p-6 space-y-4">
                <div v-if="selectedEmployee" class="space-y-4">
                    <!-- Employee Head Info -->
                    <div class="flex items-center gap-3 pb-3 border-b border-gray-100 dark:border-gray-800">
                        <div class="w-12 h-12 rounded-full bg-primary/10 text-primary flex items-center justify-center font-bold text-sm overflow-hidden shrink-0 border border-primary/20">
                            <img 
                                v-if="employeePhoto" 
                                :src="employeePhoto" 
                                :alt="selectedEmployee.full_name"
                                class="w-full h-full object-cover" 
                            />
                            <span v-else>
                                {{ selectedEmployee.first_name?.[0] }}{{ selectedEmployee.last_name?.[0] || '' }}
                            </span>
                        </div>
                        <div class="overflow-hidden">
                            <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100 truncate">
                                {{ selectedEmployee.full_name || selectedEmployee.first_name + ' ' + (selectedEmployee.last_name || '') }}
                            </h4>
                            <p class="text-xs font-mono text-slate-500">
                                {{ selectedEmployee.employee_code || 'ID: ' + selectedEmployee.id }}
                            </p>
                            <p v-if="selectedEmployee.department?.name" class="text-[11px] text-slate-400 flex items-center gap-1 mt-0.5">
                                <Building2 :size="12" />
                                <span>{{ selectedEmployee.department.name }}</span>
                                <span v-if="selectedEmployee.job_title?.name">• {{ selectedEmployee.job_title.name }}</span>
                            </p>
                        </div>
                    </div>

                    <!-- Bank Account Details (Disbursement Destination) -->
                    <div>
                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-300 block mb-1.5">
                            Rekening Pencairan Dana:
                        </span>

                        <div 
                            v-if="hasBankDetails" 
                            class="p-3 bg-slate-50 dark:bg-gray-800/60 rounded-md border border-gray-200 dark:border-gray-700 space-y-1"
                        >
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold text-slate-800 dark:text-slate-200 flex items-center gap-1.5">
                                    <CreditCard :size="14" class="text-primary" />
                                    {{ selectedEmployee.bank_name }}
                                </span>
                                <Badge variant="success" class="text-[10px]">Terdaftar</Badge>
                            </div>
                            <p class="font-mono text-sm font-bold text-slate-900 dark:text-slate-100 tracking-wider">
                                {{ selectedEmployee.bank_account_number }}
                            </p>
                            <p class="text-[11px] text-slate-500">
                                a.n. {{ selectedEmployee.bank_account_holder || selectedEmployee.full_name }}
                            </p>
                        </div>

                        <div 
                            v-else 
                            class="p-3 bg-amber-50 dark:bg-amber-950/20 rounded-md border border-amber-200 dark:border-amber-900/40 text-xs text-amber-800 dark:text-amber-300 space-y-1"
                        >
                            <div class="flex items-center gap-1.5 font-bold">
                                <AlertCircle :size="14" class="shrink-0" />
                                <span>Rekening Belum Terdaftar</span>
                            </div>
                            <p class="text-[11px] leading-relaxed">
                                Pegawai ini belum melengkapi nomor rekening bank di data profil karyawan. Pembayaran dapat dilakukan via kas tunai atau hubungi HR untuk melengkapi data.
                            </p>
                        </div>
                    </div>

                    <!-- NIK / Identity -->
                    <div v-if="selectedEmployee.nik" class="pt-2 text-xs flex justify-between text-slate-500">
                        <span>Nomor Induk Kependudukan (NIK):</span>
                        <span class="font-mono font-semibold text-slate-700 dark:text-slate-300">{{ selectedEmployee.nik }}</span>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-else class="text-center py-6 text-slate-400 dark:text-slate-500 space-y-2">
                    <User :size="32" class="mx-auto opacity-40" />
                    <p class="text-xs">
                        Pilih pegawai pengaju di formulir untuk memuat informasi rekening bank pencairan.
                    </p>
                </div>
            </div>
        </CardWrapper>

        <!-- Card 2: Panduan & Kebijakan Reimbursement (SOP) -->
        <CardWrapper>
            <div class="p-5 sm:p-6 border-b border-slate-100 dark:border-slate-800">
                <div class="flex items-center gap-2 text-slate-900 dark:text-white font-semibold text-base">
                    <Receipt class="w-5 h-5 text-emerald-600 dark:text-emerald-400" />
                    <span>Panduan Pengajuan Klaim</span>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Standar kepatuhan audit pengeluaran operasional perusahaan.
                </p>
            </div>

            <div class="p-5 sm:p-6 space-y-3.5 text-xs text-slate-600 dark:text-slate-300">
                <div class="flex items-start gap-2.5">
                    <Clock :size="16" class="text-amber-500 shrink-0 mt-0.5" />
                    <div>
                        <p class="font-semibold text-slate-800 dark:text-slate-200">Batas Waktu Pengajuan</p>
                        <p class="text-slate-500 mt-0.5">Maksimal 14 hari kalender pasca tanggal nota transaksi agar tidak melewati periode pembukuan.</p>
                    </div>
                </div>

                <div class="flex items-start gap-2.5">
                    <FileText :size="16" class="text-blue-500 shrink-0 mt-0.5" />
                    <div>
                        <p class="font-semibold text-slate-800 dark:text-slate-200">Keabsahan Bukti Kuitansi</p>
                        <p class="text-slate-500 mt-0.5">Wajib melampirkan foto struk, kuitansi resmi bertanda tangan, atau invoice berstempel toko yang jelas terbaca.</p>
                    </div>
                </div>

                <div class="flex items-start gap-2.5">
                    <ShieldCheck :size="16" class="text-emerald-500 shrink-0 mt-0.5" />
                    <div>
                        <p class="font-semibold text-slate-800 dark:text-slate-200">Alur Verifikasi 2 Tingkat</p>
                        <p class="text-slate-500 mt-0.5">Klaim diverifikasi oleh atasan langsung / HR (Level 1), dilanjutkan audit pembukuan oleh bagian Keuangan (Level 2).</p>
                    </div>
                </div>
            </div>
        </CardWrapper>
    </div>
</template>
