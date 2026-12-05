<script setup>
import { ref, computed } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { usePermissions } from '@/Admin/Composables/usePermissions';

import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import DangerButton from '@/Components/UI/DangerButton.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import SOStatusTracker from '@/Components/UI/SOStatusTracker.vue';
import Modal from '@/Components/UI/Modal.vue';
import ActionMenu from '@/Components/UI/ActionMenu.vue';
import WorkflowActionCard from '@/Components/UI/WorkflowActionCard.vue';

import { FileText, MapPin, Contact, Calendar, CheckCircle2, User, Edit, ShieldCheck, Ban, Calculator, FileSignature, Receipt, ShoppingBag, Printer, MoreVertical, Undo2, Send, Clock } from 'lucide-vue-next';

const props = defineProps({
    order: Object
});

const { hasPermission } = usePermissions();
const showCancelModal = ref(false);
const isSubmitting = ref(false);

const cancelForm = useForm({
    cancel_reason: ''
});

const submitCancel = () => {
    if (cancelForm.processing) return;
    cancelForm.post(route('admin.sales-orders.cancel', props.order.order_id), {
        preserveScroll: true,
        onSuccess: () => {
            showCancelModal.value = false;
        }
    });
};

const submitOrder = () => {
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    router.post(route('admin.sales-orders.submit', props.order.order_id), {}, {
        preserveScroll: true,
        onFinish: () => { isSubmitting.value = false; }
    });
};

const revertDraft = () => {
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    router.post(route('admin.sales-orders.revert-draft', props.order.order_id), {}, {
        preserveScroll: true,
        onFinish: () => { isSubmitting.value = false; }
    });
};

const approveOrder = () => {
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    router.post(route('admin.sales-orders.approve', props.order.order_id), {}, {
        preserveScroll: true,
        onFinish: () => { isSubmitting.value = false; }
    });
};

const unapproveOrder = () => {
    if (isSubmitting.value) return;
    isSubmitting.value = true;
    router.post(route('admin.sales-orders.unapprove', props.order.order_id), {}, {
        preserveScroll: true,
        onFinish: () => { isSubmitting.value = false; }
    });
};

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);

const getWorkflowDetails = computed(() => {
    if (props.order.status === 'rejected') {
        return {
            title: 'Pesanan Penjualan Dibatalkan (VOID)',
            description: 'Dokumen pesanan ini telah dibatalkan dan nomor transaksi telah ditandai VOID.',
            variant: 'rose',
            icon: Ban
        };
    }
    switch (props.order.status) {
        case 'draft':
            return {
                title: 'Draf Pesanan Penjualan',
                description: 'Berkas pesanan ini masih dalam bentuk draf internal. Ajukan pesanan ke kantor untuk diproses lebih lanjut.',
                variant: 'slate',
                icon: FileText
            };
        case 'pending':
            return {
                title: 'Menunggu Persetujuan Internal Kantor (Pending Approval)',
                description: 'Pesanan telah diajukan dan sedang menunggu peninjauan/persetujuan dari pihak kantor/admin sebelum resmi muncul di portal klien.',
                variant: 'amber',
                icon: Clock
            };
        case 'pending_review':
            return {
                title: 'Menunggu Persetujuan Manajer (Credit Limit / Review Khusus)',
                description: 'Pesanan memerlukan peninjauan khusus oleh Manajer sebelum dapat diproses ke tahap selanjutnya.',
                variant: 'amber',
                icon: ShieldCheck
            };
        case 'approved':
            return {
                title: 'Pesanan Disetujui (Approved)',
                description: 'Pesanan telah disetujui secara resmi dan telah muncul di portal klien. Siap untuk diterbitkan Faktur / Invoice.',
                variant: 'emerald',
                icon: CheckCircle2
            };
        case 'invoiced':
            return {
                title: 'Faktur Tagihan Terbit (Invoiced)',
                description: 'Faktur tagihan telah diterbitkan untuk pesanan ini.',
                variant: 'emerald',
                icon: FileSignature
            };
        default:
            return {
                title: `Status Pesanan: ${props.order.status}`,
                description: 'Status transaksi saat ini.',
                variant: 'slate',
                icon: FileText
            };
    }
});

const getStatusBadge = (status) => {
    switch (status) {
        case 'draft': return { label: 'Draf Pesanan', variant: 'warning' };
        case 'pending': return { label: 'Pending Approval', variant: 'warning' };
        case 'pending_review': return { label: 'Menunggu Persetujuan Manajer', variant: 'warning' };
        case 'approved': return { label: 'Disetujui', variant: 'info' };
        case 'invoiced': return { label: 'Ditagihkan', variant: 'success' };
        case 'rejected': return { label: 'Ditolak / Batal', variant: 'danger' };
        default: return { label: status, variant: 'secondary' };
    }
};

const formatDate = (dateStr) => {
    if (!dateStr) return '-';
    return new Date(dateStr).toLocaleDateString('id-ID', { year: 'numeric', month: 'long', day: 'numeric' });
};

const getSalesName = computed(() => {
    if (!props.order?.salesperson) return 'Tanpa Sales (Langsung)';
    const first = props.order.salesperson.first_name || '';
    const last = props.order.salesperson.last_name || '';
    return `${first} ${last}`.trim() || 'Tanpa Sales (Langsung)';
});

const customerNotes = computed(() => {
    if (!props.order?.notes) return '';
    return props.order.notes
        .split('\n')
        .filter(line => !line.trim().startsWith('[Sistem:'))
        .join('\n')
        .trim();
});

const systemAuditLogs = computed(() => {
    if (!props.order?.notes) return [];
    return props.order.notes
        .split('\n')
        .filter(line => line.trim().startsWith('[Sistem:'))
        .map(line => line.replace(/^\[Sistem:\s*/, '').replace(/\]$/, '').trim())
        .filter(Boolean);
});

// Options Menu Aksi Sekunder
const actionMenuItems = computed(() => {
    const list = [
        {
            label: 'Cetak PDF',
            icon: Printer,
            command: () => {
                window.open(route('admin.sales-orders.print', props.order.order_id), '_blank');
            }
        }
    ];

    if (['draft', 'pending', 'pending_review'].includes(props.order.status)) {
        list.push({
            label: 'Edit Order',
            icon: Edit,
            command: () => {
                router.visit(route('admin.sales-orders.edit', props.order.order_id));
            }
        });
    }

    if (['pending', 'pending_review'].includes(props.order.status)) {
        if (hasPermission('approve-sales-orders')) {
            list.push({
                label: 'Setujui Pesanan (ACC)',
                icon: CheckCircle2,
                class: 'text-emerald-600 font-bold',
                command: () => {
                    approveOrder();
                }
            });
        }
        list.push({
            label: 'Tarik ke Draf (Batal Pengajuan)',
            icon: Undo2,
            class: 'text-amber-600 font-bold',
            command: () => {
                revertDraft();
            }
        });
    }

    if (props.order.status === 'pending_review' && hasPermission('approve-sales-orders')) {
        list.push({
            label: 'Tinjau Kelayakan (Manajer)',
            icon: ShieldCheck,
            class: 'text-orange-600 font-bold',
            command: () => {
                router.visit(route('admin.client-order-reviews.show', props.order.order_id));
            }
        });
    }

    if (props.order.status === 'approved' && !props.order.invoice_id && hasPermission('approve-sales-orders')) {
        list.push({
            label: 'Batalkan Persetujuan (Unapprove)',
            icon: Undo2,
            class: 'text-amber-600 font-bold',
            command: () => {
                unapproveOrder();
            }
        });
    }

    if (['draft', 'pending', 'pending_review', 'approved'].includes(props.order.status)) {
        list.push({
            label: 'Batalkan Order',
            icon: Ban,
            class: 'text-red-600 font-bold',
            command: () => {
                showCancelModal.value = true;
            }
        });
    }

    /* 
    TODO: Fitur Pengajuan Edit/Batal sedang dalam tahap pengembangan (OrderChangeRequestController@create belum tersedia).
    if (['approved', 'invoiced'].includes(props.order.status)) {
        list.push({
            label: 'Pengajuan Edit / Batal',
            icon: FileSignature,
            command: () => {
                router.visit(route('admin.order-change-requests.create', props.order.order_id));
            }
        });
    }
    */

    return list;
});
</script>

<template>
    <Head :title="`Sales Order - ${order.order_number}`" />

    <AuthenticatedLayout>
        <PageHeader title="Detail Sales Order" subtitle="Pemeriksaan mendalam untuk berkas transaksi pemesanan." :badge="getStatusBadge(order.status).label" :badgeVariant="getStatusBadge(order.status).variant">
            <ActionMenu :items="actionMenuItems" label="Opsi & Aksi" :icon="MoreVertical" />
            <BackButton :href="route('admin.sales-orders.index')" />
        </PageHeader>

        <!-- Tracker Progress Status SO -->
        <SOStatusTracker :status="order.status" class="mb-6" />

        <!-- Workflow Action Card (Status Banner) -->
        <WorkflowActionCard
            :title="getWorkflowDetails.title"
            :description="getWorkflowDetails.description"
            :variant="getWorkflowDetails.variant"
            :icon="getWorkflowDetails.icon"
            class="mb-6"
        >
            <template #actions>
                <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                    <!-- DRAFT: AJUKAN PESANAN / UBAH / BATALKAN -->
                    <template v-if="order.status === 'draft'">
                        <PrimaryButton 
                            @click="submitOrder"
                            :icon="Send"
                            label="Ajukan Pesanan ke Kantor"
                            :loading="isSubmitting"
                            :disabled="isSubmitting"
                            class="w-full sm:w-auto justify-center shadow-2xs"
                        />
                        <SecondaryButton 
                            @click="router.visit(route('admin.sales-orders.edit', order.order_id))"
                            :icon="Edit"
                            label="Ubah Data"
                            :disabled="isSubmitting"
                            class="w-full sm:w-auto justify-center shadow-2xs"
                        />
                        <DangerButton 
                            @click="showCancelModal = true"
                            :icon="Ban"
                            label="Batalkan"
                            variant="outline"
                            :disabled="isSubmitting"
                            class="w-full sm:w-auto justify-center shadow-2xs"
                        />
                    </template>

                    <!-- PENDING: SETUJUI / TARIK KE DRAF / BATALKAN -->
                    <template v-else-if="order.status === 'pending'">
                        <PrimaryButton 
                            v-if="hasPermission('approve-sales-orders')"
                            @click="approveOrder"
                            :icon="CheckCircle2"
                            label="Setujui Pesanan (ACC)"
                            :loading="isSubmitting"
                            :disabled="isSubmitting"
                            class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-2xs text-white w-full sm:w-auto justify-center"
                        />
                        <SecondaryButton 
                            @click="revertDraft"
                            :icon="Undo2"
                            label="Tarik ke Draf"
                            :loading="isSubmitting"
                            :disabled="isSubmitting"
                            class="w-full sm:w-auto justify-center shadow-2xs"
                        />
                        <DangerButton 
                            @click="showCancelModal = true"
                            :icon="Ban"
                            label="Batalkan"
                            variant="outline"
                            :disabled="isSubmitting"
                            class="w-full sm:w-auto justify-center shadow-2xs"
                        />
                    </template>

                    <!-- PENDING REVIEW: SETUJUI MANAJER / TARIK KE DRAF / BATALKAN -->
                    <template v-else-if="order.status === 'pending_review'">
                        <PrimaryButton 
                            v-if="hasPermission('approve-sales-orders')"
                            @click="approveOrder"
                            :icon="ShieldCheck"
                            label="Setujui (Manajer)"
                            :loading="isSubmitting"
                            :disabled="isSubmitting"
                            class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 shadow-2xs text-white w-full sm:w-auto justify-center"
                        />
                        <SecondaryButton 
                            @click="revertDraft"
                            :icon="Undo2"
                            label="Tarik ke Draf"
                            :loading="isSubmitting"
                            :disabled="isSubmitting"
                            class="w-full sm:w-auto justify-center shadow-2xs"
                        />
                        <DangerButton 
                            @click="showCancelModal = true"
                            :icon="Ban"
                            label="Batalkan"
                            variant="outline"
                            :disabled="isSubmitting"
                            class="w-full sm:w-auto justify-center shadow-2xs"
                        />
                    </template>

                    <!-- APPROVED: BATALKAN PERSETUJUAN (UNAPPROVE) / BATALKAN ORDER -->
                    <template v-else-if="order.status === 'approved' && !order.invoice_id">
                        <SecondaryButton 
                            v-if="hasPermission('approve-sales-orders')"
                            @click="unapproveOrder"
                            :icon="Undo2"
                            label="Batalkan Persetujuan (Unapprove)"
                            :loading="isSubmitting"
                            :disabled="isSubmitting"
                            class="w-full sm:w-auto justify-center shadow-2xs"
                        />
                        <DangerButton 
                            @click="showCancelModal = true"
                            :icon="Ban"
                            label="Batalkan Order"
                            variant="outline"
                            :disabled="isSubmitting"
                            class="w-full sm:w-auto justify-center shadow-2xs"
                        />
                    </template>
                </div>
            </template>
        </WorkflowActionCard>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
            <!-- Card Informasi Pokok Transaksi -->
            <CardWrapper class="lg:col-span-2 relative overflow-hidden">
                <!-- Watermark Void -->
                <div v-if="order.status === 'rejected'" class="absolute -top-10 -right-10 opacity-10 pointer-events-none transform rotate-12">
                    <Ban :size="200" class="text-red-600" />
                </div>
                
                <CardSection title="Informasi Pokok Transaksi" :icon="FileText">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-6">
                        <!-- Grup Data Utama -->
                        <div class="space-y-4">
                            <div>
                                <span class="text-xs font-bold text-gray-400 uppercase tracking-widest block mb-1">Nomor Registrasi SO</span>
                                <div class="font-mono text-base font-black text-gray-900 dark:text-white bg-gray-50 dark:bg-gray-800/50 p-2.5 rounded-lg border border-gray-100 dark:border-gray-800 inline-block shadow-sm">
                                    {{ order.order_number }}
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest block mb-1 flex items-center gap-1"><Calendar :size="10"/> Tanggal Valid</span>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">{{ formatDate(order.order_date) }}</span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest block mb-1 flex items-center gap-1"><Calendar :size="10"/> Jatuh Tempo</span>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">{{ order.due_date ? formatDate(order.due_date) : '-' }}</span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold text-gray-400 uppercase tracking-widest block mb-1 flex items-center gap-1"><User :size="10"/> Sales Utama (PIC)</span>
                                    <span class="font-medium text-gray-800 dark:text-gray-200">
                                        {{ getSalesName }} 
                                        <span v-if="order.serving_employee_id" class="text-xs text-indigo-600 dark:text-indigo-400 font-mono font-bold">({{ order.primary_commission_percentage ?? 100 }}%)</span>
                                    </span>
                                </div>
                                <div v-if="order.serving_employee_id">
                                    <span class="text-[10px] font-bold text-emerald-600 dark:text-emerald-400 uppercase tracking-widest block mb-1 flex items-center gap-1"><User :size="10"/> Sales Melayani</span>
                                    <span class="font-medium text-emerald-700 dark:text-emerald-300">
                                        {{ order.serving_salesperson ? `${order.serving_salesperson.first_name} ${order.serving_salesperson.last_name || ''}`.trim() : '-' }}
                                        <span class="text-xs font-mono font-bold">({{ order.serving_commission_percentage ?? 0 }}%)</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Profil Detail Pelanggan Premium -->
                        <div class="p-4 bg-blue-50 dark:bg-blue-900/10 rounded-lg border border-blue-200 dark:border-blue-800 flex flex-col gap-2 text-xs leading-snug">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400 flex items-center gap-1.5 mb-1">
                                <Contact :size="12"/> Profil Pelanggan / Klien
                            </span>
                            <span class="font-black text-sm text-gray-900 dark:text-white">{{ order.client?.client_name }}</span>
                            <span class="text-gray-600 dark:text-gray-400 flex items-start gap-1.5">
                                <User class="text-gray-400 shrink-0" :size="14" />
                                <span>{{ order.client?.person_in_charge || 'Tidak ada PIC' }} <span v-if="order.client?.phone_number" class="text-gray-500 font-mono">({{ order.client.phone_number }})</span></span>
                            </span>
                            <span class="text-gray-600 dark:text-gray-400 flex items-start gap-1.5">
                                <MapPin class="text-gray-400 shrink-0" :size="14" />
                                <span>{{ order.client?.address || 'Alamat belum diatur.' }}</span>
                            </span>
                        </div>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Card Total Pembayaran & Aksi Checkout -->
            <CardWrapper class="bg-gradient-to-br from-blue-50/50 via-indigo-50/30 to-indigo-50/10 dark:from-gray-900 border border-blue-200 dark:border-gray-800 flex flex-col justify-between p-6">
                <div>
                    <span class="text-[10px] font-bold text-blue-800 dark:text-blue-400 uppercase tracking-widest flex items-center gap-1"><Calculator :size="12"/> Akumulasi Nominal Tagihan</span>
                    <h2 class="text-3xl font-black font-mono text-blue-600 dark:text-blue-400 mt-2">{{ formatCurrency(order.total_amount) }}</h2>
                </div>
                
                <div class="mt-6 pt-4 border-t border-blue-100 dark:border-gray-800 space-y-2">
                    <!-- Tombol Ajukan Order (Push ke Kantor) -->
                    <PrimaryButton v-if="order.status === 'draft'" :icon="Send" label="Ajukan Order (Kirim ke Kantor)" @click="submitOrder" :loading="isSubmitting" :disabled="isSubmitting" class="!bg-indigo-600 hover:!bg-indigo-700 !border-indigo-600 !text-white shadow-2xs w-full justify-center text-sm font-bold py-2.5" />

                    <!-- Tombol Setujui Order (Hanya untuk Atasan/Admin) -->
                    <PrimaryButton v-if="['pending', 'pending_review'].includes(order.status) && hasPermission('approve-sales-orders')" :icon="CheckCircle2" label="Setujui Order" @click="approveOrder" :loading="isSubmitting" :disabled="isSubmitting" class="!bg-blue-600 hover:!bg-blue-700 !border-blue-600 !text-white shadow-2xs w-full justify-center text-sm font-bold py-2.5" />

                    <!-- Tombol Utama Terbitkan Invoice di Area Akumulasi Tagihan (Hanya untuk Finance/Kasir) -->
                    <Link v-if="order.status === 'approved' && hasPermission('create-invoices')" :href="route('admin.invoices.createFromOrder', order.order_id)" class="block w-full">
                        <PrimaryButton :icon="Receipt" label="Terbitkan Invoice" class="!bg-emerald-600 hover:!bg-emerald-700 !border-emerald-600 !text-white shadow-md w-full justify-center text-sm font-bold py-2.5" />
                    </Link>

                    <div v-if="order.status === 'invoiced'" class="p-3 bg-blue-100 text-blue-800 text-xs font-bold text-center rounded-lg border border-blue-200 inline-flex items-center justify-center gap-1.5 w-full dark:bg-blue-900/20 dark:text-blue-400 dark:border-blue-800">
                        <CheckCircle2 :size="14" /> Nota Tagihan Telah Terbit
                    </div>
                    <div v-else-if="order.status === 'rejected'" class="p-3 bg-red-50 text-red-700 text-xs font-bold text-center rounded-lg border border-red-200 dark:bg-red-950/20 dark:text-red-400 dark:border-red-800 w-full">
                        Berkas SO Dibatalkan
                    </div>
                </div>
            </CardWrapper>
        </div>

        <CardWrapper class="mb-6">
            <CardSection title="Daftar Komoditas Pesanan" :icon="ShoppingBag">
                
                <ResponsiveTable :items="order.items">
                    <template #desktop>
                        <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg mt-2">
                            <table class="w-full text-left text-sm text-gray-600 whitespace-nowrap table-fixed">
                                <thead class="text-[11px] text-gray-500 uppercase bg-gray-50 dark:bg-gray-800 dark:text-gray-300">
                                    <tr>
                                        <th class="p-3 w-12 text-center">#</th>
                                        <th class="p-3 w-auto">Rincian Komoditas Item</th>
                                        <th class="p-3 text-center w-36">Kuantitas</th>
                                        <th class="p-3 text-right w-44">Harga Katalog</th>
                                        <th class="p-3 text-right w-40">Total Diskon</th>
                                        <th class="p-3 text-right w-44 font-bold text-gray-900 dark:text-white">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-800 bg-white dark:bg-gray-900">
                                    <tr v-for="(item, idx) in order.items" :key="item.item_id" class="hover:bg-gray-50/30 transition-colors align-middle">
                                        <td class="p-3 text-center font-bold text-gray-400">{{ idx + 1 }}</td>
                                        <td class="p-3">
                                            <div class="font-bold text-gray-900 dark:text-white">{{ item.product?.product_name }}</div>
                                            <div class="text-[10px] font-mono text-gray-500 mt-0.5">{{ item.product?.product_code || '-' }}</div>
                                        </td>
                                        <td class="p-3 text-center font-black text-gray-800 dark:text-gray-200 bg-gray-50/50 dark:bg-gray-800/10">
                                            {{ parseFloat(item.quantity) }} <span class="text-xs font-bold text-gray-500 uppercase ml-1">{{ item.product?.unit?.name || 'Pcs' }}</span>
                                        </td>
                                        <td class="p-3 text-right font-mono">{{ formatCurrency(item.price_per_unit) }}</td>
                                        <td class="p-3 text-right font-mono">
                                            <div v-if="item.discounts && item.discounts.length > 0" class="flex flex-col items-end gap-1">
                                                <span v-for="(d, dIdx) in item.discounts" :key="dIdx" class="text-[10px] font-bold text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 px-2 py-0.5 rounded border border-amber-200 dark:border-amber-800">
                                                    {{ (typeof d === 'object' && d !== null) ? (d.type === 'percentage' ? d.value + '%' : formatCurrency(d.value)) : d + '%' }}
                                                </span>
                                            </div>
                                            <span v-else class="text-gray-400 text-xs">-</span>
                                        </td>
                                        <td class="p-3 text-right font-black font-mono text-gray-900 dark:text-white font-mono text-base">{{ formatCurrency(item.subtotal) }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>
                    <template #mobile="{ item, index }">
                        <div class="p-4 border-b border-gray-100 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/10">
                            <div class="flex justify-between items-start mb-2">
                                <div class="flex flex-col">
                                    <span class="text-[10px] font-bold text-gray-400 uppercase">Item #{{ index + 1 }}</span>
                                    <span class="font-bold text-gray-900 dark:text-white mt-0.5 leading-snug">{{ item.product?.product_name }}</span>
                                    <span class="text-[9px] font-mono text-gray-500 mt-0.5">{{ item.product?.product_code || '-' }}</span>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-xs border-t border-dashed border-gray-200 dark:border-gray-700 pt-2.5">
                                <div>
                                    <span class="text-gray-400 block uppercase text-[9px] font-bold">Qty & Satuan</span>
                                    <span class="font-black text-gray-800 dark:text-gray-200">{{ parseFloat(item.quantity) }} {{ item.product?.unit?.name || 'Pcs' }}</span>
                                </div>
                                <div class="text-right">
                                    <span class="text-gray-400 block uppercase text-[9px] font-bold">Harga Katalog</span>
                                    <span class="font-mono text-gray-800 dark:text-gray-200">{{ formatCurrency(item.price_per_unit) }}</span>
                                </div>
                            </div>
                            <div class="pt-2 border-t border-gray-100 dark:border-gray-800 mt-2 flex justify-between items-center font-bold">
                                <span class="text-[10px] text-gray-500 uppercase">Subtotal</span>
                                <span class="text-sm text-gray-900 dark:text-white font-mono">{{ formatCurrency(item.subtotal) }}</span>
                            </div>
                        </div>
                    </template>
                </ResponsiveTable>

                <!-- Footer Tabel: Catatan (Kiri) & Ringkasan Biaya (Kanan) -->
                <div class="mt-8 flex flex-col md:flex-row justify-between items-start gap-8 bg-gray-50/50 dark:bg-gray-900/20 p-6 rounded-md border border-gray-200 dark:border-gray-800">
                    <!-- Kiri: Catatan Penjualan & Internal Audit Log -->
                    <div class="flex-1 w-full space-y-4">
                        <div>
                            <span class="text-xs font-bold text-gray-500 dark:text-gray-400 uppercase tracking-wider block mb-2 flex items-center gap-1.5">
                                <FileText :size="14" class="text-amber-500" /> Catatan Penjualan / Instruksi (Tampil di PDF)
                            </span>
                            <div v-if="customerNotes" class="p-4 bg-amber-50/60 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-900/50 rounded-lg text-xs text-gray-700 dark:text-gray-300 whitespace-pre-line leading-relaxed italic shadow-sm">
                                "{{ customerNotes }}"
                            </div>
                            <div v-else class="p-4 bg-white dark:bg-gray-800/50 border border-gray-200 dark:border-gray-700 rounded-lg text-xs text-gray-400 italic">
                                Tidak ada catatan khusus untuk pesanan ini.
                            </div>
                        </div>

                        <!-- Card Khusus: Log Audit & Catatan Internal Sistem -->
                        <div v-if="systemAuditLogs.length > 0">
                            <div class="flex items-center justify-between mb-2">
                                <span class="text-xs font-bold text-slate-600 dark:text-slate-400 uppercase tracking-wider flex items-center gap-1.5">
                                    <ShieldCheck :size="14" class="text-indigo-500" /> Riwayat Sistem & Log Aktivitas Internal
                                </span>
                            </div>
                            <div class="space-y-2 max-h-48 overflow-y-auto pr-1">
                                <div v-for="(log, idx) in systemAuditLogs" :key="idx" class="p-2.5 bg-white dark:bg-gray-800/40 border border-slate-200 dark:border-gray-700 rounded-lg text-xs text-slate-600 dark:text-slate-300 flex items-start gap-2 shadow-2xs">
                                    <div class="w-1.5 h-1.5 rounded-full bg-indigo-500 mt-1.5 shrink-0"></div>
                                    <span class="leading-relaxed">{{ log }}</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Kanan: Rincian Angka Finansial & Kalkulasi -->
                    <div class="w-full md:w-96 shrink-0 bg-white dark:bg-gray-900/40 p-5 rounded-lg border border-gray-200 dark:border-gray-800 space-y-3 text-sm">
                        <div class="flex justify-between items-center text-gray-600 dark:text-gray-400">
                            <span>Subtotal Item</span>
                            <span class="font-mono font-bold text-gray-900 dark:text-white">{{ formatCurrency(order.subtotal) }}</span>
                        </div>

                        <div v-if="order.discount_amount > 0" class="flex justify-between items-center text-xs text-indigo-600 dark:text-indigo-400 py-1 border-t border-gray-100 dark:border-gray-800">
                            <span>Diskon Dokumen {{ order.discount_percentage > 0 ? `(${order.discount_percentage}%)` : '' }}</span>
                            <span class="font-mono font-bold">- {{ formatCurrency(order.discount_amount) }}</span>
                        </div>

                        <div v-if="order.apply_disc_fee && order.disc_fee_amount > 0" class="flex justify-between items-center text-xs text-indigo-600 dark:text-indigo-400 py-1 border-t border-gray-100 dark:border-gray-800">
                            <span>Potongan Khusus / Fee</span>
                            <span class="font-mono font-bold">- {{ formatCurrency(order.disc_fee_amount) }}</span>
                        </div>

                        <div v-if="order.apply_rounding_discount && order.rounding_discount_amount" class="flex justify-between items-center text-xs text-orange-600 dark:text-orange-400 py-1 border-t border-gray-100 dark:border-gray-800">
                            <span>Pembulatan</span>
                            <span class="font-mono font-bold">- {{ formatCurrency(order.rounding_discount_amount) }}</span>
                        </div>

                        <div v-if="order.ppn > 0" class="flex justify-between items-center text-xs text-gray-600 dark:text-gray-400 py-1 border-t border-gray-100 dark:border-gray-800">
                            <span>Pajak (PPN 12%)</span>
                            <span class="font-mono font-bold">{{ formatCurrency(order.ppn) }}</span>
                        </div>

                        <div class="pt-3 border-t-2 border-gray-200 dark:border-gray-700 flex justify-between items-center">
                            <span class="font-black text-gray-900 dark:text-white">TOTAL AKHIR</span>
                            <span class="text-xl font-black font-mono text-blue-600 dark:text-blue-400">
                                {{ formatCurrency(order.total_amount) }}
                            </span>
                        </div>
                    </div>
                </div>

            </CardSection>
        </CardWrapper>

        <!-- Change Requests History Section -->
        <CardWrapper v-if="order?.change_requests?.length" class="mb-6">
            <CardSection :title="`Riwayat Permintaan Perubahan (${order.change_requests.length})`" :icon="FileEdit">
                <div class="space-y-4 mt-2">
                    <div 
                        v-for="req in order.change_requests" 
                        :key="req.request_id"
                        class="p-4 rounded-lg border border-gray-200 dark:border-gray-700 bg-gray-50/50 dark:bg-gray-800/40"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-sm text-gray-900 dark:text-white">
                                    REQ-{{ String(req.request_id).padStart(4, '0') }}
                                </span>
                                <span 
                                    class="px-2 py-0.5 rounded text-xs font-semibold"
                                    :class="req.request_type === 'cancel' ? 'bg-red-100 text-red-700 dark:bg-red-950/50 dark:text-red-300' : 'bg-blue-100 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300'"
                                >
                                    {{ req.request_type === 'cancel' ? 'Pembatalan Total' : 'Perubahan Item' }}
                                </span>
                            </div>
                            <span 
                                class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wide"
                                :class="{
                                    'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300': req.status === 'pending',
                                    'bg-green-100 text-green-800 dark:bg-green-950/50 dark:text-green-300': req.status === 'approved',
                                    'bg-red-100 text-red-800 dark:bg-red-950/50 dark:text-red-300': req.status === 'rejected'
                                }"
                            >
                                {{ req.status === 'pending' ? 'Menunggu Review' : (req.status === 'approved' ? 'Disetujui' : 'Ditolak') }}
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs mb-3 text-gray-600 dark:text-gray-400">
                            <div>
                                <span class="font-semibold block text-gray-700 dark:text-gray-300">Diajukan Pada:</span>
                                {{ new Date(req.created_at).toLocaleString('id-ID') }}
                            </div>
                            <div v-if="req.processed_at">
                                <span class="font-semibold block text-gray-700 dark:text-gray-300">Diproses Oleh:</span>
                                {{ req.processor ? req.processor.full_name : 'Admin' }} ({{ new Date(req.processed_at).toLocaleString('id-ID') }})
                            </div>
                        </div>

                        <div v-if="req.client_notes" class="text-xs mb-3">
                            <span class="font-semibold text-gray-700 dark:text-gray-300 block mb-0.5">Catatan Klien:</span>
                            <p class="italic text-gray-600 dark:text-gray-400 bg-white dark:bg-gray-900 p-2 rounded border border-gray-200 dark:border-gray-700">
                                "{{ req.client_notes }}"
                            </p>
                        </div>

                        <div v-if="req.admin_notes" class="text-xs mb-3">
                            <span class="font-semibold text-red-600 dark:text-red-400 block mb-0.5">Catatan Admin:</span>
                            <p class="text-red-700 dark:text-red-300 bg-red-50 dark:bg-red-950/40 p-2 rounded border border-red-200 dark:border-red-900/50">
                                "{{ req.admin_notes }}"
                            </p>
                        </div>

                        <div v-if="req.request_type === 'modify' && req.items?.length" class="mt-3 border border-gray-200 dark:border-gray-700 rounded overflow-hidden">
                            <table class="w-full text-left text-xs">
                                <thead class="bg-gray-100 dark:bg-gray-800 text-gray-600 dark:text-gray-300 font-semibold border-b border-gray-200 dark:border-gray-700">
                                    <tr>
                                        <th class="py-2 px-3">Produk</th>
                                        <th class="py-2 px-3 text-center">Aksi</th>
                                        <th class="py-2 px-3 text-center">Qty Asli</th>
                                        <th class="py-2 px-3 text-center">Qty Diajukan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-900">
                                    <tr v-for="item in req.items" :key="item.item_id">
                                        <td class="py-2 px-3 font-medium text-gray-900 dark:text-white">
                                            {{ item.product?.product_name || 'Produk' }}
                                        </td>
                                        <td class="py-2 px-3 text-center">
                                            <span 
                                                class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase"
                                                :class="{
                                                    'bg-blue-100 text-blue-700': item.action === 'add',
                                                    'bg-red-100 text-red-700': item.action === 'remove',
                                                    'bg-amber-100 text-amber-700': item.action === 'update_qty'
                                                }"
                                            >
                                                {{ item.action === 'add' ? 'Tambah' : (item.action === 'remove' ? 'Hapus' : 'Ubah Qty') }}
                                            </span>
                                        </td>
                                        <td class="py-2 px-3 text-center text-gray-500">
                                            {{ item.original_quantity || '-' }}
                                        </td>
                                        <td class="py-2 px-3 text-center font-bold text-gray-900 dark:text-white">
                                            {{ item.requested_quantity }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </CardSection>
        </CardWrapper>

        <!-- Modal Konfirmasi Pembatalan Order (Void) -->
        <Modal :show="showCancelModal" header="Konfirmasi Pembatalan Order (Void)" maxWidth="md" @close="showCancelModal = false">
            <form @submit.prevent="submitCancel" class="space-y-4 pt-2">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Membatalkan (Void) pesanan ini akan membuatnya tidak dapat diproses lebih lanjut dan nomor urut akan dibebaskan kembali (*gapless numbering*). Mohon isi alasan pembatalan di bawah ini.
                </p>
                <TextareaInput v-model="cancelForm.cancel_reason" label="Alasan Pembatalan *" placeholder="Alasan pembatalan (wajib diisi)..." rows="3" required />
                <div class="flex justify-end gap-3 pt-3">
                    <SecondaryButton type="button" label="Batal" @click="showCancelModal = false" :disabled="cancelForm.processing" />
                    <PrimaryButton type="submit" :icon="Ban" label="Ya, Batalkan SO (Void)" class="!bg-red-600 hover:!bg-red-700 !text-white shadow-2xs" :loading="cancelForm.processing" :disabled="cancelForm.processing || !cancelForm.cancel_reason.trim()" />
                </div>
            </form>
        </Modal>
    </AuthenticatedLayout>
</template>
