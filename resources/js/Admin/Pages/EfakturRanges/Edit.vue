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

const props = defineProps({
    range: Object
});

const toast = useToast();

const form = useForm({
    prefix: props.range.prefix,
    start_number: props.range.start_number,
    end_number: props.range.end_number,
    current_number: props.range.current_number,
    issue_date: new Date(props.range.issue_date),
    is_active: props.range.is_active
});

const submit = () => {
    form.put(route('admin.efaktur-ranges.update', props.range.efaktur_range_id), {
        preserveScroll: true,
        onSuccess: () => {
            toast.add({ severity: 'success', summary: 'Success', detail: 'Range updated successfully', life: 3000 });
        },
        onError: () => {
            toast.add({ severity: 'error', summary: 'Error', detail: 'Please check the form for errors', life: 3000 });
        }
    });
};
</script>

<template>
    <Head title="Edit NSFP Range" />

    <AuthenticatedLayout>
        <PageHeader title="Edit NSFP Range" subtitle="Update the Nomor Seri Faktur Pajak range.">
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
                        <TextInput
                            v-model="form.current_number"
                            label="Current Assigned Number"
                            id="current_number"
                            :error="form.errors.current_number"
                            required
                            helpText="The last NSFP that was successfully assigned. If none assigned, this should match the Start Number."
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

            <FloatingFormActions :loading="form.processing" submit-text="Save Changes" />
        </form>
    </AuthenticatedLayout>
</template>
