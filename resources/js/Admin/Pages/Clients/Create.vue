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
import { useDraft } from '@/Composables/useDraft.js';
import { Store, ShieldCheck, Building, User, Phone, Mail, Trash2, Plus, CreditCard } from 'lucide-vue-next';

const props = defineProps({
    branches: { type: Array, default: () => [] },
    employees: { type: Array, default: () => [] },
});

const form = useForm({
    client_name: '',
    email: '',
    nik: '',
    npwp: '',
    person_in_charge: '',
    phone_numbers: [''],
    address: '',
    province_name: '',
    city_name: '',
    district_name: '',
    subdistrict_id: null,
    postal_code: '',
    has_credit_limit: false,
    credit_limit: 0,
    branch_id: null,
    employee_id_sales: null,
    create_user_account: 'none',
    show_deposit_balance: true,
    allow_deposit_usage: true,
    is_active: true,
});

const portalAccessOptions = [
    { label: 'Tidak (Abaikan Akses Portal)', value: 'none' },
    { label: 'Ya, Lanjutkan Pendaftaran Akun Portal Klien', value: 'manual' }
];

const { lastSaved, hasDraftLoaded, clearDraftAndReload, clearDraft } = useDraft('draft_client_create', form);

const addPhone = () => form.phone_numbers.push('');
const removePhone = (index) => form.phone_numbers.splice(index, 1);

const submit = () => {
    form.post(route('admin.clients.store'), {
        onSuccess: () => {
            clearDraft();
        }
    });
};
</script>

<template>
    <Head title="Pendaftaran Klien Baru" />
    <AuthenticatedLayout>
        <PageHeader title="Pendaftaran Klien Baru" subtitle="Daftarkan entitas pelanggan perusahaan dan kelola opsi akses portal klien.">
            <BackButton :href="route('admin.clients.index')" />
        </PageHeader>

        <div class="w-full mx-auto">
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

                    <!-- Section 2: Akses Portal & Limit Piutang -->
                    <div class="space-y-6">
                        <CardWrapper>
                            <CardSection title="Konfigurasi Akses Portal Klien" :icon="ShieldCheck">
                                <div class="space-y-4">
                                    <SelectInput 
                                        label="Daftarkan ke Portal Klien saat ini?"
                                        v-model="form.create_user_account"
                                        :options="portalAccessOptions"
                                        :errorMessage="form.errors.create_user_account"
                                        :filter="false"
                                        :showClear="false"
                                    />
                                    
                                    <p v-if="form.create_user_account === 'none'" class="text-[11px] text-gray-500 leading-relaxed bg-gray-50 dark:bg-gray-800/40 border border-gray-200 dark:border-gray-700 p-2.5 rounded-md">
                                        Klien didaftarkan hanya sebagai entitas bisnis (tanpa akun portal). Akses portal dapat ditambahkan sewaktu-waktu sesuai kelayakan.
                                    </p>
                                    <p v-else-if="form.create_user_account === 'manual'" class="text-[11px] text-amber-800 dark:text-amber-300 leading-relaxed bg-amber-50/70 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-900/40 p-2.5 rounded-md">
                                        Setelah menyimpan, Anda akan <strong>otomatis dialihkan ke halaman pendaftaran Akun Portal</strong> untuk mengatur kredensial dan kata sandi akun klien ini secara manual.
                                    </p>
                                    
                                    <div class="border-t border-gray-150 dark:border-gray-800 my-4"></div>
                                    <CheckboxInput
                                        v-model="form.is_active"
                                        label="Klien Aktif"
                                        description="Jika dinonaktifkan, klien ini tidak akan muncul di daftar pilihan pembuatan transaksi baru."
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
                    saveLabel="Simpan Data Klien"
                    :cancelHref="route('admin.clients.index')"
                    :lastSaved="lastSaved"
                    :hasDraftLoaded="hasDraftLoaded"
                    @clearDraft="clearDraftAndReload"
                />
            </form>
        </div>
    </AuthenticatedLayout>
</template>
