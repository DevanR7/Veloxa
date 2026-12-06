<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Events\ChatMessageSent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;

class ChatController extends Controller
{
    /**
     * Tampilkan halaman chat di Portal Client.
     */
    public function index(): Response|JsonResponse
    {
        $clientUser = auth('client')->user();
        $activeClient = $clientUser->activeClient() ?? $clientUser->defaultClient();

        if (!$activeClient) {
            return Inertia::render('Chat/Index', [
                'thread' => null,
                'messages' => [],
                'error' => 'Silakan pilih perusahaan terlebih dahulu.'
            ]);
        }

        // Cari atau buat thread percakapan untuk perusahaan ini
        $thread = ChatThread::firstOrCreate(
            ['client_id' => $activeClient->client_id],
            [
                'subject' => 'Bantuan & Dukungan ' . $activeClient->client_name,
                'status' => 'open',
                'last_message_at' => now(),
            ]
        );

        $thread->load(['client', 'assignedAdmin']);

        // Load pesan-pesan dalam thread
        $messages = ChatMessage::where('thread_id', $thread->id)
            ->orderBy('created_at', 'asc')
            ->get();

        // Tandai pesan dari admin sebagai dibaca
        ChatMessage::where('thread_id', $thread->id)
            ->where('sender_type', 'admin')
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        if (request('json')) {
            try {
                return response()->json([
                    'thread' => $thread,
                    'messages' => $messages,
                ]);
            } catch (\Exception $e) {
                $message = \App\Support\SafeErrorMessage::reportAndMessage($e, 'Client chat json error', 'Gagal memuat percakapan. Silakan coba lagi.');
                return response()->json(['error' => $message], 500);
            }
        }

        return Inertia::render('Chat/Index', [
            'activeClient' => $activeClient,
            'thread' => $thread,
            'messages' => $messages,
        ]);
    }

    /**
     * Kirim pesan baru dari Client.
     */
    public function storeMessage(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'message' => 'required|string|max:3000',
            'attachments' => 'nullable|array',
        ]);

        $clientUser = auth('client')->user();
        $activeClient = $clientUser->activeClient() ?? $clientUser->defaultClient();

        if (!$activeClient) {
            return response()->json(['error' => 'Perusahaan tidak ditemukan'], 400);
        }

        $thread = ChatThread::firstOrCreate(
            ['client_id' => $activeClient->client_id],
            [
                'subject' => 'Bantuan & Dukungan ' . $activeClient->client_name,
                'status' => 'open',
                'last_message_at' => now(),
            ]
        );

        // Re-open thread if closed
        if ($thread->status === 'closed') {
            $thread->update(['status' => 'open']);
        }

        $message = ChatMessage::create([
            'thread_id' => $thread->id,
            'sender_type' => 'client',
            'sender_id' => $clientUser->client_user_id,
            'message' => $request->message,
            'attachments' => $request->attachments,
            'is_read' => false,
        ]);

        $thread->update(['last_message_at' => now()]);

        // Broadcast event ke Ably
        try {
            broadcast(new ChatMessageSent($message))->toOthers();
        } catch (\Throwable $e) {
            \Log::error('Chat broadcast error: ' . $e->getMessage());
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return back();
    }

    /**
     * Tandai pesan dari admin sebagai dibaca.
     */
    public function markAsRead($threadId): JsonResponse
    {
        $clientUser = auth('client')->user();
        $activeClient = $clientUser->activeClient();

        $thread = ChatThread::where('id', $threadId)
            ->where('client_id', $activeClient?->client_id)
            ->first();

        if ($thread) {
            ChatMessage::where('thread_id', $thread->id)
                ->where('sender_type', 'admin')
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);
        }

        return response()->json(['success' => true]);
    }

    /**
     * Upload attachment file / gambar untuk chat dari Client.
     */
    public function uploadAttachment(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:10240',
        ]);

        $file = $request->file('file');
        $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
        $path = $file->storeAs('chat_attachments', $filename, \App\Support\PrivateStorage::DISK);
        $request->session()->push('chat_uploaded_attachments', $path);

        $url = \App\Support\PrivateStorage::url($path);
        $mime = $file->getMimeType();
        $type = str_starts_with($mime, 'image/') ? 'image' : 'file';

        return response()->json([
            'success' => true,
            'file' => [
                'url' => $url,
                'name' => $file->getClientOriginalName(),
                'type' => $type,
                'size' => $file->getSize(),
            ],
        ]);
    }
}
