<?php

namespace App\Http\Controllers;

use App\Models\BulkInvoicePayment;
use App\Models\ChatMessage;
use App\Models\ClientUser;
use App\Models\Payment;
use App\Models\User;
use App\Support\PrivateStorage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PrivateFileController extends Controller
{
    /**
     * MIME types yang aman ditampilkan secara inline (tidak dapat mengeksekusi script di browser).
     */
    private const INLINE_SAFE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
    ];

    public function show(Request $request, string $path): StreamedResponse
    {
        if (str_contains($path, '..') || str_contains($path, '\\') || str_contains($path, "\0")) {
            abort(403, 'Akses path tidak valid.');
        }

        $normalized = PrivateStorage::normalize($path);
        if ($normalized === null || !PrivateStorage::isSafePrivatePath($normalized)) {
            abort(403, 'Akses file ditolak.');
        }

        $directory = PrivateStorage::directoryOf($normalized);
        if ($directory === null) {
            abort(403, 'Akses direktori ditolak.');
        }

        $this->authorizeAccess($request, $directory, $normalized);

        $diskName = PrivateStorage::resolveDisk($normalized);
        if ($diskName === null) {
            abort(404, 'File tidak ditemukan.');
        }

        $disk = Storage::disk($diskName);
        $mimeType = $disk->mimeType($normalized) ?: 'application/octet-stream';
        $filename = basename($normalized);
        $forceDownload = $request->boolean('download') || !in_array(strtolower($mimeType), self::INLINE_SAFE_MIMES, true);
        $disposition = ($forceDownload ? 'attachment' : 'inline') . '; filename="' . addslashes($filename) . '"';

        return $disk->response($normalized, $filename, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => $disposition,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function authorizeAccess(Request $request, string $directory, string $normalizedPath): void
    {
        $adminUser = auth()->guard('web')->user();
        if ($adminUser instanceof User) {
            if ($this->adminCanAccess($adminUser, $directory)) {
                return;
            }
            abort(403, 'Anda tidak memiliki izin untuk mengakses dokumen ini.');
        }

        $clientUser = auth()->guard('client')->user();
        if ($clientUser instanceof ClientUser) {
            if ($this->clientCanAccess($request, $clientUser, $directory, $normalizedPath)) {
                return;
            }
            abort(403, 'Anda tidak memiliki izin untuk mengakses dokumen ini.');
        }

        abort(403, 'Autentikasi diperlukan untuk mengakses dokumen ini.');
    }

    private function adminCanAccess(User $user, string $directory): bool
    {
        $gate = Gate::forUser($user);

        return match ($directory) {
            'contracts' => $gate->any(['view-employee-contracts', 'view-employees']),
            'reimbursements' => $gate->allows('view-reimbursements'),
            'expenses' => $gate->allows('view-expenses'),
            'payment_proofs' => $gate->any(['view-invoices', 'view-purchase-orders', 'view-payment-clearance', 'view-payments']),
            'employees/photos', 'chat_attachments' => true,
            default => false,
        };
    }

    private function clientCanAccess(Request $request, ClientUser $clientUser, string $directory, string $normalizedPath): bool
    {
        if (!in_array($directory, ['payment_proofs', 'chat_attachments'], true)) {
            return false;
        }

        $allowedClientIds = $clientUser->clients()->pluck('clients.client_id')->all();
        if (empty($allowedClientIds)) {
            return false;
        }

        if ($directory === 'payment_proofs') {
            $ownsSinglePayment = Payment::where('proof_of_payment_path', $normalizedPath)
                ->whereHas('invoice', fn ($q) => $q->whereIn('client_id', $allowedClientIds))
                ->exists();

            if ($ownsSinglePayment) {
                return true;
            }

            return BulkInvoicePayment::where('proof_of_payment_path', $normalizedPath)
                ->whereIn('client_id', $allowedClientIds)
                ->exists();
        }

        // chat_attachments: izinkan preview file yang baru diupload di sesi ini atau lampiran pada thread milik klien
        $sessionUploads = (array) $request->session()->get('chat_uploaded_attachments', []);
        if (in_array($normalizedPath, $sessionUploads, true)) {
            return true;
        }

        $filename = basename($normalizedPath);

        return ChatMessage::whereHas('thread', fn ($q) => $q->whereIn('client_id', $allowedClientIds))
            ->where('attachments', 'like', '%' . $filename . '%')
            ->exists();
    }
}
