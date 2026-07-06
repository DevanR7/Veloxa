<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { ref } from 'vue';

const props = defineProps({
    availableYears: {
        type: Array,
        required: true,
    },
    closedYears: {
        type: Array,
        required: true,
    }
});

const form = useForm({
    year: '',
});

const selectedYear = ref('');
const showConfirmation = ref(false);

const selectYear = (year) => {
    selectedYear.value = year;
    form.year = year;
    showConfirmation.value = true;
};

const submitClosing = () => {
    form.post(route('admin.closing-book.store'), {
        onSuccess: () => {
            showConfirmation.value = false;
            selectedYear.value = '';
        },
    });
};
</script>

<template>
    <Head title="Tutup Buku Tahunan" />

    <AdminLayout>
        <template #header>
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center">
                <div>
                    <h2 class="font-semibold text-xl text-gray-800 leading-tight">Tutup Buku Tahunan</h2>
                    <p class="mt-1 text-sm text-gray-600">
                        Proses tutup buku akan memindahkan seluruh saldo akun Laba/Rugi ke Laba Ditahan, dan mengunci seluruh transaksi di tahun tersebut.
                    </p>
                </div>
            </div>
        </template>

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
                <!-- Available Years -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 border-b border-gray-200 bg-gray-50/50">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Tahun Pembukuan Tersedia (Belum Ditutup)</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div v-if="availableYears.length === 0" class="col-span-full p-4 bg-gray-50 rounded-lg text-center text-gray-500">
                                Tidak ada tahun pembukuan yang tersedia untuk ditutup.
                            </div>
                            <div v-for="year in availableYears" :key="year"
                                 class="p-6 bg-white border border-gray-200 rounded-lg shadow-sm hover:shadow-md transition-shadow">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <p class="text-sm font-medium text-gray-500">Tahun Buku</p>
                                        <p class="text-2xl font-bold text-gray-900">{{ year }}</p>
                                    </div>
                                    <button @click="selectYear(year)" 
                                            class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 focus:bg-red-700 active:bg-red-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
                                        Proses Tutup
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Closed Years -->
                <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900">
                        <h3 class="text-lg font-medium text-gray-900 mb-4">Riwayat Tahun yang Telah Ditutup</h3>
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                            <div v-if="closedYears.length === 0" class="col-span-full p-4 bg-gray-50 rounded-lg text-center text-gray-500">
                                Belum ada riwayat tutup buku.
                            </div>
                            <div v-for="year in closedYears" :key="year"
                                 class="p-4 bg-gray-50 border border-gray-200 rounded-lg flex items-center justify-between">
                                <span class="font-bold text-gray-700">{{ year }}</span>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">
                                    Terkunci
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Confirmation Modal -->
        <div v-if="showConfirmation" class="fixed z-50 inset-0 overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity" aria-hidden="true" @click="showConfirmation = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-lg text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full">
                    <div class="bg-white px-4 pt-5 pb-4 sm:p-6 sm:pb-4">
                        <div class="sm:flex sm:items-start">
                            <div class="mx-auto flex-shrink-0 flex items-center justify-center h-12 w-12 rounded-full bg-red-100 sm:mx-0 sm:h-10 sm:w-10">
                                <svg class="h-6 w-6 text-red-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                            </div>
                            <div class="mt-3 text-center sm:mt-0 sm:ml-4 sm:text-left">
                                <h3 class="text-lg leading-6 font-medium text-gray-900" id="modal-title">
                                    Konfirmasi Tutup Buku Tahun {{ selectedYear }}
                                </h3>
                                <div class="mt-2 space-y-3">
                                    <p class="text-sm text-gray-500">
                                        Anda yakin ingin menutup tahun pembukuan {{ selectedYear }}? Tindakan ini <strong class="text-red-600">TIDAK DAPAT DIBATALKAN</strong>.
                                    </p>
                                    <div class="bg-amber-50 border-l-4 border-amber-400 p-4 rounded text-sm text-amber-800">
                                        <p class="font-bold mb-1">Peringatan: Pre-Closing Checklist</p>
                                        Sistem akan otomatis menolak proses ini jika:
                                        <ul class="list-disc pl-5 mt-1 space-y-1">
                                            <li>Ada tagihan/invoice yang belum lunas (Unpaid/Overdue).</li>
                                            <li>Ada Purchase Order yang belum diproses tuntas.</li>
                                        </ul>
                                        <p class="mt-2">Pastikan seluruh dokumen tahun ini sudah rampung.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-4 py-3 sm:px-6 sm:flex sm:flex-row-reverse">
                        <button type="button" 
                                @click="submitClosing"
                                :disabled="form.processing"
                                class="w-full inline-flex justify-center rounded-md border border-transparent shadow-sm px-4 py-2 bg-red-600 text-base font-medium text-white hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 sm:ml-3 sm:w-auto sm:text-sm disabled:opacity-50">
                            <span v-if="form.processing">Memproses...</span>
                            <span v-else>Ya, Tutup Buku Sekarang</span>
                        </button>
                        <button type="button" 
                                @click="showConfirmation = false"
                                :disabled="form.processing"
                                class="mt-3 w-full inline-flex justify-center rounded-md border border-gray-300 shadow-sm px-4 py-2 bg-white text-base font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 sm:mt-0 sm:ml-3 sm:w-auto sm:text-sm">
                            Batal
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AdminLayout>
</template>

