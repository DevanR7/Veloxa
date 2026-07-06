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
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';

import { Save, Building2, MapPin } from 'lucide-vue-next';

const props = defineProps({
    branch: Object,
    parentBranches: Array
});

const form = useForm({
    name: props.branch.name,
    code: props.branch.code,
    is_hq: props.branch.is_hq,
    inventory_source_branch_id: props.branch.inventory_source_branch_id,
    address: props.branch.address,
    phone: props.branch.phone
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
    <Head title="Edit Data Cabang" />

    <AuthenticatedLayout>
        <PageHeader title="Edit Cabang" subtitle="Perbarui struktur organisasi atau alamat cabang terkait.">
            <BackButton :href="route('admin.branches.index')" />
        </PageHeader>

        <form @submit.prevent="submit" class="w-full">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <CardWrapper>
                    <CardSection title="Informasi Organisasi" :icon="Building2">
                        <div class="space-y-4">
                            <TextInput label="Nama Cabang" v-model="form.name" required :errorMessage="form.errors.name" />
                            <TextInput label="Kode Cabang (Singkatan)" v-model="form.code" required :errorMessage="form.errors.code" />

                            <div class="p-3 mt-4 rounded-lg border" :class="form.is_hq ? 'bg-blue-50 border-blue-200 dark:bg-blue-900/20 dark:border-blue-800' : 'bg-gray-50 border-gray-200 dark:bg-gray-800/50 dark:border-gray-700'">
                                <CheckboxInput label="Jadikan Sebagai Cabang Pusat (HQ)" v-model="form.is_hq" :errorMessage="form.errors.is_hq" />
                                <p v-if="form.is_hq && !branch.is_hq" class="text-xs text-blue-600 dark:text-blue-400 mt-2 font-medium">
                                    Peringatan: Jika Anda menyimpan ini, cabang Pusat sebelumnya otomatis akan turun status.
                                </p>
                            </div>

                            <SelectInput 
                                v-if="!form.is_hq"
                                label="Sumber Stok Induk (Opsional)" 
                                v-model="form.inventory_source_branch_id" 
                                :options="parentBranches" 
                                placeholder="Pilih cabang induk..." 
                                :errorMessage="form.errors.inventory_source_branch_id" 
                            />
                        </div>
                    </CardSection>
                </CardWrapper>

                <CardWrapper>
                    <CardSection title="Detail Kontak & Alamat" :icon="MapPin">
                        <div class="space-y-4">
                            <TextInput label="Nomor Telepon Kantor" v-model="form.phone" :errorMessage="form.errors.phone" />
                            <TextareaInput label="Alamat Fisik Cabang" v-model="form.address" :rows="4" :errorMessage="form.errors.address" />
                        </div>
                    </CardSection>

                    <div class="p-6 bg-gray-50 dark:bg-gray-800/50 flex justify-end gap-3 rounded-b-2xl border-t border-gray-100 dark:border-gray-800 h-[88px] mt-auto">
                        <BackButton label="Batal" :href="route('admin.branches.index')" />
                        <PrimaryButton type="submit" label="Simpan Perubahan" :icon="Save" :isLoading="form.processing" />
                    </div>
                </CardWrapper>
            </div>
        </form>
    </AuthenticatedLayout>
</template>

