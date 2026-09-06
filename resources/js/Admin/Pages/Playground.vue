<script setup>
import { ref } from 'vue';
import { Head } from '@inertiajs/vue3';
import * as echarts from 'echarts'; // Import ECharts untuk fitur LinearGradient

// Import Komponen Custom / Wrapper PrimeVue kita
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import MultiSelectInput from '@/Components/Form/MultiSelectInput.vue';
import FileInput from '@/Components/Form/FileInput.vue';
import FileDropzone from '@/Components/Form/FileDropzone.vue';
import ImageCropperInput from '@/Components/Form/ImageCropperInput.vue';

import ActivityTimeline from '@/Components/UI/ActivityTimeline.vue';
import Stepper from 'primevue/stepper';
import StepList from 'primevue/steplist';
import StepPanels from 'primevue/steppanels';
import StepItem from 'primevue/step'; 
import StepPanel from 'primevue/steppanel';

import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import CardSection from '@/Components/Card/CardSection.vue';

import StatCard from '@/Components/Dashboard/StatCard.vue';
import ChartCard from '@/Components/Dashboard/ChartCard.vue';

import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';

import { useConfirm } from 'primevue/useconfirm';
import ConfirmDialog from 'primevue/confirmdialog';
import Toast from 'primevue/toast';
import { useToast } from 'primevue/usetoast';
import { CheckCircle2, XCircle, AlertTriangle, Info, X } from 'lucide-vue-next';

import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import Tag from 'primevue/tag';

// Data dummy untuk simulasi tabel ERP
const dummyTransaksi = ref([
    { id: 'INV-1001', klien: 'PT Nasmoco Majapahit', tanggal: '2026-05-01', total: 15000000, status: 'Lunas' },
    { id: 'INV-1002', klien: 'AEON Store', tanggal: '2026-05-03', total: 8500000, status: 'Pending' },
    { id: 'INV-1003', klien: 'Tangwin Cut Studio', tanggal: '2026-05-05', total: 4200000, status: 'Lunas' },
    { id: 'INV-1004', klien: 'Cerebra ID', tanggal: '2026-05-06', total: 1250000, status: 'Batal' },
    { id: 'INV-1005', klien: 'Gelael', tanggal: '2026-05-07', total: 9300000, status: 'Pending' },
]);

// Opsi ECharts Kompleks (The ERP Level)
const chartOption = ref({
    title: {
        text: 'Analisis Arus Kas & Margin',
        left: 'left',
        textStyle: { color: '#64748b', fontSize: 14 }
    },
    tooltip: {
        trigger: 'axis',
        axisPointer: { type: 'cross', crossStyle: { color: '#999' } }
    },
    toolbox: {
        feature: {
            dataView: { show: true, readOnly: false }, 
            magicType: { show: true, type: ['line', 'bar'] }, 
            restore: { show: true }, 
            saveAsImage: { show: true } 
        }
    },
    legend: { data: ['Pendapatan', 'Pengeluaran', 'Margin Laba'], top: 10, left: 'center' },
    grid: { top: 80, left: '3%', right: '4%', bottom: '15%', containLabel: true },
    xAxis: [
        {
            type: 'category',
            data: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'],
            axisPointer: { type: 'shadow' }
        }
    ],
    yAxis: [
        {
            type: 'value',
            name: 'Nominal (Juta)',
            min: 0,
            max: 2500,
            interval: 500,
            axisLabel: { formatter: 'Rp {value}' }
        },
        {
            type: 'value',
            name: 'Margin (%)',
            min: 0,
            max: 100,
            interval: 20,
            axisLabel: { formatter: '{value} %' }
        }
    ],
    dataZoom: [
        { show: true, start: 0, end: 50 }, 
        { type: 'inside' } 
    ],
    series: [
        {
            name: 'Pendapatan',
            type: 'bar',
            itemStyle: { color: '#3b82f6', borderRadius: [4, 4, 0, 0] },
            data: [2000, 2200, 1800, 2400, 2300, 2100, 2500, 2100, 1900, 2300, 2400, 2500]
        },
        {
            name: 'Pengeluaran',
            type: 'bar',
            itemStyle: { color: '#ef4444', borderRadius: [4, 4, 0, 0] },
            data: [1500, 1600, 1400, 1800, 1700, 1600, 1900, 1600, 1500, 1700, 1800, 1900]
        },
        {
            name: 'Margin Laba',
            type: 'line',
            yAxisIndex: 1, 
            smooth: true,
            itemStyle: { color: '#10b981' },
            lineStyle: { width: 3, shadowColor: 'rgba(16, 185, 129, 0.5)', shadowBlur: 10 },
            data: [25, 27, 22, 25, 26, 24, 24, 24, 21, 26, 25, 24]
        }
    ]
});

// 1. LINE CHART (Grafik Garis Area)
const lineChartOption = ref({
    tooltip: { trigger: 'axis' },
    grid: { left: '3%', right: '4%', bottom: '3%', containLabel: true },
    xAxis: {
        type: 'category',
        boundaryGap: false,
        data: ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']
    },
    yAxis: { type: 'value' },
    series: [
        {
            name: 'Pengunjung Web',
            type: 'line',
            smooth: true, 
            lineStyle: { width: 3, color: '#3b82f6' },
            areaStyle: {
                color: new echarts.graphic.LinearGradient(0, 0, 0, 1, [
                    { offset: 0, color: 'rgba(59, 130, 246, 0.5)' },
                    { offset: 1, color: 'rgba(59, 130, 246, 0.0)' }
                ])
            },
            data: [120, 232, 101, 134, 90, 230, 210]
        }
    ]
});

// 2. PIE / DOUGHNUT CHART (Grafik Donat)
const pieChartOption = ref({
    tooltip: { trigger: 'item', formatter: '{a} <br/>{b}: Rp {c} Juta ({d}%)' },
    legend: { bottom: '0%', left: 'center' },
    series: [
        {
            name: 'Distribusi Biaya',
            type: 'pie',
            radius: ['40%', '70%'], 
            avoidLabelOverlap: false,
            itemStyle: {
                borderRadius: 10,
                borderColor: '#fff',
                borderWidth: 2
            },
            label: { show: false, position: 'center' },
            emphasis: {
                label: { show: true, fontSize: 18, fontWeight: 'bold' }
            },
            labelLine: { show: false },
            data: [
                { value: 1048, name: 'Operasional', itemStyle: { color: '#3b82f6' } },
                { value: 735, name: 'Marketing', itemStyle: { color: '#10b981' } },
                { value: 580, name: 'Pajak', itemStyle: { color: '#f59e0b' } },
                { value: 300, name: 'Lain-lain', itemStyle: { color: '#ef4444' } }
            ]
        }
    ]
});

// 3. BAR CHART (Grafik Batang)
const barChartOption = ref({
    tooltip: { trigger: 'axis', axisPointer: { type: 'shadow' } },
    grid: { left: '3%', right: '4%', bottom: '3%', containLabel: true },
    xAxis: {
        type: 'category',
        data: ['Semarang', 'Jakarta', 'Surabaya', 'Bandung']
    },
    yAxis: { type: 'value' },
    series: [
        {
            name: 'Target (Juta)',
            type: 'bar',
            barWidth: '20%',
            itemStyle: { color: '#cbd5e1', borderRadius: [4, 4, 0, 0] },
            data: [500, 800, 600, 400]
        },
        {
            name: 'Realisasi (Juta)',
            type: 'bar',
            barWidth: '20%',
            itemStyle: { color: '#0f172a', borderRadius: [4, 4, 0, 0] }, 
            data: [450, 850, 580, 420]
        }
    ]
});

// 4. RADAR CHART
const radarChartOption = ref({
    tooltip: {},
    legend: { data: ['Supplier A', 'Supplier B'], bottom: 0 },
    radar: {
        indicator: [
            { name: 'Kualitas', max: 100 },
            { name: 'Harga', max: 100 },
            { name: 'Kecepatan', max: 100 },
            { name: 'Pelayanan', max: 100 },
            { name: 'Garansi', max: 100 }
        ]
    },
    series: [{
        name: 'Evaluasi Supplier',
        type: 'radar',
        data: [
            {
                value: [85, 90, 90, 80, 70],
                name: 'Supplier A',
                areaStyle: { color: 'rgba(59, 130, 246, 0.3)' },
                lineStyle: { color: '#3b82f6' },
                itemStyle: { color: '#3b82f6' }
            },
            {
                value: [70, 80, 75, 95, 90],
                name: 'Supplier B',
                areaStyle: { color: 'rgba(16, 185, 129, 0.3)' },
                lineStyle: { color: '#10b981' },
                itemStyle: { color: '#10b981' }
            }
        ]
    }]
});

const formUpload = ref({
    logo_perusahaan: null,
    dokumen_legal: [],
    avatar_crop: null,
});

// Data Dummy untuk ActivityTimeline (Riwayat Pesanan)
const timelineEvents = ref([
    { title: 'Pesanan Dibuat', description: 'Sales Order #SO-1001 berhasil diinput ke sistem oleh Devan.', date: '10:00, 15 Mei', icon: 'receipt_long', color: 'bg-primary-600' },
    { title: 'Menunggu Pembayaran', description: 'Tagihan dikirim ke email PT Nasmoco Majapahit.', date: '10:15, 15 Mei', icon: 'schedule', color: 'bg-orange-500' },
    { title: 'Pembayaran Diterima', description: 'Transfer sejumlah Rp 15.000.000 telah divalidasi.', date: '14:30, 16 Mei', icon: 'payments', color: 'bg-green-500' },
    { title: 'Proses Pengiriman', description: 'Barang sedang disiapkan di gudang Semarang.', date: '09:00, 17 Mei', icon: 'local_shipping', color: 'bg-primary-400' }
]);

// Fungsi helper untuk mewarnai badge status
const getStatusSeverity = (status) => {
    switch (status) {
        case 'Lunas': return 'success';
        case 'Pending': return 'warn';
        case 'Batal': return 'danger';
        default: return 'info';
    }
};

// State untuk simulasi loading tabel
const isTableLoading = ref(false);
const reloadTable = () => {
    isTableLoading.value = true;
    setTimeout(() => { isTableLoading.value = false; }, 1500);
};

// Dummy Form State untuk test reaktivitas (v-model)
const form = ref({
    nama: 'Devan Apriandi',
    email: 'devan@example.com',
    keterangan: '',
    suplier_id: 1,
    harga_beli: 150000,
    tanggal_masuk: new Date(),
    alamat: 'Jl. Raya Industri No. 123',
    is_aktif: true,
    kategori_dipilih: [],
});

const suplierOptions = [
    { label: 'PT. Maju Bersama', value: 1 },
    { label: 'CV. Sumber Makmur', value: 2 },
    { label: 'Toko Abadi Jaya', value: 3 },
];

const kategoriOptions = [
    { label: 'Elektronik', value: 'el' },
    { label: 'Perawatan Kendaraan', value: 'pk' },
    { label: 'Komputer & Hardware', value: 'kh' },
    { label: 'Aksesoris Digital', value: 'ad' },
    { label: 'Konsumsi', value: 'ks' }
];

const confirm = useConfirm();
const toast = useToast();

// Definisikan daftar aksi untuk Dropdown
const menuAksiTransaksi = ref([
    {
        label: 'Cetak Invoice (PDF)',
        icon: 'print',
        command: () => {
            // Contoh aksi: Buka tab baru atau download
            toast.add({ severity: 'info', summary: 'Mencetak', detail: 'Dokumen sedang disiapkan...', life: 2000 });
        }
    },
    {
        label: 'Edit Transaksi',
        icon: 'edit_document',
        command: () => {
            // Contoh aksi: Redirect ke halaman edit pakai Inertia
            toast.add({ severity: 'success', summary: 'Navigasi', detail: 'Menuju halaman edit...', life: 2000 });
        }
    },
    {
        label: 'Batalkan Pesanan',
        icon: 'cancel',
        class: 'text-red-500', // Kasih warna merah khusus menu destruktif
        command: () => {
            // Panggil pop-up konfirmasi yang sudah kita buat sebelumnya!
            confirmDelete(); 
        }
    }
]);

const confirmDelete = () => {
    confirm.require({
        message: 'Apakah Anda yakin ingin menghapus data klien ini? Tindakan ini tidak dapat dibatalkan.',
        header: 'Konfirmasi Penghapusan',
        icon: 'pi pi-exclamation-triangle',
        rejectProps: {
            label: 'Batal',
            severity: 'secondary',
            outlined: true
        },
        acceptProps: {
            label: 'Ya, Hapus Data',
            severity: 'danger'
        },
        accept: () => {
            toast.add({ 
                severity: 'success', 
                summary: 'Berhasil Diselesaikan', 
                detail: 'Data klien berhasil dihapus dari sistem.', 
                life: 3000 
            });
        },
        reject: () => {
            toast.add({ 
                severity: 'info', 
                summary: 'Dibatalkan', 
                detail: 'Proses penghapusan dibatalkan.', 
                life: 2000 
            });
        }
    });
};

// State untuk test tombol loading
const isProcessing = ref(false);
const testLoading = () => {
    isProcessing.value = true;
    setTimeout(() => {
        isProcessing.value = false;
    }, 2000);
};

// Simple Dark Mode Toggle untuk Testing UI di Playground
const isDark = ref(document.documentElement.classList.contains('dark'));
const toggleTheme = () => {
    isDark.value = !isDark.value;
    if (isDark.value) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
};
</script>

<template>
    <Head title="UI Playground" />



    <div class="min-h-screen bg-white dark:bg-zinc-950 transition-colors duration-300 font-sans antialiased py-10 px-4 sm:px-6 lg:px-8 text-gray-900 dark:text-zinc-100">
        
        <div class="max-w-6xl mx-auto space-y-8">
            
            <!-- HEADER PLAYGROUND -->
            <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 bg-white dark:bg-zinc-900 p-6 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800">
                <div>
                    <h1 class="text-2xl font-extrabold flex items-center gap-2">
                        <span class="material-symbols-rounded text-primary-600 dark:text-primary-400 text-3xl">science</span> 
                        Trois UI Playground
                    </h1>
                    <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">
                        Laboratorium pengujian komponen wrapper PrimeVue v4.
                    </p>
                </div>

                <div class="flex items-center gap-4">
                    <a :href="route('admin.login')" class="text-sm font-medium text-gray-500 hover:text-primary-600 dark:hover:text-primary-400 transition-colors">
                        &larr; Kembali ke Login
                    </a>
                    
                    <button @click="toggleTheme" type="button" class="flex items-center justify-center w-10 h-10 rounded-full bg-gray-100 text-gray-600 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:hover:bg-gray-700 transition-colors">
                        <span class="material-symbols-rounded text-xl">{{ isDark ? 'light_mode' : 'dark_mode' }}</span>
                    </button>
                </div>
            </div>

            <!-- MAIN GRID -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-start">
                
                <!-- KOLOM KIRI: FORM INPUTS -->
                <div class="space-y-8">
                    <!-- INPUT TEXT & AREA -->
                    <div class="bg-white dark:bg-zinc-900 p-6 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 space-y-6">
                        <h3 class="font-bold text-lg border-b dark:border-zinc-800 pb-3 flex items-center gap-2">
                            <span class="material-symbols-rounded text-primary-500 dark:text-primary-400">text_fields</span> 
                            Text & Area Inputs
                        </h3>
                        
                        <div class="space-y-4">
                            <TextInput 
                                v-model="form.nama" 
                                label="Nama Lengkap"
                                leftIcon="person" 
                                placeholder="Masukkan nama..." 
                                required
                            />
                            
                            <TextInput 
                                v-model="form.email" 
                                label="Alamat Email"
                                leftIcon="mail"
                                type="email"
                                placeholder="klien@perusahaan.com"
                                errorMessage="Contoh pesan error validasi"
                            />

                            <TextareaInput 
                                v-model="form.alamat"
                                label="Alamat Pengiriman"
                                placeholder="Masukkan alamat lengkap..."
                                :rows="3"
                                required
                            />
                        </div>
                    </div>

                    <!-- ERP & DATA INPUTS -->
                    <div class="bg-white dark:bg-zinc-900 p-6 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 space-y-6">
                        <h3 class="font-bold text-lg border-b dark:border-zinc-800 pb-3 flex items-center gap-2">
                            <span class="material-symbols-rounded text-indigo-500">inventory_2</span> 
                            ERP & Data Selection
                        </h3>
                        
                        <div class="space-y-4">
                            <SelectInput 
                                v-model="form.suplier_id"
                                label="Pilih Supplier"
                                :options="suplierOptions"
                                placeholder="Cari supplier..."
                                required
                            />

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <CurrencyInput 
                                    v-model="form.harga_beli"
                                    label="Harga Beli"
                                    required
                                />
                                <DateInput 
                                    v-model="form.tanggal_masuk"
                                    label="Tanggal Masuk"
                                    required
                                />
                            </div>

                            <div class="bg-gray-50 dark:bg-zinc-800/50 p-4 rounded-lg border border-gray-100 dark:border-zinc-800 border-l-4 border-l-yellow-500">
                                <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-widest mb-3">Input Checkbox</h4>
                                <CheckboxInput 
                                    v-model="form.is_aktif" 
                                    label="Status Klien Aktif" 
                                />
                                <p class="text-[10px] text-gray-400 mt-2 font-mono">Nilai (Boolean): {{ form.is_aktif }}</p>
                            </div>

                            <div class="bg-gray-50 dark:bg-zinc-800/50 p-4 rounded-lg border border-gray-100 dark:border-zinc-800 border-l-4 border-l-orange-500">
                                <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-widest mb-3">Input Multi Select</h4>
                                <MultiSelectInput 
                                    v-model="form.kategori_dipilih"
                                    label="Kategori Produk"
                                    :options="kategoriOptions"
                                    placeholder="Pilih tag kategori..."
                                    required
                                />
                                <p class="text-[10px] text-gray-400 mt-2 font-mono">Nilai (Array): {{ form.kategori_dipilih }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- KOLOM KANAN: ACTIONS & STATE MONITOR -->
                <div class="space-y-8">
                    <!-- BUTTON VARIANTS -->
                    <div class="bg-white dark:bg-zinc-900 p-6 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 space-y-6">
                        <h3 class="font-bold text-lg border-b dark:border-zinc-800 pb-3 flex items-center gap-2">
                            <span class="material-symbols-rounded text-orange-500">smart_button</span> 
                            Action Buttons
                        </h3>
                        
                        <div class="space-y-6">
                            <div>
                                <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-widest mb-3">State Standar & Ikon</h4>
                                <div class="flex flex-wrap gap-3 items-center">
                                    <PrimaryButton icon="save" label="Simpan Transaksi" />
                                    <SecondaryButton icon="arrow_back" label="Kembali" />
                                    <DangerButton icon="delete" label="Hapus Data" />
                                </div>
                            </div>

                            <div class="p-4 bg-gray-50 dark:bg-zinc-800/50 rounded-lg border border-gray-100 dark:border-zinc-800">
                                <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-widest mb-3">Varian Outlined</h4>
                                <div class="flex flex-wrap gap-3 items-center">
                                    <PrimaryButton outlined icon="add" label="Tambah Baris Baru" />
                                    <DangerButton outlined icon="block" label="Batalkan Pesanan" />
                                    <DangerButton outlined icon="delete" label="Test Pop-up Konfirmasi" @click="confirmDelete" />
                                </div>
                            </div>

                            <div class="p-4 bg-gray-50 dark:bg-zinc-800/50 rounded-lg border border-gray-100 dark:border-zinc-800">
                                <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-widest mb-3">Tombol Aksi (Dropdown)</h4>
                                <ActionMenu 
                                    label="Opsi Transaksi" 
                                    :items="menuAksiTransaksi" 
                                />
                                <p class="text-[10px] text-gray-400 mt-2">*Klik tombol di atas untuk melihat menu melayang (pop-up).</p>
                            </div>

                            <div class="p-4 bg-gray-50 dark:bg-zinc-800/50 rounded-lg border border-gray-100 dark:border-zinc-800">
                                <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-widest mb-3">Tombol Navigasi Cerdas</h4>
                                <div class="flex flex-wrap gap-4 items-center">
                                    
                                    <BackButton />

                                    <BackButton 
                                        :href="route('admin.dashboard')" 
                                        label="Ke Dashboard" 
                                    />
                                    
                                </div>
                            </div>

                            <div class="p-4 bg-primary-50 dark:bg-primary-900/20 rounded-lg border border-primary-100 dark:border-primary-800/30">
                                <h4 class="text-xs font-semibold text-primary-600 dark:text-primary-400 uppercase tracking-widest mb-3">Simulasi Proses (Loading)</h4>
                                <div class="flex items-center gap-4">
                                    <PrimaryButton 
                                        icon="cloud_sync" 
                                        :isLoading="isProcessing" 
                                        @click="testLoading"
                                        :label="isProcessing ? 'Memproses ke Database...' : 'Proses Jurnal Akuntansi'" 
                                    />
                                </div>
                                <p class="text-[10px] text-primary-500 mt-2">*Klik tombol di atas. Ikon otomatis menghilang dan diganti spinner PrimeVue selama loading.</p>
                            </div>
                        </div>
                    </div>

                    <!-- STATE MONITOR -->
                    <div class="bg-slate-900 text-green-400 p-6 rounded-lg shadow-lg border border-slate-800 font-mono text-sm relative overflow-hidden">
                        <div class="absolute top-0 right-0 p-4 opacity-5 pointer-events-none">
                            <span class="material-symbols-rounded text-8xl text-white">data_object</span>
                        </div>
                        <div class="flex items-center gap-2 border-b border-slate-700 pb-2 mb-4 text-white font-sans font-bold">
                            <span class="material-symbols-rounded text-sm text-primary-500">terminal</span> 
                            v-model Monitor
                        </div>
                        <pre class="overflow-x-auto whitespace-pre-wrap">{{ JSON.stringify(form, null, 2) }}</pre>
                    </div>

                    <div class="bg-white dark:bg-zinc-900 p-6 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800 mt-6">
                        <h3 class="font-bold text-lg border-b dark:border-zinc-800 pb-3 mb-6 dark:text-white flex items-center gap-2">
                            <span class="material-symbols-rounded text-gray-400">info</span> 
                            Smart Tooltip
                        </h3>
                        
                        <div class="flex flex-wrap gap-8 items-center justify-center py-4">
                            <span v-tooltip.top="'Tooltip muncul di atas'" class="cursor-pointer font-medium text-primary-500 dark:text-primary-400 border-b border-dashed border-primary-500 dark:border-primary-400 pb-1">
                                Arahkan ke Atas
                            </span>

                            <span v-tooltip.right="'Informasi tambahan di kanan'" class="cursor-pointer font-medium text-green-500 border-b border-dashed border-green-500 pb-1">
                                Arahkan ke Kanan
                            </span>

                            <div class="w-64">
                                <TextInput 
                                    label="Kode Kupon" 
                                    placeholder="Ketik kode..." 
                                    v-tooltip.bottom="'Masukkan kode voucher diskon jika ada'" 
                                />
                            </div>
                        </div>
                    </div>
                </div>

                <!-- DATATABLE SECTION (Full Width) -->
                <div class="col-span-1 lg:col-span-2 bg-white dark:bg-zinc-900 p-6 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800">
                    <div class="flex items-center justify-between border-b dark:border-zinc-800 pb-3 mb-5">
                        <h3 class="font-bold text-lg dark:text-white flex items-center gap-2">
                            <span class="material-symbols-rounded text-gray-400">table_chart</span> 
                            DataTable (Grid Master)
                        </h3>
                        
                        <SecondaryButton icon="refresh" label="Reload Data" @click="reloadTable" />
                    </div>
                    
                    <DataTable :value="dummyTransaksi" :loading="isTableLoading">
                        
                        <Column field="id" header="No. Invoice" sortable style="width: 15%"></Column>
                        <Column field="klien" header="Nama Klien" sortable style="width: 30%"></Column>
                        <Column field="tanggal" header="Tanggal" sortable style="width: 20%"></Column>
                        
                        <Column field="total" header="Total Tagihan" sortable style="width: 20%">
                            <template #body="{ data }">
                                <span class="font-mono font-medium">Rp {{ data.total.toLocaleString('id-ID') }}</span>
                            </template>
                        </Column>
                        
                        <Column field="status" header="Status" style="width: 15%">
                            <template #body="{ data }">
                                <Tag :value="data.status" :severity="getStatusSeverity(data.status)" />
                            </template>
                        </Column>

                        <Column header="Aksi" style="width: 10%">
                            <template #body="{ data }">
                                <div class="flex items-center gap-1">
                                    <TableActionButton 
                                        icon="visibility" 
                                        severity="info" 
                                        title="Lihat Detail" 
                                        @click="toast.add({ severity: 'info', summary: 'Detail', detail: 'Melihat ' + data.id, life: 2000 })"
                                    />
                                    <TableActionButton 
                                        icon="edit" 
                                        severity="warn" 
                                        title="Edit Data" 
                                        @click="toast.add({ severity: 'warn', summary: 'Edit', detail: 'Mengedit ' + data.id, life: 2000 })"
                                    />
                                    <TableActionButton 
                                        icon="delete" 
                                        severity="danger" 
                                        title="Hapus" 
                                        @click="confirmDelete"
                                    />
                                </div>
                            </template>
                        </Column>

                    </DataTable>
                </div>

            </div>

            <!-- SEKSI DASHBOARD -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mt-10">
                <StatCard title="Total Kas & Bank" value="2580000000" icon="account_balance_wallet" color="primary" isCurrency trendValue="15.2%" />
                <StatCard title="Piutang Jatuh Tempo" value="450000000" icon="assignment_late" color="orange" isCurrency trendValue="5.1%" :trendUp="false" />
                <StatCard title="Penjualan Bulan Ini" value="1250" icon="shopping_cart" color="green" trendValue="24%" />
                <StatCard title="Tagihan Tertunda" value="12" icon="description" color="red" />
            </div>

            <div class="w-full mt-8">
                <ChartCard 
                    title="Kinerja Finansial Q2 (ECharts)" 
                    :option="chartOption" 
                    height="450px" 
                />
            </div>

            <!-- KOLEKSI TEMPLATE ECHARTS -->
            <div class="mt-12">
                <h3 class="font-bold text-xl dark:text-white mb-6 border-b dark:border-zinc-800 pb-3 flex items-center gap-2">
                    <span class="material-symbols-rounded text-primary-600 text-2xl">insert_chart</span> 
                    Koleksi Template ECharts
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    
                    <ChartCard 
                        title="Tren Pengunjung Web" 
                        :option="lineChartOption" 
                        height="350px" 
                    />

                    <ChartCard 
                        title="Komposisi Biaya Operasional" 
                        :option="pieChartOption" 
                        height="350px" 
                    />

                    <ChartCard 
                        title="Perbandingan Target vs Realisasi" 
                        :option="barChartOption" 
                        height="350px" 
                    />

                    <ChartCard 
                        title="Evaluasi Performa Supplier" 
                        :option="radarChartOption" 
                        height="350px" 
                    />

                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mt-10">
                
                <div class="bg-white dark:bg-zinc-900 p-6 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800">
                    <h3 class="font-bold text-lg mb-5 dark:text-white flex items-center gap-2">
                        <span class="material-symbols-rounded text-purple-500">crop</span>
                        Image Cropper (Avatar)
                    </h3>
                    
                    <ImageCropperInput 
                        v-model="formUpload.avatar_crop"
                        label="Foto Profil Karyawan"
                        required
                    />

                    <div v-if="formUpload.avatar_crop" class="mt-4 p-3 bg-gray-50 dark:bg-gray-800 rounded-lg text-[10px] font-mono break-all text-gray-500">
                        <strong>Terdeteksi:</strong> Object File (Blob)<br>
                        <strong>Ukuran:</strong> {{ (formUpload.avatar_crop.size / 1024).toFixed(2) }} KB
                    </div>
                </div>

                <div class="bg-white dark:bg-zinc-900 p-6 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800">
                    <h3 class="font-bold text-lg mb-5 dark:text-white flex items-center gap-2">
                        <span class="material-symbols-rounded text-blue-500">cloud_upload</span>
                        FileDropzone (Custom Dropzone Uploader)
                    </h3>
                    <FileDropzone 
                        v-model="formUpload.logo_perusahaan"
                        label="Upload Logo Perusahaan & Dokumen"
                        dropzoneTitle="Tarik & lepas berkas ke sini"
                        hint="Mendukung Gambar, PDF, Excel up to 10MB"
                        required
                    />
                </div>

                <div class="bg-white dark:bg-zinc-900 p-6 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800">
                    <h3 class="font-bold text-lg mb-5 dark:text-white flex items-center gap-2">
                        <span class="material-symbols-rounded text-green-500">attach_file</span>
                        FileInput (Basic Uploader - Compact)
                    </h3>
                    <FileInput 
                        v-model="formUpload.dokumen_legal"
                        label="Lampiran NPWP & Akta"
                        multiple
                        accept=".pdf,.doc,.docx"
                        placeholder="Pilih berkas PDF atau Word..."
                    />
                </div>

            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-10">
                
                <div class="bg-white dark:bg-zinc-900 p-6 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800">
                    <h3 class="font-bold text-lg border-b dark:border-zinc-800 pb-3 mb-6 dark:text-white flex items-center gap-2">
                        <span class="material-symbols-rounded text-gray-400">history</span> 
                        Riwayat Transaksi (Timeline)
                    </h3>
                    
                    <ActivityTimeline :events="timelineEvents" />
                </div>

                <div class="bg-white dark:bg-zinc-900 p-6 rounded-lg shadow-sm border border-gray-100 dark:border-zinc-800">
                    <h3 class="font-bold text-lg border-b dark:border-zinc-800 pb-3 mb-6 dark:text-white flex items-center gap-2">
                        <span class="material-symbols-rounded text-gray-400">linear_scale</span> 
                        Wizard Form (Stepper)
                    </h3>
                    
                    <Stepper value="1">
                        <StepList>
                            <StepItem value="1">Data Info</StepItem>
                            <StepItem value="2">Pajak</StepItem>
                            <StepItem value="3">Selesai</StepItem>
                        </StepList>
                        <StepPanels>
                            <StepPanel v-slot="{ activateCallback }" value="1">
                                <div class="py-6 border-2 border-dashed border-gray-200 dark:border-gray-700 rounded-lg mt-4 flex flex-col items-center justify-center min-h-[150px]">
                                    <p class="text-sm text-gray-500 mb-4">Isi Data Informasi Umum di sini...</p>
                                    <PrimaryButton label="Selanjutnya" icon="arrow_forward" @click="activateCallback('2')" />
                                </div>
                            </StepPanel>
                            
                            <StepPanel v-slot="{ activateCallback }" value="2">
                                <div class="py-6 border-2 border-dashed border-primary-200 dark:border-primary-900/50 rounded-lg mt-4 flex flex-col items-center justify-center min-h-[150px] bg-primary-50/30 dark:bg-primary-900/10">
                                    <p class="text-sm text-gray-500 mb-4">Pilih pengaturan faktur pajak...</p>
                                    <div class="flex gap-2">
                                        <SecondaryButton label="Kembali" icon="arrow_back" @click="activateCallback('1')" />
                                        <PrimaryButton label="Selanjutnya" icon="arrow_forward" @click="activateCallback('3')" />
                                    </div>
                                </div>
                            </StepPanel>

                            <StepPanel v-slot="{ activateCallback }" value="3">
                                <div class="py-6 border-2 border-dashed border-green-200 dark:border-green-900/50 rounded-lg mt-4 flex flex-col items-center justify-center min-h-[150px] bg-green-50/30 dark:bg-green-900/10">
                                    <span class="material-symbols-rounded text-4xl text-green-500 mb-2">task_alt</span>
                                    <p class="text-sm font-medium text-green-700 dark:text-green-400 mb-4">Data siap disimpan!</p>
                                    <SecondaryButton label="Edit Ulang" icon="arrow_back" @click="activateCallback('2')" />
                                </div>
                            </StepPanel>
                        </StepPanels>
                    </Stepper>

                </div>
            </div>

            <!-- DEMO FORM CREATE SECTION (Full Width) -->
            <div class="max-w-4xl mx-auto mt-12 pb-20">
                <div class="flex items-center gap-2 mb-6">
                    <span class="material-symbols-rounded text-primary-600 dark:text-primary-400 bg-primary-50 dark:bg-primary-900/30 p-2 rounded-lg">add_task</span>
                    <h2 class="text-xl font-bold dark:text-white">Simulasi Form Create (Layout Standar)</h2>
                </div>

                <CardWrapper>
                    
                    <CardHeader 
                        title="Tambah Klien Baru" 
                        description="Lengkapi informasi detail klien untuk keperluan invoice dan faktur pajak."
                    >
                        <template #actions>
                            <BackButton label="Batal" />
                            <PrimaryButton icon="save" label="Simpan Klien" />
                        </template>
                    </CardHeader>

                    <CardSection title="Informasi Umum" icon="domain">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <TextInput label="Nama Perusahaan" placeholder="PT / CV..." required />
                            <TextInput label="Email Perusahaan" type="email" placeholder="email@perusahaan.com" required />
                            <TextInput label="Nomor Telepon" placeholder="08xxx..." />
                            <SelectInput label="Status Klien" :options="[{label: 'Aktif', value: 1}, {label: 'Non-Aktif', value: 0}]" />
                        </div>
                    </CardSection>

                    <CardSection title="Legalitas & Alamat" icon="account_balance">
                        <div class="space-y-6">
                            <TextInput label="Nomor NPWP" placeholder="00.000.000.0-000.000" />
                            <TextareaInput label="Alamat Lengkap" :rows="3" placeholder="Jalan, RT/RW, Kelurahan..." required />
                        </div>
                    </CardSection>

                </CardWrapper>
            </div>
        </div>
    </div>
</template>

