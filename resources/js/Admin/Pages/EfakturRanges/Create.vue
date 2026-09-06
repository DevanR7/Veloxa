<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import TextInput from '@/Components/Form/TextInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import CheckboxInput from '@/Components/Form/CheckboxInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

const toast = useToast();

const form = useForm({
    prefix: '010.000',
    start_number: '',
    end_number: '',
    issue_date: new Date(),
    is_active: true
});

const submit = () => {
    form.post(route('admin.efaktur-ranges.store'), {
        preserveScroll: true,
        onSuccess: () => {
            toast.add({ severity: 'success', summary: 'Success', detail: 'Range added successfully', life: 3000 });
        },
        onError: () => {
            toast.add({ severity: 'error', summary: 'Error', detail: 'Please check the form for errors', life: 3000 });
        }
    });
};
</script>

<template>
    <Head title="Add NSFP Range" />

    <AuthenticatedLayout>
        <PageHeader title="Add NSFP Range" subtitle="Enter the Nomor Seri Faktur Pajak range allocated by DJP.">
            <template #actions>
                <BackButton :href="route('admin.efaktur-ranges.index')" />
            </template>
        </PageHeader>

        <form @submit.prevent="submit">
            <CardWrapper>
                <CardSection title="Range Details">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <TextInput
                            v-model="form.prefix"
                            label="Prefix / Kode Faktur"
                            id="prefix"
                            :error="form.errors.prefix"
                            required
                        />
                        <DateInput
                            v-model="form.issue_date"
                            label="Issue Date (Surat DJP)"
                            id="issue_date"
                            :error="form.errors.issue_date"
                            required
                        />
                        <TextInput
                            v-model="form.start_number"
                            label="Start Number"
                            id="start_number"
                            :error="form.errors.start_number"
                            required
                        />
                        <TextInput
                            v-model="form.end_number"
                            label="End Number"
                            id="end_number"
                            :error="form.errors.end_number"
                            required
                        />
                        <div class="col-span-full">
                            <CheckboxInput
                                v-model="form.is_active"
                                label="Set as Active Range"
                                id="is_active"
                                :error="form.errors.is_active"
                                helpText="Setting this to active will deactivate all other ranges."
                            />
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>

            <FloatingFormActions :loading="form.processing" submit-text="Save Range" />
        </form>
    </AuthenticatedLayout>
</template>
