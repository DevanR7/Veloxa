<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\DeliveryOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Throwable;

class KiriminAjaCallbackController extends Controller
{
    /**
     * PUBLIC WEBHOOK: Menerima notifikasi otomatis dari KiriminAja API.
     * Dipanggil oleh server KiriminAja saat terjadi perubahan status paket/resi kurir.
     */
    public function callback(Request $request): JsonResponse
    {
        $secret = config('kiriminaja.webhook_secret');
        if (!is_string($secret) || $secret === '') {
            Log::critical('KiriminAja Webhook rejected: KIRIMINAJA_WEBHOOK_SECRET is not configured.');
            return response()->json([
                'status' => 'error',
                'message' => 'Konfigurasi autentikasi webhook belum lengkap.',
            ], 503);
        }

        if (!$this->isValidWebhookRequest($request, $secret)) {
            Log::warning('KiriminAja Webhook rejected: invalid or missing signature.', [
                'ip' => $request->ip(),
            ]);
            return response()->json([
                'status' => 'error',
                'message' => 'Invalid webhook signature.',
            ], 403);
        }

        $payload = $request->all();
        Log::info('KiriminAja Webhook Callback Payload:', $payload);

        // Identifikasi ID Order / Resi / Booking
        $orderId = $request->input('order_id') 
            ?? $request->input('order_number') 
            ?? $request->input('data.order_id') 
            ?? null;

        $bookingId = $request->input('booking_id') 
            ?? $request->input('data.booking_id') 
            ?? null;

        $trackingNumber = $request->input('tracking_number') 
            ?? $request->input('awb') 
            ?? $request->input('data.tracking_number') 
            ?? $request->input('data.awb') 
            ?? null;

        if (!$orderId && !$bookingId && !$trackingNumber) {
            Log::warning('KiriminAja Webhook Error: Order ID, Booking ID, or Tracking Number missing.', $payload);
            return response()->json([
                'status' => 'error',
                'message' => 'Identifier order_id / booking_id / tracking_number tidak ditemukan dalam payload.',
            ], 400);
        }

        // Cari DeliveryOrder yang bersangkutan
        $deliveryOrder = DeliveryOrder::with('invoice')
            ->where(function ($query) use ($orderId, $bookingId, $trackingNumber) {
                if ($orderId) {
                    $query->orWhere('delivery_order_number', $orderId)
                          ->orWhere('booking_id', $orderId);
                }
                if ($bookingId) {
                    $query->orWhere('booking_id', $bookingId);
                }
                if ($trackingNumber) {
                    $query->orWhere('tracking_number', $trackingNumber);
                }
            })
            ->first();

        if (!$deliveryOrder) {
            Log::warning("KiriminAja Webhook: DeliveryOrder tidak ditemukan untuk order_id: {$orderId}, booking_id: {$bookingId}, awb: {$trackingNumber}");
            return response()->json([
                'status' => 'ignored',
                'message' => 'Dokumen pengiriman tidak ditemukan di sistem.',
            ], 404);
        }

        try {
            DB::beginTransaction();

            $statusRaw = strtolower(
                $request->input('status') 
                ?? $request->input('data.status') 
                ?? $request->input('status_code') 
                ?? ''
            );

            $statusText = $request->input('status_text') 
                ?? $request->input('data.status_text') 
                ?? $request->input('description') 
                ?? $request->input('note') 
                ?? '';

            // Riwayat tracking / manifest
            $history = $request->input('manifest') 
                ?? $request->input('data.manifest') 
                ?? $request->input('history') 
                ?? $request->input('data.history') 
                ?? [];

            // AWB baru jika sebelumnya belum terisi
            if ($trackingNumber && empty($deliveryOrder->tracking_number)) {
                $deliveryOrder->tracking_number = $trackingNumber;
            }

            // Update riwayat manifest tracking jika ada
            if (!empty($history) && is_array($history)) {
                $deliveryOrder->tracking_history = $history;
            }

            // Pemetaan Status KiriminAja ke Status Internal Sistem
            $nowStr = Carbon::now()->format('Y-m-d H:i:s');

            if (in_array($statusRaw, ['delivered', 'pod', 'selesai', 'diterima', 'success'])) {
                $deliveryOrder->status = 'delivered';
                $deliveryOrder->system_notes = trim(($deliveryOrder->system_notes ?? '') . "\n[{$nowStr}] Webhook: Paket telah diterima (DELIVERED). {$statusText}");

                // Sinkronisasi status pengiriman pada Invoice terkait
                if ($deliveryOrder->invoice) {
                    $deliveryOrder->invoice->update([
                        'delivery_status' => 'delivered',
                    ]);
                }
            } elseif (in_array($statusRaw, ['picked_up', 'pickup_done', 'on_process', 'in_transit', 'transit', 'shipped', 'dikirim'])) {
                if (in_array($deliveryOrder->status, ['draft', 'pending_approval', 'pending'])) {
                    $deliveryOrder->status = 'shipped';
                }
                $deliveryOrder->system_notes = trim(($deliveryOrder->system_notes ?? '') . "\n[{$nowStr}] Webhook: Paket dalam perjalanan (SHIPPED / ON PROCESS). {$statusText}");

                if ($deliveryOrder->invoice && $deliveryOrder->invoice->delivery_status !== 'delivered') {
                    $deliveryOrder->invoice->update([
                        'delivery_status' => 'processing',
                    ]);
                }
            } elseif (in_array($statusRaw, ['cancelled', 'cancel', 'batal', 'returned', 'retur'])) {
                if ($statusRaw === 'returned' || $statusRaw === 'retur') {
                    $deliveryOrder->system_notes = trim(($deliveryOrder->system_notes ?? '') . "\n[{$nowStr}] Webhook: Paket diretur ke pengirim. {$statusText}");
                } else {
                    $deliveryOrder->status = 'cancelled';
                    $deliveryOrder->system_notes = trim(($deliveryOrder->system_notes ?? '') . "\n[{$nowStr}] Webhook: Pengiriman dibatalkan oleh kurir/sistem KiriminAja. {$statusText}");
                }
            } else {
                // Status lainnya (misal: pending pickup, rescheduling, dsb.)
                if ($statusText) {
                    $deliveryOrder->system_notes = trim(($deliveryOrder->system_notes ?? '') . "\n[{$nowStr}] Webhook Status Update: [{$statusRaw}] {$statusText}");
                }
            }

            $deliveryOrder->save();
            DB::commit();

            Log::info("KiriminAja Webhook Success: DeliveryOrder {$deliveryOrder->delivery_order_number} status updated to {$deliveryOrder->status}");

            return response()->json([
                'status' => 'success',
                'message' => 'Webhook KiriminAja berhasil diproses.',
                'order_number' => $deliveryOrder->delivery_order_number,
                'current_status' => $deliveryOrder->status,
            ]);

        } catch (Throwable $e) {
            DB::rollBack();
            Log::error('KiriminAja Webhook Exception: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);

            return response()->json([
                'status' => 'error',
                'message' => 'Terjadi kesalahan internal saat memproses webhook.',
            ], 500);
        }
    }

    /**
     * Validasi autentikasi webhook KiriminAja menggunakan HMAC-SHA256 atau shared secret token.
     */
    private function isValidWebhookRequest(Request $request, string $secret): bool
    {
        $signatureHeader = $request->header('X-KiriminAja-Signature') ?? $request->header('X-Signature');
        if (is_string($signatureHeader) && $signatureHeader !== '') {
            $provided = str_starts_with($signatureHeader, 'sha256=')
                ? substr($signatureHeader, 7)
                : $signatureHeader;
            $expected = hash_hmac('sha256', $request->getContent(), $secret);
            if (hash_equals($expected, $provided)) {
                return true;
            }
        }

        $secretHeader = $request->header('X-Webhook-Secret') ?? $request->bearerToken();
        if (is_string($secretHeader) && $secretHeader !== '' && hash_equals($secret, $secretHeader)) {
            return true;
        }

        return false;
    }
}
