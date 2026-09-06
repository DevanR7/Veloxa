<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Client/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import { 
    CheckCircle, XCircle, Calculator, Package, 
    ArrowRightLeft, AlertCircle, FileText
} from 'lucide-vue-next';
import { ref } from 'vue';

const props = defineProps({
    order: Object,
    changeRequest: Object,
});

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
const formatDate = (dateString) => new Date(dateString).toLocaleString('id-ID', { day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });

const form = useForm({
    action: '',
    client_notes: ''
});

const showConfirm = ref(false);
const confirmAction = ref('');

const openConfirm = (action) => {
    confirmAction.value = action;
    showConfirm.value = true;
};

const submitDecision = () => {
    form.action = confirmAction.value;
    form.post(route('client.requestChange.respondReconciliation', [props.order.order_id, props.changeRequest.request_id]), {
        onSuccess: () => {
            showConfirm.value = false;
        }
    });
};

const backRoute = props.order.order_source === 'sales' ? route('client.sales-orders.show', props.order.order_id) : route('client.client-orders.show', props.order.order_id);
const backLabel = props.order.order_source === 'sales' ? 'Kembali ke Rincian Pesanan' : 'Kembali ke Rincian Pesanan';

</script>

<template>
    <Head title="Tinjau Usulan Balasan (Rekonsiliasi) Admin" />

    <AuthenticatedLayout>
        <template #header>
            <PageHeader 
                title="Tinjau Usulan Perubahan dari Admin" 
                :subtitle="`Counter-proposal atas Pengajuan Perubahan: ${changeRequest.request_number}`" 
                :icon="ArrowRightLeft"
            />
        </template>

        <div class="max-w-7xl mx-auto py-6 sm:px-6 lg:px-8 space-y-6">
            <BackButton :href="backRoute" :label="backLabel" />

            <div class="p-4 bg-amber-50 dark:bg-amber-900/20 border-l-4 border-amber-500 rounded shadow-sm text-amber-800 dark:text-amber-200">
                <h4 class="font-bold flex items-center gap-2"><AlertCircle size="18"/> Admin Merespons Pengajuan Anda</h4>
                <p class="text-sm mt-1">Admin telah meninjau pengajuan perubahan Anda dan memberikan penyesuaian (Rekonsiliasi). Silakan tinjau rincian di bawah ini dan putuskan apakah Anda menyetujuinya atau menolaknya (membatalkan pengajuan).</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 pb-20">
                <div class="lg:col-span-2 space-y-6">
                    <CardWrapper>
                        <CardSection title="Usulan Rincian Item Baru (Dari Admin)" :icon="Package">
                            <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                                <table class="w-full text-left text-sm text-gray-600 min-w-[700px]">
                                    <thead class="bg-gray-50 dark:bg-gray-800 text-xs uppercase tracking-wider text-gray-500 border-b border-gray-200 dark:border-gray-700">
                                        <tr>
                                            <th class="p-3">Komoditas Produk</th>
                                            <th class="p-3 text-center w-24">Qty Baru</th>
                                            <th class="p-3 text-right w-32">Harga Satuan</th>
                                            <th class="p-3 text-right w-36">Subtotal Baru</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                        <tr v-for="(item, idx) in changeRequest.admin_reconciled_data" :key="idx" class="hover:bg-gray-50/60 dark:hover:bg-gray-800/40">
                                            <td class="p-3 align-top whitespace-normal">
                                                <div class="font-bold text-gray-900 dark:text-white text-sm">{{ item.product_name }}</div>
                                            </td>
                                            <td class="p-3 text-center font-bold text-blue-700 dark:text-blue-300 bg-blue-50/30 dark:bg-blue-900/10">
                                                {{ item.quantity }} {{ item.unit_name }}
                                            </td>
                                            <td class="p-3 text-right font-mono text-gray-700 dark:text-gray-300">
                                                {{ formatCurrency(item.price_per_unit) }}
                                                <div v-if="item.discounts && item.discounts.length > 0" class="text-[10px] text-emerald-600 mt-1">
                                                    (Ada Diskon)
                                                </div>
                                            </td>
                                            <td class="p-3 text-right font-black font-mono text-sm text-gray-900 dark:text-white">
                                                {{ formatCurrency(item.subtotal) }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <div class="mt-4 p-4 bg-gray-50/70 dark:bg-gray-800/40 rounded-xl border border-gray-200 dark:border-gray-700">
                                <h4 class="font-bold text-gray-800 dark:text-gray-200 flex items-center gap-2 mb-4 border-b border-gray-200 dark:border-gray-700 pb-2">
                                    <Calculator size="18"/> Ringkasan Harga (Counter-Proposal)
                                </h4>
                                <div class="space-y-2 text-sm">
                                    <div class="flex justify-between">
                                        <span class="text-gray-600 dark:text-gray-400">Subtotal Item</span>
                                        <span class="font-mono font-bold">{{ formatCurrency(changeRequest.reconciled_subtotal) }}</span>
                                    </div>
                                    <div class="flex justify-between" v-if="changeRequest.reconciled_discount_amount > 0">
                                        <span class="text-gray-600 dark:text-gray-400">Diskon Global ({{ parseFloat(changeRequest.reconciled_discount_percentage) }}%)</span>
                                        <span class="font-mono text-rose-500 font-bold">- {{ formatCurrency(changeRequest.reconciled_discount_amount) }}</span>
                                    </div>
                                    <div class="pt-2 border-t border-gray-200 dark:border-gray-700 flex justify-between">
                                        <span class="font-black text-gray-900 dark:text-white">TOTAL (Sebelum PPN)</span>
                                        <span class="text-lg font-black font-mono text-indigo-600 dark:text-indigo-400">{{ formatCurrency(changeRequest.reconciled_total) }}</span>
                                    </div>
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>

                <div class="lg:col-span-1 space-y-6">
                    <CardWrapper>
                        <CardSection title="Catatan dari Admin" :icon="FileText">
                            <div class="p-4 bg-blue-50/50 dark:bg-blue-900/20 border border-blue-100 dark:border-blue-800 rounded-lg text-sm text-gray-700 dark:text-gray-300">
                                <span v-if="changeRequest.admin_notes" class="whitespace-pre-wrap">{{ changeRequest.admin_notes }}</span>
                                <span v-else class="text-gray-400 italic">Admin tidak memberikan catatan tambahan.</span>
                            </div>
                            <div class="mt-2 text-xs text-gray-500 flex justify-end">
                                Direkonsiliasi pada: {{ formatDate(changeRequest.reconciled_at) }}
                            </div>
                        </CardSection>
                    </CardWrapper>

                    <CardWrapper class="border-t-4 border-t-indigo-600 shadow-md">
                        <CardSection title="Tanggapan Anda" :icon="CheckCircle">
                            <div class="space-y-4">
                                <TextareaInput 
                                    v-model="form.client_notes" 
                                    label="Catatan Balasan (Opsional)" 
                                    placeholder="Tambahkan catatan jika diperlukan..." 
                                    :rows="3" 
                                />
                                
                                <div class="flex flex-col gap-3 pt-3 border-t border-gray-150 dark:border-gray-800">
                                    <PrimaryButton 
                                        @click="openConfirm('accept')" 
                                        :icon="CheckCircle" 
                                        label="Terima Usulan Admin" 
                                        class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 justify-center py-3 text-sm font-bold shadow-xs" 
                                    />
                                    <SecondaryButton 
                                        @click="openConfirm('reject')" 
                                        :icon="XCircle" 
                                        label="Tolak & Batalkan Pengajuan" 
                                        class="!text-rose-600 !border-rose-200 hover:!bg-rose-50 dark:hover:!bg-rose-950/40 justify-center py-3 text-sm font-bold" 
                                    />
                                </div>
                            </div>
                        </CardSection>
                    </CardWrapper>
                </div>
            </div>
        </div>

        <div v-if="showConfirm" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/70 backdrop-blur-sm">
            <div class="bg-white dark:bg-gray-900 rounded-2xl p-6 shadow-2xl max-w-md w-full border border-gray-100 dark:border-gray-800">
                <div class="flex items-center gap-3 mb-4">
                    <div class="w-12 h-12 rounded-full flex items-center justify-center shrink-0" :class="confirmAction === 'accept' ? 'bg-emerald-100 text-emerald-600' : 'bg-rose-100 text-rose-600'">
                        <CheckCircle v-if="confirmAction === 'accept'" size="24" />
                        <XCircle v-else size="24" />
                    </div>
                    <div>
                        <h3 class="text-lg font-bold text-gray-900 dark:text-white">
                            {{ confirmAction === 'accept' ? 'Terima Usulan Admin?' : 'Tolak Usulan Admin?' }}
                        </h3>
                        <p class="text-sm text-gray-500">
                            {{ confirmAction === 'accept' ? 'Pesanan Anda akan diperbarui sesuai rincian rekonsiliasi yang diusulkan oleh Admin.' : 'Pengajuan revisi Anda akan dibatalkan/ditutup dan pesanan akan kembali ke status sebelum pengajuan.' }}
                        </p>
                    </div>
                </div>
                
                <div class="flex gap-3 justify-end mt-6">
                    <SecondaryButton label="Batal" @click="showConfirm = false" />
                    <PrimaryButton 
                        :label="confirmAction === 'accept' ? 'Ya, Terima' : 'Ya, Tolak'" 
                        :class="confirmAction === 'accept' ? '!bg-emerald-600 hover:!bg-emerald-700' : '!bg-rose-600 hover:!bg-rose-700 !border-rose-600'" 
                        @click="submitDecision" 
                        :isLoading="form.processing"
                    />
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
