<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

import { 
    Save, Wallet, Cpu, Users, ShieldCheck, 
    Network, Info, CheckCircle2, HelpCircle, Globe 
} from 'lucide-vue-next';

const props = defineProps({
    paymentMethod: Object
});

const typeOptions = [
    { label: 'Pembayaran Langsung / Tunai (Direct)', value: 'direct' },
    { label: 'Pembayaran Tertunda / Transfer Bank (Pending)', value: 'pending' },
    { label: 'Otomatis via Payment Gateway', value: 'gateway' },
];

const providerOptions = [
    { label: 'Midtrans Payment Gateway', value: 'midtrans' },
];

const inputConfigOptions = [
    { label: 'Tidak butuh input tambahan', value: 'none' },
    { label: 'Hanya butuh upload Bukti Transfer', value: 'proof_only' },
    { label: 'Hanya butuh Nomor Referensi', value: 'reference_only' },
    { label: 'Butuh Bukti Transfer & Referensi', value: 'proof_and_reference' },
];

const statusOptions = [
    { label: 'Otomatis Lunas (Completed)', value: 'completed' },
    { label: 'Menunggu Verifikasi (Pending Verification)', value: 'pending_verification' },
];

const form = useForm({
    name: props.paymentMethod.name,
    type: props.paymentMethod.type,
    gateway_provider: props.paymentMethod.gateway_provider,
    client_input_config: props.paymentMethod.client_input_config,
    client_status_default: props.paymentMethod.client_status_default,
    internal_input_config: props.paymentMethod.internal_input_config,
    internal_status_default: props.paymentMethod.internal_status_default,
    web_input_config: props.paymentMethod.web_input_config || 'proof_only',
    web_status_default: props.paymentMethod.web_status_default || 'pending_verification',
    is_active: !!props.paymentMethod.is_active,
    is_available_for_client: !!props.paymentMethod.is_available_for_client,
    is_available_for_admin: !!props.paymentMethod.is_available_for_admin,
    is_available_for_web: !!props.paymentMethod.is_available_for_web,
});

watch(() => form.type, (newType) => {
    if (newType === 'gateway') {
        form.gateway_provider = 'midtrans';
        form.client_input_config = 'none';
        form.client_status_default = 'pending_verification';
        form.internal_input_config = 'none';
        form.internal_status_default = 'pending_verification';
        form.web_input_config = 'none';
        form.web_status_default = 'pending_verification';
    } else {
        form.gateway_provider = null;
    }
});

const submit = () => form.put(route('admin.payment-methods.update', props.paymentMethod.payment_method_id));
</script>

<template>
    <Head title="Edit Metode Pembayaran" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Metode Pembayaran" subtitle="Perbarui pengaturan formulir dan visibilitas opsi pembayaran.">
            <BackButton :href="route('admin.payment-methods.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-16 space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                
                <!-- KOLOM KIRI: Formulir Utama (lg:col-span-8) -->
                <div class="lg:col-span-8 space-y-6">
                    <!-- Card 1: Informasi Dasar -->
                    <CardWrapper>
                        <CardSection title="Informasi Dasar Metode" :icon="Wallet">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2">
                                    <TextInput 
                                        label="Nama Metode Pembayaran *" 
                                        v-model="form.name" 
                                        :leftIcon="Wallet"
                                        placeholder="Cth: Tunai (Cash), Transfer BCA, Midtrans QRIS..." 
                                        required 
                                        :errorMessage="form.errors.name" 
                                    />
                                </div>

                                <div :class="form.type === 'gateway' ? 'md:col-span-1' : 'md:col-span-2'">
                                    <SelectInput 
                                        label="Tipe Pembayaran *" 
                                        v-model="form.type" 
                                        :options="typeOptions" 
                                        required 
                                        :errorMessage="form.errors.type" 
                                    />
                                </div>

                                <div v-if="form.type === 'gateway'" class="md:col-span-1">
                                    <SelectInput 
                                        label="Penyedia Gateway *" 
                                        v-model="form.gateway_provider" 
                                        :options="providerOptions" 
                                        required 
                                        :errorMessage="form.errors.gateway_provider" 
                                    />
                                </div>
                            </div>

                            <!-- Gateway Info Note -->
                            <div v-if="form.type === 'gateway'" class="mt-4 p-3 bg-sky-50 dark:bg-sky-950/20 border border-sky-200 dark:border-sky-800/60 rounded-md flex items-start gap-2.5 text-xs text-sky-700 dark:text-sky-300">
                                <Info :size="16" class="shrink-0 mt-0.5 text-sky-600 dark:text-sky-400" />
                                <div class="leading-relaxed">
                                    Kredensial Server Key dan Client Key untuk koneksi Midtrans dikonfigurasi melalui berkas lingkungan <code class="px-1 py-0.5 rounded-md bg-sky-100 dark:bg-sky-900 font-mono text-[11px]">.env</code> sistem TDS.
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- Card 2: Perilaku Form Saat Transaksi -->
                    <div v-if="form.type === 'gateway'" class="p-5 bg-purple-50/80 dark:bg-purple-950/20 rounded-md border border-purple-200 dark:border-purple-800/60 text-purple-800 dark:text-purple-300 space-y-2">
                        <div class="flex items-center gap-2 font-bold text-sm">
                            <Network :size="18" class="text-purple-600 dark:text-purple-400" />
                            <span>Mode Payment Gateway Aktif</span>
                        </div>
                        <p class="text-xs leading-relaxed text-purple-700 dark:text-purple-300">
                            Pengaturan input formulir dan status pembayaran otomatis dikunci oleh sistem. Server Payment Gateway akan memproses pembuatan kode bayar (QRIS/VA) dan mengirimkan notifikasi <em>Webhook callback</em> untuk melunasi tagihan secara instan tanpa perlu verifikasi manual dari kasir.
                        </p>
                    </div>

                    <template v-else>
                        <!-- Card 2A: Form Portal Klien -->
                        <CardWrapper>
                            <CardSection title="Perilaku Form (Portal Klien)" :icon="Users">
                                <p class="text-xs text-slate-500 mb-4 leading-relaxed">
                                    Atur kolom isian tambahan yang diminta dari klien saat memilih metode pembayaran ini di portal penagihan mereka.
                                </p>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <SelectInput 
                                        label="Kebutuhan Input Klien" 
                                        v-model="form.client_input_config" 
                                        :options="inputConfigOptions" 
                                        :errorMessage="form.errors.client_input_config" 
                                    />
                                    <SelectInput 
                                        label="Status Tagihan Setelah Disubmit" 
                                        v-model="form.client_status_default" 
                                        :options="statusOptions" 
                                        :errorMessage="form.errors.client_status_default" 
                                    />
                                </div>
                            </CardSection>
                        </CardWrapper>

                        <!-- Card 2B: Form Admin / Kasir Internal -->
                        <CardWrapper>
                            <CardSection title="Perilaku Form (Admin / Kasir Internal)" :icon="ShieldCheck">
                                <p class="text-xs text-slate-500 mb-4 leading-relaxed">
                                    Atur apakah kasir internal perlu mengunggah berkas bukti pembayaran atau bisa langsung menandai transaksi lunas.
                                </p>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <SelectInput 
                                        label="Kebutuhan Input Admin" 
                                        v-model="form.internal_input_config" 
                                        :options="inputConfigOptions" 
                                        :errorMessage="form.errors.internal_input_config" 
                                    />
                                    <SelectInput 
                                        label="Status Tagihan Setelah Disubmit" 
                                        v-model="form.internal_status_default" 
                                        :options="statusOptions" 
                                        :errorMessage="form.errors.internal_status_default" 
                                    />
                                </div>
                            </CardSection>
                        </CardWrapper>

                        <!-- Card 2C: Form Website Publik / Marketplace -->
                        <CardWrapper>
                            <CardSection title="Perilaku Form (Website Publik / Marketplace)" :icon="Globe">
                                <p class="text-xs text-slate-500 mb-4 leading-relaxed">
                                    Atur kolom isian tambahan yang diminta dari pengunjung saat checkout di website katalog atau marketplace publik.
                                </p>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <SelectInput 
                                        label="Kebutuhan Input Web Publik" 
                                        v-model="form.web_input_config" 
                                        :options="inputConfigOptions" 
                                        :errorMessage="form.errors.web_input_config" 
                                    />
                                    <SelectInput 
                                        label="Status Pesanan Setelah Checkout" 
                                        v-model="form.web_status_default" 
                                        :options="statusOptions" 
                                        :errorMessage="form.errors.web_status_default" 
                                    />
                                </div>
                            </CardSection>
                        </CardWrapper>
                    </template>
                </div>

                <!-- KOLOM KANAN: Visibilitas & Panduan (lg:col-span-4) -->
                <div class="lg:col-span-4 space-y-6">
                    <!-- Card 3: Visibilitas & Otorisasi Penggunaan -->
                    <CardWrapper>
                        <CardSection title="Otorisasi & Visibilitas" :icon="Cpu">
                            <div class="space-y-3.5">
                                <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-100 dark:border-slate-800 space-y-2">
                                    <CheckboxInput 
                                        label="Aktifkan Metode Ini" 
                                        v-model="form.is_active" 
                                    />
                                    <p class="text-[11px] text-slate-500 pl-6 leading-relaxed">
                                        Nonaktifkan jika metode ini sedang ditutup atau tidak menerima transaksi baru.
                                    </p>
                                </div>

                                <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-100 dark:border-slate-800 space-y-2">
                                    <CheckboxInput 
                                        label="Tersedia di Portal Klien" 
                                        v-model="form.is_available_for_client" 
                                    />
                                    <p class="text-[11px] text-slate-500 pl-6 leading-relaxed">
                                        Dapat dipilih oleh pelanggan saat membayar tagihan atau invoice online.
                                    </p>
                                </div>

                                <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-100 dark:border-slate-800 space-y-2">
                                    <CheckboxInput 
                                        label="Tersedia untuk Admin / Kasir" 
                                        v-model="form.is_available_for_admin" 
                                    />
                                    <p class="text-[11px] text-slate-500 pl-6 leading-relaxed">
                                        Dapat dipilih oleh staf kasir saat mencatat penerimaan kas atau mutasi keuangan.
                                    </p>
                                </div>

                                <div class="p-3 bg-slate-50 dark:bg-slate-800/40 rounded-md border border-slate-100 dark:border-slate-800 space-y-2">
                                    <CheckboxInput 
                                        label="Tersedia di Website Publik / Marketplace" 
                                        v-model="form.is_available_for_web" 
                                    />
                                    <p class="text-[11px] text-slate-500 pl-6 leading-relaxed">
                                        Dapat dipilih oleh pengunjung retail saat checkout pesanan di web katalog/marketplace publik.
                                    </p>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- Card 4: Panduan Pemilihan Tipe (Selaras dengan Help Center) -->
                    <CardWrapper>
                        <CardSection title="Panduan Tipe Pembayaran" :icon="HelpCircle">
                            <div class="space-y-3 text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                                <div class="p-2.5 bg-emerald-50/70 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-800/60 rounded-md">
                                    <strong class="text-emerald-700 dark:text-emerald-400 block mb-0.5">Langsung / Tunai (Direct)</strong>
                                    Untuk pembayaran kas fisik di kasir atau transaksi lunas saat itu juga.
                                </div>

                                <div class="p-2.5 bg-orange-50/70 dark:bg-orange-950/20 border border-orange-200 dark:border-orange-800/60 rounded-md">
                                    <strong class="text-orange-700 dark:text-orange-400 block mb-0.5">Tertunda (Pending / Transfer)</strong>
                                    Untuk transfer bank manual yang membutuhkan pengecekan rekening koran.
                                </div>

                                <div class="p-2.5 bg-purple-50/70 dark:bg-purple-950/20 border border-purple-200 dark:border-purple-800/60 rounded-md">
                                    <strong class="text-purple-700 dark:text-purple-400 block mb-0.5">Payment Gateway</strong>
                                    Terhubung otomatis ke Midtrans (QRIS, VA, E-Wallet) dengan verifikasi otomatis.
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

            </div>

            <!-- Floating Form Actions (Aturan Baku design.md) -->
            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan"
                :cancelHref="route('admin.payment-methods.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>

