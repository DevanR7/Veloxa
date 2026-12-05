<script setup>
import { ref, computed } from 'vue';
import { Head, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import Badge from '@/Components/Badge.vue';
import { usePermissions } from '@/Admin/Composables/usePermissions';
import { 
    FileText, 
    Printer, 
    Download,
    CheckCircle2, 
    HandCoins, 
    XCircle, 
    Clock, 
    ShieldCheck, 
    AlertCircle, 
    Building2, 
    Briefcase, 
    CreditCard, 
    Wallet, 
    Calendar, 
    User, 
    BookOpen,
    RefreshCw,
    Trash2
} from 'lucide-vue-next';

const props = defineProps({
    payroll: {
        type: Object,
        required: true
    },
    bankAccounts: {
        type: Array,
        default: () => []
    }
});

const { hasPermission } = usePermissions();

// State modals
const isProcessing = ref(false);
const showApproveModal = ref(false);
const showPayModal = ref(false);
const showVoidModal = ref(false);
const showDeleteModal = ref(false);
const voidReason = ref('');
const selectedBank = ref('');
const bankError = ref('');

// Formatters
const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'long',
        year: 'numeric'
    });
};

const formatDateTime = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const formatPeriodMonth = (periodStr) => {
    if (!periodStr) return '-';
    const [year, month] = periodStr.split('-');
    const date = new Date(parseInt(year), parseInt(month) - 1, 1);
    return date.toLocaleDateString('id-ID', { month: 'long', year: 'numeric' });
};

// Helper Terbilang Bahasa Indonesia
const terbilangRupiah = (number) => {
    const angka = Math.floor(Math.abs(Number(number) || 0));
    if (angka === 0) return 'Nol Rupiah';

    const bilangan = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];

    function penyebut(nilai) {
        let temp = '';
        if (nilai < 12) {
            temp = ' ' + bilangan[nilai];
        } else if (nilai < 20) {
            temp = penyebut(nilai - 10) + ' Belas';
        } else if (nilai < 100) {
            temp = penyebut(Math.floor(nilai / 10)) + ' Puluh' + penyebut(nilai % 10);
        } else if (nilai < 200) {
            temp = ' Seratus' + penyebut(nilai - 100);
        } else if (nilai < 1000) {
            temp = penyebut(Math.floor(nilai / 100)) + ' Ratus' + penyebut(nilai % 100);
        } else if (nilai < 2000) {
            temp = ' Seribu' + penyebut(nilai - 1000);
        } else if (nilai < 1000000) {
            temp = penyebut(Math.floor(nilai / 1000)) + ' Ribu' + penyebut(nilai % 1000);
        } else if (nilai < 1000000000) {
            temp = penyebut(Math.floor(nilai / 1000000)) + ' Juta' + penyebut(nilai % 1000000);
        } else if (nilai < 1000000000000) {
            temp = penyebut(Math.floor(nilai / 1000000000)) + ' Miliar' + penyebut(nilai % 1000000000);
        } else if (nilai < 1000000000000000) {
            temp = penyebut(Math.floor(nilai / 1000000000000)) + ' Triliun' + penyebut(nilai % 1000000000000);
        }
        return temp;
    }

    return (penyebut(angka) + ' Rupiah').trim();
};

const getStatusBadgeVariant = (status) => {
    switch (status) {
        case 'paid': return 'success';
        case 'approved': return 'primary';
        case 'calculated':
        case 'pending_approval': return 'warning';
        case 'void': return 'danger';
        default: return 'secondary';
    }
};

const getStatusLabel = (status) => {
    const labels = {
        'calculated': 'Terkalkulasi',
        'pending_approval': 'Menunggu Persetujuan',
        'approved': 'Disetujui (Akrual)',
        'paid': 'Dibayar (Lunas)',
        'void': 'Dibatalkan (Void)',
        'draft': 'Draf'
    };
    return labels[status] || status;
};

// Details separation
const earnings = computed(() => {
    return (props.payroll.details || []).filter(d => d.type === 'earning');
});

const deductions = computed(() => {
    return (props.payroll.details || []).filter(d => d.type === 'deduction');
});

// Bank options for SelectInput
const bankOptions = computed(() => {
    return (props.bankAccounts || []).map(b => ({
        value: b.company_bank_account_id,
        label: `${b.bank_name} - ${b.account_name} (${b.account_number})`
    }));
});

// Permissions & Workflow guards
const canApprove = computed(() => {
    return ['draft', 'calculated', 'pending_approval'].includes(props.payroll.status) && hasPermission('approve-payroll');
});

const canPay = computed(() => {
    return props.payroll.status === 'approved' && hasPermission('pay-payroll');
});

const canVoid = computed(() => {
    return ['calculated', 'pending_approval', 'approved', 'paid'].includes(props.payroll.status) && hasPermission('void-payroll');
});

const canRecalculate = computed(() => {
    return ['draft', 'calculated', 'pending_approval'].includes(props.payroll.status) && hasPermission('generate-payroll');
});

const canDelete = computed(() => {
    return ['draft', 'calculated'].includes(props.payroll.status) && hasPermission('generate-payroll');
});

// Rule 6: ActionMenu items (secondary / document utility / destructive)
const actionMenuItems = computed(() => {
    const items = [];

    // Unduh PDF Slip Gaji Resmi
    items.push({
        label: 'Unduh Slip Gaji (PDF)',
        icon: Download,
        command: () => window.open(route('admin.payroll.pdf', props.payroll.payroll_id), '_blank')
    });

    // Cetak Slip Gaji
    items.push({
        label: 'Cetak Slip Gaji',
        icon: Printer,
        command: () => window.print()
    });

    // Hitung Ulang (Recalculate) jika draft
    if (canRecalculate.value) {
        items.push({
            label: 'Hitung Ulang Gaji',
            icon: RefreshCw,
            command: () => executeRecalculate()
        });
    }

    // Hapus Draf jika masih draft
    if (canDelete.value) {
        items.push({
            label: 'Hapus Draf',
            icon: Trash2,
            class: 'text-rose-600 dark:text-rose-400 font-medium',
            command: () => {
                showDeleteModal.value = true;
            }
        });
    }

    // Void Payroll (hanya saat status belum batal)
    if (canVoid.value) {
        items.push({
            label: 'Void Payroll (Batalkan)',
            icon: XCircle,
            class: 'text-rose-600 dark:text-rose-400 font-medium',
            command: () => {
                voidReason.value = '';
                showVoidModal.value = true;
            }
        });
    }

    return items;
});

// Actions
const downloadPdf = () => {
    window.open(route('admin.payroll.pdf', props.payroll.payroll_id), '_blank');
};

const executeRecalculate = () => {
    isProcessing.value = true;
    router.post(route('admin.payroll.recalculate', props.payroll.payroll_id), {}, {
        preserveScroll: true,
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};

const executeApprove = () => {
    isProcessing.value = true;
    router.post(route('admin.payroll.approve', props.payroll.payroll_id), {}, {
        onSuccess: () => {
            showApproveModal.value = false;
        },
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};

const openPayModal = () => {
    selectedBank.value = props.bankAccounts?.[0]?.company_bank_account_id || '';
    bankError.value = '';
    showPayModal.value = true;
};

const executePay = () => {
    if (!selectedBank.value) {
        bankError.value = 'Silakan pilih rekening kas/bank pembayaran.';
        return;
    }

    isProcessing.value = true;
    router.post(route('admin.payroll.pay', props.payroll.payroll_id), {
        bank_account_id: selectedBank.value
    }, {
        onSuccess: () => {
            showPayModal.value = false;
        },
        onError: (err) => {
            bankError.value = err.bank_account_id || 'Gagal memproses pembayaran.';
        },
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};

const executeVoid = () => {
    isProcessing.value = true;
    router.post(route('admin.payroll.void', props.payroll.payroll_id), {
        reason: voidReason.value
    }, {
        onSuccess: () => {
            showVoidModal.value = false;
        },
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};

const executeDelete = () => {
    isProcessing.value = true;
    router.delete(route('admin.payroll.destroy', props.payroll.payroll_id), {
        onSuccess: () => {
            showDeleteModal.value = false;
        },
        onFinish: () => {
            isProcessing.value = false;
        }
    });
};
</script>

<template>
    <Head :title="`Slip Gaji: ${payroll.payroll_number || '#' + payroll.payroll_id}`" />

    <AuthenticatedLayout>
        <!-- Print Only Header -->
        <div class="hidden print:block mb-8 border-b-2 border-slate-900 pb-4">
            <div class="flex justify-between items-start">
                <div>
                    <h1 class="text-2xl font-black tracking-tight text-slate-950 uppercase">PT Trois Dinamika Sentosa</h1>
                    <p class="text-xs text-slate-600">Enterprise Resource Planning & Human Capital Management</p>
                </div>
                <div class="text-right">
                    <h2 class="text-xl font-bold uppercase tracking-wider text-slate-900">Slip Gaji Karyawan</h2>
                    <p class="text-xs font-mono font-medium text-slate-700">{{ payroll.payroll_number }}</p>
                    <p class="text-xs text-slate-600">Periode: {{ formatPeriodMonth(payroll.period) }}</p>
                </div>
            </div>
        </div>

        <!-- PageHeader with ActionMenu (Rule 6: Actions in default slot) -->
        <div class="print:hidden">
            <PageHeader 
                :title="payroll.payroll_number || `Slip Gaji #${payroll.payroll_id}`" 
                :subtitle="`Periode: ${formatPeriodMonth(payroll.period)} (${payroll.period}) • ${payroll.employee?.full_name}`"
            >
                <div class="flex items-center gap-2">
                    <BackButton :href="route('admin.payroll.index', { period: payroll.period })" />
                    
                    <SecondaryButton 
                        :icon="Download" 
                        label="Unduh PDF" 
                        @click="downloadPdf"
                    />

                    <ActionMenu 
                        v-if="actionMenuItems.length > 0" 
                        :items="actionMenuItems" 
                        label="Opsi" 
                    />
                </div>
            </PageHeader>
        </div>

        <!-- Rule 6: Top Workflow Action Card (Sequential Linear Progression ONLY) -->
        <div class="print:hidden space-y-4">
            <!-- Stage: Draft / Calculated / Pending Approval -->
            <WorkflowActionCard 
                v-if="payroll.status === 'draft' || payroll.status === 'calculated' || payroll.status === 'pending_approval'"
                title="Menunggu Persetujuan & Posting Akrual"
                description="Perhitungan komponen gaji telah selesai dikalkulasi. Setujui dokumen untuk menerbitkan nomor urut resmi SAP dan memposting jurnal beban serta hutang gaji (accrual) secara otomatis ke Buku Besar."
                variant="amber"
                :icon="Clock"
            >
                <template #actions>
                    <SecondaryButton
                        v-if="canRecalculate"
                        @click="executeRecalculate"
                        :disabled="isProcessing"
                        :icon="RefreshCw"
                        label="Hitung Ulang (Recalculate)"
                    />
                    <PrimaryButton 
                        v-if="canApprove" 
                        @click="showApproveModal = true" 
                        :disabled="isProcessing" 
                        :icon="CheckCircle2"
                        label="Setujui Payroll (Approve)"
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 text-white shadow-2xs"
                    />
                </template>
            </WorkflowActionCard>

            <!-- Stage: Approved (Ready to Pay) -->
            <WorkflowActionCard 
                v-else-if="payroll.status === 'approved'"
                title="Payroll Disetujui & Siap Dibayar"
                description="Beban gaji telah diakrualkan pada Buku Besar dengan nomor resmi. Lakukan pelunasan melalui rekening kas/bank perusahaan untuk melunasi hutang gaji ke karyawan."
                variant="sky"
                :icon="ShieldCheck"
            >
                <template #actions>
                    <PrimaryButton 
                        v-if="canPay" 
                        @click="openPayModal" 
                        :disabled="isProcessing" 
                        :icon="HandCoins"
                        label="Bayar Payroll (Disbursement)"
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 text-white shadow-2xs"
                    />
                </template>
            </WorkflowActionCard>

            <!-- Stage: Paid (Settled) -->
            <WorkflowActionCard 
                v-else-if="payroll.status === 'paid'"
                title="Payroll Telah Dibayarkan (Lunas)"
                :description="`Gaji telah ditransfer pada ${formatDate(payroll.payment_date)} melalui rekening ${payroll.bank_account?.bank_name || 'Kas/Bank'} (${payroll.bank_account?.account_number || '-'}). Jurnal pengeluaran kas telah dicatat otomatis.`"
                variant="emerald"
                :icon="CheckCircle2"
            />

            <!-- Stage: Void (Cancelled) -->
            <WorkflowActionCard 
                v-else-if="payroll.status === 'void'"
                title="Payroll Dibatalkan (Void)"
                description="Dokumen payroll ini telah dibatalkan. Seluruh jurnal akuntansi telah dibalikkan secara otomatis (reversal) dan hak lembur karyawan telah dipulihkan."
                variant="rose"
                :icon="XCircle"
            />

            <!-- Cancellation Audit Trail Alert Banner if Voided -->
            <div 
                v-if="payroll.status === 'void' && payroll.cancellation_log" 
                class="p-4 rounded-md border border-rose-200 dark:border-rose-900/60 bg-rose-50/70 dark:bg-rose-950/20 text-xs text-rose-900 dark:text-rose-200 space-y-1.5"
            >
                <div class="flex items-center gap-2 font-bold text-rose-700 dark:text-rose-400">
                    <AlertCircle :size="16" />
                    <span>Jejak Audit Pembatalan Dokumen (SOP Penomoran & Gap Filling)</span>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-2 pt-1 font-mono text-[11px]">
                    <div>
                        <span class="text-rose-500 block">Nomor Dokumen Asli:</span>
                        <span class="font-bold">{{ payroll.cancellation_log.original_number }}</span>
                    </div>
                    <div>
                        <span class="text-rose-500 block">Nomor Arsip Void:</span>
                        <span class="font-bold">{{ payroll.cancellation_log.cancelled_number }}</span>
                    </div>
                    <div>
                        <span class="text-rose-500 block">Dibatalkan Oleh:</span>
                        <span>{{ payroll.cancellation_log.cancelled_by?.name || 'Administrator' }}</span>
                    </div>
                    <div>
                        <span class="text-rose-500 block">Tanggal Pembatalan:</span>
                        <span>{{ formatDateTime(payroll.cancellation_log.created_at) }}</span>
                    </div>
                </div>
                <div v-if="payroll.cancellation_log.cancel_reason" class="pt-1 text-[11px]">
                    <span class="text-rose-500">Alasan: </span>
                    <span class="italic font-medium">"{{ payroll.cancellation_log.cancel_reason }}"</span>
                </div>
            </div>
        </div>

        <!-- Main Content 2-Column Split -->
        <div class="grid grid-cols-12 gap-6 mt-6">
            <!-- Left Column: Payslip Breakdown & Net Pay & GL References (col-span-12 lg:col-span-8) -->
            <div class="col-span-12 lg:col-span-8 space-y-6">
                <!-- Card: Rincian Penghasilan & Potongan -->
                <CardWrapper class="p-6">
                    <div class="flex items-center justify-between pb-4 mb-6 border-b border-slate-100 dark:border-slate-800">
                        <div class="flex items-center gap-3">
                            <div class="p-2 rounded-md bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400">
                                <FileText :size="20" />
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">
                                    Rincian Komponen Gaji
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    Daftar komponen pendapatan kotor dan seluruh potongan gaji pegawai
                                </p>
                            </div>
                        </div>
                        <Badge :variant="getStatusBadgeVariant(payroll.status)" class="uppercase font-semibold">
                            {{ getStatusLabel(payroll.status) }}
                        </Badge>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <!-- Pendapatan (Earnings) -->
                        <div class="flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between pb-2 mb-3 border-b border-emerald-100 dark:border-emerald-950/60">
                                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400 flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                        Pendapatan (Earnings)
                                    </span>
                                </div>
                                <div class="space-y-2.5">
                                    <div class="flex justify-between items-center text-sm py-1 border-b border-dashed border-slate-100 dark:border-slate-800">
                                        <span class="text-slate-600 dark:text-slate-400 font-medium">Gaji Pokok (Basic Salary)</span>
                                        <span class="font-semibold text-slate-900 dark:text-slate-100 font-mono">{{ formatCurrency(payroll.basic_salary) }}</span>
                                    </div>
                                    <div 
                                        v-for="earn in earnings" 
                                        :key="earn.detail_id" 
                                        class="flex justify-between items-center text-sm py-1 border-b border-dashed border-slate-100 dark:border-slate-800"
                                    >
                                        <span class="text-slate-600 dark:text-slate-400">{{ earn.name }}</span>
                                        <span class="font-semibold text-slate-900 dark:text-slate-100 font-mono">{{ formatCurrency(earn.amount) }}</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-6 pt-3 border-t-2 border-slate-100 dark:border-slate-800 flex justify-between items-center">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Total Pendapatan (Gross)</span>
                                <span class="text-base font-bold text-emerald-600 dark:text-emerald-400 font-mono">{{ formatCurrency(payroll.total_earnings) }}</span>
                            </div>
                        </div>

                        <!-- Potongan (Deductions) -->
                        <div class="flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between pb-2 mb-3 border-b border-rose-100 dark:border-rose-950/60">
                                    <span class="text-xs font-bold uppercase tracking-wider text-rose-700 dark:text-rose-400 flex items-center gap-1.5">
                                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                        Potongan (Deductions)
                                    </span>
                                </div>
                                <div class="space-y-2.5">
                                    <div 
                                        v-for="deduct in deductions" 
                                        :key="deduct.detail_id" 
                                        class="flex justify-between items-center text-sm py-1 border-b border-dashed border-slate-100 dark:border-slate-800"
                                    >
                                        <span class="text-slate-600 dark:text-slate-400">{{ deduct.name }}</span>
                                        <span class="font-semibold text-rose-600 dark:text-rose-400 font-mono">-{{ formatCurrency(deduct.amount) }}</span>
                                    </div>
                                    <div v-if="deductions.length === 0" class="py-4 text-center text-xs text-slate-400 italic">
                                        Tidak ada potongan pada periode ini.
                                    </div>
                                </div>
                            </div>

                            <div class="mt-6 pt-3 border-t-2 border-slate-100 dark:border-slate-800 flex justify-between items-center">
                                <span class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Total Potongan</span>
                                <span class="text-base font-bold text-rose-600 dark:text-rose-400 font-mono">-{{ formatCurrency(payroll.total_deductions) }}</span>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Card: Take Home Pay Summary Bar -->
                <CardWrapper class="p-6 bg-gradient-to-br from-slate-50 to-white dark:from-slate-900 dark:to-slate-900/60 border-slate-200 dark:border-slate-800">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div>
                            <span class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                                Gaji Bersih Diterima
                            </span>
                            <h2 class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white font-mono tracking-tight mt-0.5">
                                {{ formatCurrency(payroll.take_home_pay) }}
                            </h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 italic mt-1.5 flex items-center gap-1.5">
                                <Wallet :size="14" class="shrink-0 text-slate-400" />
                                <span>Terbilang: <strong>{{ terbilangRupiah(payroll.take_home_pay) }}</strong></span>
                            </p>
                        </div>

                        <!-- Calculation Equation -->
                        <div class="hidden sm:flex items-center gap-3 text-xs bg-white dark:bg-slate-800 p-3 rounded-md border border-slate-200 dark:border-slate-700 shadow-2xs shrink-0">
                            <div class="text-right">
                                <div class="text-slate-400 text-[10px] uppercase font-bold">Total Bruto</div>
                                <div class="font-mono font-semibold text-emerald-600">{{ formatCurrency(payroll.total_earnings) }}</div>
                            </div>
                            <span class="font-bold text-slate-400">-</span>
                            <div class="text-right">
                                <div class="text-slate-400 text-[10px] uppercase font-bold">Potongan</div>
                                <div class="font-mono font-semibold text-rose-600">{{ formatCurrency(payroll.total_deductions) }}</div>
                            </div>
                            <span class="font-bold text-slate-400">=</span>
                            <div class="text-right">
                                <div class="text-sky-600 text-[10px] uppercase font-bold">THP</div>
                                <div class="font-mono font-bold text-slate-900 dark:text-slate-100">{{ formatCurrency(payroll.take_home_pay) }}</div>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Card: Referensi Jurnal Buku Besar (General Ledger Audit Trail) -->
                <CardWrapper class="p-6">
                    <div class="flex items-center gap-3 pb-3 mb-4 border-b border-slate-100 dark:border-slate-800">
                        <div class="p-2 rounded-md bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400">
                            <BookOpen :size="18" />
                        </div>
                        <div>
                            <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                Integrasi Jurnal Akuntansi (General Ledger)
                            </h4>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                Ref transaksi pembukuan otomatis pada Buku Besar ERP
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <!-- Jurnal Accrual -->
                        <div class="p-3.5 rounded-md border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/30">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Jurnal Pengakuan Akrual</span>
                                <Badge :variant="payroll.journal_group_id ? 'primary' : 'secondary'" class="text-[10px]">
                                    {{ payroll.journal_group_id ? 'Tercatat' : 'Belum Diposting' }}
                                </Badge>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mb-2">
                                Mencatat Beban Gaji (Dr) vs Hutang Gaji (Cr) saat disetujui.
                            </p>
                            <div v-if="payroll.journal_group_id" class="font-mono text-xs font-bold text-sky-600 dark:text-sky-400 bg-white dark:bg-slate-800 px-2 py-1 rounded border border-slate-200 dark:border-slate-700 inline-block">
                                {{ payroll.journal_group_id }}
                            </div>
                            <div v-else class="text-xs text-slate-400 italic">
                                Belum ada jurnal (menunggu persetujuan).
                            </div>
                        </div>

                        <!-- Jurnal Pembayaran -->
                        <div class="p-3.5 rounded-md border border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/30">
                            <div class="flex items-center justify-between mb-1.5">
                                <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">Jurnal Pelunasan Kas/Bank</span>
                                <Badge :variant="payroll.payment_journal_group_id ? 'success' : 'secondary'" class="text-[10px]">
                                    {{ payroll.payment_journal_group_id ? 'Lunas' : 'Belum Dibayar' }}
                                </Badge>
                            </div>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mb-2">
                                Mencatat Hutang Gaji (Dr) vs Kas/Bank (Cr) saat dibayarkan.
                            </p>
                            <div v-if="payroll.payment_journal_group_id" class="font-mono text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-white dark:bg-slate-800 px-2 py-1 rounded border border-slate-200 dark:border-slate-700 inline-block">
                                {{ payroll.payment_journal_group_id }}
                            </div>
                            <div v-else class="text-xs text-slate-400 italic">
                                Belum ada jurnal (menunggu pembayaran).
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Formal 3-Column Voucher Signatures (Screen & Print) -->
                <CardWrapper class="p-6">
                    <div class="flex items-center gap-2 pb-3 mb-6 border-b border-slate-100 dark:border-slate-800">
                        <ShieldCheck :size="18" class="text-slate-400" />
                        <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            Otorisasi & Tanda Tangan Voucher Gaji
                        </h4>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 text-center text-xs">
                        <div class="p-4 rounded-md border border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/20">
                            <p class="text-slate-500 mb-14">Dibuat Oleh,</p>
                            <p class="font-bold underline text-slate-900 dark:text-slate-100">( Petugas Payroll )</p>
                            <span class="text-[10px] text-slate-400 block mt-0.5">HR & Compensation</span>
                        </div>
                        <div class="p-4 rounded-md border border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/20">
                            <p class="text-slate-500 mb-14">Disetujui Oleh,</p>
                            <p class="font-bold underline text-slate-900 dark:text-slate-100">( Manajer Keuangan )</p>
                            <span class="text-[10px] text-slate-400 block mt-0.5">Finance & Accounting</span>
                        </div>
                        <div class="p-4 rounded-md border border-slate-200 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-900/20">
                            <p class="text-slate-500 mb-14">Diterima Oleh,</p>
                            <p class="font-bold underline text-slate-900 dark:text-slate-100">( {{ payroll.employee?.full_name }} )</p>
                            <span class="text-[10px] text-slate-400 block mt-0.5">Karyawan Bersangkutan</span>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- Right Column: Employee Profile & Transfer Bank & Audit Timeline (col-span-12 lg:col-span-4) -->
            <div class="col-span-12 lg:col-span-4 space-y-6">
                <!-- Card: Data Pegawai -->
                <CardWrapper class="p-6">
                    <div class="flex items-center gap-3 pb-3 mb-4 border-b border-slate-100 dark:border-slate-800">
                        <div class="p-2 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                            <User :size="18" />
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            Profil Pegawai
                        </h4>
                    </div>

                    <div class="space-y-3.5">
                        <div>
                            <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Nama Lengkap</div>
                            <div class="font-bold text-slate-900 dark:text-slate-100 text-sm mt-0.5">
                                {{ payroll.employee?.full_name }}
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">NIK Pegawai</div>
                                <div class="font-mono text-xs font-semibold text-slate-800 dark:text-slate-200 mt-0.5">
                                    {{ payroll.employee?.nik || '-' }}
                                </div>
                            </div>
                            <div>
                                <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">ID Karyawan</div>
                                <div class="font-mono text-xs font-semibold text-slate-800 dark:text-slate-200 mt-0.5">
                                    {{ payroll.employee?.employee_code || '-' }}
                                </div>
                            </div>
                        </div>

                        <div>
                            <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Departemen</div>
                            <div class="text-xs font-medium text-slate-800 dark:text-slate-200 flex items-center gap-1.5 mt-0.5">
                                <Building2 :size="14" class="text-slate-400" />
                                <span>{{ payroll.employee?.department?.name || '-' }}</span>
                            </div>
                        </div>

                        <div>
                            <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Jabatan</div>
                            <div class="text-xs font-medium text-slate-800 dark:text-slate-200 flex items-center gap-1.5 mt-0.5">
                                <Briefcase :size="14" class="text-slate-400" />
                                <span>{{ payroll.employee?.job_title?.name || '-' }}</span>
                            </div>
                        </div>

                        <div>
                            <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Status Hubungan Kerja</div>
                            <div class="mt-1">
                                <Badge variant="secondary" class="text-xs capitalize">
                                    {{ (payroll.employee?.employment_status || 'Tetap').replace('_', ' ') }}
                                </Badge>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Card: Informasi Rekening Transfer Pegawai -->
                <CardWrapper class="p-6">
                    <div class="flex items-center gap-3 pb-3 mb-4 border-b border-slate-100 dark:border-slate-800">
                        <div class="p-2 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400">
                            <CreditCard :size="18" />
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            Rekening Transfer Pegawai
                        </h4>
                    </div>

                    <div class="space-y-3">
                        <div>
                            <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Bank Penerima</div>
                            <div class="text-xs font-bold text-slate-800 dark:text-slate-200 mt-0.5">
                                {{ payroll.employee?.bank_name || 'Tidak Ditentukan' }}
                            </div>
                        </div>
                        <div>
                            <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Nomor Rekening</div>
                            <div class="font-mono text-sm font-bold text-emerald-600 dark:text-emerald-400 mt-0.5">
                                {{ payroll.employee?.bank_account_number || '-' }}
                            </div>
                        </div>
                        <div>
                            <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider">Atas Nama</div>
                            <div class="text-xs font-medium text-slate-700 dark:text-slate-300 mt-0.5">
                                {{ payroll.employee?.full_name }}
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <!-- Card: Rincian Dokumen & Status Waktu -->
                <CardWrapper class="p-6">
                    <div class="flex items-center gap-3 pb-3 mb-4 border-b border-slate-100 dark:border-slate-800">
                        <div class="p-2 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400">
                            <Calendar :size="18" />
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            Status & Waktu Dokumen
                        </h4>
                    </div>

                    <div class="space-y-3 text-xs">
                        <div class="flex justify-between items-center py-1 border-b border-slate-100 dark:border-slate-800">
                            <span class="text-slate-500">Nomor Slip Gaji</span>
                            <span class="font-mono font-bold text-slate-900 dark:text-slate-100">{{ payroll.payroll_number || '-' }}</span>
                        </div>
                        <div class="flex justify-between items-center py-1 border-b border-slate-100 dark:border-slate-800">
                            <span class="text-slate-500">Periode</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200">{{ formatPeriodMonth(payroll.period) }}</span>
                        </div>
                        <div class="flex justify-between items-center py-1 border-b border-slate-100 dark:border-slate-800">
                            <span class="text-slate-500">Cut-Off Periode</span>
                            <span class="text-slate-800 dark:text-slate-200">{{ formatDate(payroll.start_date) }} - {{ formatDate(payroll.end_date) }}</span>
                        </div>
                        <div class="flex justify-between items-center py-1 border-b border-slate-100 dark:border-slate-800">
                            <span class="text-slate-500">Dibuat Pada</span>
                            <span class="text-slate-800 dark:text-slate-200">{{ formatDateTime(payroll.created_at) }}</span>
                        </div>
                        <div v-if="payroll.payment_date" class="flex justify-between items-center py-1 border-b border-slate-100 dark:border-slate-800">
                            <span class="text-slate-500">Dibayar Pada</span>
                            <span class="font-semibold text-emerald-600">{{ formatDate(payroll.payment_date) }}</span>
                        </div>
                        <div v-if="payroll.bank_account" class="flex justify-between items-center py-1 border-b border-slate-100 dark:border-slate-800">
                            <span class="text-slate-500">Kas/Bank Pengeluar</span>
                            <span class="font-semibold text-slate-800 dark:text-slate-200 text-right">{{ payroll.bank_account.bank_name }} - {{ payroll.bank_account.account_name }}</span>
                        </div>
                    </div>
                </CardWrapper>
            </div>
        </div>

        <!-- Semantic Modal 1: Approve Confirmation (🟢 Success Modal - Rule 7) -->
        <BottomSheet 
            :show="showApproveModal" 
            @close="showApproveModal = false"
            title="Setujui Payroll & Posting Akrual"
            maxWidth="32rem"
        >
            <div class="flex flex-col items-center text-center p-4">
                <div class="w-14 h-14 rounded-full bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center mb-4 ring-8 ring-emerald-50/50 dark:ring-emerald-950/20">
                    <CheckCircle2 :size="28" />
                </div>
                <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-2">
                    Setujui Slip Gaji Pegawai?
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed mb-4">
                    Konfirmasi persetujuan slip gaji untuk <span class="font-semibold text-slate-800 dark:text-slate-200">{{ payroll.employee?.full_name }}</span> periode <span class="font-semibold text-slate-800 dark:text-slate-200">{{ formatPeriodMonth(payroll.period) }}</span> dengan Take Home Pay sebesar <span class="font-bold text-emerald-600 font-mono">{{ formatCurrency(payroll.take_home_pay) }}</span>.
                </p>

                <div class="w-full text-left bg-emerald-50/60 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/40 p-3 rounded-md mb-6 text-xs text-emerald-800 dark:text-emerald-300">
                    <p class="flex items-start gap-2">
                        <ShieldCheck :size="16" class="shrink-0 mt-0.5 text-emerald-600" />
                        <span>Sistem akan menerbitkan nomor urut resmi standar SAP dan otomatis membukukan Jurnal Akrual Beban Gaji pada Hutang Gaji ke Buku Besar.</span>
                    </p>
                </div>

                <div class="flex items-center justify-center gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showApproveModal = false" :disabled="isProcessing" class="w-full sm:w-auto" />
                    <PrimaryButton 
                        label="Ya, Setujui & Posting" 
                        :icon="CheckCircle2" 
                        @click="executeApprove" 
                        :loading="isProcessing" 
                        class="w-full sm:w-auto !bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- Semantic Modal 2: Payment Modal (BottomSheet - Rule 7) -->
        <BottomSheet 
            :show="showPayModal" 
            @close="showPayModal = false"
            title="Proses Pembayaran Payroll"
            maxWidth="32rem"
        >
            <div class="p-4">
                <div class="flex items-center gap-3 pb-3 mb-4 border-b border-slate-100 dark:border-slate-800">
                    <div class="w-10 h-10 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <HandCoins :size="20" />
                    </div>
                    <div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                            Pelunasan Gaji Pegawai
                        </h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400">
                            Posting pengeluaran kas/bank untuk pembayaran gaji
                        </p>
                    </div>
                </div>

                <!-- Summary Box -->
                <div class="bg-slate-50 dark:bg-slate-900 p-3.5 rounded-md border border-slate-200 dark:border-slate-800 mb-4 text-xs space-y-1.5">
                    <div class="flex justify-between">
                        <span class="text-slate-500">Penerima Gaji:</span>
                        <span class="font-bold text-slate-900 dark:text-slate-100">{{ payroll.employee?.full_name }}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-slate-500">Rekening Tujuan:</span>
                        <span class="font-mono text-slate-800 dark:text-slate-200">{{ payroll.employee?.bank_name || '-' }} ({{ payroll.employee?.bank_account_number || '-' }})</span>
                    </div>
                    <div class="flex justify-between pt-1 border-t border-slate-200 dark:border-slate-800">
                        <span class="font-bold text-slate-700 dark:text-slate-300">Nominal THP:</span>
                        <span class="font-mono font-bold text-emerald-600 dark:text-emerald-400 text-sm">{{ formatCurrency(payroll.take_home_pay) }}</span>
                    </div>
                </div>

                <!-- Form Selection: Rekening Kas / Bank -->
                <div class="mb-6">
                    <SelectInput 
                        v-model="selectedBank"
                        label="Rekening Kas / Bank Pengeluar"
                        :options="bankOptions"
                        placeholder="Pilih Rekening Kas / Bank..."
                        :required="true"
                        :errorMessage="bankError"
                    />
                    <p class="text-[11px] text-slate-400 mt-1.5 flex items-center gap-1">
                        <AlertCircle :size="12" class="shrink-0" />
                        <span>Pastikan saldo rekening mencukupi. Jurnal kas keluar akan otomatis dibukukan.</span>
                    </p>
                </div>

                <div class="flex items-center justify-end gap-3 w-full pt-3 border-t border-slate-100 dark:border-slate-800">
                    <SecondaryButton label="Batal" @click="showPayModal = false" :disabled="isProcessing" />
                    <PrimaryButton 
                        label="Bayar Sekarang" 
                        :icon="HandCoins" 
                        @click="executePay" 
                        :loading="isProcessing" 
                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 text-white" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- Semantic Modal 3: Void Confirmation with Reason (🔴 Danger Modal - Rule 7) -->
        <BottomSheet 
            :show="showVoidModal" 
            @close="showVoidModal = false"
            title="Batalkan (Void) Dokumen Payroll"
            maxWidth="32rem"
        >
            <div class="p-4 space-y-4">
                <div class="flex flex-col items-center text-center">
                    <div class="w-14 h-14 rounded-full bg-red-50 dark:bg-red-950/40 text-red-600 dark:text-red-400 flex items-center justify-center mb-3 ring-8 ring-red-50/50 dark:ring-red-950/20">
                        <XCircle :size="28" />
                    </div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-slate-100 mb-1">
                        Yakin Ingin Membatalkan Payroll?
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400 max-w-sm leading-relaxed">
                        Dokumen payroll <span class="font-bold text-slate-900 dark:text-slate-100 font-mono">{{ payroll.payroll_number }}</span> untuk <span class="font-semibold text-slate-800 dark:text-slate-200">{{ payroll.employee?.full_name }}</span> akan dibatalkan.
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1">
                        Alasan Pembatalan (Cancellation Reason) <span class="text-rose-500">*</span>
                    </label>
                    <textarea 
                        v-model="voidReason" 
                        rows="2" 
                        placeholder="Masukkan alasan pembatalan dokumen ini..." 
                        class="w-full text-xs rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-200 focus:ring-rose-500 focus:border-rose-500"
                    ></textarea>
                </div>

                <div class="w-full text-left bg-red-50/60 dark:bg-red-950/20 border border-red-200 dark:border-red-800/40 p-3 rounded-md text-xs text-red-800 dark:text-red-300">
                    <p class="flex items-start gap-2">
                        <AlertCircle :size="16" class="shrink-0 mt-0.5 text-red-600" />
                        <span>SOP Penomoran Dokumen: Nomor resmi akan dimutasi ke nomor arsip VOID untuk memungkinkan Gap Filling. Seluruh jurnal terkait akan dibalikkan otomatis.</span>
                    </p>
                </div>

                <div class="flex items-center justify-center gap-3 w-full pt-2">
                    <SecondaryButton label="Kembali" @click="showVoidModal = false" :disabled="isProcessing" class="w-full sm:w-auto" />
                    <DangerButton 
                        label="Ya, Batalkan (Void)" 
                        :icon="XCircle" 
                        @click="executeVoid" 
                        :loading="isProcessing" 
                        class="w-full sm:w-auto" 
                    />
                </div>
            </div>
        </BottomSheet>

        <!-- Modal Delete Draft (Semantic Danger Modal) -->
        <BottomSheet 
            :show="showDeleteModal" 
            @close="showDeleteModal = false" 
            title="Hapus Draf Payroll" 
            maxWidth="28rem"
        >
            <div class="text-center p-2">
                <div class="w-12 h-12 rounded-full bg-rose-50 dark:bg-rose-950/40 text-rose-600 flex items-center justify-center mx-auto mb-3">
                    <Trash2 :size="24" />
                </div>
                <h4 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                    Hapus Draf Slip Gaji?
                </h4>
                <p class="text-xs text-slate-500 mt-1.5 max-w-xs mx-auto leading-relaxed">
                    Draf slip gaji <span class="font-mono font-bold">{{ payroll.payroll_number }}</span> akan dihapus permanen. Anda dapat mengkalkulasi ulang nanti.
                </p>

                <div class="mt-5 flex items-center justify-center gap-2">
                    <SecondaryButton @click="showDeleteModal = false" :disabled="isProcessing">
                        Batal
                    </SecondaryButton>
                    <DangerButton 
                        :loading="isProcessing" 
                        label="Ya, Hapus Draf" 
                        @click="executeDelete" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

<style scoped>
@media print {
    /* Hide layout chrome */
    :deep(aside), 
    :deep(nav), 
    :deep(header),
    .print\:hidden {
        display: none !important;
    }

    body {
        background-color: white !important;
        color: #0f172a !important;
        font-size: 12px !important;
    }

    /* Print-friendly container */
    main {
        padding: 0 !important;
        margin: 0 !important;
        max-width: 100% !important;
    }

    .grid {
        display: block !important;
    }

    .col-span-12, .lg\:col-span-8, .lg\:col-span-4 {
        width: 100% !important;
    }

    .print\:block {
        display: block !important;
    }

    .print\:grid {
        display: grid !important;
    }
}
</style>
