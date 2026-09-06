<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import SelectInput from '@/Components/Form/SelectInput.vue';
import InputNumber from 'primevue/inputnumber';

// Lucide
import { Save, Receipt } from 'lucide-vue-next';

const props = defineProps({
    tax: Object,
});

const form = useForm({
    name: props.tax.name,
    // Parsing ke float agar InputNumber membaca dengan benar
    rate: parseFloat(props.tax.rate),
    tax_type: props.tax.tax_type,
    is_withholding: props.tax.is_withholding,
    is_active: props.tax.is_active,
});

const taxTypes = [
    { value: 'ppn', label: 'PPN (Pajak Pertambahan Nilai)' },
    { value: 'pph_21', label: 'PPh Pasal 21' },
    { value: 'pph_23', label: 'PPh Pasal 23' },
    { value: 'pph_4_2', label: 'PPh Pasal 4 ayat 2 (Final)' },
];

const submit = () => {
    form.put(route('admin.taxes.update', props.tax.id));
};
</script>

<template>
    <Head title="Edit Data Pajak" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Pajak" subtitle="Perbarui tarif atau status pajak.">
            <BackButton :href="route('admin.taxes.index')" />
        </PageHeader>

        <div class="max-w-3xl">
            <form @submit.prevent="submit">
                <CardWrapper>
                    <CardSection title="Informasi Pajak" :icon="Receipt">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            
                            <TextInput 
                                label="Nama Pajak" 
                                v-model="form.name" 
                                :leftIcon="Receipt"
                                placeholder="Contoh: PPN 11%" 
                                required
                                :errorMessage="form.errors.name"
                            />

                            <SelectInput
                                label="Jenis Pajak"
                                v-model="form.tax_type"
                                :options="taxTypes"
                                :error="form.errors.tax_type"
                                required
                            />

                            <div class="flex flex-col gap-1.5 w-full text-left">
                                <label class="text-sm font-medium text-gray-700 dark:text-gray-300">
                                    Besaran Tarif (%) <span class="text-red-500">*</span>
                                </label>
                                <InputNumber 
                                    v-model="form.rate" 
                                    inputId="rate" 
                                    suffix=" %" 
                                    mode="decimal" 
                                    :minFractionDigits="0" 
                                    :maxFractionDigits="2" 
                                    placeholder="Contoh: 11" 
                                    fluid
                                    :invalid="!!form.errors.rate"
                                />
                                <small v-if="form.errors.rate" class="text-red-500 flex items-center gap-1 mt-0.5">
                                    {{ form.errors.rate }}
                                </small>
                            </div>

                            <div class="md:col-span-2 flex flex-col gap-4 mt-2">
                                <CheckboxInput 
                                    v-model="form.is_withholding" 
                                    id="is_withholding" 
                                    label="Withholding Tax (Potong Pungut)" 
                                    helpText="Jika dicentang, pajak ini akan memotong jumlah yang harus dibayarkan (contoh: PPh 23)." 
                                />
                                <CheckboxInput 
                                    label="Aktifkan Pajak Ini" 
                                    v-model="form.is_active" 
                                    :errorMessage="form.errors.is_active" 
                                />
                            </div>

                        </div>
                    </CardSection>

                    <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex justify-end gap-3 rounded-b-2xl">
                        <BackButton label="Batal" :href="route('admin.taxes.index')" />
                        <PrimaryButton type="submit" label="Perbarui Pajak" :icon="Save" :isLoading="form.processing" />
                    </div>
                </CardWrapper>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
