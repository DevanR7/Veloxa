<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import { useToast } from 'primevue/usetoast';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import FloatingFormActions from '@/Components/Form/FloatingFormActions.vue';

const toast = useToast();

const form = useForm({
    start_date: new Date(new Date().getFullYear(), new Date().getMonth(), 1),
    end_date: new Date(new Date().getFullYear(), new Date().getMonth() + 1, 0),
});

const submit = () => {
    // Generate an actual file download from the server
    window.location.href = route('admin.efaktur-export.export') + '?start_date=' + 
        form.start_date.toISOString().split('T')[0] + '&end_date=' + 
        form.end_date.toISOString().split('T')[0];
};
</script>

<template>
    <Head title="Export e-Faktur CSV" />

    <AuthenticatedLayout>
        <PageHeader title="Export e-Faktur" subtitle="Download CSV file for DJP e-Faktur Desktop Application" />

        <form @submit.prevent="submit">
            <CardWrapper>
                <CardSection title="Filter Invoices">
                    <p class="text-sm text-gray-500 mb-6">Select the date range of invoices to include in the CSV export. Only invoices with a defined NSFP and PPN tax will be included.</p>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <DateInput
                            v-model="form.start_date"
                            label="Start Date"
                            id="start_date"
                            :error="form.errors.start_date"
                            required
                        />
                        <DateInput
                            v-model="form.end_date"
                            label="End Date"
                            id="end_date"
                            :error="form.errors.end_date"
                            required
                        />
                    </div>
                </CardSection>
            </CardWrapper>

            <FloatingFormActions :loading="form.processing" submit-text="Download CSV" submit-icon="pi pi-download" />
        </form>
    </AuthenticatedLayout>
</template>
