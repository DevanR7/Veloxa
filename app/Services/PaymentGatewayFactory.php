<?php

namespace App\Services;

use App\Contracts\PaymentGatewayInterface;
use App\Services\Gateways\MidtransGateway;
use Exception;

class PaymentGatewayFactory
{
    public static function make(?string $provider): PaymentGatewayInterface
    {
        // Jika provider kosong di DB, default ke midtrans
        $provider = strtolower($provider ?? 'midtrans');

        return match ($provider) {
            'midtrans' => new MidtransGateway(),
            // Nanti jika ada Xendit, tinggal tambah: 'xendit' => new \App\Services\Gateways\XenditGateway(),
            default => throw new Exception("Provider Gateway [{$provider}] belum didukung."),
        };
    }
}
