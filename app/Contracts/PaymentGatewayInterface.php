<?php

namespace App\Contracts;

use App\Models\SalesInvoice;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    /**
     * Membuat transaksi ke pihak Gateway dan mengembalikan Response (Token / URL Checkout).
     */
    public function createTransaction(SalesInvoice $invoice, float $amount, float $creditUsed): array;

    /**
     * Menangani webhook/callback dari pihak Gateway (Opsional, saat ini masih di MidtransController).
     */
    public function handleCallback(Request $request);
}