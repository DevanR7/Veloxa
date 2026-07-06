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
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';

import { Save, Wallet, Cpu, Users, ShieldCheck } from 'lucide-vue-next';

const props = defineProps({
    paymentMethod: Object
});

const typeOptions = [
    { label: 'Pembayaran Langsung / Tunai', value: 'direct' },
    { label: 'Pembayaran Tertunda / Transfer Bank', value: 'pending' },
    { label: 'Otomatis via Payment Gateway', value: 'gateway' },
];

const providerOptions = [
    { label: 'Midtrans', value: 'midtrans' },
    { label: 'Xendit', value: 'xendit' },
    { label: 'Stripe', value: 'stripe' },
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
    is_active: !!props.paymentMethod.is_active,
    is_available_for_client: !!props.paymentMethod.is_available_for_client,
    is_available_for_admin: !!props.paymentMethod.is_available_for_admin,
});

watch(() => form.type, (newType) => {
    if (newType === 'gateway') {
        form.client_input_config = 'none';
        form.client_status_default = 'pending_verification';
        form.internal_input_config = 'none';
        form.internal_status_default = 'pending_verification';
    } else {
        form.gateway_provider = null;
    }
});

const submit = () => form.put(route('admin.payment-methods.update', props.paymentMethod.payment_method_id));
</script>

<template>
    <Head title="Edit Metode Pembayaran" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Metode Pembayaran" subtitle="Perbarui pengaturan formulir pembayaran.">
            <BackButton :href="route('admin.payment-methods.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full">
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
                <div class="xl:col-span-1 space-y-6">
                    <CardWrapper>
                        <CardSection title="Informasi Dasar" :icon="Wallet">
                            <div class="space-y-4">
                                <TextInput label="Nama Metode Pembayaran" v-model="form.name" required :errorMessage="form.errors.name" />
                                <SelectInput label="Tipe Pembayaran" v-model="form.type" :options="typeOptions" required :errorMessage="form.errors.type" />
                                
                                <div v-if="form.type === 'gateway'" class="p-3 bg-indigo-50 border border-indigo-200 rounded-lg dark:bg-indigo-900/20 dark:border-indigo-800">
                                    <SelectInput label="Penyedia Gateway" v-model="form.gateway_provider" :options="providerOptions" required :errorMessage="form.errors.gateway_provider" />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Visibilitas" :icon="Cpu">
                            <div class="space-y-3">
                                <CheckboxInput label="Aktifkan Metode Ini" v-model="form.is_active" />
                                <CheckboxInput label="Tersedia di Portal Klien" v-model="form.is_available_for_client" />
                                <CheckboxInput label="Tersedia untuk Admin / Kasir" v-model="form.is_available_for_admin" />
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <div class="xl:col-span-2 space-y-6">
                    <div v-if="form.type === 'gateway'" class="p-6 bg-purple-50 rounded-lg border border-purple-200 text-purple-700 dark:bg-purple-900/20 dark:border-purple-800 dark:text-purple-400">
                        <p class="font-bold mb-1">Mode Payment Gateway Aktif</p>
                        <p class="text-sm">Pengaturan input form dan status pembayaran telah dikunci oleh sistem. Gateway akan mengurus konfirmasi pembayaran secara otomatis via Webhook/Callback.</p>
                    </div>

                    <template v-else>
                        <CardWrapper>
                            <CardSection title="Perilaku Form (Portal Klien)" :icon="Users">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <SelectInput label="Kebutuhan Input Klien" v-model="form.client_input_config" :options="inputConfigOptions" :errorMessage="form.errors.client_input_config" />
                                    <SelectInput label="Status Setelah Disubmit" v-model="form.client_status_default" :options="statusOptions" :errorMessage="form.errors.client_status_default" />
                                </div>
                            </CardSection>
                        </CardWrapper>

                        <CardWrapper>
                            <CardSection title="Perilaku Form (Admin / Internal)" :icon="ShieldCheck">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <SelectInput label="Kebutuhan Input Admin" v-model="form.internal_input_config" :options="inputConfigOptions" :errorMessage="form.errors.internal_input_config" />
                                    <SelectInput label="Status Setelah Disubmit" v-model="form.internal_status_default" :options="statusOptions" :errorMessage="form.errors.internal_status_default" />
                                </div>
                            </CardSection>
                        </CardWrapper>
                    </template>

                    <div class="flex justify-end gap-3 mt-6">
                        <BackButton label="Batal" :href="route('admin.payment-methods.index')" />
                        <PrimaryButton type="submit" label="Simpan Perubahan" :icon="Save" :isLoading="form.processing" />
                    </div>
                </div>
            </div>
        </form>
    </AuthenticatedLayout>
</template>

