<script setup>
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Admin/Layouts/AuthenticatedLayout.vue';
import { getEchoInstance } from '@/echo';
import axios from 'axios';
import { 
    Search, MessageSquare, Send, CheckCheck, UserCheck, 
    Lock, Unlock, Building2, User, Phone, CheckCircle2, Clock,
    Plus, Paperclip, X, FileText, Image as ImageIcon, Download, ExternalLink,
    Users, UserCog, ShieldCheck
} from 'lucide-vue-next';

const props = defineProps({
    threads: Array,
    activeThread: Object,
    messages: Array,
    allClients: Array,
    allAdmins: Array,
});

const page = usePage();
const currentUserId = computed(() => page.props.auth?.user?.id || page.props.auth?.user?.user_id);

const isMyMessage = (msg) => {
    if (!msg) return false;
    return msg.sender_type === 'admin' && Number(msg.sender_id) === Number(currentUserId.value);
};

const activeTab = ref('all'); // 'all', 'client', 'internal'
const searchQuery = ref('');
const threadsList = ref(props.threads ? [...props.threads] : []);
const selectedThread = ref(props.activeThread || null);
const messagesList = ref(props.messages ? [...props.messages] : []);
const newMessage = ref('');
const isSending = ref(false);
const chatContainer = ref(null);
const fileInputRef = ref(null);
const isUploading = ref(false);
const pendingAttachments = ref([]);

// New Chat Modal
const showNewChatModal = ref(false);
const modalTab = ref('client'); // 'client' or 'internal'
const newChatSearchQuery = ref('');

let adminEchoChannel = null;
let pollTimer = null;

// Helpers to get other party's details
const getOtherAdmin = (thread) => {
    if (!thread) return null;
    if (thread.assigned_admin_id === currentUserId.value) {
        return thread.target_admin;
    }
    return thread.assigned_admin;
};

const getThreadTitle = (thread) => {
    if (!thread) return '';
    if (thread.type === 'internal') {
        const other = getOtherAdmin(thread);
        return other ? other.full_name : (thread.subject || 'Tim Internal');
    }
    return thread.client?.client_name || 'Client';
};

const getThreadAvatar = (thread) => {
    if (!thread) return '';
    if (thread.type === 'internal') {
        const other = getOtherAdmin(thread);
        if (other?.avatar_url) return other.avatar_url;
        const name = urlencode(other?.full_name || 'Admin');
        return `https://ui-avatars.com/api/?name=${name}&color=7F9CF5&background=EBF4FF`;
    }
    return thread.client?.avatar_url || "https://ui-avatars.com/api/?name=Client&color=7F9CF5&background=EBF4FF";
};

const getThreadSub = (thread) => {
    if (!thread) return '';
    if (thread.type === 'internal') {
        const other = getOtherAdmin(thread);
        return other ? `Tim Internal • ${other.email}` : 'Diskusi Internal';
    }
    return `PIC: ${thread.client?.person_in_charge || '-'} • ${thread.client?.email || ''}`;
};

const filteredThreads = computed(() => {
    let list = threadsList.value;

    if (activeTab.value === 'client') {
        list = list.filter(t => t.type === 'client');
    } else if (activeTab.value === 'internal') {
        list = list.filter(t => t.type === 'internal');
    }

    if (!searchQuery.value.trim()) return list;

    const q = searchQuery.value.toLowerCase();
    return list.filter(t => {
        const title = getThreadTitle(t).toLowerCase();
        const sub = getThreadSub(t).toLowerCase();
        return title.includes(q) || sub.includes(q);
    });
});

const filteredAllClients = computed(() => {
    if (!props.allClients) return [];
    if (!newChatSearchQuery.value.trim()) return props.allClients;
    const q = newChatSearchQuery.value.toLowerCase();
    return props.allClients.filter(c => 
        c.client_name?.toLowerCase().includes(q) ||
        c.person_in_charge?.toLowerCase().includes(q) ||
        c.email?.toLowerCase().includes(q)
    );
});

const filteredAllAdmins = computed(() => {
    if (!props.allAdmins) return [];
    if (!newChatSearchQuery.value.trim()) return props.allAdmins;
    const q = newChatSearchQuery.value.toLowerCase();
    return props.allAdmins.filter(a => 
        a.full_name?.toLowerCase().includes(q) ||
        a.email?.toLowerCase().includes(q)
    );
});

const totalUnread = computed(() => {
    return threadsList.value.reduce((sum, t) => sum + (t.unread_count || 0), 0);
});

const scrollToBottom = () => {
    nextTick(() => {
        if (chatContainer.value) {
            chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
        }
    });
};

const selectThread = async (thread) => {
    if (selectedThread.value?.id === thread.id) return;
    
    selectedThread.value = thread;
    thread.unread_count = 0;

    try {
        const res = await axios.get(route('admin.chat.show', thread.id));
        if (res.data?.messages) {
            messagesList.value = res.data.messages;
            scrollToBottom();
        }
    } catch (err) {
        console.error('Gagal memuat pesan thread:', err);
    }
};

const startNewClientChat = async (clientId) => {
    try {
        const res = await axios.post(route('admin.chat.startThread'), { client_id: clientId });
        if (res.data?.thread) {
            const newThread = res.data.thread;
            showNewChatModal.value = false;
            newChatSearchQuery.value = '';

            const idx = threadsList.value.findIndex(t => t.id === newThread.id);
            if (idx !== -1) {
                selectThread(threadsList.value[idx]);
            } else {
                threadsList.value.unshift(newThread);
                selectThread(newThread);
            }
        }
    } catch (err) {
        console.error('Gagal membuat chat client baru:', err);
    }
};

const startNewInternalChat = async (adminId) => {
    try {
        const res = await axios.post(route('admin.chat.startInternalThread'), { target_admin_id: adminId });
        if (res.data?.thread) {
            const newThread = res.data.thread;
            showNewChatModal.value = false;
            newChatSearchQuery.value = '';

            const idx = threadsList.value.findIndex(t => t.id === newThread.id);
            if (idx !== -1) {
                selectThread(threadsList.value[idx]);
            } else {
                threadsList.value.unshift(newThread);
                selectThread(newThread);
            }
        }
    } catch (err) {
        console.error('Gagal membuat chat internal baru:', err);
    }
};

const triggerFileInput = () => {
    if (fileInputRef.value) fileInputRef.value.click();
};

const handleFileUpload = async (event) => {
    const files = event.target.files;
    if (!files || files.length === 0) return;

    for (let i = 0; i < files.length; i++) {
        const formData = new FormData();
        formData.append('file', files[i]);
        isUploading.value = true;

        try {
            const res = await axios.post(route('admin.chat.upload'), formData, {
                headers: { 'Content-Type': 'multipart/form-data' }
            });
            if (res.data?.file) {
                pendingAttachments.value.push(res.data.file);
            }
        } catch (err) {
            console.error('Gagal mengunggah lampiran:', err);
        } finally {
            isUploading.value = false;
        }
    }
    event.target.value = '';
};

const removePendingAttachment = (index) => {
    pendingAttachments.value.splice(index, 1);
};

const handlePaste = async (event) => {
    const items = (event.clipboardData || event.originalEvent?.clipboardData)?.items;
    if (!items) return;

    for (let i = 0; i < items.length; i++) {
        const item = items[i];
        if (item.type.indexOf('image') !== -1) {
            event.preventDefault();
            const blob = item.getAsFile();
            if (!blob) continue;

            const file = new File([blob], `screenshot_${Date.now()}.png`, { type: blob.type });
            const formData = new FormData();
            formData.append('file', file);
            isUploading.value = true;

            try {
                const res = await axios.post(route('admin.chat.upload'), formData, {
                    headers: { 'Content-Type': 'multipart/form-data' }
                });
                if (res.data?.file) {
                    pendingAttachments.value.push(res.data.file);
                }
            } catch (err) {
                console.error('Gagal mengunggah tangkapan layar:', err);
            } finally {
                isUploading.value = false;
            }
        }
    }
};

const sendMessage = async () => {
    if ((!newMessage.value.trim() && pendingAttachments.value.length === 0) || isSending.value || !selectedThread.value) return;

    const textToSend = newMessage.value;
    const attachmentsToSend = [...pendingAttachments.value];
    
    newMessage.value = '';
    pendingAttachments.value = [];
    isSending.value = true;

    try {
        const response = await axios.post(route('admin.chat.storeMessage', selectedThread.value.id), {
            message: textToSend,
            attachments: attachmentsToSend.length > 0 ? attachmentsToSend : null,
        });

        if (response.data?.message) {
            const exists = messagesList.value.some(m => m.id === response.data.message.id);
            if (!exists) {
                messagesList.value.push(response.data.message);
                scrollToBottom();
            }
            const idx = threadsList.value.findIndex(t => t.id === selectedThread.value.id);
            if (idx !== -1) {
                threadsList.value[idx].last_message_at = new Date().toISOString();
                threadsList.value[idx].latest_message = response.data.message;
            }
        }
    } catch (err) {
        console.error('Gagal mengirim balasan:', err);
        newMessage.value = textToSend;
        pendingAttachments.value = attachmentsToSend;
    } finally {
        isSending.value = false;
    }
};

const toggleThreadStatus = async () => {
    if (!selectedThread.value) return;
    try {
        const res = await axios.patch(route('admin.chat.toggleStatus', selectedThread.value.id));
        if (res.data?.status) {
            selectedThread.value.status = res.data.status;
            const idx = threadsList.value.findIndex(t => t.id === selectedThread.value.id);
            if (idx !== -1) {
                threadsList.value[idx].status = res.data.status;
            }
        }
    } catch (e) {
        console.error('Gagal mengubah status thread:', e);
    }
};

const handleIncomingMessage = (e) => {
    console.log('Admin Echo Global ChatMessageSent:', e);
    const msg = e.message || e;
    if (!msg || !msg.thread_id) return;

    // Jika pesan untuk thread yang sedang aktif dibuka admin
    if (selectedThread.value?.id === msg.thread_id) {
        const exists = messagesList.value.some(m => m.id === msg.id);
        if (!exists) {
            messagesList.value.push(msg);
            scrollToBottom();
        }
    }

    // Update daftar thread di sidebar (urutkan ke paling atas & tambah unread)
    const idx = threadsList.value.findIndex(t => t.id === msg.thread_id);
    if (idx !== -1) {
        const target = threadsList.value[idx];
        target.last_message_at = msg.created_at || new Date().toISOString();
        target.latest_message = msg;
        if (selectedThread.value?.id !== msg.thread_id && msg.sender_id !== currentUserId.value) {
            target.unread_count = (target.unread_count || 0) + 1;
        }
        // Pindahkan thread ke posisi teratas
        threadsList.value.splice(idx, 1);
        threadsList.value.unshift(target);
    } else {
        // Thread baru yang belum ada di list -> trigger background fetch untuk update list
        fetchAdminLatestData();
    }
};

const fetchAdminLatestData = async () => {
    if (document.hidden) return;
    try {
        const res = await axios.get(route('admin.chat.index', { 
            json: 1, 
            active_thread: selectedThread.value?.id 
        }), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        if (res.data) {
            if (res.data.threads) {
                threadsList.value = res.data.threads;
            }
            if (res.data.messages && selectedThread.value?.id) {
                if (res.data.messages.length !== messagesList.value.length) {
                    messagesList.value = res.data.messages;
                    scrollToBottom();
                }
            }
        }
    } catch (e) {
        // Silent catch
    }
};

const formatTime = (isoString) => {
    if (!isoString) return '';
    const date = new Date(isoString);
    return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
};

onMounted(() => {
    scrollToBottom();
    
    // Subscribe ke Global Admin Channel agar menerima pesan dari SEMUA client & internal secara real-time
    const echo = getEchoInstance();
    if (echo) {
        adminEchoChannel = echo.private('chat.admin')
            .listen('.ChatMessageSent', handleIncomingMessage)
            .listen('ChatMessageSent', handleIncomingMessage)
            .listen('App\\Events\\ChatMessageSent', handleIncomingMessage);
    }

    // Smart Polling fallback (3.5s)
    pollTimer = setInterval(fetchAdminLatestData, 3500);
});

onUnmounted(() => {
    if (adminEchoChannel) {
        const echo = getEchoInstance();
        if (echo) echo.leave('chat.admin');
    }
    if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
    <Head title="Live Chat Center Admin" />

    <AuthenticatedLayout>
        <div class="max-w-7xl mx-auto h-[calc(100vh-140px)] flex bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700/60 overflow-hidden">
            
            <!-- Sidebar Kiri: Daftar Thread Client & Internal -->
            <div class="w-full sm:w-80 lg:w-96 flex flex-col border-r border-gray-200 dark:border-gray-700/80 bg-gray-50/50 dark:bg-gray-900/40">
                <!-- Search & New Chat Header -->
                <div class="p-4 border-b border-gray-200 dark:border-gray-700/80 space-y-3 bg-white dark:bg-gray-800">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <h2 class="font-bold text-gray-900 dark:text-white text-base">Live Chat Center</h2>
                            <span v-if="totalUnread > 0" class="px-2 py-0.5 rounded-full text-xs font-bold bg-rose-500 text-white animate-pulse">
                                {{ totalUnread }} baru
                            </span>
                        </div>

                        <!-- Tombol Mulai Chat Baru -->
                        <button 
                            @click="showNewChatModal = true"
                            class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-slate-900 hover:bg-slate-800 dark:bg-slate-700 text-white text-xs font-medium rounded-lg transition-all shadow-xs"
                            title="Mulai Chat Baru"
                        >
                            <Plus class="w-3.5 h-3.5" />
                            <span>Chat Baru</span>
                        </button>
                    </div>

                    <!-- Category Tabs (Semua / Client / Internal) -->
                    <div class="flex p-0.5 bg-gray-100 dark:bg-gray-900 rounded-xl text-xs font-medium">
                        <button 
                            @click="activeTab = 'all'"
                            class="flex-1 py-1.5 rounded-lg text-center transition-all"
                            :class="activeTab === 'all' ? 'bg-white dark:bg-gray-800 text-gray-900 dark:text-white shadow-xs font-bold' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                        >
                            Semua
                        </button>
                        <button 
                            @click="activeTab = 'client'"
                            class="flex-1 py-1.5 rounded-lg text-center transition-all"
                            :class="activeTab === 'client' ? 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 shadow-xs font-bold' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                        >
                            Client
                        </button>
                        <button 
                            @click="activeTab = 'internal'"
                            class="flex-1 py-1.5 rounded-lg text-center transition-all"
                            :class="activeTab === 'internal' ? 'bg-white dark:bg-gray-800 text-emerald-600 dark:text-emerald-400 shadow-xs font-bold' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                        >
                            Internal
                        </button>
                    </div>

                    <div class="relative flex items-center">
                        <Search class="w-4 h-4 absolute left-3 text-gray-400 pointer-events-none" />
                        <input 
                            v-model="searchQuery"
                            type="text" 
                            placeholder="Cari percakapan..."
                            class="w-full pl-9 pr-4 py-2.5 bg-gray-100 dark:bg-gray-900 border-none rounded-xl text-xs text-gray-800 dark:text-gray-200 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-slate-500/20"
                        />
                    </div>
                </div>

                <!-- List Thread -->
                <div class="flex-1 overflow-y-auto bg-white dark:bg-gray-800">
                    <div v-if="filteredThreads.length === 0" class="p-6 text-center text-xs text-gray-400">
                        Tidak ada percakapan ditemukan.
                    </div>

                    <div 
                        v-for="t in filteredThreads" 
                        :key="t.id"
                        @click="selectThread(t)"
                        class="p-3.5 sm:p-4 cursor-pointer transition-all flex items-start gap-3 relative border-l-4 border-b border-gray-100 dark:border-gray-700/50"
                        :class="selectedThread?.id === t.id 
                            ? 'bg-slate-100/80 dark:bg-gray-700/70 !border-l-slate-900 dark:!border-l-slate-300 !border-b-transparent font-medium' 
                            : 'border-l-transparent hover:bg-gray-50 dark:hover:bg-gray-700/40'"
                    >
                        <img 
                            :src="getThreadAvatar(t)" 
                            :alt="getThreadTitle(t)"
                            class="w-10 h-10 rounded-xl object-cover border border-gray-200 dark:border-gray-700 shrink-0"
                        />

                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between mb-1">
                                <h3 class="text-xs font-bold text-gray-900 dark:text-white truncate flex items-center gap-1.5">
                                    <span>{{ getThreadTitle(t) }}</span>
                                    <span v-if="t.type === 'internal'" class="px-1.5 py-0.2 rounded text-[9px] font-semibold bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300">
                                        Internal
                                    </span>
                                </h3>
                                <span class="text-[10px] text-gray-400 shrink-0 ml-1">
                                    {{ formatTime(t.last_message_at) }}
                                </span>
                            </div>

                            <p class="text-xs text-gray-500 dark:text-gray-400 truncate">
                                {{ t.latest_message?.message || t.subject || 'Belum ada pesan' }}
                            </p>

                            <div class="flex items-center justify-between mt-2">
                                <span 
                                    class="text-[10px] px-2 py-0.5 rounded-full font-medium"
                                    :class="t.status === 'open' ? 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400' : 'bg-gray-100 dark:bg-gray-700 text-gray-500'"
                                >
                                    {{ t.status === 'open' ? 'Open' : 'Closed' }}
                                </span>

                                <span v-if="t.unread_count > 0" class="w-5 h-5 rounded-full bg-rose-500 text-white text-[10px] font-bold flex items-center justify-center animate-pulse">
                                    {{ t.unread_count }}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Panel Kanan: Detail Percakapan Active -->
            <div class="flex-1 flex flex-col bg-white dark:bg-gray-800 min-w-0">
                <template v-if="selectedThread">
                    <!-- Chat Header -->
                    <div class="px-6 py-4 border-b border-gray-100 dark:border-gray-700/80 flex items-center justify-between bg-white dark:bg-gray-800 z-10">
                        <div class="flex items-center gap-3">
                            <img 
                                :src="getThreadAvatar(selectedThread)" 
                                :alt="getThreadTitle(selectedThread)"
                                class="w-10 h-10 rounded-xl object-cover border border-gray-200 dark:border-gray-700"
                            />
                            <div>
                                <h2 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                                    <span>{{ getThreadTitle(selectedThread) }}</span>
                                    <span v-if="selectedThread.type === 'internal'" class="px-2 py-0.5 rounded-md text-xs font-medium bg-emerald-100 dark:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300">
                                        Internal Team Chat
                                    </span>
                                </h2>
                                <p class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-2 mt-0.5">
                                    <span>{{ getThreadSub(selectedThread) }}</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <button 
                                @click="toggleThreadStatus"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-medium border transition-colors"
                                :class="selectedThread.status === 'open' 
                                    ? 'border-amber-200 text-amber-700 bg-amber-50 hover:bg-amber-100 dark:border-amber-800 dark:bg-amber-900/30 dark:text-amber-300' 
                                    : 'border-emerald-200 text-emerald-700 bg-emerald-50 hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-900/30 dark:text-emerald-300'"
                            >
                                <Lock v-if="selectedThread.status === 'open'" class="w-3.5 h-3.5" />
                                <Unlock v-else class="w-3.5 h-3.5" />
                                <span>{{ selectedThread.status === 'open' ? 'Tutup Thread' : 'Buka Thread' }}</span>
                            </button>
                        </div>
                    </div>

                    <!-- Chat Message Area -->
                    <div ref="chatContainer" class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4 bg-slate-50/50 dark:bg-gray-900/50">
                        <div v-if="messagesList.length === 0" class="h-full flex flex-col items-center justify-center text-center p-6">
                            <p class="text-xs text-gray-400">Belum ada pesan dalam percakapan ini.</p>
                        </div>

                        <template v-else>
                            <div v-for="(msg, idx) in messagesList" :key="msg.id || idx" class="flex flex-col">
                                <div 
                                    class="flex gap-3 max-w-[85%] sm:max-w-[75%]"
                                    :class="isMyMessage(msg) ? 'ml-auto flex-row-reverse' : 'mr-auto'"
                                >
                                    <img 
                                        :src="msg.sender_avatar" 
                                        :alt="msg.sender_name"
                                        class="w-8 h-8 rounded-full object-cover shrink-0 border border-gray-200 dark:border-gray-700 shadow-xs"
                                    />

                                    <div>
                                        <div 
                                            class="text-[11px] font-medium mb-1 text-gray-500 dark:text-gray-400 flex items-center gap-1.5"
                                            :class="isMyMessage(msg) ? 'justify-end' : 'justify-start'"
                                        >
                                            <span>{{ msg.sender_name }}</span>
                                            <span class="text-[10px] text-gray-400">• {{ formatTime(msg.created_at) }}</span>
                                        </div>

                                        <!-- Message Body & Attachments -->
                                        <div 
                                            class="p-3.5 rounded-2xl text-sm leading-relaxed shadow-xs whitespace-pre-wrap break-words space-y-2"
                                            :class="isMyMessage(msg) 
                                                ? 'bg-slate-900 dark:bg-slate-700 text-white rounded-tr-xs' 
                                                : 'bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-100 border border-gray-200/80 dark:border-gray-700/80 rounded-tl-xs'"
                                        >
                                            <div v-if="msg.message">{{ msg.message }}</div>

                                            <!-- Render Attachments -->
                                            <div v-if="msg.attachments && msg.attachments.length > 0" class="space-y-2 pt-1">
                                                <div v-for="(att, aIdx) in msg.attachments" :key="aIdx">
                                                    <!-- Image Attachment -->
                                                    <div v-if="att.type === 'image'" class="overflow-hidden rounded-xl border border-gray-200/40 dark:border-gray-600 max-w-xs">
                                                        <a :href="att.url" target="_blank" rel="noopener">
                                                            <img :src="att.url" :alt="att.name" class="w-full max-h-60 object-cover hover:opacity-90 transition-opacity" />
                                                        </a>
                                                    </div>

                                                    <!-- File Attachment -->
                                                    <div v-else class="flex items-center gap-2 p-2 rounded-xl bg-black/10 dark:bg-white/10 text-xs">
                                                        <FileText class="w-4 h-4 shrink-0" />
                                                        <span class="truncate flex-1 font-medium">{{ att.name }}</span>
                                                        <a :href="att.url" target="_blank" download class="p-1 hover:bg-black/20 rounded text-current">
                                                            <Download class="w-3.5 h-3.5" />
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Chat Reply Input & Attachments Preview -->
                    <div class="p-3 sm:p-4 bg-white dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700/80 space-y-2">
                        <!-- Preview Pending Attachments -->
                        <div v-if="pendingAttachments.length > 0" class="flex flex-wrap gap-2 p-2 bg-gray-50 dark:bg-gray-900 rounded-xl">
                            <div v-for="(att, idx) in pendingAttachments" :key="idx" class="flex items-center gap-2 px-3 py-1 bg-white dark:bg-gray-800 rounded-lg text-xs border border-gray-200 dark:border-gray-700">
                                <ImageIcon v-if="att.type === 'image'" class="w-3.5 h-3.5 text-indigo-500" />
                                <FileText v-else class="w-3.5 h-3.5 text-amber-500" />
                                <span class="max-w-[150px] truncate text-gray-700 dark:text-gray-300 font-medium">{{ att.name }}</span>
                                <button @click="removePendingAttachment(idx)" class="text-gray-400 hover:text-rose-500">
                                    <X class="w-3.5 h-3.5" />
                                </button>
                            </div>
                        </div>

                        <form @submit.prevent="sendMessage" class="flex items-center gap-2">
                            <!-- Hidden File Input -->
                            <input 
                                type="file" 
                                ref="fileInputRef" 
                                @change="handleFileUpload" 
                                class="hidden" 
                                multiple 
                                accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.zip"
                            />

                            <!-- Attachment Button -->
                            <button 
                                type="button"
                                @click="triggerFileInput"
                                :disabled="isUploading || isSending"
                                class="p-2.5 text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-xl transition-colors shrink-0 disabled:opacity-50"
                                title="Lampirkan File / Gambar"
                            >
                                <Paperclip class="w-5 h-5" />
                            </button>

                            <input 
                                v-model="newMessage"
                                @paste="handlePaste"
                                type="text"
                                :placeholder="selectedThread.type === 'internal' ? 'Balas pesan internal (Ctrl+V untuk paste SS)...' : 'Balas pesan client (Ctrl+V untuk paste SS)...'"
                                class="flex-1 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-slate-500/20 focus:border-slate-900 dark:focus:border-slate-400 transition-all"
                                :disabled="isSending"
                            />

                            <button 
                                type="submit"
                                :disabled="(!newMessage.trim() && pendingAttachments.length === 0) || isSending || isUploading"
                                class="inline-flex items-center justify-center px-4 py-2.5 bg-slate-900 hover:bg-slate-800 dark:bg-slate-700 dark:hover:bg-slate-600 disabled:opacity-50 disabled:cursor-not-allowed text-white font-medium rounded-xl text-sm transition-colors shadow-sm shrink-0 gap-1.5"
                            >
                                <Send class="w-4 h-4" />
                                <span class="hidden sm:inline">Kirim</span>
                            </button>
                        </form>
                    </div>
                </template>

                <!-- Empty State jika belum pilih thread -->
                <div v-else class="h-full flex flex-col items-center justify-center text-center p-6 text-gray-400">
                    <MessageSquare class="w-12 h-12 mb-2 text-gray-300 dark:text-gray-600" />
                    <p class="text-sm font-medium">Pilih salah satu percakapan di sebelah kiri untuk melihat atau memulai pesan.</p>
                </div>
            </div>

        </div>

        <!-- Modal Mulai Chat Baru (Client / Admin Internal) -->
        <div v-if="showNewChatModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4 backdrop-blur-xs">
            <div class="bg-white dark:bg-gray-800 rounded-2xl max-w-md w-full p-6 shadow-xl border border-gray-200 dark:border-gray-700 space-y-4">
                <div class="flex items-center justify-between border-b border-gray-100 dark:border-gray-700 pb-3">
                    <h3 class="font-bold text-gray-900 dark:text-white text-base">Mulai Percakapan Baru</h3>
                    <button @click="showNewChatModal = false" class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-200">
                        <X class="w-5 h-5" />
                    </button>
                </div>

                <!-- Tab Modal: Client vs Tim Internal -->
                <div class="flex p-0.5 bg-gray-100 dark:bg-gray-900 rounded-xl text-xs font-medium">
                    <button 
                        @click="modalTab = 'client'"
                        class="flex-1 py-1.5 rounded-lg text-center transition-all flex items-center justify-center gap-1.5"
                        :class="modalTab === 'client' ? 'bg-white dark:bg-gray-800 text-indigo-600 dark:text-indigo-400 shadow-xs font-bold' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                    >
                        <Building2 class="w-3.5 h-3.5" />
                        <span>Client</span>
                    </button>
                    <button 
                        @click="modalTab = 'internal'"
                        class="flex-1 py-1.5 rounded-lg text-center transition-all flex items-center justify-center gap-1.5"
                        :class="modalTab === 'internal' ? 'bg-white dark:bg-gray-800 text-emerald-600 dark:text-emerald-400 shadow-xs font-bold' : 'text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                    >
                        <Users class="w-3.5 h-3.5" />
                        <span>Tim Internal (Admin)</span>
                    </button>
                </div>

                <div class="relative flex items-center">
                    <Search class="w-4 h-4 absolute left-3 text-gray-400 pointer-events-none" />
                    <input 
                        v-model="newChatSearchQuery"
                        type="text"
                        :placeholder="modalTab === 'client' ? 'Cari nama client atau email...' : 'Cari nama tim admin atau email...'"
                        class="w-full pl-9 pr-4 py-2.5 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-slate-500/20"
                    />
                </div>

                <!-- Tab content Client -->
                <div v-if="modalTab === 'client'" class="max-h-60 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700/60">
                    <div v-if="filteredAllClients.length === 0" class="py-4 text-center text-xs text-gray-400">
                        Client tidak ditemukan.
                    </div>

                    <div 
                        v-for="c in filteredAllClients" 
                        :key="c.client_id"
                        @click="startNewClientChat(c.client_id)"
                        class="p-3 hover:bg-gray-50 dark:hover:bg-gray-700/50 rounded-xl cursor-pointer transition-colors flex items-center justify-between"
                    >
                        <div>
                            <h4 class="text-xs font-bold text-gray-900 dark:text-white">{{ c.client_name }}</h4>
                            <p class="text-[11px] text-gray-500 dark:text-gray-400">PIC: {{ c.person_in_charge || '-' }} • {{ c.email }}</p>
                        </div>
                        <Plus class="w-4 h-4 text-slate-600 dark:text-slate-400" />
                    </div>
                </div>

                <!-- Tab content Admin Internal -->
                <div v-else class="max-h-60 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700/60">
                    <div v-if="filteredAllAdmins.length === 0" class="py-4 text-center text-xs text-gray-400">
                        Tim admin lain tidak ditemukan.
                    </div>

                    <div 
                        v-for="a in filteredAllAdmins" 
                        :key="a.user_id"
                        @click="startNewInternalChat(a.user_id)"
                        class="p-3 hover:bg-gray-50 dark:hover:bg-gray-700/50 rounded-xl cursor-pointer transition-colors flex items-center justify-between"
                    >
                        <div class="flex items-center gap-2.5">
                            <img 
                                :src="a.avatar_url || `https://ui-avatars.com/api/?name=${encodeURIComponent(a.full_name)}`" 
                                :alt="a.full_name"
                                class="w-8 h-8 rounded-full object-cover border border-gray-200 dark:border-gray-700"
                            />
                            <div>
                                <h4 class="text-xs font-bold text-gray-900 dark:text-white">{{ a.full_name }}</h4>
                                <p class="text-[11px] text-gray-500 dark:text-gray-400">{{ a.email }}</p>
                            </div>
                        </div>
                        <Plus class="w-4 h-4 text-emerald-600 dark:text-emerald-400" />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
