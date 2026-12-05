<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { watch } from 'vue';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';
import AddressRegionSelector from '@/Components/Form/AddressRegionSelector.vue';

import { Building2, Hash, Phone, MapPin, Store, AlertCircle, Info, User } from 'lucide-vue-next';

const props = defineProps({
    branch: Object,
    parentBranches: Array
});

const form = useForm({
    name: props.branch.name || '',
    code: props.branch.code || '',
    is_hq: Boolean(props.branch.is_hq),
    inventory_source_branch_id: props.branch.inventory_source_branch_id || null,
    address: props.branch.address || '',
    phone: props.branch.phone || '',
    contact_person: props.branch.contact_person || '',
    province_name: props.branch.province_name || '',
    city_name: props.branch.city_name || '',
    district_name: props.branch.district_name || '',
    subdistrict_id: props.branch.subdistrict_id || null,
    postal_code: props.branch.postal_code || '',
});

watch(() => form.is_hq, (isHq) => {
    if (isHq) {
        form.inventory_source_branch_id = null;
    }
});

const submit = () => {
    form.put(route('admin.branches.update', props.branch.id));
};
</script>

<template>
    <Head :title="`Edit Cabang - ${branch.name}`" />

    <AuthenticatedLayout>
        <!-- PAGE HEADER -->
        <PageHeader 
            :title="`Ubah Cabang: ${branch.name}`" 
            subtitle="Perbarui struktur organisasi, hierarki stok, atau kontak alamat cabang."
        >
            <BackButton :href="route('admin.branches.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start pb-20">
            <!-- Kolom Kiri: Form Utama (lg:col-span-2) -->
            <div class="lg:col-span-2 space-y-6">
                <CardWrapper>
                    <CardSection title="Informasi Organisasi & Wilayah" :icon="Building2">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                            
                            <TextInput 
                                label="Nama Cabang" 
                                v-model="form.name" 
                                :leftIcon="Building2"
                                placeholder="Contoh: Cabang Surabaya Barat" 
                                required 
                                :errorMessage="form.errors.name" 
                            />
                            
                            <TextInput 
                                label="Kode Cabang (Singkatan)" 
                                v-model="form.code" 
                                :leftIcon="Hash"
                                placeholder="Contoh: SBY-01" 
                                required 
                                :errorMessage="form.errors.code" 
                                helpText="Maks. 10 karakter, digunakan pada penomoran dokumen & faktur."
                            />

                            <TextInput 
                                label="Nomor Telepon Kantor" 
                                v-model="form.phone" 
                                :leftIcon="Phone"
                                placeholder="Contoh: 031-12345678" 
                                :errorMessage="form.errors.phone" 
                            />

                            <TextInput 
                                label="Penanggung Jawab (PIC / Kontak)" 
                                v-model="form.contact_person" 
                                :leftIcon="User"
                                placeholder="Contoh: Budi Santoso (Kepala Gudang)" 
                                :errorMessage="form.errors.contact_person" 
                            />

                            <div v-if="!form.is_hq" class="md:col-span-2">
                                <SelectInput 
                                    label="Sumber Stok Induk (Opsional)" 
                                    v-model="form.inventory_source_branch_id" 
                                    :options="parentBranches" 
                                    placeholder="Pilih cabang induk suplai..." 
                                    :errorMessage="form.errors.inventory_source_branch_id" 
                                    helpText="Kosongkan jika cabang mengelola stok secara mandiri."
                                />
                            </div>

                            <!-- Kotak Opsi Cabang Pusat (HQ) -->
                            <div 
                                class="md:col-span-2 p-4 rounded-md border transition-colors duration-150" 
                                :class="form.is_hq 
                                    ? 'bg-sky-50/80 border-sky-300 dark:bg-sky-950/40 dark:border-sky-800' 
                                    : 'bg-slate-50/70 border-slate-200 dark:bg-slate-800/40 dark:border-slate-700'"
                            >
                                <CheckboxInput 
                                    label="Jadikan Sebagai Cabang Pusat (HQ)" 
                                    v-model="form.is_hq" 
                                    :errorMessage="form.errors.is_hq" 
                                />
                                <div v-if="form.is_hq && !branch.is_hq" class="text-xs text-sky-800 dark:text-sky-300 mt-2 font-medium flex items-start gap-1.5 leading-relaxed pl-6">
                                    <AlertCircle :size="15" class="shrink-0 text-sky-600 dark:text-sky-400 mt-0.5" />
                                    <span>Peringatan: Menyimpan perubahan ini akan otomatis menurunkan status cabang HQ sebelumnya menjadi cabang reguler.</span>
                                </div>
                                <p v-else class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 pl-6">
                                    Cabang Pusat (HQ) berfungsi sebagai entitas sentral konsolidasi laporan finansial dan gudang induk.
                                </p>
                            </div>

                            <div class="md:col-span-2">
                                <TextareaInput 
                                    label="Alamat Fisik Cabang" 
                                    v-model="form.address" 
                                    :rows="2"
                                    placeholder="Tuliskan nama jalan, nomor bangunan, RT/RW, patokan..." 
                                    :errorMessage="form.errors.address" 
                                />
                            </div>

                            <div class="md:col-span-2 pt-3 border-t border-slate-200 dark:border-slate-800">
                                <AddressRegionSelector 
                                    v-model:provinceName="form.province_name"
                                    v-model:cityName="form.city_name"
                                    v-model:districtName="form.district_name"
                                    v-model:subdistrictId="form.subdistrict_id"
                                    v-model:postalCode="form.postal_code"
                                    :errors="form.errors"
                                />
                            </div>

                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- Kolom Kanan: Detail Entitas & Panduan Cabang (lg:col-span-1) -->
            <div class="lg:col-span-1 space-y-5">
                <!-- Info Status Cabang -->
                <CardWrapper>
                    <div class="p-5 space-y-3.5">
                        <div class="flex items-center gap-2 text-sky-600 dark:text-sky-400 font-bold border-b border-slate-200 dark:border-slate-800 pb-3">
                            <Info :size="18" />
                            <span class="text-sm">Ringkasan Entitas</span>
                        </div>
                        <div class="space-y-2.5 text-xs">
                            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                                <span class="text-slate-500">ID Cabang</span>
                                <span class="font-mono font-bold text-slate-800 dark:text-slate-200">#{{ branch.id }}</span>
                            </div>
                            <div class="flex items-center justify-between border-b border-slate-100 dark:border-slate-800 pb-2">
                                <span class="text-slate-500">Tipe Cabang</span>
                                <span 
                                    v-if="branch.is_hq" 
                                    class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase bg-sky-50 text-sky-700 border border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800"
                                >
                                    Pusat (HQ)
                                </span>
                                <span v-else class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                                    Satelit
                                </span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500">Kode Cabang</span>
                                <span class="font-mono font-semibold text-slate-700 dark:text-slate-300">{{ branch.code }}</span>
                            </div>
                        </div>
                    </div>
                </CardWrapper>

                <CardWrapper>
                    <div class="p-5 space-y-3.5">
                        <div class="flex items-center gap-2 text-sky-600 dark:text-sky-400 font-bold border-b border-slate-200 dark:border-slate-800 pb-3">
                            <Store :size="18" />
                            <span class="text-sm">Hierarki & Suplai Stok</span>
                        </div>
                        <div class="space-y-3 text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                            <p>
                                Mengubah kode atau nama cabang akan memperbarui informasi visual pada transaksi yang akan datang.
                            </p>
                            <ul class="list-disc pl-4 space-y-2">
                                <li>
                                    <strong>Sumber Stok Induk:</strong> Memperbarui cabang induk akan mengubah rute pemenuhan *Stock Transfer* selanjutnya.
                                </li>
                                <li>
                                    <strong>Status HQ:</strong> Menetapkan status HQ memerlukan kehati-hatian karena data finansial konsolidasi bertumpu pada HQ.
                                </li>
                            </ul>
                        </div>
                    </div>
                </CardWrapper>
            </div>

            <!-- DOCKED FLOATING FORM ACTIONS -->
            <FloatingFormActions 
                :cancelHref="route('admin.branches.index')"
                saveLabel="Simpan Perubahan"
                :isLoading="form.processing"
                :disabled="form.processing"
                class="lg:col-span-3 w-full"
            />
        </form>
    </AuthenticatedLayout>
</template>
