<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CurrencyInput from '@/Components/Form/CurrencyInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import AddressRegionSelector from '@/Components/Form/AddressRegionSelector.vue';
import Badge from '@/Components/Badge.vue';
import { Store, Building, ShieldCheck, User, Phone, Mail, CreditCard, Trash2, Plus, Lock, PowerOff, Power } from 'lucide-vue-next';

const props = defineProps({
    client: {
        type: Object,
        required: true,
    },
    branches: { type: Array, default: () => [] },
    employees: { type: Array, default: () => [] },
});

const form = useForm({
    client_name: props.client.client_name || '',
    email: props.client.email || '',
    nik: props.client.nik || '',
    npwp: props.client.npwp || '',
    person_in_charge: props.client.person_in_charge || '',
    phone_numbers: (props.client.phone_numbers && props.client.phone_numbers.length > 0) ? [...props.client.phone_numbers] : [''],
    address: props.client.address || '',
    province_name: props.client.province_name || '',
    city_name: props.client.city_name || '',
    district_name: props.client.district_name || '',
    subdistrict_id: props.client.subdistrict_id || null,
    postal_code: props.client.postal_code || '',
    has_credit_limit: props.client.has_credit_limit || false,
    credit_limit: props.client.credit_limit || 0,
    branch_id: props.client.branch_id || null,
    employee_id_sales: props.client.employee_id_sales || null,
    show_deposit_balance: props.client.show_deposit_balance !== undefined ? props.client.show_deposit_balance : true,
    allow_deposit_usage: props.client.allow_deposit_usage !== undefined ? props.client.allow_deposit_usage : true,
    is_active: props.client.is_active !== undefined ? props.client.is_active : true,
});

const submit = () => form.put(route('admin.clients.update', props.client.client_id));

const addPhone = () => form.phone_numbers.push('');
const removePhone = (index) => form.phone_numbers.splice(index, 1);

const getInitials = (name) => {
    if (!name) return '?';
    const words = name.trim().split(/\s+/);
    if (words.length >= 2) {
        return (words[0][0] + words[1][0]).toUpperCase();
    }
    return name.charAt(0).toUpperCase();
};
</script>

<template>
    <Head :title="`Edit Klien: ${client.client_name}`" />

    <AuthenticatedLayout>
        <PageHeader title="Pembaruan Profil Klien" subtitle="Sesuaikan informasi profil, penanggung jawab, limit kredit, dan preferensi portal.">
            <BackButton :href="route('admin.clients.index')" />
        </PageHeader>

        <!-- Banner Info Klien (Modern Classic Card) -->
        <div class="bg-white dark:bg-gray-900 rounded-md p-5 mb-6 border border-gray-200/90 dark:border-gray-800 shadow-2xs flex flex-col sm:flex-row justify-between items-center gap-4">
            <div class="flex items-center gap-4 w-full">
                <div v-if="!client.avatar_url" class="w-13 h-13 rounded-md bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center font-bold text-lg select-none shadow-2xs shrink-0">
                    {{ getInitials(client.client_name) }}
                </div>
                <img v-else :src="client.avatar_url" class="w-13 h-13 rounded-md border border-gray-200 dark:border-gray-700 object-cover shrink-0" @error="client.avatar_url = null" />
                <div>
                    <h3 class="text-lg font-bold text-gray-900 dark:text-white">{{ client.client_name }}</h3>
                    <p class="text-xs text-gray-500 font-mono mt-0.5">{{ client.email || 'Email tidak diatur' }}</p>
                </div>
            </div>
            <div class="shrink-0 flex items-center gap-2">
                <Badge v-if="!client.is_approved" variant="warning">Akses Menunggu Approval</Badge>
                <Badge v-else-if="client.is_locked" variant="danger"><Lock :size="11" class="inline mr-1"/> Akses Dibekukan</Badge>
                <Badge v-else variant="info"><ShieldCheck :size="11" class="inline mr-1"/> Akses Portal Aktif</Badge>

                <Badge v-if="!client.is_active" variant="secondary"><PowerOff :size="11" class="inline mr-1"/> Nonaktif</Badge>
                <Badge v-else variant="success"><Power :size="11" class="inline mr-1"/> Klien Aktif</Badge>
            </div>
        </div>

        <form @submit.prevent="submit" class="pb-12 space-y-6">
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
                
                <!-- Section 1: Profil Bisnis & Kontak -->
                <CardWrapper>
                    <CardSection title="Profil Bisnis & Kontak" :icon="Store">
                        <div class="space-y-4">
                            <TextInput 
                                label="Nama Entitas / Perusahaan *" 
                                v-model="form.client_name" 
                                :leftIcon="Store" 
                                :errorMessage="form.errors.client_name" 
                                placeholder="Contoh: PT. Maju Jaya" 
                                required 
                            />

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <TextInput 
                                    label="Penanggung Jawab (PIC)" 
                                    v-model="form.person_in_charge" 
                                    :leftIcon="User" 
                                    :errorMessage="form.errors.person_in_charge" 
                                    placeholder="Contoh: Budi Santoso" 
                                />
                                <TextInput 
                                    type="email" 
                                    label="Alamat Email Klien" 
                                    v-model="form.email" 
                                    :leftIcon="Mail" 
                                    :errorMessage="form.errors.email" 
                                    placeholder="contoh@perusahaan.com (Opsional)" 
                                />
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <TextInput 
                                    label="NIK Kependudukan (Opsional)" 
                                    v-model="form.nik" 
                                    :leftIcon="CreditCard" 
                                    :errorMessage="form.errors.nik" 
                                    placeholder="16 Digit NIK" 
                                />
                                <TextInput 
                                    label="NPWP Perusahaan/Pajak (Opsional)" 
                                    v-model="form.npwp" 
                                    :leftIcon="CreditCard" 
                                    :errorMessage="form.errors.npwp" 
                                    placeholder="15/16 Digit NPWP" 
                                />
                            </div>

                            <!-- Input Multi Nomor Handphone (Bugfix: dikembalikan) -->
                            <div class="space-y-2">
                                <label class="text-xs font-semibold text-gray-700 dark:text-gray-300 uppercase tracking-wider block">
                                    Nomor Handphone / WhatsApp
                                </label>
                                <div v-for="(phone, index) in form.phone_numbers" :key="index" class="flex gap-2 items-center">
                                    <TextInput 
                                        v-model="form.phone_numbers[index]" 
                                        :leftIcon="Phone" 
                                        :errorMessage="form.errors['phone_numbers.' + index]" 
                                        placeholder="Contoh: 08123456789" 
                                        class="flex-1" 
                                    />
                                    <button 
                                        v-if="form.phone_numbers.length > 1" 
                                        type="button"
                                        @click.prevent="removePhone(index)" 
                                        class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-md transition-colors border border-transparent shrink-0 h-[40px] flex items-center justify-center"
                                        title="Hapus Nomor"
                                    >
                                        <Trash2 :size="16" />
                                    </button>
                                </div>
                                <div class="pt-1">
                                    <SecondaryButton 
                                        :icon="Plus" 
                                        label="Tambah Nomor Telepon Lain" 
                                        @click="addPhone" 
                                        type="button"
                                        class="!text-xs !py-1.5" 
                                    />
                                </div>
                            </div>

                            <TextareaInput 
                                label="Alamat Fisik / Penagihan" 
                                v-model="form.address" 
                                :rows="2" 
                                :errorMessage="form.errors.address" 
                                placeholder="Contoh: Jl. Sudirman No. 123, Komplek Ruko Blok A" 
                            />
                            
                            <div class="pt-2 border-t border-gray-150 dark:border-gray-800">
                                <AddressRegionSelector 
                                    v-model:provinceName="form.province_name"
                                    v-model:cityName="form.city_name"
                                    v-model:districtName="form.district_name"
                                    v-model:subdistrictId="form.subdistrict_id"
                                    v-model:postalCode="form.postal_code"
                                    :errors="form.errors"
                                />
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
                                <SelectInput 
                                    label="Cabang (Branch) *" 
                                    v-model="form.branch_id" 
                                    :options="props.branches" 
                                    optionLabel="name" 
                                    optionValue="id" 
                                    :errorMessage="form.errors.branch_id" 
                                    placeholder="Pilih Cabang Penanggung Jawab" 
                                    required 
                                />
                                <SelectInput 
                                    label="Staf Sales / PIC Lapangan" 
                                    v-model="form.employee_id_sales" 
                                    :options="props.employees" 
                                    optionLabel="name" 
                                    optionValue="id" 
                                    :errorMessage="form.errors.employee_id_sales" 
                                    placeholder="Pilih Staf Sales (Opsional)" 
                                />
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <!-- Section 2: Status & Pengaturan Finansial -->
                <div class="space-y-6">
                    <CardWrapper>
                        <CardSection title="Status Keaktifan Klien" :icon="ShieldCheck">
                            <div class="space-y-4">
                                <CheckboxInput
                                    v-model="form.is_active"
                                    label="Klien Aktif"
                                    description="Jika dinonaktifkan, klien ini tidak akan muncul di daftar pilihan pembuatan transaksi baru (PO, SO, Invoice)."
                                />
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Pengaturan Limit Piutang (Kredit)" :icon="Building">
                            <div class="space-y-4">
                                <CheckboxInput v-model="form.has_credit_limit" label="Batasi Maksimal Hutang/Piutang Klien Ini" />
                                <div v-if="form.has_credit_limit" class="pt-3 border-t border-gray-100 dark:border-gray-800">
                                    <CurrencyInput label="Maksimal Plafon Kredit (Rp)" v-model="form.credit_limit" :errorMessage="form.errors.credit_limit" />
                                    <p class="text-[10px] text-red-500 mt-1 font-medium">Jika klien menunggak melebihi angka ini, pesanan baru akan otomatis tertolak oleh sistem.</p>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper>
                        <CardSection title="Pengaturan Saldo Deposit" :icon="CreditCard">
                            <div class="space-y-4">
                                <CheckboxInput v-model="form.show_deposit_balance" label="Tampilkan Saldo Deposit di Portal Klien" />
                                <p class="text-[10px] text-gray-500 mt-0 ml-7">Jika dinonaktifkan, klien tidak akan dapat melihat informasi saldo deposit mereka.</p>
                                
                                <CheckboxInput v-model="form.allow_deposit_usage" label="Izinkan Penggunaan Saldo untuk Checkout/Pembayaran" />
                                <p class="text-[10px] text-gray-500 mt-0 ml-7">Jika dinonaktifkan, klien tidak dapat memotong tagihan menggunakan saldo deposit.</p>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>
            </div>

            <FloatingFormActions 
                :isProcessing="form.processing"
                saveLabel="Simpan Perubahan"
                :cancelHref="route('admin.clients.index')"
            />
        </form>
    </AuthenticatedLayout>
</template>
