<script setup>
import { ref, computed, watch } from 'vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import PageHeader from '@/Components/UI/PageHeader.vue';
import CardWrapper from '@/Components/Card/CardWrapper.vue';
import PrimaryButton from '@/Components/UI/PrimaryButton.vue';
import DataTable from '@/Components/UI/DataTable.vue';
import DataTablePaginator from '@/Components/UI/DataTablePaginator.vue';
import ResponsiveTable from '@/Components/UI/ResponsiveTable.vue';
import TabSwitcher from '@/Components/UI/TabSwitcher.vue';
import BottomSheet from '@/Components/UI/BottomSheet.vue';
import SecondaryButton from '@/Components/UI/SecondaryButton.vue';
import TableActionButton from '@/Components/UI/TableActionButton.vue';
import TextareaInput from '@/Components/Form/TextareaInput.vue';
import DateInput from '@/Components/Form/DateInput.vue';
import Column from 'primevue/column';
import { CalendarClock, CheckCircle, Clock, ClipboardList, MapPin, AlertCircle, Eye, Globe, FileText, Map } from 'lucide-vue-next';

const props = defineProps({
    logs: Object,
    active_sessions: Array,
    active_tab: String,
    filters: Object,
});

const activeTab = ref(props.active_tab || 'active-sessions');

const tabOptions = [
    { label: 'Sesi Aktif Hari Ini', value: 'active-sessions', icon: Clock },
    { label: 'Riwayat Kehadiran Saya', value: 'history', icon: ClipboardList }
];

const start_date = ref(props.filters?.start_date ? new Date(props.filters.start_date) : null);
const end_date = ref(props.filters?.end_date ? new Date(props.filters.end_date) : null);

const parseDate = (dObj) => {
    if (!dObj) return null;
    const d = new Date(dObj);
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
};

const changeTab = (targetTab) => {
    activeTab.value = targetTab;
    router.get(route('admin.my-presence.index'), { 
        tab: targetTab,
        start_date: parseDate(start_date.value),
        end_date: parseDate(end_date.value),
    }, { preserveScroll: true, preserveState: true });
};

watch([start_date, end_date], ([sd, ed]) => {
    router.get(route('admin.my-presence.index'), {
        tab: activeTab.value,
        start_date: parseDate(sd),
        end_date: parseDate(ed),
    }, { preserveState: true, replace: true });
});

// State untuk melihat detail log riwayat presensi sendiri
const showDetailLogModal = ref(false);
const selectedLog = ref(null);

const viewLogDetail = (log) => {
    selectedLog.value = log;
    showDetailLogModal.value = true;
};

const formatDateTime = (date) => {
    if (!date) return '-';
    return new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(new Date(date));
};

const paginatorFirst = computed(() => ((props.logs.current_page - 1) * props.logs.per_page));

const presenceForm = useForm({
    presence_session_id: '',
    latitude: null,
    longitude: null,
    notes: '',
});

const activeSubmittingId = ref(null);
const showConfirmPresenceModal = ref(false);
const selectedSession = ref(null);
const isLate = ref(false);

const isSessionLate = (session) => {
    if (!session) return false;
    const now = new Date();
    const parts = session.end_time.split(':');
    const endH = parseInt(parts[0], 10);
    const endM = parseInt(parts[1], 10);
    const endS = parts[2] ? parseInt(parts[2], 10) : 0;
    
    const sessionEnd = new Date();
    sessionEnd.setHours(endH, endM, endS, 0);
    
    return now > sessionEnd;
};

const initiatePresence = (session) => {
    selectedSession.value = session;
    presenceForm.presence_session_id = session.id;
    presenceForm.notes = '';
    isLate.value = isSessionLate(session);
    showConfirmPresenceModal.value = true;
};

const executePresence = () => {
    submitPresence(selectedSession.value.id);
};

const submitPresence = (sessionId) => {
    if (activeSubmittingId.value !== null || presenceForm.processing) return;
    
    activeSubmittingId.value = sessionId;
    presenceForm.presence_session_id = sessionId;
    
    const finalizeSubmit = () => {
        presenceForm.post(route('admin.my-presence.store'), {
            preserveScroll: true,
            onSuccess: () => {
                presenceForm.reset();
                showConfirmPresenceModal.value = false;
            },
            onFinish: () => {
                activeSubmittingId.value = null;
            }
        });
    };
    
    if (navigator.geolocation && (window.isSecureContext || window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1')) {
        navigator.geolocation.getCurrentPosition(
            (position) => {
                presenceForm.latitude = position.coords.latitude;
                presenceForm.longitude = position.coords.longitude;
                finalizeSubmit();
            },
            (error) => {
                // Silently fallback without triggering security warnings
                finalizeSubmit();
            },
            { enableHighAccuracy: true, timeout: 3000 }
        );
    } else {
        finalizeSubmit();
    }
};
</script>

<template>
    <Head title="Presensi Saya" />

    <AuthenticatedLayout>
        <PageHeader title="Presensi Saya" subtitle="Catat kehadiran Anda pada sesi presensi yang sedang aktif." />

        <!-- Tab Switcher -->
        <div class="mb-6">
            <TabSwitcher :modelValue="activeTab" @update:modelValue="changeTab" :options="tabOptions" />
        </div>

        <!-- Active Sessions Panel -->
        <CardWrapper v-if="activeTab === 'active-sessions'" class="mb-6 overflow-hidden">
            <div class="p-4 border-b border-gray-150 dark:border-gray-800 bg-gray-50/50 dark:bg-gray-800/20 flex items-center gap-3">
                <div class="w-8 h-8 rounded-lg bg-sky-50 dark:bg-sky-950/20 flex items-center justify-center border border-sky-100 dark:border-sky-850/30">
                    <Clock :size="16" class="text-sky-600 dark:text-sky-400" />
                </div>
                <div>
                    <h3 class="font-semibold text-gray-950 dark:text-white text-sm">Sesi Aktif Hari Ini</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Klik tombol untuk mencatat kehadiran Anda beserta lokasi & IP</p>
                </div>
            </div>

            <div class="p-6">
                <div v-if="active_sessions && active_sessions.length > 0" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    <div
                        v-for="session in active_sessions"
                        :key="session.id"
                        :class="[
                            'rounded-lg p-5 border flex flex-col justify-between gap-5 transition-all duration-200',
                            session.has_attended
                                ? 'bg-emerald-50/20 dark:bg-emerald-950/10 border-emerald-200 dark:border-emerald-850/40'
                                : 'bg-white dark:bg-gray-900/30 border-gray-200 dark:border-gray-800 hover:border-sky-400/50 dark:hover:border-sky-500/30 hover:shadow-sm'
                        ]"
                    >
                        <div>
                            <div class="flex items-start justify-between gap-3 mb-2">
                                <h4 class="font-bold text-gray-900 dark:text-white text-base leading-tight">{{ session.name }}</h4>
                                <span v-if="session.status === 'open'" class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-emerald-50 text-emerald-700 border border-emerald-200/60 dark:bg-emerald-950/30 dark:text-emerald-400 dark:border-emerald-800/40 shrink-0">
                                    Buka
                                </span>
                                <span v-else class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider bg-red-50 text-red-700 border border-red-200/60 dark:bg-red-950/30 dark:text-red-400 dark:border-red-850/40 shrink-0">
                                    Tutup
                                </span>
                            </div>
                            <p class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1.5 font-medium">
                                <CalendarClock :size="13" class="text-gray-400 dark:text-gray-500" />
                                {{ session.start_time?.substring(0, 5) }} – {{ session.end_time?.substring(0, 5) }} WIB
                            </p>
                        </div>

                        <!-- Sudah Presensi -->
                        <div v-if="session.has_attended" class="flex items-center gap-2 p-3 bg-emerald-50/50 dark:bg-emerald-950/20 rounded-lg border border-emerald-100 dark:border-emerald-900/20 text-xs font-semibold">
                            <CheckCircle :size="16" class="text-emerald-600 dark:text-emerald-400 shrink-0" />
                            <span v-if="session.log_status === 'on_time'" class="text-emerald-700 dark:text-emerald-400">
                                Presensi Tercatat (Tepat Waktu)
                            </span>
                            <span v-else-if="session.log_status === 'late'" class="text-amber-700 dark:text-amber-400">
                                Presensi Tercatat (Terlambat)
                            </span>
                            <span v-else class="text-gray-600 dark:text-gray-400">Presensi Tercatat</span>
                        </div>
                        <!-- Belum Presensi -->
                        <div v-else>
                            <PrimaryButton
                                v-if="session.status === 'open'"
                                label="Presensi Sekarang"
                                :icon="MapPin"
                                class="w-full justify-center text-xs"
                                @click="initiatePresence(session)"
                            />
                            <div v-else class="text-center py-2.5 bg-gray-50 dark:bg-gray-800/40 rounded-lg text-xs text-gray-400 dark:text-gray-500 font-semibold border border-gray-150 dark:border-gray-800">
                                Sesi Ditutup (Batas Waktu Habis)
                            </div>
                        </div>
                    </div>
                </div>

                <div v-else class="text-center py-12 text-gray-500 dark:text-gray-400 bg-gray-50/20 dark:bg-gray-900/10 rounded-lg border border-dashed border-gray-200 dark:border-gray-800">
                    <Clock :size="44" class="mx-auto mb-3 opacity-30 text-gray-400" />
                    <p class="font-medium text-sm text-gray-700 dark:text-gray-300">Tidak ada sesi presensi hari ini.</p>
                    <p class="text-xs text-gray-450 mt-1">Sesi baru akan muncul di sini saat dibuat secara otomatis dari jadwal atau manual oleh admin.</p>
                    <div class="mt-5 flex items-start gap-2.5 bg-amber-50/50 dark:bg-amber-950/10 border border-amber-200/50 dark:border-amber-900/30 text-amber-800 dark:text-amber-400 text-xs p-3 rounded-lg text-left max-w-lg mx-auto">
                        <AlertCircle :size="16" class="shrink-0 mt-0.5 text-amber-500" />
                        <span>
                            <b>Aturan Penyaringan Cabang:</b> Sesi disaring berdasarkan cabang pada profil karyawan Anda. Jika Anda adalah Administrator Global dengan profil karyawan Global (tanpa cabang), sesi presensi khusus cabang (seperti <i>TDS-HQ</i> atau cabang lainnya) tidak akan muncul di sini.
                        </span>
                    </div>
                </div>
            </div>
        </CardWrapper>        <!-- Attendance History -->
        <CardWrapper v-else-if="activeTab === 'history'">
            <!-- Header & Filter Tanggal -->
            <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-slate-50/50 dark:bg-slate-800/10">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-slate-100 dark:bg-slate-800 flex items-center justify-center">
                        <ClipboardList :size="16" class="text-slate-600 dark:text-slate-400" />
                    </div>
                    <h3 class="font-semibold text-slate-900 dark:text-white text-sm">Riwayat Kehadiran Saya</h3>
                </div>
                <!-- Filter Tanggal -->
                <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 w-full sm:w-auto">
                    <DateInput v-model="start_date" placeholder="Dari Tanggal" class="!w-full sm:!w-44" />
                    <DateInput v-model="end_date" placeholder="Sampai Tanggal" class="!w-full sm:!w-44" />
                </div>
            </div>

            <ResponsiveTable :items="logs.data">
                <template #desktop>
                    <DataTable :value="logs.data" dataKey="id" :paginator="false" hoverableRows>
                        <Column header="Sesi Presensi">
                            <template #body="{ data }">
                                <span class="font-medium text-slate-900 dark:text-slate-100">{{ data.session?.name ?? '-' }}</span>
                            </template>
                        </Column>
                        <Column header="Waktu Presensi">
                            <template #body="{ data }">{{ formatDateTime(data.attended_at) }}</template>
                        </Column>
                        <Column header="Status" style="width:10rem">
                            <template #body="{ data }">
                                <span v-if="data.status === 'on_time'" class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold tracking-wide bg-emerald-50 text-emerald-700 border border-emerald-250/50 dark:bg-emerald-950/20 dark:text-emerald-400 dark:border-emerald-900/30">
                                    Tepat Waktu
                                </span>
                                <span v-else-if="data.status === 'late'" class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold tracking-wide bg-amber-50 text-amber-700 border border-amber-250/50 dark:bg-amber-950/20 dark:text-amber-450 dark:border-amber-900/30">
                                    Terlambat
                                </span>
                                <span v-else class="inline-flex items-center px-2.5 py-0.5 rounded-md text-[11px] font-bold tracking-wide bg-rose-50 text-rose-700 border border-rose-250/50 dark:bg-rose-950/20 dark:text-rose-450 dark:border-rose-900/30">
                                    Dibatalkan
                                </span>
                            </template>
                        </Column>
                        <Column header="Aksi" style="width:5rem" class="text-center">
                            <template #body="{ data }">
                                <TableActionButton 
                                    :icon="Eye" 
                                    tooltip="Lihat Detail" 
                                    @click="viewLogDetail(data)" 
                                />
                            </template>
                        </Column>
                    </DataTable>
                </template>

                <template #mobile="{ item }">
                    <div 
                        class="p-4 space-y-2 border-b border-slate-100 dark:border-slate-800 last:border-0 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/10 transition-colors"
                        @click="viewLogDetail(item)"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-bold text-slate-900 dark:text-white">{{ item.session?.name ?? '-' }}</p>
                            <span v-if="item.status === 'on_time'" class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-250/50 dark:bg-emerald-950/30 dark:text-emerald-400">
                                Tepat Waktu
                            </span>
                            <span v-else-if="item.status === 'late'" class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-250/50 dark:bg-amber-950/30 dark:text-amber-450">
                                Terlambat
                            </span>
                            <span v-else class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-250/50 dark:bg-rose-950/30 dark:text-rose-400">
                                Dibatalkan
                            </span>
                        </div>
                        <div class="flex justify-between items-center text-xs text-slate-500 dark:text-slate-500 font-mono">
                            <span>{{ formatDateTime(item.attended_at) }}</span>
                            <span class="text-sky-600 dark:text-sky-400 font-sans font-medium flex items-center gap-1">
                                Lihat Detail <Eye :size="12" />
                            </span>
                        </div>
                    </div>
                </template>
            </ResponsiveTable>

            <DataTablePaginator
                v-if="logs.total > 0"
                :totalRecords="logs.total"
                :rows="logs.per_page"
                :first="paginatorFirst"
                @page="(e) => router.get(route('admin.my-presence.index'), { page: e.page + 1, per_page: e.rows, tab: 'history', start_date: parseDate(start_date), end_date: parseDate(end_date) }, { preserveScroll: true, preserveState: true })"
            />
        </CardWrapper>

        <!-- Bottom Sheet Konfirmasi Presensi & Catatan/Alasan -->
        <BottomSheet 
            :show="showConfirmPresenceModal" 
            header="Konfirmasi Presensi" 
            maxWidth="32rem" 
            @close="showConfirmPresenceModal = false"
        >
            <div class="space-y-4 text-left text-sm" v-if="selectedSession">
                <div class="p-4 bg-slate-50 dark:bg-slate-800/40 rounded-xl border border-slate-100 dark:border-slate-850/50">
                    <h4 class="font-bold text-slate-900 dark:text-white text-base">{{ selectedSession.name }}</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1 flex items-center gap-1.5 font-medium font-mono">
                        <Clock :size="14" />
                        Jam Sesi: {{ selectedSession.start_time?.substring(0, 5) }} – {{ selectedSession.end_time?.substring(0, 5) }} WIB
                    </p>
                </div>

                <!-- Peringatan Keterlambatan -->
                <div v-if="isLate" class="p-3.5 bg-amber-50/50 dark:bg-amber-950/20 rounded-xl border border-amber-200/60 dark:border-amber-900/25 flex items-start gap-2.5">
                    <AlertCircle :size="18" class="text-amber-600 dark:text-amber-400 shrink-0 mt-0.5" />
                    <div>
                        <p class="font-bold text-amber-800 dark:text-amber-400 text-xs">Anda Terlambat!</p>
                        <p class="text-[11px] text-amber-700/80 dark:text-amber-400/70 mt-0.5 leading-relaxed">
                            Waktu sesi sudah melewati jam akhir. Silakan isi alasan keterlambatan Anda pada kolom di bawah ini.
                        </p>
                    </div>
                </div>

                <!-- Input Catatan / Alasan -->
                <div>
                    <TextareaInput
                        v-model="presenceForm.notes"
                        :label="isLate ? 'Alasan Keterlambatan (Wajib)' : 'Catatan Kehadiran (Opsional)'"
                        :placeholder="isLate ? 'Contoh: Macet di jalan, ban bocor, atau alasan lainnya...' : 'Ketik catatan tambahan di sini (opsional)...'"
                        :required="isLate"
                        rows="3"
                    />
                </div>
            </div>

            <template #footer>
                <div class="flex justify-end gap-3 w-full">
                    <SecondaryButton label="Batal" @click="showConfirmPresenceModal = false" />
                    <PrimaryButton 
                        label="Konfirmasi & Kirim" 
                        :icon="CheckCircle"
                        :isLoading="activeSubmittingId !== null" 
                        :disabled="isLate && !presenceForm.notes.trim()"
                        @click="executePresence" 
                    />
                </div>
            </template>
        </BottomSheet>

        <!-- Detail Log Riwayat Presensi Sendiri Modal -->
        <BottomSheet 
            :show="showDetailLogModal" 
            header="Detail Riwayat Kehadiran" 
            maxWidth="38rem" 
            @close="showDetailLogModal = false"
        >
            <div class="space-y-4 text-left text-sm" v-if="selectedLog">
                <div class="grid grid-cols-2 gap-4 pb-4 border-b border-slate-100 dark:border-slate-800/50">
                    <div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Sesi Presensi</p>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white mt-1">
                            {{ selectedLog.session?.name ?? '-' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Waktu Sesi</p>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white mt-1 font-mono text-xs">
                            {{ selectedLog.session?.start_time?.substring(0, 5) }} – {{ selectedLog.session?.end_time?.substring(0, 5) }} WIB
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 pb-4 border-b border-slate-100 dark:border-slate-800/50">
                    <div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Waktu Kehadiran Anda</p>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white font-mono mt-1">
                            {{ formatDateTime(selectedLog.attended_at) }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Status Kehadiran</p>
                        <div class="mt-1">
                            <span v-if="selectedLog.status === 'on_time'" class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-250/50 dark:bg-emerald-950/30 dark:text-emerald-400">
                                Tepat Waktu
                            </span>
                            <span v-else-if="selectedLog.status === 'late'" class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-250/50 dark:bg-amber-950/30 dark:text-amber-450">
                                Terlambat
                            </span>
                            <span v-else class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-250/50 dark:bg-rose-950/30 dark:text-rose-450">
                                Dibatalkan
                            </span>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-4 pb-4 border-b border-slate-100 dark:border-slate-800/50">
                    <div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Alamat IP</p>
                        <p class="text-sm font-semibold text-slate-900 dark:text-white font-mono mt-1 flex items-center gap-1.5">
                            <Globe :size="14" class="text-slate-400" /> {{ selectedLog.ip_address ?? '-' }}
                        </p>
                    </div>
                    <div>
                        <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Lokasi Absen</p>
                        <p v-if="selectedLog.latitude && selectedLog.longitude" class="text-sm font-semibold text-sky-650 dark:text-sky-400 font-mono mt-1 flex items-center gap-1.5">
                            <MapPin :size="14" class="text-sky-500" />
                            <a :href="`https://www.google.com/maps/search/?api=1&query=${selectedLog.latitude},${selectedLog.longitude}`" target="_blank" class="hover:underline">
                                {{ parseFloat(selectedLog.latitude).toFixed(6) }}, {{ parseFloat(selectedLog.longitude).toFixed(6) }}
                            </a>
                        </p>
                        <p v-else class="text-sm font-semibold text-slate-900 dark:text-white mt-1">-</p>
                    </div>
                </div>

                <!-- Notes Section -->
                <div>
                    <p class="text-xs text-slate-500 dark:text-slate-400 font-medium">Catatan / Alasan Anda</p>
                    <div class="mt-1.5 p-3 bg-slate-50 dark:bg-slate-800/40 rounded-xl border border-slate-100 dark:border-slate-800/80 text-xs text-slate-700 dark:text-slate-300 whitespace-pre-wrap leading-relaxed min-h-[4.5rem]">
                        {{ selectedLog.notes || 'Tidak ada catatan atau alasan tambahan.' }}
                    </div>
                </div>
            </div>
            <template #footer>
                <div class="flex justify-end">
                    <SecondaryButton label="Tutup" @click="showDetailLogModal = false" />
                </div>
            </template>
        </BottomSheet>
    </AuthenticatedLayout>
</template>


