<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Client;
use App\Models\User;
use App\Events\ChatMessageSent;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;

class ChatController extends Controller
{
    /**
     * Tampilkan halaman Chat Center di Admin Portal.
     */
    public function index(Request $request): Response|JsonResponse
    {
        $currentAdmin = auth()->user();

        $threads = ChatThread::with(['client', 'latestMessage', 'assignedAdmin', 'targetAdmin'])
            ->where(function ($query) use ($currentAdmin) {
                // Thread Client (bebas diakses admin)
                $query->where('type', 'client')
                // ATAU Thread Internal DM antar Admin (khusus admin yang terlibat)
                ->orWhere(function ($q) use ($currentAdmin) {
                    $q->where('type', 'internal')
                      ->where(function ($sub) use ($currentAdmin) {
                          $sub->where('assigned_admin_id', $currentAdmin->user_id)
                              ->orWhere('target_admin_id', $currentAdmin->user_id);
                      });
                });
            })
            ->withCount(['messages as unread_count' => function ($q) use ($currentAdmin) {
                $q->where('sender_id', '!=', $currentAdmin->user_id)
                  ->where('is_read', false);
            }])
            ->orderByRaw('CASE WHEN unread_count > 0 THEN 0 ELSE 1 END')
            ->orderBy('last_message_at', 'desc')
            ->get();

        $activeThreadId = $request->query('active_thread') ?? ($threads->first()?->id);
        $activeThread = null;
        $messages = [];

        if ($activeThreadId) {
            $activeThread = ChatThread::with(['client', 'assignedAdmin', 'targetAdmin'])->find($activeThreadId);

            if ($activeThread) {
                $messages = ChatMessage::where('thread_id', $activeThread->id)
                    ->orderBy('created_at', 'asc')
                    ->get();

                // Tandai pesan dari lawan bicara sebagai dibaca oleh Admin ini
                ChatMessage::where('thread_id', $activeThread->id)
                    ->where('sender_id', '!=', $currentAdmin->user_id)
                    ->where('is_read', false)
                    ->update([
                        'is_read' => true,
                        'read_at' => now(),
                    ]);
            }
        }

        if (request('json')) {
            try {
                return response()->json([
                    'threads' => $threads,
                    'activeThread' => $activeThread,
                    'messages' => $messages,
                ]);
            } catch (\Exception $e) {
                $message = \App\Support\SafeErrorMessage::reportAndMessage($e, 'Admin chat json error', 'Gagal memuat percakapan. Silakan coba lagi.');
                return response()->json(['error' => $message], 500);
            }
        }

        $allClients = Client::select('client_id', 'client_name', 'email', 'person_in_charge')
            ->orderBy('client_name')
            ->get();

        $allAdmins = User::where('user_id', '!=', $currentAdmin->user_id)
            ->select('user_id', 'full_name', 'email', 'avatar_path')
            ->orderBy('full_name')
            ->get();

        return Inertia::render('Chat/Index', [
            'threads' => $threads,
            'activeThread' => $activeThread,
            'messages' => $messages,
            'allClients' => $allClients,
            'allAdmins' => $allAdmins,
        ]);
    }

    /**
     * Buat atau ambil thread chat baru dengan client.
     */
    public function startThread(Request $request): JsonResponse
    {
        $request->validate([
            'client_id' => 'required|exists:clients,client_id',
        ]);

        $thread = ChatThread::firstOrCreate(
            ['client_id' => $request->client_id, 'type' => 'client'],
            [
                'subject' => 'Bantuan & Dukungan',
                'status' => 'open',
                'last_message_at' => now(),
            ]
        );

        $thread->load(['client', 'assignedAdmin', 'targetAdmin']);

        return response()->json([
            'success' => true,
            'thread' => $thread,
        ]);
    }

    /**
     * Buat atau ambil thread chat internal antar admin/tim.
     */
    public function startInternalThread(Request $request): JsonResponse
    {
        $request->validate([
            'target_admin_id' => 'required|exists:users,user_id',
        ]);

        $currentAdminId = auth()->user()->user_id;
        $targetAdminId = $request->target_admin_id;

        if ($currentAdminId == $targetAdminId) {
            return response()->json(['error' => 'Tidak dapat membuat percakapan dengan diri sendiri.'], 400);
        }

        $thread = ChatThread::where('type', 'internal')
            ->where(function ($q) use ($currentAdminId, $targetAdminId) {
                $q->where(function ($sub) use ($currentAdminId, $targetAdminId) {
                    $sub->where('assigned_admin_id', $currentAdminId)
                        ->where('target_admin_id', $targetAdminId);
                })->orWhere(function ($sub) use ($currentAdminId, $targetAdminId) {
                    $sub->where('assigned_admin_id', $targetAdminId)
                        ->where('target_admin_id', $currentAdminId);
                });
            })
            ->first();

        if (!$thread) {
            $targetAdmin = User::find($targetAdminId);
            $thread = ChatThread::create([
                'type' => 'internal',
                'assigned_admin_id' => $currentAdminId,
                'target_admin_id' => $targetAdminId,
                'subject' => 'Chat Internal dengan ' . ($targetAdmin?->full_name ?? 'Admin'),
                'status' => 'open',
                'last_message_at' => now(),
            ]);
        }

        $thread->load(['client', 'assignedAdmin', 'targetAdmin']);

        return response()->json([
            'success' => true,
            'thread' => $thread,
        ]);
    }

    /**
     * Upload attachment file / gambar untuk chat.
     */
    public function uploadAttachment(Request $request): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|max:10240',
        ]);

        $file = $request->file('file');
        $filename = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file->getClientOriginalName());
        $path = $file->storeAs('chat_attachments', $filename, \App\Support\PrivateStorage::DISK);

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

    /**
     * Get messages for a specific thread (JSON).
     */
    public function show($threadId): JsonResponse
    {
        $currentAdmin = auth()->user();
        $thread = ChatThread::with(['client', 'assignedAdmin', 'targetAdmin'])->findOrFail($threadId);

        $messages = ChatMessage::where('thread_id', $thread->id)
            ->orderBy('created_at', 'asc')
            ->get();

        // Mark messages from other party as read
        ChatMessage::where('thread_id', $thread->id)
            ->where('sender_id', '!=', $currentAdmin->user_id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'thread' => $thread,
            'messages' => $messages,
        ]);
    }

    /**
     * Balas/Kirim pesan dari Admin (Client thread maupun Internal thread).
     */
    public function storeMessage(Request $request, $threadId): JsonResponse|RedirectResponse
    {
        $request->validate([
            'message' => 'nullable|string|max:3000',
            'attachments' => 'nullable|array',
        ]);

        $thread = ChatThread::findOrFail($threadId);
        $admin = auth()->user();

        if ($thread->type === 'client' && !$thread->assigned_admin_id) {
            $thread->assigned_admin_id = $admin->user_id;
        }

        if ($thread->status === 'closed') {
            $thread->status = 'open';
        }

        $message = ChatMessage::create([
            'thread_id' => $thread->id,
            'sender_type' => 'admin',
            'sender_id' => $admin->user_id,
            'message' => $request->message ?? '',
            'attachments' => $request->attachments,
            'is_read' => false,
        ]);

        $thread->last_message_at = now();
        $thread->save();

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
     * Ganti status thread (open / closed).
     */
    public function toggleStatus($threadId): RedirectResponse|JsonResponse
    {
        $thread = ChatThread::findOrFail($threadId);
        $thread->status = $thread->status === 'open' ? 'closed' : 'open';
        $thread->save();

        if (request()->wantsJson()) {
            return response()->json(['success' => true, 'status' => $thread->status]);
        }

        return back();
    }
}
