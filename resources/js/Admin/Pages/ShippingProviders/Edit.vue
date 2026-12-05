<script setup>
import { ref, watch } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

import { 
    Truck, Cpu, ShieldCheck, Info, DollarSign, Package, CheckCircle2 
} from 'lucide-vue-next';

const props = defineProps({
    shippingProvider: Object,
});

const typeOptions = [
    { label: 'Manual / Armada Sendiri / Konvensional', value: 'manual' },
    { label: 'API Gateway (Agregator Otomatis)', value: 'gateway' },
];

const gatewayProviderOptions = [
    { label: 'KiriminAja (Multi-Ekspedisi Resmi)', value: 'kiriminaja' },
];

const pricingTypeOptions = [
    { label: 'Gratis Ongkir (Rp 0)', value: 'free' },
    { label: 'Tarif Tetap (Flat Rate)', value: 'flat' },
    { label: 'Input Manual saat Order (Surat Jalan)', value: 'manual_input' },
];

const availableCouriers = [
    { id: 'jne', name: 'JNE Express' },
    { id: 'jnt', name: 'J&T Express' },
    { id: 'sicepat', name: 'SiCepat Ekspres' },
    { id: 'anteraja', name: 'Anteraja' },
    { id: 'ninja', name: 'Ninja Xpress' },
    { id: 'idexpress', name: 'ID Express' },
    { id: 'sap', name: 'SAP Express' },
];

const form = useForm({
    name: props.shippingProvider.name || '',
    code: props.shippingProvider.code || '',
    type: props.shippingProvider.type || 'manual',
    gateway_provider: props.shippingProvider.gateway_provider || null,
    pricing_type: props.shippingProvider.pricing_type || 'free',
    flat_rate: props.shippingProvider.flat_rate || 0,
    config: {
        description: props.shippingProvider.config?.description || '',
        active_couriers: props.shippingProvider.config?.active_couriers || ['jne', 'jnt', 'sicepat', 'anteraja', 'ninja', 'idexpress', 'sap'],
        allow_cod: props.shippingProvider.config?.allow_cod || false,
        default_package_type: props.shippingProvider.config?.default_package_type || 'parcel',
    },
    is_active: Boolean(props.shippingProvider.is_active),
    is_available_for_admin: Boolean(props.shippingProvider.is_available_for_admin),
    is_available_for_client: Boolean(props.shippingProvider.is_available_for_client),
});

// Switcher between manual and gateway
watch(() => form.type, (newType) => {
    if (newType === 'gateway') {
        form.gateway_provider = 'kiriminaja';
        form.pricing_type = 'calculated_api';
        form.flat_rate = 0;
    } else {
        form.gateway_provider = null;
        if (form.pricing_type === 'calculated_api') {
            form.pricing_type = 'free';
        }
    }
});

const toggleCourier = (courierId) => {
    const list = form.config.active_couriers || [];
    const index = list.indexOf(courierId);
    if (index > -1) {
        list.splice(index, 1);
    } else {
        list.push(courierId);
    }
    form.config.active_couriers = list;
};

const submit = () => form.put(route('admin.shipping-providers.update', props.shippingProvider.shipping_provider_id));
</script>

<template>
    <Head :title="`Edit Provider - ${shippingProvider.name}`" />

    <AuthenticatedLayout>
        <!-- PAGE HEADER -->
        <PageHeader 
            :title="`Ubah Provider: ${shippingProvider.name}`" 
            subtitle="Sesuaikan konfigurasi tarif, integrasi ekspedisi, dan kanal akses metode pengiriman."
        >
            <BackButton :href="route('admin.shipping-providers.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full pb-20 space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                
                <!-- KOLOM KIRI: Form Utama (lg:col-span-8) -->
                <div class="lg:col-span-8 space-y-6">
                    <!-- Card 1: Informasi Dasar -->
                    <CardWrapper>
                        <CardSection title="Informasi Dasar Provider" :icon="Truck">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2">
                                    <TextInput 
                                        label="Nama Provider Pengiriman" 
                                        v-model="form.name" 
                                        :leftIcon="Truck"
                                        placeholder="Contoh: KiriminAja Express, Kurir Toko TDS, Ambil Sendiri..." 
                                        required 
                                        :errorMessage="form.errors.name" 
                                    />
                                </div>

                                <div>
                                    <TextInput 
                                        label="Kode Unik (Slug / Identifier)" 
                                        v-model="form.code" 
                                        placeholder="Contoh: kiriminaja, kurir_internal" 
                                        required 
                                        :errorMessage="form.errors.code" 
                                        helpText="Identifier unik sistem untuk integrasi logistik."
                                    />
                                </div>

                                <div>
                                    <SelectInput 
                                        label="Tipe Pengiriman" 
                                        v-model="form.type" 
                                        :options="typeOptions" 
                                        required 
                                        :errorMessage="form.errors.type" 
                                    />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- Card 2: Konfigurasi Khusus Gateway KiriminAja -->
                    <CardWrapper v-if="form.type === 'gateway'">
                        <CardSection title="Pengaturan Gateway KiriminAja" :icon="Cpu">
                            <div class="space-y-4">
                                <SelectInput 
                                    label="Provider Gateway" 
                                    v-model="form.gateway_provider" 
                                    :options="gatewayProviderOptions" 
                                    disabled
                                />

                                <div class="bg-purple-50 dark:bg-purple-950/30 border border-purple-200 dark:border-purple-800 rounded-md p-4 text-xs text-purple-900 dark:text-purple-300 space-y-2">
                                    <div class="flex items-center gap-2 font-bold">
                                        <Info :size="15" /> Integrasi KiriminAja Aktif
                                    </div>
                                    <p class="leading-relaxed">
                                        Sistem akan otomatis menghitung tarif ongkir resmi multi-ekspedisi berdasarkan kecamatan asal cabang dan tujuan klien. Nomor Resi (AWB) dan cetak label thermal akan dibuat otomatis saat staf gudang melakukan <strong>Request Pickup</strong>.
                                    </p>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">
                                        Pilihan Kurir Ekspedisi yang Diaktifkan:
                                    </label>
                                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                                        <div 
                                            v-for="courier in availableCouriers" 
                                            :key="courier.id"
                                            @click="toggleCourier(courier.id)"
                                            class="flex items-center gap-2 p-2.5 rounded-md border cursor-pointer transition-all text-xs select-none"
                                            :class="form.config.active_couriers?.includes(courier.id)
                                                ? 'bg-purple-50 dark:bg-purple-950/40 border-purple-400 text-purple-900 dark:text-purple-200 font-bold shadow-2xs'
                                                : 'bg-white dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-slate-500 hover:border-slate-300'"
                                        >
                                            <input 
                                                type="checkbox" 
                                                :checked="form.config.active_couriers?.includes(courier.id)"
                                                class="rounded text-purple-600 focus:ring-purple-500 pointer-events-none"
                                            />
                                            <span>{{ courier.name }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- Card 3: Konfigurasi Tarif Pengiriman Manual -->
                    <CardWrapper v-else>
                        <CardSection title="Skema Ongkos Kirim" :icon="DollarSign">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div class="md:col-span-2">
                                    <SelectInput 
                                        label="Skema Perhitungan Ongkir" 
                                        v-model="form.pricing_type" 
                                        :options="pricingTypeOptions" 
                                        required 
                                        :errorMessage="form.errors.pricing_type" 
                                    />
                                </div>

                                <div v-if="form.pricing_type === 'flat'" class="md:col-span-2">
                                    <TextInput 
                                        label="Nominal Tarif Flat (Rp)" 
                                        v-model.number="form.flat_rate" 
                                        type="number"
                                        min="0"
                                        placeholder="Contoh: 15000" 
                                        required 
                                        :errorMessage="form.errors.flat_rate" 
                                    />
                                </div>

                                <div class="md:col-span-2">
                                    <TextareaInput 
                                        label="Deskripsi / Catatan Prosedur" 
                                        v-model="form.config.description" 
                                        placeholder="Contoh: Pengiriman menggunakan armada supir toko untuk radius maksimal 25 KM..." 
                                        :rows="3"
                                        helpText="Petunjuk ini akan ditampilkan kepada staf dan pelanggan saat memilih metode pengiriman."
                                    />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <!-- KOLOM KANAN: Status & Kanal Akses (lg:col-span-4) -->
                <div class="lg:col-span-4 space-y-5">
                    <CardWrapper>
                        <CardSection title="Status & Ketersediaan" :icon="ShieldCheck">
                            <div class="space-y-4">
                                <CheckboxInput 
                                    label="Aktifkan Provider Ini" 
                                    v-model="form.is_active" 
                                    description="Jika dinonaktifkan, metode tidak akan muncul di form transaksi manapun."
                                />

                                <div class="border-t border-slate-200 dark:border-slate-800 pt-3"></div>

                                <CheckboxInput 
                                    label="Tersedia untuk Admin & Kasir" 
                                    v-model="form.is_available_for_admin" 
                                    description="Dapat dipilih oleh staf saat membuat Order / Surat Jalan."
                                />

                                <CheckboxInput 
                                    label="Tersedia di B2B Portal Klien" 
                                    v-model="form.is_available_for_client" 
                                    description="Dapat dipilih oleh klien saat checkout pemesanan mandiri."
                                />
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <!-- Ringkasan Entitas -->
                    <CardWrapper>
                        <div class="p-4 space-y-3 text-xs text-slate-600 dark:text-slate-400">
                            <div class="flex items-center gap-2 text-sky-600 dark:text-sky-400 font-bold border-b border-slate-200 dark:border-slate-800 pb-2">
                                <Info :size="16" />
                                <span>Ringkasan Entitas</span>
                            </div>
                            <div class="space-y-2">
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500">ID Provider</span>
                                    <span class="font-mono font-bold text-slate-800 dark:text-slate-200">#{{ shippingProvider.shipping_provider_id }}</span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500">Tipe Logistik</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 uppercase text-[10px]">
                                        {{ shippingProvider.type === 'gateway' ? 'API Gateway' : 'Manual / Internal' }}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between">
                                    <span class="text-slate-500">Kode Unik</span>
                                    <span class="font-mono text-slate-700 dark:text-slate-300">{{ shippingProvider.code }}</span>
                                </div>
                            </div>
                        </div>
                    </CardWrapper>
                </div>

            </div>

            <!-- DOCKED FLOATING FORM ACTIONS -->
            <FloatingFormActions 
                :cancelHref="route('admin.shipping-providers.index')"
                saveLabel="Perbarui Provider"
                :isLoading="form.processing"
                :disabled="form.processing"
            />
        </form>
    </AuthenticatedLayout>
</template>
