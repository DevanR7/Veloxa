<script setup>
import { ref } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import AuthenticatedLayout from '../../Layouts/AuthenticatedLayout.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import CardHeader from '@/Components/Card/CardHeader.vue';
import CardSection from '@/Components/Card/CardSection.vue';
import BackButton from '@/Components/UI/BackButton.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import Column from 'primevue/column';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import { FileEdit, Trash2, Send, Package, FileText } from 'lucide-vue-next';

const props = defineProps({
    order: Object,
    products: Array
});

// Initialize form items from order.items
const initialItems = (props.order?.items || []).map(item => ({
    product_id: item.product_id,
    product_name: item.product?.product_name || 'Produk',
    original_quantity: Number(item.quantity),
    quantity: Number(item.quantity),
    action: 'none' // 'none', 'update_qty', 'remove'
}));

const form = useForm({
    request_type: 'cancel', // 'cancel' or 'modify'
    client_notes: '',
    items: initialItems
});

const backRoute = props.order?.order_source === 'sales' ? 'client.sales-orders.show' : 'client.client-orders.show';
const storeRoute = props.order?.order_source === 'sales' ? 'client.sales-orders.requestChange.store' : 'client.client-orders.requestChange.store';

const handleItemAction = (item, action) => {
    item.action = action;
    if (action === 'remove') {
        item.quantity = 0;
    } else if (action === 'none') {
        item.quantity = item.original_quantity;
    }
};

const formatCurrency = (val) => {
    return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val || 0);
};

const submit = () => {
    const backupItems = [...form.items];
    if (form.request_type === 'cancel') {
        form.items = [];
    } else {
        form.items = form.items.filter(i => i.action !== 'none');
    }

    form.post(route(storeRoute, props.order.order_id), {
        preserveScroll: true,
        onError: () => {
            form.items = backupItems;
        }
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head :title="`Pengajuan Perubahan #${order?.order_number}`" />

        <!-- Header Utama ERP (Title di Kiri, Kembali di Kanan) -->
        <div class="mb-6 flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white flex items-center gap-2">
                    <FileEdit class="w-6 h-6 text-primary-600" />
                    Pengajuan Perubahan Pesanan {{ order?.order_number }}
                </h1>
                <p class="text-gray-500 dark:text-gray-400 text-sm mt-1">Ajukan permohonan pembatalan atau penyesuaian item pesanan ke tim admin.</p>
            </div>

            <div class="shrink-0">
                <BackButton :href="route(backRoute, order?.order_id)" />
            </div>
        </div>

        <form @submit.prevent="submit" class="max-w-4xl space-y-6">
            
            <!-- Jenis Permintaan Perubahan Card -->
            <CardWrapper>
                <CardHeader 
                    title="Jenis Permintaan Perubahan" 
                    description="Pilih opsi pembatalan menyeluruh atau penyesuaian item spesifik"
                >
                    <template #icon>
                        <FileEdit class="w-5 h-5 text-primary-600" />
                    </template>
                </CardHeader>

                <CardSection>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <label 
                            class="p-4 rounded-lg border cursor-pointer transition-all flex items-start gap-3"
                            :class="form.request_type === 'cancel' ? 'border-red-500 bg-red-50/50 dark:bg-red-950/20' : 'border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/40'"
                        >
                            <input type="radio" v-model="form.request_type" value="cancel" class="mt-1 text-red-600 focus:ring-red-500" />
                            <div>
                                <span class="font-bold text-sm text-gray-900 dark:text-white flex items-center gap-1.5">
                                    <Trash2 class="w-4 h-4 text-red-500" />
                                    Batalkan Pesanan Total
                                </span>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">Mengajukan pembatalan menyeluruh atas pesanan ini ke tim admin.</p>
                            </div>
                        </label>

                        <label 
                            class="p-4 rounded-lg border cursor-pointer transition-all flex items-start gap-3"
                            :class="form.request_type === 'modify' ? 'border-primary-500 bg-primary-50/50 dark:bg-primary-950/20' : 'border-gray-200 dark:border-gray-800 hover:bg-gray-50 dark:hover:bg-gray-800/40'"
                        >
                            <input type="radio" v-model="form.request_type" value="modify" class="mt-1 text-primary-600 focus:ring-primary-500" />
                            <div>
                                <span class="font-bold text-sm text-gray-900 dark:text-white flex items-center gap-1.5">
                                    <FileEdit class="w-4 h-4 text-primary-600" />
                                    Ubah Item / Kuantitas Pesanan
                                </span>
                                <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 leading-relaxed">Mengajukan perubahan kuantitas atau penghapusan item spesifik.</p>
                            </div>
                        </label>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Item Adjustment Table (if request_type === 'modify') -->
            <CardWrapper v-if="form.request_type === 'modify'">
                <CardHeader 
                    title="Penyesuaian Item Pesanan" 
                    description="Tentukan aksi perubahan atau kuantitas baru untuk masing-masing item produk"
                >
                    <template #icon>
                        <Package class="w-5 h-5 text-primary-600" />
                    </template>
                </CardHeader>

                <CardSection>
                    <div class="overflow-hidden border border-gray-200 dark:border-gray-800 rounded-lg">
                        <ResponsiveTable :items="form.items">
                            <!-- Desktop View: PrimeVue DataTable -->
                            <template #desktop>
                                <DataTable :value="form.items" :paginator="false" hoverableRows dataKey="product_id">
                                    <Column field="product_name" header="Nama Produk">
                                        <template #body="{ data }">
                                            <span class="font-medium text-gray-900 dark:text-white">
                                                {{ data.product_name }}
                                            </span>
                                        </template>
                                    </Column>

                                    <Column field="original_quantity" header="Qty Asli" class="text-center" headerClass="justify-center">
                                        <template #body="{ data }">
                                            <span class="font-semibold text-gray-700 dark:text-gray-300 font-mono">
                                                {{ data.original_quantity }}
                                            </span>
                                        </template>
                                    </Column>

                                    <Column header="Aksi Perubahan" class="text-center" headerClass="justify-center">
                                        <template #body="{ data }">
                                            <select 
                                                :value="data.action" 
                                                @change="handleItemAction(data, $event.target.value)"
                                                class="text-xs rounded border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 py-1 px-2 focus:ring-primary-500"
                                            >
                                                <option value="none">Tetap (Tidak Berubah)</option>
                                                <option value="update_qty">Ubah Kuantitas</option>
                                                <option value="remove">Hapus Item Ini</option>
                                            </select>
                                        </template>
                                    </Column>

                                    <Column header="Qty Baru" class="text-center" headerClass="justify-center">
                                        <template #body="{ data }">
                                            <input 
                                                v-if="data.action === 'update_qty'"
                                                type="number" 
                                                v-model.number="data.quantity" 
                                                min="0.01" 
                                                step="any"
                                                class="w-20 text-center rounded border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-gray-900 dark:text-gray-100 text-xs py-1 px-1.5 focus:ring-primary-500 font-mono"
                                            />
                                            <span v-else-if="data.action === 'remove'" class="text-xs text-red-500 font-semibold">Dihapus</span>
                                            <span v-else class="text-xs text-gray-400 font-mono">{{ data.original_quantity }}</span>
                                        </template>
                                    </Column>
                                </DataTable>
                            </template>

                            <!-- Mobile Card View -->
                            <template #mobile="{ item }">
                                <div class="p-4 space-y-2.5 border-b border-gray-150 dark:border-gray-800 last:border-0">
                                    <div class="flex justify-between items-start gap-2">
                                        <p class="font-semibold text-sm text-gray-900 dark:text-white">
                                            {{ item.product_name }}
                                        </p>
                                        <span class="text-xs text-gray-500 font-mono">Qty Asli: {{ item.original_quantity }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 pt-1 border-t border-dashed border-gray-150 dark:border-gray-800">
                                        <select 
                                            :value="item.action" 
                                            @change="handleItemAction(item, $event.target.value)"
                                            class="text-xs rounded border border-gray-300 dark:border-gray-700 bg-white dark:bg-gray-900 text-xs py-1 px-2"
                                        >
                                            <option value="none">Tetap (Tidak Berubah)</option>
                                            <option value="update_qty">Ubah Qty</option>
                                            <option value="remove">Hapus Item</option>
                                        </select>

                                        <input 
                                            v-if="item.action === 'update_qty'"
                                            type="number" 
                                            v-model.number="item.quantity" 
                                            min="0.01" 
                                            step="any"
                                            class="w-20 text-center rounded border border-gray-300 dark:border-gray-700 text-xs py-1 px-1"
                                        />
                                        <span v-else-if="item.action === 'remove'" class="text-xs text-red-500 font-semibold">Dihapus</span>
                                        <span v-else class="text-xs text-gray-400 font-mono">Tetap ({{ item.original_quantity }})</span>
                                    </div>
                                </div>
                            </template>
                        </ResponsiveTable>
                    </div>
                </CardSection>
            </CardWrapper>

            <!-- Client Notes Card -->
            <CardWrapper>
                <CardHeader 
                    title="Alasan / Catatan Pengajuan" 
                    description="Jelaskan alasan pengajuan pembatalan atau perubahan ini agar dapat ditinjau oleh tim admin"
                >
                    <template #icon>
                        <FileText class="w-5 h-5 text-primary-600" />
                    </template>
                </CardHeader>

                <CardSection>
                    <TextareaInput 
                        v-model="form.client_notes"
                        placeholder="Jelaskan alasan pengajuan pembatalan atau perubahan ini agar dapat ditinjau oleh tim admin..."
                        :errorMessage="form.errors.client_notes"
                        required
                        rows="3"
                    />
                </CardSection>
            </CardWrapper>

            <!-- Actions Bar -->
            <div class="flex justify-end gap-3">
                <SecondaryButton 
                    label="Batal"
                    @click="$inertia.visit(route(backRoute, order?.order_id))"
                />
                <PrimaryButton 
                    type="submit" 
                    label="Kirim Pengajuan Perubahan" 
                    :icon="Send"
                    :isLoading="form.processing"
                    :disabled="form.processing"
                />
            </div>

        </form>

    </AuthenticatedLayout>
</template>
