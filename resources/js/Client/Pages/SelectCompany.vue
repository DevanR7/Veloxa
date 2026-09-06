<script setup>
import { ref } from 'vue';
import { Head, router } from '@inertiajs/vue3';

const props = defineProps({
    clients: { type: Array, default: () => [] }
});

const isProcessing = ref(false);

const selectCompany = (clientId) => {
    if (isProcessing.value) return;
    isProcessing.value = true;
    router.post(route('client.set-active-company'), { client_id: clientId }, {
        onFinish: () => { isProcessing.value = false; }
    });
};
</script>

<template>
    <Head title="Pilih Perusahaan" />

    <div class="min-h-screen bg-gradient-to-br from-slate-900 via-blue-950 to-indigo-950 flex items-center justify-center p-4">
        <div class="w-full max-w-xl">
            <!-- Header -->
            <div class="text-center mb-8">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 mb-4 shadow-lg shadow-blue-500/20">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 21h16.5M4.5 3h15M5.25 3v18m13.5-18v18M9 6.75h1.5m-1.5 3h1.5m-1.5 3h1.5m3-6H15m-1.5 3H15m-1.5 3H15M9 21v-3.375c0-.621.504-1.125 1.125-1.125h3.75c.621 0 1.125.504 1.125 1.125V21" />
                    </svg>
                </div>
                <h1 class="text-2xl font-bold text-white mb-2">Pilih Perusahaan</h1>
                <p class="text-sm text-slate-400">Anda terhubung ke beberapa perusahaan. Pilih perusahaan yang ingin Anda kelola.</p>
            </div>

            <!-- Company Cards -->
            <div class="space-y-3">
                <button
                    v-for="client in clients"
                    :key="client.client_id"
                    :disabled="!client.is_approved || !client.is_active || client.is_deleted || isProcessing"
                    @click="selectCompany(client.client_id)"
                    class="w-full text-left group relative rounded-xl border transition-all duration-200 p-4 focus:outline-none focus:ring-2 focus:ring-blue-500/50"
                    :class="{
                        'border-slate-700/50 bg-slate-800/50 hover:bg-slate-800 hover:border-blue-500/50 cursor-pointer': client.is_approved && client.is_active && !client.is_deleted,
                        'border-slate-700/30 bg-slate-800/20 opacity-50 cursor-not-allowed': !client.is_approved || !client.is_active || client.is_deleted,
                    }"
                >
                    <div class="flex items-center gap-4">
                        <!-- Avatar -->
                        <div class="flex-shrink-0 w-12 h-12 rounded-xl bg-gradient-to-br from-blue-500/10 to-indigo-500/10 border border-blue-500/20 flex items-center justify-center">
                            <span class="text-lg font-bold text-blue-400">{{ client.client_name?.charAt(0)?.toUpperCase() }}</span>
                        </div>
                        <!-- Info -->
                        <div class="flex-1 min-w-0">
                            <p class="font-semibold text-white text-sm truncate">{{ client.client_name }}</p>
                            <p class="text-xs text-slate-400 truncate mt-0.5">{{ client.address || 'Alamat belum dilengkapi' }}</p>
                        </div>
                        <!-- Status / Arrow -->
                        <div class="flex-shrink-0">
                            <span v-if="client.is_deleted" class="text-xs px-2 py-1 rounded-full bg-red-900/30 text-red-400 border border-red-500/20">Diarsipkan</span>
                            <span v-else-if="!client.is_active" class="text-xs px-2 py-1 rounded-full bg-slate-800/50 text-slate-400 border border-slate-700">Tidak Aktif</span>
                            <span v-else-if="!client.is_approved" class="text-xs px-2 py-1 rounded-full bg-yellow-900/30 text-yellow-400 border border-yellow-500/20">Menunggu Approval</span>
                            <svg v-else xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-slate-500 group-hover:text-blue-400 transition-colors" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                            </svg>
                        </div>
                    </div>

                    <!-- Default badge -->
                    <div v-if="client.is_default && client.is_approved && client.is_active && !client.is_deleted" class="mt-2">
                        <span class="inline-flex items-center text-[10px] font-medium px-2 py-0.5 rounded-full bg-blue-900/30 text-blue-400 border border-blue-500/20">
                            <svg xmlns="http://www.w3.org/2000/svg" class="w-3 h-3 mr-1" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.562.562 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z" /></svg>
                            Default
                        </span>
                    </div>
                </button>
            </div>

            <!-- Footer -->
            <div class="mt-8 text-center">
                <form @submit.prevent="router.post(route('client.logout'))">
                    <button type="submit" class="text-sm text-slate-500 hover:text-red-400 transition-colors">
                        ← Kembali ke Halaman Login
                    </button>
                </form>
            </div>
        </div>
    </div>
</template>
