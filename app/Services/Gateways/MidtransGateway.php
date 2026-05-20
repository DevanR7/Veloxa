<?php

namespace App\Services\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\Models\SalesInvoice;
use Illuminate\Http\Request;
use Midtrans\Config;
use Midtrans\Snap;

class MidtransGateway implements PaymentGatewayInterface
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = config('midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function createTransaction(SalesInvoice $invoice, float $amount, float $creditUsed): array
    {
        // Format ID pesanan ke Midtrans
        $orderId = "INV-{$invoice->invoice_id}-T" . time() . "-C" . $creditUsed;

        $params = [
            'transaction_details' => [
                'order_id' => $orderId,
                'gross_amount' => round($amount),
            ],
            'customer_details' => [
                'first_name' => $invoice->client->client_name,
                'email' => $invoice->client->email,
                'phone' => $invoice->client->phone_number,
            ],
            'item_details' => [
                [
                    'id' => 'INV-' . $invoice->invoice_number,
                    'price' => round($amount),
                    'quantity' => 1,
                    'name' => "Pelunasan Inv #" . $invoice->invoice_number . ($creditUsed > 0 ? " (Sisa)" : "")
                ]
            ]
        ];

        // Dapatkan token dari Midtrans
        $token = Snap::getSnapToken($params);

        // Token tidak disimpan di database agar user bisa mem-generate ulang transaksi Midtrans kapan saja
        // jika terjadi kegagalan atau jika webhook Midtrans terlambat masuk.

        return [
            'status' => 'success',
            'type' => 'snap_token', // <--- Penanda untuk Frontend bahwa ini butuh Popup
            'token' => $token
        ];
    }

    public function handleCallback(Request $request)
    {
        // (Bisa dikosongkan karena saat ini ditangani oleh MidtransController)
    }
}