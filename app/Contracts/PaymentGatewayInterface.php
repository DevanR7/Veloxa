<?php

namespace App\Contracts;

use App\Models\Invoice;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    /**
     * Membuat transaksi ke pihak Gateway dan mengembalikan Response (Token / URL Checkout).
     */
    public function createTransaction(Invoice $invoice, float $amount, float $creditUsed): array;

    /**
     * Menangani webhook/callback dari pihak Gateway (Opsional, saat ini masih di MidtransController).
     */
    public function handleCallback(Request $request);
}
