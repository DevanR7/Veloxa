<script setup>
import { ref, onMounted, onUnmounted, nextTick } from 'vue';
import { Head, usePage } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Client/Layouts/AuthenticatedLayout.vue';
import { getEchoInstance } from '@/echo';
import axios from 'axios';
import { 
    Send, MessageSquare, ShieldCheck, Clock, Paperclip, CheckCheck, 
    RefreshCw, X, FileText, Image as ImageIcon, Download 
} from 'lucide-vue-next';

const props = defineProps({
    activeClient: Object,
    thread: Object,
    messages: Array,
    error: String,
});

const page = usePage();
const messagesList = ref(props.messages ? [...props.messages] : []);
const newMessage = ref('');
const isSending = ref(false);
const chatContainer = ref(null);
const fileInputRef = ref(null);
const isUploading = ref(false);
const pendingAttachments = ref([]);

let echoChannel = null;
let pollTimer = null;

const scrollToBottom = () => {
    nextTick(() => {
        if (chatContainer.value) {
            chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
        }
    });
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
            const res = await axios.post(route('client.chat.upload'), formData, {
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
                const res = await axios.post(route('client.chat.upload'), formData, {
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
    if ((!newMessage.value.trim() && pendingAttachments.value.length === 0) || isSending.value) return;

    const textToSend = newMessage.value;
    const attachmentsToSend = [...pendingAttachments.value];

    newMessage.value = '';
    pendingAttachments.value = [];
    isSending.value = true;

    try {
        const response = await axios.post(route('client.chat.storeMessage'), {
            message: textToSend,
            attachments: attachmentsToSend.length > 0 ? attachmentsToSend : null,
        });

        if (response.data?.message) {
            const exists = messagesList.value.some(m => m.id === response.data.message.id);
            if (!exists) {
                messagesList.value.push(response.data.message);
                scrollToBottom();
            }
        }
    } catch (err) {
        console.error('Gagal mengirim pesan:', err);
        newMessage.value = textToSend;
        pendingAttachments.value = attachmentsToSend;
    } finally {
        isSending.value = false;
    }
};

const handleIncomingMessage = (e) => {
    console.log('Echo ChatMessageSent received:', e);
    const msg = e.message || e;
    if (msg && msg.id) {
        const exists = messagesList.value.some(m => m.id === msg.id);
        if (!exists) {
            messagesList.value.push(msg);
            scrollToBottom();
        }
    }
};

const fetchLatestMessages = async () => {
    if (!props.thread?.id || document.hidden) return;
    try {
        const res = await axios.get(route('client.chat.index', { json: 1 }), {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (res.data?.messages) {
            const newCount = res.data.messages.length;
            if (newCount !== messagesList.value.length) {
                messagesList.value = res.data.messages;
                scrollToBottom();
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

    if (props.thread?.id) {
        const echo = getEchoInstance();
        if (echo) {
            echoChannel = echo.private(`chat.thread.${props.thread.id}`)
                .listen('.ChatMessageSent', handleIncomingMessage)
                .listen('ChatMessageSent', handleIncomingMessage)
                .listen('App\\Events\\ChatMessageSent', handleIncomingMessage);
        }

        // Smart polling fallback (3.5s) agar selalu ter-update otomatis tanpa perlu F5
        pollTimer = setInterval(fetchLatestMessages, 3500);
    }
});

onUnmounted(() => {
    if (echoChannel && props.thread?.id) {
        const echo = getEchoInstance();
        if (echo) echo.leave(`chat.thread.${props.thread.id}`);
    }
    if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
    <Head title="Live Chat & Bantuan" />

    <AuthenticatedLayout>
        <div class="max-w-5xl mx-auto h-[calc(100vh-140px)] flex flex-col bg-white dark:bg-gray-800 rounded-2xl shadow-sm border border-gray-200 dark:border-gray-700/60 overflow-hidden">
            
            <!-- Header Chat -->
            <div class="px-6 py-4 bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700/80 flex items-center justify-between z-10 shadow-xs">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 dark:bg-indigo-900/30 flex items-center justify-center text-indigo-600 dark:text-indigo-400 font-bold border border-indigo-100 dark:border-indigo-800/50">
                        <MessageSquare class="w-5 h-5" />
                    </div>
                    <div>
                        <div class="flex items-center gap-2">
                            <h1 class="text-base font-semibold text-gray-900 dark:text-white">Pusat Bantuan & Live Chat</h1>
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-emerald-100 dark:bg-emerald-900/40 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 mr-1.5 animate-pulse"></span>
                                Live Support
                            </span>
                        </div>
                        <p class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1.5 mt-0.5">
                            <span>Perusahaan:</span>
                            <span class="font-medium text-gray-700 dark:text-gray-300">{{ activeClient?.client_name || '-' }}</span>
                        </p>
                    </div>
                </div>

                <div v-if="thread?.assigned_admin" class="hidden sm:flex items-center gap-2 px-3 py-1.5 bg-gray-50 dark:bg-gray-700/50 rounded-lg text-xs border border-gray-200/60 dark:border-gray-700">
                    <ShieldCheck class="w-4 h-4 text-emerald-500" />
                    <span class="text-gray-600 dark:text-gray-300">Ditangani oleh: <strong>{{ thread.assigned_admin.full_name }}</strong></span>
                </div>
            </div>

            <!-- Error Banner jika belum pilih perusahaan -->
            <div v-if="error" class="p-6 text-center text-gray-500 dark:text-gray-400 my-auto">
                <p class="text-sm">{{ error }}</p>
            </div>

            <!-- Body Message Stream -->
            <div v-else ref="chatContainer" class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4 bg-slate-50/50 dark:bg-gray-900/50">
                <div v-if="messagesList.length === 0" class="h-full flex flex-col items-center justify-center text-center p-6">
                    <div class="w-16 h-16 rounded-full bg-indigo-50 dark:bg-indigo-900/20 text-indigo-500 flex items-center justify-center mb-3">
                        <MessageSquare class="w-8 h-8" />
                    </div>
                    <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-200">Belum ada percakapan</h3>
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1 max-w-sm">Tanyakan sesuatu kepada tim Admin Support kami. Kami akan merespons pertanyaan Anda secepatnya.</p>
                </div>

                <template v-else>
                    <div v-for="(msg, idx) in messagesList" :key="msg.id || idx" class="flex flex-col">
                        <!-- Message Bubble -->
                        <div 
                            class="flex gap-3 max-w-[85%] sm:max-w-[75%]"
                            :class="msg.sender_type === 'client' ? 'ml-auto flex-row-reverse' : 'mr-auto'"
                        >
                            <!-- Avatar -->
                            <img 
                                :src="msg.sender_avatar" 
                                :alt="msg.sender_name"
                                class="w-8 h-8 rounded-full object-cover shrink-0 border border-gray-200 dark:border-gray-700 shadow-xs"
                            />

                            <div>
                                <!-- Sender Name -->
                                <div 
                                    class="text-[11px] font-medium mb-1 text-gray-500 dark:text-gray-400 flex items-center gap-1.5"
                                    :class="msg.sender_type === 'client' ? 'justify-end' : 'justify-start'"
                                >
                                    <span>{{ msg.sender_name }}</span>
                                    <span class="text-[10px] text-gray-400">• {{ formatTime(msg.created_at) }}</span>
                                </div>

                                <!-- Bubble Text & Attachments -->
                                <div 
                                    class="p-3.5 rounded-2xl text-sm leading-relaxed shadow-xs whitespace-pre-wrap break-words space-y-2"
                                    :class="msg.sender_type === 'client' 
                                        ? 'bg-indigo-600 text-white rounded-tr-xs' 
                                        : 'bg-white dark:bg-gray-800 text-gray-800 dark:text-gray-100 border border-gray-200/80 dark:border-gray-700/80 rounded-tl-xs'"
                                >
                                    <div v-if="msg.message">{{ msg.message }}</div>

                                    <!-- Render Attachments -->
                                    <div v-if="msg.attachments && msg.attachments.length > 0" class="space-y-2 pt-1">
                                        <div v-for="(att, aIdx) in msg.attachments" :key="aIdx">
                                            <!-- Image Attachment -->
                                            <div v-if="att.type === 'image'" class="overflow-hidden rounded-xl border border-white/20 dark:border-gray-700 max-w-xs">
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

                                <!-- Read Status (for Client sent message) -->
                                <div v-if="msg.sender_type === 'client'" class="text-right mt-0.5">
                                    <span class="inline-flex items-center gap-1 text-[10px]" :class="msg.is_read ? 'text-indigo-500 font-medium' : 'text-gray-400'">
                                        <CheckCheck class="w-3.5 h-3.5" />
                                        {{ msg.is_read ? 'Dibaca' : 'Terkirim' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Footer Input -->
            <div v-if="!error" class="p-3 sm:p-4 bg-white dark:bg-gray-800 border-t border-gray-100 dark:border-gray-700/80 space-y-2">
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
                        :disabled="isUploading || isSending || thread?.status === 'closed'"
                        class="p-2.5 text-gray-500 dark:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-700 rounded-xl transition-colors shrink-0 disabled:opacity-50"
                        title="Lampirkan File / Gambar"
                    >
                        <Paperclip class="w-5 h-5" />
                    </button>

                    <input 
                        v-model="newMessage"
                        @paste="handlePaste"
                        type="text"
                        placeholder="Ketik pesan Anda untuk Admin Support (Ctrl+V untuk paste SS)..."
                        class="flex-1 bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-2.5 text-sm text-gray-800 dark:text-gray-200 placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 dark:focus:border-indigo-500 transition-all"
                        :disabled="isSending || thread?.status === 'closed'"
                    />

                    <button 
                        type="submit"
                        :disabled="(!newMessage.trim() && pendingAttachments.length === 0) || isSending || isUploading || thread?.status === 'closed'"
                        class="inline-flex items-center justify-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 disabled:opacity-50 disabled:cursor-not-allowed text-white font-medium rounded-xl text-sm transition-colors shadow-sm shrink-0 gap-1.5"
                    >
                        <Send class="w-4 h-4" />
                        <span class="hidden sm:inline">Kirim</span>
                    </button>
                </form>
                <div v-if="thread?.status === 'closed'" class="mt-2 text-center text-xs text-amber-600 dark:text-amber-400 bg-amber-50 dark:bg-amber-900/20 py-1 rounded">
                    Percakapan ini ditutup oleh Admin. Mengirim pesan akan membuka kembali percakapan ini.
                </div>
            </div>

        </div>
    </AuthenticatedLayout>
</template>
