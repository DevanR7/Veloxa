<?php

namespace App\Services\Gateways;

use App\Contracts\PaymentGatewayInterface;
use App\Models\SalesInvoice;
use Illuminate\Http\Request;

class XenditGateway implements PaymentGatewayInterface
{
    public function createTransaction(SalesInvoice $invoice, float $amount, float $creditUsed): array
    {
        // Logika tembak API Xendit menggunakan cURL / Xendit SDK
        // Xendit biasanya mengembalikan Invoice URL untuk di-redirect
        
        $checkoutUrl = "https://checkout.xendit.co/web/123456789"; // Contoh hasil API

        return [
            'status' => 'success',
            'type' => 'redirect_url', // Penanda untuk Frontend (Pindah halaman)
            'url' => $checkoutUrl
        ];
    }

    public function handleCallback(Request $request)
    {
        // Logika verifikasi signature Xendit
    }
}