<script setup>
import { Head, useForm, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';

import { FileText, FileWarning, ArrowRightLeft, CheckCircle, XCircle, Package } from 'lucide-vue-next';
import { ref } from 'vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';

const props = defineProps({
    changeRequest: Object
});

const form = useForm({
    action: '',
    admin_notes: ''
});

const formatReqId = (id) => `REQ-${String(id).padStart(4, '0')}`;
const formatDate = (dateString) => new Date(dateString).toLocaleString('id-ID', { day: '2-digit', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const showConfirmModal = ref(false);
const pendingAction = ref('');

const openConfirmModal = (actionType) => {
    if (actionType === 'reject' && !form.admin_notes) {
        return alert("Mohon sertakan alasan/catatan untuk penolakan ajuan ini.");
    }
    pendingAction.value = actionType;
    showConfirmModal.value = true;
};

const executeConfirm = () => {
    form.action = pendingAction.value;
    form.post(route('admin.order-change-requests.process', props.changeRequest.request_id), {
        onSuccess: () => {
            showConfirmModal.value = false;
        }
    });
};
</script>

<template>
    <Head :title="`Ajuan: ${formatReqId(changeRequest.request_id)}`" />

    <AuthenticatedLayout>
        <PageHeader :title="`Tinjauan Ajuan: ${formatReqId(changeRequest.request_id)}`" subtitle="Proses dan berikan keputusan atas permintaan modifikasi klien.">
            <BackButton :href="route('admin.order-change-requests.index')" />
        </PageHeader>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 pb-20">
            
            <!-- KOLOM KIRI: KONTEKS ORDER & KLIEN -->
            <div class="xl:col-span-1 space-y-6">
                <CardWrapper class="h-fit bg-gray-50/50 dark:bg-gray-800/30">
                    <CardSection title="Konteks Ajuan" :icon="FileText">
                        <div class="space-y-4 text-sm">
                            <div class="pb-3 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-xs text-gray-500 uppercase tracking-wider font-bold block mb-1">Target Dokumen</span>
                                <Link :href="route('admin.client-orders.show', changeRequest.order.order_id)" class="text-lg font-mono font-black text-indigo-600 hover:text-indigo-800 dark:text-indigo-400">
                                    {{ changeRequest.order.order_number }}
                                </Link>
                                <span class="block mt-1">Status SO saat ini: <span class="font-bold capitalize">{{ changeRequest.order.status }}</span></span>
                            </div>
                            <div class="pb-3 border-b border-gray-200 dark:border-gray-700">
                                <span class="text-xs text-gray-500 uppercase tracking-wider font-bold block mb-1">Diajukan Oleh Klien</span>
                                <span class="font-bold text-gray-900 dark:text-white block">{{ changeRequest.client?.client_name }}</span>
                                <span class="text-xs text-gray-400 mt-1 block">{{ formatDate(changeRequest.created_at) }}</span>
                            </div>
                            <div>
                                <span class="text-xs text-gray-500 uppercase tracking-wider font-bold block mb-1">Alasan / Catatan Klien</span>
                                <p class="text-gray-700 dark:text-gray-300 italic">"{{ changeRequest.client_notes || 'Tidak ada pesan khusus.' }}"</p>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

                <CardWrapper v-if="changeRequest.status !== 'pending'" class="border-t-4" :class="changeRequest.status === 'approved' ? 'border-t-green-500' : 'border-t-red-500'">
                    <CardSection :title="changeRequest.status === 'approved' ? 'Ajuan Disetujui' : 'Ajuan Ditolak'" :icon="changeRequest.status === 'approved' ? CheckCircle : XCircle">
                        <div class="space-y-3 text-sm text-gray-600 dark:text-gray-400">
                            <p class="text-sm">
                                Status Final: 
                                <strong class="uppercase block text-lg font-black mt-0.5" :class="changeRequest.status === 'approved' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400'">
                                    {{ changeRequest.status === 'approved' ? 'Disetujui' : 'Ditolak' }}
                                </strong>
                            </p>
                            <p class="text-xs">
                                Diproses Oleh: 
                                <span class="font-bold text-gray-900 dark:text-white">{{ changeRequest.processor?.full_name || 'Admin' }}</span>
                            </p>
                            <p class="text-xs">
                                Pada Tanggal: 
                                <span class="font-bold text-gray-900 dark:text-white">{{ formatDate(changeRequest.processed_at) }}</span>
                            </p>
                            <div v-if="changeRequest.admin_notes" class="mt-3 p-3 bg-gray-100 dark:bg-gray-800 rounded-lg text-sm text-gray-700 dark:text-gray-300 border border-gray-200/50 dark:border-gray-700/50">
                                <strong class="text-gray-900 dark:text-white">Catatan Keputusan:</strong>
                                <p class="mt-1 italic">"{{ changeRequest.admin_notes }}"</p>
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>
            </div>

            <!-- KOLOM KANAN: RINCIAN PERUBAHAN & AKSI -->
            <div class="xl:col-span-2 space-y-6">
                
                <CardWrapper>
                    <CardSection :title="changeRequest.request_type === 'cancel' ? 'Permintaan Pembatalan Total' : 'Rincian Modifikasi Item'" :icon="changeRequest.request_type === 'cancel' ? FileWarning : ArrowRightLeft">
                        
                        <!-- JIKA CANCEL -->
                        <div v-if="changeRequest.request_type === 'cancel'" class="p-6 bg-red-50 dark:bg-red-900/10 rounded-lg border border-red-200 dark:border-red-800 flex items-start gap-4">
                            <FileWarning :size="32" class="text-red-500 shrink-0" />
                            <div>
                                <h3 class="text-lg font-bold text-red-700 dark:text-red-400 mb-2">Peringatan Pembatalan Order</h3>
                                <p class="text-sm text-red-600 dark:text-red-300 leading-relaxed">
                                    Klien memohon untuk membatalkan seluruh transaksi ini. Jika Anda menyetujuinya, status SO akan langsung berubah menjadi <strong>Rejected</strong> dan tidak dapat diproses menjadi Invoice.
                                </p>
                            </div>
                        </div>

                        <!-- JIKA MODIFY ITEM -->
                        <div v-else class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
                            <table class="w-full text-left text-sm text-gray-600">
                                <thead class="bg-gray-50 dark:bg-gray-800 text-[11px] uppercase tracking-wider text-gray-500">
                                    <tr>
                                        <th class="p-3">Tindakan Klien</th>
                                        <th class="p-3">Komoditas Item</th>
                                        <th class="p-3 text-center">Qty Semula</th>
                                        <th class="p-3 text-center bg-blue-50/50 dark:bg-blue-900/10 text-blue-800 dark:text-blue-300">Qty Menjadi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                    <tr v-for="item in changeRequest.items" :key="item.item_id">
                                        <td class="p-3 font-bold">
                                            <span v-if="item.action === 'add'" class="text-green-600">+ Item Baru</span>
                                            <span v-else-if="item.action === 'remove'" class="text-red-600">- Hapus Item</span>
                                            <span v-else class="text-amber-600">~ Ubah Jumlah</span>
                                        </td>
                                        <td class="p-3">
                                            <div class="font-bold text-gray-900 dark:text-white">{{ item.product?.product_name }}</div>
                                        </td>
                                        <td class="p-3 text-center text-gray-400">
                                            <span v-if="item.action === 'add'">-</span>
                                            <span v-else>{{ item.original_quantity }} {{ item.product?.unit?.name }}</span>
                                        </td>
                                        <td class="p-3 text-center font-black text-gray-900 dark:text-white bg-blue-50/30 dark:bg-blue-900/5">
                                            <span v-if="item.action === 'remove'">0</span>
                                            <span v-else>{{ item.requested_quantity }} {{ item.product?.unit?.name }}</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                    </CardSection>
                </CardWrapper>

                <!-- KOTAK EKSEKUSI (HANYA MUNCUL JIKA PENDING) -->
                <CardWrapper v-if="changeRequest.status === 'pending'" class="border-t-4 border-t-indigo-500 shadow-lg">
                    <CardSection title="Keputusan Admin" :icon="CheckCircle">
                        <div class="space-y-4">
                            <TextareaInput 
                                v-model="form.admin_notes" 
                                label="Catatan Balasan untuk Klien (Opsional, Wajib jika Ditolak)" 
                                placeholder="Tulis pesan mengenai keputusan Anda..." 
                                :rows="3" 
                            />
                            
                            <div class="flex items-center gap-3 pt-4 border-t border-gray-100 dark:border-gray-800">
                                <PrimaryButton 
                                    @click="openConfirmModal('approve')" 
                                    :icon="CheckCircle" 
                                    label="Setujui Perubahan" 
                                    class="!bg-green-600 hover:!bg-green-700 !border-green-600 flex-1 justify-center py-3" 
                                />
                                <SecondaryButton 
                                    @click="openConfirmModal('reject')" 
                                    :icon="XCircle" 
                                    label="Tolak Ajuan" 
                                    class="!text-red-600 !border-red-200 hover:!bg-red-50 flex-1 justify-center py-3" 
                                />
                            </div>
                        </div>
                    </CardSection>
                </CardWrapper>

            </div>
        </div>

        <!-- BottomSheet Konfirmasi Keputusan -->
        <BottomSheet :show="showConfirmModal" :header="pendingAction === 'approve' ? 'Konfirmasi Persetujuan Ajuan' : 'Konfirmasi Penolakan Ajuan'" maxWidth="32rem" @close="showConfirmModal = false">
            <div class="p-2 space-y-4">
                <div class="flex items-start gap-3">
                    <div class="p-2 rounded-lg shrink-0" :class="pendingAction === 'approve' ? 'bg-green-50 dark:bg-green-900/20 text-green-600' : 'bg-red-50 dark:bg-red-900/20 text-red-600'">
                        <component :is="pendingAction === 'approve' ? CheckCircle : XCircle" :size="24" />
                    </div>
                    <p class="text-sm text-gray-600 dark:text-gray-400 leading-relaxed">
                        Apakah Anda yakin ingin melakukan <strong class="uppercase" :class="pendingAction === 'approve' ? 'text-green-600' : 'text-red-600'">{{ pendingAction === 'approve' ? 'Persetujuan' : 'Penolakan' }}</strong> untuk ajuan perubahan ini?
                    </p>
                </div>
                <div class="flex justify-end gap-3 pt-2">
                    <SecondaryButton label="Batal" @click="showConfirmModal = false" />
                    <PrimaryButton 
                        :label="pendingAction === 'approve' ? 'Ya, Setujui' : 'Ya, Tolak'" 
                        :icon="pendingAction === 'approve' ? CheckCircle : XCircle" 
                        @click="executeConfirm" 
                        :isLoading="form.processing" 
                        :class="pendingAction === 'approve' ? '!bg-green-600 hover:!bg-green-700 !border-green-600' : '!bg-red-600 hover:!bg-red-700 !border-red-600'" 
                    />
                </div>
            </div>
        </BottomSheet>
    </AuthenticatedLayout>
</template>

